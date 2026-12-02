<?php
require_once __DIR__ . '/includes/auth.php';
require_pemilih();

$pemilih = current_pemilih();

if (!voting_buka()) {
    unset($_SESSION['pemilih']);
    flash('error', 'Voting sudah ditutup oleh panitia. Suara tidak dapat diterima.');
    redirect('hasil.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('voting.php');
}
csrf_check();

$idPaslon  = (int)post('id_paslon');
$idPemilih = (int)$pemilih['id_pemilih'];

$stmt = $conn->prepare('SELECT id_paslon, nomor_urut, nama_ketua, nama_wakil FROM paslon WHERE id_paslon = ?');
$stmt->bind_param('i', $idPaslon);
$stmt->execute();
$paslon = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$paslon) {
    flash('error', 'Paslon tidak ditemukan. Silakan ulangi.');
    redirect('voting.php');
}

$gagal = '';
try {
    $conn->begin_transaction();

    $stmt = $conn->prepare('SELECT id_suara FROM suara WHERE id_pemilih = ? FOR UPDATE');
    $stmt->bind_param('i', $idPemilih);
    $stmt->execute();
    $ada = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($ada) {
        throw new RuntimeException('sudah');
    }

    $stmt = $conn->prepare('INSERT INTO suara (id_pemilih, id_paslon) VALUES (?, ?)');
    $stmt->bind_param('ii', $idPemilih, $idPaslon);
    $stmt->execute();
    $stmt->close();

    $conn->commit();
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    $gagal = ((int)$e->getCode() === 1062) ? 'sudah' : 'sistem';
} catch (RuntimeException $e) {
    $conn->rollback();
    $gagal = $e->getMessage();
} catch (Throwable $e) {
    $conn->rollback();
    $gagal = 'sistem';
}

if ($gagal === 'sudah') {
    $stmt = $conn->prepare(
        'SELECT p.nomor_urut, p.nama_ketua, p.nama_wakil
         FROM suara v JOIN paslon p ON p.id_paslon = v.id_paslon
         WHERE v.id_pemilih = ?'
    );
    $stmt->bind_param('i', $idPemilih);
    $stmt->execute();
    $sudah = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $_SESSION['sudah_memilih'] = [
        'nisn'  => $pemilih['NISN'],
        'nama'  => $pemilih['Nama_siswa'],
        'nomor' => $sudah['nomor_urut'] ?? '-',
        'ketua' => $sudah['nama_ketua'] ?? '-',
        'wakil' => $sudah['nama_wakil'] ?? '-',
    ];
    unset($_SESSION['pemilih']);
    flash('warning', 'NISN ' . $pemilih['NISN'] . ' sudah memberikan suara. Suara tidak dapat diulang.');
    redirect('voting.php');
}
if ($gagal !== '') {
    flash('error', 'Gagal menyimpan suara. Silakan coba lagi.');
    redirect('voting.php');
}

$_SESSION['sukses'] = [
    'nisn'     => $pemilih['NISN'],
    'nama'     => $pemilih['Nama_siswa'],
    'nomor'    => $paslon['nomor_urut'],
    'ketua'    => $paslon['nama_ketua'],
    'wakil'    => $paslon['nama_wakil'],
];
$_SESSION['sudah_memilih'] = $_SESSION['sukses'];
unset($_SESSION['pemilih']);

flash('success', 'Suara Anda berhasil tersimpan.');
redirect('sukses.php');
