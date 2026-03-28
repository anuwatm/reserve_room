<?php
require 'db.php';

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$query = "
SELECT 
    e.id,
    e.name,
    COUNT(be.id) as total_uses
FROM equipments e
LEFT JOIN booking_equipments be ON e.id = be.equipment_id
LEFT JOIN bookings b ON be.booking_id = b.id AND b.status != 'Cancelled' AND date(b.start_time) BETWEEN :start_date AND :end_date
GROUP BY e.id
ORDER BY total_uses DESC
";

$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ยอดการเบิกใช้อุปกรณ์เสริม (Equipment Usage)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .report-table th, .report-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: left; }
        .report-table th { background: var(--primary); color: white; text-align: center; }
        .bar { background: #3498db; height: 10px; border-radius: 5px; margin-top:5px; transition: width 0.5s;}
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 900px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">📦 ยอดการเบิกใช้อุปกรณ์เสริม (Inventory Check)</h1>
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
                        <th width="80">รหัส</th>
                        <th width="40%">ชื่ออุปกรณ์ (Item)</th>
                        <th>ยอดเบิกใช้ (Usage Count) / ความถี่</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $max_uses = 1;
                    foreach($reports as $r) {
                        if((int)$r['total_uses'] > $max_uses) $max_uses = (int)$r['total_uses'];
                    }
                    ?>
                    
                    <?php foreach($reports as $r): 
                        $pct = ((int)$r['total_uses'] / $max_uses) * 100;
                    ?>
                    <tr>
                        <td style="text-align: center; color:#aaa;">#<?= $r['id'] ?></td>
                        <td style="font-weight:bold; font-size:1.05rem;"><?= htmlspecialchars($r['name']) ?></td>
                        <td>
                            <strong style="color:#e67e22; font-size:1.15rem;"><?= (int)$r['total_uses'] ?> บิล</strong>
                            <div class="bar" style="width: <?= $pct ?>%;"></div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
