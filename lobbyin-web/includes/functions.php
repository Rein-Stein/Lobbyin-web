<?php
// ================= Helper umum =================

/** Escape output untuk mencegah XSS */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path)
{
    header('Location: ' . url($path));
    exit;
}

// ================= Flash message =================
function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function tampil_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['tipe']) . '" role="alert">' . e($f['pesan']) . '</div>';
    }
}

function tampil_error(array $errors): void
{
    if ($errors) {
        echo '<div class="alert alert-danger" role="alert"><ul>';
        foreach ($errors as $err) {
            echo '<li>' . e($err) . '</li>';
        }
        echo '</ul></div>';
    }
}

// ================= CSRF =================
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Silakan muat ulang halaman.');
    }
}

// ================= Autentikasi & otorisasi =================
function is_login(): bool
{
    return isset($_SESSION['user_id']);
}

function is_admin(): bool
{
    return ($_SESSION['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_login()) {
        flash('warning', 'Silakan login terlebih dahulu.');
        redirect('auth/login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('danger', 'Halaman ini khusus admin.');
        redirect('pages/dashboard.php');
    }
}

// ================= Database (semua memakai Prepared Statement) =================
function db_exec(string $sql, string $types = '', array $params = []): mysqli_stmt
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt;
}

function db_all(string $sql, string $types = '', array $params = []): array
{
    $stmt = db_exec($sql, $types, $params);
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

function db_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = db_all($sql, $types, $params);
    return $rows[0] ?? null;
}

function db_val(string $sql, string $types = '', array $params = [])
{
    $row = db_one($sql, $types, $params);
    return $row ? array_values($row)[0] : null;
}

// ================= Upload gambar =================
/**
 * Validasi (ekstensi, MIME asli, ukuran maks 2 MB) lalu simpan ke assets/uploads/.
 * Return nama file baru, atau null (cek $error: null = memang tidak ada file).
 */
function upload_foto(array $file, ?string &$error): ?string
{
    $error = null;
    $kode  = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($kode === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE) {
        $error = 'Ukuran foto maksimal 2 MB.';
        return null;
    }
    if ($kode !== UPLOAD_ERR_OK) {
        $error = 'Upload gagal (kode ' . $kode . ').';
        return null;
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Ukuran foto maksimal 2 MB.';
        return null;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        $error = 'Format foto harus JPG, JPEG, PNG, atau WEBP.';
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
        $error = 'File yang diunggah bukan gambar yang valid.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    $namaBaru = bin2hex(random_bytes(8)) . '.' . $ext;   // nama acak, bukan nama asli
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $namaBaru)) {
        $error = 'Gagal menyimpan file ke server.';
        return null;
    }
    return $namaBaru;
}

function hapus_foto(?string $nama): void
{
    if ($nama && preg_match('/^[a-f0-9]{16}\.(jpg|jpeg|png|webp)$/', $nama)) {
        $path = UPLOAD_DIR . $nama;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

function foto_html(?string $foto, string $alt): string
{
    if ($foto) {
        return '<img src="' . e(UPLOAD_URL . $foto) . '" alt="' . e($alt) . '" loading="lazy">';
    }
    return '<div class="foto-kosong" aria-label="Belum ada foto">' . e($alt) . '</div>';
}

// ================= Tanggal, status, sesi =================
function tgl_indo(string $ymd): string
{
    $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($ymd);
    return $hari[(int) date('w', $t)] . ', ' . date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
}

function jam(string $time): string
{
    return substr($time, 0, 5);
}

function valid_date(string $d): bool
{
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

function badge(string $status): string
{
    $warna = ['Pending' => 'warning', 'Disetujui' => 'success', 'Ditolak' => 'danger', 'Dibatalkan' => 'danger', 'Selesai' => 'muted'];
    $label = $status === 'Disetujui' ? 'Berhasil' : $status;
    return '<span class="badge badge-' . ($warna[$status] ?? 'muted') . '">' . e($label) . '</span>';
}

/** ID sesi yang sudah terpakai pada ruangan + tanggal tertentu */
function sesi_terisi(int $ruanganId, string $tanggal, int $kecualiBooking = 0): array
{
    $rows = db_all(
        "SELECT sesi_id FROM booking
         WHERE ruangan_id = ? AND tanggal = ? AND status IN ('Pending','Disetujui','Selesai') AND id <> ?",
        'isi',
        [$ruanganId, $tanggal, $kecualiBooking]
    );
    return array_map('intval', array_column($rows, 'sesi_id'));
}

function sesi_lewat(array $sesi, string $tanggal): bool
{
    return $tanggal === date('Y-m-d') && $sesi['jam_selesai'] <= date('H:i:s');
}

/** Pilihan sesi (radio). Sesi terisi / sudah lewat otomatis disabled */
function render_sesi_picker(array $sesiList, array $terisi, string $tanggal, int $dipilih = 0): void
{
    echo '<div class="sesi-grid">';
    foreach ($sesiList as $s) {
        $isi    = in_array((int) $s['id'], $terisi, true);
        $lewat  = sesi_lewat($s, $tanggal);
        $nonaktif = $isi || $lewat;
        $ket    = $isi ? 'Terisi' : ($lewat ? 'Sudah lewat' : 'Tersedia');
        echo '<label class="sesi-opsi' . ($nonaktif ? ' nonaktif' : '') . '">';
        echo '<input type="radio" name="sesi_id" value="' . (int) $s['id'] . '"'
            . ($nonaktif ? ' disabled' : '')
            . ((int) $s['id'] === $dipilih && !$nonaktif ? ' checked' : '') . ' required>';
        echo '<strong>' . e($s['nama_sesi']) . '</strong>';
        echo '<span>' . e(jam($s['jam_mulai'])) . ' - ' . e(jam($s['jam_selesai'])) . '</span>';
        echo '<small>' . $ket . '</small>';
        echo '</label>';
    }
    echo '</div>';
}

/** Booking yang masih bisa dibatalkan admin: belum dibatalkan/ditolak/selesai dan sesinya belum berakhir */
function booking_bisa_dibatalkan(array $b): bool
{
    if (!in_array($b['status'], ['Pending', 'Disetujui'], true)) {
        return false;
    }
    return $b['tanggal'] > date('Y-m-d') || ($b['tanggal'] === date('Y-m-d') && $b['jam_selesai'] > date('H:i:s'));
}
