<?php
require 'db.php';

// จัดการบันทึกอุปกรณ์ใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $stock = (int)$_POST['stock'];
    $threshold = (int)$_POST['low_stock_threshold'];

    $stmt = $db->prepare("INSERT INTO equipments (name, stock, low_stock_threshold) VALUES (?, ?, ?)");
    $stmt->execute([$name, $stock, $threshold]);
    
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'สำเร็จ!', text: 'เพิ่มอุปกรณ์และตั้งค่าสต๊อกสำเร็จ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_equipments.php'; });</script></body></html>";
    exit;
}

// จัดการอัปเดตสต๊อกด่วน (Rapid Re-stock) [inline]
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_stock') {
    $id = (int)$_POST['id'];
    $stock = (int)$_POST['stock'];
    
    $stmt = $db->prepare("UPDATE equipments SET stock = ? WHERE id = ?");
    $stmt->execute([$stock, $id]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({toast:true, position: 'top-end', icon: 'success', title: 'อัปเดตสต๊อกเร่งด่วนเรียบร้อย', showConfirmButton: false, timer: 1500}).then(() => { window.location.href='admin_equipments.php'; });</script></body></html>";
    exit;
}

// จัดการอัปเดตข้อมูลเต็มรูปแบบ (Full Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $stock = (int)$_POST['stock'];
    $threshold = (int)$_POST['low_stock_threshold'];

    $stmt = $db->prepare("UPDATE equipments SET name=?, stock=?, low_stock_threshold=? WHERE id=?");
    $stmt->execute([$name, $stock, $threshold, $id]);
    
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'อัปเดตข้อมูลสำเร็จ!', text: 'แก้ไขข้อมูลสเปคอุปการณ์เรียบร้อย', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_equipments.php'; });</script></body></html>";
    exit;
}

// จัดการลบอุปกรณ์
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    
    $stmt = $db->prepare("DELETE FROM equipments WHERE id = ?");
    $stmt->execute([$id]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'ลบข้อมูลสำเร็จ!', text: 'ลบอุปกรณ์ออกจากระบบแล้ว', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_equipments.php'; });</script></body></html>";
    exit;
}

$equipments_res = $db->query("SELECT * FROM equipments ORDER BY id DESC");
$equipments = $equipments_res ? $equipments_res->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการอุปกรณ์สปาเสริม (Equipments)</title>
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
            <h1 style="margin:0;">📦 ผู้ดูแล: จัดการคลังอุปกรณ์สปาเสริม</h1>
            <a href="settings.php" class="btn-cancel">← กลับหน้าตั้งค่าร้าน</a>
        </div>
        
        <div class="booking-form">
            <h2 style="margin-bottom:15px;">เพิ่มอุปกรณ์ใหม่ลงคลัง</h2>
            <form action="admin_equipments.php" method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group" style="display:flex; gap:15px;">
                    <div style="flex:2;">
                        <label>ชื่ออุปกรณ์พิเศษ</label>
                        <input type="text" name="name" placeholder="เช่น ลูกประคบสมุนไพร" required>
                    </div>
                    <div style="flex:1;">
                        <label>จำนวนในสต๊อก (ชิ้น)</label>
                        <input type="number" name="stock" placeholder="0" value="10" min="0" required>
                    </div>
                    <div style="flex:1;">
                        <label>เตือนใกล้หมด (ชิ้น)</label>
                        <input type="number" name="low_stock_threshold" placeholder="5" value="5" min="1" required>
                    </div>
                </div>
                
                <button type="submit" class="btn">บันทึกอุปกรณ์</button>
            </form>

            <hr style="border:0; border-top:1px solid #ddd; margin:30px 0;">

            <h2 style="margin-bottom:15px;">อุปกรณ์ หรือของเสริมในระบบ (<?= count($equipments) ?> รูปแบบ)</h2>
            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                <thead>
                    <tr style="background:var(--primary); color:white; text-align:left;">
                        <th style="padding:10px;">รหัส</th>
                        <th style="padding:10px;">ชื่อตัวเลือกอุปกรณ์</th>
                        <th style="padding:10px;" width="180">จำนวนคงเหลือ (Stock)</th>
                        <th style="padding:10px;">จุดแจ้งเตือน</th>
                        <th style="padding:10px;" width="150">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($equipments)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:25px; color:#888;">ยังไม่มีอุปกรณ์เสริมลงทะเบียนในระบบ...</td></tr>
                    <?php endif; ?>

                    <?php foreach($equipments as $eq): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px; text-align: center; color:#aaa;">#<?= $eq['id'] ?></td>
                        <td style="padding:10px; font-weight:bold; font-size:1.05rem;"><?= htmlspecialchars($eq['name']) ?></td>
                        <td style="padding:10px;">
                            <form action="" method="POST" style="display:flex; gap:5px; align-items:center;">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                                <input type="number" name="stock" value="<?= $eq['stock'] ?? 0 ?>" style="width:60px; padding:6px; text-align:center; border:1px solid #ddd; border-radius:4px;" min="0">
                                <button type="submit" class="btn" style="padding:6px 10px; font-size:0.8rem; border-radius:4px;">ซิงค์ด่วน</button>
                            </form>
                        </td>
                        <td style="padding:10px; color:#d35400;">แจ้งเตือนเมื่อ &le; <strong><?= $eq['low_stock_threshold'] ?? 5 ?></strong></td>
                        <td style="padding:10px; display:flex; gap:5px;">
                            <button type="button" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;" onclick='openEditModal(<?= json_encode($eq) ?>)'>แก้ไข</button>

                            <form action="" method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $eq['id'] ?>">
                                <button type="button" class="btn-cancel" style="padding:6px 12px; font-size:0.85rem;" onclick="confirmDelete(this, 'ยืนยันที่จะลบตัวเลือกนี้ (ประวัติการระบุอุปกรณ์ในบิลเก่าๆ จะถูกลบด้วย)?')">ลบ</button>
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
            <h2 style="margin-top:0;">✏️ แก้ไขข้อมูลอุปกรณ์</h2>
            <form action="" method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>ชื่อรายการอุปกรณ์</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>

                <div class="form-group" style="display:flex; gap:15px;">
                    <div style="flex:1;">
                        <label>จำนวนสต๊อก (ชิ้น)</label>
                        <input type="number" name="stock" id="edit_stock" min="0" required>
                    </div>
                    <div style="flex:1;">
                        <label>จุดแจ้งเตือนใกล้หมด (ชิ้น)</label>
                        <input type="number" name="low_stock_threshold" id="edit_threshold" min="1" required>
                    </div>
                </div>

                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn" style="flex:1;">บันทึกการแก้ไข</button>
                    <button type="button" class="btn-cancel" style="flex:1;" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(eq) {
            document.getElementById('edit_id').value = eq.id;
            document.getElementById('edit_name').value = eq.name;
            document.getElementById('edit_stock').value = eq.stock || 0;
            document.getElementById('edit_threshold').value = eq.low_stock_threshold || 5;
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
