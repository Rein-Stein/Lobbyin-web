<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$judul = 'Edit Gedung';

$id   = (int) ($_GET['id'] ?? 0);
$data = db_one('SELECT * FROM gedung WHERE id = ?', 'i', [$id]);
if (!$data) {
    flash('danger', 'Gedung tidak ditemukan.');
    redirect('pages/gedung.php');
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['nama_gedung'] = trim($_POST['nama_gedung'] ?? '');
    $data['keterangan']  = trim($_POST['keterangan'] ?? '');

    if ($data['nama_gedung'] === '' || mb_strlen($data['nama_gedung']) > 50) {
        $errors[] = 'Nama gedung wajib diisi (maks 50 karakter).';
    }
    if (mb_strlen($data['keterangan']) > 150) {
        $errors[] = 'Keterangan maksimal 150 karakter.';
    }
    if (!$errors && db_one('SELECT id FROM gedung WHERE nama_gedung = ? AND id <> ?', 'si', [$data['nama_gedung'], $id])) {
        $errors[] = 'Nama gedung sudah dipakai gedung lain.';
    }
    if (!$errors) {
        db_exec('UPDATE gedung SET nama_gedung = ?, keterangan = ? WHERE id = ?', 'ssi', [$data['nama_gedung'], $data['keterangan'], $id]);
        flash('success', 'Gedung berhasil diperbarui.');
        redirect('pages/gedung.php');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian sempit">
    <div class="page-intro"><span class="eyebrow">MANAJEMEN LOKASI</span><h1>Edit gedung</h1><p>Perbarui nama dan keterangan gedung kampus.</p></div>
    <?php tampil_error($errors); ?>
    <form method="post" class="form card">
        <?= csrf_field() ?>
        <div class="form-grup">
            <label for="nama_gedung">Nama Gedung</label>
            <input type="text" id="nama_gedung" name="nama_gedung" maxlength="50" required value="<?= e($data['nama_gedung']) ?>">
        </div>
        <div class="form-grup">
            <label for="keterangan">Keterangan</label>
            <input type="text" id="keterangan" name="keterangan" maxlength="150" value="<?= e($data['keterangan']) ?>">
        </div>
        <div class="form-aksi">
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            <a href="<?= e(url('pages/gedung.php')) ?>" class="btn btn-ghost">Batal</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
