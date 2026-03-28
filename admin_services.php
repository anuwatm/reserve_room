<?php
require 'db.php';

// จัดการบันทึกบริการใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $duration = (int)$_POST['duration_minutes'];
    $price = (float)$_POST['price'];
    $commission = (float)$_POST['commission'];

    $stmt = $db->prepare("INSERT INTO services (name, duration_minutes, price, commission) VALUES (?, ?, ?, ?)");
    $stmt->execute([$name, $duration, $price, $commission]);
    
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'สำเร็จ!', text: 'เพิ่มบริการใหม่สำเร็จ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_services.php'; });</script></body></html>";
    exit;
}

// จัดการอัปเดตบริการ (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $duration = (int)$_POST['duration_minutes'];
    $price = (float)$_POST['price'];
    $commission = (float)$_POST['commission'];

    $stmt = $db->prepare("UPDATE services SET name=?, duration_minutes=?, price=?, commission=? WHERE id=?");
    $stmt->execute([$name, $duration, $price, $commission, $id]);
    
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'อัปเดตข้อมูลสำเร็จ!', text: 'แก้ไขแพ็กเกจบริการสำเร็จ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_services.php'; });</script></body></html>";
    exit;
}

// จัดการลบบริการ
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    $stmt = $db->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([$id]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'ลบข้อมูลสำเร็จ!', text: 'ลบบริการออกจากระบบแล้ว', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_services.php'; });</script></body></html>";
    exit;
}

$services_res = $db->query("SELECT * FROM services ORDER BY id DESC");
$services = $services_res ? $services_res->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการประเภทบริการ (Services)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
        .modal.active { display:flex; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:450px; box-shadow:0 10px 25px rgba(0,0,0,0.2); }
    </style>
</head>
<body>
    <div class="container-center">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">💆‍♀️ ผู้ดูแล: จัดการประเภทบริการรายคอร์ส</h1>
            <a href="settings.php" class="btn-cancel">← กลับหน้าตั้งค่าร้าน</a>
        </div>
        
        <div class="booking-form">
            <h2 style="margin-bottom:15px;">เพิ่มบริการใหม่ (Service/Course)</h2>
            <form action="admin_services.php" method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label>ชื่อบริการนวด / สปา</label>
                    <input type="text" name="name" placeholder="เช่น นวดแผนไทย, นวดอโรม่า, ขัดผิว" required>
                </div>
                
                <div class="form-group" style="display:flex; gap:15px;">
                    <div style="flex:1;">
                        <label>ใช้เวลา (นาที)</label>
                        <input type="number" name="duration_minutes" placeholder="เช่น 60, 90" min="15" step="15" required>
                    </div>
                    <div style="flex:1;">
                        <label>ราคาเริ่มต้น (บาท)</label>
                        <input type="number" name="price" placeholder="เช่น 500" min="0" step="10" required>
                    </div>
                    <div style="flex:1;">
                        <label>ส่วนแบ่งหมอนวด (บาท)</label>
                        <input type="number" name="commission" placeholder="เช่น 100" min="0" step="10" required>
                    </div>
                </div>
                
                <button type="submit" class="btn">บันทึกเป็กเกจนี้</button>
            </form>

            <hr style="border:0; border-top:1px solid #ddd; margin:30px 0;">

            <h2 style="margin-bottom:15px;">แพ็กเกจบริการในระบบ (<?= count($services) ?> รูปแบบ)</h2>
            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                <thead>
                    <tr style="background:var(--primary); color:white; text-align:left;">
                        <th style="padding:10px;">ชื่อบริการ</th>
                        <th style="padding:10px;">ระยะเวลา</th>
                        <th style="padding:10px;">ราคาเริ่มต้น (ขั้นต่ำ)</th>
                        <th style="padding:10px;">ส่วนแบ่ง (Commission)</th>
                        <th style="padding:10px;" width="150">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($services)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:25px; color:#888;">ยังไม่มีประวัติแพ็กเกจบริการในระบบ...</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($services as $sv): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px;"><strong><?= htmlspecialchars($sv['name']) ?></strong></td>
                        <td style="padding:10px;"><?= htmlspecialchars($sv['duration_minutes']) ?> นาที</td>
                        <td style="padding:10px; color:var(--primary); font-weight:bold;">฿<?= number_format($sv['price']) ?></td>
                        <td style="padding:10px; color:#2e7d32; font-weight:bold;">฿<?= number_format($sv['commission'] ?? 0) ?></td>
                        <td style="padding:10px; display:flex; gap:5px;">
                            <button type="button" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;" onclick='openEditModal(<?= json_encode($sv) ?>)'>แก้ไข</button>

                            <form action="" method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $sv['id'] ?>">
                                <button type="button" class="btn-cancel" style="padding:6px 12px; font-size:0.85rem;" onclick="confirmDelete(this, 'ยืนยันที่จะลบบริการนี้ (หากลบ ประวัติของลูกค้าที่เคยใช้อาจเชื่อมต่อไม่สมบูรณ์)?')">ลบ</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <h2 style="margin-top:0;">✏️ แก้ไขแพ็กเกจบริการ</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>ชื่อบริการนวด / สปา</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>

                <div class="form-group" style="display:flex; gap:15px;">
                    <div style="flex:1;">
                        <label>ใช้เวลา (นาที)</label>
                        <input type="number" name="duration_minutes" id="edit_duration" min="15" step="15" required>
                    </div>
                    <div style="flex:1;">
                        <label>ราคาเริ่มต้น (บาท)</label>
                        <input type="number" name="price" id="edit_price" min="0" step="10" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>ส่วนแบ่งหมอนวด (บาท)</label>
                    <input type="number" name="commission" id="edit_commission" min="0" step="10" required>
                </div>

                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn" style="flex:1;">บันทึกการแก้ไข</button>
                    <button type="button" class="btn-cancel" style="flex:1;" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(service) {
            document.getElementById('edit_id').value = service.id;
            document.getElementById('edit_name').value = service.name;
            document.getElementById('edit_duration').value = service.duration_minutes;
            document.getElementById('edit_price').value = service.price;
            document.getElementById('edit_commission').value = service.commission || 0;
            document.getElementById('editModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
        }

        function confirmDelete(btn, msg) {
            Swal.fire({
                title: 'ยืนยันที่จะลบ?',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'ลบทิ้ง!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    btn.closest('form').submit();
                }
            })
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
