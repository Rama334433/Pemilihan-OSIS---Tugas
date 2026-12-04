<?php
require_once __DIR__ . '/includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (empty($_SESSION['admin'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$filterKelas   = get('kelas');
$filterJurusan = get('jurusan');

$params = [];
$types  = '';
$join   = [];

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

$maxTotal = 0;
foreach ($rekap as $r) {
    $maxTotal = max($maxTotal, (int)$r['total']);
}

$rows = [];
foreach ($rekap as $r) {
    $persen = $totalSuara > 0 ? round($r['total'] * 100 / $totalSuara, 1) : 0;
    $rows[] = [
        'id'     => (int)$r['id_paslon'],
        'nomor'  => (string)$r['nomor_urut'],
        'total'  => (int)$r['total'],
        'persen' => $persen,
        'lead'   => $maxTotal > 0 && (int)$r['total'] === $maxTotal,
    ];
}

echo json_encode([
    'ok'          => true,
    'ts'          => time(),
    'total'       => $totalSuara,
    'pemilih'     => $totalPemilih,
    'sudah'       => $sudahPilih,
    'belum'       => $totalPemilih - $sudahPilih,
    'partisipasi' => $partisipasi,
    'rekap'       => $rows,
], JSON_UNESCAPED_UNICODE);
