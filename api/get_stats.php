<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

global $db;

// Get total approved brands
$total_brands = $db->selectOne("SELECT COUNT(*) as count FROM brands WHERE approval_status = 'approved'")['count'] ?? 0;

// Get total approved products
$total_products = $db->selectOne("SELECT COUNT(*) as count FROM products WHERE is_active = 1")['count'] ?? 0;

// Get total users
$total_users = $db->selectOne("SELECT COUNT(*) as count FROM users")['count'] ?? 0;

// Get total cities
$total_cities = $db->selectOne("SELECT COUNT(DISTINCT location) as count FROM brands WHERE approval_status = 'approved'")['count'] ?? 0;

echo json_encode([
    'success' => true,
    'data' => [
        'total_brands' => $total_brands,
        'total_products' => $total_products,
        'total_users' => $total_users,
        'total_cities' => $total_cities
    ]
]);
?>