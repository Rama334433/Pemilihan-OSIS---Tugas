<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$q      = get('q');
$editId = (int)get('edit');
$mode   = get('tambah') === '1' ? 'tambah' : ($editId > 0 ? 'ubah' : 'list');

$formRow = [
    'id_pemilih' => '',
    'NISN'       => '',
    'Nama_siswa' => '',
    'Kelas'      => 'X',
    'Jurusan'    => '',
];

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT id_pemilih, NISN, Nama_siswa, Kelas, Jurusan FROM siswa WHERE id_pemilih = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($found) {
        $formRow = $found;
        $mode = 'ubah';
    } else {
        flash('error', 'Data siswa tidak ditemukan.');
        redirect('admin/siswa.php');
    }
}

$sql  = 'SELECT s.id_pemilih, s.NISN, s.Nama_siswa, s.Kelas, s.Jurusan,
                (SELECT COUNT(*) FROM suara v WHERE v.id_pemilih = s.id_pemilih) AS sudah
         FROM siswa s';
$types  = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' WHERE (s.NISN LIKE ? OR s.Nama_siswa LIKE ? OR s.Kelas LIKE ? OR s.Jurusan LIKE ?)';
    $types = 'ssss';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY s.Nama_siswa';

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$daftar = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$jurusanList = $conn->query('SELECT DISTINCT Jurusan FROM siswa ORDER BY Jurusan')->fetch_all(MYSQLI_ASSOC);

$title  = 'Kelola Siswa';
$active = 'admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="admin-head boot boot-1">
  <div>
    <h1 class="h-lg">Data Siswa (Pemilih)</h1>
    <p class="muted">Tabel <code>siswa</code> &mdash; <?= count($daftar) ?> data ditampilkan.</p>
  </div>
  <div class="btn-group">
    <a href="<?= url('admin/index.php') ?>" class="btn btn-outline">Dashboard</a>
    <a href="<?= url('admin/siswa.php' . ($mode === 'list' ? '?tambah=1' : '')) ?>" class="btn btn-primary">
      <?= $mode === 'list' ? '+ Tambah Siswa' : 'Kembali ke Daftar' ?>
    </a>
    <a href="<?= url('admin/logout.php') ?>" class="btn btn-danger">Logout</a>
  </div>
</div>

<?php if ($mode !== 'list'): ?>
  <div class="card card-form taped boot boot-2">
    <h2><?= $mode === 'tambah' ? 'Tambah Siswa Baru' : 'Ubah Data Siswa #' . (int)$formRow['id_pemilih'] ?></h2>
    <form method="post" action="<?= url('admin/proses.php') ?>" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan_siswa">
      <input type="hidden" name="id_pemilih" value="<?= e($formRow['id_pemilih']) ?>">
      <div class="grid grid-2">
        <div class="form-group">
          <label for="NISN">NISN</label>
          <input class="input" type="text" id="NISN" name="NISN" maxlength="10"
                 pattern="[0-9]{5,10}" inputmode="numeric" required
                 placeholder="5-10 digit angka" value="<?= e($formRow['NISN']) ?>">
        </div>
        <div class="form-group">
          <label for="Nama_siswa">Nama Lengkap</label>
          <input class="input" type="text" id="Nama_siswa" name="Nama_siswa" maxlength="100" required
                 minlength="3" placeholder="Nama lengkap siswa" value="<?= e($formRow['Nama_siswa']) ?>">
        </div>
        <div class="form-group">
          <label for="Kelas">Kelas</label>
          <select class="input" id="Kelas" name="Kelas" required>
            <?php foreach (['X', 'XI', 'XII'] as $k): ?>
              <option value="<?= $k ?>" <?= $formRow['Kelas'] === $k ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="Jurusan">Jurusan</label>
          <input class="input" type="text" id="Jurusan" name="Jurusan" maxlength="100" required
                 list="daftar-jurusan" placeholder="Contoh: PPLG" value="<?= e($formRow['Jurusan']) ?>">
          <datalist id="daftar-jurusan">
            <?php foreach ($jurusanList as $j): ?>
              <option value="<?= e($j['Jurusan']) ?>"></option>
            <?php endforeach; ?>
          </datalist>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $mode === 'tambah' ? 'Simpan Data' : 'Perbarui Data' ?></button>
        <a href="<?= url('admin/siswa.php') ?>" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<form class="filter-bar reveal" method="get" action="<?= url('admin/siswa.php') ?>">
  <div class="form-group inline grow">
    <label for="q">Cari</label>
    <input class="input" type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari NISN, nama, kelas, atau jurusan...">
  </div>
  <button type="submit" class="btn btn-primary">Cari</button>
  <?php if ($q !== ''): ?>
    <a href="<?= url('admin/siswa.php') ?>" class="btn btn-outline">Reset</a>
  <?php endif; ?>
</form>

<div class="table-wrap card reveal">
  <table class="table" id="tabel-data">
    <thead>
      <tr>
        <th>#</th>
        <th>NISN</th>
        <th>Nama Siswa</th>
        <th>Kelas</th>
        <th>Jurusan</th>
        <th>Status Memilih</th>
        <th class="right">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($daftar as $i => $s): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><code><?= e($s['NISN']) ?></code></td>
          <td><?= e($s['Nama_siswa']) ?></td>
          <td><span class="chip"><?= e($s['Kelas']) ?></span></td>
          <td><?= e($s['Jurusan']) ?></td>
          <td>
            <?php if ((int)$s['sudah'] > 0): ?>
              <span class="badge badge-success">Sudah Memilih</span>
            <?php else: ?>
              <span class="badge badge-warning">Belum Memilih</span>
            <?php endif; ?>
          </td>
          <td class="right actions">
            <a class="btn btn-sm btn-outline" href="<?= url('admin/siswa.php?edit=' . (int)$s['id_pemilih']) ?>">Ubah</a>
            <form method="post" action="<?= url('admin/proses.php') ?>" class="inline-form"
                  data-confirm="Hapus siswa <?= e($s['Nama_siswa']) ?> (NISN <?= e($s['NISN']) ?>)?">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus_siswa">
              <input type="hidden" name="id_pemilih" value="<?= (int)$s['id_pemilih'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="center muted">Tidak ada data siswa<?= $q !== '' ? ' untuk pencarian "' . e($q) . '"' : '' ?>.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
