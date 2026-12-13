<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

$currentUser = require_role(['admin']);
$pdo = db();
$validRoles = ['admin', 'kepala_gudang', 'direktur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int) ($_POST['id_user'] ?? 0);
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $role = (string) ($_POST['role'] ?? 'admin');
        $password = (string) ($_POST['password'] ?? '');

        if ($nama === '' || $username === '' || !in_array($role, $validRoles, true)) {
            set_flash('error', 'Nama, username, dan peran wajib diisi dengan benar.');
            redirect('users.php' . ($id > 0 ? '?edit=' . $id : ''));
        }
        if ($id === 0 && strlen($password) < 6) {
            set_flash('error', 'Password pengguna baru minimal 6 karakter.');
            redirect('users.php');
        }
        if ($id > 0 && $password !== '' && strlen($password) < 6) {
            set_flash('error', 'Password baru minimal 6 karakter.');
            redirect('users.php?edit=' . $id);
        }

        $dup = $pdo->prepare('SELECT id_user FROM users WHERE username = ? AND id_user <> ?');
        $dup->execute([$username, $id]);
        if ($dup->fetch()) {
            set_flash('error', 'Username sudah digunakan akun lain.');
            redirect('users.php' . ($id > 0 ? '?edit=' . $id : ''));
        }

        if ($id > 0) {
            if ($password !== '') {
                $st = $pdo->prepare('UPDATE users SET nama = ?, username = ?, password = ?, role = ? WHERE id_user = ?');
                $st->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role, $id]);
            } else {
                $st = $pdo->prepare('UPDATE users SET nama = ?, username = ?, role = ? WHERE id_user = ?');
                $st->execute([$nama, $username, $role, $id]);
            }
            set_flash('success', 'Data pengguna berhasil diperbarui.');
        } else {
            $st = $pdo->prepare('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)');
            $st->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
            set_flash('success', 'Pengguna baru berhasil ditambahkan.');
        }
        redirect('users.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id_user'] ?? 0);
        if ($id === (int) $currentUser['id_user']) {
            set_flash('error', 'Tidak dapat menghapus akun yang sedang dipakai masuk.');
            redirect('users.php');
        }
        try {
            $del = $pdo->prepare('DELETE FROM users WHERE id_user = ?');
            $del->execute([$id]);
            set_flash('success', 'Pengguna berhasil dihapus.');
        } catch (PDOException) {
            set_flash('error', 'Pengguna tidak dapat dihapus karena sudah tercatat dalam riwayat transaksi.');
        }
        redirect('users.php');
    }
}

$editId = (int) ($_GET['edit'] ?? 0);
$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT id_user, nama, username, role FROM users WHERE id_user = ?');
    $st->execute([$editId]);
    $editRow = $st->fetch() ?: null;
}

$users = $pdo->query('SELECT id_user, nama, username, role, created_at FROM users ORDER BY id_user ASC')->fetchAll();

render_header('Data Pengguna', 'users.php');
?>
<div class="page-head">
  <div>
    <h1>Data Pengguna Sistem</h1>
    <p class="page-desc">Kelola akun dan hak akses peran Admin Gudang, Kepala Gudang, dan Direktur.</p>
  </div>
</div>

<div class="grid-split">
  <section class="panel" aria-labelledby="form-user-title">
    <h2 id="form-user-title"><?= $editRow ? 'Ubah Pengguna' : 'Tambah Pengguna' ?></h2>
    <form method="post" action="users.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id_user" value="<?= e($editRow['id_user'] ?? 0) ?>">

      <div class="field">
        <label for="nama">Nama Lengkap</label>
        <input id="nama" name="nama" type="text" required maxlength="100" value="<?= e($editRow['nama'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="username_input">Username</label>
        <input id="username_input" name="username" type="text" required maxlength="50" value="<?= e($editRow['username'] ?? '') ?>">
      </div>
      <div class="field">
        <label for="role">Peran</label>
        <select id="role" name="role" required>
          <?php foreach ($validRoles as $r): ?>
            <option value="<?= e($r) ?>" <?= (($editRow['role'] ?? 'admin') === $r) ? 'selected' : '' ?>>
              <?= e(role_label($r)) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="password_input"><?= $editRow ? 'Password Baru (kosongkan jika tidak diganti)' : 'Password' ?></label>
        <input id="password_input" name="password" type="password" <?= $editRow ? '' : 'required' ?> minlength="6">
      </div>

      <div class="actions-row">
        <button type="submit" class="btn btn-primary"><?= $editRow ? 'Simpan Perubahan' : 'Tambah Pengguna' ?></button>
        <?php if ($editRow): ?>
          <a class="btn" href="users.php">Batal</a>
        <?php endif; ?>
      </div>
    </form>
  </section>

  <section class="panel" aria-labelledby="list-user-title">
    <h2 id="list-user-title">Daftar Pengguna (<?= e(count($users)) ?>)</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Nama</th>
            <th>Username</th>
            <th>Peran</th>
            <th>Dibuat</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><?= e($u['nama']) ?></td>
              <td class="mono"><?= e($u['username']) ?></td>
              <td><span class="role-tag"><?= e(role_label($u['role'])) ?></span></td>
              <td><?= e(date('d/m/Y', strtotime($u['created_at']))) ?></td>
              <td>
                <div class="actions-row">
                  <a class="btn btn-sm" href="users.php?edit=<?= e($u['id_user']) ?>">Ubah</a>
                  <?php if ((int) $u['id_user'] !== (int) $currentUser['id_user']): ?>
                    <form method="post" action="users.php" data-confirm="Hapus pengguna ini?" style="margin:0;">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id_user" value="<?= e($u['id_user']) ?>">
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php
render_footer();
