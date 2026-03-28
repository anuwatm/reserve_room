<?php
require 'db.php';

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$query = "
SELECT 
    r.id,
    r.room_name,
    r.image_path,
    COUNT(b.id) as total_uses,
    SUM(sv.duration_minutes) as total_minutes
FROM rooms r
LEFT JOIN bookings b ON r.id = b.room_id AND b.status != 'Cancelled' AND date(b.start_time) BETWEEN :start_date AND :end_date
LEFT JOIN services sv ON b.service_id = sv.id
GROUP BY r.id
ORDER BY total_uses DESC, total_minutes DESC
";

$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สถิติการใช้ห้องสปา (Room Utilization)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .report-table th, .report-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: center; }
        .report-table th { background: var(--primary); color: white; }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 900px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">🚪 สถิติการใช้ห้องสปา</h1>
            <a href="reports.php" class="btn-cancel">← กลับหน้ารวมรายงาน</a>
        </div>
        
        <div class="booking-form" style="padding: 30px;">
            <form action="" method="GET" style="display:flex; gap:15px; align-items:flex-end; margin-bottom: 20px; background: #fff; padding: 15px; border-radius:8px; border:1px solid #ddd; flex-wrap:wrap;">
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ตั้งแต่วันที่ (Start Date)</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ถึงวันที่ (End Date)</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <button type="submit" class="btn" style="padding: 12px 25px; font-size: 1.1rem;">ดูรายงาน 🔍</button>
            </form>

            <table class="report-table">
                <thead>
                    <tr>
                        <th width="80">ภาพห้อง</th>
                        <th style="text-align:left;">ชื่อห้อง (Room Name)</th>
                        <th>จำนวนรอบการใช้งาน (Times Used)</th>
                        <th>ระยะเวลาที่ถูกใช้งานรวม (ชั่วโมง)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reports as $r): ?>
                    <tr>
                        <td>
                            <?php if($r['image_path']): ?>
                                <img src="<?= htmlspecialchars($r['image_path']) ?>" alt="Room" style="width:60px; height:45px; object-fit:cover; border-radius:6px;">
                            <?php else: ?>
                                <div style="width:60px; height:45px; border-radius:6px; background:#eee;"></div>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:left; font-weight:bold;"><?= htmlspecialchars($r['room_name']) ?></td>
                        <td style="font-size:1.1rem; color: #d35400;"><strong><?= (int)$r['total_uses'] ?> คิวจอง</strong></td>
                        <td><?= number_format((int)$r['total_minutes'] / 60, 1) ?> ชม.</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
