<?php
// ─── Shared public header ────────────────────────────────────────────────────
if (!defined('BASE_URL')) require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../lang/loader.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$currentLang = lang();
// Build lang-switch URL helper
function langUrl(string $code): string {
    $q = $_GET;
    $q['lang'] = $code;
    return '?' . http_build_query($q);
}
?>
<!DOCTYPE html>
<html lang="<?= $currentLang === 'am' ? 'am' : ($currentLang === 'orm' ? 'om' : 'en') ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="<?= $metaDescription ?? 'Find your perfect rental home in Jimma, Ethiopia. Search houses by area, price, and rooms.' ?>">
  <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' – RentEthio' : 'RentEthio – Smart House Rental in Jimma' ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>🏠</text></svg>">
</head>
<body data-base-url="<?= BASE_URL ?>">

<!-- ── Sidebar Overlay ─── -->
<div class="sidebar-overlay" id="publicOverlay"></div>

<!-- ── Sidebar Drawer ─── -->
<aside class="public-sidebar" id="publicSidebar">
  <div class="public-sidebar-header">
    <a href="<?= BASE_URL ?>/" class="nav-logo">
      <div class="logo-icon">🏠</div>
      Rent<span>Ethio</span>
    </a>
    <button class="public-sidebar-close" id="publicSidebarClose" aria-label="Close menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
    </button>
  </div>

  <nav class="public-sidebar-nav">
    <a href="<?= BASE_URL ?>/" class="public-sidebar-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
      <span class="sidebar-link-icon">🏠</span>
      <?= t('nav_home') ?>
    </a>
    <a href="<?= BASE_URL ?>/houses.php" class="public-sidebar-link <?= $currentPage === 'houses.php' ? 'active' : '' ?>">
      <span class="sidebar-link-icon">🏘️</span>
      <?= t('nav_houses') ?>
    </a>
    <a href="#how-it-works" class="public-sidebar-link" id="sidebarHowLink">
      <span class="sidebar-link-icon">💡</span>
      <?= t('nav_how') ?>
    </a>

    <div class="public-sidebar-divider"></div>

    <!-- Language Switcher -->
    <div class="public-sidebar-section-label">Language</div>
    <a href="<?= langUrl('en') ?>" class="public-sidebar-link lang-link <?= $currentLang === 'en' ? 'active' : '' ?>">
      <span class="sidebar-link-icon">🇬🇧</span> English
    </a>
    <a href="<?= langUrl('am') ?>" class="public-sidebar-link lang-link <?= $currentLang === 'am' ? 'active' : '' ?>">
      <span class="sidebar-link-icon">🇪🇹</span> አማርኛ
    </a>
    <a href="<?= langUrl('orm') ?>" class="public-sidebar-link lang-link <?= $currentLang === 'orm' ? 'active' : '' ?>">
      <span class="sidebar-link-icon">🟢</span> Afan Oromo
    </a>
  </nav>

  <div class="public-sidebar-footer">
    <p>© <?= date('Y') ?> RentEthio</p>
  </div>
</aside>

<nav class="navbar" id="navbar">
  <div class="container nav-inner">
    <a href="<?= BASE_URL ?>/" class="nav-logo">
      <div class="logo-icon">🏠</div>
      Rent<span>Ethio</span>
    </a>

    <!-- Desktop nav links (hidden on mobile) -->
    <ul class="nav-links-desktop" id="navLinksDesktop">
      <li><a href="<?= BASE_URL ?>/"  class="<?= $currentPage === 'index.php'  ? 'active' : '' ?>"><?= t('nav_home') ?></a></li>
      <li><a href="<?= BASE_URL ?>/houses.php" class="<?= $currentPage === 'houses.php' ? 'active' : '' ?>"><?= t('nav_houses') ?></a></li>
      <li><a href="#how-it-works"><?= t('nav_how') ?></a></li>

      <!-- Language Switcher (desktop) -->
      <li class="lang-switcher" id="langSwitcher">
        <button class="lang-toggle" id="langToggle" aria-expanded="false" aria-haspopup="true">
          🌐
          <?= $currentLang === 'am' ? 'አማርኛ' : ($currentLang === 'orm' ? 'ORM' : 'EN') ?>
          <svg class="lang-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <div class="lang-dropdown" id="langDropdown" role="menu">
          <a href="<?= langUrl('en') ?>"  class="lang-option <?= $currentLang === 'en'  ? 'active' : '' ?>" role="menuitem">🇬🇧 English</a>
          <a href="<?= langUrl('am') ?>"  class="lang-option <?= $currentLang === 'am'  ? 'active' : '' ?>" role="menuitem">🇪🇹 አማርኛ</a>
          <a href="<?= langUrl('orm') ?>" class="lang-option <?= $currentLang === 'orm' ? 'active' : '' ?>" role="menuitem">🟢 Afan Oromo</a>
        </div>
      </li>
    </ul>

    <!-- Hamburger menu button (visible on mobile, hidden on desktop) -->
    <button class="hamburger" id="hamburger" aria-label="Toggle menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

