<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
if (is_admin()) {
    flash('warning', 'Admin tidak membuat booking. Gunakan akun mahasiswa/dosen.');
    redirect('pages/booking_kelola.php');
}
$judul = 'Ajukan Booking';
$uid   = (int) $_SESSION['user_id'];

// ---- Parameter alur: tanggal -> ruangan (gedung, lantai, denah) -> sesi ----
$sumber  = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$tanggal = trim($sumber['tanggal'] ?? '');
$tanggalValid = $tanggal !== '' && valid_date($tanggal) && $tanggal >= date('Y-m-d');
$step = $sumber['step'] ?? ($tanggalValid ? 'ruangan' : 'tanggal');
if (!in_array($step, ['tanggal', 'ruangan', 'sesi'], true) || !$tanggalValid) {
    $step = 'tanggal';
}
$errors = [];
if ($tanggal !== '' && !$tanggalValid) {
    $errors[] = 'Tanggal tidak valid atau sudah lewat.';
}

$sesiList   = db_all('SELECT * FROM sesi ORDER BY jam_mulai');
$gedungList = db_all('SELECT id, nama_gedung FROM gedung ORDER BY nama_gedung');
$ruanganId  = (int) ($sumber['ruangan_id'] ?? 0);
$ruangan    = $ruanganId
    ? db_one('SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung g ON g.id = r.gedung_id WHERE r.id = ?', 'i', [$ruanganId])
    : null;
$keperluan   = trim($_POST['keperluan'] ?? '');
$sesiDipilih = (int) ($_POST['sesi_id'] ?? 0);

// ---- Simpan booking (langkah 3) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $step = 'sesi';
    $sesiRow = null;
    foreach ($sesiList as $s) {
        if ((int) $s['id'] === $sesiDipilih) {
            $sesiRow = $s;
        }
    }
    if (!$ruangan) {
        $errors[] = 'Ruangan tidak ditemukan.';
    }
    if (!$tanggalValid) {
        $errors[] = 'Tanggal tidak valid atau sudah lewat.';
    }
    if (!$sesiRow) {
        $errors[] = 'Pilih sesi peminjaman.';
    } elseif ($tanggalValid && sesi_lewat($sesiRow, $tanggal)) {
        $errors[] = 'Sesi tersebut sudah lewat.';
    }
    if (mb_strlen($keperluan) < 3 || mb_strlen($keperluan) > 150) {
        $errors[] = 'Keperluan wajib diisi 3-150 karakter.';
    }

    if (!$errors) {
        global $conn;
        try {
            $conn->begin_transaction();
            // Kunci baris ruangan agar dua orang tidak memesan sesi yang sama bersamaan
            db_all('SELECT id FROM ruangan WHERE id = ? FOR UPDATE', 'i', [$ruanganId]);
            if (in_array($sesiDipilih, sesi_terisi($ruanganId, $tanggal), true)) {
                $conn->rollback();
                $errors[] = 'Sesi baru saja dipesan pengguna lain. Pilih sesi lain.';
            } else {
                db_exec(
                    "INSERT INTO booking (user_id, ruangan_id, sesi_id, tanggal, keperluan, status) VALUES (?, ?, ?, ?, ?, 'Disetujui')",
                    'iiiss',
                    [$uid, $ruanganId, $sesiDipilih, $tanggal, $keperluan]
                );
                $conn->commit();
                flash('success', 'Booking berhasil dan langsung dikonfirmasi.');
                redirect('pages/booking_saya.php');
            }
        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = 'Booking gagal disimpan. Periksa kembali jadwal.';
        }
    }
}

// ---- Data untuk tampilan ----
$gedung = $gedungList[0] ?? null;
$gedungId = (int) ($_GET['gedung_id'] ?? ($ruangan['gedung_id'] ?? 0));
foreach ($gedungList as $g) {
    if ((int) $g['id'] === $gedungId) {
        $gedung = $g;
    }
}
$lantaiList = $gedung ? denah_daftar_lantai($gedung['nama_gedung'], (int) $gedung['id']) : [1];
$lantai = (int) ($_GET['lantai'] ?? ($ruangan['lantai'] ?? 0));
if (!in_array($lantai, $lantaiList, true)) {
    $lantai = $lantaiList[0];
}

// Kalender bulanan (langkah 1)
$bulan = $_GET['bulan'] ?? substr($tanggalValid ? $tanggal : date('Y-m-d'), 0, 7);
if (!preg_match('/^\d{4}-\d{2}$/', $bulan) || !valid_date($bulan . '-01')) {
    $bulan = date('Y-m');
}
if ($bulan < date('Y-m')) {
    $bulan = date('Y-m');
}

include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian booking-flow">
    <div class="page-intro">
        <span class="eyebrow">LOBBYIN &middot; PEMINJAMAN RUANG</span>
        <h1>Booking ruang kelas</h1>
        <p>Pilih tanggal terlebih dahulu, kemudian tentukan gedung, lantai, dan ruang kelas pada denah.</p>
    </div>

    <ol class="booking-steps">
        <li class="<?= $step === 'tanggal' ? 'step-active' : 'step-done' ?>"><span>1</span><div><strong>Pilih tanggal</strong><small>Tentukan hari penggunaan</small></div></li>
        <li class="<?= $step === 'ruangan' ? 'step-active' : ($step === 'sesi' ? 'step-done' : '') ?>"><span>2</span><div><strong>Pilih ruangan</strong><small>Gedung, lantai, dan denah</small></div></li>
        <li class="<?= $step === 'sesi' ? 'step-active' : '' ?>"><span>3</span><div><strong>Pilih sesi</strong><small>Konfirmasi peminjaman</small></div></li>
    </ol>

    <?php tampil_flash(); tampil_error($errors); ?>

<?php if ($step === 'tanggal'): ?>
    <?php
    $awal   = new DateTime($bulan . '-01');
    $jumlah = (int) $awal->format('t');
    $offset = (int) $awal->format('N') - 1;                    // Senin = 0
    $perHari = [];
    foreach (db_all(
        "SELECT tanggal, COUNT(*) AS n FROM booking WHERE tanggal BETWEEN ? AND ? AND status IN ('Pending','Disetujui','Selesai') GROUP BY tanggal",
        'ss',
        [$bulan . '-01', $bulan . '-' . $jumlah]
    ) as $row) {
        $perHari[$row['tanggal']] = (int) $row['n'];
    }
    $prev = (clone $awal)->modify('-1 month')->format('Y-m');
    $next = (clone $awal)->modify('+1 month')->format('Y-m');
    $namaBulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    ?>
    <div class="card booking-panel">
        <div class="panel-heading">
            <span class="step-number">01</span>
            <div><h2>Kapan kelas akan digunakan?</h2><p class="muted">Klik tanggal pada kalender. Angka kecil menunjukkan jumlah sesi yang sudah dipesan pada hari itu.</p></div>
        </div>

        <div class="kalender">
            <div class="kalender-head">
                <?php if ($prev >= date('Y-m')): ?>
                    <a class="btn btn-sm btn-ghost" href="<?= e(url('pages/booking_tambah.php?bulan=' . $prev)) ?>" aria-label="Bulan sebelumnya">&larr;</a>
                <?php else: ?>
                    <span class="btn btn-sm btn-ghost nonaktif" aria-hidden="true">&larr;</span>
                <?php endif; ?>
                <strong><?= e($namaBulan[(int) $awal->format('n')] . ' ' . $awal->format('Y')) ?></strong>
                <a class="btn btn-sm btn-ghost" href="<?= e(url('pages/booking_tambah.php?bulan=' . $next)) ?>" aria-label="Bulan berikutnya">&rarr;</a>
            </div>
            <div class="kalender-grid" role="grid">
                <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?>
                    <div class="kalender-hari" role="columnheader"><?= $h ?></div>
                <?php endforeach; ?>
                <?php for ($i = 0; $i < $offset; $i++): ?><div class="kalender-kosong"></div><?php endfor; ?>
                <?php for ($d = 1; $d <= $jumlah; $d++):
                    $ymd = $bulan . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT);
                    $lewat = $ymd < date('Y-m-d');
                    $kelas = 'kalender-tgl' . ($lewat ? ' lewat' : '') . ($ymd === date('Y-m-d') ? ' hari-ini' : '') . ($ymd === $tanggal ? ' dipilih' : '');
                    $n = $perHari[$ymd] ?? 0;
                    if ($lewat): ?>
                        <span class="<?= $kelas ?>"><b><?= $d ?></b></span>
                    <?php else: ?>
                        <a class="<?= $kelas ?>" href="<?= e(url('pages/booking_tambah.php?step=ruangan&tanggal=' . $ymd)) ?>">
                            <b><?= $d ?></b><?php if ($n): ?><small><?= $n ?> sesi</small><?php endif; ?>
                        </a>
                    <?php endif;
                endfor; ?>
            </div>
        </div>

        <form method="get" class="tanggal-manual">
            <input type="hidden" name="step" value="ruangan">
            <div class="form-grup">
                <label for="tanggal-booking">Atau ketik tanggal langsung</label>
                <input type="date" id="tanggal-booking" name="tanggal" min="<?= date('Y-m-d') ?>" value="<?= $tanggalValid ? e($tanggal) : '' ?>" required>
            </div>
            <button class="btn btn-primary" type="submit">Lanjut pilih ruangan &rarr;</button>
        </form>
    </div>

<?php else: ?>
    <div class="card tanggal-terpilih">
        <span>TANGGAL DIPILIH</span>
        <strong><?= e(tgl_indo($tanggal)) ?></strong>
        <a href="<?= e(url('pages/booking_tambah.php?bulan=' . substr($tanggal, 0, 7))) ?>">Ubah tanggal</a>
    </div>

    <?php if ($step === 'ruangan'): ?>
        <div class="card booking-panel">
            <div class="panel-heading">
                <span class="step-number">02</span>
                <div><h2>Pilih gedung, lantai, lalu ruangan</h2><p class="muted">Status pada denah mengikuti tanggal yang Anda pilih. Klik ruangan yang tersedia untuk lanjut memilih sesi.</p></div>
            </div>
            <?php if (!$gedung): ?>
                <p class="muted">Belum ada gedung terdaftar.</p>
            <?php else:
                $dasar = ['step' => 'ruangan', 'tanggal' => $tanggal];
                $ruanganLantai = db_all(
                    'SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung g ON g.id = r.gedung_id WHERE r.gedung_id = ? AND r.lantai = ? ORDER BY r.nama_ruangan',
                    'ii',
                    [(int) $gedung['id'], $lantai]
                ); ?>
                <div class="pilih-lokasi pilih-lokasi-flat">
                    <div><span class="label-kecil">Gedung</span>
                        <?php render_tab_gedung($gedungList, (int) $gedung['id'], 'pages/booking_tambah.php', $dasar); ?></div>
                    <div><span class="label-kecil">Lantai</span>
                        <?php render_tab_lantai($lantaiList, $lantai, 'pages/booking_tambah.php', $dasar + ['gedung_id' => (int) $gedung['id']]); ?></div>
                </div>
                <?php render_denah([
                    'gedung' => $gedung, 'lantai' => $lantai, 'ruangan' => $ruanganLantai, 'mode' => 'booking', 'tanggal' => $tanggal,
                    'ketersediaan' => denah_ketersediaan((int) $gedung['id'], $lantai, $tanggal, $sesiList),
                ]); ?>
            <?php endif; ?>
        </div>

    <?php elseif ($ruangan): ?>
        <?php $terisi = sesi_terisi($ruanganId, $tanggal); ?>
        <div class="card booking-room-card">
            <div class="booking-room-thumb"><?= foto_html($ruangan['foto'], $ruangan['nama_ruangan']) ?></div>
            <div>
                <small>RUANGAN DIPILIH</small>
                <h2><?= e($ruangan['nama_ruangan']) ?></h2>
                <p><?= e($ruangan['nama_gedung']) ?> &middot; Lantai <?= (int) $ruangan['lantai'] ?> &middot; <?= (int) $ruangan['kapasitas'] ?> orang</p>
                <p><?= e($ruangan['fasilitas'] ?: 'Fasilitas belum dicantumkan') ?></p>
                <?php if (!empty($ruangan['catatan_penggunaan'])): ?><p class="room-note">Catatan: <?= e($ruangan['catatan_penggunaan']) ?></p><?php endif; ?>
            </div>
        </div>

        <form method="post" class="card booking-panel">
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="sesi">
            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
            <input type="hidden" name="ruangan_id" value="<?= $ruanganId ?>">
            <div class="panel-heading">
                <span class="step-number">03</span>
                <div><h2>Pilih sesi peminjaman</h2><p class="muted"><?= e(tgl_indo($tanggal)) ?> &middot; <?= e($ruangan['nama_ruangan']) ?></p></div>
            </div>
            <?php render_sesi_picker($sesiList, $terisi, $tanggal, $sesiDipilih); ?>
            <div class="form-grup">
                <label for="keperluan">Keperluan / Mata Kuliah</label>
                <input id="keperluan" name="keperluan" maxlength="150" required value="<?= e($keperluan) ?>" placeholder="Contoh: Pemrograman Web Dasar">
            </div>
            <div class="form-aksi">
                <button class="btn btn-primary" type="submit">Konfirmasi booking sekarang</button>
                <a class="btn btn-ghost" href="<?= e(url('pages/booking_tambah.php?' . http_build_query(['step' => 'ruangan', 'tanggal' => $tanggal, 'gedung_id' => (int) $ruangan['gedung_id'], 'lantai' => (int) $ruangan['lantai']]))) ?>">&larr; Kembali ke denah</a>
            </div>
        </form>
    <?php else: ?>
        <div class="card empty-state">
            <h3>Ruangan tidak ditemukan</h3>
            <a class="btn btn-primary" href="<?= e(url('pages/booking_tambah.php?step=ruangan&tanggal=' . urlencode($tanggal))) ?>">Kembali ke denah</a>
        </div>
    <?php endif; ?>
<?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
