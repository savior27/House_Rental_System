<?php
/**
 * AJAX endpoint: returns the count of available houses in a specific Jimma area.
 * Called by JavaScript on the houses filter dropdown and index hero search.
 *
 * GET params:
 *   area  (string) – must be one of the 15 predefined JIMMA_AREAS
 *   all   (1|0)   – if 1, include rented houses in the count (default: available only)
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/settings.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$area    = trim($_GET['area'] ?? '');
$showAll = (isset($_GET['all']) && $_GET['all'] === '1');

// Validate area against the allowed list
if (!$area || !in_array($area, JIMMA_AREAS, true)) {
    echo json_encode(['count' => 0, 'available' => 0, 'total' => 0, 'area' => '']);
    exit;
}

// Count available houses
$stmtAvail = $pdo->prepare("SELECT COUNT(*) FROM houses WHERE city = 'Jimma' AND area = ? AND status = 'available'");
$stmtAvail->execute([$area]);
$available = (int)$stmtAvail->fetchColumn();

// Count all (including rented)
$stmtAll = $pdo->prepare("SELECT COUNT(*) FROM houses WHERE city = 'Jimma' AND area = ?");
$stmtAll->execute([$area]);
$total = (int)$stmtAll->fetchColumn();

echo json_encode([
    'area'      => $area,
    'available' => $available,
    'total'     => $total,
    'count'     => $showAll ? $total : $available,
]);