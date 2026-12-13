<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/barang.php');
}
verify_csrf();

$pdo = db();
$id = (int) ($_POST['id_item'] ?? 0);
$kode = strtoupper(trim((string) ($_POST['kode_barang'] ?? '')));
$nama = trim((string) ($_POST['nama_barang'] ?? ''));
$idCategory = (int) ($_POST['id_category'] ?? 0);
$satuan = trim((string) ($_POST['satuan'] ?? ''));
$stok = (int) ($_POST['stok'] ?? 0);
$stokMin = (int) ($_POST['stok_minimum'] ?? 0);

if ($id <= 0 || $kode === '' || $nama === '' || $idCategory <= 0 || $satuan === '') {
    set_flash('error', 'Kode barang, nama barang, kategori, dan satuan wajib diisi.');
    redirect('../../frontend/barang.php' . ($id > 0 ? '?edit=' . $id : ''));
}
if ($stok < 0 || $stokMin < 0) {
    set_flash('error', 'Stok dan stok minimum tidak boleh bernilai negatif.');
    redirect('../../frontend/barang.php?edit=' . $id);
}

$dup = $pdo->prepare('SELECT id_item FROM items WHERE kode_barang = ? AND id_item <> ?');
$dup->execute([$kode, $id]);
if ($dup->fetch()) {
    set_flash('error', "Kode barang {$kode} sudah digunakan barang lain.");
    redirect('../../frontend/barang.php?edit=' . $id);
}

$st = $pdo->prepare('UPDATE items SET kode_barang = ?, nama_barang = ?, id_category = ?, satuan = ?, stok = ?, stok_minimum = ? WHERE id_item = ?');
$st->execute([$kode, $nama, $idCategory, $satuan, $stok, $stokMin, $id]);
set_flash('success', 'Data barang berhasil diperbarui.');
redirect('../../frontend/barang.php');
