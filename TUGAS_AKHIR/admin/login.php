<?php
require_once __DIR__ . '/../includes/auth.php';

if (!empty($_SESSION['admin'])) {
    redirect('admin/index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = post('username');
    $password = post('password');
    if ($username === ADMIN_USERNAME && password_verify($password, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = $username;
        flash('success', 'Selamat datang kembali, Admin.');
        redirect('admin/index.php');
    }
    $error = 'Username atau password salah.';
}

$title  = 'Login Admin';
$active = 'admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="voting-wrap">
  <div class="bare-head boot boot-1">
    <p class="kop-kicker">Panel Panitia</p>
    <h1>Login <span class="scribble">Admin</span></h1>
    <p class="muted">Kelola data siswa, paslon, dan rekapitulasi suara.</p>
  </div>

  <div class="card card-form taped boot boot-2">
    <?php if ($error): ?>
      <div class="flash flash-error"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" action="<?= url('admin/login.php') ?>" data-validate>
      <?= csrf_field() ?>
      <div class="form-group">
        <label for="username">Nama Admin</label>
        <input class="input" type="text" id="username" name="username" required autofocus autocomplete="username" placeholder="admin">
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <input class="input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
      </div>
      <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk Panel</button>
    </form>
    <p class="muted small center" style="margin-top:1rem">Akun demo: <code>admin</code> / <code>admin123</code></p>
    <p class="kop-note center">Sesi admin berakhir saat logout</p>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
