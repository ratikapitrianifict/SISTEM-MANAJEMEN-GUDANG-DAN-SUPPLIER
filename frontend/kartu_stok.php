<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin', 'kepala_gudang']);
$pdo = db();

$filterItem = (int) ($_GET['id_item'] ?? 0);
$filterType = (string) ($_GET['jenis'] ?? '');
$fromDate = trim((string) ($_GET['dari'] ?? ''));
$toDate = trim((string) ($_GET['sampai'] ?? ''));

$items = $pdo->query('SELECT id_item, kode_barang, nama_barang, satuan, stok, stok_minimum FROM items ORDER BY kode_barang ASC')->fetchAll();

$where = [];
$params = [];
if ($filterItem > 0) {
    $where[] = 'm.id_item = ?';
    $params[] = $filterItem;
}
if (in_array($filterType, ['masuk', 'keluar'], true)) {
    $where[] = 'm.jenis_transaksi = ?';
    $params[] = $filterType;
}
if ($fromDate !== '') {
    $where[] = 'DATE(m.tanggal) >= ?';
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where[] = 'DATE(m.tanggal) <= ?';
    $params[] = $toDate;
}

$sql = 'SELECT m.*, i.kode_barang, i.nama_barang, i.satuan, u.nama AS nama_user, gr.nomor_penerimaan
        FROM stock_movements m
        JOIN items i ON i.id_item = m.id_item
        JOIN users u ON u.id_user = m.id_user
        LEFT JOIN goods_receipts gr ON gr.id_receipt = m.id_receipt';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY m.tanggal DESC, m.id_movement DESC LIMIT 200';

$st = $pdo->prepare($sql);
$st->execute($params);
$movements = $st->fetchAll();

render_header('Transaksi & Kartu Stok', 'kartu_stok.php');
?>
<div class="page-head">
  <div>
    <h1>Transaksi Stok &amp; Kartu Stok</h1>
    <p class="page-desc">Catat barang masuk atau barang keluar harian. Barang keluar otomatis divalidasi terhadap ketersediaan stok.</p>
  </div>
</div>

<div class="grid-split">
  <section class="panel" aria-labelledby="form-tx-title">
    <h2 id="form-tx-title">Input Transaksi Stok</h2>
    <?php if (!$items): ?>
      <div class="empty-state">
        <p>Belum ada data barang.</p>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="btn btn-sm btn-primary" href="barang.php">Tambah Barang</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <form method="post" action="../backend/transaksi/barang_keluar.php" data-tx-form>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="field">
          <label for="tx_item">Pilih Barang</label>
          <select id="tx_item" name="id_item" required>
            <option value="">Pilih barang</option>
            <?php foreach ($items as $it): ?>
              <option value="<?= e($it['id_item']) ?>" data-stok="<?= e($it['stok']) ?>" data-satuan="<?= e($it['satuan']) ?>">
                <?= e($it['kode_barang']) ?> | <?= e($it['nama_barang']) ?> (Stok: <?= e($it['stok']) ?> <?= e($it['satuan']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="jenis_transaksi">Jenis Transaksi</label>
          <select id="jenis_transaksi" name="jenis_transaksi" required>
            <option value="keluar">Barang Keluar (Kurangi Stok)</option>
            <option value="masuk">Barang Masuk (Tambah Stok)</option>
          </select>
        </div>

        <div class="field">
          <label for="jumlah">Jumlah</label>
          <input id="jumlah" name="jumlah" type="number" min="1" required value="1">
        </div>

        <div style="margin-bottom: var(--space-3);">
          <span data-stock-hint class="muted">Pilih barang untuk melihat stok saat ini.</span>
        </div>

        <div class="field">
          <label for="tx_keterangan">Keterangan</label>
          <textarea id="tx_keterangan" name="keterangan" placeholder="Contoh: Pengambilan barang divisi packing"></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
      </form>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="list-kartu-title">
    <h2 id="list-kartu-title">Kartu Stok / Riwayat Perubahan Stok (<?= e(count($movements)) ?>)</h2>

    <form class="filter-bar" method="get" action="kartu_stok.php">
      <div class="field">
        <label for="filter_item">Barang</label>
        <select id="filter_item" name="id_item">
          <option value="0">Semua barang</option>
          <?php foreach ($items as $it): ?>
            <option value="<?= e($it['id_item']) ?>" <?= $filterItem === (int) $it['id_item'] ? 'selected' : '' ?>>
              <?= e($it['kode_barang']) ?> - <?= e($it['nama_barang']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="filter_jenis">Jenis</label>
        <select id="filter_jenis" name="jenis">
          <option value="">Semua</option>
          <option value="masuk" <?= $filterType === 'masuk' ? 'selected' : '' ?>>Masuk</option>
          <option value="keluar" <?= $filterType === 'keluar' ? 'selected' : '' ?>>Keluar</option>
        </select>
      </div>
      <div class="field">
        <label for="dari">Dari</label>
        <input id="dari" name="dari" type="date" value="<?= e($fromDate) ?>">
      </div>
      <div class="field">
        <label for="sampai">Sampai</label>
        <input id="sampai" name="sampai" type="date" value="<?= e($toDate) ?>">
      </div>
      <button type="submit" class="btn">Filter</button>
      <?php if ($filterItem > 0 || $filterType !== '' || $fromDate !== '' || $toDate !== ''): ?>
        <a class="btn" href="kartu_stok.php">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (!$movements): ?>
      <div class="empty-state">
        <p>Belum ada riwayat mutasi stok untuk filter yang dipilih.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Barang</th>
              <th>Jenis</th>
              <th class="num">Jumlah</th>
              <th>Ref. Penerimaan</th>
              <th>Petugas</th>
              <th>Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movements as $m): ?>
              <tr>
                <td><?= e(date('d/m/Y H:i', strtotime($m['tanggal']))) ?></td>
                <td>
                  <span class="mono"><?= e($m['kode_barang']) ?></span>
                  <?= e($m['nama_barang']) ?>
                </td>
                <td>
                  <?php if ($m['jenis_transaksi'] === 'masuk'): ?>
                    <span class="status-label status-in">Masuk</span>
                  <?php else: ?>
                    <span class="status-label status-danger">Keluar</span>
                  <?php endif; ?>
                </td>
                <td class="num"><?= e($m['jumlah']) ?> <?= e($m['satuan']) ?></td>
                <td class="mono"><?= e($m['nomor_penerimaan'] ?: '-') ?></td>
                <td><?= e($m['nama_user']) ?></td>
                <td><?= e($m['keterangan'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php
render_footer();
