<?php
require 'db.php';

// รับค่าช่วงวันที่ กำหนดค่าเริ่มต้นเป็นวันแรกถึงวันสุดท้ายของเดือนปัจจุบัน
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$query = "
SELECT 
    strftime('%Y-%m-%d', b.start_time) as booking_date,
    COUNT(b.id) as total_bookings,
    SUM(sv.price) as expected_revenue
FROM bookings b
JOIN services sv ON b.service_id = sv.id
WHERE b.status != 'Cancelled' AND date(b.start_time) BETWEEN :start_date AND :end_date
GROUP BY booking_date
ORDER BY booking_date DESC
";

$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

$grand_jobs = 0;
$grand_revenue = 0;
foreach($reports as $r) {
    $grand_jobs += (int)$r['total_bookings'];
    $grand_revenue += (float)$r['expected_revenue'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานสรุปยอดรายรับ (Revenue Report)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .report-table th, .report-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: center; }
        .report-table th { background: var(--primary); color: white; }
        .summary-box { background: #fdf5e6; padding: 20px; border-radius: 8px; border: 2px solid #f39c12; display: flex; justify-content: space-around; text-align: center; margin-bottom: 25px; }
        .summary-box h3 { margin: 0 0 5px; color: var(--text); font-size: 1rem; }
        .summary-box .val { font-size: 1.8rem; font-weight: bold; color: #d35400; }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 900px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">💰 รายงานสรุปยอดรายรับ</h1>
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

            <div class="summary-box">
                <div>
                    <h3>จำนวนรับลูกค้าทั้งหมดในช่วงนี้</h3>
                    <div class="val" style="color:#d35400;"><?= number_format($grand_jobs) ?> <span style="font-size:1rem;">คิว</span></div>
                </div>
                <div>
                    <h3>รายได้รวมประเมินขั้นต่ำงวดนี้</h3>
                    <div class="val" style="color: #2e7d32;">฿<?= number_format($grand_revenue) ?></div>
                </div>
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>วันที่ (Date)</th>
                        <th>จำนวนคิวลูกค้า (Bookings)</th>
                        <th>รายรับประเมินตามราคาคอร์ส (Calculated Revenue)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($reports)): ?>
                        <tr><td colspan="3" style="text-align:center;">ยังไม่มีประวัติรายรับในช่วงวันที่นี้..</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($reports as $r): ?>
                    <tr>
                        <td style="font-weight:bold;"><?= date('d / m / Y', strtotime($r['booking_date'])) ?></td>
                        <td><?= (int)$r['total_bookings'] ?> บิลจอง</td>
                        <td style="color:#2e7d32; font-weight:bold; font-size:1.15rem;">฿<?= number_format((float)$r['expected_revenue']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
