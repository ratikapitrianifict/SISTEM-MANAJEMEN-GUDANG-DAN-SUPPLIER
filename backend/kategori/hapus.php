<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/kategori.php');
}
verify_csrf();

$pdo = db();
$id = (int) ($_POST['id_category'] ?? 0);

$chk = $pdo->prepare('SELECT COUNT(*) FROM items WHERE id_category = ?');
$chk->execute([$id]);
if ((int) $chk->fetchColumn() > 0) {
    set_flash('error', 'Kategori tidak dapat dihapus karena masih dipakai oleh data barang.');
    redirect('../../frontend/kategori.php');
}

$del = $pdo->prepare('DELETE FROM categories WHERE id_category = ?');
$del->execute([$id]);
set_flash('success', 'Kategori berhasil dihapus.');
redirect('../../frontend/kategori.php');
