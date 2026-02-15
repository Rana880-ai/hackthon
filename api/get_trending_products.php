<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 4;

global $db;

// Get trending products (only from approved brands)
$products = $db->select("SELECT p.*, b.name as brand_name, b.logo as brand_logo,
                        (p.views + (p.clicks * 2)) as trending_score 
                        FROM products p 
                        JOIN brands b ON p.brand_id = b.id 
                        WHERE p.is_active = 1 AND b.approval_status = 'approved'
                        ORDER BY trending_score DESC 
                        LIMIT ?", [$limit]);

echo json_encode([
    'success' => true,
    'data' => $products
]);
?>