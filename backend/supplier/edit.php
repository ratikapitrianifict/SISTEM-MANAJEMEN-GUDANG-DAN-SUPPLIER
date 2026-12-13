<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/supplier.php');
}
verify_csrf();

$id = (int) ($_POST['id_supplier'] ?? 0);
$nama = trim((string) ($_POST['nama_supplier'] ?? ''));
$alamat = trim((string) ($_POST['alamat'] ?? ''));
$telepon = trim((string) ($_POST['telepon'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));

if ($id <= 0 || $nama === '') {
    set_flash('error', 'Nama supplier wajib diisi.');
    redirect('../../frontend/supplier.php' . ($id > 0 ? '?edit=' . $id : ''));
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    set_flash('error', 'Format email supplier tidak valid.');
    redirect('../../frontend/supplier.php?edit=' . $id);
}

$stmt = db()->prepare('UPDATE suppliers SET nama_supplier = ?, alamat = ?, telepon = ?, email = ? WHERE id_supplier = ?');
$stmt->execute([$nama, $alamat, $telepon, $email, $id]);
set_flash('success', 'Data supplier berhasil diperbarui.');
redirect('../../frontend/supplier.php');
