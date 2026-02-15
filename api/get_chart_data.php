<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if logged in
if (!isset($_SESSION['brand_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$brand_id = $_SESSION['brand_id'];
$days = isset($_GET['days']) ? intval($_GET['days']) : 30;

$chart_data = getChartData($brand_id, $days);

echo json_encode([
    'success' => true,
    'labels' => $chart_data['labels'],
    'views' => $chart_data['views'],
    'clicks' => $chart_data['clicks']
]);
exit;
?>