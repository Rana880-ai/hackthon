<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

if (!isset($_POST['product_id'])) {
    echo json_encode(['success' => false, 'message' => 'Product ID required']);
    exit;
}

addProductView($_POST['product_id']);

echo json_encode([
    'success' => true,
    'message' => 'View recorded'
]);
?>