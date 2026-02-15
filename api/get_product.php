<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID required']);
    exit;
}

$product = getProduct($_GET['id']);

if ($product) {
    echo json_encode([
        'success' => true,
        'data' => $product
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Product not found'
    ]);
}
?>