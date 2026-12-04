<?php
require_once __DIR__ . '/includes/auth.php';

$detail = $_SESSION['sukses'] ?? null;
if (!$detail) {
    flash('warning', 'Tidak ada konfirmasi suara untuk ditampilkan.');
    redirect('index.php');
}

$title  = 'Suara Tercatat';
$active = 'voting';
$bare   = true;
include __DIR__ . '/includes/header.php';
?>

<div class="pilkos-bar">
  <div class="container pilkos-inner">
    <a class="pilkos-brand" href="<?= url('voting.php') ?>">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="15" height="15"><path fill="currentColor" d="M20 14.6A8.6 8.6 0 0 1 9.4 4a8.6 8.6 0 1 0 10.6 10.6Z"/></svg>
      </span>
      <span>Pemilihan OSIS 2025/2026</span>
    </a>
    <div class="pilkos-meta">
      <span class="status-pill status-open">Suara Tercatat</span>
      <span class="live-clock" id="live-clock">00:00:00</span>
    </div>
  </div>
</div>

<div class="voting-wrap">
  <div class="card card-form success-card taped reveal">
    <span class="stamp-sah">TERVERIFIKASI</span>
    <div class="success-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="42" height="42">
        <path fill="currentColor" d="M12 2A10 10 0 1 0 22 12 10 10 0 0 0 12 2Zm-1.2 14.4-4-4L8.2 11l2.6 2.6L15.8 8.6l1.4 1.4Z"/>
      </svg>
    </div>
    <h1 class="h-lg">Suara Tercatat</h1>
    <p class="muted">Terima kasih, <strong><?= e($detail['nama']) ?></strong> (NISN <?= e($detail['nisn']) ?>), hak pilih Anda sudah digunakan.</p>

    <div class="receipt">
      <div class="receipt-num"><?= e($detail['nomor']) ?></div>
      <div class="receipt-body">
        <span class="paslon-label">Anda memilih nomor</span>
        <strong><?= e($detail['ketua']) ?> &amp; <?= e($detail['wakil']) ?></strong>
      </div>
    </div>

    <p class="muted small">Suara bersifat tetap dan tidak dapat diubah. Halaman ini hanya bukti keikutsertaan Anda.</p>
    <p class="kop-note">Simpan halaman ini sebagai bukti keikutsertaan</p>

    <div class="form-actions center">
      <a href="<?= url('voting.php') ?>" class="btn btn-primary">Ke Formulir Pemilihan</a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
