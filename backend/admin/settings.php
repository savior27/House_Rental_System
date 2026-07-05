<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/settings.php';
requireAdmin();

$activePage = 'settings';

// Flash message from redirect (e.g. after deleting setup.php)
$success = '';
if (!empty($_GET['msg'])) {
  $success = htmlspecialchars($_GET['msg']);
}

$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';

  // ── Change Password ──────────────────────────────────────────────────────
  if ($action === 'change_password') {
    $currentPass = $_POST['current_password'] ?? '';
    $newPass     = $_POST['new_password']     ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    // Validate
    if (!$currentPass)              $errors[] = 'Current password is required.';
    if (strlen($newPass) < 6)       $errors[] = 'New password must be at least 6 characters.';
    if ($newPass !== $confirmPass)  $errors[] = 'New passwords do not match.';

    if (!$errors) {
      // Verify current password
      $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
      $stmt->execute([$_SESSION['admin_id']]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($currentPass, $user['password'])) {
        $errors[] = 'Current password is incorrect.';
      } else {
        $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
        $stmt->execute([$hash, $_SESSION['admin_id']]);
        $success = 'Password updated successfully!';
      }
    }
  }

  // ── Change Username ──────────────────────────────────────────────────────
  if ($action === 'change_username') {
    $newUsername = trim($_POST['new_username'] ?? '');
    $passConfirm = $_POST['pass_for_username'] ?? '';

    if (!$newUsername)      $errors[] = 'New username is required.';
    if (!$passConfirm)      $errors[] = 'Password confirmation is required.';

    if (!$errors) {
      // Verify current password
      $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
      $stmt->execute([$_SESSION['admin_id']]);
      $user = $stmt->fetch();

      if (!$user || !password_verify($passConfirm, $user['password'])) {
        $errors[] = 'Password is incorrect.';
      } else {
        // Check uniqueness
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
        $stmt->execute([$newUsername, $_SESSION['admin_id']]);
        if ($stmt->fetch()) {
          $errors[] = 'That username is already taken.';
        } else {
          $stmt = $pdo->prepare('UPDATE users SET username = ? WHERE id = ?');
          $stmt->execute([$newUsername, $_SESSION['admin_id']]);
          $_SESSION['admin_username'] = $newUsername;
          $success = 'Username updated to "' . htmlspecialchars($newUsername) . '"!';
        }
      }
    }
  }

  // ── Update Contact Info ──────────────────────────────────────────────────
  if ($action === 'update_contacts') {
    $telegram = trim($_POST['contact_telegram'] ?? '');
    $imo      = trim($_POST['contact_imo']      ?? '');
    $whatsapp = trim($_POST['contact_whatsapp'] ?? '');

    if (!$telegram) $errors[] = 'Telegram handle is required.';
    if (!$imo)      $errors[] = 'IMO number is required.';
    if (!$whatsapp) $errors[] = 'WhatsApp number is required.';

    if (!$errors) {
      $upsert = $pdo->prepare(
        "INSERT INTO site_settings (setting_key, setting_value) VALUES (?,?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)"
      );
      $upsert->execute(['contact_telegram', $telegram]);
      $upsert->execute(['contact_imo',      $imo]);
      $upsert->execute(['contact_whatsapp', $whatsapp]);
      $success = 'Contact information updated successfully!';
    }
  }
}


// Current admin info
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$_SESSION['admin_id']]);
$adminUser = $stmt->fetch();

// Current contact settings
$siteSettings = getSiteSettings($pdo);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Settings – RentEthio Admin</title>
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
          <h1>Settings</h1>
          <small>Manage your admin account preferences</small>
        </div>
      </div>
    </div>

    <div class="admin-content">

      <?php if ($success): ?>
      <div class="alert alert-success" data-dismiss="4000">✅ <?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <?php if ($errors): ?>
      <div class="alert alert-error">
        ⚠️
        <?php if (count($errors) === 1): ?>
          <?= htmlspecialchars($errors[0]) ?>
        <?php else: ?>
          <ul style="margin:8px 0 0 16px">
            <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start">

        <!-- ── Account Info ──────────────────────────────────────── -->
        <div class="table-card" style="grid-column:1/-1">
          <div class="table-header">
            <div>
              <h2>Account Information</h2>
              <p>Your current admin account details</p>
            </div>
          </div>
          <div style="padding:24px;display:flex;align-items:center;gap:24px">
            <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent-hover));display:flex;align-items:center;justify-content:center;font-size:2rem;font-weight:700;color:#fff;flex-shrink:0">
              <?= strtoupper(substr($adminUser['username'] ?? 'A', 0, 1)) ?>
            </div>
            <div>
              <div style="font-size:1.2rem;font-weight:700;color:var(--text-primary)"><?= htmlspecialchars($adminUser['username']) ?></div>
              <div style="color:var(--text-muted);font-size:.85rem">Administrator</div>
              <div style="color:var(--text-muted);font-size:.8rem;margin-top:4px">Member since <?= date('F j, Y', strtotime($adminUser['created_at'])) ?></div>
            </div>
          </div>
        </div>

        <!-- ── Change Password ───────────────────────────────────── -->
        <div class="table-card">
          <div class="table-header">
            <div>
              <h2>🔐 Change Password</h2>
              <p>Update your login password</p>
            </div>
          </div>
          <form method="POST" id="passwordForm" style="padding:24px;display:flex;flex-direction:column;gap:18px">
            <input type="hidden" name="action" value="change_password">

            <div class="admin-form-group">
              <label for="current_password">Current Password <span class="req">*</span></label>
              <input type="password" name="current_password" id="current_password"
                     placeholder="Enter your current password" autocomplete="current-password" required>
            </div>

            <div class="admin-form-group">
              <label for="new_password">New Password <span class="req">*</span></label>
              <input type="password" name="new_password" id="new_password"
                     placeholder="Min. 6 characters" autocomplete="new-password" required minlength="6">
            </div>

            <div class="admin-form-group">
              <label for="confirm_password">Confirm New Password <span class="req">*</span></label>
              <input type="password" name="confirm_password" id="confirm_password"
                     placeholder="Re-enter new password" autocomplete="new-password" required minlength="6">
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px">
              🔐 Update Password
            </button>
          </form>
        </div>

        <!-- ── Change Username ───────────────────────────────────── -->
        <div class="table-card">
          <div class="table-header">
            <div>
              <h2>👤 Change Username</h2>
              <p>Update your admin username</p>
            </div>
          </div>
          <form method="POST" id="usernameForm" style="padding:24px;display:flex;flex-direction:column;gap:18px">
            <input type="hidden" name="action" value="change_username">

            <div class="admin-form-group">
              <label for="new_username">New Username <span class="req">*</span></label>
              <input type="text" name="new_username" id="new_username"
                     placeholder="Enter new username"
                     value="<?= htmlspecialchars($adminUser['username']) ?>"
                     autocomplete="username" required>
            </div>

            <div class="admin-form-group">
              <label for="pass_for_username">Confirm with Password <span class="req">*</span></label>
              <input type="password" name="pass_for_username" id="pass_for_username"
                     placeholder="Enter your current password to confirm"
                     autocomplete="current-password" required>
            </div>

            <div style="background:rgba(234,179,8,0.08);border:1px solid rgba(234,179,8,0.25);border-radius:8px;padding:12px;font-size:.82rem;color:var(--text-secondary)">
              ⚠️ Changing your username will update your login credentials immediately.
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:14px">
              👤 Update Username
            </button>
          </form>
        </div>

        <!-- ── Contact Information ─────────────────────────────── -->
        <div class="table-card" style="grid-column:1/-1">
          <div class="table-header">
            <div>
              <h2>📞 Contact Information</h2>
              <p>These details are displayed to renters on the house detail and confirmation pages</p>
            </div>
          </div>
          <form method="POST" id="contactForm" style="padding:24px">
            <input type="hidden" name="action" value="update_contacts">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px">

              <div class="admin-form-group">
                <label for="contact_telegram" style="display:flex;align-items:center;gap:6px">
                  <span style="font-size:1.1rem">✈️</span> Telegram Handle <span class="req">*</span>
                </label>
                <input type="text" name="contact_telegram" id="contact_telegram"
                       placeholder="@your_telegram"
                       value="<?= htmlspecialchars($siteSettings['contact_telegram']) ?>">
                <div class="hint">e.g. @jimma_rent_admin</div>
              </div>

              <div class="admin-form-group">
                <label for="contact_imo" style="display:flex;align-items:center;gap:6px">
                  <span style="font-size:1.1rem">💬</span> IMO Number <span class="req">*</span>
                </label>
                <input type="text" name="contact_imo" id="contact_imo"
                       placeholder="+251 9XX XXX XXX"
                       value="<?= htmlspecialchars($siteSettings['contact_imo']) ?>">
                <div class="hint">Phone number registered on IMO</div>
              </div>

              <div class="admin-form-group">
                <label for="contact_whatsapp" style="display:flex;align-items:center;gap:6px">
                  <span style="font-size:1.1rem">📱</span> WhatsApp Number <span class="req">*</span>
                </label>
                <input type="text" name="contact_whatsapp" id="contact_whatsapp"
                       placeholder="+251 9XX XXX XXX"
                       value="<?= htmlspecialchars($siteSettings['contact_whatsapp']) ?>">
                <div class="hint">International format preferred</div>
              </div>

            </div>

            <div style="margin-top:20px;padding:14px 18px;background:rgba(59,130,246,.06);border:1px solid rgba(59,130,246,.2);border-radius:8px;font-size:.82rem;color:var(--text-secondary);margin-bottom:20px">
              ℹ️ These contacts appear as clickable links on the <strong>House Detail</strong> and <strong>Request Confirmation</strong> pages so renters can reach you directly.
            </div>

            <button type="submit" class="btn btn-primary" style="padding:12px 28px">
              💾 Save Contact Info
            </button>
          </form>
        </div>

        <!-- ── Danger Zone ───────────────────────────────────────── -->
        <div class="table-card" style="grid-column:1/-1;border-color:rgba(239,68,68,0.3)">
          <div class="table-header" style="border-color:rgba(239,68,68,0.15)">
            <div>
              <h2 style="color:var(--danger)">⚠️ Danger Zone</h2>
              <p>Irreversible actions – proceed with caution</p>
            </div>
          </div>
          <div style="padding:24px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px">
            <div>
              <div style="font-weight:600;color:var(--text-primary);margin-bottom:4px">Delete Setup File</div>
              <div style="font-size:.83rem;color:var(--text-muted)">
                If <code style="background:rgba(255,255,255,.06);padding:2px 6px;border-radius:4px">setup.php</code> still exists, delete it to prevent unauthorized re-configuration.
              </div>
            </div>
            <?php if (file_exists(__DIR__ . '/../setup.php')): ?>
            <a href="<?= BASE_URL ?>/admin/delete-setup.php" class="topbar-btn"
               onclick="return confirm('Delete setup.php? This cannot be undone.')"
               style="background:rgba(239,68,68,0.1);border-color:rgba(239,68,68,0.4);color:var(--danger)">
              🗑️ Delete setup.php
            </a>
            <?php else: ?>
            <span style="font-size:.83rem;color:var(--success)">✅ setup.php already removed</span>
            <?php endif; ?>
          </div>
        </div>

      </div><!-- /grid -->
    </div><!-- /content -->
  </main>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
</body>
</html>