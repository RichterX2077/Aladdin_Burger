<?php
/* orders.php — GET / POST / PATCH / DELETE */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET ── */
if ($method === 'GET') {
    $rows = [];
    $res  = $db->query("SELECT * FROM `orders` ORDER BY `created_at` DESC");
    while ($r = $res->fetch_assoc()) {
        $r['items']    = json_decode($r['items'], true);
        $r['subtotal'] = (int)$r['subtotal'];
        $r['service']  = (int)$r['service'];
        $r['total']    = (int)$r['total'];
        $r['table']    = $r['tbl'];
        $r['time']     = $r['order_time'];   // JS ใช้ชื่อ 'time'
        $r['date']     = $r['order_date'];   // JS ใช้ชื่อ 'date'
        unset($r['tbl'], $r['order_time'], $r['order_date']);
        $rows[] = $r;
    }
    ok($rows);
}

/* ── POST: สร้างออร์เดอร์ใหม่ ── */
if ($method === 'POST') {
    $b = getBody();
    if (empty($b['id']) || empty($b['table'])) err('id และ table จำเป็น');
    $items    = json_encode($b['items'] ?? [], JSON_UNESCAPED_UNICODE);
    $id       = (string)$b['id'];
    $table    = (string)$b['table'];
    $note     = (string)($b['note']   ?? '');
    $status   = (string)($b['status'] ?? 'pending');
    $subtotal = (int)($b['subtotal']  ?? 0);
    $service  = (int)($b['service']   ?? 0);
    $total    = (int)($b['total']     ?? 0);
    $time     = (string)($b['time']   ?? '');
    $date     = (string)($b['date']   ?? '');

    $stmt = $db->prepare(
        "INSERT INTO `orders` (id,tbl,items,note,status,subtotal,service,total,order_time,order_date)
         VALUES (?,?,?,?,?,?,?,?,?,?)"
    );
    // s s s s s i i i s s  = 10 params
    $stmt->bind_param('sssssiiiss',
        $id, $table, $items, $note, $status,
        $subtotal, $service, $total,
        $time, $date
    );
    if (!$stmt->execute()) err('INSERT failed: ' . $stmt->error);
    ok();
}

/* ── PATCH ── */
if ($method === 'PATCH') {
    $b      = getBody();
    $action = $b['action'] ?? 'status';
    $id     = $db->real_escape_string($b['id'] ?? '');
    if (!$id) err('id จำเป็น');

    if ($action === 'status') {
        $status = $db->real_escape_string($b['status'] ?? '');
        $db->query("UPDATE `orders` SET status='$status' WHERE id='$id'");
        ok();
    }

    if ($action === 'approve') {
        $db->query("UPDATE `orders` SET status='cooking' WHERE id='$id'");
        $res   = $db->query("SELECT items, tbl FROM `orders` WHERE id='$id'");
        $order = $res->fetch_assoc();
        if ($order) _sendToKitchen($db, $id, $order['tbl'], json_decode($order['items'], true));
        ok();
    }

    if ($action === 'reject') {
        $db->query("DELETE FROM `orders` WHERE id='$id'");
        ok();
    }

    if ($action === 'addItems') {
        $newItems = $b['newItems'] ?? $b['items'] ?? [];   // เมนูใหม่ที่เพิ่ง order (สำหรับส่งครัว)
        $allItems = $b['items']    ?? [];                  // merged items ทั้งหมดจาก JS
        $subtotal = (int)($b['subtotal'] ?? 0);
        $service  = (int)($b['service']  ?? 0);
        $total    = (int)($b['total']    ?? 0);
        $note     = $db->real_escape_string($b['note'] ?? '');

        $res      = $db->query("SELECT tbl, status FROM `orders` WHERE id='$id'");
        $existing = $res->fetch_assoc();
        if (!$existing) err('ไม่พบออร์เดอร์');

        // ใช้ merged items ที่ JS คำนวณมาแล้ว (JS merge ได้ถูกต้องกว่า เพราะรู้ optKey)
        $mergedJson = json_encode($allItems, JSON_UNESCAPED_UNICODE);
        $db->query(
            "UPDATE `orders` SET items='$mergedJson', subtotal=$subtotal,
             service=$service, total=$total" .
            ($note ? ", note='$note'" : "") .
            " WHERE id='$id'"
        );

        // ถ้าอยู่ระหว่างทำอาหาร → ส่งเฉพาะเมนูใหม่ไปครัวทันที
        if ($existing['status'] === 'cooking') {
            _sendToKitchen($db, $id, $existing['tbl'], $newItems);
        }
        ok();
    }

    err('action ไม่ถูกต้อง');
}

/* ── DELETE ── */
if ($method === 'DELETE') {
    $id = $db->real_escape_string($_GET['id'] ?? '');
    if (!$id) err('id จำเป็น');
    $db->query("DELETE FROM `orders` WHERE id='$id'");
    ok();
}

/* ── Helper: ส่งรายการไปครัว (รวม selectedOptions ใน note) ── */
function _sendToKitchen(mysqli $db, string $orderId, string $table, array $items): void {
    $stmt = $db->prepare(
        "INSERT IGNORE INTO `kitchen` (id,order_id,tbl,menu_id,name,emoji,qty,note,status)
         VALUES (?,?,?,?,?,?,?,?,'new')"
    );
    // s s s s s s i s = 8 params
    foreach ($items as $item) {
        $kiId   = 'ki' . time() . '_' . substr(md5(uniqid()), 0, 6);
        $menuId = (string)($item['id']    ?? '');
        $name   = (string)($item['name']  ?? '');
        $emoji  = (string)($item['emoji'] ?? '');
        $qty    = (int)($item['qty']      ?? 1);
        // รวม selectedOptions + itemNote เข้าใน note
        $parts  = [];
        if (!empty($item['selectedOptions']) && is_array($item['selectedOptions']))
            $parts[] = implode(', ', $item['selectedOptions']);
        if (!empty($item['itemNote']))         $parts[] = '📝 ' . $item['itemNote'];
        if (!empty($item['note']) && empty($parts)) $parts[] = $item['note'];
        $note   = implode(' | ', $parts);
        $stmt->bind_param('ssssssis',
            $kiId, $orderId, $table, $menuId, $name, $emoji, $qty, $note
        );
        $stmt->execute();
        if ($stmt->error) error_log("kitchen insert error: " . $stmt->error);
    }
}

err('Method not allowed', 405);
