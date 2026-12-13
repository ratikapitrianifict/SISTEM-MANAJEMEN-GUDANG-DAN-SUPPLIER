<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$user = require_role(['admin']);
$pdo = db();

$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM categories WHERE id_category = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch() ?: null;
}

$categories = $pdo->query(
    'SELECT c.id_category, c.nama_kategori, COUNT(i.id_item) AS jumlah_barang
     FROM categories c
     LEFT JOIN items i ON i.id_category = c.id_category
     GROUP BY c.id_category
     ORDER BY c.nama_kategori ASC'
)->fetchAll();

render_header('Data Kategori', 'kategori.php');
?>
<div class="page-head">
  <div>
    <h1>Data Kategori Barang</h1>
    <p class="page-desc">Pengelompokan jenis barang di gudang agar pencarian dan laporan stok terstruktur.</p>
  </div>
</div>

<div class="grid-split">
  <section class="panel" aria-labelledby="form-cat-title">
    <h2 id="form-cat-title"><?= $editRow ? 'Ubah Kategori' : 'Tambah Kategori' ?></h2>
    <form method="post" action="../backend/kategori/<?= $editRow ? 'edit.php' : 'tambah.php' ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id_category" value="<?= e($editRow['id_category'] ?? 0) ?>">

      <div class="field">
        <label for="nama_kategori">Nama Kategori</label>
        <input id="nama_kategori" name="nama_kategori" type="text" required maxlength="100" value="<?= e($editRow['nama_kategori'] ?? '') ?>">
      </div>

      <div class="actions-row">
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : 'Tambah Kategori' ?></button>
        <?php if ($editRow): ?>
          <a class="btn" href="kategori.php">Batal</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel" aria-labelledby="list-cat-title">
    <h2 id="list-cat-title">Daftar Kategori (<?= e(count($categories)) ?>)</h2>
    <?php if (!$categories): ?>
      <div class="empty-state">
        <p>Belum ada data kategori. Tambahkan kategori pertama melalui formulir di samping.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>ID</th>
              <th>Nama Kategori</th>
              <th class="num">Jumlah Barang</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr>
                <td class="mono"><?= e($cat['id_category']) ?></td>
                <td><?= e($cat['nama_kategori']) ?></td>
                <td class="num"><?= e($cat['jumlah_barang']) ?></td>
                <td>
                  <div class="actions-row">
                    <a class="btn btn-sm" href="kategori.php?edit=<?= e($cat['id_category']) ?>">Ubah</a>
                    <form method="post" action="../backend/kategori/hapus.php" data-confirm="Hapus kategori ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="id_category" value="<?= e($cat['id_category']) ?>">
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
