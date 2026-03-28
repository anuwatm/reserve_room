<?php
require 'db.php';

$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$query = "
SELECT 
    s.id, 
    s.name, 
    s.image_path,
    COUNT(b.id) as total_jobs,
    SUM(sv.duration_minutes) as total_minutes,
    SUM(sv.commission) as total_commission
FROM staffs s
LEFT JOIN booking_staffs bs ON s.id = bs.staff_id
LEFT JOIN bookings b ON bs.booking_id = b.id AND b.status != 'Cancelled' AND date(b.start_time) BETWEEN :start_date AND :end_date
LEFT JOIN services sv ON b.service_id = sv.id
WHERE s.status = 'Active'
GROUP BY s.id
ORDER BY total_commission DESC
";

$stmt = $db->prepare($query);
$stmt->execute(['start_date' => $start_date, 'end_date' => $end_date]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate Grand Totals
$grand_jobs = 0;
$grand_minutes = 0;
$grand_commission = 0;
foreach($reports as $r) {
    if(!is_null($r['total_jobs'])) $grand_jobs += (int)$r['total_jobs'];
    if(!is_null($r['total_minutes'])) $grand_minutes += (int)$r['total_minutes'];
    if(!is_null($r['total_commission'])) $grand_commission += (float)$r['total_commission'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานส่วนแบ่งรายได้ (Commission Report)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .report-table th, .report-table td { padding: 14px 12px; border: 1px solid var(--border); text-align: right; }
        .report-table th { background: var(--primary); color: white; text-align: center;}
        .report-table td:nth-child(2) { text-align: left; } /* Name column */
        
        .summary-box { 
            background: #f0f8f7; 
            padding: 20px; 
            border-radius: 8px; 
            border: 2px solid var(--primary); 
            display: grid; 
            grid-template-columns: 1fr 1fr 1fr; 
            text-align: center; 
            margin-bottom: 25px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
        }
        .summary-box h3 { margin: 0 0 5px; color: var(--text); font-size: 1rem; }
        .summary-box .val { font-size: 1.8rem; font-weight: bold; color: var(--primary); }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 950px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px;">
            <h1 style="margin:0;">📈 รายงานคำนวณรอบและส่วนแบ่งพนักงานงวดนี้</h1>
            <a href="reports.php" class="btn-cancel">← กลับหน้ารวมรายงาน</a>
        </div>
        
        <div class="booking-form" style="padding: 30px;">
            
            <form action="" method="GET" style="display:flex; gap:15px; align-items:flex-end; margin-bottom: 25px; background: #fff; padding: 15px; border-radius:8px; border:1px solid #ddd; flex-wrap:wrap;">
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ตั้งแต่วันที่ (Start Date)</label>
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                    <label>📅 ถึงวันที่ (End Date)</label>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" required style="padding: 10px; font-size:1.1rem; width:100%;">
                </div>
                <button type="submit" class="btn" style="padding: 12px 25px; font-size: 1.1rem;">ค้นรายงาน 🔍</button>
            </form>

            <h3 style="margin-top:0;">📊 ภาพรวมงวดพนักงาน วันที่ <?= date('d/m/Y', strtotime($start_date)) ?> ถึง <?= date('d/m/Y', strtotime($end_date)) ?></h3>
            <div class="summary-box">
                <div>
                    <h3>จำนวนรอบทั้งหมด (รอบ/ชิ้นงาน)</h3>
                    <div class="val"><?= number_format($grand_jobs) ?></div>
                </div>
                <div>
                    <h3>นวดรวมกันไปทั้งหมด (ชั่วโมง)</h3>
                    <div class="val"><?= number_format($grand_minutes / 60, 1) ?> <span style="font-size:1rem;">ชม.</span></div>
                </div>
                <div>
                    <h3>ยอดเปอร์เซ็นต์รวมที่ต้องจ่าย (Commission)</h3>
                    <div class="val" style="color: #2e7d32;">฿<?= number_format($grand_commission) ?></div>
                </div>
            </div>

            <table class="report-table">
                <thead>
                    <tr>
                        <th width="70">รูป</th>
                        <th>ชื่อพนักงาน (Therapist)</th>
                        <th>จำนวนรอบให้บริการ (Jobs)</th>
                        <th>ระยะเวลาปฏิบัติงานจริง (ชม.)</th>
                        <th>ส่วนแบ่งรายได้ (Commission)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($reports)): ?>
                        <tr><td colspan="5" style="text-align:center;">ยังไม่มีข้อมูลพนักงาน หรือ ไม่มีประวัติการจองในช่วงวันที่นี้</td></tr>
                    <?php endif; ?>
                    
                    <?php foreach($reports as $r): ?>
                    <tr>
                        <td style="text-align: center;">
                            <?php if($r['image_path']): ?>
                                <img src="<?= htmlspecialchars($r['image_path']) ?>" alt="Profile" style="width:45px; height:45px; border-radius:50%; object-fit:cover; border:1px solid #ccc;">
                            <?php else: ?>
                                <div style="width:45px; height:45px; border-radius:50%; background:#eee; display:inline-block; border:1px solid #ccc;"></div>
                            <?php endif; ?>
                        </td>
                        <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                        <td style="background: #fafafa;"><?= (int)$r['total_jobs'] ?> งาน</td>
                        <td style="background: #fafafa;"><?= number_format((int)$r['total_minutes'] / 60, 1) ?> ชั่วโมง</td>
                        <td style="color:#2e7d32; font-weight:bold; font-size:1.15rem;">฿<?= number_format((float)$r['total_commission']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
