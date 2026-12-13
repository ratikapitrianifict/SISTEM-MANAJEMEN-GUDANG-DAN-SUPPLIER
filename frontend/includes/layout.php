<?php
declare(strict_types=1);

function nav_icon(string $name): string
{
    $attrs = 'viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"';
    return match ($name) {
        'home' => "<svg {$attrs}><path d=\"M2.5 7.5 8 2.5l5.5 5v6H10V9.5H6v4H2.5z\"/></svg>",
        'items' => "<svg {$attrs}><path d=\"M2.5 5.2 8 2.5l5.5 2.7v5.6L8 13.5l-5.5-2.7z\"/><path d=\"M2.5 5.2 8 8l5.5-2.8M8 8v5.5\"/></svg>",
        'categories' => "<svg {$attrs}><path d=\"M2.5 3.5h4.5l1.2 1.5h5.3v7.5h-11z\"/></svg>",
        'suppliers' => "<svg {$attrs}><path d=\"M2 4h8v6.5H2zM10 6h2.5l1.5 2v2.5H10z\"/><circle cx=\"4.5\" cy=\"12\" r=\"1.3\"/><circle cx=\"11.8\" cy=\"12\" r=\"1.3\"/></svg>",
        'requests' => "<svg {$attrs}><path d=\"M4.5 3h7v10h-7z\"/><path d=\"M6 6h4M6 8.5h4M6 11h2.5\"/></svg>",
        'po' => "<svg {$attrs}><path d=\"M3.5 2.5h6l3 3v8h-9z\"/><path d=\"M9.5 2.5v3h3M5.5 8h5M5.5 10.5h3.5\"/></svg>",
        'receipts' => "<svg {$attrs}><path d=\"M3 10.5v2.5h10v-2.5M8 2.5v7.5M5.2 7.2 8 10l2.8-2.8\"/></svg>",
        'transactions' => "<svg {$attrs}><path d=\"M3 5.5h9M9.5 3 12 5.5 9.5 8M13 10.5H4M6.5 8 4 10.5 6.5 13\"/></svg>",
        'reports' => "<svg {$attrs}><path d=\"M2.5 13.5h11M4.5 13.5V9M8 13.5V5M11.5 13.5V7\"/></svg>",
        'users' => "<svg {$attrs}><circle cx=\"8\" cy=\"5.5\" r=\"2.3\"/><path d=\"M3.5 13.2a4.5 4.5 0 0 1 9 0\"/></svg>",
        'ops' => "<svg {$attrs}><rect x=\"2.5\" y=\"2.5\" width=\"4.5\" height=\"4.5\" rx=\"1.2\"/><rect x=\"9\" y=\"2.5\" width=\"4.5\" height=\"4.5\" rx=\"1.2\"/><rect x=\"2.5\" y=\"9\" width=\"4.5\" height=\"4.5\" rx=\"1.2\"/><rect x=\"9\" y=\"9\" width=\"4.5\" height=\"4.5\" rx=\"1.2\"/></svg>",
        'procure' => "<svg {$attrs}><path d=\"M3 3.5h10v9H3z\"/><path d=\"M5.5 6.5h5M5.5 9.5h3.5\"/></svg>",
        'master' => "<svg {$attrs}><circle cx=\"8\" cy=\"8\" r=\"2.2\"/><path d=\"M8 2.5v1.5M8 12v1.5M2.5 8H4M12 8h1.5M4.1 4.1l1.1 1.1M10.8 10.8l1.1 1.1M11.9 4.1l-1.1 1.1M5.2 10.8l-1.1 1.1\"/></svg>",
        'logout' => "<svg {$attrs}><path d=\"M6.5 3H3.5v10h3M10.5 5.5 13 8l-2.5 2.5M13 8H6.5\"/></svg>",
        'sidebar' => "<svg {$attrs}><rect x=\"2.5\" y=\"3\" width=\"11\" height=\"10\" rx=\"2\"/><path d=\"M6 3v10\"/></svg>",
        default => '',
    };
}

function nav_groups_for_role(string $role): array
{
    $groups = [
        'Operasional' => [
            'icon' => 'ops',
            'items' => [
                ['href' => 'dashboard.php', 'label' => 'Beranda', 'icon' => 'home', 'roles' => ['admin', 'kepala_gudang', 'direktur']],
                ['href' => 'barang.php', 'label' => 'Data Barang', 'icon' => 'items', 'roles' => ['admin', 'kepala_gudang', 'direktur']],
                ['href' => 'kartu_stok.php', 'label' => 'Transaksi & Kartu Stok', 'icon' => 'transactions', 'roles' => ['admin', 'kepala_gudang']],
            ],
        ],
        'Pengadaan' => [
            'icon' => 'procure',
            'items' => [
                ['href' => 'permintaan.php', 'label' => 'Permintaan Barang', 'icon' => 'requests', 'roles' => ['admin', 'kepala_gudang', 'direktur']],
                ['href' => 'pemesanan.php', 'label' => 'Surat Pesanan (PO)', 'icon' => 'po', 'roles' => ['admin', 'direktur']],
                ['href' => 'penerimaan.php', 'label' => 'Penerimaan Barang', 'icon' => 'receipts', 'roles' => ['admin', 'kepala_gudang']],
                ['href' => 'laporan.php', 'label' => 'Laporan & Grafik', 'icon' => 'reports', 'roles' => ['admin', 'kepala_gudang', 'direktur']],
            ],
        ],
        'Master & Akun' => [
            'icon' => 'master',
            'items' => [
                ['href' => 'kategori.php', 'label' => 'Kategori', 'icon' => 'categories', 'roles' => ['admin']],
                ['href' => 'supplier.php', 'label' => 'Supplier', 'icon' => 'suppliers', 'roles' => ['admin']],
                ['href' => 'users.php', 'label' => 'Pengguna', 'icon' => 'users', 'roles' => ['admin']],
            ],
        ],
    ];

    $result = [];
    foreach ($groups as $groupLabel => $group) {
        $filtered = array_values(array_filter(
            $group['items'],
            static fn(array $item): bool => in_array($role, $item['roles'], true)
        ));
        if ($filtered) {
            $result[$groupLabel] = ['icon' => $group['icon'], 'items' => $filtered];
        }
    }
    return $result;
}

function render_toast(?array $flash): void
{
    if (!$flash) {
        return;
    }
    $type = (string) ($flash['type'] ?? 'success');
    $isUrgent = in_array($type, ['error', 'out'], true);
    ?>
    <div class="toast-stack no-print" data-toast-stack>
      <div class="toast toast-<?= e($type) ?>" data-toast role="<?= $isUrgent ? 'alert' : 'status' ?>">
        <span class="toast-msg"><?= e($flash['message']) ?></span>
        <button type="button" class="toast-close" data-toast-close aria-label="Tutup notifikasi">×</button>
      </div>
    </div>
    <?php
}

function render_header(string $title, string $activePage = ''): void
{
    $user = current_user();
    $flash = take_flash();
    $initial = $user ? strtoupper(mb_substr($user['nama'], 0, 1)) : 'G';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> | WMS Inventory</title>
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
  <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
  <?php render_toast($flash); ?>
  <?php if ($user): ?>
  <div class="app-shell is-sidebar-simple" data-app-shell>
    <aside id="main-nav" class="sidebar" data-main-nav aria-label="Navigasi utama">
      <div class="sidebar-top">
        <div class="sidebar-head">
          <a class="brand" href="dashboard.php" title="Beranda WMS Inventory" aria-label="Beranda WMS Inventory">
            <span class="brand-mark" aria-hidden="true">
              <img class="brand-logo-light" src="assets/images/logo.png" alt="" width="30" height="30">
              <img class="brand-logo-dark" src="assets/images/logo-dark.png" alt="" width="30" height="30">
            </span>
            <span class="brand-text">WMS Inventory</span>
          </a>
          <button type="button" class="sidebar-toggle" data-sidebar-toggle aria-expanded="false" aria-label="Ubah ukuran sidebar" title="Perlebar atau ringkas sidebar">
            <?= nav_icon('sidebar') ?>
          </button>
        </div>

        <nav aria-label="Menu gudang">
          <?php foreach (nav_groups_for_role($user['role']) as $groupLabel => $group): ?>
            <?php
            $hasActive = false;
            foreach ($group['items'] as $it) {
                if ($activePage === $it['href']) {
                    $hasActive = true;
                    break;
                }
            }
            ?>
            <div class="nav-group" data-nav-group="<?= e($groupLabel) ?>" data-open="true">
              <button
                type="button"
                class="nav-group-btn<?= $hasActive ? ' has-active' : '' ?>"
                data-group-btn
                aria-expanded="true"
                title="<?= e($groupLabel) ?>"
              >
                <span class="nav-group-title">
                  <?= nav_icon($group['icon']) ?>
                  <span class="nav-group-label"><?= e($groupLabel) ?></span>
                </span>
                <span class="nav-chevron" aria-hidden="true">−</span>
              </button>
              <ul class="nav-list">
                <?php foreach ($group['items'] as $item): ?>
                  <?php $isActive = ($activePage === $item['href']); ?>
                  <li>
                    <a
                      class="nav-link<?= $isActive ? ' is-active' : '' ?>"
                      href="<?= e($item['href']) ?>"
                      <?= $isActive ? 'aria-current="page"' : '' ?>
                    >
                      <?= nav_icon($item['icon']) ?>
                      <span><?= e($item['label']) ?></span>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            </div>
          <?php endforeach; ?>
        </nav>
      </div>

      <div class="sidebar-foot">
        <div class="user-chip" title="<?= e($user['nama']) ?> (<?= e(role_label($user['role'])) ?>)">
          <span class="user-avatar" aria-hidden="true"><?= e($initial) ?></span>
          <div class="user-meta">
            <div class="user-name"><?= e($user['nama']) ?></div>
            <div class="user-role"><?= e(role_label($user['role'])) ?></div>
          </div>
        </div>
        <form method="post" action="../backend/auth/logout.php" style="margin:0;">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <button type="submit" class="btn btn-sm logout-btn" aria-label="Keluar" title="Keluar">
            <?= nav_icon('logout') ?>
            <span class="logout-label">Keluar</span>
          </button>
        </form>
      </div>
    </aside>

    <div class="workspace">
      <div class="workspace-bar-wrap">
        <header class="workspace-bar">
          <div class="workspace-bar-left">
            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="main-nav">
              Menu
            </button>
            <span class="crumb">WMS Inventory / <strong><?= e($title) ?></strong></span>
          </div>
          <div class="workspace-actions">
            <form class="quick-search" method="get" action="barang.php" role="search" data-no-loading="true">
              <label for="quick_q" class="skip-link">Cari barang</label>
              <input id="quick_q" name="q" type="text" placeholder="Cari kode atau nama barang" aria-label="Cari kode atau nama barang">
              <button type="submit" class="btn btn-sm" data-no-loading="true">Cari</button>
            </form>
            <button type="button" class="btn btn-sm theme-toggle" data-theme-toggle aria-pressed="false" aria-label="Aktifkan Mode Gelap" title="Mode Gelap">
              <svg data-theme-icon="moon" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M13.2 9.8A5.5 5.5 0 0 1 6.2 2.8a5.5 5.5 0 1 0 7 7z"/>
              </svg>
              <svg data-theme-icon="sun" width="16" height="16" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="8" cy="8" r="2.8"/>
                <path d="M8 2v1.3M8 12.7V14M2 8h1.3M12.7 8H14M3.8 3.8l.9.9M11.3 11.3l.9.9M12.2 3.8l-.9.9M4.7 11.3l-.9.9"/>
              </svg>
            </button>
          </div>
        </header>
      </div>
      <main id="main-content" class="container page-main">
  <?php else: ?>
  <main id="main-content" class="container page-main">
  <?php endif;
}

function render_footer(): void
{
    $user = current_user();
    ?>
      </main>
      <footer class="site-footer">
        <div class="container">
          Sistem Informasi Manajemen Gudang dan Supplier (`db_manajemen_gudang`)
        </div>
      </footer>
    <?php if ($user): ?>
    </div>
  </div>
    <?php endif; ?>
</body>
</html>
<?php
}
