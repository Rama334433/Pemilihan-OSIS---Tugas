<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$filterKelas   = get('kelas');
$filterJurusan = get('jurusan');
$cari          = get('cari');

$types   = '';
$params  = [];
$joinOn  = [];
$where   = [];

if ($filterKelas !== '') {
    $joinOn[]  = 'w2.Kelas = ?';
    $where[]   = 'w.Kelas = ?';
    $types    .= 's';
    $params[]  = $filterKelas;
}
if ($filterJurusan !== '') {
    $joinOn[]  = 'w2.Jurusan = ?';
    $where[]   = 'w.Jurusan = ?';
    $types    .= 's';
    $params[]  = $filterJurusan;
}

$detailSql = 'SELECT v.id_suara, w.NISN, w.Nama_siswa, w.Kelas, w.Jurusan,
                     p.nomor_urut, p.nama_ketua, p.nama_wakil
              FROM suara v
              JOIN siswa w ON w.id_pemilih = v.id_pemilih
              JOIN paslon p ON p.id_paslon = v.id_paslon';
$detailWhere = $where;
$detailTypes = $types;
$detailParams = $params;
if ($cari !== '') {
    $detailWhere[] = '(w.NISN LIKE ? OR w.Nama_siswa LIKE ? OR w.Kelas LIKE ? OR w.Jurusan LIKE ?)';
    $like = '%' . $cari . '%';
    $detailTypes .= 'ssss';
    array_push($detailParams, $like, $like, $like, $like);
}
$detailSql .= $detailWhere ? ' WHERE ' . implode(' AND ', $detailWhere) : '';
$detailSql .= ' ORDER BY p.nomor_urut + 0, w.Nama_siswa';

if (get('export') === 'csv') {
    $stmt = $conn->prepare($detailSql);
    if ($detailTypes !== '') {
        $stmt->bind_param($detailTypes, ...$detailParams);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap_suara_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Jurusan', 'No Urut', 'Nama Ketua', 'Nama Wakil']);
    $no = 1;
    foreach ($rows as $r) {
        fputcsv($out, [
            $no++, $r['NISN'], $r['Nama_siswa'], $r['Kelas'], $r['Jurusan'],
            $r['nomor_urut'], $r['nama_ketua'], $r['nama_wakil'],
        ]);
    }
    fclose($out);
    exit;
}

$joinSql = 'suara s';
if ($joinOn) {
    $joinSql = '(SELECT v.id_suara, v.id_paslon FROM suara v JOIN siswa w2 ON w2.id_pemilih = v.id_pemilih WHERE '
        . implode(' AND ', $joinOn) . ') s';
}
$sql = 'SELECT p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil, COUNT(s.id_suara) AS total
        FROM paslon p
        LEFT JOIN ' . $joinSql . ' ON s.id_paslon = p.id_paslon
        GROUP BY p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil
        ORDER BY p.nomor_urut';
$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$rekap = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$totalSql = 'SELECT COUNT(*) AS c FROM suara s';
if ($joinOn) {
    $totalSql .= ' JOIN siswa w2 ON w2.id_pemilih = s.id_pemilih WHERE ' . implode(' AND ', $joinOn);
}
$stmt = $conn->prepare($totalSql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalFilter = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$stmt = $conn->prepare($detailSql);
if ($detailTypes !== '') {
    $stmt->bind_param($detailTypes, ...$detailParams);
}
$stmt->execute();
$detail = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$perKelas = $conn->query(
    "SELECT w.Kelas, COUNT(w.id_pemilih) AS total, COUNT(v.id_suara) AS memilih
     FROM siswa w
     LEFT JOIN suara v ON v.id_pemilih = w.id_pemilih
     GROUP BY w.Kelas
     ORDER BY FIELD(w.Kelas,'X','XI','XII')"
)->fetch_all(MYSQLI_ASSOC);

$perJurusan = $conn->query(
    'SELECT w.Jurusan, COUNT(w.id_pemilih) AS total, COUNT(v.id_suara) AS memilih
     FROM siswa w
     LEFT JOIN suara v ON v.id_pemilih = w.id_pemilih
     GROUP BY w.Jurusan
     ORDER BY w.Jurusan'
)->fetch_all(MYSQLI_ASSOC);

$kelasList   = $conn->query("SELECT DISTINCT Kelas FROM siswa ORDER BY FIELD(Kelas,'X','XI','XII')")->fetch_all(MYSQLI_ASSOC);
$jurusanList = $conn->query('SELECT DISTINCT Jurusan FROM siswa ORDER BY Jurusan')->fetch_all(MYSQLI_ASSOC);

$title  = 'Rekap Hasil';
$active = 'admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="admin-head boot boot-1">
  <div>
    <h1 class="h-lg">Rekapitulasi Suara</h1>
    <p class="muted">Query JOIN tiga tabel: <code>siswa</code> &times; <code>suara</code> &times; <code>paslon</code>.</p>
  </div>
  <div class="btn-group">
    <a href="<?= url('admin/index.php') ?>" class="btn btn-outline">Dashboard</a>
    <a href="<?= url('admin/hasil.php?export=csv' . ($filterKelas !== '' ? '&kelas=' . urlencode($filterKelas) : '') . ($filterJurusan !== '' ? '&jurusan=' . urlencode($filterJurusan) : '')) ?>"
       class="btn btn-outline">Export CSV</a>
    <a href="<?= url('admin/logout.php') ?>" class="btn btn-danger">Logout</a>
  </div>
</div>

<form class="filter-bar reveal" method="get" action="<?= url('admin/hasil.php') ?>">
  <div class="form-group inline">
    <label for="kelas">Kelas</label>
    <select class="input" id="kelas" name="kelas">
      <option value="">Semua</option>
      <?php foreach ($kelasList as $k): ?>
        <option value="<?= e($k['Kelas']) ?>" <?= $filterKelas === $k['Kelas'] ? 'selected' : '' ?>><?= e($k['Kelas']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group inline">
    <label for="jurusan">Jurusan</label>
    <select class="input" id="jurusan" name="jurusan">
      <option value="">Semua</option>
      <?php foreach ($jurusanList as $j): ?>
        <option value="<?= e($j['Jurusan']) ?>" <?= $filterJurusan === $j['Jurusan'] ? 'selected' : '' ?>><?= e($j['Jurusan']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Filter</button>
  <a href="<?= url('admin/hasil.php') ?>" class="btn btn-outline">Reset</a>
</form>

<div class="grid grid-3">
  <div class="card chart-card taped reveal"
       data-live-hasil="<?= url('api_hasil.php' . ($filterKelas !== '' || $filterJurusan !== '' ? '?' . http_build_query(array_filter(['kelas' => $filterKelas, 'jurusan' => $filterJurusan])) : '')) ?>">
    <h2 class="card-title">Suara per Paslon<?= $filterKelas !== '' || $filterJurusan !== '' ? ' (terfilter)' : '' ?></h2>
    <div class="chart-head">
      <span><span class="live-dot" aria-hidden="true"></span>Total: <strong id="live-total"><?= $totalFilter ?></strong></span>
      <span class="muted">Auto-refresh tiap 8 detik</span>
    </div>
    <?php foreach ($rekap as $r):
        $persen = $totalFilter > 0 ? round($r['total'] * 100 / $totalFilter, 1) : 0; ?>
      <div class="bar-row" data-paslon="<?= (int)$r['id_paslon'] ?>">
        <div class="bar-label">
          <span class="bar-num"><?= e($r['nomor_urut']) ?></span>
          <span class="bar-name"><?= e($r['nama_ketua']) ?></span>
        </div>
        <div class="bar-track"><div class="bar-fill" data-width="<?= $persen ?>"></div></div>
        <div class="bar-value"><strong data-count="<?= (int)$r['total'] ?>"><?= (int)$r['total'] ?></strong><span class="muted"><?= $persen ?>%</span></div>
      </div>
    <?php endforeach; ?>
    <p class="muted small">Total suara<?= $totalFilter !== (int)$conn->query('SELECT COUNT(*) AS c FROM suara')->fetch_assoc()['c'] ? ' pada filter ini' : '' ?>: <strong><?= $totalFilter ?></strong></p>
  </div>

  <div class="card reveal reveal-zoom">
    <h2 class="card-title">Per Kelas</h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Kelas</th><th class="right">Pemilih</th><th class="right">Memilih</th></tr></thead>
        <tbody>
          <?php foreach ($perKelas as $k): ?>
            <tr>
              <td><span class="chip"><?= e($k['Kelas']) ?></span></td>
              <td class="right"><?= (int)$k['total'] ?></td>
              <td class="right"><strong><?= (int)$k['memilih'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card reveal reveal-zoom">
    <h2 class="card-title">Per Jurusan</h2>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Jurusan</th><th class="right">Pemilih</th><th class="right">Memilih</th></tr></thead>
        <tbody>
          <?php foreach ($perJurusan as $j): ?>
            <tr>
              <td><?= e($j['Jurusan']) ?></td>
              <td class="right"><?= (int)$j['total'] ?></td>
              <td class="right"><strong><?= (int)$j['memilih'] ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<form class="filter-bar reveal" method="get" action="<?= url('admin/hasil.php') ?>">
  <div class="form-group inline grow">
    <label for="cari">Cari Suara</label>
    <input class="input" type="search" id="cari" name="cari" value="<?= e($cari) ?>"
           placeholder="Cari NISN / nama / kelas / jurusan...">
  </div>
  <input type="hidden" name="kelas" value="<?= e($filterKelas) ?>">
  <input type="hidden" name="jurusan" value="<?= e($filterJurusan) ?>">
  <button type="submit" class="btn btn-primary">Cari</button>
</form>

<div class="table-wrap card reveal">
  <h2 class="card-title">Detail Suara Masuk (<?= count($detail) ?>)</h2>
  <table class="table" id="tabel-data">
    <thead>
      <tr>
        <th>#</th>
        <th>NISN</th>
        <th>Nama Pemilih</th>
        <th>Kelas</th>
        <th>Jurusan</th>
        <th>Pilihan</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($detail as $i => $d): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><code><?= e($d['NISN']) ?></code></td>
          <td><?= e($d['Nama_siswa']) ?></td>
          <td><span class="chip"><?= e($d['Kelas']) ?></span></td>
          <td><?= e($d['Jurusan']) ?></td>
          <td>
            <span class="chip"><?= e($d['nomor_urut']) ?></span>
            <?= e($d['nama_ketua']) ?> &amp; <?= e($d['nama_wakil']) ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$detail): ?>
        <tr><td colspan="6" class="center muted">Belum ada suara cocok dengan filter/pencarian.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
