<?php
/**
 * Shared page shell: <head>, collapsible sidebar, sticky top navigation, footer scripts.
 */
declare(strict_types=1);

function nav_items(): array
{
    return [
        'Overview' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'speedometer2', 'url' => 'dashboard.php', 'perm' => null],
        ],
        'Programs' => [
            ['key' => 'beneficiaries', 'label' => 'Beneficiaries', 'icon' => 'people', 'url' => 'modules/beneficiaries/index.php', 'perm' => 'beneficiaries'],
            ['key' => 'households', 'label' => 'Households', 'icon' => 'house-heart', 'url' => 'modules/beneficiaries/households.php', 'perm' => 'beneficiaries'],
            ['key' => 'projects', 'label' => 'Projects', 'icon' => 'kanban', 'url' => 'modules/projects/index.php', 'perm' => 'projects'],
            ['key' => 'events', 'label' => 'Events', 'icon' => 'calendar-event', 'url' => 'modules/events/index.php', 'perm' => 'events'],
            ['key' => 'emergencies', 'label' => 'Emergency Response', 'icon' => 'exclamation-triangle', 'url' => 'modules/emergencies/index.php', 'perm' => 'emergencies'],
        ],
        'Fundraising' => [
            ['key' => 'campaigns', 'label' => 'Campaigns', 'icon' => 'megaphone', 'url' => 'modules/campaigns/index.php', 'perm' => 'campaigns'],
            ['key' => 'donations', 'label' => 'Donations', 'icon' => 'cash-coin', 'url' => 'modules/donations/index.php', 'perm' => 'donations'],
            ['key' => 'donors', 'label' => 'Donors', 'icon' => 'person-heart', 'url' => 'modules/donations/donors.php', 'perm' => 'donors'],
            ['key' => 'categories', 'label' => 'Donation Categories', 'icon' => 'tags', 'url' => 'modules/donations/categories.php', 'perm' => 'donors'],
        ],
        'Operations' => [
            ['key' => 'volunteers', 'label' => 'Volunteers', 'icon' => 'person-raised-hand', 'url' => 'modules/volunteers/index.php', 'perm' => 'volunteers'],
            ['key' => 'inventory', 'label' => 'Inventory', 'icon' => 'box-seam', 'url' => 'modules/inventory/index.php', 'perm' => 'inventory'],
            ['key' => 'movements', 'label' => 'Stock Movements', 'icon' => 'arrow-left-right', 'url' => 'modules/inventory/movements.php', 'perm' => 'inventory'],
            ['key' => 'warehouses', 'label' => 'Warehouses', 'icon' => 'building', 'url' => 'modules/inventory/warehouses.php', 'perm' => 'inventory'],
        ],
        'Insights' => [
            ['key' => 'reports', 'label' => 'Reports', 'icon' => 'bar-chart-line', 'url' => 'modules/reports/index.php', 'perm' => 'reports'],
            ['key' => 'notifications', 'label' => 'Notifications', 'icon' => 'bell', 'url' => 'modules/notifications/index.php', 'perm' => null],
        ],
        'Administration' => [
            ['key' => 'users', 'label' => 'Users', 'icon' => 'person-gear', 'url' => 'admin/users.php', 'perm' => 'users'],
            ['key' => 'permissions', 'label' => 'Roles & Permissions', 'icon' => 'shield-check', 'url' => 'admin/permissions.php', 'perm' => 'settings'],
            ['key' => 'settings', 'label' => 'Settings', 'icon' => 'gear', 'url' => 'admin/settings.php', 'perm' => 'settings'],
            ['key' => 'audit', 'label' => 'Audit Logs', 'icon' => 'journal-text', 'url' => 'admin/audit.php', 'perm' => 'audit'],
            ['key' => 'logins', 'label' => 'Login History', 'icon' => 'clock-history', 'url' => 'admin/logins.php', 'perm' => 'audit'],
        ],
    ];
}

function avatar_html(array $u, string $cls = ''): string
{
    if (!empty($u['avatar'])) {
        return '<img class="avatar ' . e($cls) . '" src="' . e(url('uploads/' . $u['avatar'])) . '" alt="" loading="lazy">';
    }
    return '<span class="avatar avatar-initials ' . e($cls) . '">' . e(initials((string) $u['name'])) . '</span>';
}

/**
 * Opens the page. Options: title, active (nav key), subtitle, actions (HTML), crumbs [[label, url?]...]
 */
function page_start(array $o = []): void
{
    $user   = current_user();
    $title  = (string) ($o['title'] ?? 'Page');
    $active = (string) ($o['active'] ?? '');
    $flash  = take_flash();
    $org    = org_name();
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · HUMANITARIAN360</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="base-url" content="<?= e(url('')) ?>">
<meta name="currency" content="<?= e(setting('currency_symbol', 'Rs.')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/theme.css')) ?>">
<script src="<?= e(asset('js/boot.js')) ?>"></script>
</head>
<body>
<?php if ($user): ?>
<div class="app-shell">
  <aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
      <a href="<?= e(url('dashboard.php')) ?>" class="brand-link">
        <img src="<?= e(asset('images/logo-mark.svg')) ?>" alt="" width="34" height="34">
        <span class="brand-text"><strong>HUMANITARIAN</strong><b>360</b></span>
      </a>
    </div>
    <nav class="sidebar-nav" id="sidebar-nav">
      <?php foreach (nav_items() as $group => $items):
          $visible = array_filter($items, fn($i) => $i['perm'] === null || can($i['perm'], 'view'));
          if (!$visible) { continue; } ?>
        <div class="nav-group"><div class="nav-group-title"><?= e($group) ?></div>
        <?php foreach ($visible as $i): ?>
          <a class="nav-link-item<?= $active === $i['key'] ? ' active' : '' ?>" href="<?= e(url($i['url'])) ?>" data-tip="<?= e($i['label']) ?>">
            <i class="bi bi-<?= e($i['icon']) ?>"></i><span><?= e($i['label']) ?></span>
            <?php if ($i['key'] === 'notifications'): ?><em class="nav-badge d-none" id="nav-notif-badge">0</em><?php endif; ?>
          </a>
        <?php endforeach; ?></div>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-user">
      <?= avatar_html($user) ?>
      <div class="su-meta"><div class="su-name"><?= e($user['name']) ?></div><div class="su-role"><?= e(ROLES[$user['role']] ?? $user['role']) ?></div></div>
      <a href="<?= e(url('logout.php')) ?>" class="su-logout" title="Sign out" data-confirm-logout><i class="bi bi-box-arrow-right"></i></a>
    </div>
  </aside>
  <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

  <div class="main-col">
    <header class="topbar">
      <button class="icon-btn" id="sidebar-toggle" type="button" aria-label="Toggle navigation"><i class="bi bi-list"></i></button>
      <div class="topbar-search" id="global-search">
        <i class="bi bi-search"></i>
        <input type="search" id="global-search-input" placeholder="Search beneficiaries, projects, donors…" autocomplete="off" aria-label="Global search">
        <div class="search-results d-none" id="global-search-results"></div>
      </div>
      <div class="topbar-actions">
        <div class="dropdown">
          <button class="icon-btn position-relative" id="notif-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" aria-expanded="false">
            <i class="bi bi-bell"></i><span class="dot-badge d-none" id="notif-count">0</span>
          </button>
          <div class="dropdown-menu dropdown-menu-end notif-menu p-0">
            <div class="notif-head"><strong>Notifications</strong><button class="btn btn-link btn-sm p-0" id="notif-readall" type="button">Mark all read</button></div>
            <div class="notif-list" id="notif-list"><div class="p-3 text-muted small">Loading…</div></div>
            <a class="notif-foot" href="<?= e(url('modules/notifications/index.php')) ?>">View all notifications</a>
          </div>
        </div>
        <div class="dropdown">
          <button class="user-chip" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <?= avatar_html($user, 'avatar-sm') ?>
            <span class="d-none d-md-inline"><?= e(explode(' ', (string) $user['name'])[0]) ?></span><i class="bi bi-chevron-down small d-none d-md-inline"></i>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <li class="dropdown-header"><?= e($user['email']) ?></li>
            <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person-circle me-2"></i>My profile</a></li>
            <li><a class="dropdown-item" href="<?= e(url('modules/notifications/index.php')) ?>"><i class="bi bi-bell me-2"></i>Notifications</a></li>
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item text-danger" href="<?= e(url('logout.php')) ?>" data-confirm-logout><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
          </ul>
        </div>
      </div>
    </header>
    <main class="content" id="main">
      <?php if (!empty($o['crumbs'])): ?>
        <nav class="crumbs" aria-label="breadcrumb"><?php foreach ($o['crumbs'] as $n => $c): ?><?php if ($n) echo '<i class="bi bi-chevron-right"></i>'; ?><?php if (!empty($c[1])): ?><a href="<?= e(url($c[1])) ?>"><?= e($c[0]) ?></a><?php else: ?><span><?= e($c[0]) ?></span><?php endif; ?><?php endforeach; ?></nav>
      <?php endif; ?>
      <?php if (!empty($o['title']) && empty($o['no_header'])): ?>
      <div class="page-head">
        <div><h1 class="page-title"><?= e($title) ?></h1><?php if (!empty($o['subtitle'])): ?><p class="page-sub"><?= e($o['subtitle']) ?></p><?php endif; ?></div>
        <?php if (!empty($o['actions'])): ?><div class="page-actions"><?= $o['actions'] /* trusted HTML built by callers */ ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
      <div class="page-body page-enter">
<?php else: ?>
<main>
<?php endif;
    if ($flash) {
        echo '<div id="flash-data" hidden data-type="' . e($flash[0]) . '" data-msg="' . e($flash[1]) . '"></div>';
    }
}

/** Closes the page. $scripts are paths relative to assets/ (e.g. 'js/crud.js'). */
function page_end(array $scripts = []): void
{
    ?>
      </div>
      <footer class="app-footer"><span>© <?= date('Y') ?> <?= e(org_name()) ?> · Powered by HUMANITARIAN360</span><span class="d-none d-sm-inline">v1.0</span></footer>
    </main>
  </div>
</div>
<div class="toast-stack" id="toast-stack" aria-live="polite" aria-atomic="true"></div>
<div class="modal fade" id="confirm-modal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
    <div class="modal-body text-center p-4">
      <div class="confirm-icon" id="confirm-icon"><i class="bi bi-exclamation-triangle"></i></div>
      <h5 class="mb-1" id="confirm-title">Are you sure?</h5>
      <p class="text-muted mb-4" id="confirm-text"></p>
      <div class="d-flex gap-2 justify-content-center">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger" id="confirm-ok">Confirm</button>
      </div>
    </div></div></div>
</div>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/fx.js')) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e(asset($s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Standalone (logged-out) page shell used by login, register and password pages. */
function auth_page_start(string $title): void
{
    $flash = take_flash();
    header('Content-Type: text/html; charset=utf-8');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · HUMANITARIAN360</title>
<meta name="base-url" content="<?= e(url('')) ?>">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
</head>
<body class="auth-body">
<div class="auth-wrap">
  <section class="auth-hero" id="auth-hero">
    <canvas id="auth-canvas" aria-hidden="true"></canvas>
    <div class="aurora a1"></div><div class="aurora a2"></div><div class="aurora a3"></div>
    <div class="auth-hero-inner">
      <div class="brand-link light reveal" style="--d:.05s"><span class="logo-pulse"><img src="<?= e(asset('images/logo-mark.svg')) ?>" alt="" width="46" height="46"></span><span class="brand-text"><strong>HUMANITARIAN</strong><b>360</b></span></div>
      <h2 class="hero-title reveal" style="--d:.18s">Every <span class="rotator" id="rotator" aria-live="polite"><span class="rot-word">response</span></span><br>counts. Every<br>life <span class="grad-text">matters.</span></h2>
      <p class="reveal" style="--d:.32s">One secure platform for beneficiaries, projects, donations, volunteers, inventory and emergency response.</p>
      <ul class="auth-points">
        <li class="reveal" style="--d:.44s"><i class="bi bi-shield-check"></i> Role-based access &amp; full audit trail</li>
        <li class="reveal" style="--d:.54s"><i class="bi bi-graph-up-arrow"></i> Live analytics for decision makers</li>
        <li class="reveal" style="--d:.64s"><i class="bi bi-box-seam"></i> Stock, distribution &amp; low-stock alerts</li>
      </ul>
    </div>
    <div class="glass-stack" id="glass-stack" aria-hidden="true">
      <div class="glass g1"><div class="g-ico"><i class="bi bi-people-fill"></i></div><div><small>Lives supported</small><b data-count-to="18420">0</b></div></div>
      <div class="glass g2"><div class="g-ico t"><i class="bi bi-droplet-half"></i></div><div><small>Water projects</small><b data-count-to="64">0</b><svg class="spark" viewBox="0 0 80 24"><polyline points="0,20 12,16 24,18 36,10 48,12 60,5 80,2"/></svg></div></div>
      <div class="glass g3"><div class="g-ico a"><i class="bi bi-heart-pulse-fill"></i></div><div><small>Emergencies answered</small><b data-count-to="127">0</b></div></div>
    </div>
  </section>
  <section class="auth-panel">
    <div class="auth-card" id="auth-card"><div class="auth-blob b1"></div><div class="auth-blob b2"></div><div class="auth-card-in"><div class="mobile-brand"><img src="<?= e(asset('images/logo-mark.svg')) ?>" alt="" width="34" height="34"><span>HUMANITARIAN360</span></div>
      <?php if ($flash): ?><div class="alert alert-<?= e($flash[0] === 'error' ? 'danger' : $flash[0]) ?> py-2"><?= e($flash[1]) ?></div><?php endif; ?>
<?php
}

function auth_page_end(): void
{
    ?>
    </div></div>
    <p class="auth-foot">© <?= date('Y') ?> HUMANITARIAN360</p>
  </section>
</div>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/auth.js')) ?>"></script>
</body>
</html>
<?php
}
