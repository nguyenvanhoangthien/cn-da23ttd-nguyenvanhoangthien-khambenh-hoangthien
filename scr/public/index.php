<?php
/**
 * ============================================================
 * FRONT CONTROLLER – MedBook MVC
 * ============================================================
 * Tất cả request đều đi qua đây.
 * URL: /CN/public/index.php?url=controller/action
 * ============================================================
 */

// Khởi tạo session
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../includes/url.php';

// Autoload: load các class cần thiết
define('BASE_PATH', dirname(__DIR__));

require_once BASE_PATH . '/core/Router.php';
require_once BASE_PATH . '/core/Controller.php';
require_once BASE_PATH . '/core/Model.php';
require_once BASE_PATH . '/app/models/Database.php';

// Khởi tạo router
$router = new Router();

// ── AUTH ROUTES ──────────────────────────────────────────────
$router->add('auth/login',    'AuthController', 'login');
$router->add('auth/register', 'AuthController', 'register');
$router->add('auth/logout',   'AuthController', 'logout');
$router->add('api/booking-slots', 'ApiController', 'bookingSlots');
$router->add('api/payment-status', 'ApiController', 'paymentStatus');
$router->add('api/notification-read', 'ApiController', 'notificationRead');
$router->add('api/vnpay-ipn', 'ApiController', 'vnpayIpn');
$router->add('payment/return', 'PaymentController', 'returnResult');
$router->add('payment/sandbox-create', 'PaymentController', 'createSandbox');

// ── PATIENT ROUTES ───────────────────────────────────────────
$router->add('patient/dashboard',     'PatientController', 'dashboard');
$router->add('patient/tim-bac-si',    'PatientController', 'timBacSi');
$router->add('patient/bac-si-detail', 'PatientController', 'bacSiDetail');
$router->add('patient/dat-lich',      'PatientController', 'datLich');
$router->add('patient/lich-hen',      'PatientController', 'lichHen');
$router->add('patient/thanh-toan',    'PatientController', 'thanhToan');
$router->add('patient/phieu-thanh-toan', 'PatientController', 'phieuThanhToan');
$router->add('patient/ho-so-benh-an', 'PatientController', 'hoSoBenhAn');
$router->add('patient/danh-gia',      'PatientController', 'danhGia');
$router->add('patient/video-call',    'PatientController', 'videoCall');

// ── SHARED ROUTES (dùng cho tất cả role) ─────────────────────
$router->add('shared/profile',    'PatientController', 'profile');

// ── DOCTOR ROUTES ────────────────────────────────────────────
$router->add('doctor/dashboard',  'DoctorController', 'dashboard');
$router->add('doctor/lich-hen',   'DoctorController', 'lichHen');
$router->add('doctor/ke-don',     'DoctorController', 'keDon');
$router->add('doctor/khung-gio',  'DoctorController', 'khungGio');
$router->add('doctor/ho-so',      'DoctorController', 'hoSo');

// ── ADMIN ROUTES ─────────────────────────────────────────────
$router->add('admin/dashboard',   'AdminController', 'dashboard');
$router->add('admin/bac-si',      'AdminController', 'bacSi');
$router->add('admin/benh-nhan',   'AdminController', 'benhNhan');
$router->add('admin/chuyen-khoa', 'AdminController', 'chuyenKhoa');
$router->add('admin/doanh-thu',   'AdminController', 'doanhThu');
$router->add('admin/thanh-toan',  'AdminController', 'thanhToan');
$router->add('admin/invoice',     'AdminController', 'invoice');

// ── DEFAULT ROUTE ─────────────────────────────────────────────
// Keep the legacy home behavior while routing page logic through MVC.
if (!isset($_GET['url'])) {
    if (!empty($_SESSION['user_id'])) {
        switch ($_SESSION['role']) {
            case 'admin': header('Location: ' . medbookUrl('admin/index.php')); exit();
            case 'bacsi':  header('Location: ' . medbookUrl('bacsi/index.php')); exit();
            default:       $_GET['url'] = 'patient/dashboard';
        }
    } else {
        header('Location: ' . medbookUrl('login.php'));
        exit();
    }
}

// Xử lý route
$router->dispatch();
