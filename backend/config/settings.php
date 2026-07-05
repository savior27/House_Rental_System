<?php
// ============================================================
// Shared helper: Jimma area list + site settings loader
// Included by any page that needs these.
// ============================================================

/**
 * The 15 official Jimma neighborhoods used across the system.
 * This is the single source-of-truth — never duplicate this list elsewhere.
 */
if (!defined('JIMMA_AREAS')) {
    define('JIMMA_AREAS', [
        'Seto Semero',
        'Ginjo',
        'Bacho Bore',
        'Mendera Kochi',
        'Awetu',
        'Hermata',
        'Ginjo Guduru',
        'Jiren',
        'Kito Furdisa',
        'Qochi',
        'Bochi',
        'Odaa',
        'Hirmata',
        'Agaro Road side area',
        'Mendera',
    ]);
}

/**
 * Load all key-value rows from site_settings into an associative array.
 * Returns an array with defaults if the table doesn't exist yet.
 */
function getSiteSettings(PDO $pdo): array {
    $defaults = [
        'contact_telegram' => '@your_telegram',
        'contact_imo'      => '+0000000000',
        'contact_whatsapp' => '+0000000000',
    ];
    try {
        $rows = $pdo->query('SELECT `setting_key`, `setting_value` FROM site_settings')->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return array_merge($defaults, $settings);
    } catch (Exception $e) {
        return $defaults;
    }
}