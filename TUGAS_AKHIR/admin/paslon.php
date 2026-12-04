<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$editId = (int)get('edit');
$mode   = get('tambah') === '1' ? 'tambah' : ($editId > 0 ? 'ubah' : 'list');

$formRow = [
    'id_paslon'  => '',
    'nomor_urut' => '1',
    'nama_ketua' => '',
    'nama_wakil' => '',
    'foto'       => null,
    'visi'       => '',
    'misi'       => '',
];

if ($editId > 0) {
    $stmt = $conn->prepare('SELECT id_paslon, nomor_urut, nama_ketua, nama_wakil, foto, visi, misi FROM paslon WHERE id_paslon = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $found = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($found) {
        $formRow = $found;
        $mode = 'ubah';
    } else {
        flash('error', 'Data paslon tidak ditemukan.');
        redirect('admin/paslon.php');
    }
}

$daftar = $conn->query(
    'SELECT p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil, p.foto, p.visi, p.misi, COUNT(v.id_suara) AS total
     FROM paslon p
     LEFT JOIN suara v ON v.id_paslon = p.id_paslon
     GROUP BY p.id_paslon, p.nomor_urut, p.nama_ketua, p.nama_wakil, p.foto, p.visi, p.misi
     ORDER BY p.nomor_urut'
)->fetch_all(MYSQLI_ASSOC);

$title  = 'Kelola Paslon';
$active = 'admin';
include __DIR__ . '/../includes/header.php';
?>

<div class="admin-head boot boot-1">
  <div>
    <h1 class="h-lg">Data Paslon OSIS</h1>
    <p class="muted">Tabel <code>paslon</code> &mdash; nomor urut hanya boleh 1, 2, atau 3 (enum database).</p>
  </div>
  <div class="btn-group">
    <a href="<?= url('admin/index.php') ?>" class="btn btn-outline">Dashboard</a>
    <a href="<?= url('admin/paslon.php' . ($mode === 'list' ? '?tambah=1' : '')) ?>" class="btn btn-primary">
      <?= $mode === 'list' ? '+ Tambah Paslon' : 'Kembali ke Daftar' ?>
    </a>
    <a href="<?= url('admin/logout.php') ?>" class="btn btn-danger">Logout</a>
  </div>
</div>

<?php if ($mode !== 'list'): ?>
  <div class="card card-form taped boot boot-2">
    <h2><?= $mode === 'tambah' ? 'Tambah Paslon Baru' : 'Ubah Paslon #' . (int)$formRow['id_paslon'] ?></h2>
    <form method="post" action="<?= url('admin/proses.php') ?>" enctype="multipart/form-data" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan_paslon">
      <input type="hidden" name="id_paslon" value="<?= e($formRow['id_paslon']) ?>">
      <div class="grid grid-2">
        <div class="form-group">
          <label for="nomor_urut">Nomor Urut</label>
          <select class="input" id="nomor_urut" name="nomor_urut" required>
            <?php foreach (['1', '2', '3'] as $n): ?>
              <option value="<?= $n ?>" <?= (string)$formRow['nomor_urut'] === $n ? 'selected' : '' ?>>Nomor <?= $n ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="nama_ketua">Nama Ketua</label>
          <input class="input" type="text" id="nama_ketua" name="nama_ketua" maxlength="100" required
                 minlength="3" placeholder="Nama calon ketua" value="<?= e($formRow['nama_ketua']) ?>">
        </div>
        <div class="form-group">
          <label for="nama_wakil">Nama Wakil</label>
          <input class="input" type="text" id="nama_wakil" name="nama_wakil" maxlength="100" required
                 minlength="3" placeholder="Nama calon wakil ketua" value="<?= e($formRow['nama_wakil']) ?>">
        </div>
        <div class="form-group">
          <label for="foto">Foto Paslon</label>
          <input class="input" type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
          <small class="help">JPG/PNG/WebP, maks 2 MB. Kosongkan jika tidak diganti.</small>
          <?php if (!empty($formRow['foto'])): ?>
            <label class="check-inline">
              <input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini
            </label>
            <img class="foto-preview" src="<?= url(e($formRow['foto'])) ?>" alt="Foto paslon">
          <?php endif; ?>
        </div>
      </div>
      <div class="form-group">
        <label for="visi">Visi</label>
        <textarea class="input" id="visi" name="visi" rows="3" maxlength="500"
                  placeholder="Visi paslon (opsional, maks 500 karakter)"><?= e($formRow['visi'] ?? '') ?></textarea>
      </div>
      <div class="form-group">
        <label for="misi">Misi</label>
        <textarea class="input" id="misi" name="misi" rows="5" maxlength="1000"
                  placeholder="Misi paslon, satu poin per baris (opsional, maks 1000 karakter)"><?= e($formRow['misi'] ?? '') ?></textarea>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $mode === 'tambah' ? 'Simpan Paslon' : 'Perbarui Paslon' ?></button>
        <a href="<?= url('admin/paslon.php') ?>" class="btn btn-outline">Batal</a>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="table-wrap card reveal">
  <table class="table" id="tabel-data">
    <thead>
      <tr>
        <th>#</th>
        <th>Foto</th>
        <th>No. Urut</th>
        <th>Nama Ketua</th>
        <th>Nama Wakil</th>
        <th class="right">Perolehan Suara</th>
        <th class="right">Aksi</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($daftar as $i => $p): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td>
            <?php if (!empty($p['foto'])): ?>
              <img class="foto-thumb" src="<?= url(e($p['foto'])) ?>" alt="Foto <?= e($p['nama_ketua']) ?>">
            <?php else: ?>
              <span class="muted small">-</span>
            <?php endif; ?>
          </td>
          <td><span class="chip chip-lg"><?= e($p['nomor_urut']) ?></span></td>
          <td><strong><?= e($p['nama_ketua']) ?></strong></td>
          <td><?= e($p['nama_wakil']) ?></td>
          <td class="right"><strong><?= (int)$p['total'] ?></strong> suara</td>
          <td class="right actions">
            <a class="btn btn-sm btn-outline" href="<?= url('admin/paslon.php?edit=' . (int)$p['id_paslon']) ?>">Ubah</a>
            <form method="post" action="<?= url('admin/proses.php') ?>" class="inline-form"
                  data-confirm="Hapus paslon nomor <?= e($p['nomor_urut']) ?> (<?= e($p['nama_ketua']) ?>)? Paslon dengan suara tidak dapat dihapus.">
              <?= csrf_field() ?>
              <input type="hidden" name="aksi" value="hapus_paslon">
              <input type="hidden" name="id_paslon" value="<?= (int)$p['id_paslon'] ?>">
              <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$daftar): ?>
        <tr><td colspan="7" class="center muted">Belum ada paslon terdaftar.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
