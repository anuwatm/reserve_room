<?php
require 'db.php';

$start_date = $_GET['start_date'] ?? '2020-01-01'; // For VIP, default to a wide range so it acts as "All Time" but can be filtered
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$query = "
SELECT 
    c.name,
    c.phone,
    COUNT(b.id) as total_visits,
    MAX(b.start_time) as last_visit,
    SUM(sv.price) as total_spent
FROM customers c
JOIN bookings b ON c.id = b.customer_id AND b.status != 'Cancelled' AND date(b.start_time) BETWEEN :start_date AND :end_date
JOIN services sv ON b.service_id = sv.id
GROUP BY c.id
ORDER BY total_visits DESC, total_spent DESC
LIMIT 100
";

$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ประวัติและลูกค้าประจำ (Customer Loyalty)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .report-table th, .report-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: left; }
        .report-table th { background: var(--primary); color: white; text-align: left; }
        .vip-badge { background: #f1c40f; color:#000; padding:3px 8px; border-radius:12px; font-size:0.75rem; font-weight:bold; margin-left:10px;}
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 950px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">❤️ ประวัติและลูกค้าประจำ (CRM & VIP)</h1>
            <a href="reports.php" class="btn-cancel">← กลับหน้ารวมรายงาน</a>
        </div>
        
        <div class="booking-form" style="padding: 30px;">
            <form action="" method="GET" style="display:flex; gap:15px; align-items:flex-end; margin-bottom: 20px; background: #fff; padding: 15px; border-radius:8px; border:1px solid #ddd; flex-wrap:wrap;">
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ตั้งแต่วันที่ (Start Date - ตั้งค่าเร่ิมต้นเป็นค้นหาตั้งแต่ต้น)</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ถึงวันที่ (End Date)</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <button type="submit" class="btn" style="padding: 12px 25px; font-size: 1.1rem;">ดูรายงาน 🔍</button>
            </form>

            <h2>Top 100 ลูกค้าที่มาใช้บริการบ่อยที่สุด (เฉพาะตัวกรองวันที่)</h2>
            <p style="color:#666; margin-top:0;">ข้อมูลนี้เหมาะสำหรับทีมแอดมินใช้ทำโปรโมชั่น หรือ มอบส่วนลดพิเศษให้ลูกค้า VIP ที่มียอดใช้จ่ายสูง</p>
            
            <table class="report-table">
                <thead>
                    <tr>
                        <th>อันดับ</th>
                        <th>ชื่อลูกค้าประจำ (Customer)</th>
                        <th>เบอร์โทรศัพท์ (Tel)</th>
                        <th>จำนวนครั้งที่มาในกรอบเวลา (Visits)</th>
                        <th>ยอดซื้อประเมินในกรอบเวลา (Total Spent)</th>
                        <th>มาล่าสุดเมื่อ (Last Visit)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($reports)): ?>
                        <tr><td colspan="6" style="text-align:center;">ยังไม่มีประวัติการจองลูกค้าเลยในช่วงเวลานี้</td></tr>
                    <?php endif; ?>
                    
                    <?php $rank = 1; foreach($reports as $r): ?>
                    <tr style="<?= $rank <= 3 ? 'background:#fffcf0;' : '' ?>">
                        <td style="text-align:center; font-weight:bold; color:#777;">#<?= $rank ?></td>
                        <td style="font-weight:bold; font-size:1.05rem;">
                            <?= htmlspecialchars($r['name']) ?>
                            <?php if($rank <= 3): ?><span class="vip-badge">🌟 VIP</span><?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($r['phone']) ?></td>
                        <td style="color:#d35400; font-weight:bold;"><?= (int)$r['total_visits'] ?> ครั้ง</td>
                        <td style="color:#2e7d32; font-weight:bold;">฿<?= number_format((float)$r['total_spent']) ?></td>
                        <td style="font-size:0.9rem; color:#555;"><?= date('d / m / Y', strtotime($r['last_visit'])) ?></td>
                    </tr>
                    <?php $rank++; endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
