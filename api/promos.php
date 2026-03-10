<?php
/* promos.php — GET / POST / PATCH (toggle/active) / DELETE */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── GET ── */
if ($method === 'GET') {
    $rows = [];
    $res  = $db->query("SELECT * FROM `promos` ORDER BY `id`");
    while ($r = $res->fetch_assoc()) {
        $r['discount'] = (int)$r['discount'];
        $r['active']   = (bool)$r['active'];
        $rows[] = $r;
    }
    ok($rows);
}

/* ── POST: เพิ่ม ── */
if ($method === 'POST') {
    $b = getBody();
    if (empty($b['id']) || empty($b['name'])) err('id และ name จำเป็น');
    $active = isset($b['active']) ? ($b['active'] ? 1 : 0) : 1;
    $stmt = $db->prepare(
        "INSERT INTO `promos` (id,name,description,discount,category,active) VALUES (?,?,?,?,?,?)"
    );
    $stmt->bind_param('sssisi',
        $b['id'], $b['name'], $b['desc'] ?? '',
        $b['discount'] ?? 0, $b['category'] ?? 'all', $active
    );
    $stmt->execute();
    ok();
}

/* ── PATCH: toggle active ── */
if ($method === 'PATCH') {
    $b  = getBody();
    $id = $db->real_escape_string($b['id'] ?? '');
    if (!$id) err('id จำเป็น');
    // toggle
    $db->query("UPDATE `promos` SET active = 1 - active WHERE id='$id'");
    $res    = $db->query("SELECT active FROM `promos` WHERE id='$id'");
    $row    = $res->fetch_assoc();
    ok(['active' => (bool)$row['active']]);
}

/* ── DELETE ── */
if ($method === 'DELETE') {
    $id = $db->real_escape_string($_GET['id'] ?? '');
    if (!$id) err('id จำเป็น');
    $db->query("DELETE FROM `promos` WHERE id='$id'");
    ok();
}

err('Method not allowed', 405);
