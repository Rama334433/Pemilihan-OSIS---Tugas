<?php
require_once __DIR__ . '/app.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pemilihan_osis');
define('DB_PORT', 3306);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi database gagal. Pastikan MySQL berjalan dan database <b>pemilihan_osis</b> '
        . 'sudah diimpor dari file <b>pemilihan_osis.sql</b>.');
}
