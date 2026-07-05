<?php
// ============================================================
// Language Loader — session-based language switching
// Provides the global t() helper function.
// Include this BEFORE any output.
// ============================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Accept ?lang= switch ─────────────────────────────────────
$_allowed_langs = ['en', 'am', 'orm'];
if (!empty($_GET['lang']) && in_array($_GET['lang'], $_allowed_langs)) {
    $_SESSION['lang'] = $_GET['lang'];
    // Strip ?lang= from URL and redirect cleanly
    $redirectUrl = strtok($_SERVER['REQUEST_URI'], '?');
    $query       = $_GET;
    unset($query['lang']);
    if ($query) $redirectUrl .= '?' . http_build_query($query);
    header('Location: ' . $redirectUrl);
    exit;
}

// ── Determine active language ────────────────────────────────
$GLOBALS['_lang_code'] = $_SESSION['lang'] ?? 'en';
if (!in_array($GLOBALS['_lang_code'], $_allowed_langs)) {
    $GLOBALS['_lang_code'] = 'en';
}

// ── Load strings ─────────────────────────────────────────────
$_lang_file = __DIR__ . '/' . $GLOBALS['_lang_code'] . '.php';
if (!file_exists($_lang_file)) {
    $_lang_file = __DIR__ . '/en.php';
}
$GLOBALS['_lang_strings'] = require $_lang_file;

// ── Always merge with English as fallback ────────────────────
if ($GLOBALS['_lang_code'] !== 'en') {
    $GLOBALS['_lang_en'] = require __DIR__ . '/en.php';
    $GLOBALS['_lang_strings'] = array_merge($GLOBALS['_lang_en'], $GLOBALS['_lang_strings']);
}

/**
 * Translate a key. Falls back to the key name if not found.
 */
function t(string $key): string {
    return $GLOBALS['_lang_strings'][$key] ?? $key;
}

/**
 * Return the current language code: 'en', 'am', or 'orm'.
 */
function lang(): string {
    return $GLOBALS['_lang_code'];
}