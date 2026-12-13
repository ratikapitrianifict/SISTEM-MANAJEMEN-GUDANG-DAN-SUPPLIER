<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_auth();
$pdo = db();

$statusFilter = (string) ($_GET['status'] ?? '');
$prefillLow = (($_GET['prefill'] ?? '') === 'low_stock');

$allItems = $pdo->query(
    'SELECT id_item, kode_barang, nama_barang, satuan, stok, stok_minimum FROM items ORDER BY kode_barang ASC'
)->fetchAll();

$prefillRows = [];
if ($prefillLow) {
    foreach ($allItems as $it) {
        if ((int) $it['stok'] <= (int) $it['stok_minimum']) {
            $needed = max(1, ((int) $it['stok_minimum'] * 2) - (int) $it['stok']);
            $prefillRows[] = ['id_item' => (int) $it['id_item'], 'qty' => $needed];
        }
    }
}
if (!$prefillRows) {
    $prefillRows[] = ['id_item' => 0, 'qty' => 1];
}

$where = '';
$params = [];
if (in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak', 'dipesan'], true)) {
    $where = 'WHERE r.status = ?';
    $params[] = $statusFilter;
}

$st = $pdo->prepare(
    "SELECT r.*, ua.nama AS nama_admin, up.nama AS nama_pemeriksa
     FROM stock_requests r
     JOIN users ua ON ua.id_user = r.id_admin
     LEFT JOIN users up ON up.id_user = r.id_pemeriksa
     {$where}
     ORDER BY r.id_request DESC"
);
$st->execute($params);
$requests = $st->fetchAll();

$detailsByReq = [];
if ($requests) {
    $ids = array_column($requests, 'id_request');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $detStmt = $pdo->prepare(
        "SELECT d.*, i.kode_barang, i.nama_barang, i.satuan, i.stok, i.stok_minimum
         FROM stock_request_details d
         JOIN items i ON i.id_item = d.id_item
         WHERE d.id_request IN ({$placeholders})
         ORDER BY d.id_detail_request ASC"
    );
    $detStmt->execute($ids);
    foreach ($detStmt->fetchAll() as $d) {
        $detailsByReq[(int) $d['id_request']][] = $d;
    }
}

function req_status_badge(string $status): string
{
    return match ($status) {
        'menunggu' => '<span class="status-label status-warn">Menunggu</span>',
        'disetujui' => '<span class="status-label status-ok">Disetujui</span>',
        'ditolak' => '<span class="status-label status-danger">Ditolak</span>',
        'dipesan' => '<span class="status-label status-muted">Sudah Dipesan (PO)</span>',
        default => e($status),
    };
}

render_header('Permintaan Barang', 'permintaan.php');
?>
<div class="page-head">
  <div>
    <h1>Permintaan Barang</h1>
    <p class="page-desc">Admin mengajukan permintaan pengisian stok, Kepala Gudang memeriksa stok dan menyetujui atau menolak sebelum dibuat Surat Pesanan.</p>
  </div>
</div>

<?php if ($user['role'] === 'admin'): ?>
  <section class="panel" aria-labelledby="form-req-title">
    <div class="panel-head">
      <h2 id="form-req-title">Buat Permintaan Barang Baru</h2>
      <a class="btn btn-sm" href="permintaan.php?prefill=low_stock">Isi Otomatis Barang Stok Menipis</a>
    </div>
    <?php if (!$allItems): ?>
      <div class="empty-state">
        <p>Belum ada data barang. Tambahkan master barang terlebih dahulu.</p>
        <a class="btn btn-sm btn-primary" href="barang.php">Buka Data Barang</a>
      </div>
    <?php else: ?>
      <form method="post" action="../backend/transaksi/permintaan.php" data-line-group>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="create">

        <div class="form-grid" style="margin-bottom: var(--space-3);">
          <div class="field">
            <label for="tanggal_request">Tanggal Permintaan</label>
            <input id="tanggal_request" name="tanggal_request" type="date" required value="<?= e(date('Y-m-d')) ?>">
          </div>
          <div class="field">
            <label for="keterangan">Keterangan / Keperluan</label>
            <input id="keterangan" name="keterangan" type="text" placeholder="Contoh: Restock mingguan barang menipis">
          </div>
        </div>

        <div class="table-wrap" style="margin-bottom: var(--space-3);">
          <table class="line-items-table">
            <thead>
              <tr>
                <th>Barang</th>
                <th style="width: 160px;">Jumlah Diminta</th>
                <th style="width: 110px;">Aksi</th>
              </tr>
            </thead>
            <tbody data-line-body>
              <?php foreach ($prefillRows as $row): ?>
                <tr data-line-row>
                  <td>
                    <select name="id_item[]" required aria-label="Pilih barang">
                      <option value="">Pilih barang</option>
                      <?php foreach ($allItems as $it): ?>
                        <option value="<?= e($it['id_item']) ?>" <?= $row['id_item'] === (int) $it['id_item'] ? 'selected' : '' ?>>
                          <?= e($it['kode_barang']) ?> | <?= e($it['nama_barang']) ?> (Stok: <?= e($it['stok']) ?> / Min: <?= e($it['stok_minimum']) ?> <?= e($it['satuan']) ?>)
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <input name="jumlah_diminta[]" type="number" min="1" required value="<?= e($row['qty']) ?>" aria-label="Jumlah diminta">
                  </td>
                  <td>
                    <button type="button" class="btn btn-sm btn-danger" data-remove-line>Hapus</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <template data-line-template>
          <tr data-line-row>
            <td>
              <select name="id_item[]" required aria-label="Pilih barang">
                <option value="">Pilih barang</option>
                <?php foreach ($allItems as $it): ?>
                  <option value="<?= e($it['id_item']) ?>">
                    <?= e($it['kode_barang']) ?> | <?= e($it['nama_barang']) ?> (Stok: <?= e($it['stok']) ?> / Min: <?= e($it['stok_minimum']) ?> <?= e($it['satuan']) ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <input name="jumlah_diminta[]" type="number" min="1" required value="1" aria-label="Jumlah diminta">
            </td>
            <td>
              <button type="button" class="btn btn-sm btn-danger" data-remove-line>Hapus</button>
            </td>
          </tr>
        </template>

        <div class="actions-row">
          <button type="button" class="btn" data-add-line>Tambah Baris Barang</button>
          <button type="submit" class="btn btn-primary">Kirim Permintaan Barang</button>
        </div>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<section class="panel" aria-labelledby="list-req-title">
  <div class="panel-head">
    <h2 id="list-req-title">Daftar Permintaan Barang (<?= e(count($requests)) ?>)</h2>
  </div>

  <form class="filter-bar" method="get" action="permintaan.php">
    <div class="field" style="max-width: 240px;">
      <label for="status_filter">Filter status</label>
      <select id="status_filter" name="status">
        <option value="">Semua status</option>
        <option value="menunggu" <?= $statusFilter === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
        <option value="disetujui" <?= $statusFilter === 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
        <option value="dipesan" <?= $statusFilter === 'dipesan' ? 'selected' : '' ?>>Sudah Dipesan (PO)</option>
        <option value="ditolak" <?= $statusFilter === 'ditolak' ? 'selected' : '' ?>>Ditolak</option>
      </select>
    </div>
    <button type="submit" class="btn">Terapkan</button>
    <?php if ($statusFilter !== ''): ?>
      <a class="btn" href="permintaan.php">Reset</a>
    <?php endif; ?>
  </form>

  <?php if (!$requests): ?>
    <div class="empty-state">
      <p>Belum ada data permintaan barang pada filter ini.</p>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Tanggal</th>
            <th>Pembuat / Pemeriksa</th>
            <th>Rincian Barang</th>
            <th>Keterangan</th>
            <th>Status</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $req): ?>
            <?php $lines = $detailsByReq[(int) $req['id_request']] ?? []; ?>
            <tr>
              <td class="mono">#<?= e($req['id_request']) ?></td>
              <td><?= e($req['tanggal_request']) ?></td>
              <td>
                <div>Admin: <?= e($req['nama_admin']) ?></div>
                <div class="muted">Pemeriksa: <?= e($req['nama_pemeriksa'] ?: 'Belum diperiksa') ?></div>
              </td>
              <td>
                <ul style="margin:0; padding-left: 1.1rem;">
                  <?php foreach ($lines as $line): ?>
                    <li>
                      <span class="mono"><?= e($line['kode_barang']) ?></span> <?= e($line['nama_barang']) ?>:
                      <strong><?= e($line['jumlah_diminta']) ?> <?= e($line['satuan']) ?></strong>
                      <span class="muted">(stok kini <?= e($line['stok']) ?>)</span>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </td>
              <td><?= e($req['keterangan'] ?: '-') ?></td>
              <td><?= req_status_badge($req['status']) ?></td>
              <td>
                <div class="actions-row">
                  <?php if ($user['role'] === 'kepala_gudang' && $req['status'] === 'menunggu'): ?>
                    <form method="post" action="../backend/transaksi/permintaan.php" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="review">
                      <input type="hidden" name="id_request" value="<?= e($req['id_request']) ?>">
                      <input type="hidden" name="decision" value="disetujui">
                      <button type="submit" class="btn btn-sm btn-primary">Setujui</button>
                    </form>
                    <form method="post" action="../backend/transaksi/permintaan.php" data-confirm="Tolak permintaan barang ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="review">
                      <input type="hidden" name="id_request" value="<?= e($req['id_request']) ?>">
                      <input type="hidden" name="decision" value="ditolak">
                      <button type="submit" class="btn btn-sm btn-danger">Tolak</button>
                    </form>
                  <?php elseif ($user['role'] === 'admin' && $req['status'] === 'disetujui'): ?>
                    <a class="btn btn-sm btn-primary" href="pemesanan.php?from_request=<?= e($req['id_request']) ?>">Buat Surat Pesanan</a>
                  <?php elseif ($user['role'] === 'admin' && $req['status'] === 'menunggu'): ?>
                    <form method="post" action="../backend/transaksi/permintaan.php" data-confirm="Hapus permintaan menunggu ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id_request" value="<?= e($req['id_request']) ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  <?php else: ?>
                    <span class="muted">Tidak ada aksi</span>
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
