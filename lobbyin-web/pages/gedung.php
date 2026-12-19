<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
$judul = is_admin() ? 'Kelola Gedung' : 'Daftar Gedung';
$errors = [];
$form = ['nama_gedung' => '', 'keterangan' => ''];

// ---- CREATE ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    csrf_check();
    $form['nama_gedung'] = trim($_POST['nama_gedung'] ?? '');
    $form['keterangan']  = trim($_POST['keterangan'] ?? '');

    if ($form['nama_gedung'] === '' || mb_strlen($form['nama_gedung']) > 50) {
        $errors[] = 'Nama gedung wajib diisi (maks 50 karakter).';
    }
    if (mb_strlen($form['keterangan']) > 150) {
        $errors[] = 'Keterangan maksimal 150 karakter.';
    }
    if (!$errors && db_one('SELECT id FROM gedung WHERE nama_gedung = ?', 's', [$form['nama_gedung']])) {
        $errors[] = 'Nama gedung sudah ada.';
    }
    if (!$errors) {
        db_exec('INSERT INTO gedung (nama_gedung, keterangan) VALUES (?, ?)', 'ss', [$form['nama_gedung'], $form['keterangan']]);
        flash('success', 'Gedung berhasil ditambahkan.');
        redirect('pages/gedung.php');
    }
}

// ---- READ + SEARCH ----
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';
$gedungList = db_all(
    'SELECT g.*, COUNT(r.id) AS jumlah_ruangan
     FROM gedung g LEFT JOIN ruangan r ON r.gedung_id = g.id
     WHERE g.nama_gedung LIKE ? OR g.keterangan LIKE ?
     GROUP BY g.id ORDER BY g.nama_gedung',
    'ss',
    [$like, $like]
);
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian">
    <div class="page-intro"><span class="eyebrow"><?= is_admin() ? 'MANAJEMEN LOKASI' : 'LOKASI KAMPUS' ?></span><h1><?= is_admin() ? 'Kelola gedung' : 'Daftar gedung' ?></h1><p><?= is_admin() ? 'Atur gedung kampus dan jelajahi ruangan berdasarkan lokasi.' : 'Jelajahi gedung kampus dan temukan ruangan yang sesuai kebutuhan.' ?></p></div>
    <?php tampil_flash(); if (is_admin()) { tampil_error($errors); } ?>

    <div class="<?= is_admin() ? 'dua-kolom' : '' ?>">
        <?php if (is_admin()): ?>
        <form method="post" class="form card">
            <h2>Tambah Gedung</h2>
            <?= csrf_field() ?>
            <div class="form-grup">
                <label for="nama_gedung">Nama Gedung</label>
                <input type="text" id="nama_gedung" name="nama_gedung" maxlength="50" required value="<?= e($form['nama_gedung']) ?>">
            </div>
            <div class="form-grup">
                <label for="keterangan">Keterangan</label>
                <input type="text" id="keterangan" name="keterangan" maxlength="150" value="<?= e($form['keterangan']) ?>">
            </div>
            <button type="submit" class="btn btn-primary">Tambah</button>
        </form>
        <?php endif; ?>

        <div>
            <form method="get" class="filter card">
                <input type="search" name="q" placeholder="Cari gedung..." value="<?= e($q) ?>" aria-label="Cari gedung">
                <button type="submit" class="btn btn-primary">Cari</button>
            </form>
            <div class="grid-kartu">
                <?php if (!$gedungList): ?>
                    <div class="card empty-state"><div class="empty-state-icon"><?= lobby_icon('building') ?></div><h3>Gedung belum tersedia</h3><p class="muted">Tambahkan gedung atau ubah kata pencarian.</p></div>
                <?php endif; ?>
                <?php foreach ($gedungList as $g): ?>
                    <article class="card gedung-card">
                        <span class="gedung-mark"><?= lobby_icon('building') ?></span>
                        <h3><?= e($g['nama_gedung']) ?></h3>
                        <p class="muted"><?= e($g['keterangan'] ?: 'Gedung fasilitas kampus') ?></p>
                        <p><strong><?= (int) $g['jumlah_ruangan'] ?></strong> ruangan</p>
                        <div class="aksi">
                            <a class="btn btn-sm btn-primary" href="<?= e(url('pages/ruangan.php?gedung=' . (int) $g['id'])) ?>">Lihat ruangan</a>
                            <?php if (is_admin()): ?>
                                <a class="btn btn-sm btn-ghost" href="<?= e(url('pages/gedung_edit.php?id=' . (int) $g['id'])) ?>">Edit</a>
                                <form method="post" action="<?= e(url('pages/gedung_hapus.php')) ?>" onsubmit="return confirm('Hapus gedung ini?')">
                                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $g['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
