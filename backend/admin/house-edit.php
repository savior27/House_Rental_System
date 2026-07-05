<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/settings.php';
requireAdmin();

$activePage = 'houses';
$errors     = [];
$successMsg = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: houses.php'); exit; }

// Fetch house
$stmt = $pdo->prepare('SELECT * FROM houses WHERE id = ?');
$stmt->execute([$id]);
$house = $stmt->fetch();
if (!$house) { header('Location: houses.php'); exit; }

// Fetch gallery
$galStmt = $pdo->prepare('SELECT * FROM house_images WHERE house_id = ? ORDER BY id');
$galStmt->execute([$id]);
$gallery = $galStmt->fetchAll();

// ── Handle form submission ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $title       = trim($_POST['title']        ?? '');
  $city        = 'Jimma'; // always Jimma
  $area        = trim($_POST['area']         ?? '');
  $price       = trim($_POST['price']        ?? '');
  $rooms       = trim($_POST['rooms']        ?? '');
  $description = trim($_POST['description']  ?? '');
  $fullAddress = trim($_POST['full_address'] ?? '');
  $status      = $_POST['status'] === 'rented' ? 'rented' : 'available';

  if (!$title)       $errors[] = 'Title is required.';
  if (!$area)        $errors[] = 'Area / Sub-city is required.';
  if (!is_numeric($price) || $price <= 0) $errors[] = 'A valid price is required.';
  if (!$fullAddress) $errors[] = 'Full address is required.';

  if (!$errors) {
    $mainImage = $house['image'];

    // Replace main image
    if (!empty($_FILES['main_image']['name'])) {
      $ext = strtolower(pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION));
      if (in_array($ext, ['jpg','jpeg','png','webp','gif']) && $_FILES['main_image']['size'] <= 5*1024*1024) {
        if ($mainImage && file_exists(UPLOAD_DIR . $mainImage)) unlink(UPLOAD_DIR . $mainImage);
        $mainImage = uniqid('house_') . '.' . $ext;
        move_uploaded_file($_FILES['main_image']['tmp_name'], UPLOAD_DIR . $mainImage);
      }
    }

    $pdo->prepare('UPDATE houses SET title=?,city=?,area=?,price=?,rooms=?,description=?,full_address=?,status=?,image=? WHERE id=?')
        ->execute([$title,$city,$area,(float)$price,(int)$rooms,$description,$fullAddress,$status,$mainImage,$id]);

    // Add new gallery images
    if (!empty($_FILES['gallery']['name'][0])) {
      foreach ($_FILES['gallery']['tmp_name'] as $gi => $tmp) {
        if (!$tmp || !is_uploaded_file($tmp)) continue;
        $ext2 = strtolower(pathinfo($_FILES['gallery']['name'][$gi], PATHINFO_EXTENSION));
        if (!in_array($ext2, ['jpg','jpeg','png','webp','gif'])) continue;
        $galName = uniqid('gal_') . '.' . $ext2;
        move_uploaded_file($tmp, UPLOAD_DIR . $galName);
        $pdo->prepare('INSERT INTO house_images (house_id, image) VALUES (?,?)')->execute([$id, $galName]);
      }
    }

    // Handle gallery image deletions
    if (!empty($_POST['delete_images'])) {
      foreach ($_POST['delete_images'] as $imgId) {
        $imgId = filter_var($imgId, FILTER_VALIDATE_INT);
        if (!$imgId) continue;
        $row = $pdo->prepare('SELECT image FROM house_images WHERE id=? AND house_id=?');
        $row->execute([$imgId, $id]);
        $img = $row->fetch();
        if ($img && file_exists(UPLOAD_DIR . $img['image'])) unlink(UPLOAD_DIR . $img['image']);
        $pdo->prepare('DELETE FROM house_images WHERE id=?')->execute([$imgId]);
      }
    }

    $successMsg = 'House updated successfully.';
    // Refresh data
    $stmt->execute([$id]);
    $house = $stmt->fetch();
    $galStmt->execute([$id]);
    $gallery = $galStmt->fetchAll();
  }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit House – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title"><h1>Edit House</h1><small><?= htmlspecialchars($house['title']) ?></small></div>
      </div>
      <div class="topbar-actions">
        <a href="<?= BASE_URL ?>/house-detail.php?id=<?= $id ?>" target="_blank" class="topbar-btn">👁 View Public</a>
        <a href="houses.php" class="topbar-btn">← Back</a>
      </div>
    </div>

    <div class="admin-content">
      <?php if ($successMsg): ?>
      <div class="alert alert-success" data-dismiss="4000">✅ <?= htmlspecialchars($successMsg) ?></div>
      <?php endif; ?>
      <?php if ($errors): ?>
      <div class="alert alert-error">⚠️ <?= implode(' ', array_map('htmlspecialchars', $errors)) ?></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start">

          <div class="form-card">
            <div class="form-card-header"><h2>Edit Property Information</h2></div>

            <div class="form-section">
              <h3>Basic Details</h3>
              <div class="admin-form-group">
                <label>House Title <span class="req">*</span></label>
                <input type="text" name="title" required value="<?= htmlspecialchars($house['title']) ?>">
              </div>
              <div class="form-grid-2">
                <div class="admin-form-group" style="grid-column:1/-1">
                  <label>City</label>
                  <div style="padding:10px 14px;background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.25);border-radius:var(--radius-sm);color:var(--text-primary);font-size:.9rem;display:flex;align-items:center;gap:8px">
                    📍 <strong>Jimma</strong> &mdash; <span style="color:var(--text-muted);font-size:.8rem">only city served</span>
                  </div>
                  <input type="hidden" name="city" value="Jimma">
                </div>
              </div>
              <div class="form-grid-2">
                <div class="admin-form-group">
                  <label>Area <span class="req">*</span></label>
                  <select name="area" required>
                    <option value="">— Select area —</option>
                    <?php foreach (JIMMA_AREAS as $a): ?>
                    <option value="<?= htmlspecialchars($a) ?>"
                      <?= $house['area'] === $a ? 'selected' : '' ?>>
                      <?= htmlspecialchars($a) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="form-grid-3">
                <div class="admin-form-group">
                  <label>Price (Birr) <span class="req">*</span></label>
                  <input type="number" name="price" min="0" step="0.01" required value="<?= $house['price'] ?>">
                </div>
                <div class="admin-form-group">
                  <label>Rooms</label>
                  <select name="rooms">
                    <?php for ($i=1; $i<=10; $i++): ?>
                    <option value="<?= $i ?>" <?= $house['rooms'] == $i ? 'selected' : '' ?>><?= $i ?> Room<?= $i>1?'s':'' ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
                <div class="admin-form-group">
                  <label>Status</label>
                  <select name="status">
                    <option value="available" <?= $house['status']==='available'?'selected':'' ?>>Available</option>
                    <option value="rented"    <?= $house['status']==='rented'?'selected':'' ?>>Rented</option>
                  </select>
                </div>
              </div>
              <div class="admin-form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?= htmlspecialchars($house['description'] ?? '') ?></textarea>
              </div>
            </div>

            <div class="form-section">
              <h3>🔒 Private – Full Address</h3>
              <div class="admin-form-group">
                <label>Full Address <span class="req">*</span></label>
                <input type="text" name="full_address" required value="<?= htmlspecialchars($house['full_address']) ?>">
                <div class="hint">Never shown to users publicly.</div>
              </div>
            </div>

            <div class="form-section">
              <h3>Images</h3>
              <?php if ($house['image']): ?>
              <div style="margin-bottom:14px">
                <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:8px">Current Main Image:</div>
                <img src="<?= UPLOAD_URL . htmlspecialchars($house['image']) ?>" alt="main" style="height:100px;border-radius:8px;border:1px solid var(--border)">
              </div>
              <?php endif; ?>
              <div class="admin-form-group">
                <label>Replace Main Image</label>
                <input type="file" name="main_image" accept="image/*"
                       style="padding:10px;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:var(--radius-sm);width:100%;color:var(--text-primary)">
              </div>

              <?php if ($gallery): ?>
              <div class="admin-form-group">
                <label>Current Gallery</label>
                <div class="image-preview-grid">
                  <?php foreach ($gallery as $img): ?>
                  <div class="image-preview-item" style="height:100px">
                    <img src="<?= UPLOAD_URL . htmlspecialchars($img['image']) ?>" alt="gallery">
                    <label style="position:absolute;bottom:0;left:0;right:0;background:rgba(239,68,68,.8);text-align:center;font-size:.7rem;cursor:pointer;padding:4px">
                      <input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>" style="margin-right:4px">
                      Delete
                    </label>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
              <?php endif; ?>

              <div class="admin-form-group">
                <label>Add More Gallery Images</label>
                <input type="file" name="gallery[]" accept="image/*" multiple
                       style="padding:10px;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:var(--radius-sm);width:100%;color:var(--text-primary)">
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">💾 Save Changes</button>
              <a href="houses.php" class="btn btn-ghost">Cancel</a>
            </div>
          </div>

          <!-- Sidebar info -->
          <div class="form-card">
            <div class="form-card-header"><h2>📊 House Stats</h2></div>
            <?php
            $reqCount = $pdo->prepare('SELECT COUNT(*) FROM rental_requests WHERE house_id=?');
            $reqCount->execute([$id]);
            $rc = $reqCount->fetchColumn();
            ?>
            <div style="display:flex;flex-direction:column;gap:12px;font-size:.88rem;color:var(--text-secondary)">
              <div style="display:flex;justify-content:space-between"><span>House ID</span><strong style="color:var(--text-primary)">#<?= $id ?></strong></div>
              <div style="display:flex;justify-content:space-between"><span>Total Requests</span><strong style="color:var(--text-primary)"><?= $rc ?></strong></div>
              <div style="display:flex;justify-content:space-between"><span>Added On</span><strong style="color:var(--text-primary)"><?= date('M d, Y', strtotime($house['created_at'])) ?></strong></div>
              <div style="display:flex;justify-content:space-between"><span>Last Updated</span><strong style="color:var(--text-primary)"><?= date('M d, Y', strtotime($house['updated_at'])) ?></strong></div>
            </div>
            <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--border)">
              <a href="<?= BASE_URL ?>/admin/requests.php?house_id=<?= $id ?>" class="btn btn-ghost" style="width:100%;justify-content:center">View All Requests →</a>
            </div>
          </div>
        </div>
      </form>
    </div>
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>