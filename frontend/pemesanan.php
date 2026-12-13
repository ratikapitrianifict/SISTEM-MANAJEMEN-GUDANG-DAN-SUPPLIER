<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'direktur']);
$canEdit = ($user['role'] === 'admin');
$pdo = db();

$fromReqId = (int) ($_GET['from_request'] ?? 0);
$approvedRequests = $pdo->query(
    "SELECT r.id_request, r.tanggal_request, r.keterangan, u.nama AS nama_pemeriksa
     FROM stock_requests r
     LEFT JOIN users u ON u.id_user = r.id_pemeriksa
     WHERE r.status = 'disetujui'
     ORDER BY r.id_request DESC"
)->fetchAll();

if ($fromReqId === 0 && $approvedRequests) {
    $fromReqId = (int) $approvedRequests[0]['id_request'];
}

$selectedReqLines = [];
if ($fromReqId > 0) {
    $st = $pdo->prepare(
        'SELECT d.id_item, d.jumlah_diminta, i.kode_barang, i.nama_barang, i.satuan
         FROM stock_request_details d
         JOIN items i ON i.id_item = d.id_item
         JOIN stock_requests r ON r.id_request = d.id_request
         WHERE d.id_request = ? AND r.status = "disetujui"'
    );
    $st->execute([$fromReqId]);
    $selectedReqLines = $st->fetchAll();
}

$suppliers = $pdo->query('SELECT id_supplier, nama_supplier FROM suppliers ORDER BY nama_supplier ASC')->fetchAll();
$nextPoNumber = 'PO-' . date('Ymd') . '-' . str_pad((string) (((int) $pdo->query('SELECT COUNT(*) FROM purchase_orders')->fetchColumn()) + 1), 3, '0', STR_PAD_LEFT);

$purchaseOrders = $pdo->query(
    'SELECT p.*, s.nama_supplier, u.nama AS nama_admin,
            COALESCE(SUM(d.jumlah_pesan * d.harga_satuan), 0) AS total_nilai,
            COUNT(d.id_detail_po) AS total_item
     FROM purchase_orders p
     JOIN suppliers s ON s.id_supplier = p.id_supplier
     JOIN users u ON u.id_user = p.id_admin
     LEFT JOIN purchase_order_details d ON d.id_po = p.id_po
     GROUP BY p.id_po
     ORDER BY p.id_po DESC'
)->fetchAll();

function po_status_badge(string $status): string
{
    return match ($status) {
        'dibuat' => '<span class="status-label status-muted">Dibuat</span>',
        'dikirim' => '<span class="status-label status-warn">Dikirim ke Supplier</span>',
        'sebagian_diterima' => '<span class="status-label status-warn">Sebagian Diterima</span>',
        'selesai' => '<span class="status-label status-ok">Selesai</span>',
        'dibatalkan' => '<span class="status-label status-danger">Dibatalkan</span>',
        default => e($status),
    };
}

render_header('Surat Pesanan (PO)', 'pemesanan.php');
?>
<div class="page-head">
  <div>
    <h1>Surat Pesanan (Purchase Order)</h1>
    <p class="page-desc">Terbitkan Surat Pesanan resmi kepada supplier berdasarkan Permintaan Barang yang sudah disetujui Kepala Gudang.</p>
  </div>
</div>

<?php if ($canEdit): ?>
  <section class="panel" aria-labelledby="form-po-title">
    <h2 id="form-po-title">Buat Surat Pesanan Baru</h2>
    <?php if (!$approvedRequests): ?>
      <div class="empty-state">
        <p>Belum ada permintaan barang berstatus Disetujui yang siap dibuatkan PO.</p>
        <a class="btn btn-sm" href="permintaan.php">Periksa Daftar Permintaan</a>
      </div>
    <?php elseif (!$suppliers): ?>
      <div class="empty-state">
        <p>Belum ada data supplier. Tambahkan supplier terlebih dahulu.</p>
        <a class="btn btn-sm btn-primary" href="supplier.php">Tambah Supplier</a>
      </div>
    <?php else: ?>
      <form class="filter-bar" method="get" action="pemesanan.php">
        <div class="field" style="max-width: 420px;">
          <label for="from_request">Pilih Permintaan Disetujui</label>
          <select id="from_request" name="from_request">
            <?php foreach ($approvedRequests as $ar): ?>
              <option value="<?= e($ar['id_request']) ?>" <?= $fromReqId === (int) $ar['id_request'] ? 'selected' : '' ?>>
                #<?= e($ar['id_request']) ?> (<?= e($ar['tanggal_request']) ?>) - <?= e($ar['keterangan'] ?: 'Tanpa keterangan') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <button type="submit" class="btn">Muat Item Permintaan</button>
      </form>

      <?php if ($selectedReqLines): ?>
        <form method="post" action="../backend/transaksi/pemesanan.php">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="create">
          <input type="hidden" name="id_request" value="<?= e($fromReqId) ?>">

          <div class="form-grid" style="margin-bottom: var(--space-3);">
            <div class="field">
              <label for="nomor_po">Nomor PO</label>
              <input id="nomor_po" name="nomor_po" type="text" required maxlength="50" value="<?= e($nextPoNumber) ?>">
            </div>
            <div class="field">
              <label for="tanggal_po">Tanggal PO</label>
              <input id="tanggal_po" name="tanggal_po" type="date" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="field">
              <label for="id_supplier">Supplier</label>
              <select id="id_supplier" name="id_supplier" required>
                <option value="">Pilih supplier</option>
                <?php foreach ($suppliers as $sup): ?>
                  <option value="<?= e($sup['id_supplier']) ?>"><?= e($sup['nama_supplier']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="table-wrap" style="margin-bottom: var(--space-3);">
            <table class="line-items-table">
              <thead>
                <tr>
                  <th>Barang</th>
                  <th style="width: 150px;">Jumlah Pesan</th>
                  <th style="width: 190px;">Harga Satuan (Rp)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($selectedReqLines as $ln): ?>
                  <tr>
                    <td>
                      <input type="hidden" name="id_item[]" value="<?= e($ln['id_item']) ?>">
                      <span class="mono"><?= e($ln['kode_barang']) ?></span> <?= e($ln['nama_barang']) ?> (<?= e($ln['satuan']) ?>)
                    </td>
                    <td>
                      <input name="jumlah_pesan[]" type="number" min="1" required value="<?= e($ln['jumlah_diminta']) ?>" aria-label="Jumlah pesan <?= e($ln['nama_barang']) ?>">
                    </td>
                    <td>
                      <input name="harga_satuan[]" type="number" min="0" step="100" required value="0" aria-label="Harga satuan <?= e($ln['nama_barang']) ?>">
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

          <button type="submit" class="btn btn-primary">Terbitkan Surat Pesanan</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="panel" aria-labelledby="list-po-title">
  <h2 id="list-po-title">Daftar Surat Pesanan (<?= e(count($purchaseOrders)) ?>)</h2>
  <?php if (!$purchaseOrders): ?>
    <div class="empty-state">
      <p>Belum ada Surat Pesanan yang diterbitkan.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor PO</th>
            <th>Tanggal</th>
            <th>Supplier</th>
            <th>Ref. Permintaan</th>
            <th class="num">Jenis Item</th>
            <th class="num">Total Nilai</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($purchaseOrders as $po): ?>
            <tr>
              <td class="mono"><strong><?= e($po['nomor_po']) ?></strong></td>
              <td><?= e($po['tanggal_po']) ?></td>
              <td><?= e($po['nama_supplier']) ?></td>
              <td class="mono">#<?= e($po['id_request']) ?></td>
              <td class="num"><?= e($po['total_item']) ?></td>
              <td class="num"><?= e(format_rp($po['total_nilai'])) ?></td>
              <td><?= po_status_badge($po['status']) ?></td>
              <td>
                <div class="actions-row">
                  <a class="btn btn-sm" href="po_print.php?id=<?= e($po['id_po']) ?>">Detail / Cetak</a>
                  <?php if ($canEdit && $po['status'] === 'dibuat'): ?>
                    <form method="post" action="../backend/transaksi/pemesanan.php" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="id_po" value="<?= e($po['id_po']) ?>">
                      <input type="hidden" name="status" value="dikirim">
                      <button type="submit" class="btn btn-sm btn-primary">Kirim ke Supplier</button>
                    </form>
                  <?php endif; ?>
                  <?php if ($canEdit && in_array($po['status'], ['dibuat', 'dikirim'], true)): ?>
                    <a class="btn btn-sm" href="penerimaan.php?id_po=<?= e($po['id_po']) ?>">Terima Barang</a>
                    <form method="post" action="../backend/transaksi/pemesanan.php" data-confirm="Batalkan PO ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="update_status">
                      <input type="hidden" name="id_po" value="<?= e($po['id_po']) ?>">
                      <input type="hidden" name="status" value="dibatalkan">
                      <button type="submit" class="btn btn-sm btn-danger">Batalkan</button>
                    </form>
                  <?php elseif ($canEdit && $po['status'] === 'sebagian_diterima'): ?>
                    <a class="btn btn-sm" href="penerimaan.php?id_po=<?= e($po['id_po']) ?>">Lanjut Terima</a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
render_footer();
