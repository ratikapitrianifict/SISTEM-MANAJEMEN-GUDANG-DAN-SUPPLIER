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

$checks = [
    'stock_request_details' => 'permintaan barang',
    'purchase_order_details' => 'surat pesanan',
    'goods_receipt_details' => 'penerimaan barang',
    'stock_movements' => 'kartu stok',
];
foreach ($checks as $table => $label) {
    $chk = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE id_item = ?");
    $chk->execute([$id]);
    if ((int) $chk->fetchColumn() > 0) {
        set_flash('error', "Barang tidak dapat dihapus karena sudah tercatat pada {$label}.");
        redirect('../../frontend/barang.php');
    }
}

$del = $pdo->prepare('DELETE FROM items WHERE id_item = ?');
$del->execute([$id]);
set_flash('success', 'Barang berhasil dihapus.');
redirect('../../frontend/barang.php');
