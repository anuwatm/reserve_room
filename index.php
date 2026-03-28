<?php
require 'db.php';

$date = $_GET['date'] ?? date('Y-m-d');

// ดึงภาพรวมห้องบริการเพื่อสรุปสถานะ
$roomsData = $db->query("SELECT id, room_name, status FROM rooms")->fetchAll(PDO::FETCH_ASSOC);

// เช็คสินค้า/อุปกรณ์ใกล้หมดสต๊อก
$low_stock = $db->query("SELECT name, stock FROM equipments WHERE stock <= low_stock_threshold")->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลห้องทั้งหมด
$rooms = $db->query("SELECT * FROM rooms WHERE status = 'Active'")->fetchAll(PDO::FETCH_ASSOC);

// ดึงการจองของ "วันที่เลือก" พร้อมใช้ Subquery รวบรวมรายชื่อหมอนวด (Group Therapist)
$stmt = $db->prepare("
    SELECT b.*, c.name as customer_name, c.phone as customer_phone, sv.name as service_name, sv.duration_minutes as service_duration, sv.price as service_price,
    (
        SELECT GROUP_CONCAT(s2.name, ', ') 
        FROM booking_staffs bs 
        JOIN staffs s2 ON bs.staff_id = s2.id 
        WHERE bs.booking_id = b.id
    ) as staff_name,
    (
        SELECT GROUP_CONCAT(e.name, ', ')
        FROM booking_equipments be
        JOIN equipments e ON be.equipment_id = e.id
        WHERE be.booking_id = b.id
    ) as equipment_names
    FROM bookings b
    JOIN customers c ON b.customer_id = c.id
    JOIN services sv ON b.service_id = sv.id
    WHERE date(b.start_time) = ? AND b.status != 'Cancelled'
    ORDER BY b.start_time ASC
");
$stmt->execute([$date]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// จัดกลุ่มคิวจองตาม ID ของห้อง
$roomBookings = [];
foreach($bookings as $b) {
    $roomBookings[$b['room_id']][] = $b;
}

// ดึงข้อมูลเวลาจากตาราง Settings
$settings = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
$open_time_str = $settings['open_time'] ?? '10:00';
$close_time_str = $settings['close_time'] ?? '22:00';

$open_parts = explode(':', $open_time_str);
$close_parts = explode(':', $close_time_str);

$open_hour = (int)$open_parts[0];
$open_min = (int)$open_parts[1];
$open_total_minutes_start = ($open_hour * 60) + $open_min;

$close_hour = (int)$close_parts[0];
$close_min = (int)$close_parts[1];
$close_total_minutes_start = ($close_hour * 60) + $close_min;

$total_minutes = $close_total_minutes_start - $open_total_minutes_start;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Timeline Dashboard - <?= htmlspecialchars($date) ?></title>
    <link rel="stylesheet" href="style.css">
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
    
    <?php if (isset($_SESSION['flash_success'])): ?>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script>
            document.addEventListener("DOMContentLoaded", function() {
                Swal.fire({
                    title: 'สำเร็จ!',
                    text: '<?= addslashes($_SESSION['flash_success']) ?>',
                    icon: 'success',
                    timer: 2500,
                    showConfirmButton: false
                });
            });
        </script>
        <?php unset($_SESSION['flash_success']); ?>
    <?php endif; ?>

    <div class="dashboard-container">

        <!-- ⚠️ แจ้งเตือนสินค้าคงคลัง (Low Stock Alert Message) -->
        <?php if(count($low_stock) > 0): ?>
            <?php 
                $low_names = array_map(function($ls) { return "{$ls['name']} (เหลือ {$ls['stock']} ชิ้น)"; }, $low_stock);
                $alert_msg = "⚠️ ระบบอัตโนมัติแจ้งเตือน! พร็อพหรืออุปกรณ์สปาใกล้หมดสต๊อก:\\n\\n- " . implode("\\n- ", $low_names) . "\\n\\nกรุณาเข้าไปซิงค์ข้อมูลที่ 'ตั้งค่าร้าน > พร็อพอุปกรณ์' เพื่อเติมสต๊อกด่วนครับ!";
            ?>
            <script>
                alert("<?= $alert_msg ?>");
            </script>
        <?php endif; ?>

        <!-- ส่วนของ Dashboard Header หลัก -->
        <div class="dashboard-header flex-header" style="flex-wrap: wrap;">
            <div>
                <h1>Spa Timeline Dashboard</h1>
                <p>ตารางคิวเวลาประจำวันที่ <strong><?= date('d M Y', strtotime($date)) ?></strong><br>
                <small style="color:#aaa;">(เวลาทำการ: <?= $open_time_str ?> - <?= $close_time_str ?> น.)</small></p>
            </div>
            
            <div class="header-actions">
                <form action="index.php" method="GET" class="date-selector">
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" onchange="this.form.submit()">
                    <noscript><button type="submit">ดูข้อมูล</button></noscript>
                </form>
                <a href="settings.php" class="btn btn-outline" style="padding: 10px 20px; width: auto; font-size: 0.95rem; margin: 0;">⚙️ ตั้งค่าร้าน</a>
                <a href="reports.php" class="btn btn-outline" style="padding: 10px 20px; width: auto; font-size: 0.95rem; margin: 0;">📊 ศูนย์รวมรายงาน (Reports)</a>
                <a href="new_booking.php" class="btn btn-new">➕ เพิ่มการจองใหม่</a>
            </div>
        </div>

        <div class="timeline-container">
            <!-- Header แกนเวลา -->
            <div class="timeline-header">
                <div class="room-label-header">ชื่อห้อง/สถานที่</div>
                <div class="time-slots-header">
                    <?php for($h=$open_hour; $h<=$close_hour; $h++): ?>
                        <?php 
                        $offset_minutes = ($h * 60) - $open_total_minutes_start;
                        // ถ้าชั่วโมงนี้เลยเวลาปิดไปแล้ว ไม่ต้องวาด (ตัดทอนให้จบที่เวลาปิดพอดี)
                        if ($offset_minutes >= 0 && $offset_minutes <= $total_minutes):
                            $left_percent = ($offset_minutes / $total_minutes) * 100; 
                        ?>
                        <div class="time-slot-label" style="left: <?= $left_percent ?>%;"><?= str_pad($h, 2, '0', STR_PAD_LEFT) ?>:00</div>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            </div>
            
            <!-- แกนเวลาแต่ละห้อง -->
            <div class="timeline-body">
                <?php foreach($rooms as $room): ?>
                <div class="timeline-row">
                    <div class="room-label"><?= htmlspecialchars($room['room_name']) ?></div>
                    <div class="time-track">
                        <!-- เส้นตารางเวลา (Grid Lines) -->
                        <?php 
                        // Precalculate Grid Lines (ลดภาระ CPU ในการคำนวณลูปซ้อนลูปทุกๆ ห้อง)
                        if (!isset($cached_grid_lines)) {
                            $cached_grid_lines = '';
                            for($h = $open_hour; $h <= $close_hour; $h++) {
                                $offset_minutes = ($h * 60) - $open_total_minutes_start;
                                if ($offset_minutes >= 0 && $offset_minutes <= $total_minutes) {
                                    $left_percent = ($offset_minutes / $total_minutes) * 100; 
                                    $cached_grid_lines .= '<div class="grid-line" style="left: '.$left_percent.'%;"></div>';
                                }
                            }
                        }
                        echo $cached_grid_lines;
                        ?>

                        <!-- แถบการจอง (Booking Blocks) -->
                        <?php 
                        if(isset($roomBookings[$room['id']])):
                            foreach($roomBookings[$room['id']] as $b):
                                $start_timestamp = strtotime($b['start_time']);
                                $end_timestamp = strtotime($b['end_time']);
                                
                                // คำนวณเป็นนาทีนับจากเที่ยงคืน
                                $start_hour_min = date('H', $start_timestamp) * 60 + date('i', $start_timestamp);
                                
                                $start_offset = $start_hour_min - $open_total_minutes_start;
                                $duration = ($end_timestamp - $start_timestamp) / 60;
                                
                                // ป้องกันถ้าการจองเกินเวลาเปิด-ปิดร้าน ให้ตัดทอนแค่ช่วงเวลาที่มองเห็นได้
                                if ($start_offset < 0) {
                                    $duration += $start_offset;
                                    $start_offset = 0;
                                }
                                if ($start_offset + $duration > $total_minutes) {
                                    $duration = $total_minutes - $start_offset;
                                }
                                
                                // หากรายการอยู่ในช่วงเวลาทำการ ให้แสดงผล
                                if ($duration > 0 && $start_offset < $total_minutes):
                                    $left_percent = ($start_offset / $total_minutes) * 100;
                                    $width_percent = ($duration / $total_minutes) * 100;
                                    $b_data = [
                                        'id' => $b['id'],
                                        'customer_name' => htmlspecialchars($b['customer_name']),
                                        'customer_phone' => htmlspecialchars($b['customer_phone']),
                                        'service_name' => htmlspecialchars($b['service_name']),
                                        'duration' => $b['service_duration'],
                                        'price' => number_format($b['service_price'], 0),
                                        'staff_name' => htmlspecialchars($b['staff_name']),
                                        'equipments' => $b['equipment_names'] ? htmlspecialchars($b['equipment_names']) : 'ไม่ได้ระบุอุปกรณ์เสริม',
                                        'time_period' => date('H:i', $start_timestamp) . " - " . date('H:i', $end_timestamp) . " น."
                                    ];
                                    $json_data = htmlspecialchars(json_encode($b_data), ENT_QUOTES, 'UTF-8');
                        ?>
                                    <div class="booking-bar" style="left: <?= $left_percent ?>%; width: <?= $width_percent ?>%; cursor: pointer;" onclick="showBookingDetails(<?= $json_data ?>)">
                                        <span class="bar-text">👤 <?= htmlspecialchars($b['customer_name']) ?></span>
                                    </div>
                        <?php 
                                endif;
                            endforeach;
                        endif; 
                        ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <form id="cancelForm" action="cancel_booking.php" method="POST" style="display:none;">
            <input type="hidden" name="booking_id" id="cancel_booking_id">
        </form>
    </div>

    <!-- Script ควบคุมการยกเลิก -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        function showBookingDetails(data) {
            let htmlContent = `
                <div style="text-align:left; font-size:1.05rem; line-height:1.6; color:#444;">
                    <p style="border-bottom:1px solid #eee; padding-bottom:10px; margin-bottom:10px;">
                        <strong>เวลาใช้บริการ:</strong> <span style="color:#d35400; font-weight:bold;">${data.time_period}</span><br>
                        <strong>ลูกค้า:</strong> ${data.customer_name} <br>
                        <strong>เบอร์ติดต่อ:</strong> ${data.customer_phone}
                    </p>
                    <p style="margin-bottom:10px;">
                        <strong>แพ็กเกจ:</strong> ${data.service_name} (${data.duration} นาที)<br>
                        <strong>ยอดสุทธิ:</strong> ${data.price} บาท<br>
                        <strong>หมอนวดที่ดูแล:</strong> ${data.staff_name}
                    </p>
                    <p style="background:#f9f9f9; padding:10px; border-radius:6px; font-size:0.95rem; margin-top:15px;">
                        <strong>อุปกรณ์เสริม (เบิกใช้งาน):</strong><br> <span style="color:#555;">${data.equipments}</span>
                    </p>
                </div>
            `;

            Swal.fire({
                title: '📋 รายละเอียดคิวจอง',
                html: htmlContent,
                showCancelButton: true,
                showDenyButton: true,
                showConfirmButton: false,
                denyButtonText: '🗑️ ลบคิวนี้ทิ้ง',
                denyButtonColor: '#d33',
                cancelButtonText: 'ปิดหน้าต่าง',
                cancelButtonColor: '#aaa'
            }).then((result) => {
                if (result.isDenied) {
                    Swal.fire({
                        title: 'ยืนยันการลบคิว?',
                        text: "ลบคิวของ " + data.customer_name + " ใช่หรือไม่? (สต๊อกอุปกรณ์ที่ถูกเบิกไป จะถูกตีกลับคืนเข้าระบบกึ่งอัตโนมัติ)",
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#d33',
                        cancelButtonColor: '#3085d6',
                        confirmButtonText: 'ลบทิ้งถาวร!',
                        cancelButtonText: 'ยกเลิก'
                    }).then((submitResult) => {
                        if (submitResult.isConfirmed) {
                            document.getElementById('cancel_booking_id').value = data.id;
                            document.getElementById('cancelForm').submit();
                        }
                    });
                }
            });
        }
    </script>
</body>
</html>
