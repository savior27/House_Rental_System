<?php
$root = 'c:/xampp/htdocs/rent';
$recover = "$root/recover";

function replaceInFile($file, $replacements) {
    if (!file_exists($file)) return;
    $content = file_get_contents($file);
    $content = str_replace(array_keys($replacements), array_values($replacements), $content);
    file_put_contents($file, $content);
}

// 1. Delete corrupted frontend/.htaccess and root index.php
@unlink("$root/frontend/.htaccess");
@unlink("$root/index.php");

// 2. Map old files to new files
$moves = [
    'config/db.php' => 'backend/config/db.php',
    'config/auth.php' => 'backend/config/auth.php',
    'includes/settings.php' => 'backend/config/settings.php',
    
    // Components (only copy if they don't exist in frontend/components to not overwrite user's work)
    'includes/header.php' => 'frontend/components/header.php',
    'includes/footer.php' => 'frontend/components/footer.php',
    'includes/admin-sidebar.php' => 'frontend/components/admin-sidebar.php',
    
    'api/area-count.php' => 'backend/api/area-count.php',
    'lang/loader.php' => 'frontend/lang/loader.php',
    'lang/en.php' => 'frontend/lang/en.php',
    'lang/am.php' => 'frontend/lang/am.php',
    'lang/orm.php' => 'frontend/lang/orm.php',
    
    'index.php' => 'frontend/pages/index.php',
    'houses.php' => 'frontend/pages/houses.php',
    'house-detail.php' => 'frontend/pages/house-detail.php',
    'request-success.php' => 'frontend/pages/request-success.php',
    
    'admin/dashboard.php' => 'backend/admin/dashboard.php',
    'admin/login.php' => 'backend/admin/login.php',
    'admin/logout.php' => 'backend/admin/logout.php',
    'admin/houses.php' => 'backend/admin/houses.php',
    'admin/house-add.php' => 'backend/admin/house-add.php',
    'admin/house-edit.php' => 'backend/admin/house-edit.php',
    'admin/requests.php' => 'backend/admin/requests.php',
    'admin/request-detail.php' => 'backend/admin/request-detail.php',
    'admin/service-charges.php' => 'backend/admin/service-charges.php',
    'admin/settings.php' => 'backend/admin/settings.php',
    
    'database/schema.sql' => 'backend/database/schema.sql',
];

foreach ($moves as $old => $new) {
    if (file_exists("$recover/$old")) {
        $target = "$root/$new";
        @mkdir(dirname($target), 0777, true);
        if (strpos($new, 'components/') !== false && file_exists($target)) {
            // Skip replacing user's components if they exist
        } else {
            copy("$recover/$old", $target);
        }
    }
}

// 3. Path Replacements

// Public Pages
$publicPages = ['index.php', 'houses.php', 'house-detail.php', 'request-success.php'];
foreach ($publicPages as $page) {
    replaceInFile("$root/frontend/pages/$page", [
        "__DIR__ . '/config/db.php'" => "__DIR__ . '/../../backend/config/db.php'",
        "__DIR__ . '/includes/settings.php'" => "__DIR__ . '/../../backend/config/settings.php'",
        "__DIR__ . '/lang/loader.php'" => "__DIR__ . '/../lang/loader.php'",
        "__DIR__ . '/includes/header.php'" => "__DIR__ . '/../components/header.php'",
        "__DIR__ . '/includes/footer.php'" => "__DIR__ . '/../components/footer.php'",
        "header('Location: index.php')" => "header('Location: ' . BASE_URL . '/')",
    ]);
}

// Admin Pages
$adminPages = ['dashboard.php', 'login.php', 'logout.php', 'houses.php', 'house-add.php', 'house-edit.php', 'requests.php', 'request-detail.php', 'service-charges.php', 'settings.php'];
foreach ($adminPages as $page) {
    replaceInFile("$root/backend/admin/$page", [
        "__DIR__ . '/../includes/settings.php'" => "__DIR__ . '/../config/settings.php'",
        "__DIR__ . '/../includes/admin-sidebar.php'" => "__DIR__ . '/../../frontend/components/admin-sidebar.php'",
        "BASE_URL . '/assets/css/admin.css'" => "BASE_URL . '/frontend/styles/admin.css'",
        "BASE_URL . '/assets/js/admin.js'" => "BASE_URL . '/frontend/scripts/admin.js'",
        "BASE_URL . '/index.php'" => "BASE_URL . '/'",
        "BASE_URL . '/house-detail.php'" => "BASE_URL . '/house-detail.php'",
    ]);
}

// Components
$components = ['header.php', 'footer.php', 'admin-sidebar.php', 'house-card.php', 'page-hero.php'];
foreach ($components as $comp) {
    replaceInFile("$root/frontend/components/$comp", [
        "__DIR__ . '/../config/db.php'" => "__DIR__ . '/../../backend/config/db.php'",
        "__DIR__ . '/../lang/loader.php'" => "__DIR__ . '/../lang/loader.php'",
        "/assets/css/style.css" => "/frontend/styles/style.css",
        "/assets/js/main.js" => "/frontend/scripts/main.js",
        "href=\"index.php\"" => "href=\"" . "<?= BASE_URL ?>/" . "\"",
        "href=\"houses.php\"" => "href=\"" . "<?= BASE_URL ?>/houses.php" . "\"",
        "href=\"<?= BASE_URL ?>/index.php\"" => "href=\"<?= BASE_URL ?>/\"",
    ]);
}

// Config
replaceInFile("$root/backend/config/db.php", [
    "__DIR__ . '/../uploads/'" => "__DIR__ . '/../../uploads/'",
]);
replaceInFile("$root/backend/config/auth.php", [
    "BASE_URL . '/admin/login.php'" => "BASE_URL . '/admin/login.php'",
]);

// API
replaceInFile("$root/backend/api/area-count.php", [
    "__DIR__ . '/../config/db.php'" => "__DIR__ . '/../config/db.php'",
    "__DIR__ . '/../includes/settings.php'" => "__DIR__ . '/../config/settings.php'",
]);

echo "Migration completed.\n";
