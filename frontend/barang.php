<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/charts.php';

$user = require_auth();
$canEdit = ($user['role'] === 'admin');
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category'] ?? 0);
$lowOnly = (($_GET['low_stock'] ?? '') === '1');
$editId = $canEdit ? (int) ($_GET['edit'] ?? 0) : 0;

$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM items WHERE id_item = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch() ?: null;
}

$categories = $pdo->query('SELECT id_category, nama_kategori FROM categories ORDER BY nama_kategori ASC')->fetchAll();

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(i.kode_barang LIKE ? OR i.nama_barang LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($catFilter > 0) {
    $where[] = 'i.id_category = ?';
    $params[] = $catFilter;
}
if ($lowOnly) {
    $where[] = 'i.stok <= i.stok_minimum';
}

$sql = 'SELECT i.*, c.nama_kategori
        FROM items i
        JOIN categories c ON c.id_category = i.id_category';
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY i.kode_barang ASC';

$st = $pdo->prepare($sql);
$st->execute($params);
$items = $st->fetchAll();

render_header('Data Barang', 'barang.php');
?>
<div class="page-head">
  <div>
    <h1>Data Barang &amp; Pengecekan Stok</h1>
    <p class="page-desc">
      <?= $canEdit ? 'Kelola master barang, kategori, satuan, stok awal, dan batas stok minimum.' : 'Pantau persediaan barang dan status batas stok minimum.' ?>
    </p>
  </div>
  <?php if ($user['role'] === 'admin' && !$categories): ?>
    <a class="btn btn-primary" href="kategori.php">Buat Kategori Dulu</a>
  <?php endif; ?>
</div>

<div class="<?= $canEdit ? 'grid-split' : '' ?>">
  <?php if ($canEdit): ?>
    <section class="panel" aria-labelledby="form-item-title">
      <h2 id="form-item-title"><?= $editRow ? 'Ubah Data Barang' : 'Tambah Barang Baru' ?></h2>
      <?php if (!$categories): ?>
        <div class="empty-state">
          <p>Belum ada kategori. Tambahkan kategori terlebih dahulu sebelum menambah barang.</p>
          <a class="btn btn-sm btn-primary" href="kategori.php">Buka Data Kategori</a>
        </div>
      <?php else: ?>
        <form method="post" action="../backend/barang/<?= $editRow ? 'edit.php' : 'tambah.php' ?>">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="id_item" value="<?= e($editRow['id_item'] ?? 0) ?>">

          <div class="field">
            <label for="kode_barang">Kode Barang</label>
            <input id="kode_barang" name="kode_barang" type="text" required maxlength="30" placeholder="Contoh: BRG-007" value="<?= e($editRow['kode_barang'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="nama_barang">Nama Barang</label>
            <input id="nama_barang" name="nama_barang" type="text" required maxlength="100" value="<?= e($editRow['nama_barang'] ?? '') ?>">
          </div>
          <div class="field">
            <label for="id_category">Kategori</label>
            <select id="id_category" name="id_category" required>
              <option value="">Pilih kategori</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['id_category']) ?>" <?= ((int) ($editRow['id_category'] ?? 0) === (int) $cat['id_category']) ? 'selected' : '' ?>>
                  <?= e($cat['nama_kategori']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="satuan">Satuan</label>
            <input id="satuan" name="satuan" type="text" required maxlength="30" placeholder="pcs, roll, dus, unit" value="<?= e($editRow['satuan'] ?? '') ?>">
          </div>
          <div class="form-grid" style="margin-bottom: var(--space-3);">
            <div class="field">
              <label for="stok">Stok Saat Ini</label>
              <input id="stok" name="stok" type="number" min="0" required value="<?= e($editRow['stok'] ?? 0) ?>">
            </div>
            <div class="field">
              <label for="stok_minimum">Stok Minimum</label>
              <input id="stok_minimum" name="stok_minimum" type="number" min="0" required value="<?= e($editRow['stok_minimum'] ?? 5) ?>">
            </div>
          </div>

          <div class="actions-row">
            <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : 'Tambah Barang' ?></button>
            <?php if ($editRow): ?>
              <a class="btn" href="barang.php">Batal</a>
            <?php endif; ?>
          </div>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="list-item-title">
    <div class="panel-head">
      <h2 id="list-item-title">Daftar Persediaan Barang (<?= e(count($items)) ?>)</h2>
      <?php if ($user['role'] === 'admin'): ?>
        <a class="btn btn-sm" href="permintaan.php?prefill=low_stock">Buat Permintaan dari Stok Menipis</a>
      <?php endif; ?>
    </div>

    <form class="filter-bar" method="get" action="barang.php">
      <div class="field">
        <label for="q">Cari kode atau nama</label>
        <input id="q" name="q" type="text" placeholder="Contoh: BRG-001 atau Kardus" value="<?= e($q) ?>">
      </div>
      <div class="field">
        <label for="filter_category">Kategori</label>
        <select id="filter_category" name="category">
          <option value="0">Semua kategori</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['id_category']) ?>" <?= $catFilter === (int) $cat['id_category'] ? 'selected' : '' ?>>
              <?= e($cat['nama_kategori']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field" style="flex: 0 0 auto; min-width: auto;">
        <label for="low_stock" style="display:flex; align-items:center; gap:var(--space-2); min-height:44px;">
          <input id="low_stock" name="low_stock" type="checkbox" value="1" <?= $lowOnly ? 'checked' : '' ?>>
          <span>Hanya stok menipis</span>
        </label>
      </div>
      <button type="submit" class="btn">Terapkan</button>
      <?php if ($q !== '' || $catFilter > 0 || $lowOnly): ?>
        <a class="btn" href="barang.php">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (!$items): ?>
      <div class="empty-state">
        <p>Tidak ada data barang yang sesuai filter saat ini.</p>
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
              <th class="num">Stok</th>
              <th class="num">Min</th>
              <th>Status</th>
              <?php if ($canEdit): ?>
                <th>Aksi</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <?php $isLow = ((int) $item['stok'] <= (int) $item['stok_minimum']); ?>
              <tr>
                <td class="mono"><?= e($item['kode_barang']) ?></td>
                <td><strong><?= e($item['nama_barang']) ?></strong></td>
                <td><?= e($item['nama_kategori']) ?></td>
                <td><?= e($item['satuan']) ?></td>
                <td class="num">
                  <span class="seg-meter">
                    <?= render_segmented_pills((int) $item['stok'], max(1, (int) $item['stok_minimum'] * 2), $isLow) ?>
                    <span><?= e($item['stok']) ?></span>
                  </span>
                </td>
                <td class="num"><?= e($item['stok_minimum']) ?></td>
                <td>
                  <?php if ($isLow): ?>
                    <span class="status-label status-warn">Menipis</span>
                  <?php else: ?>
                    <span class="status-label status-safe">Aman</span>
                  <?php endif; ?>
                </td>
                <?php if ($canEdit): ?>
                  <td>
                    <div class="actions-row">
                      <a class="btn btn-sm" href="barang.php?edit=<?= e($item['id_item']) ?>">Ubah</a>
                      <form method="post" action="../backend/barang/hapus.php" data-confirm="Hapus barang ini?" style="margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="id_item" value="<?= e($item['id_item']) ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                      </form>
                    </div>
                  </td>
                <?php endif; ?>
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
