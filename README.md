# Spa Booking & Management System

A comprehensive, full-stack Spa Booking System and CRM Dashboard built natively with **PHP** and **SQLite**. This system provides an elegant, conflict-free way to manage Spa rooms, track therapist commissions, and extract high-level business analytics.

## 🌟 Key Features

### 1. Interactive Timeline Dashboard
- **Gantt Chart Interface**: View all daily bookings beautifully stacked on a time grid.
- **Dynamic Store Hours**: The timeline automatically adjusts its scale based on the store's opening and closing hours configured in the Backoffice.
- **Interactive Booking Details Modal**: Click any booking block to instantly display a beautiful SweetAlert2 overlay detailing the Customer's contact info, mapped Therapists, Package runtime, and Checked-out Inventory.
- **1-Click Booking Canceller**: Embedded safely within the details modal, Admins can opt to drop a booking queue. Doing so securely zeroes the schedule and computationally refunds `+1` inventory stock to borrowed accessories!

### 2. Smart Inventory & Stock Alerts
- **Auto-Deduction Engine**: The booking system naturally locks and subtracts stock counts (`-1`) from the database upon checkout.
- **Live UI Constraints**: Checkboxes on the booking interface are dynamically disabled if an item's quantity reaches 0.
- **Dashboard Warning Banner**: The home screen automatically injects an unmistakable Red Alert text banner whenever any equipment dips to or below its configured *Low Stock Threshold*.
- **1-Click Refills**: In the Equipments module, admins can instantaneously replenish items directly from the table grid using numeric fields without enduring multi-step pages.

### 3. Master Data CRM (Full Editability)
Complete backoffice suite with seamless Add, Edit, and Delete functionality using popup Modal forms.
- **Employees/Staff** (`admin_staffs.php`): Change names, statuses, and hot-swap profile images smoothly without breaking past booking connections.
- **Spa Rooms** (`admin_rooms.php`): Manage statuses (Active/Inactive) and easily upload fresh room layouts.
- **Services** (`admin_services.php`): Fully editable configuration over Duration rates, Booking Thresholds, Prices, and dynamic Commission payouts.
- **Extra Equipments** (`admin_equipments.php`): Edit inventory labels, quantities, and warning threshold anchors simultaneously.

### 4. Group Therapists (Multi-Staff Bookings)
- **Many-to-Many Architecture**: Ability to select an unlimited array of therapists for a single booking transaction (e.g., 4-Hands Massage or Group Packages).
- **Concurrency Protection Engine**: The engine mathematically checks the schedule of *every selected staff member* concurrently. If even **one** staff member is busy, the group booking gracefully halts to prevent overlaps.

### 5. Business Analytics & Reports Hub
A centralized dashboard (`reports.php`) empowering owners with 5 distinct insight vectors. All reports feature a **Custom Date Range Filter** (Start Date to End Date) allowing granular metrics:
- 💰 **Revenue Analytics**: Tracks estimated income derived from service base prices.
- 👥 **Commission Reports**: Automates staff tracking. Calculates work hours and total commission payouts for every therapist dynamically.
- 🚪 **Room Utilization**: Sorts which rooms generate the most traffic and hours.
- 📦 **Equipment Demand**: Tracks how frequently extra inventory tools (Aroma/Herbal) are utilized.
- ❤️ **Customer VIP CRM**: Identifies Top 100 long-term spenders and frequent visitors.

### 6. System-Wide SweetAlert2 Migration
- All native browser alert boxes, ugly prompts, and backend redirect notifications have been meticulously replaced by beautiful **SweetAlert2** overlays. Includes fast-loading Success Toast notifications, Warning confirmations for critical Deletions, and detailed informative overlays.

### 7. Diagnostic Auto-Repair (Health Check)
- A built-in `system_check.php` module that automatically evaluates server readiness (PHP Version, PDO SQLite extensions). 
- Features a **"Fix It!"** algorithm that auto-generates missing directories (`content/`, `database/`) and instantiates the latest SQLite database schema implicitly.

### 8. Solid Security
- Defended against **Arbitrary File Uploads (RCE)** through aggressive validation enforcing strict image extensions and `getimagesize()` raw MIME verification.

### 9. Performance & Reliability Enhancements
- **Concurrency Locks**: Implemented `BEGIN EXCLUSIVE TRANSACTION` to securely prevent Race Conditions when multiple employees cancel or book simultaneously, ensuring Inventory stock never miscounts.
- **Query Optimization (Indexes)**: Deep SQLite indexing implemented across mapping tables (`booking_staffs`, `booking_equipments`), drastically speeding up group booking verifications and timeline loading times by eliminating full-table scans.
- **Smart Form States (UX)**: Migrated all validation interruptions (`die()`) to a non-blocking Session Flash Message system using SweetAlert2. Users no longer lose their previously filled-out form data if they trigger a validation error (e.g., booking a busy therapist).

---

## 🚀 Installation & Setup

Zero-configuration architecture tailored for Localhost (XAMPP/MAMP/Laragon) or modern production servers.

1. **Clone & Extract**: Place the folder into your server's web root (`www` or `htdocs`).
2. **System Health Check**: Open your web browser and navigate directly to:
   ```url
   http://localhost/reserve_room/system_check.php
   ```
3. **Auto-Install**: If the system detects missing folders or uninitialized databases, click the orange **"🛠️ กดปุ่ม Fix it!"** button. The script will securely provision everything for you within seconds.
4. **Access Dashboard**: Return to `index.php` to access the full application.

## 📂 Folder Structure
- `/database` - Secure vault where the `spa.sqlite` database file operates.
- `/content` 
  - `/employees` - Therapist profile image uploads.
  - `/rooms` - Room layout image uploads.
- `index.php` - The main Timeline Dashboard entry point.
- `book.php` & `new_booking.php`  - The core reservation UI and conflict-resolution engine.
- `reports.php` - The central Business Analytics hub.

---
*Built as a Full-Stack architecture prioritizing scalability without heavy dependencies. Pure PHP, Vanilla Javascript, and SQLite.*

## ⚠️ Limitations
- **Store Hours & Date**: The system is designed for spas with standard operating hours (e.g., 10:00 AM to 10:00 PM). It **does not support overnight bookings or 24-hour operations**, as the timeline calculation and rendering engine on the Dashboard evaluates and concludes schedules within the boundary of a single calendar day.
