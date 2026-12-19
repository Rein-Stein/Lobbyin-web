<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/ruangan.php');
}
csrf_check();

$id = (int) ($_POST['id'] ?? 0);
$r  = db_one('SELECT foto FROM ruangan WHERE id = ?', 'i', [$id]);
if ($r) {
    db_exec('DELETE FROM ruangan WHERE id = ?', 'i', [$id]);   // booking terkait ikut terhapus (CASCADE)
    hapus_foto($r['foto']);
    flash('success', 'Ruangan berhasil dihapus.');
} else {
    flash('danger', 'Ruangan tidak ditemukan.');
}
redirect('pages/ruangan.php');
