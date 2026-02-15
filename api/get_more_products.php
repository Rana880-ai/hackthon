<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Get filters from URL
$filters = [
    'search' => $_GET['search'] ?? '',
    'category' => $_GET['category'] ?? '',
    'location' => $_GET['location'] ?? '',
    'min_price' => $_GET['min_price'] ?? '',
    'max_price' => $_GET['max_price'] ?? '',
    'brand' => $_GET['brand'] ?? '',
    'sort' => $_GET['sort'] ?? 'trending',
    'page' => $_GET['page'] ?? 1,
    'limit' => 12,
    'ajax' => 1
];

$products = getProductsWithFilters($filters);

echo json_encode([
    'success' => true,
    'products' => $products,
    'page' => $filters['page']
]);
exit;
?>