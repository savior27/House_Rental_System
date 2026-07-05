<?php
// Admin sidebar – requires $activePage to be set in the calling file
if (!defined('BASE_URL')) require_once __DIR__ . '/../../backend/config/db.php';

// Fetch counts for badges
$newRequests   = $pdo->query("SELECT COUNT(*) FROM rental_requests WHERE status='new'")->fetchColumn();
$pendingCharges= $pdo->query("SELECT COUNT(*) FROM service_charge WHERE status='pending'")->fetchColumn();

function sidebarLink(string $href, string $icon, string $label, string $page, string $activePage, int $count = 0): string {
  $active = $page === $activePage ? ' active' : '';
  $badge  = $count > 0 ? "<span class='badge-count'>{$count}</span>" : '';
  return "<a href='{$href}' class='{$active}'><span class='nav-icon'>{$icon}</span>{$label}{$badge}</a>";
}
$ap = $activePage ?? '';
?>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<aside class="sidebar" id="adminSidebar">
  <div class="sidebar-logo">
    <div class="logo-icon">🏠</div>
    Rent<span>Ethio</span>
    <button class="sidebar-close" id="sidebarClose" aria-label="Close sidebar">✕</button>
  </div>

  <div class="sidebar-admin-info">
    <div class="admin-avatar"><?= strtoupper(substr($_SESSION['admin_username'] ?? 'A', 0, 1)) ?></div>
    <div class="admin-info-text">
      <small>Logged in as</small>
      <strong><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></strong>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">Overview</div>
    <?= sidebarLink(BASE_URL.'/admin/dashboard.php',       '📊', 'Dashboard',        'dashboard',    $ap) ?>

    <div class="nav-section-label">Properties</div>
    <?= sidebarLink(BASE_URL.'/admin/houses.php',          '🏠', 'All Houses',       'houses',       $ap) ?>
    <?= sidebarLink(BASE_URL.'/admin/house-add.php',       '➕', 'Add House',        'house-add',    $ap) ?>

    <div class="nav-section-label">Requests</div>
    <?= sidebarLink(BASE_URL.'/admin/requests.php',        '📋', 'Rental Requests',  'requests',     $ap, (int)$newRequests) ?>
    <?= sidebarLink(BASE_URL.'/admin/service-charges.php', '💰', 'Service Charges',  'service',      $ap, (int)$pendingCharges) ?>

    <div class="nav-section-label">Site</div>
    <?= sidebarLink(BASE_URL.'/index.php',                 '🌐', 'View Website',     '',             $ap) ?>
    <?= sidebarLink(BASE_URL.'/admin/settings.php',        '⚙️',  'Settings',         'settings',     $ap) ?>
  </nav>

  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/admin/logout.php">
      <span class="nav-icon">🚪</span> Logout
    </a>
  </div>
</aside>
