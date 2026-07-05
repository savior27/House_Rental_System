<?php
/**
 * Admin layout header — opens HTML shell through admin-content.
 * Required: $adminPageTitle
 * Optional: $adminPageSubtitle (HTML string), $topbarActions (HTML string)
 */
if (!defined('FRONTEND_URL')) require_once __DIR__ . '/../../backend/config/db.php';
$adminPageSubtitle = $adminPageSubtitle ?? '';
$topbarActions     = $topbarActions ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($adminPageTitle) ?> – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title">
          <h1><?= htmlspecialchars($adminPageTitle) ?></h1>
          <?php if ($adminPageSubtitle): ?><small><?= $adminPageSubtitle ?></small><?php endif; ?>
        </div>
      </div>
      <?php if ($topbarActions): ?>
      <div class="topbar-actions"><?= $topbarActions ?></div>
      <?php endif; ?>
    </div>
    <div class="admin-content">
