<?php
// Admin membatalkan booking dengan alasan (alasan tampil di halaman "Booking Saya" milik pengguna)
require_once __DIR__ . '/../includes/init.php';
require_admin();
$judul = 'Batalkan Booking';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$b = db_one(
    'SELECT b.*, u.nama_lengkap, u.nim_nip, u.role, r.nama_ruangan, g.nama_gedung, s.nama_sesi, s.jam_mulai, s.jam_selesai
     FROM booking b
     JOIN users u ON u.id = b.user_id
     JOIN ruangan r ON r.id = b.ruangan_id
     JOIN gedung g ON g.id = r.gedung_id
     JOIN sesi s ON s.id = b.sesi_id
     WHERE b.id = ?',
    'i',
    [$id]
);
if (!$b) {
    flash('danger', 'Booking tidak ditemukan.');
    redirect('pages/booking_kelola.php');
}
if (!booking_bisa_dibatalkan($b)) {
    flash('warning', 'Booking ini tidak bisa dibatalkan (sudah dibatalkan, ditolak, atau sesinya sudah berakhir).');
    redirect('pages/booking_kelola.php');
}

$alasan = '';
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alasan = trim($_POST['alasan'] ?? '');
    if (mb_strlen($alasan) < 5 || mb_strlen($alasan) > 255) {
        $errors[] = 'Alasan pembatalan wajib diisi (5-255 karakter).';
    }
    if (!$errors) {
        $st = db_exec(
            "UPDATE booking SET status = 'Dibatalkan', tanggapan_admin = ? WHERE id = ? AND status IN ('Pending','Disetujui')",
            'si',
            [$alasan, $id]
        );
        flash('success', 'Booking dibatalkan. Slot jadwal kembali tersedia dan alasan terlihat oleh pemohon.');
        redirect('pages/booking_kelola.php');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian sempit">
    <div class="page-intro"><span class="eyebrow">MONITORING JADWAL</span><h1>Batalkan booking</h1>
        <p>Slot akan kembali tersedia di denah, dan alasan yang Anda tulis akan terlihat oleh pemohon.</p></div>
    <?php tampil_error($errors); ?>

    <div class="card detail">
        <dl>
            <dt>Pemohon</dt><dd><?= e($b['nama_lengkap']) ?> (<?= e($b['nim_nip']) ?>, <?= e(ucfirst($b['role'])) ?>)</dd>
            <dt>Ruangan</dt><dd><?= e($b['nama_gedung'] . ' / ' . $b['nama_ruangan']) ?></dd>
            <dt>Jadwal</dt><dd><?= e(tgl_indo($b['tanggal'])) ?>, <?= e($b['nama_sesi']) ?> (<?= e(jam($b['jam_mulai'])) ?>-<?= e(jam($b['jam_selesai'])) ?>)</dd>
            <dt>Keperluan</dt><dd><?= e($b['keperluan']) ?></dd>
        </dl>
    </div>

    <form method="post" class="form card">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-grup">
            <label for="alasan">Alasan pembatalan</label>
            <textarea id="alasan" name="alasan" rows="3" maxlength="255" required placeholder="Contoh: Ruangan dipakai untuk ujian mendadak."><?= e($alasan) ?></textarea>
        </div>
        <div class="form-aksi">
            <button type="submit" class="btn btn-danger">Batalkan booking</button>
            <a class="btn btn-ghost" href="<?= e(url('pages/booking_kelola.php')) ?>">Kembali</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
