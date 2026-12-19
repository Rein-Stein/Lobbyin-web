<?php
require_once __DIR__ . '/../includes/init.php';
if (is_login()) {
    redirect('pages/dashboard.php');
}

$judul    = 'Login';
$errors   = [];
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = db_one('SELECT id, nama_lengkap, username, password, role FROM users WHERE username = ?', 's', [$username]);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);                 // cegah session fixation
        $_SESSION['user_id']  = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama']     = $user['nama_lengkap'];
        $_SESSION['role']     = $user['role'];
        flash('success', 'Selamat datang, ' . $user['nama_lengkap'] . '!');
        redirect('pages/dashboard.php');
    }
    $errors[] = 'Username atau password salah.';
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container auth-wrap">
    <div class="auth-layout">
        <aside class="auth-visual">
            <a class="brand auth-brand" href="<?= e(url('index.php')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt=""><span>Lobbyin</span></a>
            <h2>Ruang kampus yang tepat, tinggal selangkah.</h2>
            <p>Masuk untuk menemukan ruang, mengajukan jadwal, dan mengikuti perkembangan permohonan Anda.</p>
            <img src="<?= e(url('assets/img/classroom-illustration.svg')) ?>" alt="">
        </aside>
        <div class="auth-panel">
            <div class="auth-card">
                <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
                <h1>Masuk ke Lobbyin</h1>
                <p class="muted">Gunakan username dan password Anda. Admin juga login melalui halaman ini; sistem mengarahkan sesuai role akun.</p>
                <?php tampil_flash(); tampil_error($errors); ?>
                <form method="post" class="form">
                    <?= csrf_field() ?>
                    <div class="form-grup">
                        <label for="username">Username</label>
                        <div class="auth-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
                            <input type="text" id="username" name="username" required autofocus autocomplete="username" value="<?= e($username) ?>">
                        </div>
                    </div>
                    <div class="form-grup">
                        <label for="password">Password</label>
                        <div class="password-field auth-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                            <input type="password" id="password" name="password" required autocomplete="current-password">
                            <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                </form>
                <p class="auth-alt">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar sebagai mahasiswa atau dosen</a></p>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
