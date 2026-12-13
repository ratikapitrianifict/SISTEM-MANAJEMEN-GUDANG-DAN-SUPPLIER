<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

$q = trim((string) ($_GET['q'] ?? ''));
$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM suppliers WHERE id_supplier = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch() ?: null;
}

if ($q !== '') {
    $st = $pdo->prepare(
        'SELECT s.*, COUNT(p.id_po) AS total_po
         FROM suppliers s
         LEFT JOIN purchase_orders p ON p.id_supplier = s.id_supplier
         WHERE s.nama_supplier LIKE ? OR s.alamat LIKE ? OR s.telepon LIKE ? OR s.email LIKE ?
         GROUP BY s.id_supplier
         ORDER BY s.nama_supplier ASC'
    );
    $like = '%' . $q . '%';
    $st->execute([$like, $like, $like, $like]);
    $suppliers = $st->fetchAll();
} else {
    $suppliers = $pdo->query(
        'SELECT s.*, COUNT(p.id_po) AS total_po
         FROM suppliers s
         LEFT JOIN purchase_orders p ON p.id_supplier = s.id_supplier
         GROUP BY s.id_supplier
         ORDER BY s.nama_supplier ASC'
    )->fetchAll();
}

render_header('Data Supplier', 'supplier.php');
?>
<div class="page-head">
  <div>
    <h1>Data Supplier</h1>
    <p class="page-desc">Kelola pemasok barang untuk penerbitan Surat Pesanan (PO).</p>
  </div>
</div>

<div class="grid-split">
  <section class="panel" aria-labelledby="form-sup-title">
    <h2 id="form-sup-title"><?= $editRow ? 'Ubah Supplier' : 'Tambah Supplier' ?></h2>
    <form method="post" action="../backend/supplier/<?= $editRow ? 'edit.php' : 'tambah.php' ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id_supplier" value="<?= e($editRow['id_supplier'] ?? 0) ?>">

      <div class="form-grid" style="margin-bottom: var(--space-4);">
        <div class="field">
          <label for="nama_supplier">Nama Supplier</label>
          <input id="nama_supplier" name="nama_supplier" type="text" required maxlength="100" value="<?= e($editRow['nama_supplier'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="telepon">Telepon</label>
          <input id="telepon" name="telepon" type="text" maxlength="20" value="<?= e($editRow['telepon'] ?? '') ?>">
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input id="email" name="email" type="email" maxlength="100" value="<?= e($editRow['email'] ?? '') ?>">
        </div>
      </div>
      <div class="field">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat"><?= e($editRow['alamat'] ?? '') ?></textarea>
      </div>

      <div class="actions-row">
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : 'Tambah Supplier' ?></button>
        <?php if ($editRow): ?>
          <a class="btn" href="supplier.php">Batal</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel" aria-labelledby="list-sup-title">
    <div class="panel-head">
      <h2 id="list-sup-title">Daftar Supplier (<?= e(count($suppliers)) ?>)</h2>
    </div>
    <form class="filter-bar" method="get" action="supplier.php">
      <div class="field">
        <label for="q">Cari supplier</label>
        <input id="q" name="q" type="text" placeholder="Nama, telepon, email, atau alamat" value="<?= e($q) ?>">
      </div>
      <button type="submit" class="btn">Cari</button>
      <?php if ($q !== ''): ?>
        <a class="btn" href="supplier.php">Reset</a>
      <?php endif; ?>
    </form>

    <?php if (!$suppliers): ?>
      <div class="empty-state">
        <p><?= $q !== '' ? 'Tidak ada supplier yang cocok dengan pencarian.' : 'Belum ada data supplier.' ?></p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama Supplier</th>
              <th>Kontak</th>
              <th>Alamat</th>
              <th class="num">Total PO</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($suppliers as $sup): ?>
              <tr>
                <td><strong><?= e($sup['nama_supplier']) ?></strong></td>
                <td>
                  <div><?= e($sup['telepon'] ?: '-') ?></div>
                  <div class="muted"><?= e($sup['email'] ?: '-') ?></div>
                </td>
                <td><?= e($sup['alamat'] ?: '-') ?></td>
                <td class="num"><?= e($sup['total_po']) ?></td>
                <td>
                  <div class="actions-row">
                    <a class="btn btn-sm" href="supplier.php?edit=<?= e($sup['id_supplier']) ?>">Ubah</a>
                    <form method="post" action="../backend/supplier/hapus.php" data-confirm="Hapus supplier ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id_supplier" value="<?= e($sup['id_supplier']) ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </div>
                </td>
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
