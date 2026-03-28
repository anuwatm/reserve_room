<?php
require 'db.php';

function redirectWithOldInput($msg) {
    $_SESSION['flash_error'] = $msg;
    $_SESSION['old_input'] = $_POST;
    header("Location: new_booking.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cust_name = trim($_POST['customer_name']);
    $cust_phone = trim($_POST['customer_phone']);
    $service_id = (int)$_POST['service_id'];
    $room_id = (int)$_POST['room_id'];
    $staff_ids = isset($_POST['staff_ids']) && is_array($_POST['staff_ids']) ? array_unique($_POST['staff_ids']) : [];
    $start_time = $_POST['start_time']; // Format จาก DateTime picker: 'YYYY-MM-DDTHH:MM'

    if (empty($staff_ids)) {
        redirectWithOldInput('กรุณาเลือกพนักงานนวดอย่างน้อย 1 ท่านครับ!');
    }

    // แปลงให้เป็น format ที่ SQLite ชอบ YYYY-MM-DD HH:MM:SS
    $start_time_formatted = date('Y-m-d H:i:s', strtotime($start_time));
    
    // 1. หาระยะเวลาในการทำสปา
    $stmt = $db->prepare("SELECT duration_minutes FROM services WHERE id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$service) {
        redirectWithOldInput("บริการที่เลือกไม่ถูกต้อง");
    }
    
    $duration = (int)$service['duration_minutes'];
    
    // 2. คำนวณ end time
    $end_time_formatted = date('Y-m-d H:i:s', strtotime("+$duration minutes", strtotime($start_time_formatted)));
    
    // 2.5 ป้องกันการจองนอกเวลาทำการ (Store Hours Validation)
    $settings = $db->query("SELECT * FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    $open_time_str = $settings['open_time'] ?? '10:00';
    $close_time_str = $settings['close_time'] ?? '22:00';
    
    $book_start_time = date('H:i', strtotime($start_time_formatted));
    $book_end_time = date('H:i', strtotime($end_time_formatted));
    
    if ($book_start_time < $open_time_str || $book_end_time > $close_time_str) {
        redirectWithOldInput("นอกเวลาทำการ (เปิดเวลา $open_time_str ถึง $close_time_str น.)");
    }
    
    // 3. ป้องกันการจองซ้ำซ้อนระดับห้อง (Room Conflict Check)
    $check_room_sql = "
        SELECT auto_b.id FROM bookings auto_b
        WHERE auto_b.status != 'Cancelled'
        AND auto_b.room_id = ?
        AND (
            (auto_b.start_time < ? AND auto_b.end_time > ?)
        )
    ";
    
    $stmt_r = $db->prepare($check_room_sql);
    $stmt_r->execute([$room_id, $end_time_formatted, $start_time_formatted]);
    
    if ($stmt_r->fetch(PDO::FETCH_ASSOC)) {
        $msg = 'ห้องสปานี้มีลูกค้าท่านอื่นจองซ้อนแล้วในช่วงเวลา '.date('H:i', strtotime($start_time_formatted)).' - '.date('H:i', strtotime($end_time_formatted)).' กรุณาเปลี่ยนห้องสปา';
        redirectWithOldInput($msg);
    }
    
    // 4. ป้องกันการจองซ้ำซ้อนระดับพนักงาน (Therapists Conflict Check)
    $placeholders = str_repeat('?,', count($staff_ids) - 1) . '?';
    $check_staff_sql = "
        SELECT s.name FROM booking_staffs bs
        JOIN bookings b ON bs.booking_id = b.id
        JOIN staffs s ON bs.staff_id = s.id
        WHERE b.status != 'Cancelled'
        AND bs.staff_id IN ($placeholders)
        AND (b.start_time < ? AND b.end_time > ?)
    ";
    
    $params = $staff_ids; // ใส่ ID พนักงานทั้งหมดเข้าไป
    $params[] = $end_time_formatted;
    $params[] = $start_time_formatted;
    
    $stmt_s = $db->prepare($check_staff_sql);
    $stmt_s->execute($params);
    $conflict_staff = $stmt_s->fetch(PDO::FETCH_ASSOC);
    
    if ($conflict_staff) {
        $msg = 'พนักงาน (' . htmlspecialchars($conflict_staff['name']) . ') ติดลูกค้าท่านอื่นอยู่แล้วในช่วงเวลานี้ ไม่สามารถจองซ้อนคิวได้ครับ กรุณาเปลี่ยนเวลาหรือหมอนวดท่านอื่น';
        redirectWithOldInput($msg);
    }
    
    // 4. บันทึกข้อมูลแบบ Transaction
    try {
        $db->beginTransaction();
        
        // ก. เช็คว่ามีลูกค้านี้อยู่แล้วหรือไม่
        $stmt_cust = $db->prepare("SELECT id FROM customers WHERE phone = ?");
        $stmt_cust->execute([$cust_phone]);
        $cust = $stmt_cust->fetch(PDO::FETCH_ASSOC);
        
        if ($cust) {
            $customer_id = $cust['id'];
        } else {
            $stmt_ins_cust = $db->prepare("INSERT INTO customers (name, phone) VALUES (?, ?)");
            $stmt_ins_cust->execute([$cust_name, $cust_phone]);
            $customer_id = $db->lastInsertId();
        }
        
        // ข. เพิ่มข้อมูลการจองหลัก (ใส่ staff_id หลักเป็นคนแรกป้องกันพังในฐานบางส่วน)
        $primary_staff_id = (int)$staff_ids[0];
        $ins_book = $db->prepare("INSERT INTO bookings (customer_id, room_id, staff_id, service_id, start_time, end_time) VALUES (?, ?, ?, ?, ?, ?)");
        $ins_book->execute([$customer_id, $room_id, $primary_staff_id, $service_id, $start_time_formatted, $end_time_formatted]);
        $booking_id = $db->lastInsertId();
        
        // ข.2 เพิ่มหมอนวดทุกคนลงในแฟ้ม Multi-Therapist
        $ins_st = $db->prepare("INSERT INTO booking_staffs (booking_id, staff_id) VALUES (?, ?)");
        foreach ($staff_ids as $sid) {
            $ins_st->execute([$booking_id, (int)$sid]);
        }
        
        // ค. เพิ่มอุปกรณ์พิเศษหากมีการติกเลือกเข้ามา (Many-to-Many) พร้อมระบบหักสต๊อกตามจริง
        if (isset($_POST['equipments']) && is_array($_POST['equipments'])) {
            $unique_equipments = array_unique($_POST['equipments']);
            $ins_eq = $db->prepare("INSERT INTO booking_equipments (booking_id, equipment_id) VALUES (?, ?)");
            $deduct_eq = $db->prepare("UPDATE equipments SET stock = stock - 1 WHERE id = ? AND stock > 0");
            foreach ($unique_equipments as $eq_id) {
                // Ignore empty or invalid
                if (!empty($eq_id)) {
                    $ins_eq->execute([$booking_id, (int)$eq_id]);
                    $deduct_eq->execute([(int)$eq_id]); // ลบสต๊อกจริงทีละ 1 ชิ้น
                    if ($deduct_eq->rowCount() == 0) {
                        throw new Exception("อุปกรณ์เบิกจ่ายสต๊อกหมดหรือไม่เพียงพอ");
                    }
                }
            }
        }
        
        $db->commit();
        $_SESSION['flash_success'] = "แพ็กเกจสปาของท่านและพนักงานถูกจองเอาไว้เรียบร้อยแล้วครับ";
        header("Location: index.php");
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        redirectWithOldInput("เกิดข้อผิดพลาด: " . $e->getMessage());
    }
} else {
    header("Location: index.php");
    exit;
}
?>
