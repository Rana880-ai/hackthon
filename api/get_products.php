<?php
header('Content-Type: application/json');
require_once '../includes/functions.php';

$filters = [
    'category' => $_GET['category'] ?? null,
    'location' => $_GET['location'] ?? null,
    'min_price' => $_GET['min_price'] ?? null,
    'max_price' => $_GET['max_price'] ?? null,
    'search' => $_GET['search'] ?? null,
    'limit' => $_GET['limit'] ?? null
];

$products = getProducts($filters);

echo json_encode([
    'success' => true,
    'data' => $products
]);
?>