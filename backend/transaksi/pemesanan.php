<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

$user = require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/pemesanan.php');
}
verify_csrf();

$pdo = db();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'create') {
    $idReq = (int) ($_POST['id_request'] ?? 0);
    $idSupplier = (int) ($_POST['id_supplier'] ?? 0);
    $nomorPo = strtoupper(trim((string) ($_POST['nomor_po'] ?? '')));
    $tanggalPo = trim((string) ($_POST['tanggal_po'] ?? date('Y-m-d')));

    $itemIds = $_POST['id_item'] ?? [];
    $qtys = $_POST['jumlah_pesan'] ?? [];
    $prices = $_POST['harga_satuan'] ?? [];

    $lines = [];
    if (is_array($itemIds) && is_array($qtys) && is_array($prices)) {
        foreach ($itemIds as $idx => $rawItem) {
            $idItem = (int) $rawItem;
            $qty = (int) ($qtys[$idx] ?? 0);
            $price = max(0, (float) ($prices[$idx] ?? 0));
            if ($idItem > 0 && $qty > 0) {
                $lines[] = ['id_item' => $idItem, 'qty' => $qty, 'price' => $price];
            }
        }
    }

    if ($idReq <= 0 || $idSupplier <= 0 || $nomorPo === '' || $tanggalPo === '' || !$lines) {
        set_flash('error', 'Lengkapi permintaan disetujui, supplier, nomor PO, tanggal PO, dan detail barang.');
        redirect('../../frontend/pemesanan.php?from_request=' . $idReq);
    }

    $pdo->beginTransaction();
    try {
        $reqChk = $pdo->prepare('SELECT status FROM stock_requests WHERE id_request = ? FOR UPDATE');
        $reqChk->execute([$idReq]);
        $reqRow = $reqChk->fetch();
        if (!$reqRow || $reqRow['status'] !== 'disetujui') {
            $pdo->rollBack();
            set_flash('error', 'Permintaan barang harus berstatus disetujui sebelum dibuat PO.');
            redirect('../../frontend/pemesanan.php');
        }

        $dupPo = $pdo->prepare('SELECT id_po FROM purchase_orders WHERE nomor_po = ?');
        $dupPo->execute([$nomorPo]);
        if ($dupPo->fetch()) {
            $pdo->rollBack();
            set_flash('error', "Nomor PO {$nomorPo} sudah terdaftar.");
            redirect('../../frontend/pemesanan.php?from_request=' . $idReq);
        }

        $poStmt = $pdo->prepare(
            'INSERT INTO purchase_orders (nomor_po, tanggal_po, id_supplier, id_request, id_admin, status)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $poStmt->execute([$nomorPo, $tanggalPo, $idSupplier, $idReq, $user['id_user'], 'dibuat']);
        $idPo = (int) $pdo->lastInsertId();

        $detStmt = $pdo->prepare(
            'INSERT INTO purchase_order_details (id_po, id_item, jumlah_pesan, harga_satuan) VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $ln) {
            $detStmt->execute([$idPo, $ln['id_item'], $ln['qty'], $ln['price']]);
        }

        $pdo->prepare("UPDATE stock_requests SET status = 'dipesan' WHERE id_request = ?")->execute([$idReq]);
        $pdo->commit();
        set_flash('success', "Surat Pesanan {$nomorPo} berhasil dibuat.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Gagal membuat Surat Pesanan: ' . $e->getMessage());
    }
    redirect('../../frontend/pemesanan.php');
}

if ($action === 'update_status') {
    $idPo = (int) ($_POST['id_po'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');
    if (!in_array($newStatus, ['dikirim', 'dibatalkan'], true)) {
        set_flash('error', 'Perubahan status PO tidak valid.');
        redirect('../../frontend/pemesanan.php');
    }

    $chk = $pdo->prepare('SELECT status FROM purchase_orders WHERE id_po = ?');
    $chk->execute([$idPo]);
    $row = $chk->fetch();
    if (!$row) {
        set_flash('error', 'PO tidak ditemukan.');
        redirect('../../frontend/pemesanan.php');
    }
    if ($newStatus === 'dibatalkan' && in_array($row['status'], ['sebagian_diterima', 'selesai'], true)) {
        set_flash('error', 'PO yang sudah menerima barang tidak dapat dibatalkan.');
        redirect('../../frontend/pemesanan.php');
    }

    $pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id_po = ?')->execute([$newStatus, $idPo]);
    set_flash('success', "Status Surat Pesanan diperbarui menjadi {$newStatus}.");
    redirect('../../frontend/pemesanan.php');
}

redirect('../../frontend/pemesanan.php');
