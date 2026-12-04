<?php
require_once __DIR__ . '/includes/auth.php';

$buka = voting_buka();

if (get('reset') === '1') {
    unset($_SESSION['pemilih'], $_SESSION['sudah_memilih']);
    flash('success', 'Sesi direset. Silakan isi data pemilih kembali.');
    redirect('voting.php');
}

if (!$buka && $_SERVER['REQUEST_METHOD'] === 'POST') {
    unset($_SESSION['pemilih']);
    flash('error', 'Voting sedang ditutup oleh panitia.');
    redirect('voting.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') === 'cek_pemilih') {
    csrf_check();
    $nisn    = post('NISN');
    $nama    = post('Nama_siswa');
    $kelas   = post('Kelas');
    $jurusan = post('Jurusan');

    if (!preg_match('/^[0-9]{5,10}$/', $nisn)) {
        flash('error', 'NISN harus berupa angka 5-10 digit.');
        redirect('voting.php');
    }
    if (mb_strlen($nama) < 3) {
        flash('error', 'Nama minimal 3 karakter.');
        redirect('voting.php');
    }
    if (!in_array($kelas, ['X', 'XI', 'XII'], true)) {
        flash('error', 'Kelas harus X, XI, atau XII.');
        redirect('voting.php');
    }
    if ($jurusan === '' || mb_strlen($jurusan) > 100) {
        flash('error', 'Jurusan wajib diisi (maks 100 karakter).');
        redirect('voting.php');
    }

    $stmt = $conn->prepare('SELECT id_pemilih, NISN, Nama_siswa, Kelas, Jurusan FROM siswa WHERE NISN = ?');
    $stmt->bind_param('s', $nisn);
    $stmt->execute();
    $siswa = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($siswa) {
        try {
            $stmt = $conn->prepare('UPDATE siswa SET Nama_siswa = ?, Kelas = ?, Jurusan = ? WHERE id_pemilih = ?');
            $stmt->bind_param('sssi', $nama, $kelas, $jurusan, $siswa['id_pemilih']);
            $stmt->execute();
            $stmt->close();
            $siswa['Nama_siswa'] = $nama;
            $siswa['Kelas']      = $kelas;
            $siswa['Jurusan']    = $jurusan;
        } catch (mysqli_sql_exception $e) {
            // gagal update tidak menghalangi voting
        }
    } else {
        try {
            $stmt = $conn->prepare('INSERT INTO siswa (NISN, Nama_siswa, Kelas, Jurusan) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $nisn, $nama, $kelas, $jurusan);
            $stmt->execute();
            $idBaru = (int)$stmt->insert_id;
            $stmt->close();
            $siswa = [
                'id_pemilih' => $idBaru,
                'NISN'       => $nisn,
                'Nama_siswa' => $nama,
                'Kelas'      => $kelas,
                'Jurusan'    => $jurusan,
            ];
        } catch (mysqli_sql_exception $e) {
            $stmt = $conn->prepare('SELECT id_pemilih, NISN, Nama_siswa, Kelas, Jurusan FROM siswa WHERE NISN = ?');
            $stmt->bind_param('s', $nisn);
            $stmt->execute();
            $siswa = $stmt->get_result()->fetch_assoc();
            $stmt->close();
        }
    }

    if (!$siswa) {
        flash('error', 'Gagal memproses NISN. Silakan coba lagi.');
        redirect('voting.php');
    }

    $id = (int)$siswa['id_pemilih'];
    $stmt = $conn->prepare(
        'SELECT v.id_suara, p.nomor_urut, p.nama_ketua, p.nama_wakil
         FROM suara v JOIN paslon p ON p.id_paslon = v.id_paslon
         WHERE v.id_pemilih = ?'
    );
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $sudah = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($sudah) {
        $_SESSION['sudah_memilih'] = [
            'nisn'  => $siswa['NISN'],
            'nama'  => $siswa['Nama_siswa'],
            'nomor' => $sudah['nomor_urut'],
            'ketua' => $sudah['nama_ketua'],
            'wakil' => $sudah['nama_wakil'],
        ];
        unset($_SESSION['pemilih']);
        flash('warning', 'NISN ' . $nisn . ' sudah menggunakan hak pilihnya.');
        redirect('voting.php');
    }

    $_SESSION['pemilih'] = $siswa;
    redirect('voting.php');
}

$pemilih = current_pemilih();
$sudahMemilih = $_SESSION['sudah_memilih'] ?? null;
$paslon = [];
if ($pemilih && $buka && !$sudahMemilih) {
    $paslon = $conn->query('SELECT id_paslon, nomor_urut, nama_ketua, nama_wakil, foto, visi FROM paslon ORDER BY nomor_urut')
        ->fetch_all(MYSQLI_ASSOC);
}
$jurusanList = $conn->query('SELECT DISTINCT Jurusan FROM siswa ORDER BY Jurusan')->fetch_all(MYSQLI_ASSOC);

$title  = 'Voting';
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
      <span class="status-pill <?= $buka ? 'status-open' : 'status-closed' ?>">
        Voting <?= $buka ? 'Dibuka' : 'Ditutup' ?>
      </span>
      <span class="live-clock" id="live-clock">00:00:00</span>
    </div>
  </div>
</div>

<div class="voting-wrap">
  <div class="bare-head boot boot-1">
    <p class="kop-kicker">Student Council Election &middot; 2025/2026</p>
    <h1>Formulir <span class="scribble">Pemilihan</span></h1>
    <p class="muted">Satu pemilih, satu suara. Setelah dikirim, suara tidak dapat diubah.</p>
    <p class="kop-note">Masukkan NISN terdaftar untuk membuka surat suara</p>
  </div>

  <?php if (!$buka): ?>
    <div class="card card-form center taped reveal">
      <h2>Voting Sedang Ditutup</h2>
      <p class="muted">Panitia belum membuka sesi pemungutan suara. Silakan tunggu pengumuman berikutnya.</p>
      <p class="kop-note">Sesi dibuka kembali setelah pengumuman panitia</p>
    </div>

  <?php elseif ($sudahMemilih): ?>
    <div class="card card-form center locked-card taped reveal">
      <div class="locked-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="40" height="40"><path fill="currentColor" d="M12 1a5 5 0 0 0-5 5v3H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-1V6a5 5 0 0 0-5-5Zm-3 8V6a3 3 0 1 1 6 0v3Z"/></svg>
      </div>
      <h2>Hak Pilih Sudah Digunakan</h2>
      <p class="muted">Terima kasih, <strong><?= e($sudahMemilih['nama']) ?></strong> (NISN <?= e($sudahMemilih['nisn']) ?>).</p>
      <div class="receipt">
        <div class="receipt-num"><?= e($sudahMemilih['nomor']) ?></div>
        <div class="receipt-body">
          <span class="paslon-label">Pilihan Anda</span>
          <strong><?= e($sudahMemilih['ketua']) ?> &amp; <?= e($sudahMemilih['wakil']) ?></strong>
        </div>
      </div>
      <p class="muted small">Suara sudah tercatat dan tidak dapat diubah atau diulang.</p>
      <div class="form-actions center">
        <a href="<?= url('voting.php?reset=1') ?>" class="btn btn-primary">Gunakan NISN Lain</a>
      </div>
    </div>

  <?php elseif (!$pemilih): ?>
    <div class="card card-form taped reveal">
      <h2>Identitas Pemilih</h2>
      <p class="muted">Verifikasi NISN sebelum membuka surat suara.</p>
      <form method="post" action="<?= url('voting.php') ?>" novalidate data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="cek_pemilih">
        <div class="form-group">
          <label for="NISN">NISN</label>
          <input type="text" inputmode="numeric" id="NISN" name="NISN"
                 class="input" placeholder="Angka bebas, contoh: 12345"
                 pattern="[0-9]{5,10}" maxlength="10" required
                 autofocus value="<?= e(post('NISN')) ?>">
          <small class="help">5&ndash;10 digit angka. NISN yang sama hanya bisa memilih sekali.</small>
        </div>
        <div class="form-group">
          <label for="Nama_siswa">Nama</label>
          <input class="input" type="text" id="Nama_siswa" name="Nama_siswa"
                 maxlength="100" required minlength="3"
                 placeholder="Nama lengkap Anda"
                 value="<?= e(post('Nama_siswa')) ?>">
        </div>
        <div class="grid grid-2">
          <div class="form-group">
            <label for="Kelas">Kelas</label>
            <select class="input" id="Kelas" name="Kelas" required>
              <option value="">-- Kelas --</option>
              <?php foreach (['X', 'XI', 'XII'] as $k): ?>
                <option value="<?= $k ?>" <?= post('Kelas') === $k ? 'selected' : '' ?>><?= $k ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label for="Jurusan">Jurusan</label>
            <input class="input" type="text" id="Jurusan" name="Jurusan"
                   list="daftar-jurusan" maxlength="100" required
                   placeholder="Contoh: PPLG"
                   value="<?= e(post('Jurusan')) ?>">
            <datalist id="daftar-jurusan">
              <?php foreach ($jurusanList as $j): ?>
                <option value="<?= e($j['Jurusan']) ?>"></option>
              <?php endforeach; ?>
            </datalist>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Buka Surat Suara</button>
      </form>
      <p class="kop-note center" style="margin-top:1rem">Data uji: NISN 0081234525</p>
    </div>

  <?php else: ?>
    <div class="voter-bar reveal">
      <div>
        <span class="muted">Pemilih terverifikasi</span>
        <strong><?= e($pemilih['Nama_siswa']) ?></strong>
        <span class="muted">&middot; NISN <?= e($pemilih['NISN']) ?> &middot; Kelas <?= e($pemilih['Kelas']) ?></span>
      </div>
      <a href="<?= url('voting.php?reset=1') ?>" class="btn btn-sm btn-outline">Ganti Pemilih</a>
    </div>

    <p class="center choose-hint">Pilih satu kandidat, lalu konfirmasi sebelum suara dikirim</p>

    <form method="post" action="<?= url('proses_voting.php') ?>" id="form-pilih" data-pilih-confirm>
      <?= csrf_field() ?>
      <div class="grid grid-3 paslon-choose">
        <?php foreach ($paslon as $i => $p): ?>
          <button type="submit" name="id_paslon" value="<?= (int)$p['id_paslon'] ?>"
                  class="choose-card choose-btn reveal reveal-zoom"
                  style="--i: <?= $i ?>"
                  data-nomor="<?= e($p['nomor_urut']) ?>">
            <span class="stamp-terpilih">DIPILIH</span>
            <span class="choose-check" aria-hidden="true">✓</span>
            <?php if (!empty($p['foto'])): ?>
              <span class="choose-foto-wrap">
                <img class="choose-foto" src="<?= url(e($p['foto'])) ?>" alt="Paslon nomor <?= e($p['nomor_urut']) ?>">
                <span class="choose-foto-num"><?= e($p['nomor_urut']) ?></span>
              </span>
            <?php else: ?>
              <span class="choose-num"><?= e($p['nomor_urut']) ?></span>
            <?php endif; ?>
            <span class="choose-names">
              <span class="choose-label">Ketua</span>
              <strong><?= e($p['nama_ketua']) ?></strong>
              <span class="choose-label">Wakil</span>
              <strong><?= e($p['nama_wakil']) ?></strong>
            </span>
            <?php if (!empty($p['visi'])): ?>
              <span class="choose-visi"><?= e($p['visi']) ?></span>
            <?php endif; ?>
            <span class="choose-pick">Pilih nomor <?= e($p['nomor_urut']) ?></span>
          </button>
        <?php endforeach; ?>
        <?php if (!$paslon): ?>
          <div class="empty-state"><p>Belum ada paslon terdaftar. Hubungi panitia.</p></div>
        <?php endif; ?>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
