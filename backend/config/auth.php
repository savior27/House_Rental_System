<?php
// ============================================================
// Auth Helpers – Session-based Admin Auth + Security
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    // Harden session cookie
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,          // set true in production HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── Session timeout (30 min of inactivity) ───────────────────
define('SESSION_TIMEOUT', 1800); // 30 minutes

// ── Login rate-limiting (flat-file, no DB dependency) ────────
define('LOCKOUT_MAX_ATTEMPTS', 5);
define('LOCKOUT_WINDOW',       900);   // 15 minutes
define('LOCKOUT_FILE_DIR',     sys_get_temp_dir());

/**
 * Return the lockout file path for a given IP.
 */
function _lockout_file(string $ip): string {
    return LOCKOUT_FILE_DIR . '/rent_lock_' . md5($ip) . '.json';
}

/**
 * Check whether the given IP is currently locked out.
 */
function isLockedOut(string $ip): bool {
    $file = _lockout_file($ip);
    if (!file_exists($file)) return false;
    $data = json_decode(file_get_contents($file), true);
    if (!$data) return false;
    // Purge expired window
    $now = time();
    $data['attempts'] = array_filter($data['attempts'] ?? [], fn($t) => ($now - $t) < LOCKOUT_WINDOW);
    file_put_contents($file, json_encode($data), LOCK_EX);
    return count($data['attempts']) >= LOCKOUT_MAX_ATTEMPTS;
}

/**
 * Record a failed login attempt for the given IP.
 */
function recordFailedAttempt(string $ip): void {
    $file = _lockout_file($ip);
    $data = file_exists($file) ? (json_decode(file_get_contents($file), true) ?? []) : [];
    $now  = time();
    // Prune old entries
    $data['attempts'] = array_values(array_filter($data['attempts'] ?? [], fn($t) => ($now - $t) < LOCKOUT_WINDOW));
    $data['attempts'][] = $now;
    file_put_contents($file, json_encode($data), LOCK_EX);
}

/**
 * Clear lockout record on successful login.
 */
function clearFailedAttempts(string $ip): void {
    $file = _lockout_file($ip);
    if (file_exists($file)) @unlink($file);
}

/**
 * How many attempts remain before lockout.
 */
function remainingAttempts(string $ip): int {
    $file = _lockout_file($ip);
    if (!file_exists($file)) return LOCKOUT_MAX_ATTEMPTS;
    $data = json_decode(file_get_contents($file), true);
    $now  = time();
    $count = count(array_filter($data['attempts'] ?? [], fn($t) => ($now - $t) < LOCKOUT_WINDOW));
    return max(0, LOCKOUT_MAX_ATTEMPTS - $count);
}

/**
 * Require admin to be logged in, with session timeout check.
 */
function requireAdmin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    // Timeout check
    if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logoutAdmin();
        header('Location: ' . BASE_URL . '/admin/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Check if admin is logged in (without timeout enforcement).
 */
function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']);
}

/**
 * Log in the admin user.
 */
function loginAdmin(int $id, string $username): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']       = $id;
    $_SESSION['admin_username'] = $username;
    $_SESSION['last_activity']  = time();
}

/**
 * Log out the admin user.
 */
function logoutAdmin(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Generate a CSRF token and store it in the session.
 */
function generateCsrf(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a submitted CSRF token.
 */
function validateCsrf(string $token): bool {
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}