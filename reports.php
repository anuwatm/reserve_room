<?php
require 'db.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ศูนย์รวมรายงาน (Reports Hub)</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-menu { 
            display:grid; 
            grid-template-columns:1fr 1fr; 
            gap:20px; 
            margin-top:20px; 
        }
        .admin-card { 
            background:var(--bg); 
            border:2px solid var(--border); 
            padding:25px; 
            text-align:center; 
            border-radius:12px; 
            text-decoration:none; 
            color:var(--text); 
            transition:0.3s; 
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        .admin-card:hover { 
            border-color:var(--primary); 
            background:#f0f8f7; 
            transform:translateY(-3px); 
            box-shadow:0 6px 15px rgba(0,0,0,0.06); 
        }
        .admin-card h3 { 
            margin:0 0 8px; 
            color:var(--primary); 
            font-size: 1.25rem;
        }
        .admin-card small {
            color: #666;
            line-height: 1.4;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
    <div class="container-center" style="max-width: 900px;">
        <div class="flex-header" style="background:var(--card-bg); padding:20px 30px; border-radius:12px; margin-bottom:20px; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
            <h1 style="margin:0;">📊 ศูนย์รวมรายงานระบบ (Business Analytics)</h1>
            <a href="index.php" class="btn-cancel">← กลับแดชบอร์ดหลัก</a>
        </div>
        
        <div class="booking-form">
            <h2 style="margin-bottom:10px;">📉 รายงานข้อมูลเชิงลึก (Insight Reports)</h2>
            <p style="color:#666; margin-top:0;">คลิกเลือกประเภทรายงานที่คุณต้องการดูข้อมูลสรุปย้อนหลัง</p>
            
            <div class="admin-menu">
                <a href="report_revenue.php" class="admin-card">
                    <h3>💰 รายงานสรุปยอดรายรับ</h3>
                    <small>รวมยอดขายแยกเป็นรายวัน/เดือน ตามบริการที่มีผู้ใช้งาน</small>
                </a>
                <a href="report_commission.php" class="admin-card">
                    <h3>👥 รายงานสถิติและส่วนแบ่งหมอนวด</h3>
                    <small>นับรอบชั่วโมงการทำงานและคำนวณค่าคอมมิชชันให้หมอทุกคน</small>
                </a>
                <a href="report_rooms.php" class="admin-card">
                    <h3>🚪 สถิติการใช้ห้องสปา</h3>
                    <small>จัดอันดับห้องที่ถูกจองบ่อยที่สุด เพื่อบริหารจัดการความหนาแน่น</small>
                </a>
                <a href="report_equipments.php" class="admin-card">
                    <h3>📦 ยอดการเบิกใช้อุปกรณ์เสริม</h3>
                    <small>สรุปยอดความสนใจการเบิกใช้อุปกรณ์ เพื่อสั่งของเติมสต๊อกได้ถูกต้อง</small>
                </a>
                <a href="report_customers.php" class="admin-card" style="grid-column: 1 / -1; max-width: 50%; margin: 0 auto; width: 100%;">
                    <h3>❤️ ประวัติและลูกค้าประจำ (VIP)</h3>
                    <small>รายงานยอดการเข้าใช้บริการของลูกค้าแต่ละคนสำหรับการทำ CRM</small>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
