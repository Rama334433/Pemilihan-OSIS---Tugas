<?php
require_once __DIR__ . '/../config/database.php';

function require_admin(): void
{
    if (empty($_SESSION['admin'])) {
        flash('warning', 'Silakan login sebagai admin terlebih dahulu.');
        redirect('admin/login.php');
    }
}

function current_pemilih(): ?array
{
    return $_SESSION['pemilih'] ?? null;
}

function require_pemilih(): void
{
    if (empty($_SESSION['pemilih'])) {
        flash('warning', 'Silakan isi NISN terlebih dahulu sebelum memilih.');
        redirect('voting.php');
    }
}

function pengaturan(): array
{
    static $cache = null;
    global $conn;
    if ($cache === null) {
        try {
            $row = $conn->query('SELECT voting_buka, hasil_final FROM pengaturan WHERE id = 1')->fetch_assoc();
        } catch (mysqli_sql_exception $e) {
            $row = null;
        }
        $cache = $row ?: ['voting_buka' => 1, 'hasil_final' => 0];
    }
    return $cache;
}

function voting_buka(): bool
{
    return (bool)pengaturan()['voting_buka'];
}

function hasil_final(): bool
{
    return (bool)pengaturan()['hasil_final'];
}
