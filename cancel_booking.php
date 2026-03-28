<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = (int)$_POST['booking_id'];
    
    try {
        // ใช้ BEGIN EXCLUSIVE TRANSACTION แบบ Manual เพื่อ Lock การเขียนทันที ป้องกัน Race Condition
        $db->exec('BEGIN EXCLUSIVE TRANSACTION');
        
        // Check if booking exists and is not already cancelled (ทำภายใต้ Lock)
        $stmt = $db->prepare("SELECT status FROM bookings WHERE id = ?");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
        
        if (!$booking || $booking['status'] == 'Cancelled') {
            $db->exec('ROLLBACK');
            $_SESSION['flash_error'] = "ไม่พบคิวการจองนี้ หรือคิวถูกยกเลิกไปแล้ว";
            header("Location: index.php");
            exit;
        }
        
        // 1. Update Booking status strictly to Cancelled avoiding permanent SQL rows deletion
        $cancel_stmt = $db->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
        $cancel_stmt->execute([$booking_id]);
        
        // 2. Traverse mapping to mathematically RESTORE inventory counts securely (+1) 
        $eq_stmt = $db->prepare("SELECT equipment_id FROM booking_equipments WHERE booking_id = ?");
        $eq_stmt->execute([$booking_id]);
        $equipments = $eq_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($equipments) > 0) {
            $restore_stmt = $db->prepare("UPDATE equipments SET stock = stock + 1 WHERE id = ?");
            foreach ($equipments as $eq) {
                $restore_stmt->execute([$eq['equipment_id']]);
            }
        }
        
        $db->commit();
        $_SESSION['flash_success'] = "ขอยกเลิกคิวและคืนสต๊อกอุปกรณ์สำเร็จ!";
        header("Location: index.php");
        exit;
    } catch(Exception $e) {
        $db->rollBack();
        die("Fatal Database Exception: " . $e->getMessage());
    }
}
header("Location: index.php");
?>
