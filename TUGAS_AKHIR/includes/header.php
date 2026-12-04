<?php
if (!isset($title)) {
    $title = APP_NAME;
}
if (!isset($active)) {
    $active = '';
}
$bukaVoting = function_exists('voting_buka') ? voting_buka() : true;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> &middot; <?= e(APP_NAME) ?></title>
<meta name="description" content="Sistem pemilihan ketua &amp; wakil ketua OSIS — satu siswa satu suara.">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%2303050f'/%3E%3Cpath d='M25 19.4A10.4 10.4 0 0 1 12.6 7a10.4 10.4 0 1 0 12.4 12.4Z' fill='%2330e6ff'/%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<meta name="theme-color" content="#03050f">
<link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,600;0,700;0,800;1,600;1,700;1,800&family=Barlow:wght@400;500;600;700&family=Rajdhani:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
<link rel="stylesheet" href="<?= url('assets/css/p3r.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/p3r.css') ?>">
</head>
<body>

<?php if (empty($bare)): ?>
<header class="navbar" id="navbar">
  <div class="container nav-inner">
    <a class="brand" href="<?= url('voting.php') ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="18" height="18"><path fill="currentColor" d="M20 14.6A8.6 8.6 0 0 1 9.4 4a8.6 8.6 0 1 0 10.6 10.6Z"/></svg>
      </span>
      <span class="brand-text"><?= e(APP_NAME) ?></span>
    </a>
    <input type="checkbox" id="nav-toggle" class="nav-toggle-box">
    <label for="nav-toggle" class="nav-toggle" aria-label="Buka menu"><span></span></label>
    <nav class="nav-links">
      <a href="<?= url('voting.php') ?>" class="<?= $active === 'voting' ? 'active' : '' ?>">Formulir Pemilihan</a>
      <a href="<?= url('hasil.php') ?>" class="<?= $active === 'hasil' ? 'active' : '' ?>">Hasil Pemilihan</a>
      <span class="live-clock" id="live-clock" aria-label="Waktu sekarang">--:--:--</span>
      <a href="<?= url(isset($_SESSION['admin']) ? 'admin/index.php' : 'admin/login.php') ?>"
         class="btn btn-sm <?= $active === 'admin' ? 'btn-primary' : 'btn-outline' ?>">
        <?= isset($_SESSION['admin']) ? 'Dashboard Admin' : 'Login Admin' ?>
      </a>
    </nav>
  </div>
</header>
<div class="ticker" aria-label="Pengumuman">
  <div class="ticker-track" id="ticker-track">
    <span class="ticker-item">Pemilihan OSIS 2025/2026 &mdash; satu pemilih, satu suara</span>
    <span class="ticker-item">Status voting: <strong><?= $bukaVoting ? 'DIBUKA' : 'DITUTUP' ?></strong></span>
    <span class="ticker-item">Suara rahasia &amp; final setelah dikirim</span>
    <span class="ticker-item">Gunakan NISN terdaftar</span>
    <span class="ticker-item">Pemilihan OSIS 2025/2026 &mdash; satu pemilih, satu suara</span>
    <span class="ticker-item">Status voting: <strong><?= $bukaVoting ? 'DIBUKA' : 'DITUTUP' ?></strong></span>
    <span class="ticker-item">Suara rahasia &amp; final setelah dikirim</span>
    <span class="ticker-item">Gunakan NISN terdaftar</span>
  </div>
</div>
<?php else: ?>
<?php /* pilkos-bar dirender oleh halaman masing-masing (voting.php / sukses.php) */ ?>
<?php endif; ?>
<main class="page">
  <div class="container">
    <?= flash_render() ?>
