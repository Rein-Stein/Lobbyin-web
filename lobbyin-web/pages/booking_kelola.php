<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$judul = 'Kelola Booking';

// ---- Pencarian & filter ----
$q       = trim($_GET['q'] ?? '');
$status  = $_GET['status'] ?? '';
$tanggal = trim($_GET['tanggal'] ?? '');
$statusValid = ['Pending', 'Disetujui', 'Ditolak', 'Selesai', 'Dibatalkan'];

$where = [];
$types = '';
$params = [];
if ($q !== '') {
    $where[] = '(u.nama_lengkap LIKE ? OR u.nim_nip LIKE ? OR r.nama_ruangan LIKE ? OR b.keperluan LIKE ?)';
    $like = '%' . $q . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($status, $statusValid, true)) {
    $where[] = 'b.status = ?';
    $types .= 's';
    $params[] = $status;
}
if ($tanggal !== '' && valid_date($tanggal)) {
    $where[] = 'b.tanggal = ?';
    $types .= 's';
    $params[] = $tanggal;
}

$bookingList = db_all(
    'SELECT b.*, u.nama_lengkap, u.nim_nip, u.role, r.nama_ruangan, g.nama_gedung, s.nama_sesi, s.jam_mulai, s.jam_selesai
     FROM booking b
     JOIN users u ON u.id = b.user_id
     JOIN ruangan r ON r.id = b.ruangan_id
     JOIN gedung g ON g.id = r.gedung_id
     JOIN sesi s ON s.id = b.sesi_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
    . " ORDER BY FIELD(b.status, 'Pending','Disetujui','Ditolak','Selesai','Dibatalkan'), b.tanggal, s.jam_mulai",
    $types,
    $params
);
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian">
    <div class="page-intro"><span class="eyebrow">MONITORING JADWAL</span><h1>Riwayat peminjaman</h1><p>Pantau seluruh pemakaian ruang kelas. Booking dikonfirmasi otomatis jika jadwal tersedia.</p></div>
    <?php tampil_flash(); ?>

    <form method="get" class="filter card">
        <input type="search" name="q" placeholder="Cari nama, NIM/NIP, ruangan, keperluan..." value="<?= e($q) ?>" aria-label="Cari booking">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            <?php foreach ($statusValid as $s): ?>
                <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="tanggal" value="<?= e($tanggal) ?>" aria-label="Filter tanggal">
        <button type="submit" class="btn btn-primary">Cari</button>
        <?php if ($q !== '' || $status !== '' || $tanggal !== ''): ?>
            <a class="btn btn-ghost" href="<?= e(url('pages/booking_kelola.php')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (!$bookingList): ?>
        <div class="card empty-state"><div class="empty-state-icon"><?= lobby_icon('booking') ?></div><h3>Tidak ada pengajuan yang cocok</h3><p class="muted">Pengajuan baru dan hasil filter akan tampil di sini.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Tanggal</th><th>Pemohon</th><th>Ruangan</th><th>Sesi</th><th>Keperluan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$bookingList): ?>
                <tr><td colspan="7" class="kosong">Tidak ada data booking.</td></tr>
            <?php endif; ?>
            <?php foreach ($bookingList as $b): ?>
                <tr>
                    <td><?= e(tgl_indo($b['tanggal'])) ?></td>
                    <td><?= e($b['nama_lengkap']) ?><br><small><?= e($b['nim_nip']) ?> &middot; <?= e(ucfirst($b['role'])) ?></small></td>
                    <td><?= e($b['nama_gedung'] . ' / ' . $b['nama_ruangan']) ?></td>
                    <td><?= e($b['nama_sesi']) ?><br><small><?= e(jam($b['jam_mulai'])) ?>-<?= e(jam($b['jam_selesai'])) ?></small></td>
                    <td><?= e($b['keperluan']) ?></td>
                    <td><?= badge($b['status']) ?><?php if ($b['status'] === 'Dibatalkan' && $b['tanggapan_admin']): ?><br><small class="alasan"><strong>Alasan:</strong> <?= e($b['tanggapan_admin']) ?></small><?php endif; ?></td>
                    <td class="aksi">
                        <?php if (booking_bisa_dibatalkan($b)): ?>
                            <a class="btn btn-sm btn-danger" href="<?= e(url('pages/booking_batalkan.php?id=' . (int) $b['id'])) ?>">Batalkan</a>
                        <?php else: ?><span class="muted">-</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
