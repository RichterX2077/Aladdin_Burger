<?php
/* categories.php — GET / POST / DELETE */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET: ดึงทั้งหมด ── */
if ($method === 'GET') {
    $rows = [];
    $res  = $db->query("SELECT * FROM `categories` ORDER BY `sort`, `id`");
    while ($r = $res->fetch_assoc()) $rows[] = $r;
    ok($rows);
}

/* ── POST: เพิ่ม ── */
if ($method === 'POST') {
    $b = getBody();
    if (empty($b['id']) || empty($b['name'])) err('id และ name จำเป็น');
    $stmt = $db->prepare("INSERT INTO `categories` (id,name,emoji) VALUES (?,?,?)");
    $stmt->bind_param('sss', $b['id'], $b['name'], $b['emoji']);
    $stmt->execute();
    ok();
}

/* ── DELETE: ลบ ── */
if ($method === 'DELETE') {
    $id   = $db->real_escape_string($_GET['id'] ?? '');
    if (!$id) err('id จำเป็น');
    $db->query("DELETE FROM `categories` WHERE id='$id'");
    ok();
}

err('Method not allowed', 405);
