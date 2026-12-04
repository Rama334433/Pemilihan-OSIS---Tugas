<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$stat = [];
$stat['siswa']  = (int)$conn->query('SELECT COUNT(*) AS c FROM siswa')->fetch_assoc()['c'];
$stat['paslon'] = (int)$conn->query('SELECT COUNT(*) AS c FROM paslon')->fetch_assoc()['c'];
$stat['suara']  = (int)$conn->query('SELECT COUNT(*) AS c FROM suara')->fetch_assoc()['c'];
$stat['belum']  = $stat['siswa'] - $stat['suara'];
$stat['part']   = $stat['siswa'] > 0 ? round($stat['suara'] * 100 / $stat['siswa'], 1) : 0;

$perJurusan = $conn->query(
    'SELECT s.Jurusan, COUNT(s.id_pemilih) AS total, COUNT(v.id_suara) AS memilih
     FROM siswa s
     LEFT JOIN suara v ON v.id_pemilih = s.id_pemilih
     GROUP BY s.Jurusan
     ORDER BY s.Jurusan'
)->fetch_all(MYSQLI_ASSOC);

$perKelas = $conn->query(
    "SELECT s.Kelas, COUNT(s.id_pemilih) AS total, COUNT(v.id_suara) AS memilih
     FROM siswa s
     LEFT JOIN suara v ON v.id_pemilih = s.id_pemilih
     GROUP BY s.Kelas
     ORDER BY FIELD(s.Kelas,'X','XI','XII')"
)->fetch_all(MYSQLI_ASSOC);

$rekapPaslon = $conn->query(
    'SELECT p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil, COUNT(v.id_suara) AS total
     FROM paslon p
     LEFT JOIN suara v ON v.id_paslon = p.id_paslon
     GROUP BY p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil
     ORDER BY total DESC, p.nomor_urut'
)->fetch_all(MYSQLI_ASSOC);

$st = pengaturan();

$title  = 'Dashboard Admin';
$active = 'admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="admin-head boot boot-1">
  <div>
    <h1 class="h-lg">Dashboard Admin</h1>
    <p class="muted">Ringkasan sistem pemilihan OSIS.</p>
  </div>
  <div class="btn-group">
    <a href="<?= url('admin/siswa.php?tambah=1') ?>" class="btn btn-primary">+ Tambah Siswa</a>
    <a href="<?= url('admin/paslon.php?tambah=1') ?>" class="btn btn-outline">+ Tambah Paslon</a>
    <a href="<?= url('admin/hasil.php') ?>" class="btn btn-outline">Rekap Lengkap</a>
    <a href="<?= url('admin/logout.php') ?>" class="btn btn-danger">Logout</a>
  </div>
</div>

<div class="card status-card taped reveal">
  <div class="status-info">
    <h2 class="card-title">Status Pemilu</h2>
    <div class="status-badges">
      <span class="badge <?= $st['voting_buka'] ? 'badge-success' : 'badge-error' ?>">
        Voting <?= $st['voting_buka'] ? 'Dibuka' : 'Ditutup' ?>
      </span>
      <span class="badge <?= $st['hasil_final'] ? 'badge-success' : 'badge-info' ?>">
        Hasil <?= $st['hasil_final'] ? 'Resmi (Terkunci)' : 'Sementara' ?>
      </span>
    </div>
    <p class="muted small">Kunci hasil resmi hanya bisa dilakukan setelah voting ditutup.</p>
  </div>
  <div class="btn-group">
    <form method="post" action="<?= url('admin/proses.php') ?>"
          data-confirm="<?= $st['voting_buka'] ? 'Tutup voting sekarang? Pemilih tidak akan bisa memilih lagi.' : 'Buka kembali voting?' ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="set_status">
      <input type="hidden" name="key" value="voting_buka">
      <input type="hidden" name="val" value="<?= $st['voting_buka'] ? '0' : '1' ?>">
      <button type="submit" class="btn <?= $st['voting_buka'] ? 'btn-danger' : 'btn-primary' ?>">
        <?= $st['voting_buka'] ? 'Tutup Voting' : 'Buka Voting' ?>
      </button>
    </form>
    <form method="post" action="<?= url('admin/proses.php') ?>"
          data-confirm="<?= $st['hasil_final'] ? 'Buka kunci hasil? Hasil kembali berstatus sementara.' : 'Kunci hasil resmi? Pemenang akan diumumkan ke publik.' ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="set_status">
      <input type="hidden" name="key" value="hasil_final">
      <input type="hidden" name="val" value="<?= $st['hasil_final'] ? '0' : '1' ?>">
      <button type="submit" class="btn <?= $st['hasil_final'] ? 'btn-outline' : 'btn-success' ?>">
        <?= $st['hasil_final'] ? 'Buka Kunci Hasil' : 'Kunci Hasil Resmi' ?>
      </button>
    </form>
  </div>
</div>

<div class="grid grid-4 stat-grid" data-stat-root>
  <div class="card stat tint-teal reveal" style="--i:0"><span class="stat-value" data-count="<?= $stat['siswa'] ?>" data-stat="pemilih"><?= $stat['siswa'] ?></span><span class="stat-label">Siswa / Pemilih</span></div>
  <div class="card stat tint-red reveal" style="--i:1"><span class="stat-value" data-count="<?= $stat['paslon'] ?>" data-stat="paslon"><?= $stat['paslon'] ?></span><span class="stat-label">Paslon</span></div>
  <div class="card stat reveal" style="--i:2"><span class="stat-value" data-count="<?= $stat['suara'] ?>" data-stat="sudah"><?= $stat['suara'] ?></span><span class="stat-label">Suara Masuk</span></div>
  <div class="card stat tint-gold reveal" style="--i:3"><span class="stat-value" data-count="<?= $stat['part'] ?>" data-suffix="%" data-stat="part"><?= $stat['part'] ?>%</span><span class="stat-label">Partisipasi</span></div>
</div>

<div class="grid grid-2">
  <div class="card reveal reveal-left">
    <h2 class="card-title">Suara per Paslon</h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>No.</th><th>Ketua</th><th>Wakil</th><th class="right">Suara</th></tr></thead>
        <tbody>
          <?php foreach ($rekapPaslon as $r): ?>
            <tr>
              <td><span class="chip"><?= e($r['nomor_urut']) ?></span></td>
              <td><?= e($r['nama_ketua']) ?></td>
              <td><?= e($r['nama_wakil']) ?></td>
              <td class="right"><strong><?= (int)$r['total'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$rekapPaslon): ?>
            <tr><td colspan="4" class="center muted">Belum ada paslon.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card reveal reveal-right">
    <h2 class="card-title">Partisipasi per Kelas</h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kelas</th><th class="right">Pemilih</th><th class="right">Sudah Memilih</th><th class="right">%</th></tr></thead>
        <tbody>
          <?php foreach ($perKelas as $k):
              $p = $k['total'] > 0 ? round($k['memilih'] * 100 / $k['total'], 1) : 0; ?>
            <tr>
              <td><strong><?= e($k['Kelas']) ?></strong></td>
              <td class="right"><?= (int)$k['total'] ?></td>
              <td class="right"><?= (int)$k['memilih'] ?></td>
              <td class="right"><?= $p ?>%</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="card taped reveal" style="margin-top:1.25rem">
  <h2 class="card-title">Partisipasi per Jurusan</h2>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Jurusan</th><th class="right">Pemilih</th><th class="right">Sudah Memilih</th><th class="right">Belum</th><th class="right">%</th></tr></thead>
      <tbody>
        <?php foreach ($perJurusan as $j):
            $p = $j['total'] > 0 ? round($j['memilih'] * 100 / $j['total'], 1) : 0; ?>
          <tr>
            <td><strong><?= e($j['Jurusan']) ?></strong></td>
            <td class="right"><?= (int)$j['total'] ?></td>
            <td class="right"><?= (int)$j['memilih'] ?></td>
            <td class="right"><?= (int)$j['total'] - (int)$j['memilih'] ?></td>
            <td class="right"><?= $p ?>%</td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
