<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

$user = require_role(['admin', 'kepala_gudang']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/kartu_stok.php');
}
verify_csrf();

$pdo = db();
$idItem = (int) ($_POST['id_item'] ?? 0);
$jenis = (string) ($_POST['jenis_transaksi'] ?? 'keluar');
$jumlah = (int) ($_POST['jumlah'] ?? 0);
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));

if ($idItem <= 0 || !in_array($jenis, ['masuk', 'keluar'], true) || $jumlah <= 0) {
    set_flash('error', 'Pilih barang, jenis transaksi (masuk atau keluar), dan jumlah lebih dari 0.');
    redirect('../../frontend/kartu_stok.php');
}

$pdo->beginTransaction();
try {
    $itemStmt = $pdo->prepare('SELECT id_item, kode_barang, nama_barang, satuan, stok FROM items WHERE id_item = ? FOR UPDATE');
    $itemStmt->execute([$idItem]);
    $item = $itemStmt->fetch();

    if (!$item) {
        $pdo->rollBack();
        set_flash('error', 'Barang tidak ditemukan.');
        redirect('../../frontend/kartu_stok.php');
    }

    $currentStock = (int) $item['stok'];
    if ($jenis === 'keluar' && $currentStock < $jumlah) {
        $pdo->rollBack();
        set_flash(
            'error',
            "Stok tidak mencukupi untuk {$item['nama_barang']} (tersedia: {$currentStock} {$item['satuan']}, diminta: {$jumlah} {$item['satuan']})."
        );
        redirect('../../frontend/kartu_stok.php');
    }

    $newStock = $jenis === 'masuk' ? $currentStock + $jumlah : $currentStock - $jumlah;
    $pdo->prepare('UPDATE items SET stok = ? WHERE id_item = ?')->execute([$newStock, $idItem]);

    $note = $keterangan !== '' ? $keterangan : ($jenis === 'masuk' ? 'Penambahan stok manual' : 'Pengeluaran stok gudang');
    $movStmt = $pdo->prepare(
        'INSERT INTO stock_movements (id_item, id_user, tanggal, jenis_transaksi, jumlah, keterangan, id_receipt)
         VALUES (?, ?, NOW(), ?, ?, ?, NULL)'
    );
    $movStmt->execute([$idItem, $user['id_user'], $jenis, $jumlah, $note]);

    $pdo->commit();
    set_flash(
        $jenis === 'masuk' ? 'success' : 'out',
        "Transaksi {$jenis} untuk {$item['nama_barang']} sebanyak {$jumlah} {$item['satuan']} tersimpan. Stok terbaru: {$newStock} {$item['satuan']}."
    );
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Gagal memproses transaksi stok: ' . $e->getMessage());
}

redirect('../../frontend/kartu_stok.php');
