<?php
date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

define('APP_NAME', 'Pemilihan OSIS');
define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD_HASH', '$2y$10$rPJBvD2MZQarddM1qTylaOBfsc8g2yVVDdgUp0EeSeAFfRJy0NvJK');

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function base_path(): string
{
    static $bp = null;
    if ($bp === null) {
        $bp = '';
        $docroot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $proj    = realpath(dirname(__DIR__));
        if ($docroot && $proj) {
            $d = str_replace('\\', '/', $docroot);
            $p = str_replace('\\', '/', $proj);
            if (stripos($p, $d) === 0) {
                $bp = rtrim(substr($p, strlen($d)), '/');
            }
        }
    }
    return $bp;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $message];
}

function flash_render(): string
{
    $html = '';
    if (!empty($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $f) {
            $html .= '<div class="flash flash-' . e($f['t']) . '">'
                . '<span>' . e($f['m']) . '</span>'
                . '<button type="button" class="flash-close" aria-label="Tutup">&times;</button>'
                . '</div>';
        }
        unset($_SESSION['flash']);
    }
    return $html;
}

function post(string $key, string $default = ''): string
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function get(string $key, string $default = ''): string
{
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || $token === '' || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        die('Token keamanan (CSRF) tidak valid. Silakan kembali dan ulangi.');
    }
}
