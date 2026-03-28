<?php
// ตัวจัดการคำสั่งแก้ไขอัตโนมัติ (Fix Actions)
if (isset($_GET['action']) && $_GET['action'] === 'fix') {
    $target = $_GET['target'] ?? '';
    if ($target === 'folder_db') { @mkdir(__DIR__ . '/database', 0777, true); }
    if ($target === 'folder_content') { @mkdir(__DIR__ . '/content', 0777, true); }
    if ($target === 'folder_emp') { @mkdir(__DIR__ . '/content/employees', 0777, true); }
    if ($target === 'folder_room') { @mkdir(__DIR__ . '/content/rooms', 0777, true); }
    if ($target === 'db_init') {
        // อัญเชิญ db.php มารันเพื่อ Auto Migration และสร้าง DB ทันที
        require_once 'db.php';
    }
    // เสร็จแล้วรีเฟรชหน้าต่างใหม่เพื่อดูผลลัพธ์
    header("Location: system_check.php");
    exit;
}

$checks = [];

// 1. PHP Version
$minVersion = '7.4.0';
$php_ok = version_compare(PHP_VERSION, $minVersion, '>=');
$checks[] = [
    'name' => 'PHP Version (>= ' . $minVersion . ')',
    'status' => $php_ok,
    'details' => 'Current: ' . PHP_VERSION,
    'fix_type' => 'manual',
    'advice' => 'อัปเกรดเวอร์ชัน PHP บน Server ของคุณให้เป็น 7.4 ขึ้นไป (ตั้งค่าผ่าน Control Panel หรือ Config ของ LocalDevine)'
];

// 2. Extensions
$pdo_ok = extension_loaded('pdo');
$checks[] = [
    'name' => 'PDO Extension',
    'status' => $pdo_ok,
    'details' => $pdo_ok ? 'เปิดใช้งานแล้ว' : 'ปิดอยู่',
    'fix_type' => 'manual',
    'advice' => 'เปิดใช้งาน extension=pdo ในไฟล์ php.ini (หากเป็น Linux อาจต้องติดตั้งแพ็กเกจ php-pdo)'
];

$sqlite_ok = extension_loaded('pdo_sqlite');
$checks[] = [
    'name' => 'PDO SQLite Driver',
    'status' => $sqlite_ok,
    'details' => $sqlite_ok ? 'เปิดใช้งานแล้ว' : 'ปิดอยู่',
    'fix_type' => 'manual',
    'advice' => 'เปิดใช้งาน extension=pdo_sqlite ในไฟล์ php.ini (หากเป็น Ubuntu/Linux ให้รันคำสั่ง sudo apt-get install php-sqlite3)'
];

// 3. Folders
$dirs = [
    ['name' => 'โฟลเดอร์เก็บ Database หลัก', 'path' => __DIR__ . '/database', 'id' => 'folder_db'],
    ['name' => 'โฟลเดอร์เก็บ Media หลัก', 'path' => __DIR__ . '/content', 'id' => 'folder_content'],
    ['name' => 'โฟลเดอร์ภาพพนักงาน (content/employees)', 'path' => __DIR__ . '/content/employees', 'id' => 'folder_emp'],
    ['name' => 'โฟลเดอร์ภาพห้องสปา (content/rooms)', 'path' => __DIR__ . '/content/rooms', 'id' => 'folder_room'],
];

foreach ($dirs as $d) {
    $exists = is_dir($d['path']);
    $writable = $exists ? is_writable($d['path']) : false;
    
    $fix_type = '';
    $advice = '';
    
    if (!$exists) {
        $fix_type = 'auto';
        $advice = 'โฟลเดอร์สูญหาย สามารถคลิกปุ่ม Fix It เพื่อให้ระบบสร้างโฟลเดอร์ให้อัตโนมัติได้เลย';
    } elseif (!$writable) {
        // โฟลเดอร์มีอยู่ตรงนั้น แต่สิทธิ์การเขียนอ่านไม่ได้
        $fix_type = 'manual';
        $advice = 'โฟลเดอร์ถูกล็อกการเขียน! โปรดเข้าไปแก้ไข Permission (CHMOD) ของโฟลเดอร์เป็น 0777 หรือกำหนด Owner ให้เป็นของ Web Server';
    }
    
    $checks[] = [
        'name' => 'สิทธิ์และโฟลเดอร์: ' . $d['name'],
        'status' => $exists && $writable,
        'details' => $exists ? ($writable ? 'เขียนไฟล์ลงได้ปกติ' : 'Permission Denied! (อ่านอย่างเดียว)') : 'หาโฟลเดอร์ไม่เจอ',
        'fix_type' => $fix_type,
        'advice' => $advice,
        'target_id' => $d['id']
    ];
}

// 4. DB File
$db_file = __DIR__ . '/database/spa.sqlite';
$db_exists = file_exists($db_file);
$db_writable = $db_exists ? is_writable($db_file) : false;

$db_fix = '';
$db_adv = '';
if (!$db_exists) {
    $db_fix = 'auto';
    $db_adv = 'คลิกปุ่ม Fix It ขวามือ เพื่ออนุญาตให้สคริปต์สร้างไฟล์ฐานข้อมูลแรกรวมถึงการ Seeding ล่วงหน้า';
} elseif (!$db_writable) {
    $db_fix = 'manual';
    $db_adv = 'ไฟล์ Database ถูกล็อก Permission เอาไว้ตั้งแต่อัปโหลด โปรดแก้สิทธิ์ให้ Web Server สามารถเขียนทับไฟล์ได้ (CHMOD 0666/0777)';
}

$checks[] = [
    'name' => 'เช็คสถานะฐานข้อมูล (spa.sqlite)',
    'status' => $db_exists && $db_writable,
    'details' => $db_exists ? ($db_writable ? 'เขียนลง DB ได้ตามปกติ' : 'Permission Denied Database ล็อก!') : 'ยังไม่ได้เชื่อมต่อ/สร้าง',
    'fix_type' => $db_fix,
    'advice' => $db_adv,
    'target_id' => 'db_init'
];

// 5. DB Schema
$tablesOk = false;
$sch_fix = '';
$sch_adv = '';
$tablesStatus = 'ยังไม่ได้เช็ค';

if ($db_exists && $sqlite_ok) {
    try {
        $db = new PDO('sqlite:' . $db_file);
        $expected = ['customers', 'rooms', 'staffs', 'services', 'bookings', 'settings', 'equipments', 'booking_equipments'];
        
        $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table'");
        $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $missing = array_diff($expected, $existing);
        if (empty($missing)) {
            $tablesStatus = 'โครงสร้างครบสมบูรณ์ทั้ง ' . count($expected) . ' ตาราง';
            $tablesOk = true;
        } else {
            $tablesStatus = 'ตารางสูญหาย: ' . implode(', ', $missing);
            $tablesOk = false;
            $sch_fix = 'auto';
            $sch_adv = 'คลิกปุ่ม Fix It เพื่อรันสคริปต์ Database Migration สร้างตารางที่ขาดหายไปลงไปใน DB ปัจจุบันทันที';
        }
    } catch (Exception $e) {
        $tablesStatus = 'Error เชื่อมต่อ: ' . $e->getMessage();
        $sch_fix = 'manual';
        $sch_adv = 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้ กรุณาลองตรวจสอบสิทธิ์การเข้าถึงไฟล์ก่อน';
    }
} else {
    $tablesStatus = 'มองข้ามการตรวจสอบ (ต้องการพึ่งพาฐานแรก)';
    $sch_fix = 'manual';
    $sch_adv = 'ตารางในระบบจะทำการตรวจสอบได้ ก็ต่อเมื่อฝั่ง PHP PDO Driver และไฟล์ฐานข้อมูลทำงานได้ปกติก่อน (แก้ให้สีแดงข้างบนหายไปก่อน)';
}

$checks[] = [
    'name' => 'ความสมบูรณ์ของโครงสร้างตาราง (Schema Integrity)',
    'status' => $tablesOk,
    'details' => $tablesStatus,
    'fix_type' => $sch_fix,
    'advice' => $sch_adv,
    'target_id' => 'db_init'
];

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบตรวจสอบเซิร์ฟเวอร์ (Health & Diagnostics)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .check-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .check-table th, .check-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: left; vertical-align: top;}
        .check-table th { background: var(--primary); color: white; font-size: 1.05rem; }
        .badge-ok { background: #e8f5e9; color: #2e7d32; padding: 6px 10px; border-radius: 4px; font-weight: bold; border: 1px solid #c8e6c9;}
        .badge-fail { background: #ffebee; color: #c62828; padding: 6px 10px; border-radius: 4px; font-weight: bold; border: 1px solid #ffcdd2;}
        .btn-fix { 
            display: inline-block; 
            padding: 8px 16px; 
            font-size: 0.95rem; 
            background: #f39c12; 
            color: white; 
            text-decoration: none; 
            border-radius: 6px; 
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: 0.2s;
            border: 1px solid #d68910;
        }
        .btn-fix:hover { background: #e67e22; transform: translateY(-1px); }
        .advice-box { background:#fff3cd; color:#856404; padding:10px 12px; border-radius:6px; font-size:0.9rem; border:1px solid #ffeeba; margin-top:5px; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 1050px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">🔍 ตรวจเช็คและการซ่อมแซมระบบ (Diagnostics & Auto-Fix)</h1>
            <a href="index.php" class="btn-cancel">← กลับแดชบอร์ดหลัก</a>
        </div>
        
        <div class="booking-form" style="padding: 30px;">
            <p style="margin-top:0; color:#555; line-height: 1.6; font-size: 1.05rem;">
                ระบบจะวิเคราะห์ความผิดปกติที่อาจเกิดขึ้นขณะย้าย Host หรือ Deploy หากส่วนไหนสามารถซ่อมให้ทำงานได้ด้วยโค้ด (เช่น การสร้างโฟลเดอร์/สร้างฐานข้อมูล) จะมีปุ่ม <strong>🛠️ Fix it!</strong> ให้กดแก้ได้ทันที
            </p>
            
            <table class="check-table">
                <thead>
                    <tr>
                        <th width="30%">เป้าหมายการตรวจ</th>
                        <th width="12%">ผลลัพธ์</th>
                        <th width="28%">ข้อมูลเชิงลึก</th>
                        <th width="30%">การแก้ไข (Fix & Action)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $all_pass = true;
                    foreach ($checks as $c): 
                        if (!$c['status']) $all_pass = false;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                        <td style="text-align: center;">
                            <?php if ($c['status']): ?>
                                <span class="badge-ok">✅ PASS</span>
                            <?php else: ?>
                                <span class="badge-fail">❌ FAIL</span>
                            <?php endif; ?>
                        </td>
                        <td style="color:#555; line-height:1.4; font-size:0.95rem;">
                            <?= htmlspecialchars($c['details']) ?>
                        </td>
                        <td>
                            <?php if ($c['status']): ?>
                                <span style="color:#aaa; font-style:italic;">ไม่พบปัญหา</span>
                            <?php else: ?>
                                <?php if ($c['fix_type'] === 'auto'): ?>
                                    <a href="?action=fix&target=<?= $c['target_id'] ?>" class="btn-fix">🛠️ กดปุ่ม Fix it! เพื่อซ่อมแซม</a>
                                    <div style="font-size:0.85rem; color:#666; margin-top:8px; line-height:1.4;">
                                        <strong>ℹ️ รายละเอียด:</strong> <?= htmlspecialchars($c['advice']) ?>
                                    </div>
                                <?php elseif ($c['fix_type'] === 'manual'): ?>
                                    <div class="advice-box">
                                        <strong>💡 คำแนะนำจากผู้พัฒนาระบบ (ต้องใช้คนแก้):</strong><br>
                                        <?= htmlspecialchars($c['advice']) ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            
            <div style="margin-top:25px; padding:20px; border-radius:8px; text-align:center; background: <?= $all_pass ? '#e8f5e9' : '#ffebee' ?>; border: 2px solid <?= $all_pass ? '#4caf50' : '#f44336' ?>;">
                <?php if ($all_pass): ?>
                    <h3 style="margin:0; color:#2e7d32;">🎉 ยอดเยี่ยม! ทุกระบบตรวจสอบผ่าน 100% เครื่องนี้สเปกครบ สามารถเปิดใช้งานได้จริงครับ</h3>
                <?php else: ?>
                    <h3 style="margin:0; color:#c62828;">⚠️ พบปัญหาบางจุด! กรุณากด Fix it หรือแก้ตาม "คำแนะนำ" ให้ผลลัพธ์เป็น PASS ทั้งหมดก่อนเปิดใช้งาน</h3>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
