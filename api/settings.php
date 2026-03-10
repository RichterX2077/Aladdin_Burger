<?php
/* settings.php — GET / POST */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET: ดึงตั้งค่าทั้งหมดเป็น object ── */
if ($method === 'GET') {
    $settings = [];
    $res = $db->query("SELECT key_name, value FROM `settings`");
    while ($r = $res->fetch_assoc()) {
        $k = $r['key_name'];
        $v = $r['value'];
        // แปลง serviceRate เป็น int
        $settings[$k] = ($k === 'serviceRate') ? (int)$v : $v;
    }
    ok($settings);
}

/* ── POST: บันทึกตั้งค่า (upsert ทีละ key) ── */
if ($method === 'POST') {
    $b    = getBody();
    $stmt = $db->prepare(
        "INSERT INTO `settings` (key_name, value) VALUES (?,?)
         ON DUPLICATE KEY UPDATE value=VALUES(value)"
    );
    foreach ($b as $key => $val) {
        $v = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string)$val;
        $stmt->bind_param('ss', $key, $v);
        $stmt->execute();
    }
    ok();
}

err('Method not allowed', 405);
