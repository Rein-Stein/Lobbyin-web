<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
$judul = 'Dashboard';
$uid   = (int) $_SESSION['user_id'];

if (is_admin()) {
    $stat = [
        'Total Ruangan'    => (int) db_val('SELECT COUNT(*) FROM ruangan'),
        'Total Gedung'     => (int) db_val('SELECT COUNT(*) FROM gedung'),
        'Total Booking'  => (int) db_val('SELECT COUNT(*) FROM booking'),
        'Booking Hari Ini' => (int) db_val("SELECT COUNT(*) FROM booking WHERE tanggal = CURDATE() AND status = 'Disetujui'"),
        'Akan Datang'      => (int) db_val("SELECT COUNT(*) FROM booking WHERE tanggal >= CURDATE() AND status = 'Disetujui'"),
    ];
    $daftar = db_all(
        "SELECT b.*, u.nama_lengkap, r.nama_ruangan, s.nama_sesi, s.jam_mulai, s.jam_selesai
         FROM booking b
         JOIN users u ON u.id = b.user_id
         JOIN ruangan r ON r.id = b.ruangan_id
         JOIN sesi s ON s.id = b.sesi_id
         WHERE b.status = 'Disetujui' AND b.tanggal >= CURDATE()
         ORDER BY b.tanggal, s.jam_mulai LIMIT 8"
    );
    $judulTabel = 'Jadwal Peminjaman Mendatang';
} else {
    $stat = [
        'Total Booking' => (int) db_val('SELECT COUNT(*) FROM booking WHERE user_id = ?', 'i', [$uid]),
        'Booking Hari Ini' => (int) db_val("SELECT COUNT(*) FROM booking WHERE user_id = ? AND tanggal = CURDATE() AND status = 'Disetujui'", 'i', [$uid]),
        'Booking Mendatang' => (int) db_val("SELECT COUNT(*) FROM booking WHERE user_id = ? AND status = 'Disetujui' AND tanggal >= CURDATE()", 'i', [$uid]),
        'Ditolak'       => (int) db_val("SELECT COUNT(*) FROM booking WHERE user_id = ? AND status = 'Ditolak'", 'i', [$uid]),
    ];
    $daftar = db_all(
        "SELECT b.*, r.nama_ruangan, s.nama_sesi, s.jam_mulai, s.jam_selesai
         FROM booking b
         JOIN ruangan r ON r.id = b.ruangan_id
         JOIN sesi s ON s.id = b.sesi_id
         WHERE b.user_id = ?
         ORDER BY b.created_at DESC LIMIT 8",
        'i',
        [$uid]
    );
    $judulTabel = 'Riwayat Booking Terbaru';
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian dashboard-page">
    <?php tampil_flash(); ?>
    <?php if (!is_admin()):
        $ruanganUnggulan = db_one(
            'SELECT r.foto, r.nama_ruangan FROM ruangan r ORDER BY r.id DESC LIMIT 1'
        );
    ?>
    <div class="dashboard-hero">
        <div class="dashboard-hero-copy">
            <span class="campus-label">Universitas Mulawarman</span>
            <h1>Selamat datang,<br><?= e($_SESSION['nama']) ?>!</h1>
            <p>Pesan ruang kelas dengan mudah, cepat, dan praktis.</p>
            <div class="live-time">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <strong id="dashboard-clock" data-live-clock><?= date('H:i:s') ?></strong>
                <span data-live-date><?= tgl_indo(date('Y-m-d')) ?></span>
                <i></i><small>Online</small>
            </div>
        </div>
        <div class="dashboard-hero-image">
            <?php if (!empty($ruanganUnggulan['foto'])): ?>
                <img src="<?= e(UPLOAD_URL . $ruanganUnggulan['foto']) ?>" alt="<?= e($ruanganUnggulan['nama_ruangan']) ?>">
            <?php else: ?>
                <div class="dashboard-room-placeholder" aria-hidden="true"><?= lobby_icon('room') ?><span>Ruang kelas</span></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="grid-stat dashboard-stats">
        <article class="card stat-card stat-blue">
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
            <div><strong><?= $stat['Total Booking'] ?></strong><span>Total Booking</span></div>
            <small>Semua pengajuan</small>
        </article>
        <article class="card stat-card stat-green">
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/></svg></span>
            <div><strong><?= $stat['Booking Mendatang'] ?></strong><span>Booking Mendatang</span></div>
            <small class="trend-up">+ 40%</small>
        </article>
        <article class="card stat-card stat-orange">
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <div><strong><?= $stat['Booking Hari Ini'] ?></strong><span>Booking Hari Ini</span></div>
            <small class="trend-down">- 40%</small>
        </article>
        <article class="card stat-card stat-red">
            <span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/></svg></span>
            <div><strong><?= $stat['Ditolak'] ?></strong><span>Ditolak</span></div>
            <small class="trend-down">- 0%</small>
        </article>
    </div>
    <?php else: ?>
    <div class="admin-dashboard-heading">
        <div><h1>Dashboard Admin</h1><p class="muted">Kelola data dan pantau peminjaman ruang kelas.</p></div>
        <div class="admin-date"><small data-live-date><?= tgl_indo(date('Y-m-d')) ?></small><strong data-live-clock><?= date('H:i:s') ?></strong></div>
    </div>
    <div class="grid-stat dashboard-stats admin-stats">
        <article class="card stat-card stat-blue"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21V9l9-5 9 5v12M7 21v-8h10v8"/></svg></span><div><strong><?= $stat['Total Gedung'] ?></strong><span>Total Gedung</span></div></article>
        <article class="card stat-card stat-purple"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg></span><div><strong><?= $stat['Total Ruangan'] ?></strong><span>Total Ruangan</span></div></article>
        <article class="card stat-card stat-orange"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span><div><strong><?= $stat['Total Booking'] ?></strong><span>Total Booking</span></div></article>
        <article class="card stat-card stat-yellow"><span class="stat-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span><div><strong><?= $stat['Booking Hari Ini'] ?></strong><span>Booking Hari Ini</span></div></article>
    </div>
    <?php endif; ?>
</section>

<section class="container bagian">
    <div class="bagian-judul">
        <h2><?= e($judulTabel) ?></h2>
        <?php if (is_admin()): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('pages/booking_kelola.php')) ?>">Kelola semua booking</a>
        <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('pages/booking_saya.php')) ?>">Lihat semua riwayat</a>
        <?php endif; ?>
    </div>
    <div class="table-wrap card">
        <table>
            <thead>
            <tr>
                <th>Tanggal</th><?= is_admin() ? '<th>Pemohon</th>' : '' ?><th>Ruangan</th><th>Sesi</th><th>Keperluan</th><th>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php if (!$daftar): ?>
                <tr><td colspan="<?= is_admin() ? 6 : 5 ?>" class="kosong">Belum ada data.</td></tr>
            <?php endif; ?>
            <?php foreach ($daftar as $b): ?>
                <tr>
                    <td><?= e(tgl_indo($b['tanggal'])) ?></td>
                    <?php if (is_admin()): ?><td><?= e($b['nama_lengkap']) ?></td><?php endif; ?>
                    <td><?= e($b['nama_ruangan']) ?></td>
                    <td><?= e($b['nama_sesi']) ?> (<?= e(jam($b['jam_mulai'])) ?>-<?= e(jam($b['jam_selesai'])) ?>)</td>
                    <td><?= e($b['keperluan']) ?></td>
                    <td><?= badge($b['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php if (is_admin()): ?>
<section class="container bagian">
    <div class="bagian-judul"><div><h2>Aktivitas terbaru</h2><p class="muted">Aktivitas peminjaman yang tercatat di sistem Lobbyin.</p></div></div>
    <?php
    $aktivitas = db_all(
        'SELECT b.status, b.keperluan, b.created_at, u.nama_lengkap, r.nama_ruangan
         FROM booking b JOIN users u ON u.id = b.user_id JOIN ruangan r ON r.id = b.ruangan_id
         ORDER BY b.created_at DESC LIMIT 5'
    );
    ?>
    <div class="feature-grid">
        <?php if (!$aktivitas): ?>
            <div class="card empty-state"><h3>Belum ada aktivitas</h3><p class="muted">Aktivitas peminjaman akan muncul di sini.</p></div>
        <?php else: foreach ($aktivitas as $item): ?>
            <article class="card">
                <div class="bagian-judul"><strong><?= e($item['nama_lengkap']) ?></strong><?= badge($item['status']) ?></div>
                <p class="muted"><?= e($item['nama_ruangan']) ?> &middot; <?= e($item['keperluan']) ?></p>
                <small><?= e(date('d M Y, H:i', strtotime($item['created_at']))) ?></small>
            </article>
        <?php endforeach; endif; ?>
    </div>
</section>
<?php endif; ?>
<?php include __DIR__ . '/../includes/footer.php'; ?>
