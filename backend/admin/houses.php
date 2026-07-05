<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$activePage = 'houses';

// ── Handle delete ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
  $delId = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
  if ($delId) {
    // Delete image files
    $imgs = $pdo->prepare('SELECT image FROM house_images WHERE house_id = ?');
    $imgs->execute([$delId]);
    foreach ($imgs->fetchAll() as $img) {
      $path = UPLOAD_DIR . $img['image'];
      if (file_exists($path)) unlink($path);
    }
    // Delete main image
    $main = $pdo->prepare('SELECT image FROM houses WHERE id = ?');
    $main->execute([$delId]);
    $row = $main->fetch();
    if ($row && $row['image'] && file_exists(UPLOAD_DIR . $row['image'])) {
      unlink(UPLOAD_DIR . $row['image']);
    }
    $pdo->prepare('DELETE FROM houses WHERE id = ?')->execute([$delId]);
    $successMsg = 'House deleted successfully.';
  }
}

// ── Filters ────────────────────────────────────────────────────────
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? '');
$where  = ["city = 'Jimma'"];
$params = [];
if ($search) { $where[] = '(title LIKE ? OR area LIKE ?)'; $params = array_merge($params, ["%$search%","%$search%"]); }
if ($status) { $where[] = 'status = ?'; $params[] = $status; }
$sql    = 'SELECT * FROM houses WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
$stmt   = $pdo->prepare($sql);
$stmt->execute($params);
$houses = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Houses – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title"><h1>Manage Houses</h1><small><?= count($houses) ?> properties</small></div>
      </div>
      <div class="topbar-actions">
        <form method="GET" style="display:flex;gap:8px">
          <div class="table-search">
            🔍 <input type="text" name="search" placeholder="Search title, area…" value="<?= htmlspecialchars($search) ?>">
          </div>
          <select name="status" onchange="this.form.submit()" style="padding:8px 12px;background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius-sm);color:var(--text-primary);font-family:'Inter',sans-serif;font-size:.85rem;outline:none">
            <option value="">All Status</option>
            <option value="available" <?= $status==='available'?'selected':'' ?>>Available</option>
            <option value="rented"    <?= $status==='rented'?'selected':'' ?>>Rented</option>
          </select>
        </form>
        <a href="house-add.php" class="topbar-btn primary">➕ Add House</a>
      </div>
    </div>

    <div class="admin-content">
      <?php if (!empty($successMsg)): ?>
      <div class="alert alert-success" data-dismiss="4000">✅ <?= htmlspecialchars($successMsg) ?></div>
      <?php endif; ?>

      <div class="table-card">
        <div class="table-header">
          <div><h2>All Houses</h2><p>Manage property listings</p></div>
        </div>
        <?php if ($houses): ?>
        <table id="dataTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Image</th>
              <th>Title</th>
              <th>Area</th>
              <th>Price</th>
              <th>Rooms</th>
              <th>Status</th>
              <th>Added</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($houses as $h): ?>
            <tr>
              <td><?= $h['id'] ?></td>
              <td>
                <?php if ($h['image']): ?>
                <img src="<?= UPLOAD_URL . htmlspecialchars($h['image']) ?>" alt="" style="width:52px;height:40px;object-fit:cover;border-radius:6px;border:1px solid var(--border)">
                <?php else: ?>
                <div style="width:52px;height:40px;background:var(--bg-secondary);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:1.2rem">🏠</div>
                <?php endif; ?>
              </td>
              <td class="primary"><?= htmlspecialchars($h['title']) ?></td>
              <td>Jimma, <?= htmlspecialchars($h['area']) ?></td>
              <td><?= number_format($h['price']) ?> Br</td>
              <td><?= $h['rooms'] ?></td>
              <td><span class="badge badge-<?= $h['status'] ?>"><?= ucfirst($h['status']) ?></span></td>
              <td><?= date('M d, Y', strtotime($h['created_at'])) ?></td>
              <td>
                <div class="table-actions-cell">
                  <a href="<?= BASE_URL ?>/house-detail.php?id=<?= $h['id'] ?>" target="_blank" class="btn btn-ghost btn-xs" title="View public">👁</a>
                  <a href="house-edit.php?id=<?= $h['id'] ?>" class="btn btn-ghost btn-xs">✏️ Edit</a>
                  <form method="POST" style="display:inline">
                    <input type="hidden" name="delete_id" value="<?= $h['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-xs"
                            data-confirm="Delete '<?= htmlspecialchars(addslashes($h['title'])) ?>'? This cannot be undone.">🗑</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
          <div class="ei">🏚️</div>
          <h3>No houses found</h3>
          <p><a href="house-add.php" style="color:var(--accent-light)">Add your first house →</a></p>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>