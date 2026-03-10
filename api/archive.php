<?php
/* archive.php — บันทึก/ดู/ลบ ประวัติออร์เดอร์รายวัน */
require_once 'config.php';

$db     = getDB();
$method = $_SERVER['REQUEST_METHOD'];

/* ── สร้าง table ถ้ายังไม่มี ── */
$db->query("CREATE TABLE IF NOT EXISTS `order_archive` (
  `id`         VARCHAR(20)  NOT NULL,
  `tbl`        VARCHAR(20)  NOT NULL,
  `items`      JSON         NOT NULL,
  `note`       TEXT,
  `status`     VARCHAR(20)  DEFAULT 'paid',
  `subtotal`   INT          DEFAULT 0,
  `service`    INT          DEFAULT 0,
  `total`      INT          DEFAULT 0,
  `order_time` VARCHAR(10)  DEFAULT '',
  `order_date` VARCHAR(20)  DEFAULT '',
  `archived_at` TIMESTAMP  DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_date`(`order_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

/* ── GET: ดูประวัติ ── */
if ($method === 'GET') {
    $date = $_GET['date'] ?? '';   // YYYY-MM-DD หรือ string วันที่
    $rows = [];
    if ($date) {
        $d = $db->real_escape_string($date);
        $res = $db->query("SELECT * FROM `order_archive` WHERE `order_date`='$d' ORDER BY `archived_at` DESC");
    } else {
        $res = $db->query("SELECT * FROM `order_archive` ORDER BY `archived_at` DESC LIMIT 500");
    }
    while ($r = $res->fetch_assoc()) {
        $r['items']    = json_decode($r['items'], true);
        $r['subtotal'] = (int)$r['subtotal'];
        $r['service']  = (int)$r['service'];
        $r['total']    = (int)$r['total'];
        $r['table']    = $r['tbl'];
        $r['time']     = $r['order_time'];
        $r['date']     = $r['order_date'];
        unset($r['tbl'], $r['order_time'], $r['order_date']);
        $rows[] = $r;
    }
    // ดึงรายชื่อวันที่ที่มีข้อมูลด้วย
    $dates = [];
    $dr = $db->query("SELECT DISTINCT `order_date` FROM `order_archive` ORDER BY `order_date` DESC LIMIT 60");
    while ($row = $dr->fetch_assoc()) $dates[] = $row['order_date'];
    ok(['orders' => $rows, 'dates' => $dates]);
}

/* ── POST: archive ออร์เดอร์ทั้งหมด (ที่เป็น paid) แล้วลบออกจาก orders ── */
if ($method === 'POST') {
    $b    = getBody();
    $date = $db->real_escape_string($b['date'] ?? date('Y-m-d'));

    // ดึงออร์เดอร์ paid ของวันที่ระบุ (หรือทั้งหมดถ้า date='all')
    if ($date === 'all') {
        $res = $db->query("SELECT * FROM `orders` WHERE status='paid'");
    } else {
        $res = $db->query("SELECT * FROM `orders` WHERE status='paid' AND order_date='$date'");
    }

    $count = 0;
    while ($r = $res->fetch_assoc()) {
        $id  = $db->real_escape_string($r['id']);
        $tbl = $db->real_escape_string($r['tbl']);
        $items   = $db->real_escape_string($r['items']);
        $note    = $db->real_escape_string($r['note'] ?? '');
        $status  = $db->real_escape_string($r['status']);
        $sub     = (int)$r['subtotal'];
        $svc     = (int)$r['service'];
        $total   = (int)$r['total'];
        $otime   = $db->real_escape_string($r['order_time']);
        $odate   = $db->real_escape_string($r['order_date']);

        // insert ไป archive (ถ้ามีอยู่แล้วให้ข้าม)
        $db->query("INSERT IGNORE INTO `order_archive`
            (id,tbl,items,note,status,subtotal,service,total,order_time,order_date)
            VALUES ('$id','$tbl','$items','$note','$status',$sub,$svc,$total,'$otime','$odate')");

        // ลบออกจาก orders และ kitchen
        $db->query("DELETE FROM `orders` WHERE id='$id'");
        $db->query("DELETE FROM `kitchen` WHERE order_id='$id'");
        $count++;
    }
    ok(['archived' => $count]);
}

/* ── DELETE: ลบประวัติ ── */
if ($method === 'DELETE') {
    $b    = getBody();
    $date = $b['date'] ?? $_GET['date'] ?? '';
    $id   = $b['id']   ?? $_GET['id']   ?? '';

    if ($id) {
        $id = $db->real_escape_string($id);
        $db->query("DELETE FROM `order_archive` WHERE id='$id'");
        ok(['deleted' => 1]);
    } elseif ($date) {
        $date = $db->real_escape_string($date);
        $r = $db->query("SELECT COUNT(*) as n FROM `order_archive` WHERE order_date='$date'");
        $n = $r->fetch_assoc()['n'];
        $db->query("DELETE FROM `order_archive` WHERE order_date='$date'");
        ok(['deleted' => $n]);
    } else {
        err('ระบุ id หรือ date');
    }
}

err('Method not allowed', 405);
