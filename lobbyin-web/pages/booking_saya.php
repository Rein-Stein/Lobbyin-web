<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
if (is_admin()) {
    redirect('pages/booking_kelola.php');
}
$judul = 'Booking Saya';
$uid   = (int) $_SESSION['user_id'];

// ---- Pencarian & filter status ----
$q      = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$statusValid = ['Pending', 'Disetujui', 'Ditolak', 'Selesai', 'Dibatalkan'];

$where  = ['b.user_id = ?'];
$types  = 'i';
$params = [$uid];
if ($q !== '') {
    $where[] = '(b.keperluan LIKE ? OR r.nama_ruangan LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ss';
    array_push($params, $like, $like);
}
if (in_array($status, $statusValid, true)) {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $status;
}

$bookingList = db_all(
    'SELECT b.*, r.nama_ruangan, g.nama_gedung, s.nama_sesi, s.jam_mulai, s.jam_selesai
     FROM booking b
     JOIN ruangan r ON r.id = b.ruangan_id
     JOIN gedung g ON g.id = r.gedung_id
     JOIN sesi s ON s.id = b.sesi_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY b.tanggal DESC, s.jam_mulai',
    $types,
    $params
);
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian">
    <div class="bagian-judul">
        <div><span class="eyebrow">RIWAYAT PEMINJAMAN</span><h1>Booking saya</h1><p class="muted">Lihat jadwal yang sudah berhasil dipesan dan riwayat penggunaan ruang.</p></div>
        <a class="btn btn-primary" href="<?= e(url('pages/booking_tambah.php')) ?>">+ Booking Baru</a>
    </div>
    <?php tampil_flash(); ?>

    <form method="get" class="filter card">
        <input type="search" name="q" placeholder="Cari keperluan atau ruangan..." value="<?= e($q) ?>" aria-label="Cari booking">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            <?php foreach ($statusValid as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q !== '' || $status !== ''): ?>
            <a class="btn btn-ghost" href="<?= e(url('pages/booking_saya.php')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$bookingList): ?>
        <div class="card empty-state">
            <div class="empty-state-icon"><?= lobby_icon('booking') ?></div>
            <h3><?= $q !== '' || in_array($status, $statusValid, true) ? 'Tidak ada hasil pencarian' : 'Belum ada booking' ?></h3>
            <p class="muted"><?= $q !== '' || in_array($status, $statusValid, true) ? 'Coba ubah kata pencarian atau filter status.' : 'Booking ruang kelas Anda akan muncul di sini.' ?></p>
            <?php if ($q === '' && !in_array($status, $statusValid, true)): ?>
                <a class="btn btn-primary" href="<?= e(url('pages/booking_tambah.php')) ?>">Ajukan peminjaman pertama</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Tanggal</th><th>Ruangan</th><th>Sesi</th><th>Keperluan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($bookingList as $b): ?>
                <tr>
                    <td><?= e(tgl_indo($b['tanggal'])) ?></td>
                    <td><?= e($b['nama_gedung'] . ' / ' . $b['nama_ruangan']) ?></td>
                    <td><?= e($b['nama_sesi']) ?><br><small><?= e(jam($b['jam_mulai'])) ?>-<?= e(jam($b['jam_selesai'])) ?></small></td>
                    <td><?= e($b['keperluan']) ?></td>
                    <td><?= badge($b['status']) ?><?php if ($b['status'] === 'Dibatalkan' && $b['tanggapan_admin']): ?><br><small class="alasan"><strong>Dibatalkan admin:</strong> <?= e($b['tanggapan_admin']) ?></small><?php endif; ?></td>
                    <td class="aksi">
                        <?php if (in_array($b['status'], ['Pending', 'Disetujui'], true) && ($b['tanggal'] > date('Y-m-d') || ($b['tanggal'] === date('Y-m-d') && $b['jam_mulai'] > date('H:i:s')))): ?>
                            <form method="post" action="<?= e(url('pages/booking_hapus.php')) ?>"
                                  onsubmit="return confirm('Batalkan booking ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Batalkan</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
