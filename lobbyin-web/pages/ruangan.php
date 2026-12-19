<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
$judul = is_admin() ? 'Kelola Ruangan' : 'Daftar Ruangan';

// ---- Pilihan gedung, lantai, dan pencarian ----
$gedungList = db_all('SELECT id, nama_gedung FROM gedung ORDER BY nama_gedung');
if (!$gedungList) {
    flash('warning', 'Belum ada gedung. Tambahkan gedung terlebih dahulu.');
    redirect(is_admin() ? 'pages/gedung.php' : 'pages/dashboard.php');
}
$gedungId = (int) ($_GET['gedung_id'] ?? $_GET['gedung'] ?? 0);
$gedung   = $gedungList[0];
foreach ($gedungList as $g) {
    if ((int) $g['id'] === $gedungId) {
        $gedung = $g;
    }
}
$gedungId   = (int) $gedung['id'];
$lantaiList = denah_daftar_lantai($gedung['nama_gedung'], $gedungId);
$lantai     = (int) ($_GET['lantai'] ?? 0);
if (!in_array($lantai, $lantaiList, true)) {
    $lantai = $lantaiList[0];
}
$q = trim($_GET['q'] ?? '');

// ---- Daftar ruangan pada lantai terpilih (pencarian LIKE) ----
$like = '%' . $q . '%';
$daftar = db_all(
    'SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung g ON g.id = r.gedung_id
     WHERE r.gedung_id = ? AND r.lantai = ? AND (r.nama_ruangan LIKE ? OR r.fasilitas LIKE ?)
     ORDER BY r.nama_ruangan',
    'iiss',
    [$gedungId, $lantai, $like, $like]
);
// Semua ruangan pada lantai itu (untuk denah, tidak terpengaruh pencarian)
$ruanganLantai = db_all(
    'SELECT r.*, g.nama_gedung FROM ruangan r JOIN gedung g ON g.id = r.gedung_id
     WHERE r.gedung_id = ? AND r.lantai = ? ORDER BY r.nama_ruangan',
    'ii',
    [$gedungId, $lantai]
);

$param = ['gedung_id' => $gedungId, 'lantai' => $lantai];

// ---- Mode edit denah (admin) ----
$denahSiap = is_admin() && denah_tabel_ada();
$denahDb   = $denahSiap && denah_muat_db($gedungId, $lantai) !== null;
$edit      = $denahDb && ($_GET['edit'] ?? '') === '1';
$selId     = (int) ($_GET['sel'] ?? 0);
$belumDitempatkan = is_admin() ? denah_belum_ditempatkan($gedung, $lantai, $ruanganLantai) : [];
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian">
    <div class="bagian-judul">
        <div class="page-intro">
            <span class="eyebrow"><?= is_admin() ? 'MANAJEMEN RUANG' : 'RUANG BELAJAR KAMPUS' ?></span>
            <h1><?= is_admin() ? 'Kelola ruangan' : 'Daftar ruangan' ?></h1>
            <p>Pilih gedung dan lantai, daftar ruangan serta denahnya akan menyesuaikan.</p>
        </div>
        <?php if (is_admin()): ?>
            <a class="btn btn-primary" href="<?= e(url('pages/ruangan_tambah.php?' . http_build_query($param))) ?>">+ Tambah Ruangan</a>
        <?php endif; ?>
    </div>
    <?php tampil_flash(); ?>

    <div class="card pilih-lokasi">
        <div>
            <span class="label-kecil">Gedung</span>
            <?php render_tab_gedung($gedungList, $gedungId, 'pages/ruangan.php', []); ?>
        </div>
        <div>
            <span class="label-kecil">Lantai</span>
            <?php render_tab_lantai($lantaiList, $lantai, 'pages/ruangan.php', ['gedung_id' => $gedungId]); ?>
        </div>
        <form method="get" class="cari-ruang">
            <input type="hidden" name="gedung_id" value="<?= $gedungId ?>">
            <input type="hidden" name="lantai" value="<?= $lantai ?>">
            <input type="search" name="q" placeholder="Cari nama ruangan atau fasilitas..." value="<?= e($q) ?>" aria-label="Cari ruangan">
            <button type="submit" class="btn btn-primary">Cari</button>
            <?php if ($q !== ''): ?>
                <a class="btn btn-ghost" href="<?= e(url('pages/ruangan.php?' . http_build_query($param))) ?>">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <h2 class="judul-seksi"><?= e($gedung['nama_gedung']) ?> &middot; Lantai <?= $lantai ?>
        <small><?= count($daftar) ?> ruangan</small></h2>

    <?php if (!$daftar): ?>
        <div class="card empty-state">
            <div class="empty-state-icon"><?= lobby_icon('room') ?></div>
            <h3>Belum ada ruangan</h3>
            <p class="muted"><?= $q !== '' ? 'Tidak ada yang cocok dengan pencarian Anda.' : 'Belum ada ruangan terdaftar di lantai ini.' ?></p>
        </div>
    <?php endif; ?>

    <div class="ruang-list">
        <?php foreach ($daftar as $r): ?>
            <article class="card ruang-item" id="ruang-<?= (int) $r['id'] ?>">
                <div class="ruang-foto"><?= foto_html($r['foto'], $r['nama_ruangan']) ?></div>
                <div class="ruang-isi">
                    <h3><?= e($r['nama_ruangan']) ?></h3>
                    <p class="muted"><?= e($r['nama_gedung']) ?> &middot; Lantai <?= (int) $r['lantai'] ?> &middot; <?= (int) $r['kapasitas'] ?> orang</p>
                    <?php if ($r['fasilitas']): ?>
                        <p class="chips"><?php foreach (array_filter(array_map('trim', explode(',', $r['fasilitas']))) as $f): ?><span><?= e($f) ?></span><?php endforeach; ?></p>
                    <?php endif; ?>
                    <?php if (!empty($r['catatan_penggunaan'])): ?><p class="room-note"><strong>Catatan:</strong> <?= e($r['catatan_penggunaan']) ?></p><?php endif; ?>
                    <div class="aksi">
                        <?php if (is_admin()): ?>
                            <a class="btn btn-sm btn-ghost" href="<?= e(url('pages/ruangan_edit.php?id=' . (int) $r['id'])) ?>">Edit</a>
                            <form method="post" action="<?= e(url('pages/ruangan_hapus.php')) ?>"
                                  onsubmit="return confirm('Hapus ruangan ini beserta seluruh booking-nya?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                            </form>
                        <?php else: ?>
                            <a class="btn btn-sm btn-primary" href="<?= e(url('pages/booking_tambah.php')) ?>">Booking</a>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="card denah-kartu">
        <div class="bagian-judul">
            <div class="page-intro">
                <span class="eyebrow">DENAH LANTAI <?= $lantai ?></span>
                <h2><?= e($gedung['nama_gedung']) ?></h2>
                <p class="muted"><?php if ($edit): ?>Mode edit: klik kotak untuk mengatur isinya. Kotak putus-putus bertanda + adalah slot yang bisa diisi ruangan.<?php elseif (is_admin()): ?>Klik ruangan untuk menuju kartunya. Gunakan Edit denah untuk menempatkan ruangan atau menambah baris.<?php else: ?>Klik ruangan pada denah untuk melihat detailnya.<?php endif; ?></p>
            </div>
            <?php if (is_admin() && !$edit): ?>
                <?php if ($denahDb): ?>
                    <a class="btn btn-primary" href="<?= e(denah_url_edit($gedungId, $lantai)) ?>">Edit denah</a>
                <?php elseif ($denahSiap): ?>
                    <form method="post" action="<?= e(url('pages/denah_aksi.php')) ?>">
                        <?= denah_hidden('inisialisasi', $gedungId, $lantai) ?>
                        <button type="submit" class="btn btn-primary">Edit denah</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <?php if (is_admin() && !$denahSiap): ?>
            <div class="alert alert-warning">Fitur edit denah membutuhkan tabel baru. Import <strong>database_update.sql</strong> lewat phpMyAdmin.</div>
        <?php elseif (is_admin() && $belumDitempatkan && !$edit): ?>
            <div class="alert alert-info"><?= count($belumDitempatkan) ?> ruangan belum ditempatkan di denah:
                <strong><?= e(implode(', ', array_column($belumDitempatkan, 'nama_ruangan'))) ?></strong>. Klik <em>Edit denah</em> untuk menempatkannya.</div>
        <?php endif; ?>
        <?php render_denah([
            'gedung' => $gedung, 'lantai' => $lantai, 'ruangan' => $ruanganLantai,
            'mode' => is_admin() ? 'admin' : 'jelajah', 'edit' => $edit, 'sel' => $selId,
        ]); ?>
        <?php if ($edit): render_denah_editor($gedung, $lantai, $ruanganLantai, $selId); endif; ?>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
