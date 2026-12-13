<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/barang.php');
}
verify_csrf();

$pdo = db();
$kode = strtoupper(trim((string) ($_POST['kode_barang'] ?? '')));
$nama = trim((string) ($_POST['nama_barang'] ?? ''));
$idCategory = (int) ($_POST['id_category'] ?? 0);
$satuan = trim((string) ($_POST['satuan'] ?? ''));
$stok = (int) ($_POST['stok'] ?? 0);
$stokMin = (int) ($_POST['stok_minimum'] ?? 0);

if ($kode === '' || $nama === '' || $idCategory <= 0 || $satuan === '') {
    set_flash('error', 'Kode barang, nama barang, kategori, dan satuan wajib diisi.');
    redirect('../../frontend/barang.php');
}
if ($stok < 0 || $stokMin < 0) {
    set_flash('error', 'Stok dan stok minimum tidak boleh bernilai negatif.');
    redirect('../../frontend/barang.php');
}

$dup = $pdo->prepare('SELECT id_item FROM items WHERE kode_barang = ?');
$dup->execute([$kode]);
if ($dup->fetch()) {
    set_flash('error', "Kode barang {$kode} sudah digunakan barang lain.");
    redirect('../../frontend/barang.php');
}

$st = $pdo->prepare('INSERT INTO items (kode_barang, nama_barang, id_category, satuan, stok, stok_minimum) VALUES (?, ?, ?, ?, ?, ?)');
$st->execute([$kode, $nama, $idCategory, $satuan, $stok, $stokMin]);
set_flash('success', 'Barang baru berhasil ditambahkan.');
redirect('../../frontend/barang.php');
