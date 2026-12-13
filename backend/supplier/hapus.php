<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/supplier.php');
}
verify_csrf();

$pdo = db();
$id = (int) ($_POST['id_supplier'] ?? 0);

$chk = $pdo->prepare('SELECT COUNT(*) FROM purchase_orders WHERE id_supplier = ?');
$chk->execute([$id]);
if ((int) $chk->fetchColumn() > 0) {
    set_flash('error', 'Supplier tidak dapat dihapus karena sudah tercatat pada Surat Pesanan (PO).');
    redirect('../../frontend/supplier.php');
}

$del = $pdo->prepare('DELETE FROM suppliers WHERE id_supplier = ?');
$del->execute([$id]);
set_flash('success', 'Data supplier berhasil dihapus.');
redirect('../../frontend/supplier.php');
