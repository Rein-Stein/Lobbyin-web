<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/gedung.php');
}
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$jumlah = (int) db_val('SELECT COUNT(*) FROM ruangan WHERE gedung_id = ?', 'i', [$id]);

if ($jumlah > 0) {
    flash('danger', 'Gedung tidak bisa dihapus karena masih memiliki ' . $jumlah . ' ruangan.');
} else {
    db_exec('DELETE FROM gedung WHERE id = ?', 'i', [$id]);
    flash('success', 'Gedung berhasil dihapus.');
}
redirect('pages/gedung.php');
