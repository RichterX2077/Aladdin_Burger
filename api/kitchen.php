<?php
/* kitchen.php — GET / PATCH */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = [];
    $res  = $db->query("SELECT * FROM `kitchen` ORDER BY `created_at` ASC");
    while ($r = $res->fetch_assoc()) {
        $r['qty']       = (int)$r['qty'];
        $r['orderId']   = $r['order_id'];
        $r['table']     = $r['tbl'];
        $r['menuId']    = $r['menu_id'];
        $r['timestamp'] = strtotime($r['created_at']) * 1000;
        unset($r['order_id'], $r['tbl'], $r['menu_id']);
        $rows[] = $r;
    }
    ok($rows);
}

if ($method === 'PATCH') {
    $b      = getBody();
    $action = $b['action'] ?? '';

    if ($action === 'itemDone') {
        $id = $db->real_escape_string($b['id'] ?? '');
        $db->query("UPDATE `kitchen` SET status='done' WHERE id='$id'");
        $res     = $db->query("SELECT order_id FROM `kitchen` WHERE id='$id'");
        $row     = $res->fetch_assoc();
        if ($row) _checkOrderDone($db, $row['order_id']);
        ok();
    }

    if ($action === 'orderDone') {
        $orderId = $db->real_escape_string($b['orderId'] ?? '');
        $db->query("UPDATE `kitchen` SET status='done' WHERE order_id='$orderId'");
        _checkOrderDone($db, $orderId);
        ok();
    }

    /* ★ เพิ่ม: เปลี่ยนสถานะเป็น cooking */
    if ($action === 'startCooking') {
        $id = $db->real_escape_string($b['id'] ?? '');
        $db->query("UPDATE `kitchen` SET status='cooking' WHERE id='$id'");
        ok();
    }

    err('action ไม่ถูกต้อง');
}

function _checkOrderDone(mysqli $db, string $orderId): void {
    $esc = $db->real_escape_string($orderId);
    $res = $db->query("SELECT COUNT(*) AS total, SUM(status='done') AS done FROM `kitchen` WHERE order_id='$esc'");
    $row = $res->fetch_assoc();
    if ($row && $row['total'] > 0 && (int)$row['total'] === (int)$row['done'])
        $db->query("UPDATE `orders` SET status='done' WHERE id='$esc'");
}

err('Method not allowed', 405);
