<?php
/* menus.php — GET / POST / PUT / DELETE / PATCH (stock ops) */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET ── */
if ($method === 'GET') {
    $rows = [];
    $res  = $db->query("SELECT * FROM `menus` ORDER BY `id`");
    while ($r = $res->fetch_assoc()) {
        $r['price']     = (int)$r['price'];
        $r['stock']     = (int)$r['stock'];
        $r['sold']      = (int)$r['sold'];
        $r['popular']   = (bool)$r['popular'];
        $r['available'] = (bool)$r['available'];
        $r['desc']        = $r['description'];
        $r['cat']         = $r['category_id'];   // JS ใช้ชื่อ 'cat'
        $r['options']     = isset($r['options']) ? json_decode($r['options'], true) : [];
        unset($r['description']);
        $rows[] = $r;
    }
    ok($rows);
}

/* ── POST: เพิ่มเมนูใหม่ ── */
if ($method === 'POST') {
    $b = getBody();
    if (empty($b['id']) || empty($b['name']) || !isset($b['price'])) err('id, name, price จำเป็น');

    $id        = $b['id'];
    $name      = $b['name'];
    $desc      = $b['desc']   ?? '';
    $price     = (int)$b['price'];
    $cat       = $b['cat']    ?? '';
    $emoji     = $b['emoji']  ?? '🍽️';
    $image     = $b['image']  ?? '';
    $stock     = isset($b['stock']) ? (int)$b['stock'] : -1;
    $popular   = $b['popular']   ? 1 : 0;
    $available = $b['available'] ? 1 : 0;
    $options   = json_encode($b['options'] ?? [], JSON_UNESCAPED_UNICODE);

    // columns: id(s) name(s) desc(s) price(i) cat(s) emoji(s) image(s) stock(i) popular(i) available(i) options(s)
    // type:     s     s      s       i         s      s        s        i        i           i            s  = 11
    $stmt = $db->prepare(
        "INSERT INTO `menus`
         (id, name, description, price, category_id, emoji, image, stock, popular, available, sold, options)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)"
    );
    $stmt->bind_param('sssisssiiis',
        $id, $name, $desc, $price,
        $cat, $emoji, $image,
        $stock, $popular, $available,
        $options
    );
    if (!$stmt->execute()) err('INSERT failed: ' . $stmt->error);
    ok();
}

/* ── PUT: แก้ไขเมนู ── */
if ($method === 'PUT') {
    $b = getBody();
    if (empty($b['id'])) err('id จำเป็น');

    $name      = $b['name']   ?? '';
    $desc      = $b['desc']   ?? '';
    $price     = (int)($b['price'] ?? 0);
    $cat       = $b['cat']    ?? '';
    $emoji     = $b['emoji']  ?? '🍽️';
    $image     = $b['image']  ?? '';
    $stock     = isset($b['stock']) ? (int)$b['stock'] : -1;
    $popular   = $b['popular']   ? 1 : 0;
    $available = $b['available'] ? 1 : 0;
    $options   = json_encode($b['options'] ?? [], JSON_UNESCAPED_UNICODE);
    $id        = $b['id'];

    // SET: name(s) desc(s) price(i) cat(s) emoji(s) image(s) stock(i) popular(i) available(i) options(s) WHERE id(s)
    // type: s      s       i        s      s         s        i        i           i            s           s  = 11
    $stmt = $db->prepare(
        "UPDATE `menus`
         SET name=?, description=?, price=?, category_id=?, emoji=?,
             image=?, stock=?, popular=?, available=?, options=?
         WHERE id=?"
    );
    $stmt->bind_param('ssisssiiiss',
        $name, $desc, $price, $cat, $emoji,
        $image, $stock, $popular, $available, $options,
        $id
    );
    if (!$stmt->execute()) err('UPDATE failed: ' . $stmt->error);
    ok();
}

/* ── DELETE ── */
if ($method === 'DELETE') {
    $id = $db->real_escape_string($_GET['id'] ?? '');
    if (!$id) err('id จำเป็น');
    $db->query("DELETE FROM `menus` WHERE id='$id'");
    ok();
}

/* ── PATCH: deductStock / returnStock ── */
if ($method === 'PATCH') {
    $b      = getBody();
    $action = $b['action'] ?? '';

    if ($action === 'deduct') {
        foreach ($b['items'] ?? [] as $item) {
            $id  = $db->real_escape_string($item['id']);
            $qty = (int)$item['qty'];
            $db->query(
                "UPDATE `menus` SET
                   stock     = CASE WHEN stock >= 0 THEN GREATEST(stock - $qty, 0) ELSE stock END,
                   available = CASE WHEN stock >= 0 AND (stock - $qty) <= 0 THEN 0 ELSE available END,
                   sold      = sold + $qty
                 WHERE id='$id'"
            );
        }
        ok();
    }

    if ($action === 'return') {
        foreach ($b['items'] ?? [] as $item) {
            $id  = $db->real_escape_string($item['id']);
            $qty = (int)$item['qty'];
            $db->query(
                "UPDATE `menus` SET
                   stock     = CASE WHEN stock >= 0 THEN stock + $qty ELSE stock END,
                   available = CASE WHEN stock >= 0 THEN 1 ELSE available END
                 WHERE id='$id'"
            );
        }
        ok();
    }

    err('action ไม่ถูกต้อง');
}

err('Method not allowed', 405);