<?php
/* counter.php — GET (ดึง) / POST (increment แล้วคืนค่าใหม่) */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET: ดึงค่า counter ปัจจุบัน ── */
if ($method === 'GET') {
    $res = $db->query("SELECT val FROM `order_counter` WHERE id=1");
    $row = $res->fetch_assoc();
    ok(['val' => (int)($row['val'] ?? 1000)]);
}

/* ── POST: เพิ่ม +1 แล้วคืนค่าใหม่ (atomic) ── */
if ($method === 'POST') {
    $db->query("UPDATE `order_counter` SET val = val + 1 WHERE id=1");
    $res = $db->query("SELECT val FROM `order_counter` WHERE id=1");
    $row = $res->fetch_assoc();
    ok(['val' => (int)($row['val'] ?? 1001)]);
}

err('Method not allowed', 405);
