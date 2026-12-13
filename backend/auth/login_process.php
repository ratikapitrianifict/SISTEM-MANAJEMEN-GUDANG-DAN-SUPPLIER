<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/login.php');
}

verify_csrf();
$username = trim((string) ($_POST['username'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$_SESSION['old_username'] = $username;

if ($username === '' || $password === '') {
    set_flash('error', 'Username dan password wajib diisi.');
    redirect('../../frontend/login.php');
}

$stmt = db()->prepare('SELECT id_user, nama, username, password, role FROM users WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();

$validPassword = $user && (
    password_verify($password, $user['password']) ||
    hash_equals((string) $user['password'], $password)
);

if (!$validPassword) {
    set_flash('error', 'Username atau password salah.');
    redirect('../../frontend/login.php');
}

unset($_SESSION['old_username']);
session_regenerate_id(true);
$_SESSION['user'] = [
    'id_user' => (int) $user['id_user'],
    'nama' => $user['nama'],
    'username' => $user['username'],
    'role' => $user['role'],
];
$_SESSION['id_user'] = (int) $user['id_user'];
$_SESSION['nama'] = $user['nama'];
$_SESSION['username'] = $user['username'];
$_SESSION['role'] = $user['role'];

set_flash('success', 'Berhasil masuk sebagai ' . $user['nama'] . '.');
redirect('../../frontend/dashboard.php');
