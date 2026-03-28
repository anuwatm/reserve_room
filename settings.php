<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $open_time = $_POST['open_time'];
    $close_time = $_POST['close_time'];
    
    $stmt = $db->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->execute([$open_time, 'open_time']);
    $stmt->execute([$close_time, 'close_time']);
    
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'อัปเดตสำเร็จ!', text: 'บันทึกเวลาทำการเรียบร้อยแล้ว แผงควบคุมจะปรับสเกลเวลาตามอัตโนมัติ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='settings.php'; });</script></body></html>";
    exit;
}

$settingsArray = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$open_time = $settingsArray['open_time'] ?? '10:00';
$close_time = $settingsArray['close_time'] ?? '22:00';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ส่วนควบคุมระบบหลังบ้าน (Backoffice)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-menu { 
            display:grid; 
            grid-template-columns:1fr 1fr; 
            gap:20px; 
            margin-top:20px; 
        }
        .admin-card { 
            background:var(--bg); 
            border:2px solid var(--border); 
            padding:25px; 
            text-align:center; 
            border-radius:12px; 
            text-decoration:none; 
            color:var(--text); 
            transition:0.3s; 
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .admin-card:hover { 
            border-color:var(--primary); 
            background:#f0f8f7; 
            transform:translateY(-3px); 
            box-shadow:0 6px 15px rgba(0,0,0,0.06); 
        }
        .admin-card h3 { 
            margin:0 0 8px; 
            color:var(--primary); 
            font-size: 1.25rem;
        }
        .admin-card small {
            color: #666;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 850px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
            <h1 style="margin:0;">⚙️ ส่วนควบคุมระบบหลังบ้าน (Admin)</h1>
            <a href="index.php" class="btn-cancel">← กลับแดชบอร์ดหลัก</a>
        </div>
        
        <div class="booking-form" style="margin-bottom: 25px;">
            <h2 style="margin-bottom:15px;">🕒 กำหนดเวลาเปิด-ปิดร้าน (Store Operating Hours)</h2>
            <form action="settings.php" method="POST">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                    <div class="form-group">
                        <label>เวลาเปิดรับคิวแรก (Open Time)</label>
                        <input type="time" name="open_time" value="<?= htmlspecialchars($open_time) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>เวลาปิดร้าน (Close Time)</label>
                        <input type="time" name="close_time" value="<?= htmlspecialchars($close_time) ?>" required>
                    </div>
                </div>
                <!-- Submit button using default style -->
                <button type="submit" class="btn" style="margin-top:5px;">บันทึกเวลาทำการ</button>
            </form>
        </div>

        <div class="booking-form">
            <h2 style="margin-bottom:10px;">💾 จัดการคลังข้อมูลหลัก (Master Data Management)</h2>
            <p style="color:#666; margin-top:0;">เพิ่ม ลบ หรือแก้ไขข้อมูลต่างๆ ในระบบ เพื่อใช้ในการจอง</p>
            
            <div class="admin-menu">
                <a href="admin_staffs.php" class="admin-card">
                    <h3>👥 พนักงานต้อนรับ / หมอนวด</h3>
                    <small>เพิ่มพนักงานใหม่, อัปโหลดรูปภาพโปรไฟล์</small>
                </a>
                <a href="admin_rooms.php" class="admin-card">
                    <h3>🚪 ห้องสปา (Spa Rooms)</h3>
                    <small>เพิ่มหรือแก้ไขห้องสำหรับให้บริการ, ล็อกคิวห้อง</small>
                </a>
                <a href="admin_services.php" class="admin-card">
                    <h3>💆‍♀️ ประเภทบริการที่รับจัด</h3>
                    <small>ตั้งเวลาแต่ละรอบบริการ (นาที) และค่าใช้จ่ายขั้นต่ำ</small>
                </a>
                <a href="admin_equipments.php" class="admin-card">
                    <h3>📦 อุปกรณ์เสริม (Equipments)</h3>
                    <small>เพิ่มเครื่องมือพิเศษให้ลูกค้าเลือกตอนจอง (เช่น ลูกประคบ)</small>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
