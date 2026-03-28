<?php
require 'db.php';

// จัดการบันทึกห้องสปาใหม่ (Create)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['room_name']);
    $image_path = null;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && getimagesize($_FILES['image']['tmp_name']) !== false) {
            $upload_dir = __DIR__ . '/content/rooms/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_filename = uniqid('room_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                $image_path = 'content/rooms/' . $new_filename;
            }
        }
    }

    $stmt = $db->prepare("INSERT INTO rooms (room_name, status, image_path) VALUES (?, 'Active', ?)");
    $stmt->execute([$name, $image_path]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'สำเร็จ!', text: 'เพิ่มห้องสปาใหม่สำเร็จ', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_rooms.php'; });</script></body></html>";
    exit;
}

// จัดการอัปเดตห้องสปา (Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)$_POST['id'];
    $name = trim($_POST['room_name']);
    $status = $_POST['status'];
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && getimagesize($_FILES['image']['tmp_name']) !== false) {
            $upload_dir = __DIR__ . '/content/rooms/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_filename = uniqid('room_') . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $new_filename)) {
                $image_path = 'content/rooms/' . $new_filename;
                $stmt = $db->prepare("UPDATE rooms SET room_name=?, status=?, image_path=? WHERE id=?");
                $stmt->execute([$name, $status, $image_path, $id]);
            }
        }
    } else {
        $stmt = $db->prepare("UPDATE rooms SET room_name=?, status=? WHERE id=?");
        $stmt->execute([$name, $status, $id]);
    }
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'อัปเดตข้อมูลสำเร็จ!', text: 'แก้ไขข้อมูลห้องสปาเรียบร้อย', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_rooms.php'; });</script></body></html>";
    exit;
}

// จัดการลบห้องสปา
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = (int)$_POST['id'];
    
    $stmt = $db->prepare("SELECT image_path FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    $oldData = $stmt->fetch();
    if($oldData && $oldData['image_path'] && file_exists(__DIR__ . '/' . $oldData['image_path'])) {
        @unlink(__DIR__ . '/' . $oldData['image_path']);
    }

    $stmt = $db->prepare("DELETE FROM rooms WHERE id = ?");
    $stmt->execute([$id]);
    echo "<!DOCTYPE html><html><head><script src=\"https://cdn.jsdelivr.net/npm/sweetalert2@11\"></script></head><body><script>Swal.fire({title: 'ลบข้อมูลสำเร็จ!', text: 'ลบห้องสปาออกจากระบบแล้ว', icon: 'success', timer: 2000, showConfirmButton: false}).then(() => { window.location.href='admin_rooms.php'; });</script></body></html>";
    exit;
}

$rooms_res = $db->query("SELECT * FROM rooms ORDER BY id DESC");
$rooms = $rooms_res ? $rooms_res->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการห้องสปา (Rooms)</title>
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
            <h1 style="margin:0;">🚪 ผู้ดูแล: จัดการห้องสปา (Rooms)</h1>
            <a href="settings.php" class="btn-cancel">← กลับหน้าตั้งค่า</a>
        </div>
        
        <div class="booking-form">
            <h2 style="margin-bottom:15px;">เพิ่มห้องสปาใหม่</h2>
            <form action="admin_rooms.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group" style="display:flex; gap:15px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:250px;">
                        <label>ชื่อห้องสปา (Room Name)</label>
                        <input type="text" name="room_name" placeholder="เช่น Room A, ห้องนวดคู่ VIP" required>
                    </div>
                    <div style="flex:1; min-width:250px;">
                        <label>อัปโหลดภาพบรรยากาศห้อง</label>
                        <input type="file" name="image" accept="image/png, image/jpeg, image/webp" style="padding:10px; border:1px solid #ddd; border-radius:4px; width:100%;">
                    </div>
                </div>
                
                <button type="submit" class="btn">บันทึกข้อมูลห้อง</button>
            </form>

            <hr style="border:0; border-top:1px solid #ddd; margin:30px 0;">

            <h2 style="margin-bottom:15px;">รายชื่อห้องสปาในระบบ (<?= count($rooms) ?> ห้อง)</h2>
            <table style="width:100%; border-collapse:collapse; margin-top:10px;">
                <thead>
                    <tr style="background:var(--primary); color:white; text-align:left;">
                        <th style="padding:10px;" width="80">ภาพห้อง</th>
                        <th style="padding:10px;">ชื่อห้อง (Room Name)</th>
                        <th style="padding:10px;">สถานะ</th>
                        <th style="padding:10px;" width="150">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($rooms)): ?>
                        <tr><td colspan="4" style="text-align:center; padding:25px; color:#888;">ยังไม่มีข้อมูลห้องสปาในระบบ...</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($rooms as $r): ?>
                    <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px;">
                            <?php if($r['image_path']): ?>
                                <img src="<?= htmlspecialchars($r['image_path']) ?>" alt="Room" style="width:70px; height:50px; border-radius:6px; object-fit:cover;">
                            <?php else: ?>
                                <div style="width:70px; height:50px; border-radius:6px; background:#ddd; display:inline-block;"></div>
                            <?php endif; ?>
                        </td>
                        <td style="padding:10px; font-weight:bold; font-size:1.05rem;"><?= htmlspecialchars($r['room_name']) ?></td>
                        <td style="padding:10px;">
                            <span style="color: <?= $r['status'] == 'Active' ? 'green' : 'red' ?>; font-weight:bold;">
                                <?= htmlspecialchars($r['status']) ?>
                            </span>
                        </td>
                        <td style="padding:10px; display:flex; gap:5px;">
                            <button type="button" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;" onclick='openEditModal(<?= json_encode($r) ?>)'>แก้ไข</button>
                            <form action="" method="POST">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button type="button" class="btn-cancel" style="padding:6px 12px; font-size:0.85rem;" onclick="confirmDelete(this, 'ยืนยันที่จะลบห้องนี้ (ประวัติเก่าจะหายหมด)?')">ลบ</button>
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
            <h2 style="margin-top:0;">✏️ แก้ไขข้อมูลห้องสปา</h2>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label>ชื่อห้องสปา (Room Name)</label>
                    <input type="text" name="room_name" id="edit_name" required>
                </div>

                <div class="form-group">
                    <label>สถานะ (Status)</label>
                    <select name="status" id="edit_status" style="width:100%; padding:10px; font-size:1rem; border:1px solid #ddd; border-radius:4px;">
                        <option value="Active">Active (เปิดใช้งาน)</option>
                        <option value="Inactive">Inactive (ปิดปรับปรุง)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>อัปโหลดภาพห้องใหม่ (ปล่อยว่างถ้าไม่เปลี่ยน)</label>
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
        function openEditModal(room) {
            document.getElementById('edit_id').value = room.id;
            document.getElementById('edit_name').value = room.room_name;
            document.getElementById('edit_status').value = room.status;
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
