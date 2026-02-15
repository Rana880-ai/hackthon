<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 4;

global $db;

// Get featured brands (only approved)
$brands = $db->select("SELECT b.*, COUNT(p.id) as products_count 
                       FROM brands b 
                       LEFT JOIN products p ON b.id = p.brand_id 
                       WHERE b.approval_status = 'approved' AND b.is_featured = 1
                       GROUP BY b.id 
                       ORDER BY b.rating DESC 
                       LIMIT ?", [$limit]);

echo json_encode([
    'success' => true,
    'data' => $brands
]);
?>