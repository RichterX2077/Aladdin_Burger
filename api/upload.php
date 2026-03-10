<?php
/* upload.php — อัปโหลดรูปภาพ (logo, qr) เป็นไฟล์จริง */
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

/* ── POST: รับไฟล์ ── */
if ($method === 'POST') {
    $type = $_POST['type'] ?? 'logo'; // 'logo' หรือ 'qr'
    
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        err('ไม่พบไฟล์หรืออัปโหลดผิดพลาด');
    }
    
    $allowed = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml'];
    $mime    = mime_content_type($_FILES['file']['tmp_name']);
    if (!in_array($mime, $allowed)) err('ประเภทไฟล์ไม่รองรับ');
    
    $ext      = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION) ?: 'png';
    $filename = $type . '.' . $ext;
    $dir      = __DIR__ . '/../uploads/';
    
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    
    // ลบไฟล์เก่าทุก extension ก่อน
    foreach (glob($dir . $type . '.*') as $old) unlink($old);
    
    if (!move_uploaded_file($_FILES['file']['tmp_name'], $dir . $filename)) {
        err('บันทึกไฟล์ไม่สำเร็จ');
    }
    
    // บันทึก path ลง settings
    $db   = getDB();
    $url  = '../uploads/' . $filename;
    $key  = $type . 'Url'; // logoUrl หรือ qrUrl
    $stmt = $db->prepare("INSERT INTO `settings`(key_name,value) VALUES(?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)");
    $stmt->bind_param('ss', $key, $url);
    $stmt->execute();
    
    ok(['url' => $url, 'filename' => $filename]);
}

/* ── DELETE: ลบไฟล์ ── */
if ($method === 'DELETE') {
    $b    = getBody();
    $type = $b['type'] ?? 'logo';
    $dir  = __DIR__ . '/../uploads/';
    
    foreach (glob($dir . $type . '.*') as $old) unlink($old);
    
    $db   = getDB();
    $key  = $type . 'Url';
    $stmt = $db->prepare("DELETE FROM `settings` WHERE key_name=?");
    $stmt->bind_param('s', $key);
    $stmt->execute();
    
    ok();
}

err('Method not allowed', 405);
