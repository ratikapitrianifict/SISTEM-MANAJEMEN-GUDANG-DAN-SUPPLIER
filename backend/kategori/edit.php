<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/kategori.php');
}
verify_csrf();

$id = (int) ($_POST['id_category'] ?? 0);
$nama = trim((string) ($_POST['nama_kategori'] ?? ''));

if ($id <= 0 || $nama === '') {
    set_flash('error', 'Nama kategori wajib diisi.');
    redirect('../../frontend/kategori.php' . ($id > 0 ? '?edit=' . $id : ''));
}

$stmt = db()->prepare('UPDATE categories SET nama_kategori = ? WHERE id_category = ?');
$stmt->execute([$nama, $id]);
set_flash('success', 'Kategori berhasil diperbarui.');
redirect('../../frontend/kategori.php');
