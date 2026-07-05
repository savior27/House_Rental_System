<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$activePage = 'service';

// Handle mark as paid/pending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_charge'])) {
  $cid    = filter_var($_POST['charge_id'], FILTER_VALIDATE_INT);
  $newSt  = $_POST['new_status'] === 'paid' ? 'paid' : 'pending';
  if ($cid) $pdo->prepare('UPDATE service_charge SET status=? WHERE id=?')->execute([$newSt, $cid]);
}

// Filters
$status = trim($_GET['status'] ?? '');
$where  = $status ? 'WHERE sc.status = ?' : '';
$params = $status ? [$status] : [];

$charges = $pdo->prepare("
  SELECT sc.*, r.full_name, r.phone_number, h.title as house_title, h.city, h.price
  FROM service_charge sc
  LEFT JOIN rental_requests r ON r.id = sc.request_id
  LEFT JOIN houses h ON h.id = sc.house_id
  $where
  ORDER BY sc.created_at DESC
");
$charges->execute($params);
$charges = $charges->fetchAll();

// Totals
$totalPaid    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM service_charge WHERE status='paid'")->fetchColumn();
$totalPending = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM service_charge WHERE status='pending'")->fetchColumn();
$totalAll     = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM service_charge")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Service Charges – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title"><h1>Service Charges</h1><small>Revenue tracking</small></div>
      </div>
    </div>

    <div class="admin-content">
      <!-- Summary Cards -->
      <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:28px">
        <div class="stat-card green">
          <div class="stat-icon">✅</div>
          <div class="stat-value"><?= number_format($totalPaid) ?></div>
          <div class="stat-label">Collected (Birr)</div>
        </div>
        <div class="stat-card yellow">
          <div class="stat-icon">⏳</div>
          <div class="stat-value"><?= number_format($totalPending) ?></div>
          <div class="stat-label">Pending (Birr)</div>
        </div>
        <div class="stat-card blue">
          <div class="stat-icon">💰</div>
          <div class="stat-value"><?= number_format($totalAll) ?></div>
          <div class="stat-label">Total Expected (Birr)</div>
        </div>
      </div>

      <!-- Filter Tabs -->
      <div style="display:flex;gap:8px;margin-bottom:20px">
        <a href="service-charges.php"             class="btn btn-sm <?= !$status?'btn-primary':'btn-ghost' ?>">All</a>
        <a href="service-charges.php?status=paid" class="btn btn-sm <?= $status==='paid'?'btn-primary':'btn-ghost' ?>">✅ Paid</a>
        <a href="service-charges.php?status=pending" class="btn btn-sm <?= $status==='pending'?'btn-primary':'btn-ghost' ?>">⏳ Pending</a>
      </div>

      <div class="table-card">
        <div class="table-header">
          <div><h2>All Service Charges</h2><p>Click to toggle payment status</p></div>
        </div>
        <?php if ($charges): ?>
        <table id="dataTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Applicant</th>
              <th>House</th>
              <th>City</th>
              <th>Amount (Birr)</th>
              <th>Paid By</th>
              <th>Status</th>
              <th>Created</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($charges as $c): ?>
            <tr>
              <td><?= $c['id'] ?></td>
              <td class="primary">
                <?= htmlspecialchars($c['full_name'] ?? '—') ?><br>
                <small style="color:var(--text-muted)"><?= htmlspecialchars($c['phone_number'] ?? '') ?></small>
              </td>
              <td style="max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($c['house_title'] ?? '—') ?></td>
              <td><?= htmlspecialchars($c['city'] ?? '—') ?></td>
              <td><strong><?= number_format($c['amount']) ?></strong></td>
              <td><?= ucfirst($c['paid_by']) ?></td>
              <td><span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span></td>
              <td><?= date('M d, Y', strtotime($c['created_at'])) ?></td>
              <td>
                <div style="display:flex;gap:6px;align-items:center">
                  <a href="request-detail.php?id=<?= $c['request_id'] ?>" class="btn btn-ghost btn-xs">View</a>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="toggle_charge" value="1">
                    <input type="hidden" name="charge_id"     value="<?= $c['id'] ?>">
                    <input type="hidden" name="new_status"    value="<?= $c['status']==='paid' ? 'pending' : 'paid' ?>">
                    <button type="submit" class="btn btn-xs <?= $c['status']==='paid' ? 'btn-warning' : 'btn-success' ?>">
                      <?= $c['status']==='paid' ? '↩ Unpaid' : '✅ Mark Paid' ?>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
          <div class="ei">💸</div>
          <h3>No service charges yet</h3>
          <p>Service charges are created when you manage rental requests.</p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>