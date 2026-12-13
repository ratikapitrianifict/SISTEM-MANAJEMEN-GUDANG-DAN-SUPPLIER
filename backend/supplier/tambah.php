<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/supplier.php');
}
verify_csrf();

$nama = trim((string) ($_POST['nama_supplier'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$telepon = trim((string) ($_POST['telepon'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));

if ($nama === '') {
    set_flash('error', 'Nama supplier wajib diisi.');
    redirect('../../frontend/supplier.php');
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Format email supplier tidak valid.');
    redirect('../../frontend/supplier.php');
}

$stmt = db()->prepare('INSERT INTO suppliers (nama_supplier, alamat, telepon, email) VALUES (?, ?, ?, ?)');
$stmt->execute([$nama, $alamat, $telepon, $email]);
set_flash('success', 'Supplier baru berhasil ditambahkan.');
redirect('../../frontend/supplier.php');
