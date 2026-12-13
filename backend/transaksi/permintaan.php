<?php
declare(strict_types=1);

require_once __DIR__ . '/../../frontend/includes/functions.php';

$user = require_auth();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../../frontend/permintaan.php');
}
verify_csrf();

$pdo = db();
$action = (string) ($_POST['action'] ?? '');

if ($action === 'create') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        set_flash('error', 'Hanya Admin yang dapat membuat permintaan barang.');
        redirect('../../frontend/permintaan.php');
    }

    $tanggal = trim((string) ($_POST['tanggal_request'] ?? date('Y-m-d')));
    $keterangan = trim((string) ($_POST['keterangan'] ?? ''));
    $itemIds = $_POST['id_item'] ?? [];
    $qtys = $_POST['jumlah_diminta'] ?? [];

    $lines = [];
    if (is_array($itemIds) && is_array($qtys)) {
        foreach ($itemIds as $idx => $rawItemId) {
            $idItem = (int) $rawItemId;
            $qty = (int) ($qtys[$idx] ?? 0);
            if ($idItem > 0 && $qty > 0) {
                $lines[$idItem] = ($lines[$idItem] ?? 0) + $qty;
            }
        }
    }

    if ($tanggal === '' || !$lines) {
        set_flash('error', 'Tanggal permintaan dan minimal satu barang dengan jumlah lebih dari 0 wajib diisi.');
        redirect('../../frontend/permintaan.php');
    }

    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'INSERT INTO stock_requests (tanggal_request, id_admin, status, keterangan) VALUES (?, ?, ?, ?)'
        );
        $st->execute([$tanggal, $user['id_user'], 'menunggu', $keterangan]);
        $idReq = (int) $pdo->lastInsertId();

        $det = $pdo->prepare(
            'INSERT INTO stock_request_details (id_request, id_item, jumlah_diminta) VALUES (?, ?, ?)'
        );
        foreach ($lines as $idItem => $qty) {
            $det->execute([$idReq, $idItem, $qty]);
        }
        $pdo->commit();
        set_flash('success', "Permintaan barang #{$idReq} berhasil dibuat dan menunggu pemeriksaan Kepala Gudang.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Gagal menyimpan permintaan barang: ' . $e->getMessage());
    }
    redirect('../../frontend/permintaan.php');
}

if ($action === 'review') {
    if ($user['role'] !== 'kepala_gudang') {
        http_response_code(403);
        set_flash('error', 'Hanya Kepala Gudang yang dapat menyetujui atau menolak permintaan barang.');
        redirect('../../frontend/permintaan.php');
    }

    $idReq = (int) ($_POST['id_request'] ?? 0);
    $decision = (string) ($_POST['decision'] ?? '');
    if (!in_array($decision, ['disetujui', 'ditolak'], true)) {
        set_flash('error', 'Keputusan pemeriksaan tidak valid.');
        redirect('../../frontend/permintaan.php');
    }

    $st = $pdo->prepare(
        "UPDATE stock_requests SET status = ?, id_pemeriksa = ? WHERE id_request = ? AND status = 'menunggu'"
    );
    $st->execute([$decision, $user['id_user'], $idReq]);
    if ($st->rowCount() > 0) {
        $label = $decision === 'disetujui' ? 'disetujui' : 'ditolak';
        set_flash('success', "Permintaan barang #{$idReq} telah {$label}.");
    } else {
        set_flash('error', 'Permintaan barang tidak ditemukan atau sudah diproses.');
    }
    redirect('../../frontend/permintaan.php');
}

if ($action === 'delete') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        set_flash('error', 'Hanya Admin yang dapat menghapus permintaan.');
        redirect('../../frontend/permintaan.php');
    }
    $idReq = (int) ($_POST['id_request'] ?? 0);
    $pdo->beginTransaction();
    try {
        $chk = $pdo->prepare('SELECT status FROM stock_requests WHERE id_request = ? FOR UPDATE');
        $chk->execute([$idReq]);
        $row = $chk->fetch();
        if (!$row || $row['status'] !== 'menunggu') {
            $pdo->rollBack();
            set_flash('error', 'Hanya permintaan berstatus menunggu yang dapat dihapus.');
            redirect('../../frontend/permintaan.php');
        }
        $pdo->prepare('DELETE FROM stock_request_details WHERE id_request = ?')->execute([$idReq]);
        $pdo->prepare('DELETE FROM stock_requests WHERE id_request = ?')->execute([$idReq]);
        $pdo->commit();
        set_flash('success', "Permintaan #{$idReq} berhasil dihapus.");
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Gagal menghapus permintaan.');
    }
    redirect('../../frontend/permintaan.php');
}

redirect('../../frontend/permintaan.php');
