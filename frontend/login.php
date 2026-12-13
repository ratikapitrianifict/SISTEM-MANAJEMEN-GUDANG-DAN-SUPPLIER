<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/layout.php';

if (current_user()) {
    redirect('dashboard.php');
}

$flash = take_flash();
$usernameValue = (string) ($_SESSION['old_username'] ?? '');
unset($_SESSION['old_username']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | WMS Inventory</title>
  <link rel="icon" type="image/png" href="assets/images/logo.png">
  <script>
    (() => {
      try {
        const m = localStorage.getItem('wms_theme_mode');
        if (m === 'dark' || m === 'light') document.documentElement.dataset.mode = m;
      } catch (_) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/script.js" defer></script>
</head>
<body>
  <?php render_toast($flash); ?>
  <main class="login-wrap">
    <section class="login-box" aria-labelledby="login-heading">
      <div class="brand" style="padding: 0; margin-bottom: var(--space-3);">
        <span class="brand-mark" aria-hidden="true">
          <img class="brand-logo-light" src="assets/images/logo.png" alt="" width="30" height="30">
          <img class="brand-logo-dark" src="assets/images/logo-dark.png" alt="" width="30" height="30">
        </span>
        <h1 id="login-heading" style="margin: 0;">WMS Inventory</h1>
      </div>
      <p class="page-desc" style="margin-bottom: var(--space-4);">Masuk dengan akun pengelola untuk mengakses persediaan dan pengadaan.</p>

      <form method="post" action="../backend/auth/login_process.php" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="username">Username</label>
          <input id="username" name="username" type="text" autocomplete="username" required value="<?= e($usernameValue) ?>">
        </div>
        <div class="field">
          <label for="password">Password</label>
          <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk ke Sistem</button>
      </form>

      <div style="margin-top: var(--space-4); padding-top: var(--space-3); border-top: 1px solid var(--color-border);">
        <p class="muted" style="margin: 0 0 var(--space-2); font-size: 0.875rem;">Akun demo (dari data awal):</p>
        <div class="actions-row">
          <button type="button" class="btn btn-sm" data-fill-login data-username="admin" data-password="admin123">Isi Admin</button>
          <button type="button" class="btn btn-sm" data-fill-login data-username="kepala" data-password="kepala123">Isi Kepala Gudang</button>
          <button type="button" class="btn btn-sm" data-fill-login data-username="direktur" data-password="direktur123">Isi Direktur</button>
        </div>
      </div>
    </section>
  </main>
</body>
</html>
