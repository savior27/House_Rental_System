<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$activePage = 'requests';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: requests.php'); exit; }

// Fetch request with house info
$stmt = $pdo->prepare("
  SELECT r.*, h.title as house_title, h.city, h.area, h.price, h.rooms,
         h.status as house_status, h.full_address, h.image as house_image
  FROM rental_requests r
  LEFT JOIN houses h ON h.id = r.house_id
  WHERE r.id = ?
");
$stmt->execute([$id]);
$req = $stmt->fetch();
if (!$req) { header('Location: requests.php'); exit; }

// Fetch existing service charge
$charge = $pdo->prepare('SELECT * FROM service_charge WHERE request_id = ?');
$charge->execute([$id]);
$charge = $charge->fetch();

$successMsg = '';
$errorMsg   = '';

// ── Handle actions ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // Change status
  if ($action === 'update_status') {
    $newStatus = $_POST['new_status'] ?? '';
    $allowed   = ['new','contacted','approved','rejected','completed'];
    if (in_array($newStatus, $allowed)) {
      $pdo->prepare('UPDATE rental_requests SET status=? WHERE id=?')->execute([$newStatus, $id]);
      // Auto-update house status when completed
      if ($newStatus === 'completed') {
        $pdo->prepare('UPDATE houses SET status="rented" WHERE id=?')->execute([$req['house_id']]);
      }
      if ($newStatus === 'rejected' && $req['status'] === 'completed') {
        $pdo->prepare('UPDATE houses SET status="available" WHERE id=?')->execute([$req['house_id']]);
      }
      $successMsg = 'Request status updated to ' . ucfirst($newStatus) . '.';
    }
  }

  // Toggle address release
  if ($action === 'toggle_address') {
    $newVal = $req['address_released'] ? 0 : 1;
    $pdo->prepare('UPDATE rental_requests SET address_released=? WHERE id=?')->execute([$newVal, $id]);
    $successMsg = $newVal ? '✅ Full address released to applicant record.' : '🔒 Address hidden again.';
  }

  // Add / update service charge
  if ($action === 'save_charge') {
    $amount  = filter_var($_POST['amount'],  FILTER_VALIDATE_FLOAT);
    $paidBy  = in_array($_POST['paid_by'],['tenant','landlord','hybrid']) ? $_POST['paid_by'] : 'hybrid';
    $chStatus= $_POST['ch_status'] === 'paid' ? 'paid' : 'pending';
    $notes   = trim($_POST['notes'] ?? '');

    if ($amount === false || $amount < 0) {
      $errorMsg = 'Please enter a valid amount.';
    } elseif ($charge) {
      $pdo->prepare('UPDATE service_charge SET amount=?,paid_by=?,status=?,notes=? WHERE id=?')
          ->execute([$amount,$paidBy,$chStatus,$notes,$charge['id']]);
      $successMsg = 'Service charge updated.';
    } else {
      $pdo->prepare('INSERT INTO service_charge (request_id,house_id,amount,paid_by,status,notes) VALUES (?,?,?,?,?,?)')
          ->execute([$id,$req['house_id'],$amount,$paidBy,$chStatus,$notes]);
      $successMsg = 'Service charge created.';
    }
    // Refresh charge
    $chStmt = $pdo->prepare('SELECT * FROM service_charge WHERE request_id = ?');
    $chStmt->execute([$id]);
    $charge = $chStmt->fetch();
  }

  // Refresh request
  $stmt->execute([$id]);
  $req = $stmt->fetch();
}

$statuses = ['new','contacted','approved','rejected','completed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Request #<?= $id ?> – RentEthio Admin</title>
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
        <h1>Request #<?= $id ?></h1>
        <small><?= htmlspecialchars($req['full_name']) ?> — <span class="badge badge-<?= $req['status'] ?>"><?= ucfirst($req['status']) ?></span></small>
      </div>
      <div class="topbar-actions">
        <a href="requests.php" class="topbar-btn">← All Requests</a>
      </div>
    </div>

    <div class="admin-content">
      <?php if ($successMsg): ?>
      <div class="alert alert-success" data-dismiss="4000">✅ <?= htmlspecialchars($successMsg) ?></div>
      <?php endif; ?>
      <?php if ($errorMsg): ?>
      <div class="alert alert-error">⚠️ <?= htmlspecialchars($errorMsg) ?></div>
      <?php endif; ?>

      <div class="detail-grid">
        <!-- Left: Details -->
        <div style="display:flex;flex-direction:column;gap:20px">

          <!-- Applicant Info -->
          <div class="detail-card">
            <div class="detail-card-header"><h2>👤 Applicant Information</h2></div>
            <div class="detail-card-body">
              <div class="info-row">
                <div class="info-label">Full Name</div>
                <div class="info-value"><strong><?= htmlspecialchars($req['full_name']) ?></strong></div>
              </div>
              <div class="info-row">
                <div class="info-label">Phone</div>
                <div class="info-value"><a href="tel:<?= htmlspecialchars($req['phone_number']) ?>"><?= htmlspecialchars($req['phone_number']) ?></a></div>
              </div>
              <?php if ($req['email']): ?>
              <div class="info-row">
                <div class="info-label">Email</div>
                <div class="info-value"><a href="mailto:<?= htmlspecialchars($req['email']) ?>"><?= htmlspecialchars($req['email']) ?></a></div>
              </div>
              <?php endif; ?>
              <?php if ($req['telegram']): ?>
              <div class="info-row">
                <div class="info-label">Telegram</div>
                <div class="info-value"><?= htmlspecialchars($req['telegram']) ?></div>
              </div>
              <?php endif; ?>
              <?php if ($req['whatsapp']): ?>
              <div class="info-row">
                <div class="info-label">WhatsApp</div>
                <div class="info-value"><?= htmlspecialchars($req['whatsapp']) ?></div>
              </div>
              <?php endif; ?>
              <?php if ($req['message']): ?>
              <div class="info-row">
                <div class="info-label">Message</div>
                <div class="info-value" style="white-space:pre-wrap"><?= htmlspecialchars($req['message']) ?></div>
              </div>
              <?php endif; ?>
              <div class="info-row">
                <div class="info-label">Submitted</div>
                <div class="info-value"><?= date('F j, Y \a\t g:i A', strtotime($req['created_at'])) ?></div>
              </div>
            </div>
          </div>

          <!-- House Info -->
          <div class="detail-card">
            <div class="detail-card-header">
              <h2>🏠 Requested Property</h2>
              <a href="<?= BASE_URL ?>/house-detail.php?id=<?= $req['house_id'] ?>" target="_blank" class="btn btn-ghost btn-sm">👁 Public View</a>
            </div>
            <div class="detail-card-body">
              <?php if ($req['house_image']): ?>
              <img src="<?= UPLOAD_URL . htmlspecialchars($req['house_image']) ?>" alt="" style="width:100%;height:160px;object-fit:cover;border-radius:var(--radius-sm);margin-bottom:16px;border:1px solid var(--border)">
              <?php endif; ?>
              <div class="info-row"><div class="info-label">Title</div><div class="info-value primary"><strong><?= htmlspecialchars($req['house_title'] ?? '—') ?></strong></div></div>
              <div class="info-row"><div class="info-label">City / Area</div><div class="info-value"><?= htmlspecialchars($req['city'] ?? '') ?>, <?= htmlspecialchars($req['area'] ?? '') ?></div></div>
              <div class="info-row"><div class="info-label">Price</div><div class="info-value"><?= number_format($req['price']) ?> Birr/month</div></div>
              <div class="info-row"><div class="info-label">Rooms</div><div class="info-value"><?= $req['rooms'] ?></div></div>
              <div class="info-row"><div class="info-label">House Status</div><div class="info-value"><span class="badge badge-<?= $req['house_status'] ?>"><?= ucfirst($req['house_status'] ?? '') ?></span></div></div>

              <!-- Full Address (Admin Only) -->
              <div class="info-row">
                <div class="info-label">Full Address</div>
                <div class="info-value">
                  <div class="address-box">
                    <div class="address-label">🔒 Private – Admin Eyes Only</div>
                    <div class="address-value"><?= htmlspecialchars($req['full_address'] ?? 'N/A') ?></div>
                  </div>
                </div>
              </div>

              <!-- Address Release -->
              <div class="info-row">
                <div class="info-label">Address Released</div>
                <div class="info-value">
                  <?php if ($req['address_released']): ?>
                    <span style="color:var(--green)">✅ Yes — Address shared with applicant</span>
                  <?php else: ?>
                    <span style="color:var(--text-muted)">🔒 No — Not yet released</span>
                  <?php endif; ?>
                  <form method="POST" style="display:inline;margin-left:12px">
                    <input type="hidden" name="action" value="toggle_address">
                    <button type="submit" class="btn btn-sm <?= $req['address_released'] ? 'btn-warning' : 'btn-success' ?>">
                      <?= $req['address_released'] ? '🔒 Revoke' : '✅ Release Address' ?>
                    </button>
                  </form>
                </div>
              </div>
            </div>
          </div>

        </div><!-- /left -->

        <!-- Right: Actions -->
        <div style="display:flex;flex-direction:column;gap:20px">

          <!-- Update Status -->
          <div class="detail-card">
            <div class="detail-card-header"><h2>⚙️ Update Status</h2></div>
            <div class="detail-card-body">
              <p style="font-size:.85rem;color:var(--text-muted);margin-bottom:16px">Current status: <span class="badge badge-<?= $req['status'] ?>"><?= ucfirst($req['status']) ?></span></p>
              <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <div class="admin-form-group">
                  <label>Set New Status</label>
                  <select name="new_status" id="statusSelect">
                    <?php foreach ($statuses as $s): ?>
                    <option value="<?= $s ?>" <?= $req['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">Update Status</button>
              </form>

              <div style="margin-top:16px;padding-top:16px;border-top:1px solid var(--border);font-size:.8rem;color:var(--text-muted)">
                <div><strong style="color:var(--text-secondary)">Status Guide:</strong></div>
                <div style="margin-top:6px;display:flex;flex-direction:column;gap:4px">
                  <div>🔵 <strong>New</strong> — Just submitted</div>
                  <div>🟡 <strong>Contacted</strong> — You've reached out</div>
                  <div>🟢 <strong>Approved</strong> — Rental confirmed</div>
                  <div>🔴 <strong>Rejected</strong> — Declined</div>
                  <div>🟣 <strong>Completed</strong> — Fully finalized</div>
                </div>
              </div>
            </div>
          </div>

          <!-- Service Charge -->
          <div class="detail-card">
            <div class="detail-card-header">
              <h2>💰 Service Charge</h2>
              <?php if ($charge): ?>
              <span class="badge badge-<?= $charge['status'] ?>"><?= ucfirst($charge['status']) ?></span>
              <?php endif; ?>
            </div>
            <div class="detail-card-body">
              <form method="POST">
                <input type="hidden" name="action" value="save_charge">
                <div class="admin-form-group">
                  <label>Amount (Birr)</label>
                  <input type="number" name="amount" min="0" step="0.01" id="chargeAmount"
                         placeholder="e.g. 300"
                         value="<?= $charge ? $charge['amount'] : '' ?>">
                  <div class="hint">House rent: <?= number_format($req['price']) ?> Birr/mo</div>
                </div>
                <input type="hidden" id="rentAmount" value="<?= $req['price'] ?>">
                <div class="admin-form-group">
                  <label>Paid By</label>
                  <select name="paid_by">
                    <option value="hybrid"   <?= ($charge['paid_by']??'')==='hybrid'?'selected':'' ?>>Hybrid (Both)</option>
                    <option value="tenant"   <?= ($charge['paid_by']??'')==='tenant'?'selected':'' ?>>Tenant</option>
                    <option value="landlord" <?= ($charge['paid_by']??'')==='landlord'?'selected':'' ?>>Landlord</option>
                  </select>
                </div>
                <div class="admin-form-group">
                  <label>Payment Status</label>
                  <select name="ch_status">
                    <option value="pending" <?= ($charge['status']??'')==='pending'?'selected':'' ?>>Pending</option>
                    <option value="paid"    <?= ($charge['status']??'')==='paid'?'selected':'' ?>>Paid</option>
                  </select>
                </div>
                <div class="admin-form-group">
                  <label>Notes</label>
                  <textarea name="notes" rows="2" placeholder="Payment method, notes…"><?= htmlspecialchars($charge['notes'] ?? '') ?></textarea>
                </div>
                <button type="submit" class="btn btn-success" style="width:100%;justify-content:center">
                  <?= $charge ? '💾 Update Charge' : '➕ Create Charge' ?>
                </button>
              </form>
            </div>
          </div>

        </div><!-- /right -->
      </div>
    </div>
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>