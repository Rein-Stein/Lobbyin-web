<?php
require_once __DIR__ . '/../includes/init.php';
require_admin();
$judul = 'Tambah Ruangan';
$modeEdit = false;

$gedungList = db_all('SELECT id, nama_gedung FROM gedung ORDER BY nama_gedung');
$data = ['gedung_id' => 0, 'nama_ruangan' => '', 'lantai' => 1, 'kapasitas' => 40, 'fasilitas' => '', 'catatan_penggunaan' => '', 'foto' => null];
$errors = [];

// Prefill dari denah / tombol tambah (?gedung_id=&lantai=&nama=)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $data['gedung_id']    = (int) ($_GET['gedung_id'] ?? 0);
    $data['lantai']       = max(1, min(20, (int) ($_GET['lantai'] ?? 1)));
    $data['nama_ruangan'] = mb_substr(trim($_GET['nama'] ?? ''), 0, 50);
}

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
    if (!$errors && db_one('SELECT id FROM ruangan WHERE gedung_id = ? AND nama_ruangan = ?', 'is', [$data['gedung_id'], $data['nama_ruangan']])) {
        $errors[] = 'Nama ruangan sudah ada di gedung tersebut.';
    }

    $foto = null;
    if (!$errors) {
        $foto = upload_foto($_FILES['foto'] ?? [], $errUpload);
        if ($errUpload) {
            $errors[] = $errUpload;
        }
    }

    if (!$errors) {
        db_exec(
            'INSERT INTO ruangan (gedung_id, nama_ruangan, lantai, kapasitas, fasilitas, catatan_penggunaan, foto) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'isiisss',
            [$data['gedung_id'], $data['nama_ruangan'], $data['lantai'], $data['kapasitas'], $data['fasilitas'], $data['catatan_penggunaan'], $foto]
        );
        $gd = db_one('SELECT id, nama_gedung FROM gedung WHERE id = ?', 'i', [$data['gedung_id']]);
        if ($gd && denah_tabel_ada() && denah_inisialisasi($gd, $data['lantai'])) {
            // Arahkan ke mode edit denah agar ruangan baru langsung bisa ditempatkan
            flash('success', 'Ruangan berhasil ditambahkan. Klik kotak putus-putus pada denah untuk menempatkannya.');
            redirect('pages/ruangan.php?' . http_build_query(['gedung_id' => $data['gedung_id'], 'lantai' => $data['lantai'], 'edit' => 1]) . '#denah');
        }
        flash('success', 'Ruangan berhasil ditambahkan.');
        redirect('pages/ruangan.php?' . http_build_query(['gedung_id' => $data['gedung_id'], 'lantai' => $data['lantai']]));
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container bagian sempit">
    <div class="page-intro"><span class="eyebrow">MANAJEMEN RUANG</span><h1>Tambah ruangan</h1><p>Lengkapi lokasi, kapasitas, fasilitas, dan foto ruang kelas.</p></div>
    <?php tampil_error($errors); ?>
    <?php include __DIR__ . '/../includes/form_ruangan.php'; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
