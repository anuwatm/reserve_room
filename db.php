<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// กำหนดโฟลเดอร์สำหรับเก็บฐานข้อมูล
$db_dir = __DIR__ . '/database';

// สร้างโฟลเดอร์ร ถ้ายังไม่มี
if (!is_dir($db_dir)) {
    mkdir($db_dir, 0777, true);
}

// ไฟล์ฐานข้อมูล
$db_file = $db_dir . '/spa.sqlite';
$is_new = !file_exists($db_file); // ถ้าไฟล์ไม่มี แปลว่าเพิ่งสร้างใหม่

// --- ปรับปรุงโครงสร้าง: สร้างโฟลเดอร์สำหรับเก็บภาพ (Phase 2) ---
$content_dir = __DIR__ . '/content';
$emp_dir = $content_dir . '/employees';
$room_dir = $content_dir . '/rooms';
if (!is_dir($emp_dir)) mkdir($emp_dir, 0777, true);
if (!is_dir($room_dir)) mkdir($room_dir, 0777, true);

try {
    $db = new PDO('sqlite:' . $db_file);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_TIMEOUT, 5); // ป้องกัน Database is locked เวลามีคนใช้งานพร้อมกัน
    $db->exec('PRAGMA foreign_keys = ON;');

    if ($is_new) {
        // สร้างตารางเมื่อระบบทำงานครั้งแรก
        $db->exec("
            CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                phone TEXT NOT NULL
            );
            CREATE TABLE rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                room_name TEXT NOT NULL,
                status TEXT DEFAULT 'Active'
            );
            CREATE TABLE staffs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                status TEXT DEFAULT 'Active'
            );
            CREATE TABLE services (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                duration_minutes INTEGER NOT NULL,
                price REAL NOT NULL
            );
            CREATE TABLE bookings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                customer_id INTEGER,
                room_id INTEGER,
                staff_id INTEGER,
                service_id INTEGER,
                start_time DATETIME NOT NULL,
                end_time DATETIME NOT NULL,
                status TEXT DEFAULT 'Confirmed',
                FOREIGN KEY(customer_id) REFERENCES customers(id),
                FOREIGN KEY(room_id) REFERENCES rooms(id),
                FOREIGN KEY(staff_id) REFERENCES staffs(id),
                FOREIGN KEY(service_id) REFERENCES services(id)
            );
        ");

        // เพิ่มข้อมูลตั้งต้น (Seeding)
        $db->exec("
            INSERT INTO rooms (room_name) VALUES ('Room VIP 1'), ('Room VIP 2'), ('Standard A'), ('Standard B');
            INSERT INTO staffs (name) VALUES ('Mali (Massage)'), ('Somsri (Aroma)'), ('Nid (Facial)');
            INSERT INTO services (name, duration_minutes, price) VALUES 
                ('Thai Traditional Massage 60m', 60, 500),
                ('Thai Traditional Massage 90m', 90, 700),
                ('Aroma Oil Therapy 90m', 90, 1200),
                ('Facial Spa 45m', 45, 800);
        ");
    }

    // --- Database Migrations / Settings Init ---
    // สร้างตาราง Settings หากยังไม่มี (เอาไว้เก็บเวลาเปิดปิด)
    $db->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key TEXT PRIMARY KEY,
            setting_value TEXT NOT NULL
        )
    ");
    $stmt = $db->query("SELECT count(*) FROM settings");
    if ($stmt->fetchColumn() == 0) {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('open_time', '10:00'), ('close_time', '22:00')");
    }

    // --- Phase 2: Schema Migrations (Image uploads & Equipments) ---
    // ฟังก์ชันช่วยเช็คว่า Column มีอยู่แล้วในตาราง SQLite หรือไม่
    if (!function_exists('columnExists')) {
        function columnExists($db, $table, $column) {
            $stmt = $db->query("PRAGMA table_info($table)");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN, 1);
            return in_array($column, $columns);
        }
    }
    
    // อัปเดตตารางเดิมเพื่อแทรกคอลัมน์เก็บภาพ (image_path)
    if (!columnExists($db, 'staffs', 'image_path')) {
        $db->exec("ALTER TABLE staffs ADD COLUMN image_path TEXT");
    }
    if (!columnExists($db, 'rooms', 'image_path')) {
        $db->exec("ALTER TABLE rooms ADD COLUMN image_path TEXT");
    }
    
    // สร้างตารางควบคุมอุปกรณ์เพิ่มเติม (Equipments) และตารางเชื่อมโยงกับ Bookings (Many-to-Many)
    $db->exec("
        CREATE TABLE IF NOT EXISTS equipments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            status TEXT DEFAULT 'Active'
        );
        CREATE TABLE IF NOT EXISTS booking_equipments (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            equipment_id INTEGER NOT NULL,
            FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
            FOREIGN KEY(equipment_id) REFERENCES equipments(id) ON DELETE CASCADE
        );
        CREATE TABLE IF NOT EXISTS booking_staffs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            booking_id INTEGER NOT NULL,
            staff_id INTEGER NOT NULL,
            FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
            FOREIGN KEY(staff_id) REFERENCES staffs(id) ON DELETE CASCADE
        );
    ");

    // นำเข้าข้อมูลประวัติหมอนวดจากตาราง booking เดิม (Data Migration)
    $stmt_st = $db->query("SELECT count(*) FROM booking_staffs");
    if ($stmt_st->fetchColumn() == 0) {
        $db->exec("
            INSERT INTO booking_staffs (booking_id, staff_id)
            SELECT id, staff_id FROM bookings WHERE staff_id IS NOT NULL AND status != 'Cancelled'
        ");
    }

    // --- Phase 4: Staff Commission Module ---
    if (!columnExists($db, 'services', 'commission')) {
        $db->exec("ALTER TABLE services ADD COLUMN commission REAL DEFAULT 0");
    }

    // --- Phase 7: Inventory & Stock Alerts ---
    if (!columnExists($db, 'equipments', 'stock')) {
        $db->exec("ALTER TABLE equipments ADD COLUMN stock INTEGER DEFAULT 0");
        $db->exec("ALTER TABLE equipments ADD COLUMN low_stock_threshold INTEGER DEFAULT 5");
    }

    // --- Phase 8: Performance Optimization (Indexes) ---
    // สร้าง Index ในคอลัมน์ที่มีการสืบค้น หรือใช้เป็นเงื่อนไขบ่อยๆ ลดปัญหา Full Table Scan
    $db->exec("
        CREATE INDEX IF NOT EXISTS idx_bookings_start_time ON bookings(start_time);
        CREATE INDEX IF NOT EXISTS idx_bookings_end_time ON bookings(end_time);
        CREATE INDEX IF NOT EXISTS idx_bookings_room_id ON bookings(room_id);
        CREATE INDEX IF NOT EXISTS idx_bookings_status ON bookings(status);
        CREATE INDEX IF NOT EXISTS idx_bookings_date ON bookings(start_time);
        CREATE INDEX IF NOT EXISTS idx_booking_staffs_booking_id ON booking_staffs(booking_id);
        CREATE INDEX IF NOT EXISTS idx_booking_staffs_staff_id ON booking_staffs(staff_id);
        CREATE INDEX IF NOT EXISTS idx_booking_equipments_booking_id ON booking_equipments(booking_id);
        CREATE INDEX IF NOT EXISTS idx_customers_phone ON customers(phone);
    ");

} catch (PDOException $e) {
    die("Database Connection failed: " . $e->getMessage());
}
?>
