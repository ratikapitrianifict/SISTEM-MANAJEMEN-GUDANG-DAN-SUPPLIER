<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/kategori.php');
}
verify_csrf();

$nama = trim((string) ($_POST['nama_kategori'] ?? ''));
if ($nama === '') {
    set_flash('error', 'Nama kategori wajib diisi.');
    redirect('../../frontend/kategori.php');
}

$stmt = db()->prepare('INSERT INTO categories (nama_kategori) VALUES (?)');
$stmt->execute([$nama]);
set_flash('success', 'Kategori baru berhasil ditambahkan.');
redirect('../../frontend/kategori.php');
