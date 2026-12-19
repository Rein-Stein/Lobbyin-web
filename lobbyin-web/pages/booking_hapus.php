<?php
require_once __DIR__ . '/../includes/init.php';
require_login();

$kembali = is_admin() ? 'pages/booking_kelola.php' : 'pages/booking_saya.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($kembali);
}
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$b  = db_one('SELECT b.id, b.user_id, b.status, b.tanggal, s.jam_mulai FROM booking b JOIN sesi s ON s.id = b.sesi_id WHERE b.id = ?', 'i', [$id]);

if (!$b) {
    flash('danger', 'Booking tidak ditemukan.');
} elseif (is_admin()) {
    flash('warning', 'Admin hanya memantau riwayat booking. Pengelolaan booking tidak dilakukan melalui penghapusan.');
} elseif ((int) $b['user_id'] === (int) $_SESSION['user_id'] && in_array($b['status'], ['Pending', 'Disetujui'], true) && ($b['tanggal'] > date('Y-m-d') || ($b['tanggal'] === date('Y-m-d') && $b['jam_mulai'] > date('H:i:s')))) {
    db_exec('DELETE FROM booking WHERE id = ? AND user_id = ?', 'ii', [$id, (int) $_SESSION['user_id']]);
    flash('success', 'Booking berhasil dibatalkan.');
} else {
    flash('danger', 'Anda tidak berhak menghapus booking ini.');
}
redirect($kembali);
