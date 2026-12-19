<?php
require_once __DIR__ . '/includes/init.php';
$judul = 'Beranda';

$totalRuangan = (int) db_val('SELECT COUNT(*) FROM ruangan');
$totalGedung  = (int) db_val('SELECT COUNT(*) FROM gedung');
$bookingHariIni = (int) db_val("SELECT COUNT(*) FROM booking WHERE tanggal = CURDATE() AND status = 'Disetujui'");
$ruanganTerbaru = db_all(
    'SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung g ON g.id = r.gedung_id ORDER BY r.id DESC LIMIT 6'
);
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <span class="eyebrow hero-eyebrow">SISTEM INFORMASI KAMPUS</span>
            <h1>Ruang belajar, terjadwal lebih mudah.</h1>
            <p>Lobbyin memudahkan mahasiswa dan dosen menemukan ruang kelas, mengajukan jadwal, dan memesan jadwal secara langsung dalam satu tempat.</p>
            <div class="hero-aksi">
                <?php if (is_login()): ?>
                    <a class="btn btn-gold" href="<?= e(url('pages/dashboard.php')) ?>">Buka Dashboard</a>
                <?php else: ?>
                    <a class="btn btn-gold" href="<?= e(url('auth/register.php')) ?>">Daftar Sekarang</a>
                    <a class="btn btn-outline-light" href="<?= e(url('auth/login.php')) ?>">Login</a>
                <?php endif; ?>
            </div>
            <ul class="hero-stat">
                <li><strong><?= $totalGedung ?></strong> Gedung tersedia</li>
                <li><strong><?= $totalRuangan ?></strong> Ruang kelas</li>
                <li><strong><?= $bookingHariIni ?></strong> Booking hari ini</li>
            </ul>
        </div>
        <div class="hero-visual">
            <img src="<?= e(url('assets/img/classroom-illustration.svg')) ?>" alt="Ilustrasi ruang kelas dengan papan tulis dan meja belajar">
        </div>
    </div>
</section>

<section class="container bagian">
    <div class="page-intro">
        <span class="eyebrow">DIBUAT UNTUK KAMPUS</span>
        <h2>Semua kebutuhan peminjaman, lebih teratur.</h2>
        <p>Informasi ruang dan status pengajuan tersusun rapi agar Anda dapat fokus pada kegiatan belajar dan mengajar.</p>
    </div>
    <div class="feature-grid">
        <article class="card feature-card">
            <span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m-13 4h3m-3 3h7"/></svg></span>
            <h3>Jadwal lebih jelas</h3>
            <p class="muted">Lihat sesi yang tersedia dan hindari bentrok sebelum mengirim pengajuan.</p>
        </article>
        <article class="card feature-card">
            <span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 4 7v5c0 5 3.4 8 8 9 4.6-1 8-4 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg></span>
            <h3>Booking langsung</h3>
            <p class="muted">Pesan ruangan yang tersedia tanpa menunggu persetujuan admin.</p>
        </article>
        <article class="card feature-card">
            <span class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 21V5l7-2 7 2v16M9 9h.01M15 9h.01M9 13h.01M15 13h.01"/></svg></span>
            <h3>Info ruang terpusat</h3>
            <p class="muted">Kenali kapasitas, lokasi, dan fasilitas ruang sebelum menentukan pilihan.</p>
        </article>
    </div>
</section>

<section class="container bagian">
    <div class="bagian-judul"><div><span class="eyebrow">PILIH LOKASI</span><h2>Ruangan terbaru</h2></div><a class="btn btn-ghost" href="<?= e(url(is_login() ? 'pages/ruangan.php' : 'auth/login.php')) ?>">Lihat semua ruangan</a></div>
    <div class="grid-kartu">
        <?php foreach ($ruanganTerbaru as $r): ?>
            <article class="card kartu-ruangan">
                <div class="foto"><?= foto_html($r['foto'], $r['nama_ruangan']) ?></div>
                <div class="isi">
                    <h3><?= e($r['nama_ruangan']) ?></h3>
                    <p class="muted"><?= e($r['nama_gedung']) ?> &middot; Lantai <?= (int) $r['lantai'] ?> &middot; <?= (int) $r['kapasitas'] ?> orang</p>
                    <p><?= e($r['fasilitas']) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="container bagian">
    <div class="page-intro"><span class="eyebrow">TIGA LANGKAH MUDAH</span><h2>Cara mengajukan peminjaman</h2></div>
    <ol class="how-grid">
        <li><strong>Masuk ke Lobbyin</strong><span class="muted">Daftar sebagai mahasiswa atau dosen, lalu masuk dengan akun Anda.</span></li>
        <li><strong>Pilih ruang dan sesi</strong><span class="muted">Tentukan tanggal dan periksa sesi yang masih tersedia.</span></li>
        <li><strong>Pantau pengajuan</strong><span class="muted">Booking langsung tersimpan jika jadwal tersedia.</span></li>
    </ol>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
