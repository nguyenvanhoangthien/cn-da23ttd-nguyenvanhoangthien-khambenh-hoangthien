<?php

$projectRoot = dirname(__DIR__);
$requestPath = rawurldecode((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));
$relativePath = ltrim(str_replace('\\', '/', $requestPath), '/');
$relativePath = str_replace("\0", '', $relativePath);
$segments = explode('/', $relativePath);

foreach ($segments as $segment) {
    if ($segment !== '' && $segment[0] === '.') {
        http_response_code(404);
        exit;
    }
}

if (preg_match('/\.(?:sql(?:\.gz)?|bak|log|ini)$/i', $relativePath) === 1
    || preg_match('~(?:^|/)config\.local\.php$~i', $relativePath) === 1
    || strtolower($relativePath) === 'tools/php-server-router.php') {
    http_response_code(404);
    exit;
}

$legacyRoutes = [
    'index.php' => null,
    'login.php' => 'auth/login',
    'register.php' => 'auth/register',
    'logout.php' => 'auth/logout',
    'bac-si-detail.php' => 'patient/bac-si-detail',
    'danh-gia.php' => 'patient/danh-gia',
    'dat-lich.php' => 'patient/dat-lich',
    'ho-so-benh-an.php' => 'patient/ho-so-benh-an',
    'lich-hen.php' => 'patient/lich-hen',
    'payment.php' => 'patient/thanh-toan',
    'payment-return.php' => 'payment/return',
    'payment-sandbox-create.php' => 'payment/sandbox-create',
    'profile.php' => 'shared/profile',
    'tim-bac-si.php' => 'patient/tim-bac-si',
    'video-call.php' => 'patient/video-call',
    'admin' => 'admin/dashboard',
    'admin/' => 'admin/dashboard',
    'admin/index.php' => 'admin/dashboard',
    'admin/bacsi.php' => 'admin/bac-si',
    'admin/benh-nhan.php' => 'admin/benh-nhan',
    'admin/chuyenkhoa.php' => 'admin/chuyen-khoa',
    'admin/doanh-thu.php' => 'admin/doanh-thu',
    'admin/invoice.php' => 'admin/invoice',
    'admin/thanh-toan.php' => 'admin/thanh-toan',
    'bacsi' => 'doctor/dashboard',
    'bacsi/' => 'doctor/dashboard',
    'bacsi/index.php' => 'doctor/dashboard',
    'bacsi/ho-so.php' => 'doctor/ho-so',
    'bacsi/ke-don-thuoc.php' => 'doctor/ke-don',
    'bacsi/khung-gio.php' => 'doctor/khung-gio',
    'bacsi/lich-hen.php' => 'doctor/lich-hen',
    'api/booking-slots.php' => 'api/booking-slots',
    'api/payment-status.php' => 'api/payment-status',
    'api/vnpay-ipn.php' => 'api/vnpay-ipn',
];

$route = $relativePath;
if ($route === '') {
    require $projectRoot . '/public/index.php';
    return true;
}

if (array_key_exists($route, $legacyRoutes)) {
    if ($legacyRoutes[$route] === null) {
        unset($_GET['url']);
    } else {
        $_GET['url'] = $legacyRoutes[$route];
    }
    require $projectRoot . '/public/index.php';
    return true;
}

$mvcRoutes = [
    'auth/login',
    'auth/register',
    'auth/logout',
    'api/booking-slots',
    'api/payment-status',
    'api/notification-read',
    'api/vnpay-ipn',
    'payment/return',
    'payment/sandbox-create',
    'patient/dashboard',
    'patient/tim-bac-si',
    'patient/bac-si-detail',
    'patient/dat-lich',
    'patient/lich-hen',
    'patient/thanh-toan',
    'patient/phieu-thanh-toan',
    'patient/ho-so-benh-an',
    'patient/danh-gia',
    'patient/video-call',
    'shared/profile',
    'doctor/dashboard',
    'doctor/lich-hen',
    'doctor/ke-don',
    'doctor/khung-gio',
    'doctor/ho-so',
    'admin/dashboard',
    'admin/bac-si',
    'admin/benh-nhan',
    'admin/chuyen-khoa',
    'admin/doanh-thu',
    'admin/thanh-toan',
    'admin/invoice',
];

if (in_array(trim($route, '/'), $mvcRoutes, true)) {
    $_GET['url'] = trim($route, '/');
    require $projectRoot . '/public/index.php';
    return true;
}

$documentRoot = realpath($projectRoot);
$candidate = realpath($projectRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
if ($candidate !== false && $documentRoot !== false
    && strncmp($candidate, $documentRoot . DIRECTORY_SEPARATOR, strlen($documentRoot . DIRECTORY_SEPARATOR)) === 0) {
    if (is_dir($candidate) || is_file($candidate)) {
        return false;
    }
}

http_response_code(404);
echo '404 Not Found';
