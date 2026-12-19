<?php
require_once __DIR__ . '/../includes/init.php';
require_login();
if (is_admin()) {
    redirect('pages/booking_kelola.php');
}
$judul = 'Edit Booking';
$uid   = (int) $_SESSION['user_id'];
$id    = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

$booking = db_one(
    'SELECT b.*, r.nama_ruangan, g.nama_gedung
     FROM booking b JOIN ruangan r ON r.id = b.ruangan_id JOIN gedung g ON g.id = r.gedung_id
     WHERE b.id = ? AND b.user_id = ?',
    'ii',
    [$id, $uid]
);
if (!$booking || $booking['status'] !== 'Pending') {
    flash('danger', 'Booking tidak ditemukan atau sudah diproses admin (tidak bisa diubah).');
    redirect('pages/booking_saya.php');
}

$sumber    = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$tanggal   = trim($sumber['tanggal'] ?? $booking['tanggal']);
$keperluan = $_SERVER['REQUEST_METHOD'] === 'POST' ? trim($_POST['keperluan'] ?? '') : $booking['keperluan'];
$sesiDipilih = (int) ($_POST['sesi_id'] ?? $booking['sesi_id']);
$ruanganId = (int) $booking['ruangan_id'];
$errors = [];

$sesiList = db_all('SELECT * FROM sesi ORDER BY jam_mulai');
$tanggalValid = valid_date($tanggal) && $tanggal >= date('Y-m-d');
if (!$tanggalValid) {
    $errors[] = 'Tanggal tidak valid atau sudah lewat.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sesiRow = null;
    foreach ($sesiList as $s) {
        if ((int) $s['id'] === $sesiDipilih) {
            $sesiRow = $s;
        }
    }
    if (!$sesiRow) {
        $errors[] = 'Pilih salah satu sesi.';
    } elseif ($tanggalValid && sesi_lewat($sesiRow, $tanggal)) {
        $errors[] = 'Sesi tersebut sudah lewat.';
    }
    if (mb_strlen($keperluan) < 3 || mb_strlen($keperluan) > 150) {
        $errors[] = 'Keperluan wajib diisi (3-150 karakter).';
    }

    if (!$errors) {
        global $conn;
        try {
            $conn->begin_transaction();
            db_all('SELECT id FROM ruangan WHERE id = ? FOR UPDATE', 'i', [$ruanganId]);
            if (in_array($sesiDipilih, sesi_terisi($ruanganId, $tanggal, $id), true)) {
                $conn->rollback();
                $errors[] = 'Sesi tersebut sudah dipesan. Pilih sesi atau tanggal lain.';
            } else {
                db_exec(
                    "UPDATE booking SET tanggal = ?, sesi_id = ?, keperluan = ? WHERE id = ? AND user_id = ? AND status = 'Pending'",
                    'sisii',
                    [$tanggal, $sesiDipilih, $keperluan, $id, $uid]
                );
                $conn->commit();
                flash('success', 'Booking berhasil diperbarui.');
                redirect('pages/booking_saya.php');
            }
        } catch (Throwable $ex) {
            $conn->rollback();
            $errors[] = 'Terjadi kesalahan saat menyimpan perubahan.';
        }
    }
}

$terisi = $tanggalValid ? sesi_terisi($ruanganId, $tanggal, $id) : [];
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian sempit">
    <div class="page-intro"><span class="eyebrow">PERUBAHAN PENGAJUAN</span><h1>Edit booking</h1><p>Sesuaikan jadwal dan keperluan sebelum pengajuan diproses.</p></div>
    <p class="muted">Ruangan: <strong><?= e($booking['nama_gedung'] . ' / ' . $booking['nama_ruangan']) ?></strong> (ruangan tidak bisa diganti; batalkan lalu buat booking baru jika perlu).</p>
    <?php tampil_error($errors); ?>

    <form method="get" class="form card">
        <h2>Ganti tanggal</h2>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grup">
            <label for="tanggal">Tanggal</label>
            <input type="date" id="tanggal" name="tanggal" required min="<?= date('Y-m-d') ?>" value="<?= $tanggalValid ? e($tanggal) : e($booking['tanggal']) ?>">
        </div>
        <div class="form-aksi"><button type="submit" class="btn btn-ghost">Cek Ketersediaan</button></div>
    </form>

    <?php if ($tanggalValid): ?>
        <form method="post" class="form card">
            <h2>Sesi &amp; keperluan &mdash; <?= e(tgl_indo($tanggal)) ?></h2>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="tanggal" value="<?= e($tanggal) ?>">
            <?php render_sesi_picker($sesiList, $terisi, $tanggal, $sesiDipilih); ?>
            <div class="form-grup">
                <label for="keperluan">Keperluan / Mata Kuliah</label>
                <input type="text" id="keperluan" name="keperluan" maxlength="150" required value="<?= e($keperluan) ?>">
            </div>
            <div class="form-aksi">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a class="btn btn-ghost" href="<?= e(url('pages/booking_saya.php')) ?>">Batal</a>
            </div>
        </form>
    <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
