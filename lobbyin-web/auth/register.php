<?php
require_once __DIR__ . '/../includes/init.php';
if (is_login()) {
    redirect('pages/dashboard.php');
}

$judul  = 'Daftar Akun';
$errors = [];
$form   = ['nama_lengkap' => '', 'username' => '', 'nim_nip' => '', 'role' => 'mahasiswa'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $form['username']     = trim($_POST['username'] ?? '');
    $form['nim_nip']      = trim($_POST['nim_nip'] ?? '');
    $form['role']         = $_POST['role'] ?? '';
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (mb_strlen($form['nama_lengkap']) < 3 || mb_strlen($form['nama_lengkap']) > 100) {
        $errors[] = 'Nama lengkap harus 3-100 karakter.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/', $form['username'])) {
        $errors[] = 'Username 4-30 karakter: huruf, angka, atau underscore.';
    }
    if ($form['nim_nip'] === '' || mb_strlen($form['nim_nip']) > 30) {
        $errors[] = 'NIM/NIP wajib diisi (maks 30 karakter).';
    }
    if (!in_array($form['role'], ['mahasiswa', 'dosen'], true)) {   // admin tidak bisa daftar sendiri
        $errors[] = 'Peran tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }
    if (!$errors && db_one('SELECT id FROM users WHERE username = ?', 's', [$form['username']])) {
        $errors[] = 'Username sudah dipakai.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db_exec(
            'INSERT INTO users (nama_lengkap, username, nim_nip, password, role) VALUES (?, ?, ?, ?, ?)',
            'sssss',
            [$form['nama_lengkap'], $form['username'], $form['nim_nip'], $hash, $form['role']]
        );
        flash('success', 'Registrasi berhasil. Silakan login.');
        redirect('auth/login.php');
    }
}
include __DIR__ . '/../includes/header.php';
?>
<section class="container auth-wrap">
    <div class="auth-layout">
        <aside class="auth-visual">
            <a class="brand auth-brand" href="<?= e(url('index.php')) ?>"><img src="<?= e(url('assets/img/logo.png')) ?>" alt=""><span>Lobbyin</span></a>
            <h2>Mulai atur ruang kegiatan Anda.</h2>
            <p>Buat akun Lobbyin untuk melihat fasilitas ruang kelas dan mengirim pengajuan peminjaman.</p>
            <img src="<?= e(url('assets/img/classroom-illustration.svg')) ?>" alt="">
        </aside>
        <div class="auth-panel">
            <div class="auth-card">
                <span class="eyebrow">AKUN BARU LOBBYIN</span>
                <h1>Buat akun Anda</h1>
                <p class="muted">Pendaftaran tersedia untuk mahasiswa dan dosen.</p>
                <?php tampil_error($errors); ?>
                <form method="post" class="form" novalidate>
                    <?= csrf_field() ?>
                    <div class="form-grup">
                        <label for="nama_lengkap">Nama Lengkap</label>
                        <div class="auth-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" required value="<?= e($form['nama_lengkap']) ?>">
                        </div>
                    </div>
                    <div class="form-baris">
                        <div class="form-grup">
                            <label for="username">Username</label>
                            <div class="auth-input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
                                <input type="text" id="username" name="username" required autocomplete="username" value="<?= e($form['username']) ?>">
                            </div>
                        </div>
                        <div class="form-grup">
                            <label for="nim_nip">NIM / NIP</label>
                            <div class="auth-input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4m-4 4h7m3-4h.01"/></svg>
                                <input type="text" id="nim_nip" name="nim_nip" required value="<?= e($form['nim_nip']) ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-grup">
                        <label for="role">Peran</label>
                        <select id="role" name="role">
                            <option value="mahasiswa" <?= $form['role'] === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                            <option value="dosen" <?= $form['role'] === 'dosen' ? 'selected' : '' ?>>Dosen</option>
                        </select>
                    </div>
                    <div class="form-baris">
                        <div class="form-grup">
                            <label for="password">Password</label>
                            <div class="password-field auth-input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                                <input type="password" id="password" name="password" required autocomplete="new-password">
                                <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false">Tampilkan</button>
                            </div>
                        </div>
                        <div class="form-grup">
                            <label for="konfirmasi">Konfirmasi Password</label>
                            <div class="password-field auth-input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/></svg>
                                <input type="password" id="konfirmasi" name="konfirmasi" required autocomplete="new-password">
                                <button class="password-toggle" type="button" data-password-toggle aria-controls="konfirmasi" aria-pressed="false">Tampilkan</button>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Daftar Akun</button>
                </form>
                <p class="auth-alt">Sudah memiliki akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
            </div>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
