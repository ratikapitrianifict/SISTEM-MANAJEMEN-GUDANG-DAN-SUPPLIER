<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'kepala_gudang']);
$pdo = db();

$openPos = $pdo->query(
    "SELECT p.id_po, p.nomor_po, p.tanggal_po, p.status, s.nama_supplier
     FROM purchase_orders p
     JOIN suppliers s ON s.id_supplier = p.id_supplier
     WHERE p.status IN ('dibuat', 'dikirim', 'sebagian_diterima')
     ORDER BY p.id_po DESC"
)->fetchAll();

$selectedPoId = (int) ($_GET['id_po'] ?? 0);
if ($selectedPoId === 0 && $openPos) {
    $selectedPoId = (int) $openPos[0]['id_po'];
}

$poLines = [];
if ($selectedPoId > 0) {
    $st = $pdo->prepare(
        'SELECT d.id_detail_po, d.id_item, d.jumlah_pesan, i.kode_barang, i.nama_barang, i.satuan,
                COALESCE((SELECT SUM(g.jumlah_diterima) FROM goods_receipt_details g WHERE g.id_detail_po = d.id_detail_po), 0) AS sudah_diterima
         FROM purchase_order_details d
         JOIN items i ON i.id_item = d.id_item
         WHERE d.id_po = ?
         ORDER BY d.id_detail_po ASC'
    );
    $st->execute([$selectedPoId]);
    $poLines = $st->fetchAll();
}

$nextRecNumber = 'RCV-' . date('Ymd') . '-' . str_pad((string) (((int) $pdo->query('SELECT COUNT(*) FROM goods_receipts')->fetchColumn()) + 1), 3, '0', STR_PAD_LEFT);

$receipts = $pdo->query(
    'SELECT gr.*, po.nomor_po, s.nama_supplier, u.nama AS nama_penerima,
            COALESCE(SUM(gd.jumlah_diterima), 0) AS total_qty
     FROM goods_receipts gr
     JOIN purchase_orders po ON po.id_po = gr.id_po
     JOIN suppliers s ON s.id_supplier = po.id_supplier
     JOIN users u ON u.id_user = gr.id_penerima
     LEFT JOIN goods_receipt_details gd ON gd.id_receipt = gr.id_receipt
     GROUP BY gr.id_receipt
     ORDER BY gr.id_receipt DESC'
)->fetchAll();

render_header('Penerimaan Barang', 'penerimaan.php');
?>
<div class="page-head">
  <div>
    <h1>Penerimaan Barang dari Supplier</h1>
    <p class="page-desc">Catat kedatangan barang berdasarkan Surat Pesanan (PO). Stok barang dan kartu stok bertambah otomatis.</p>
  </div>
</div>

<section class="panel" aria-labelledby="form-rec-title">
  <h2 id="form-rec-title">Catat Penerimaan Baru</h2>
  <?php if (!$openPos): ?>
    <div class="empty-state">
      <p>Tidak ada Surat Pesanan aktif yang menunggu penerimaan barang.</p>
      <?php if ($user['role'] === 'admin'): ?>
        <a class="btn btn-sm" href="pemesanan.php">Lihat Daftar PO</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <form class="filter-bar" method="get" action="penerimaan.php">
      <div class="field" style="max-width: 420px;">
        <label for="id_po">Pilih Surat Pesanan (PO)</label>
        <select id="id_po" name="id_po">
          <?php foreach ($openPos as $op): ?>
            <option value="<?= e($op['id_po']) ?>" <?= $selectedPoId === (int) $op['id_po'] ? 'selected' : '' ?>>
              <?= e($op['nomor_po']) ?> | <?= e($op['nama_supplier']) ?> (<?= e($op['status']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn">Muat Rincian PO</button>
    </form>

    <?php if ($poLines): ?>
      <form method="post" action="../backend/transaksi/penerimaan.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id_po" value="<?= e($selectedPoId) ?>">

        <div class="form-grid" style="margin-bottom: var(--space-3);">
          <div class="field">
            <label for="nomor_penerimaan">Nomor Penerimaan</label>
            <input id="nomor_penerimaan" name="nomor_penerimaan" type="text" required maxlength="50" value="<?= e($nextRecNumber) ?>">
          </div>
          <div class="field">
            <label for="tanggal_terima">Tanggal Terima</label>
            <input id="tanggal_terima" name="tanggal_terima" type="date" required value="<?= e(date('Y-m-d')) ?>">
          </div>
          <div class="field">
            <label for="keterangan">Keterangan Kondisi</label>
            <input id="keterangan" name="keterangan" type="text" placeholder="Contoh: Barang diterima lengkap dalam kondisi baik">
          </div>
        </div>

        <div class="table-wrap" style="margin-bottom: var(--space-3);">
          <table class="line-items-table">
            <thead>
              <tr>
                <th>Barang</th>
                <th class="num">Dipesan</th>
                <th class="num">Sudah Diterima</th>
                <th class="num">Sisa</th>
                <th style="width: 170px;">Jumlah Diterima Sekarang</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($poLines as $ln): ?>
                <?php $sisa = max(0, (int) $ln['jumlah_pesan'] - (int) $ln['sudah_diterima']); ?>
                <tr>
                  <td>
                    <input type="hidden" name="id_detail_po[]" value="<?= e($ln['id_detail_po']) ?>">
                    <span class="mono"><?= e($ln['kode_barang']) ?></span> <?= e($ln['nama_barang']) ?> (<?= e($ln['satuan']) ?>)
                  </td>
                  <td class="num"><?= e($ln['jumlah_pesan']) ?></td>
                  <td class="num"><?= e($ln['sudah_diterima']) ?></td>
                  <td class="num"><strong><?= e($sisa) ?></strong></td>
                  <td>
                    <input name="jumlah_diterima[]" type="number" min="0" max="<?= e($sisa) ?>" value="<?= e($sisa) ?>" aria-label="Jumlah diterima untuk <?= e($ln['nama_barang']) ?>">
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Penerimaan &amp; Tambah Stok</button>
      </form>
    <?php endif; ?>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="list-rec-title">
  <h2 id="list-rec-title">Riwayat Penerimaan Barang (<?= e(count($receipts)) ?>)</h2>
  <?php if (!$receipts): ?>
    <div class="empty-state">
      <p>Belum ada riwayat penerimaan barang.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>No. Penerimaan</th>
            <th>Tanggal Terima</th>
            <th>Nomor PO</th>
            <th>Supplier</th>
            <th>Penerima</th>
            <th class="num">Total Qty</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($receipts as $rec): ?>
            <tr>
              <td class="mono"><strong><?= e($rec['nomor_penerimaan']) ?></strong></td>
              <td><?= e($rec['tanggal_terima']) ?></td>
              <td class="mono"><?= e($rec['nomor_po']) ?></td>
              <td><?= e($rec['nama_supplier']) ?></td>
              <td><?= e($rec['nama_penerima']) ?></td>
              <td class="num"><?= e($rec['total_qty']) ?></td>
              <td><?= e($rec['keterangan'] ?: '-') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
render_footer();
