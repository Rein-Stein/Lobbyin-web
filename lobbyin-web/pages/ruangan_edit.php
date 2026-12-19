<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$judul = 'Edit Ruangan';
$modeEdit = true;

$id   = (int) ($_GET['id'] ?? 0);
$data = db_one('SELECT * FROM ruangan WHERE id = ?', 'i', [$id]);
if (!$data) {
    flash('danger', 'Ruangan tidak ditemukan.');
    redirect('pages/ruangan.php');
}
$fotoLama   = $data['foto'];
$gedungList = db_all('SELECT id, nama_gedung FROM gedung ORDER BY nama_gedung');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['gedung_id']    = (int) ($_POST['gedung_id'] ?? 0);
    $data['nama_ruangan'] = trim($_POST['nama_ruangan'] ?? '');
    $data['lantai']       = (int) ($_POST['lantai'] ?? 0);
    $data['kapasitas']    = (int) ($_POST['kapasitas'] ?? 0);
    $data['fasilitas']    = trim($_POST['fasilitas'] ?? '');
    $data['catatan_penggunaan'] = trim($_POST['catatan_penggunaan'] ?? '');

    if (!db_one('SELECT id FROM gedung WHERE id = ?', 'i', [$data['gedung_id']])) {
        $errors[] = 'Pilih gedung yang valid.';
    }
    if ($data['nama_ruangan'] === '' || mb_strlen($data['nama_ruangan']) > 50) {
        $errors[] = 'Nama ruangan wajib diisi (maks 50 karakter).';
    }
    if ($data['lantai'] < 1 || $data['lantai'] > 20) {
        $errors[] = 'Lantai harus antara 1-20.';
    }
    if ($data['kapasitas'] < 1 || $data['kapasitas'] > 1000) {
        $errors[] = 'Kapasitas harus antara 1-1000.';
    }
    if (mb_strlen($data['fasilitas']) > 150) {
        $errors[] = 'Fasilitas maksimal 150 karakter.';
    }
    if (mb_strlen($data['catatan_penggunaan']) > 255) {
        $errors[] = 'Catatan penggunaan maksimal 255 karakter.';
    }
    if (!$errors && db_one('SELECT id FROM ruangan WHERE gedung_id = ? AND nama_ruangan = ? AND id <> ?', 'isi', [$data['gedung_id'], $data['nama_ruangan'], $id])) {
        $errors[] = 'Nama ruangan sudah ada di gedung tersebut.';
    }

    $fotoBaru = null;
    if (!$errors) {
        $fotoBaru = upload_foto($_FILES['foto'] ?? [], $errUpload);
        if ($errUpload) {
            $errors[] = $errUpload;
        }
    }

    if (!$errors) {
        $fotoSimpan = $fotoBaru ?? $fotoLama;
        db_exec(
            'UPDATE ruangan SET gedung_id = ?, nama_ruangan = ?, lantai = ?, kapasitas = ?, fasilitas = ?, catatan_penggunaan = ?, foto = ? WHERE id = ?',
            'isiisssi',
            [$data['gedung_id'], $data['nama_ruangan'], $data['lantai'], $data['kapasitas'], $data['fasilitas'], $data['catatan_penggunaan'], $fotoSimpan, $id]
        );
        if ($fotoBaru) {
            hapus_foto($fotoLama);               // buang foto lama setelah update sukses
        }
        flash('success', 'Data ruangan berhasil diperbarui.');
        redirect('pages/ruangan.php');
    }
    $data['foto'] = $fotoLama;
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian sempit">
    <div class="page-intro"><span class="eyebrow">MANAJEMEN RUANG</span><h1>Edit ruangan</h1><p>Perbarui informasi dan fasilitas ruangan.</p></div>
    <?php tampil_error($errors); ?>
    <?php include __DIR__ . '/../includes/form_ruangan.php'; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
