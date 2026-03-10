<?php
/* ═══════════════════════════════════════════════════════════
   config.php — SAAP DII  |  ตั้งค่า Database
   ★ แก้แค่ 4 บรรทัดนี้ให้ตรงกับ XAMPP ของคุณ
═══════════════════════════════════════════════════════════ */

define('DB_HOST', 'localhost');   // ★ ปกติไม่ต้องแก้
define('DB_USER', 'root');        // ★ username MySQL ของคุณ
define('DB_PASS', '');            // ★ password MySQL (XAMPP มักเป็นค่าว่าง)
define('DB_NAME', 'saapdii');     // ★ ชื่อ database

/* ── สร้าง connection ── */
function getDB(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['error' => 'DB connection failed: ' . $conn->connect_error]));
    }
    return $conn;
}

/* ── CORS + Content-Type ── */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// pre-flight OPTIONS → ตอบกลับทันที
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

/* ── Helper: อ่าน JSON body ── */
function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

/* ── Helper: ส่ง JSON response ── */
function ok(mixed $data = ['ok' => true]): void {
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function err(string $msg, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}
