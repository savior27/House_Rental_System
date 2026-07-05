<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$activePage = 'dashboard';

// ── Stats ───────────────────────────────────────────────────────────────────
$totalHouses     = (int)$pdo->query("SELECT COUNT(*) FROM houses")->fetchColumn();
$availableHouses = (int)$pdo->query("SELECT COUNT(*) FROM houses WHERE status='available'")->fetchColumn();
$rentedHouses    = (int)$pdo->query("SELECT COUNT(*) FROM houses WHERE status='rented'")->fetchColumn();
$newRequests     = (int)$pdo->query("SELECT COUNT(*) FROM rental_requests WHERE status='new'")->fetchColumn();
$totalRequests   = (int)$pdo->query("SELECT COUNT(*) FROM rental_requests")->fetchColumn();
$completedRent   = (int)$pdo->query("SELECT COUNT(*) FROM rental_requests WHERE status='completed'")->fetchColumn();
$totalRevenue    = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM service_charge WHERE status='paid'")->fetchColumn();
$pendingRevenue  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM service_charge WHERE status='pending'")->fetchColumn();

// ── Recent requests ─────────────────────────────────────────────────────────
$recentReq = $pdo->query("
  SELECT r.*, h.title as house_title, h.city
  FROM rental_requests r
  LEFT JOIN houses h ON h.id = r.house_id
  ORDER BY r.created_at DESC LIMIT 8
")->fetchAll();

// ── Recent houses ───────────────────────────────────────────────────────────
$recentHouses = $pdo->query("SELECT * FROM houses ORDER BY created_at DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>

  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar">
          <span></span>
        </button>
        <div class="topbar-title">
          <h1>Dashboard</h1>
          <small>Welcome back, <?= htmlspecialchars($_SESSION['admin_username']) ?>! — <?= date('l, F j, Y') ?></small>
        </div>
      </div>
      <div class="topbar-actions">
        <a href="<?= BASE_URL ?>/admin/house-add.php" class="topbar-btn primary">➕ <span class="hide-mobile">Add House</span></a>
      </div>
    </div>

    <div class="admin-content">

      <!-- ── Stat Cards ─────────────────────────────────────────── -->
      <div class="stats-grid">
        <div class="stat-card blue">
          <div class="stat-icon">🏠</div>
          <div class="stat-value"><?= $totalHouses ?></div>
          <div class="stat-label">Total Houses</div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon">✅</div>
          <div class="stat-value"><?= $availableHouses ?></div>
          <div class="stat-label">Available Houses</div>
        </div>
        <div class="stat-card red">
          <div class="stat-icon">🔒</div>
          <div class="stat-value"><?= $rentedHouses ?></div>
          <div class="stat-label">Rented Houses</div>
        </div>
        <div class="stat-card yellow">
          <div class="stat-icon">📋</div>
          <div class="stat-value"><?= $newRequests ?></div>
          <div class="stat-label">New Requests</div>
          <div class="stat-sub"><?= $totalRequests ?> total</div>
        </div>
        <div class="stat-card purple">
          <div class="stat-icon">🎉</div>
          <div class="stat-value"><?= $completedRent ?></div>
          <div class="stat-label">Completed Rentals</div>
        </div>
        <div class="stat-card green">
          <div class="stat-icon">💰</div>
          <div class="stat-value"><?= number_format($totalRevenue) ?></div>
          <div class="stat-label">Revenue Collected (Birr)</div>
          <div class="stat-sub"><?= number_format($pendingRevenue) ?> Birr pending</div>
        </div>
      </div>

      <!-- ── Main Content Grid ──────────────────────────────────── -->
      <div class="dashboard-grid">

        <!-- Recent Requests -->
        <div class="table-card">
          <div class="table-header">
            <div>
              <h2>Recent Rental Requests</h2>
              <p>Latest requests from potential tenants</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/requests.php" class="topbar-btn">View All</a>
          </div>
          <?php if ($recentReq): ?>
          <table>
            <thead>
              <tr>
                <th>Name</th>
                <th>House</th>
                <th>Phone</th>
                <th>Status</th>
                <th>Date</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentReq as $r): ?>
              <tr>
                <td class="primary"><?= htmlspecialchars($r['full_name']) ?></td>
                <td><?= htmlspecialchars($r['house_title'] ?? '—') ?></td>
                <td><?= htmlspecialchars($r['phone_number']) ?></td>
                <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                <td><?= date('M d', strtotime($r['created_at'])) ?></td>
                <td><a href="request-detail.php?id=<?= $r['id'] ?>" class="btn btn-ghost btn-xs">View</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state"><div class="ei">📭</div><h3>No requests yet</h3></div>
          <?php endif; ?>
        </div>

        <!-- Recent Houses -->
        <div class="table-card">
          <div class="table-header">
            <div><h2>Recent Houses</h2><p>Newly added properties</p></div>
            <a href="<?= BASE_URL ?>/admin/houses.php" class="topbar-btn">View All</a>
          </div>
          <?php if ($recentHouses): ?>
          <table>
            <thead><tr><th>Title</th><th>City</th><th>Price</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($recentHouses as $h): ?>
              <tr>
                <td class="primary" style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                  <?= htmlspecialchars($h['title']) ?>
                </td>
                <td><?= htmlspecialchars($h['city']) ?></td>
                <td><?= number_format($h['price']) ?> Br</td>
                <td><span class="badge badge-<?= $h['status'] ?>"><?= ucfirst($h['status']) ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state"><div class="ei">🏚️</div><h3>No houses yet</h3></div>
          <?php endif; ?>
        </div>

      </div><!-- /grid -->
    </div><!-- /content -->
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>