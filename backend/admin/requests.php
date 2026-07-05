<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$activePage = 'requests';

// Filters
$status  = trim($_GET['status']   ?? '');
$houseId = filter_input(INPUT_GET, 'house_id', FILTER_VALIDATE_INT);
$search  = trim($_GET['search']   ?? '');

$where  = ['1=1'];
$params = [];
if ($status)  { $where[] = 'r.status = ?';   $params[] = $status; }
if ($houseId) { $where[] = 'r.house_id = ?'; $params[] = $houseId; }
if ($search)  { $where[] = '(r.full_name LIKE ? OR r.phone_number LIKE ? OR h.title LIKE ?)';
                $params = array_merge($params, ["%$search%","%$search%","%$search%"]); }

$sql = "SELECT r.*, h.title as house_title, h.city, h.price
        FROM rental_requests r
        LEFT JOIN houses h ON h.id = r.house_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY r.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

// Count per status for tabs
$counts = $pdo->query("SELECT status, COUNT(*) as cnt FROM rental_requests GROUP BY status")->fetchAll();
$countMap = array_column($counts, 'cnt', 'status');
$statuses = ['new','contacted','approved','rejected','completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rental Requests – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title">
          <h1>Rental Requests</h1>
          <small><?= count($requests) ?> <?= $status ? $status : 'total' ?> requests</small>
        </div>
      </div>
      <div class="topbar-actions">
        <form method="GET" style="display:flex;gap:8px">
          <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
          <div class="table-search">
            🔍 <input type="text" name="search" placeholder="Search name, phone…" value="<?= htmlspecialchars($search) ?>">
          </div>
          <button type="submit" class="topbar-btn">Search</button>
        </form>
      </div>
    </div>

    <div class="admin-content">
      <!-- Status Tabs -->
      <div style="display:flex;gap:8px;margin-bottom:24px;flex-wrap:wrap">
        <a href="requests.php" class="btn btn-sm <?= !$status ? 'btn-primary' : 'btn-ghost' ?>">
          All <span style="opacity:.7">(<?= array_sum($countMap) ?>)</span>
        </a>
        <?php foreach ($statuses as $s): ?>
        <a href="requests.php?status=<?= $s ?>" class="btn btn-sm <?= $status===$s ? 'btn-primary' : 'btn-ghost' ?>">
          <?= ucfirst($s) ?> <span style="opacity:.7">(<?= $countMap[$s] ?? 0 ?>)</span>
        </a>
        <?php endforeach; ?>
      </div>

      <div class="table-card">
        <div class="table-header">
          <div><h2>All Requests</h2><p>Click "View" to manage a request and release address</p></div>
        </div>
        <?php if ($requests): ?>
        <table id="dataTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Applicant</th>
              <th>Phone</th>
              <th>House</th>
              <th>City</th>
              <th>Status</th>
              <th>Address?</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($requests as $r): ?>
            <tr>
              <td><?= $r['id'] ?></td>
              <td class="primary"><?= htmlspecialchars($r['full_name']) ?></td>
              <td><?= htmlspecialchars($r['phone_number']) ?></td>
              <td style="max-width:140px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($r['house_title'] ?? '—') ?></td>
              <td><?= htmlspecialchars($r['city'] ?? '—') ?></td>
              <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
              <td>
                <?php if ($r['address_released']): ?>
                  <span style="color:var(--green);font-size:.8rem">✅ Released</span>
                <?php else: ?>
                  <span style="color:var(--text-muted);font-size:.8rem">🔒 Hidden</span>
                <?php endif; ?>
              </td>
              <td><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
              <td>
                <a href="request-detail.php?id=<?= $r['id'] ?>" class="btn btn-primary btn-xs">View →</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
          <div class="ei">📭</div>
          <h3>No requests found</h3>
          <p><?= $status ? "No <strong>$status</strong> requests yet." : 'No rental requests have been submitted yet.' ?></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>