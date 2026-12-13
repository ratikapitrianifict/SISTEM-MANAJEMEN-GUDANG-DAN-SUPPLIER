<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/charts.php';

$user = require_role(['admin', 'kepala_gudang', 'direktur']);
$pdo = db();

$from = trim((string) ($_GET['dari'] ?? date('Y-m-d', strtotime('-30 days'))));
$to = trim((string) ($_GET['sampai'] ?? date('Y-m-d')));
$catFilter = (int) ($_GET['category'] ?? 0);

$categories = $pdo->query('SELECT id_category, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();

$whereCat = '';
$params = [$from, $to, $from, $to];
if ($catFilter > 0) {
    $whereCat = 'WHERE i.id_category = ?';
    $params[] = $catFilter;
}

$stockStmt = $pdo->prepare(
    "SELECT i.id_item, i.kode_barang, i.nama_barang, c.nama_kategori, i.satuan, i.stok, i.stok_minimum,
            COALESCE(SUM(CASE WHEN m.jenis_transaksi = 'masuk' AND DATE(m.tanggal) BETWEEN ? AND ? THEN m.jumlah ELSE 0 END), 0) AS total_masuk,
            COALESCE(SUM(CASE WHEN m.jenis_transaksi = 'keluar' AND DATE(m.tanggal) BETWEEN ? AND ? THEN m.jumlah ELSE 0 END), 0) AS total_keluar
     FROM items i
     JOIN categories c ON c.id_category = i.id_category
     LEFT JOIN stock_movements m ON m.id_item = i.id_item
     {$whereCat}
     GROUP BY i.id_item
     ORDER BY i.kode_barang ASC"
);
$stockStmt->execute($params);
$stockRows = $stockStmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-stok-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Kode Barang', 'Nama Barang', 'Kategori', 'Satuan', 'Stok Kini', 'Stok Minimum', 'Status', 'Total Masuk', 'Total Keluar']);
    foreach ($stockRows as $r) {
        $status = ((int) $r['stok'] <= (int) $r['stok_minimum']) ? 'Menipis' : 'Aman';
        fputcsv($out, [
            $r['kode_barang'],
            $r['nama_barang'],
            $r['nama_kategori'],
            $r['satuan'],
            $r['stok'],
            $r['stok_minimum'],
            $status,
            $r['total_masuk'],
            $r['total_keluar'],
        ]);
    }
    fclose($out);
    exit;
}

$trendParams = [$from, $to];
$trendJoin = '';
$trendCatWhere = '';
if ($catFilter > 0) {
    $trendJoin = 'JOIN items i ON i.id_item = m.id_item';
    $trendCatWhere = 'AND i.id_category = ?';
    $trendParams[] = $catFilter;
}

$trendStmt = $pdo->prepare(
    "SELECT DATE(m.tanggal) AS tgl,
            SUM(CASE WHEN m.jenis_transaksi = 'masuk' THEN m.jumlah ELSE 0 END) AS qty_in,
            SUM(CASE WHEN m.jenis_transaksi = 'keluar' THEN m.jumlah ELSE 0 END) AS qty_out
     FROM stock_movements m
     {$trendJoin}
     WHERE DATE(m.tanggal) BETWEEN ? AND ? {$trendCatWhere}
     GROUP BY DATE(m.tanggal)
     ORDER BY tgl ASC"
);
$trendStmt->execute($trendParams);
$areaSeries = build_daily_series($trendStmt->fetchAll(), $from, $to);

$poStmt = $pdo->prepare(
    'SELECT p.nomor_po, p.tanggal_po, p.status, s.nama_supplier,
            COALESCE(SUM(d.jumlah_pesan * d.harga_satuan), 0) AS total_nilai
     FROM purchase_orders p
     JOIN suppliers s ON s.id_supplier = p.id_supplier
     LEFT JOIN purchase_order_details d ON d.id_po = p.id_po
     WHERE p.tanggal_po BETWEEN ? AND ?
     GROUP BY p.id_po
     ORDER BY p.tanggal_po DESC, p.id_po DESC'
);
$poStmt->execute([$from, $to]);
$poRows = $poStmt->fetchAll();

$sumMasuk = 0;
$sumKeluar = 0;
$sumPoNilai = 0.0;
$skuSafe = 0;
$skuLow = 0;
$skuOut = 0;
foreach ($stockRows as $r) {
    $sumMasuk += (int) $r['total_masuk'];
    $sumKeluar += (int) $r['total_keluar'];
    $stok = (int) $r['stok'];
    $min = (int) $r['stok_minimum'];
    if ($stok <= 0) {
        $skuOut++;
    } elseif ($stok <= $min) {
        $skuLow++;
    } else {
        $skuSafe++;
    }
}
foreach ($poRows as $p) {
    if ($p['status'] !== 'dibatalkan') {
        $sumPoNilai += (float) $p['total_nilai'];
    }
}

$csvQuery = http_build_query([
    'dari' => $from,
    'sampai' => $to,
    'category' => $catFilter,
    'export' => 'csv',
]);

render_header('Laporan & Grafik', 'laporan.php');
?>
<div class="page-head">
  <div>
    <h1>Laporan Stok &amp; Pengadaan Barang</h1>
    <p class="page-desc">Analitik pergerakan stok, komposisi ketersediaan, dan nilai surat pesanan untuk Kepala Gudang dan Direktur.</p>
  </div>
  <div class="actions-row no-print">
    <a class="btn" href="laporan.php?<?= e($csvQuery) ?>">Unduh CSV</a>
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak Laporan</button>
  </div>
</div>

<section class="panel no-print" aria-label="Filter laporan">
  <form class="filter-bar" method="get" action="laporan.php" style="margin-bottom: 0;">
    <div class="field">
      <label for="dari">Dari Tanggal</label>
      <input id="dari" name="dari" type="date" required value="<?= e($from) ?>">
    </div>
    <div class="field">
      <label for="sampai">Sampai Tanggal</label>
      <input id="sampai" name="sampai" type="date" required value="<?= e($to) ?>">
    </div>
    <div class="field">
      <label for="category">Kategori</label>
      <select id="category" name="category">
        <option value="0">Semua kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat['id_category']) ?>" <?= $catFilter === (int) $cat['id_category'] ? 'selected' : '' ?>>
            <?= e($cat['nama_kategori']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Tampilkan Laporan</button>
    <a class="btn" href="laporan.php">Reset</a>
  </form>
</section>

<section class="kpi-strip" aria-label="Ringkasan periode laporan">
  <div class="kpi-cell">
    <span class="kpi-label">Periode Laporan</span>
    <span class="kpi-value" style="font-size: 1rem;"><?= e($from) ?> s.d. <?= e($to) ?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Total Unit Masuk</span>
    <span class="kpi-value"><?= e($sumMasuk) ?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Total Unit Keluar</span>
    <span class="kpi-value"><?= e($sumKeluar) ?></span>
  </div>
  <div class="kpi-cell is-highlight">
    <span class="kpi-label">Nilai PO Aktif/Selesai</span>
    <span class="kpi-value" style="font-size: 1.2rem;"><?= e(format_rp($sumPoNilai)) ?></span>
  </div>
</section>

<section class="panel" aria-labelledby="chart-title">
  <div class="panel-head">
    <h2 id="chart-title">Grafik Tren Pergerakan Stok Harian</h2>
    <span class="muted" style="font-size: 0.85rem;"><?= e($from) ?> s.d. <?= e($to) ?></span>
  </div>
  <?= render_area_chart($areaSeries, 'Grafik area tren pergerakan stok masuk dan keluar harian') ?>
</section>

<section class="grid-3" aria-label="Ringkasan visual komposisi dan level stok">
  <div class="panel">
    <h2>Proporsi Mutasi Periode</h2>
    <?= render_donut_chart(
        [
            ['label' => 'Unit Masuk', 'value' => $sumMasuk, 'color' => 'var(--color-chart-primary)'],
            ['label' => 'Unit Keluar', 'value' => $sumKeluar, 'color' => 'var(--color-chart-yellow)'],
        ],
        (string) ($sumMasuk + $sumKeluar),
        'Total Unit',
        'Grafik donat proporsi total unit masuk dan keluar periode terpilih'
    ) ?>
  </div>

  <div class="panel">
    <h2>Level Stok per Barang</h2>
    <?php if (!$stockRows): ?>
      <div class="empty-state">
        <p>Belum ada data barang.</p>
      </div>
    <?php else: ?>
      <div class="seg-list">
        <?php foreach (array_slice($stockRows, 0, 6) as $r): ?>
          <?php
          $isLow = ((int) $r['stok'] <= (int) $r['stok_minimum']);
          $target = max(1, (int) $r['stok_minimum'] * 2);
          $filled = (int) round(min(1.0, (int) $r['stok'] / $target) * 10);
          if ((int) $r['stok'] > 0 && $filled === 0) {
              $filled = 1;
          }
          ?>
          <div>
            <div class="seg-row-top">
              <span><?= e(mb_strimwidth($r['nama_barang'], 0, 22, '...')) ?></span>
              <span><strong><?= e($r['stok']) ?></strong> <?= e($r['satuan']) ?></span>
            </div>
            <div class="seg-row-pills" aria-hidden="true">
              <?php for ($i = 1; $i <= 10; $i++): ?>
                <span class="seg-pill<?= $i <= $filled ? ($isLow ? ' is-yellow' : ' is-filled') : '' ?>"></span>
              <?php endfor; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h2>Status Ketersediaan SKU</h2>
    <?= render_donut_chart(
        [
            ['label' => 'Stok Aman', 'value' => $skuSafe, 'color' => 'var(--color-chart-safe)'],
            ['label' => 'Stok Menipis', 'value' => $skuLow, 'color' => 'var(--color-chart-yellow)'],
            ['label' => 'Stok Habis', 'value' => $skuOut, 'color' => 'var(--color-chart-empty)'],
        ],
        (string) count($stockRows),
        'Total SKU',
        'Grafik donat status ketersediaan barang aman, menipis, dan habis'
    ) ?>
  </div>
</section>

<section class="panel" aria-labelledby="table-stock-report">
  <h2 id="table-stock-report">Laporan Persediaan &amp; Mutasi Barang</h2>
  <?php if (!$stockRows): ?>
    <div class="empty-state">
      <p>Tidak ada data barang pada kategori ini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Kategori</th>
            <th>Satuan</th>
            <th class="num">Stok Kini</th>
            <th class="num">Min</th>
            <th class="num">Masuk</th>
            <th class="num">Keluar</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($stockRows as $r): ?>
            <?php $isLow = ((int) $r['stok'] <= (int) $r['stok_minimum']); ?>
            <tr>
              <td class="mono"><?= e($r['kode_barang']) ?></td>
              <td><?= e($r['nama_barang']) ?></td>
              <td><?= e($r['nama_kategori']) ?></td>
              <td><?= e($r['satuan']) ?></td>
              <td class="num"><strong><?= e($r['stok']) ?></strong></td>
              <td class="num"><?= e($r['stok_minimum']) ?></td>
              <td class="num"><?= e($r['total_masuk']) ?></td>
              <td class="num"><?= e($r['total_keluar']) ?></td>
              <td>
                <?php if ($isLow): ?>
                  <span class="status-label status-warn">Menipis</span>
                <?php else: ?>
                  <span class="status-label status-safe">Aman</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<section class="panel" aria-labelledby="table-po-report">
  <h2 id="table-po-report">Laporan Surat Pesanan (PO) Periode</h2>
  <?php if (!$poRows): ?>
    <div class="empty-state">
      <p>Tidak ada Surat Pesanan pada rentang tanggal yang dipilih.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nomor PO</th>
            <th>Tanggal</th>
            <th>Supplier</th>
            <th>Status</th>
            <th class="num">Total Nilai</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($poRows as $p): ?>
            <tr>
              <td class="mono"><?= e($p['nomor_po']) ?></td>
              <td><?= e($p['tanggal_po']) ?></td>
              <td><?= e($p['nama_supplier']) ?></td>
              <td><?= e($p['status']) ?></td>
              <td class="num"><?= e(format_rp($p['total_nilai'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
render_footer();
