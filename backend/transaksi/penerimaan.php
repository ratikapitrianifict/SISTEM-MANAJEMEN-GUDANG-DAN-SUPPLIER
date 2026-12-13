<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

$user = require_role(['admin', 'kepala_gudang']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/penerimaan.php');
}
verify_csrf();

$pdo = db();
$idPo = (int) ($_POST['id_po'] ?? 0);
$nomorPenerimaan = strtoupper(trim((string) ($_POST['nomor_penerimaan'] ?? '')));
$tanggalTerima = trim((string) ($_POST['tanggal_terima'] ?? date('Y-m-d')));
$keterangan = trim((string) ($_POST['keterangan'] ?? ''));
$detailPoIds = $_POST['id_detail_po'] ?? [];
$recvQtys = $_POST['jumlah_diterima'] ?? [];

if ($idPo <= 0 || $nomorPenerimaan === '' || $tanggalTerima === '' || !is_array($detailPoIds) || !is_array($recvQtys)) {
    set_flash('error', 'Lengkapi nomor penerimaan, tanggal terima, dan jumlah barang yang diterima.');
    redirect('../../frontend/penerimaan.php?id_po=' . $idPo);
}

$pdo->beginTransaction();
try {
    $poStmt = $pdo->prepare('SELECT id_po, nomor_po, status FROM purchase_orders WHERE id_po = ? FOR UPDATE');
    $poStmt->execute([$idPo]);
    $po = $poStmt->fetch();
    if (!$po || !in_array($po['status'], ['dibuat', 'dikirim', 'sebagian_diterima'], true)) {
        $pdo->rollBack();
        set_flash('error', 'PO tidak valid atau sudah selesai/dibatalkan.');
        redirect('../../frontend/penerimaan.php');
    }

    $dup = $pdo->prepare('SELECT id_receipt FROM goods_receipts WHERE nomor_penerimaan = ?');
    $dup->execute([$nomorPenerimaan]);
    if ($dup->fetch()) {
        $pdo->rollBack();
        set_flash('error', "Nomor penerimaan {$nomorPenerimaan} sudah tercatat.");
        redirect('../../frontend/penerimaan.php?id_po=' . $idPo);
    }

    $lineStmt = $pdo->prepare(
        'SELECT d.id_detail_po, d.id_item, d.jumlah_pesan,
                COALESCE((SELECT SUM(g.jumlah_diterima) FROM goods_receipt_details g WHERE g.id_detail_po = d.id_detail_po), 0) AS sudah_diterima
         FROM purchase_order_details d
         WHERE d.id_po = ?
         FOR UPDATE'
    );
    $lineStmt->execute([$idPo]);
    $poLines = [];
    foreach ($lineStmt->fetchAll() as $row) {
        $poLines[(int) $row['id_detail_po']] = $row;
    }

    $accepted = [];
    foreach ($detailPoIds as $idx => $rawDetId) {
        $detId = (int) $rawDetId;
        $qty = (int) ($recvQtys[$idx] ?? 0);
        if (!isset($poLines[$detId])) {
            continue;
        }
        if ($qty < 0) {
            $pdo->rollBack();
            set_flash('error', 'Jumlah diterima tidak boleh bernilai negatif.');
            redirect('../../frontend/penerimaan.php?id_po=' . $idPo);
        }
        $sisa = (int) $poLines[$detId]['jumlah_pesan'] - (int) $poLines[$detId]['sudah_diterima'];
        if ($qty > $sisa) {
            $pdo->rollBack();
            set_flash('error', 'Jumlah diterima melebihi sisa pesanan PO.');
            redirect('../../frontend/penerimaan.php?id_po=' . $idPo);
        }
        if ($qty > 0) {
            $accepted[] = [
                'id_detail_po' => $detId,
                'id_item' => (int) $poLines[$detId]['id_item'],
                'qty' => $qty,
            ];
        }
    }

    if (!$accepted) {
        $pdo->rollBack();
        set_flash('error', 'Masukkan minimal satu barang dengan jumlah diterima lebih dari 0.');
        redirect('../../frontend/penerimaan.php?id_po=' . $idPo);
    }

    $recStmt = $pdo->prepare(
        'INSERT INTO goods_receipts (nomor_penerimaan, tanggal_terima, id_po, id_penerima, keterangan) VALUES (?, ?, ?, ?, ?)'
    );
    $recStmt->execute([$nomorPenerimaan, $tanggalTerima, $idPo, $user['id_user'], $keterangan]);
    $idReceipt = (int) $pdo->lastInsertId();

    $detInsert = $pdo->prepare(
        'INSERT INTO goods_receipt_details (id_receipt, id_detail_po, id_item, jumlah_diterima) VALUES (?, ?, ?, ?)'
    );
    $itemAdd = $pdo->prepare('UPDATE items SET stok = stok + ? WHERE id_item = ?');
    $movInsert = $pdo->prepare(
        "INSERT INTO stock_movements (id_item, id_user, tanggal, jenis_transaksi, jumlah, keterangan, id_receipt)
         VALUES (?, ?, NOW(), 'masuk', ?, ?, ?)"
    );

    foreach ($accepted as $acc) {
        $detInsert->execute([$idReceipt, $acc['id_detail_po'], $acc['id_item'], $acc['qty']]);
        $itemAdd->execute([$acc['qty'], $acc['id_item']]);
        $movInsert->execute([
            $acc['id_item'],
            $user['id_user'],
            $acc['qty'],
            'Penerimaan ' . $nomorPenerimaan . ' (' . $po['nomor_po'] . ')',
            $idReceipt,
        ]);
    }

    $remainStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM purchase_order_details d
         WHERE d.id_po = ?
           AND d.jumlah_pesan > COALESCE((SELECT SUM(g.jumlah_diterima) FROM goods_receipt_details g WHERE g.id_detail_po = d.id_detail_po), 0)'
    );
    $remainStmt->execute([$idPo]);
    $remainingLines = (int) $remainStmt->fetchColumn();
    $newPoStatus = $remainingLines === 0 ? 'selesai' : 'sebagian_diterima';

    $pdo->prepare('UPDATE purchase_orders SET status = ? WHERE id_po = ?')->execute([$newPoStatus, $idPo]);
    $pdo->commit();
    set_flash('success', "Penerimaan {$nomorPenerimaan} berhasil dicatat. Stok dan kartu stok telah diperbarui.");
} catch (Throwable $e) {
    $pdo->rollBack();
    set_flash('error', 'Gagal mencatat penerimaan barang: ' . $e->getMessage());
}

redirect('../../frontend/penerimaan.php');
