<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/settings.php';
requireAdmin();

$activePage = 'house-add';
$errors     = [];
$successMsg = '';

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

  // Validate
  if (!$title)       $errors[] = 'Title is required.';
  if (!$area)        $errors[] = 'Area / Sub-city is required.';
  if (!is_numeric($price) || $price <= 0) $errors[] = 'A valid price is required.';
  if (!is_numeric($rooms) || $rooms < 1)  $errors[] = 'Number of rooms is required.';
  if (!$fullAddress) $errors[] = 'Full address is required.';

  if (!$errors) {
    // Handle main image upload
    $mainImage = null;
    if (!empty($_FILES['main_image']['name'])) {
      $ext = strtolower(pathinfo($_FILES['main_image']['name'], PATHINFO_EXTENSION));
      if (!in_array($ext, ['jpg','jpeg','png','webp','gif'])) {
        $errors[] = 'Main image must be JPG, PNG, WebP or GIF.';
      } elseif ($_FILES['main_image']['size'] > 5 * 1024 * 1024) {
        $errors[] = 'Main image must be under 5MB.';
      } else {
        $mainImage = uniqid('house_') . '.' . $ext;
        if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
        move_uploaded_file($_FILES['main_image']['tmp_name'], UPLOAD_DIR . $mainImage);
      }
    }

    if (!$errors) {
      $ins = $pdo->prepare('INSERT INTO houses (title,city,area,price,rooms,description,full_address,status,image) VALUES (?,?,?,?,?,?,?,?,?)');
      $ins->execute([$title,$city,$area,(float)$price,(int)$rooms,$description,$fullAddress,$status,$mainImage]);
      $newId = $pdo->lastInsertId();

      // Handle gallery images
      if (!empty($_FILES['gallery']['name'][0])) {
        foreach ($_FILES['gallery']['tmp_name'] as $i => $tmp) {
          if (!$tmp || !is_uploaded_file($tmp)) continue;
          $ext2 = strtolower(pathinfo($_FILES['gallery']['name'][$i], PATHINFO_EXTENSION));
          if (!in_array($ext2, ['jpg','jpeg','png','webp','gif'])) continue;
          $galName = uniqid('gal_') . '.' . $ext2;
          move_uploaded_file($tmp, UPLOAD_DIR . $galName);
          $pdo->prepare('INSERT INTO house_images (house_id, image) VALUES (?,?)')->execute([$newId, $galName]);
        }
      }

      header('Location: houses.php?added=1');
      exit;
    }
  }
}

$jimmaAreas = ['Merkato','Ginjo','Hermata','Awetu','Kochi','Mendera','Jimma Town Center','Agaro Road','Chefere','Bonga Road'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Add House – RentEthio Admin</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php require_once __DIR__ . '/../../frontend/components/admin-sidebar.php'; ?>
  <main class="admin-main">
    <div class="admin-topbar">
      <div class="topbar-left">
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Open sidebar"><span></span></button>
        <div class="topbar-title"><h1>Add New House</h1><small>Create a new property listing</small></div>
      </div>
      <div class="topbar-actions">
        <a href="houses.php" class="topbar-btn">← Back to Houses</a>
      </div>
    </div>

    <div class="admin-content">
      <?php if ($errors): ?>
      <div class="alert alert-error">⚠️ <div><?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?></div></div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start">

          <!-- Main Form -->
          <div class="form-card">
            <div class="form-card-header">
              <h2>Property Information</h2>
              <p>Fill in all required details. The full address will be kept private.</p>
            </div>

            <div class="form-section">
              <h3>Basic Details</h3>
              <div class="admin-form-group">
                <label>House Title <span class="req">*</span></label>
                <input type="text" name="title" placeholder="e.g. Modern 2-Bedroom Apartment in Bole" required
                       value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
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
                  <label>Area / Sub-city <span class="req">*</span></label>
                  <select name="area" required>
                    <option value="">— Select area —</option>
                    <?php foreach (JIMMA_AREAS as $a): ?>
                    <option value="<?= htmlspecialchars($a) ?>"
                      <?= ($_POST['area'] ?? '') === $a ? 'selected' : '' ?>>
                      <?= htmlspecialchars($a) ?>
                    </option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
              <div class="form-grid-3">
                <div class="admin-form-group">
                  <label>Monthly Price (Birr) <span class="req">*</span></label>
                  <input type="number" name="price" min="0" step="0.01" placeholder="e.g. 5000" required
                         value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
                </div>
                <div class="admin-form-group">
                  <label>Number of Rooms <span class="req">*</span></label>
                  <select name="rooms" required>
                    <?php for ($i=1; $i<=10; $i++): ?>
                    <option value="<?= $i ?>" <?= ($_POST['rooms'] ?? '') == $i ? 'selected' : '' ?>><?= $i ?> Room<?= $i>1?'s':'' ?></option>
                    <?php endfor; ?>
                  </select>
                </div>
                <div class="admin-form-group">
                  <label>Status</label>
                  <select name="status">
                    <option value="available" <?= ($_POST['status'] ?? 'available') === 'available' ? 'selected' : '' ?>>Available</option>
                    <option value="rented"    <?= ($_POST['status'] ?? '') === 'rented' ? 'selected' : '' ?>>Rented</option>
                  </select>
                </div>
              </div>
              <div class="admin-form-group">
                <label>Description</label>
                <textarea name="description" rows="4" placeholder="Describe the house, features, nearby places…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
              </div>
            </div>

            <div class="form-section">
              <h3>🔒 Private Information (Admin Only)</h3>
              <div class="admin-form-group">
                <label>Full Address <span class="req">*</span></label>
                <input type="text" name="full_address" placeholder="Exact street, house no., landmark…" required
                       value="<?= htmlspecialchars($_POST['full_address'] ?? '') ?>">
                <div class="hint">⚠️ This address is NEVER shown to users. Only released after request approval.</div>
              </div>
            </div>

            <div class="form-section">
              <h3>Images</h3>
              <div class="admin-form-group">
                <label>Main Image</label>
                <input type="file" name="main_image" accept="image/*" id="mainImageInput"
                       style="padding:10px;background:rgba(255,255,255,.04);border:1px solid var(--border);border-radius:var(--radius-sm);width:100%;color:var(--text-primary)">
                <div class="hint">Max 5MB. JPG, PNG, WebP.</div>
              </div>

              <div class="admin-form-group">
                <label>Gallery Images (up to 5)</label>
                <div class="upload-zone" id="uploadZone">
                  <div class="upload-icon">📸</div>
                  <p>Click to upload gallery images</p>
                  <span>JPG, PNG, WebP · Max 5MB each</span>
                  <input type="file" name="gallery[]" id="imageInput" accept="image/*" multiple style="display:none">
                </div>
                <div class="image-preview-grid" id="imagePreviewGrid"></div>
              </div>
            </div>

            <div class="form-actions">
              <button type="submit" class="btn btn-primary">✅ Add House</button>
              <a href="houses.php" class="btn btn-ghost">Cancel</a>
            </div>
          </div>

          <!-- Preview Tips -->
          <div>
            <div class="form-card">
              <div class="form-card-header"><h2>💡 Tips</h2></div>
              <ul style="display:flex;flex-direction:column;gap:12px;font-size:.85rem;color:var(--text-secondary);line-height:1.5">
                <li>📸 Upload a clear main image — it's the first thing users see.</li>
                <li>📋 Write a detailed description to attract serious tenants.</li>
                <li>🔒 The full address stays hidden until you approve a request.</li>
                <li>💰 Set the correct monthly price in Ethiopian Birr.</li>
                <li>✅ After adding, you can edit or change status anytime.</li>
              </ul>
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