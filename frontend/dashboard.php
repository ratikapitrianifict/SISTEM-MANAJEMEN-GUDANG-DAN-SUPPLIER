<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/charts.php';

$user = require_auth();
$pdo = db();

$totalItems = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$totalSuppliers = (int) $pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM items WHERE stok > 0 AND stok <= stok_minimum')->fetchColumn();
$outStockCount = (int) $pdo->query('SELECT COUNT(*) FROM items WHERE stok <= 0')->fetchColumn();
$safeStockCount = max(0, $totalItems - $lowStockCount - $outStockCount);
$alertStockCount = $lowStockCount + $outStockCount;
$pendingReqCount = (int) $pdo->query("SELECT COUNT(*) FROM stock_requests WHERE status = 'menunggu'")->fetchColumn();
$activePoCount = (int) $pdo->query("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('dibuat', 'dikirim', 'sebagian_diterima')")->fetchColumn();

$dailyRows = $pdo->query(
    "SELECT DATE(tanggal) AS tgl,
            SUM(CASE WHEN jenis_transaksi = 'masuk' THEN jumlah ELSE 0 END) AS qty_in,
            SUM(CASE WHEN jenis_transaksi = 'keluar' THEN jumlah ELSE 0 END) AS qty_out
     FROM stock_movements
     WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 13 DAY)
     GROUP BY DATE(tanggal)
     ORDER BY tgl ASC"
)->fetchAll();

$areaSeries = build_daily_series(
    $dailyRows,
    date('Y-m-d', strtotime('-6 days')),
    date('Y-m-d')
);

$lowStockItems = $pdo->query(
    'SELECT i.id_item, i.kode_barang, i.nama_barang, c.nama_kategori, i.satuan, i.stok, i.stok_minimum
     FROM items i
     JOIN categories c ON c.id_category = i.id_category
     WHERE i.stok <= i.stok_minimum
     ORDER BY (i.stok - i.stok_minimum) ASC, i.nama_barang ASC'
)->fetchAll();

$recentMovements = $pdo->query(
    'SELECT m.id_movement, m.tanggal, m.jenis_transaksi, m.jumlah, m.keterangan,
            i.kode_barang, i.nama_barang, i.satuan, u.nama AS nama_user
     FROM stock_movements m
     JOIN items i ON i.id_item = m.id_item
     JOIN users u ON u.id_user = m.id_user
     ORDER BY m.tanggal DESC, m.id_movement DESC
     LIMIT 8'
)->fetchAll();

$pendingRequests = $pdo->query(
    "SELECT r.id_request, r.tanggal_request, r.status, r.keterangan, u.nama AS nama_admin,
            COUNT(d.id_detail_request) AS total_baris
     FROM stock_requests r
     JOIN users u ON u.id_user = r.id_admin
     LEFT JOIN stock_request_details d ON d.id_request = r.id_request
     WHERE r.status IN ('menunggu', 'disetujui')
     GROUP BY r.id_request
     ORDER BY r.id_request DESC
     LIMIT 6"
)->fetchAll();

render_header('Beranda', 'dashboard.php');
?>
<div class="page-head">
  <div>
    <h1>Beranda Operasional Gudang</h1>
    <p class="page-desc">Ringkasan persediaan nyata, grafik mutasi stok, stok di bawah minimum, dan antrean pengadaan.</p>
  </div>
  <div class="actions-row">
    <?php if (in_array($user['role'], ['admin', 'kepala_gudang'], true)): ?>
      <a class="btn btn-primary" href="kartu_stok.php">Catat Transaksi Stok</a>
    <?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?>
      <a class="btn" href="permintaan.php">Buat Permintaan Barang</a>
    <?php endif; ?>
    <a class="btn" href="laporan.php">Lihat Laporan</a>
  </div>
</div>

<section class="kpi-strip" aria-label="Ringkasan data gudang">
  <div class="kpi-cell">
    <span class="kpi-label">Total SKU Barang</span>
    <span class="kpi-value"><?= e($totalItems) ?></span>
  </div>
  <div class="kpi-cell<?= $alertStockCount > 0 ? ' is-highlight' : '' ?>">
    <span class="kpi-label">Stok Menipis</span>
    <span class="kpi-value"><?= e($alertStockCount) ?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Permintaan Menunggu</span>
    <span class="kpi-value"><?= e($pendingReqCount) ?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">PO Berjalan</span>
    <span class="kpi-value"><?= e($activePoCount) ?></span>
  </div>
  <div class="kpi-cell">
    <span class="kpi-label">Total Supplier</span>
    <span class="kpi-value"><?= e($totalSuppliers) ?></span>
  </div>
</section>

<section class="grid-chart-hero" aria-label="Grafik persediaan utama">
  <div class="panel">
    <div class="panel-head">
      <h2>Pergerakan Stok Harian</h2>
      <a class="btn btn-sm" href="laporan.php">Analitik Lengkap</a>
    </div>
    <?= render_area_chart($areaSeries, 'Grafik area pergerakan stok masuk dan keluar 7 hari terakhir') ?>
  </div>

  <div class="panel">
    <div class="panel-head">
      <h2>Status Ketersediaan SKU</h2>
    </div>
    <?= render_donut_chart(
        [
            ['label' => 'Stok Aman', 'value' => $safeStockCount, 'color' => 'var(--color-chart-safe)'],
            ['label' => 'Stok Menipis', 'value' => $lowStockCount, 'color' => 'var(--color-chart-yellow)'],
            ['label' => 'Stok Habis', 'value' => $outStockCount, 'color' => 'var(--color-chart-empty)'],
        ],
        (string) $totalItems,
        'Total SKU',
        'Grafik donat komposisi status stok aman, menipis, dan habis'
    ) ?>
  </div>
</section>

<div class="grid-2">
  <section class="panel" aria-labelledby="low-stock-title">
    <div class="panel-head">
      <h2 id="low-stock-title">Barang Perlu Pemesanan Ulang</h2>
      <a class="btn btn-sm" href="barang.php?low_stock=1">Semua Stok Menipis</a>
    </div>
    <?php if (!$lowStockItems): ?>
      <div class="empty-state">
        <p>Semua barang berada di atas batas stok minimum.</p>
        <a class="btn btn-sm" href="barang.php">Lihat Data Barang</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Barang</th>
              <th class="num">Stok / Min</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($lowStockItems as $row): ?>
              <tr>
                <td>
                  <div><strong><?= e($row['nama_barang']) ?></strong></div>
                  <div class="mono muted"><?= e($row['kode_barang']) ?></div>
                </td>
                <td class="num">
                  <span class="seg-meter">
                    <?= render_segmented_pills((int) $row['stok'], max(1, (int) $row['stok_minimum'] * 2), true) ?>
                    <span><?= e($row['stok']) ?> / <?= e($row['stok_minimum']) ?> <?= e($row['satuan']) ?></span>
                  </span>
                </td>
                <td><span class="status-label status-warn">Menipis</span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="req-queue-title">
    <div class="panel-head">
      <h2 id="req-queue-title">Antrean Permintaan Barang</h2>
      <a class="btn btn-sm" href="permintaan.php">Buka Permintaan</a>
    </div>
    <?php if (!$pendingRequests): ?>
      <div class="empty-state">
        <p>Belum ada permintaan barang berstatus menunggu atau disetujui.</p>
        <?php if ($user['role'] === 'admin'): ?>
          <a class="btn btn-sm btn-primary" href="permintaan.php">Buat Permintaan</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Permintaan</th>
              <th>Pembuat</th>
              <th class="num">Item</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pendingRequests as $req): ?>
              <tr>
                <td>
                  <div class="mono"><strong>#<?= e($req['id_request']) ?></strong></div>
                  <div class="muted"><?= e(date('d/m/Y', strtotime($req['tanggal_request']))) ?></div>
                </td>
                <td><?= e($req['nama_admin']) ?></td>
                <td class="num"><?= e($req['total_baris']) ?></td>
                <td>
                  <?php if ($req['status'] === 'menunggu'): ?>
                    <span class="status-label status-warn">Menunggu</span>
                  <?php else: ?>
                    <span class="status-label status-ok">Siap PO</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>

<section class="panel" aria-labelledby="recent-mov-title">
  <div class="panel-head">
    <h2 id="recent-mov-title">Riwayat Kartu Stok Terbaru</h2>
    <?php if (in_array($user['role'], ['admin', 'kepala_gudang'], true)): ?>
      <a class="btn btn-sm" href="kartu_stok.php">Kelola Transaksi Stok</a>
    <?php endif; ?>
  </div>
  <?php if (!$recentMovements): ?>
    <div class="empty-state">
      <p>Belum ada mutasi stok tercatat.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Kode</th>
            <th>Nama Barang</th>
            <th>Jenis</th>
            <th class="num">Jumlah</th>
            <th>Petugas</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentMovements as $m): ?>
            <tr>
              <td><?= e(date('d/m/Y H:i', strtotime($m['tanggal']))) ?></td>
              <td class="mono"><?= e($m['kode_barang']) ?></td>
              <td><?= e($m['nama_barang']) ?></td>
              <td>
                <?php if ($m['jenis_transaksi'] === 'masuk'): ?>
                  <span class="status-label status-in">Masuk</span>
                <?php else: ?>
                  <span class="status-label status-danger">Keluar</span>
                <?php endif; ?>
              </td>
              <td class="num"><?= e($m['jumlah']) ?> <?= e($m['satuan']) ?></td>
              <td><?= e($m['nama_user']) ?></td>
              <td><?= e($m['keterangan']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php
render_footer();
