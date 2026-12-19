<?php
// Variabel opsional dari halaman: $judul
$skrip = basename($_SERVER['SCRIPT_NAME']);
$inApp = is_login();
function lobby_icon(string $name): string
{
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'building' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 21v-4h6v4M8 7h1m6 0h1M8 11h1m6 0h1"/>',
        'room' => '<path d="M3 21h18M5 21V5l7-2 7 2v16M9 9h.01M15 9h.01M9 13h.01M15 13h.01M10 21v-4h4v4"/>',
        'booking' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18m-13 4h3m-3 3h7"/>',
        'logout' => '<path d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
}
function nav_item(string $path, string $label, string $skrip, string $icon = ''): void
{
    $currentBySection = [
        'ruangan.php' => ['ruangan.php', 'ruangan_tambah.php', 'ruangan_edit.php'],
        'gedung.php' => ['gedung.php', 'gedung_edit.php'],
        'booking_kelola.php' => ['booking_kelola.php', 'booking_tanggapi.php'],
        'booking_tambah.php' => ['booking_tambah.php', 'booking_edit.php'],
    ];
    $currentPage = basename($path);
    $isActive = $currentPage === $skrip || in_array($skrip, $currentBySection[$currentPage] ?? [], true);
    $aktif = $isActive ? ' aktif' : '';
    echo '<a class="side-link' . $aktif . '" href="' . e(url($path)) . '">' . lobby_icon($icon) . '<span>' . e($label) . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul ?? 'Beranda') ?> | Lobbyin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css') . '?v=4') ?>">
</head>
<body>
<?php if ($inApp): ?>
<div class="app-shell">
    <aside class="sidebar" id="app-sidebar" aria-label="Navigasi aplikasi">
        <a class="sidebar-brand" href="<?= e(url('pages/dashboard.php')) ?>">
            <img src="<?= e(url('assets/img/logo.png')) ?>" alt="">
            <span>Lobbyin</span>
        </a>
        <nav class="sidebar-nav">
            <span class="nav-caption">Menu utama</span>
            <?php nav_item('pages/dashboard.php', 'Dashboard', $skrip, 'dashboard'); ?>
            <?php if (!is_admin()): ?>
                <?php nav_item('pages/ruangan.php', 'Daftar Ruangan', $skrip, 'room'); ?>
            <?php endif; ?>
            <?php if (is_admin()): ?>
                <span class="nav-caption">Manajemen</span>
                <?php nav_item('pages/gedung.php', 'Kelola Gedung', $skrip, 'building'); ?>
                <?php nav_item('pages/ruangan.php', 'Kelola Ruangan', $skrip, 'room'); ?>
                <?php nav_item('pages/booking_kelola.php', 'Riwayat Booking', $skrip, 'booking'); ?>
            <?php else: ?>
                <span class="nav-caption">Peminjaman</span>
                <?php nav_item('pages/gedung.php', 'Daftar Gedung', $skrip, 'building'); ?>
                <?php nav_item('pages/booking_tambah.php', 'Ajukan Booking', $skrip, 'booking'); ?>
                <?php nav_item('pages/booking_saya.php', 'Booking Saya', $skrip, 'booking'); ?>
            <?php endif; ?>
        </nav>
        <div class="sidebar-user">
            <span class="avatar"><?= e(strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1))) ?></span>
            <div class="sidebar-user-info">
                <strong><?= e($_SESSION['nama'] ?? $_SESSION['username']) ?></strong>
                <small><?= e(ucfirst($_SESSION['role'] ?? 'Pengguna')) ?></small>
            </div>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>" class="nav-logout">
                <?= csrf_field() ?>
                <button type="submit" class="logout-button" aria-label="Logout" title="Logout"><?= lobby_icon('logout') ?></button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>
    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-heading">
                <button class="menu-toggle" id="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" aria-controls="app-sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div>
                    <h1><?= e($judul ?? 'Dashboard') ?></h1>
                    <p>Lobbyin <span aria-hidden="true">/</span> <?= e($judul ?? 'Dashboard') ?></p>
                </div>
            </div>
            <div class="topbar-user"><div class="topbar-live-time"><strong data-live-clock>--:--:--</strong><small data-live-date>Memuat tanggal...</small></div>
                <button class="topbar-notification" type="button" aria-label="Notifikasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                </button>
                <div class="topbar-user-text"><strong><?= e($_SESSION['nama'] ?? $_SESSION['username']) ?></strong><small><?= e(ucfirst($_SESSION['role'] ?? 'Pengguna')) ?></small></div>
                <span class="avatar"><?= e(strtoupper(substr($_SESSION['nama'] ?? 'U', 0, 1))) ?></span>
            </div>
        </header>
        <main>
<?php else: ?>
<header class="public-topbar">
    <div class="container public-topbar-inner">
        <a class="brand" href="<?= e(url(is_login() ? 'pages/dashboard.php' : 'index.php')) ?>">
            <img src="<?= e(url('assets/img/logo.png')) ?>" alt="" width="36" height="36">
            <span>Lobbyin</span>
        </a>
        <nav class="public-nav" aria-label="Navigasi utama">
            <a href="<?= e(url('index.php')) ?>" class="<?= $skrip === 'index.php' ? 'aktif' : '' ?>">Beranda</a>
            <a href="<?= e(url('auth/login.php')) ?>">Login</a>
            <a class="btn btn-primary btn-sm" href="<?= e(url('auth/register.php')) ?>">Daftar Akun</a>
        </nav>
    </div>
</header>
<main>
<?php endif; ?>
