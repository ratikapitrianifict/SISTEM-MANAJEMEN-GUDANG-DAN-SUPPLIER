<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'kepala_gudang', 'direktur']);
$pdo = db();
$idPo = (int) ($_GET['id'] ?? 0);

$st = $pdo->prepare(
    'SELECT p.*, s.nama_supplier, s.alamat, s.telepon, s.email, u.nama AS nama_admin
     FROM purchase_orders p
     JOIN suppliers s ON s.id_supplier = p.id_supplier
     JOIN users u ON u.id_user = p.id_admin
     WHERE p.id_po = ?'
);
$st->execute([$idPo]);
$po = $st->fetch();

if (!$po) {
    set_flash('error', 'Surat Pesanan tidak ditemukan.');
    redirect('pemesanan.php');
}

$detStmt = $pdo->prepare(
    'SELECT d.*, i.kode_barang, i.nama_barang, i.satuan
     FROM purchase_order_details d
     JOIN items i ON i.id_item = d.id_item
     WHERE d.id_po = ?
     ORDER BY d.id_detail_po ASC'
);
$detStmt->execute([$idPo]);
$details = $detStmt->fetchAll();

$grandTotal = 0.0;
foreach ($details as $d) {
    $grandTotal += ((float) $d['jumlah_pesan'] * (float) $d['harga_satuan']);
}

render_header('Surat Pesanan ' . $po['nomor_po'], 'pemesanan.php');
?>
<div class="page-head no-print">
  <div>
    <h1>Detail &amp; Cetak Surat Pesanan</h1>
    <p class="page-desc">Dokumen pesanan barang kepada supplier untuk dicetak atau disimpan sebagai PDF.</p>
  </div>
  <div class="actions-row">
    <a class="btn" href="pemesanan.php">Kembali ke Daftar PO</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Surat Pesanan</button>
  </div>
</div>

<section class="panel" aria-labelledby="po-doc-title">
  <div class="panel-head">
    <div>
      <h2 id="po-doc-title">SURAT PESANAN BARANG</h2>
      <p class="mono" style="margin:0;">Nomor: <?= e($po['nomor_po']) ?></p>
    </div>
    <div>
      <div>Tanggal: <strong><?= e($po['tanggal_po']) ?></strong></div>
      <div>Ref. Permintaan: <span class="mono">#<?= e($po['id_request']) ?></span></div>
      <div>Status: <strong><?= e($po['status']) ?></strong></div>
    </div>
  </div>

  <div class="grid-2" style="margin-bottom: var(--space-4);">
    <div>
      <strong>Kepada Supplier:</strong>
      <div><?= e($po['nama_supplier']) ?></div>
      <div class="muted"><?= e($po['alamat'] ?: '-') ?></div>
      <div class="muted">Telp: <?= e($po['telepon'] ?: '-') ?> | Email: <?= e($po['email'] ?: '-') ?></div>
    </div>
    <div>
      <strong>Dibuat Oleh:</strong>
      <div><?= e($po['nama_admin']) ?> (Admin Gudang)</div>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No</th>
          <th>Kode Barang</th>
          <th>Nama Barang</th>
          <th>Satuan</th>
          <th class="num">Jumlah Pesan</th>
          <th class="num">Harga Satuan</th>
          <th class="num">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($details as $idx => $d): ?>
          <?php $sub = (float) $d['jumlah_pesan'] * (float) $d['harga_satuan']; ?>
          <tr>
            <td><?= e($idx + 1) ?></td>
            <td class="mono"><?= e($d['kode_barang']) ?></td>
            <td><?= e($d['nama_barang']) ?></td>
            <td><?= e($d['satuan']) ?></td>
            <td class="num"><?= e($d['jumlah_pesan']) ?></td>
            <td class="num"><?= e(format_rp($d['harga_satuan'])) ?></td>
            <td class="num"><?= e(format_rp($sub)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <th colspan="6" class="num">Total Pesanan</th>
          <th class="num"><?= e(format_rp($grandTotal)) ?></th>
        </tr>
      </tfoot>
    </table>
  </div>
</section>
<?php
render_footer();
