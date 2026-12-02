<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$kelasList = $conn->query("SELECT DISTINCT Kelas FROM siswa ORDER BY FIELD(Kelas,'X','XI','XII')")->fetch_all(MYSQLI_ASSOC);
$jurusanList = $conn->query('SELECT DISTINCT Jurusan FROM siswa ORDER BY Jurusan')->fetch_all(MYSQLI_ASSOC);

$filterKelas   = get('kelas');
$filterJurusan = get('jurusan');

$params  = [];
$types   = '';
$joinSql = '';
$where   = [];
$join    = [];

if ($filterKelas !== '') {
    $join[]  = 'w2.Kelas = ?';
    $types  .= 's';
    $params[] = $filterKelas;
}
if ($filterJurusan !== '') {
    $join[]  = 'w2.Jurusan = ?';
    $types  .= 's';
    $params[] = $filterJurusan;
}

if ($join) {
    $joinSql = '(SELECT v.id_suara, v.id_paslon FROM suara v JOIN siswa w2 ON w2.id_pemilih = v.id_pemilih '
        . 'WHERE ' . implode(' AND ', $join) . ') s';
} else {
    $joinSql = 'suara s';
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
if ($join) {
    $totalSql .= ' JOIN siswa w2 ON w2.id_pemilih = s.id_pemilih WHERE ' . implode(' AND ', $join);
}
$stmt = $conn->prepare($totalSql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalSuara = (int)$stmt->get_result()->fetch_assoc()['c'];
$stmt->close();

$totalPemilih = (int)$conn->query('SELECT COUNT(*) AS c FROM siswa')->fetch_assoc()['c'];
$sudahPilih   = (int)$conn->query('SELECT COUNT(*) AS c FROM suara')->fetch_assoc()['c'];
$partisipasi  = $totalPemilih > 0 ? round($sudahPilih * 100 / $totalPemilih, 1) : 0;
$maksSuara    = $totalSuara;
$final = hasil_final();

$rekapAll = $conn->query(
    'SELECT p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil, COUNT(s.id_suara) AS total
     FROM paslon p
     LEFT JOIN suara s ON s.id_paslon = p.id_paslon
     GROUP BY p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil
     ORDER BY p.nomor_urut'
)->fetch_all(MYSQLI_ASSOC);
$urut = $rekapAll;
usort($urut, function ($a, $b) {
    return $b['total'] <=> $a['total'];
});
$maxTotal = $urut[0]['total'] ?? 0;
$pemenangList = $maxTotal > 0 ? array_values(array_filter($urut, function ($r) use ($maxTotal) {
    return (int)$r['total'] === (int)$maxTotal;
})) : [];
$seri = count($pemenangList) > 1;
$pemenang = $pemenangList[0] ?? null;

$title  = 'Hasil Pemilihan';
$active = 'hasil';
include __DIR__ . '/includes/header.php';
?>

<div class="section-head reveal">
  <h1 class="h-lg">Hasil Pemilihan OSIS</h1>
  <p class="muted"><?= $final
      ? 'Hasil resmi yang telah dikunci panitia berdasarkan tabel <code>suara</code>.'
      : 'Rekap suara real-time berdasarkan tabel <code>suara</code> yang di-JOIN dengan <code>siswa</code> dan <code>paslon</code>.' ?></p>
</div>

<?php if ($final): ?>
  <div class="winner-banner <?= $seri ? 'winner-draw' : '' ?> reveal">
    <div class="winner-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" width="34" height="34"><path fill="currentColor" d="M12 2 15 8.5l7 .6-5.3 4.6 1.6 6.8L12 17l-6.3 3.5 1.6-6.8L2 9.1l7-.6L12 2Z"/></svg>
    </div>
    <div class="winner-body">
      <span class="winner-kicker">Hasil Resmi &mdash; Dikunci Panitia</span>
      <?php if ($seri): ?>
        <strong class="winner-name">HASIL SERI</strong>
        <p class="muted"><?= implode(' &amp; ', array_map(function ($r) {
            return 'Paslon ' . e($r['nomor_urut']) . ' (' . e($r['nama_ketua']) . ' &amp; ' . e($r['nama_wakil']) . ')';
        }, $pemenangList)) ?> &mdash; sama-sama <?= (int)$maxTotal ?> suara.</p>
      <?php elseif ($pemenang): ?>
        <strong class="winner-name">Paslon Nomor <?= e($pemenang['nomor_urut']) ?></strong>
        <p><?= e($pemenang['nama_ketua']) ?> &amp; <?= e($pemenang['nama_wakil']) ?> &mdash; <strong><?= (int)$pemenang['total'] ?></strong> suara (<?= $totalSuara > 0 ? round($pemenang['total'] * 100 / $totalSuara, 1) : 0 ?>%)</p>
      <?php else: ?>
        <strong class="winner-name">Belum Ada Suara</strong>
        <p class="muted">Hasil dikunci, tetapi belum ada suara masuk.</p>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<div class="grid grid-4 stat-grid">
  <div class="card stat tint-teal reveal" style="--i:0"><span class="stat-value" data-count="<?= $totalPemilih ?>" data-stat="pemilih"><?= $totalPemilih ?></span><span class="stat-label">Jumlah Pemilih</span></div>
  <div class="card stat tint-red reveal" style="--i:1"><span class="stat-value" data-count="<?= $sudahPilih ?>" data-stat="sudah"><?= $sudahPilih ?></span><span class="stat-label">Sudah Memilih</span></div>
  <div class="card stat reveal" style="--i:2"><span class="stat-value" data-count="<?= $totalPemilih - $sudahPilih ?>" data-stat="belum"><?= $totalPemilih - $sudahPilih ?></span><span class="stat-label">Belum Memilih</span></div>
  <div class="card stat tint-gold reveal" style="--i:3"><span class="stat-value" data-count="<?= $partisipasi ?>" data-suffix="%" data-stat="part"><?= $partisipasi ?>%</span><span class="stat-label">Partisipasi</span></div>
</div>

<form class="filter-bar reveal" method="get" action="<?= url('hasil.php') ?>">
  <div class="form-group inline">
    <label for="kelas">Kelas</label>
    <select id="kelas" name="kelas" class="input">
      <option value="">Semua Kelas</option>
      <?php foreach ($kelasList as $k): ?>
        <option value="<?= e($k['Kelas']) ?>" <?= $filterKelas === $k['Kelas'] ? 'selected' : '' ?>><?= e($k['Kelas']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="form-group inline">
    <label for="jurusan">Jurusan</label>
    <select id="jurusan" name="jurusan" class="input">
      <option value="">Semua Jurusan</option>
      <?php foreach ($jurusanList as $j): ?>
        <option value="<?= e($j['Jurusan']) ?>" <?= $filterJurusan === $j['Jurusan'] ? 'selected' : '' ?>><?= e($j['Jurusan']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <button type="submit" class="btn btn-primary">Terapkan Filter</button>
  <a href="<?= url('hasil.php') ?>" class="btn btn-outline">Reset</a>
</form>

<section class="section">
  <div class="section-head reveal">
    <h2>Perolehan Suara</h2>
    <?php if ($final): ?>
      <p class="muted">Status: <span class="badge badge-success">Resmi &mdash; Terkunci</span></p>
    <?php elseif ($pemenang && $maxTotal > 0): ?>
      <p class="muted">Sementara ini unggul: <strong>paslon nomor <?= e($pemenang['nomor_urut']) ?></strong> (<?= e($pemenang['nama_ketua']) ?> &amp; <?= e($pemenang['nama_wakil']) ?>)</p>
    <?php endif; ?>
  </div>

  <div class="card chart-card taped reveal"
       data-live-hasil="<?= url('api_hasil.php' . ($filterKelas !== '' || $filterJurusan !== '' ? '?' . http_build_query(array_filter(['kelas' => $filterKelas, 'jurusan' => $filterJurusan])) : '')) ?>">
    <div class="chart-head">
      <span><span class="live-dot" aria-hidden="true"></span>Total suara terkumpul: <strong id="live-total"><?= $totalSuara ?></strong></span>
      <span class="muted">Auto-refresh tiap 8 detik</span>
    </div>
    <?php foreach ($rekap as $i => $r):
        $persen = $totalSuara > 0 ? round($r['total'] * 100 / $totalSuara, 1) : 0;
        $isLead = $pemenang && (int)$r['nomor_urut'] === (int)$pemenang['nomor_urut'] && !$seri; ?>
      <div class="bar-row" data-paslon="<?= (int)$r['id_paslon'] ?>">
        <div class="bar-label">
          <span class="bar-num"><?= e($r['nomor_urut']) ?></span>
          <span class="bar-name"><?= e($r['nama_ketua']) ?> &amp; <?= e($r['nama_wakil']) ?></span>
        </div>
        <div class="bar-track">
          <div class="bar-fill <?= $isLead ? 'lead' : '' ?>" data-width="<?= $persen ?>"></div>
        </div>
        <div class="bar-value">
          <strong data-count="<?= (int)$r['total'] ?>"><?= (int)$r['total'] ?></strong>
          <span class="muted"><?= $persen ?>%</span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="table-wrap card reveal">
    <table class="table" id="tabel-hasil">
      <thead>
        <tr>
          <th>No. Urut</th>
          <th>Ketua</th>
          <th>Wakil Ketua</th>
          <th class="right">Jumlah Suara</th>
          <th class="right">Persentase</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rekap as $r):
            $persen = $totalSuara > 0 ? round($r['total'] * 100 / $totalSuara, 1) : 0; ?>
          <tr>
            <td><span class="chip"><?= e($r['nomor_urut']) ?></span></td>
            <td><?= e($r['nama_ketua']) ?></td>
            <td><?= e($r['nama_wakil']) ?></td>
            <td class="right"><strong><?= (int)$r['total'] ?></strong></td>
            <td class="right"><?= $persen ?>%</td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$rekap): ?>
          <tr><td colspan="5" class="center muted">Belum ada data paslon.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
