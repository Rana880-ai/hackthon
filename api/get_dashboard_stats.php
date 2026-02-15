<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

if (!isset($_GET['brand_id'])) {
    echo json_encode(['success' => false, 'message' => 'Brand ID required']);
    exit;
}

$stats = getBrandDashboardStats($_GET['brand_id']);

echo json_encode([
    'success' => true,
    'data' => $stats
]);
?>