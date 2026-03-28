<?php
require 'db.php';

// ดึงข้อมูล Master Data มาแสดง
$rooms = $db->query("SELECT * FROM rooms WHERE status = 'Active'")->fetchAll(PDO::FETCH_ASSOC);
$staffs = $db->query("SELECT * FROM staffs WHERE status = 'Active'")->fetchAll(PDO::FETCH_ASSOC);
$services = $db->query("SELECT * FROM services")->fetchAll(PDO::FETCH_ASSOC);
$equipments = $db->query("SELECT * FROM equipments WHERE status = 'Active'")->fetchAll(PDO::FETCH_ASSOC);

$old_input = $_SESSION['old_input'] ?? [];
unset($_SESSION['old_input']);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มคิวจองใหม่ - Spa Booking System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .selection-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(110px, 1fr));
            gap: 12px;
            margin-top: 5px;
        }
        .selection-card {
            border: 2px solid var(--border);
            border-radius: 8px;
            padding: 8px;
            cursor: pointer;
            text-align: center;
            background: #fafafa;
            transition: 0.2s;
            position: relative;
        }
        .selection-card:hover { border-color: #bbb; background: #fdfdfd; }
        .selection-card img {
            width: 100%;
            height: 80px;
            object-fit: cover;
            border-radius: 6px;
            margin-bottom: 5px;
        }
        .selection-card input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
        }
        /* Style for Selected Radio */
        .selection-card:has(input:checked) {
            border-color: var(--primary);
            background: #e6f7f6;
            box-shadow: 0 0 8px rgba(0,0,0,0.1);
        }
        /* Fallback */
        input[type="radio"]:checked + .card-content {
            font-weight: bold;
            color: var(--primary);
        }
        .img-placeholder {
            width: 100%; 
            height: 80px; 
            background: #e1e8e8; 
            margin: 0 auto 5px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            border-radius: 6px; 
            font-size: 0.75rem;
            color: #888;
        }
        .card-content { transition: 0.2s; }
    </style>
</head>
<body>
    <?php if (isset($_SESSION['flash_error'])): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    title: 'ข้อผิดพลาด!',
                    text: '<?= addslashes($_SESSION['flash_error']) ?>',
                    icon: 'error',
                    confirmButtonText: 'ตกลง'
                });
            });
        </script>
        <?php unset($_SESSION['flash_error']); ?>
    <?php endif; ?>

    <div class="container-center" style="max-width: 750px;">
        <div class="booking-form">
            <div class="flex-header">
                <h2>ลงบันทึกการจองคิวใหม่ (New Booking)</h2>
                <a href="index.php" class="btn-cancel">← กลับแดชบอร์ด</a>
            </div>
            
            <form action="book.php" method="POST">
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom: 10px;">
                    <div class="form-group">
                        <label>ชื่อลูกค้า (Customer Name)</label>
                        <input type="text" name="customer_name" value="<?= htmlspecialchars($old_input['customer_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>เบอร์โทรศัพท์ (Phone Number)</label>
                        <input type="tel" name="customer_phone" value="<?= htmlspecialchars($old_input['customer_phone'] ?? '') ?>" required>
                    </div>
                </div>
                
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px; margin-bottom: 15px; background: #f9f9f9; padding: 15px; border-radius: 8px;">
                    <div class="form-group" style="margin:0;">
                        <label>วันที่และเวลา (Start Time)</label>
                        <!-- ค่าปริยายใส่วันนี้และเวลา 10 โมง หรือค่าเดิมที่เกิด error -->
                        <input type="datetime-local" name="start_time" value="<?= htmlspecialchars($old_input['start_time'] ?? date('Y-m-dT10:00')) ?>" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>บริกาสปา (Service)</label>
                        <select name="service_id" required>
                            <option value="" disabled selected>-- เลือกประเภทสปา --</option>
                            <?php foreach($services as $sv): ?>
                                <option value="<?= $sv['id'] ?>" <?= (isset($old_input['service_id']) && $old_input['service_id'] == $sv['id']) ? 'selected' : '' ?>><?= htmlspecialchars($sv['name']) ?> (<?= $sv['duration_minutes'] ?> นาที - ฿<?= number_format($sv['price']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label style="font-size:1.1rem; color:var(--primary); margin-bottom:10px;">► เลือกห้องสปา (Room)</label>
                    <div class="selection-grid">
                        <?php foreach($rooms as $r): ?>
                            <label class="selection-card">
                                <input type="radio" name="room_id" value="<?= $r['id'] ?>" <?= (isset($old_input['room_id']) && $old_input['room_id'] == $r['id']) ? 'checked' : '' ?> required>
                                <div class="card-content">
                                    <?php if($r['image_path']): ?>
                                        <img src="<?= htmlspecialchars($r['image_path']) ?>" alt="Room">
                                    <?php else: ?>
                                        <div class="img-placeholder">ไม่มีภาพประกอบ</div>
                                    <?php endif; ?>
                                    <div style="font-size:0.9rem; margin-top:5px; line-height:1.2;"><?= htmlspecialchars($r['room_name']) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 25px;">
                    <label style="font-size:1.1rem; color:var(--primary); margin-bottom:10px;">► เลือกพนักงานนวด (Therapist - เลือกได้อิสระมากกว่า 1 ท่านสำหรับบริการเป็นกลุ่ม)</label>
                    <div class="selection-grid">
                        <?php foreach($staffs as $s): ?>
                            <label class="selection-card">
                                <input type="checkbox" name="staff_ids[]" value="<?= $s['id'] ?>" class="staff-checkbox" <?= (isset($old_input['staff_ids']) && in_array($s['id'], $old_input['staff_ids'])) ? 'checked' : '' ?>>
                                <div class="card-content">
                                    <?php if($s['image_path']): ?>
                                        <img src="<?= htmlspecialchars($s['image_path']) ?>" alt="Staff" style="border-radius:50%; aspect-ratio:1/1;">
                                    <?php else: ?>
                                        <div class="img-placeholder" style="border-radius:50%; aspect-ratio:1/1;">ไม่มีรูปโปรไฟล์</div>
                                    <?php endif; ?>
                                    <div style="font-size:0.9rem; margin-top:5px; line-height:1.2;"><?= htmlspecialchars($s['name']) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <div class="form-group" style="margin-top: 25px;">
                    <label style="font-size:1.1rem; color:var(--primary); margin-bottom:10px;">► ต้องการอุปกรณ์เสริมเพิ่มหรือไม่? (เลือกกี่ชิ้นก็ได้ - ระบบจะตัดสต๊อกทันที)</label>
                    <?php if(!empty($equipments)): ?>
                        <div style="background:var(--bg); border:1px solid var(--border); padding:15px; border-radius:8px;">
                            <?php foreach($equipments as $eq): ?>
                                <?php $out_of_stock = $eq['stock'] <= 0; ?>
                                <label style="display:block; margin-bottom:12px; cursor:<?= $out_of_stock ? 'not-allowed' : 'pointer' ?>; <?= $out_of_stock ? 'opacity:0.4;' : '' ?>">
                                    <input type="checkbox" name="equipments[]" value="<?= $eq['id'] ?>" <?= $out_of_stock ? 'disabled' : '' ?> <?= (isset($old_input['equipments']) && in_array($eq['id'], $old_input['equipments'])) ? 'checked' : '' ?> style="transform:scale(1.2); margin-right:10px;">
                                    <span style="font-size:1.05rem;"><?= htmlspecialchars($eq['name']) ?></span>
                                    
                                    <?php if($out_of_stock): ?>
                                        <small style="color:#c0392b; font-weight:bold; margin-left:10px; background:#fadbd8; padding:2px 8px; border-radius:4px;">(❌ สินค้าคงคลังหมด)</small>
                                    <?php else: ?>
                                        <small style="color:#27ae60; font-weight:bold; margin-left:10px;">(เหลือในสต๊อก <?= $eq['stock'] ?> ชิ้น)</small>
                                    <?php endif; ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <span style="color:#aaa; font-style:italic; grid-column:1/-1;">ยังไม่มีประวัติอุปกรณ์ในระบบ...</span>
                    <?php endif; ?>
                </div>
                
                <hr style="border:0; border-top:1px solid #eaeaea; margin:25px 0;">
                
                <button type="submit" class="btn" style="font-size:1.15rem; padding:15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">✅ ยืนยันการลงบันทึกการจอง</button>
            </form>
        </div>
    </div>

    <!-- Client-side Javascript Validation -->
    <script>
    document.querySelector('form').addEventListener('submit', function(e) {
        let checkedStaffs = document.querySelectorAll('.staff-checkbox:checked');
        if(checkedStaffs.length === 0) {
            e.preventDefault();
            alert('❌ โปรดพิจารณาเลือกพนักงานนวด (Therapist) อย่างน้อย 1 ท่าน เพื่อให้บริการในระบบครับผม!');
        }
    });
    </script>
</body>
</html>
