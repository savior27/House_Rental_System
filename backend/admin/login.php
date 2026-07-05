<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

// Already logged in → redirect to dashboard
if (isAdminLoggedIn()) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$error    = '';
$warning  = '';
$clientIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
// Sanitize IP (take first value if comma-separated)
$clientIp = trim(explode(',', $clientIp)[0]);

// Session timeout notice
if (!empty($_GET['timeout'])) {
    $warning = 'Your session expired due to inactivity. Please sign in again.';
}

// Generate CSRF token
$csrfToken = generateCsrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF validation
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!validateCsrf($submittedToken)) {
        $error = 'Invalid security token. Please refresh the page and try again.';
    } elseif (isLockedOut($clientIp)) {
        $error = 'Too many failed login attempts. Please wait 15 minutes before trying again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username && $password) {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                clearFailedAttempts($clientIp);
                loginAdmin((int)$user['id'], $user['username']);
                header('Location: ' . BASE_URL . '/admin/dashboard.php');
                exit;
            } else {
                recordFailedAttempt($clientIp);
                $remaining = remainingAttempts($clientIp);
                if ($remaining <= 0) {
                    $error = 'Too many failed attempts. Your IP is now locked for 15 minutes.';
                } elseif ($remaining <= 2) {
                    $error = 'Invalid username or password. ' . $remaining . ' attempt' . ($remaining === 1 ? '' : 's') . ' remaining before lockout.';
                } else {
                    $error = 'Invalid username or password. Please try again.';
                }
            }
        } else {
            $error = 'Both fields are required.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login – RentEthio</title>
  <link rel="stylesheet" href="<?= FRONTEND_URL ?>/styles/admin.css">
</head>
<body>
<div class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="logo-icon">🏠</div>
      <h1>RentEthio Admin</h1>
      <p>Sign in to manage your rental platform</p>
    </div>

    <?php if ($warning): ?>
    <div class="alert alert-warning" data-dismiss="6000">⏱️ <?= htmlspecialchars($warning) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="alert alert-error" data-dismiss="7000">🚫 <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!isLockedOut($clientIp)): ?>
    <form method="POST" id="loginForm" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <div class="admin-form-group">
        <label for="username">Username <span class="req">*</span></label>
        <input type="text" name="username" id="username" placeholder="admin"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               autocomplete="username" required autofocus>
      </div>
      <div class="admin-form-group">
        <label for="password">Password <span class="req">*</span></label>
        <div style="position:relative">
          <input type="password" name="password" id="password" placeholder="••••••••"
                 autocomplete="current-password" required id="passwordField">
          <button type="button" onclick="togglePw()" title="Show/hide password"
                  style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:1rem;color:var(--text-muted);padding:4px">👁</button>
        </div>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:8px;padding:14px">
        Sign In →
      </button>
    </form>
    <?php else: ?>
    <div style="text-align:center;padding:24px 0;color:var(--text-muted);font-size:.9rem">
      🔒 Login is locked for 15 minutes due to repeated failed attempts.<br>
      <span style="font-size:.8rem">Please try again later.</span>
    </div>
    <?php endif; ?>

    <p style="text-align:center;margin-top:24px;font-size:.8rem;color:var(--text-muted)">
      <a href="<?= BASE_URL ?>/" style="color:var(--text-muted)">← Back to Website</a>
    </p>
  </div>
</div>
<script src="<?= FRONTEND_URL ?>/scripts/admin.js"></script>
<script>
function togglePw() {
  var f = document.getElementById('password');
  f.type = f.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>