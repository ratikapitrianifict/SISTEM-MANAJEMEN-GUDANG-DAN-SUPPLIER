<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../backend/config/database.php';

define('WMS_DB_HOST', $host ?? (getenv('DB_HOST') ?: '127.0.0.1'));
define('WMS_DB_PORT', getenv('DB_PORT') ?: '3306');
define('WMS_DB_NAME', $database ?? (getenv('DB_NAME') ?: 'db_manajemen_gudang'));
define('WMS_DB_USER', $username ?? (getenv('DB_USER') ?: 'root'));
define('WMS_DB_PASS', $password ?? (getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : ''));

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . WMS_DB_HOST . ';port=' . WMS_DB_PORT . ';dbname=' . WMS_DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, WMS_DB_USER, WMS_DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function frontend_url(string $page): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (str_contains($script, '/backend/')) {
        return '../../frontend/' . ltrim($page, '/');
    }
    return ltrim($page, '/');
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit('Permintaan tidak valid (token keamanan kedaluwarsa). Silakan muat ulang halaman.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
        return $_SESSION['user'];
    }
    if (!empty($_SESSION['id_user'])) {
        $_SESSION['user'] = [
            'id_user' => (int) $_SESSION['id_user'],
            'nama' => (string) ($_SESSION['nama'] ?? 'Pengguna'),
            'username' => (string) ($_SESSION['username'] ?? ''),
            'role' => (string) ($_SESSION['role'] ?? 'admin'),
        ];
        return $_SESSION['user'];
    }
    return null;
}

function require_auth(): array
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Silakan masuk terlebih dahulu.');
        redirect(frontend_url('login.php'));
    }
    return $user;
}

function require_role(array $allowedRoles): array
{
    $user = require_auth();
    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        set_flash('error', 'Akses ditolak untuk peran Anda.');
        redirect(frontend_url('dashboard.php'));
    }
    return $user;
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Admin Gudang',
        'kepala_gudang' => 'Kepala Gudang',
        'direktur' => 'Direktur',
        default => $role,
    };
}

function format_rp(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}
