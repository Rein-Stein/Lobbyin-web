<?php
// ============================================================
// Konfigurasi koneksi database (mysqli) + session + konstanta URL
// ============================================================
date_default_timezone_set('Asia/Makassar');          // WITA (Samarinda)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'lobbyin_web';

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database.sql sudah diimpor.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// BASE_URL dideteksi otomatis, jadi folder project boleh dinamai apa saja
$docroot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
$root    = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
define('BASE_URL', ($docroot !== '' && strpos($root, $docroot) === 0)
    ? rtrim(substr($root, strlen($docroot)), '/') : '');
define('UPLOAD_DIR', $root . '/assets/uploads/');
define('UPLOAD_URL', BASE_URL . '/assets/uploads/');
