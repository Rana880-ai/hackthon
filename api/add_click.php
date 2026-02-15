<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

if (!isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID required']);
    exit;
}

addProductClick($_POST['product_id']);

echo json_encode([
    'success' => true,
    'message' => 'Click recorded'
]);
?>