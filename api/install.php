<?php
/* install.php — ALADIN BURGER */
define('DB_HOST','localhost'); define('DB_USER','root');
define('DB_PASS','');          define('DB_NAME','saapdii');
header('Content-Type: text/html; charset=utf-8');
$log=[];
function step($m){global $log;$log[]="✅ $m";}
function fail($m){global $log;$log[]="❌ $m";}
function j($v){return json_encode($v,JSON_UNESCAPED_UNICODE);}
function og($id,$label,$req,$choices){return['id'=>$id,'label'=>$label,'required'=>$req,'choices'=>$choices];}
function ch($name,$extra=0){return['name'=>$name,'extraPrice'=>$extra];}

$c=new mysqli(DB_HOST,DB_USER,DB_PASS); $c->set_charset('utf8mb4');
if($c->connect_error) die("❌ ".$c->connect_error);
step("เชื่อม MySQL สำเร็จ");
$c->query("CREATE DATABASE IF NOT EXISTS `".DB_NAME."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$c->select_db(DB_NAME);
step("สร้าง/เลือก database `".DB_NAME."`");

foreach(['kitchen','orders','menus','categories','promos','settings','order_counter','order_archive']as $t)
  $c->query("DROP TABLE IF EXISTS `$t`");
step("ล้างตารางเก่า");

$c->query("CREATE TABLE `categories`(`id` VARCHAR(60) NOT NULL PRIMARY KEY,`name` VARCHAR(120) NOT NULL,`emoji` VARCHAR(10) DEFAULT '🍽️',`sort` INT DEFAULT 0)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง categories"):fail("categories:".$c->error);
$c->query("CREATE TABLE `menus`(`id` VARCHAR(60) NOT NULL PRIMARY KEY,`name` VARCHAR(120) NOT NULL,`description` TEXT,`price` INT NOT NULL DEFAULT 0,`category_id` VARCHAR(60) DEFAULT '',`emoji` VARCHAR(10) DEFAULT '🍽️',`image` LONGTEXT,`stock` INT DEFAULT -1,`popular` TINYINT(1) DEFAULT 0,`available` TINYINT(1) DEFAULT 1,`sold` INT DEFAULT 0,`options` LONGTEXT,`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง menus"):fail("menus:".$c->error);
$c->query("CREATE TABLE `promos`(`id` VARCHAR(60) NOT NULL PRIMARY KEY,`name` VARCHAR(120) NOT NULL,`description` TEXT,`discount` INT DEFAULT 0,`category` VARCHAR(60) DEFAULT 'all',`active` TINYINT(1) DEFAULT 1)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง promos"):fail($c->error);
$c->query("CREATE TABLE `orders`(`id` VARCHAR(20) NOT NULL PRIMARY KEY,`tbl` VARCHAR(20) NOT NULL,`items` JSON NOT NULL,`note` TEXT,`status` ENUM('pending','cooking','done','billing','paid') DEFAULT 'pending',`subtotal` INT DEFAULT 0,`service` INT DEFAULT 0,`total` INT DEFAULT 0,`order_time` VARCHAR(10) DEFAULT '',`order_date` VARCHAR(20) DEFAULT '',`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX `idx_status`(`status`),INDEX `idx_table`(`tbl`))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง orders"):fail($c->error);
$c->query("CREATE TABLE `kitchen`(`id` VARCHAR(60) NOT NULL PRIMARY KEY,`order_id` VARCHAR(20) NOT NULL,`tbl` VARCHAR(20) DEFAULT '',`menu_id` VARCHAR(60) DEFAULT '',`name` VARCHAR(120) DEFAULT '',`emoji` VARCHAR(10) DEFAULT '',`qty` INT DEFAULT 1,`note` TEXT,`status` ENUM('new','cooking','done') DEFAULT 'new',`created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX `idx_order_id`(`order_id`),INDEX `idx_status`(`status`))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง kitchen"):fail($c->error);
$c->query("CREATE TABLE `settings`(`key_name` VARCHAR(80) NOT NULL PRIMARY KEY,`value` LONGTEXT)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง settings"):fail($c->error);
$c->query("CREATE TABLE `order_counter`(`id` INT NOT NULL PRIMARY KEY DEFAULT 1,`val` INT NOT NULL DEFAULT 1000)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง order_counter"):fail($c->error);
$c->query("CREATE TABLE `order_archive`(`id` VARCHAR(20) NOT NULL PRIMARY KEY,`tbl` VARCHAR(20) DEFAULT '',`items` JSON,`note` TEXT,`subtotal` INT DEFAULT 0,`service` INT DEFAULT 0,`total` INT DEFAULT 0,`order_time` VARCHAR(10) DEFAULT '',`order_date` VARCHAR(20) DEFAULT '',`archived_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,INDEX `idx_date`(`order_date`))ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")
  ?step("สร้าง order_archive"):fail($c->error);

$c->query("INSERT IGNORE INTO `order_counter`(id,val)VALUES(1,1000)");
step("ตั้ง order counter = 1000");

/* CATEGORIES */
$cats=[
  ['c1','เบอร์เกอร์ธรรมดา','🍔',1],['c2','บิ๊กเบอร์เกอร์','🍔',2],
  ['c3','เบอร์เกอร์ชาโคล','🖤',3],['c4','คอนโดเบอร์เกอร์','🏢',4],
  ['c5','เบอร์เกอร์โฮมเมด','🏡',5],['c6','เบอร์เกอร์จอห์น','👑',6],
  ['c7','ออบลองเบอร์เกอร์','🥖',7],['c8','พัปเบอร์เกอร์','🐾',8],
  ['c9','เบอร์เกอร์ราเมง','🍜',9],['c10','เคบับ','🌯',10],
  ['c11','เพิ่มท็อปปิ้ง','➕',11],['c12','สลัดเบอร์เกอร์','🥗',12],
];
$st=$c->prepare("INSERT IGNORE INTO `categories`(id,name,emoji,sort)VALUES(?,?,?,?)");
foreach($cats as[$id,$n,$em,$s]){$st->bind_param('sssi',$id,$n,$em,$s);$st->execute();}
step("ใส่หมวดหมู่ ".count($cats)." หมวด");

/* MENUS */
$eggOpt=j([og('og_egg','ตัวเลือก',false,[ch('ธรรมดา'),ch('ใส่ไข่ดาว (+15บ)',15)])]);
$noOpt=j([]);

$menus=[
  /* c1 เบอร์เกอร์ธรรมดา */
  ['b01','เบอร์เกอร์เนื้อ',      'เบอร์เกอร์เนื้อ ขนาดมาตรฐาน',              35,'c1','🍔',1,1,0,$eggOpt],
  ['b02','เบอร์เกอร์ไก่',        'เบอร์เกอร์ไก่ ขนาดมาตรฐาน',               35,'c1','🐔',1,1,0,$eggOpt],
  ['b03','เบอร์เกอร์กุ้ง',       'เบอร์เกอร์กุ้ง ขนาดมาตรฐาน',              35,'c1','🦐',0,1,0,$eggOpt],
  ['b04','เบอร์เกอร์ปลา',        'เบอร์เกอร์ปลา ขนาดมาตรฐาน',               35,'c1','🐟',0,1,0,$eggOpt],
  ['b05','เบอร์เกอร์กระต่าย',    'เบอร์เกอร์กระต่าย เนื้อนุ่มพิเศษ',        60,'c1','🐇',0,1,0,$eggOpt],
  ['b06','เบอร์เกอร์กวาง',       'เบอร์เกอร์กวาง รสชาติเข้มข้น',             60,'c1','🦌',0,1,0,$eggOpt],
  /* c2 บิ๊กเบอร์เกอร์ */
  ['b07','บิ๊กเบอร์เกอร์เนื้อ',    'เนื้อ 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',          60,'c2','🍔',0,1,0,$noOpt],
  ['b08','บิ๊กเบอร์เกอร์ไก่',      'ไก่ 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',            60,'c2','🐔',0,1,0,$noOpt],
  ['b09','บิ๊กเบอร์เกอร์กุ้ง',     'กุ้ง 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',           60,'c2','🦐',0,1,0,$noOpt],
  ['b10','บิ๊กเบอร์เกอร์ปลา',      'ปลา 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',            60,'c2','🐟',0,1,0,$noOpt],
  ['b11','บิ๊กเบอร์เกอร์กระต่าย',  'กระต่าย 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',       110,'c2','🐇',0,1,0,$noOpt],
  ['b12','บิ๊กเบอร์เกอร์กวาง',     'กวาง 2 ชิ้น ไซซ์ใหญ่จัดเต็ม',           110,'c2','🦌',0,1,0,$noOpt],
  /* c3 ชาโคล */
  ['b13','ชาโคลเนื้อ',   'ขนมปังชาโคลสีดำ เนื้อนุ่มหอม',    65,'c3','🖤',0,1,0,$noOpt],
  ['b14','ชาโคลไก่',     'ขนมปังชาโคลสีดำ ไก่ทอดกรอบ',      65,'c3','🖤',0,1,0,$noOpt],
  ['b15','ชาโคลกุ้ง',    'ขนมปังชาโคลสีดำ กุ้งสด',          65,'c3','🖤',0,1,0,$noOpt],
  ['b16','ชาโคลปลา',     'ขนมปังชาโคลสีดำ ปลาฟิเลต์',       65,'c3','🖤',0,1,0,$noOpt],
  ['b17','ชาโคลกระต่าย', 'ขนมปังชาโคลสีดำ กระต่ายนุ่ม',     75,'c3','🖤',0,1,0,$noOpt],
  ['b18','ชาโคลกวาง',    'ขนมปังชาโคลสีดำ กวางเข้มข้น',     75,'c3','🖤',0,1,0,$noOpt],
  ['b19','ชาโคลแพะ',     'ขนมปังชาโคลสีดำ แพะย่างหอม',      75,'c3','🖤',0,1,0,$noOpt],
  /* c4 คอนโด */
  ['b20','คอนโดเนื้อ', 'เนื้อ 5 ชิ้น+ไข่ดาว อิ่มมากพิเศษ', 159,'c4','🏢',1,1,0,$noOpt],
  ['b21','คอนโดไก่',   'ไก่ 5 ชิ้น+ไข่ดาว อิ่มมากพิเศษ',   159,'c4','🏢',0,1,0,$noOpt],
  ['b22','คอนโดกุ้ง',  'กุ้ง 5 ชิ้น+ไข่ดาว อิ่มมากพิเศษ',  159,'c4','🏢',0,1,0,$noOpt],
  ['b23','คอนโดปลา',   'ปลา 5 ชิ้น+ไข่ดาว อิ่มมากพิเศษ',   159,'c4','🏢',0,1,0,$noOpt],
  /* c5 โฮมเมด */
  ['b24','โฮมเมดเนื้อโคขุน','เนื้อโคขุน+ชีส+เฟรนฟราย โฮมเมด 100%',129,'c5','🏡',1,1,0,$noOpt],
  ['b25','โฮมเมดไก่กรอบ',   'ไก่กรอบ+เฟรนฟราย โฮมเมด 100%',         79,'c5','🏡',0,1,0,$noOpt],
  /* c6 จอห์น */
  ['b26','จอห์นเนื้อ',    'เบอร์เกอร์จอห์น สูตรพิเศษ เนื้อ',    80,'c6','👑',0,1,0,$noOpt],
  ['b27','จอห์นไก่',      'เบอร์เกอร์จอห์น สูตรพิเศษ ไก่',      80,'c6','👑',0,1,0,$noOpt],
  ['b28','จอห์นกุ้ง',     'เบอร์เกอร์จอห์น สูตรพิเศษ กุ้ง',     80,'c6','👑',0,1,0,$noOpt],
  ['b29','จอห์นปลา',      'เบอร์เกอร์จอห์น สูตรพิเศษ ปลา',      80,'c6','👑',0,1,0,$noOpt],
  ['b30','จอห์นกระต่าย',  'เบอร์เกอร์จอห์น สูตรพิเศษ กระต่าย', 99,'c6','👑',0,1,0,$noOpt],
  ['b31','จอห์นกวาง',     'เบอร์เกอร์จอห์น สูตรพิเศษ กวาง',     99,'c6','👑',0,1,0,$noOpt],
  ['b32','จอห์นแพะ',      'เบอร์เกอร์จอห์น สูตรพิเศษ แพะ',      99,'c6','👑',0,1,0,$noOpt],
  /* c7 ออบลอง */
  ['b33','ออบลองเนื้อ',     'ออบลองขนมปังยาว เนื้อนุ่ม',  70,'c7','🥖',0,1,0,$noOpt],
  ['b34','ออบลองแพะ',       'ออบลองขนมปังยาว แพะย่าง',    80,'c7','🥖',0,1,0,$noOpt],
  ['b35','ออบลองไก่กรอบ',   'ออบลองขนมปังยาว ไก่กรอบ',    80,'c7','🥖',0,1,0,$noOpt],
  /* c8 พัป */
  ['b36','พัปเนื้อ',     'พัปเบอร์เกอร์ เนื้อ',     65,'c8','🐾',0,1,0,$noOpt],
  ['b37','พัปไก่',       'พัปเบอร์เกอร์ ไก่',        65,'c8','🐾',0,1,0,$noOpt],
  ['b38','พัปกุ้ง',      'พัปเบอร์เกอร์ กุ้ง',       65,'c8','🐾',0,1,0,$noOpt],
  ['b39','พัปปลา',       'พัปเบอร์เกอร์ ปลา',        65,'c8','🐾',0,1,0,$noOpt],
  ['b40','พัปกระต่าย',   'พัปเบอร์เกอร์ กระต่าย',   75,'c8','🐾',0,1,0,$noOpt],
  ['b41','พัปกวาง',      'พัปเบอร์เกอร์ กวาง',       75,'c8','🐾',0,1,0,$noOpt],
  ['b42','พัปแพะ',       'พัปเบอร์เกอร์ แพะ',        75,'c8','🐾',0,1,0,$noOpt],
  /* c9 ราเมง */
  ['b43','ราเมงเนื้อ',     'เบอร์เกอร์ราเมง เนื้อ',     65,'c9','🍜',0,1,0,$noOpt],
  ['b44','ราเมงไก่',       'เบอร์เกอร์ราเมง ไก่',       65,'c9','🍜',0,1,0,$noOpt],
  ['b45','ราเมงกุ้ง',      'เบอร์เกอร์ราเมง กุ้ง',      65,'c9','🍜',0,1,0,$noOpt],
  ['b46','ราเมงปลา',       'เบอร์เกอร์ราเมง ปลา',       65,'c9','🍜',0,1,0,$noOpt],
  ['b47','ราเมงกระต่าย',   'เบอร์เกอร์ราเมง กระต่าย',  75,'c9','🍜',0,1,0,$noOpt],
  ['b48','ราเมงกวาง',      'เบอร์เกอร์ราเมง กวาง',      75,'c9','🍜',0,1,0,$noOpt],
  ['b49','ราเมงแพะ',       'เบอร์เกอร์ราเมง แพะ',       75,'c9','🍜',0,1,0,$noOpt],
  /* c10 เคบับ */
  ['b50','เคบับเนื้อ',     'เคบับเนื้อย่างหอม',   70,'c10','🌯',0,1,0,$noOpt],
  ['b51','เคบับไก่กรอบ',   'เคบับไก่กรอบ',         80,'c10','🌯',0,1,0,$noOpt],
  ['b52','เคบับทูน่า',     'เคบับทูน่า',            80,'c10','🌯',0,1,0,$noOpt],
  /* c11 ท็อปปิ้ง */
  ['t01','ไข่ดาว',        'ไข่ดาวสดใหม่',          15,'c11','🍳',0,1,0,$noOpt],
  ['t02','ชีส',           'ชีสแผ่นหนา',             20,'c11','🧀',0,1,0,$noOpt],
  ['t03','เนื้อโฮมเมด',   'แพตตี้เนื้อโฮมเมด 100%',50,'c11','🥩',0,1,0,$noOpt],
  ['t04','ไก่โฮมเมด',     'แพตตี้ไก่โฮมเมด 100%',  40,'c11','🍗',0,1,0,$noOpt],
  ['t05','เนื้อ (เพิ่ม)', 'แพตตี้เนื้อ',            25,'c11','🥩',0,1,0,$noOpt],
  ['t06','ไก่ (เพิ่ม)',   'แพตตี้ไก่',              25,'c11','🍗',0,1,0,$noOpt],
  ['t07','กุ้ง (เพิ่ม)',  'แพตตี้กุ้ง',             25,'c11','🦐',0,1,0,$noOpt],
  ['t08','ปลา (เพิ่ม)',   'แพตตี้ปลา',              25,'c11','🐟',0,1,0,$noOpt],
  ['t09','กวาง (เพิ่ม)',  'แพตตี้กวาง',             50,'c11','🦌',0,1,0,$noOpt],
  ['t10','กระต่าย (เพิ่ม)','แพตตี้กระต่าย',         50,'c11','🐇',0,1,0,$noOpt],
  ['t11','แพะ (เพิ่ม)',   'แพตตี้แพะ',              50,'c11','🐐',0,1,0,$noOpt],
  /* c12 สลัด */
  ['s01','สลัดเนื้อ/ไก่/กุ้ง/ปลา',        'สลัดเบอร์เกอร์ไม่มีขนมปัง เลือกโปรตีน', 45,'c12','🥗',0,1,0,
    j([og('og_s01','เลือกโปรตีน',true,[ch('เนื้อ'),ch('ไก่'),ch('กุ้ง'),ch('ปลา')])])],
  ['s02','สลัดกระต่าย/กวาง/แพะ',           'สลัดเบอร์เกอร์ไม่มีขนมปัง โปรตีนพิเศษ', 60,'c12','🥗',0,1,0,
    j([og('og_s02','เลือกโปรตีน',true,[ch('กระต่าย'),ch('กวาง'),ch('แพะ')])])],
  ['s03','สลัดไก่กรอบ',                    'สลัดเบอร์เกอร์ ไก่กรอบ ไม่มีขนมปัง',    70,'c12','🥗',0,1,0,$noOpt],
  ['s04','สลัดทูน่า',                       'สลัดเบอร์เกอร์ ทูน่า ไม่มีขนมปัง',      70,'c12','🥗',0,1,0,$noOpt],
  ['s05','สลัดจอห์น เนื้อ/ไก่/กุ้ง/ปลา',  'สลัดจอห์น ไม่มีขนมปัง เลือกโปรตีน',    60,'c12','🥗',0,1,0,
    j([og('og_s05','เลือกโปรตีน',true,[ch('เนื้อ'),ch('ไก่'),ch('กุ้ง'),ch('ปลา')])])],
];

$st=$c->prepare("INSERT IGNORE INTO `menus`(id,name,description,price,category_id,emoji,image,stock,popular,available,sold,options)VALUES(?,?,?,?,?,?,'', -1,?,?,?,?)");
$ok=0;
foreach($menus as[$id,$n,$d,$p,$cat,$em,$pop,$avail,$sold,$opts]){
  $st->bind_param('sssissiiis',$id,$n,$d,$p,$cat,$em,$pop,$avail,$sold,$opts);
  $st->execute();
  if(!$st->error)$ok++;else fail("insert '$n':".$st->error);
}
step("ใส่เมนู $ok/".count($menus)." รายการ");

/* SETTINGS */
$st=$c->prepare("INSERT IGNORE INTO `settings`(key_name,value)VALUES(?,?)");
foreach([['shopName','Aladin Burger'],['serviceRate','0'],['tableCount','10'],['tablePrefix','A'],
         ['address',''],['taxId',''],['promptpayId',''],['promptpayName','']] as[$k,$v])
  {$st->bind_param('ss',$k,$v);$st->execute();}
step("ใส่ settings ตั้งต้น (ชื่อร้าน: Aladin Burger, ค่าบริการ 0%)");

/* OUTPUT */
echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Install — Aladin Burger</title>
<style>body{font-family:sans-serif;background:#111;color:#eee;padding:30px;max-width:620px;margin:0 auto}
h2{color:#D4A843}.ok{color:#66BB6A}.err{color:#EF5350}
.box{background:#1a2e1a;border:1px solid #43A047;border-radius:8px;padding:18px;margin-top:20px}
a{color:#D4A843;font-weight:bold}</style></head><body>
<h2>🍔 Aladin Burger — Install</h2>';
foreach($log as$l)echo '<div class="'.(str_contains($l,'✅')?'ok':'err').'">'.$l.'</div>';
$errs=array_filter($log,fn($l)=>str_contains($l,'❌'));
if(empty($errs))echo '<div class="box"><b>✅ ติดตั้งสำเร็จ!</b><br><br>
📊 เมนูทั้งหมด <b>'.count($menus).' รายการ</b> ใน <b>'.count($cats).' หมวด</b><br><br>
🔗 <a href="../pages/admin.html">เปิด Admin</a> &nbsp;|&nbsp; <a href="../pages/kitchen.html">เปิดครัว</a><br><br>
⚠️ <b>กรุณาลบไฟล์ install.php ออกหลังติดตั้ง</b></div>';
echo '</body></html>';
