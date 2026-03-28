<?php
require 'db.php';

// จัดการบันทึกพนักงานใหม่ (Create)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name']);
    $image_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && getimagesize($_FILES['image']['tmp_name']) !== false) {
            $upload_dir = __DIR__ . '/content/employees/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_filename = uniqid('staff_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                $image_path = 'content/employees/' . $new_filename;
            }
        }
    }

    $stmt = $db->prepare("INSERT INTO staffs (name, status, image_path) VALUES (?, 'Active', ?)");
    $stmt->execute([$name, $image_path]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'สำเร็จ!', text: 'เพิ่มพนักงานใหม่สำเร็จ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_staffs.php'; });</script></body></html>";
    exit;
}

// จัดการอัปเดตพนักงาน (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['name']);
    $status = $_POST['status'];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && getimagesize($_FILES['image']['tmp_name']) !== false) {
            $upload_dir = __DIR__ . '/content/employees/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_filename = uniqid('staff_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                $image_path = 'content/employees/' . $new_filename;
                $stmt = $db->prepare("UPDATE staffs SET name=?, status=?, image_path=? WHERE id=?");
                $stmt->execute([$name, $status, $image_path, $id]);
            }
        }
    } else {
        $stmt = $db->prepare("UPDATE staffs SET name=?, status=? WHERE id=?");
        $stmt->execute([$name, $status, $id]);
    }
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'อัปเดตข้อมูลสำเร็จ!', text: 'แก้ไขข้อมูลพนักงานเรียบร้อย', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_staffs.php'; });</script></body></html>";
    exit;
}

// จัดการลบพนักงาน (Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    // ลบรูปภาพเก่าออกถ้ามี
    $stmt = $db->prepare("SELECT image_path FROM staffs WHERE id = ?");
    $stmt->execute([$id]);
    $oldData = $stmt->fetch();
    if($oldData && $oldData['image_path'] && file_exists(__DIR__ . '/' . $oldData['image_path'])) {
        @unlink(__DIR__ . '/' . $oldData['image_path']);
    }
    
    $stmt = $db->prepare("DELETE FROM staffs WHERE id = ?");
    $stmt->execute([$id]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'ลบข้อมูลสำเร็จ!', text: 'ลบพนักงานออกจากระบบแล้ว', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_staffs.php'; });</script></body></html>";
    exit;
}

$staffs_res = $db->query("SELECT * FROM staffs ORDER BY id DESC");
$staffs = $staffs_res ? $staffs_res->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการพนักงานนวด (Therapist)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal { display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; align-items:center; justify-content:center; }
        .modal.active { display:flex; }
        .modal-content { background:#fff; padding:25px; border-radius:8px; width:100%; max-width:400px; box-shadow:0 10px 25px rgba(0,0,0,0.2); }
    </style>
</head>
<body>
    <div class="container-center">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">👥 ผู้ดูแล: จัดการพนักงานนวด</h1>
            <a href="settings.php" class="btn-cancel">← กลับหน้าตั้งค่า</a>
        </div>
        
        <div class="booking-form">
            <h2 style="margin-bottom:15px;">เพิ่มพนักงานนวดคนใหม่</h2>
            <form action="admin_staffs.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group" style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:250px;">
                        <label>ชื่อ-นามสกุล หรือ นามแฝงพนักงาน</label>
                        <input type="text" name="name" placeholder="เช่น มาลี, สมศรี นวดไทย" required>
                    </div>
                    <div style="flex:1; min-width:250px;">
                        <label>อัปโหลดรูปโปรไฟล์ (พนักงาน)</label>
                        <input type="file" name="image" accept="image/png, image/jpeg, image/webp" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:100%;">
                    </div>
                </div>
                
                <button type="submit" class="btn">บันทึกพนักงาน</button>
            </form>

            <hr style="border:0; border-top:1px solid #ddd; margin:30px 0;">

            <h2 style="margin-bottom:15px;">รายชื่อพนักงานในระบบ (<?= count($staffs) ?> ท่าน)</h2>
            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                <thead>
                    <tr style="background:var(--primary); color:white; text-align:left;">
                        <th style="padding:10px;" width="60">โปรไฟล์</th>
                        <th style="padding:10px;">ชื่อพนักงานนวด</th>
                        <th style="padding:10px;">สถานะ</th>
                        <th style="padding:10px;" width="150">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($staffs)): ?>
                        <tr><td colspan="4" style="text-align:center; padding:25px; color:#888;">ยังไม่มีข้อมูลพนักงานในระบบ...</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($staffs as $s): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px;">
                            <?php if($s['image_path']): ?>
                                <img src="<?= htmlspecialchars($s['image_path']) ?>" alt="Staff" style="width:50px; height:50px; border-radius:50%; object-fit:cover;">
                            <?php else: ?>
                                <div style="width:50px; height:50px; border-radius:50%; background:#eee; display:inline-block;"></div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px; font-weight:bold; font-size:1.05rem;"><?= htmlspecialchars($s['name']) ?></td>
                        <td style="padding:10px;">
                            <span style="color: <?= $s['status'] == 'Active' ? 'green' : 'red' ?>; font-weight:bold;">
                                <?= htmlspecialchars($s['status']) ?>
                            </span>
                        </td>
                        <td style="padding:10px; display:flex; gap:5px;">
                            <button type="button" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;" onclick='openEditModal(<?= json_encode($s) ?>)'>แก้ไข</button>

                            <form action="" method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button type="button" class="btn-cancel" style="padding:6px 12px; font-size:0.85rem;" onclick="confirmDelete(this, 'ยืนยันที่จะลบพนักงานคนนี้? หากลบไปประวัติจองจะหายไปหมด')">ลบ</button>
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
            <h2 style="margin-top:0;">✏️ แก้ไขข้อมูลพนักงาน</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>ชื่อ-นามสกุล หรือ นามแฝงพนักงาน</label>
                    <input type="text" name="name" id="edit_name" required>
                </div>

                <div class="form-group">
                    <label>สถานะพนักงาน (Status)</label>
                    <select name="status" id="edit_status" style="width:100%; padding:10px; font-size:1rem; border:1px solid #ddd; border-radius:4px;">
                        <option value="Active">Active (รับงานปกติ)</option>
                        <option value="Inactive">Inactive (ลาพัก/ระงับงาน)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>อัปโหลดรูปโปรไฟล์ใหม่ (ปล่อยว่างถ้าไม่เปลี่ยน)</label>
                    <input type="file" name="image" accept="image/png, image/jpeg, image/webp" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:100%;">
                </div>

                <div style="display:flex; gap:10px; margin-top:20px;">
                    <button type="submit" class="btn" style="flex:1;">บันทึกการแก้ไข</button>
                    <button type="button" class="btn-cancel" style="flex:1;" onclick="closeEditModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openEditModal(staff) {
            document.getElementById('edit_id').value = staff.id;
            document.getElementById('edit_name').value = staff.name;
            document.getElementById('edit_status').value = staff.status;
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
