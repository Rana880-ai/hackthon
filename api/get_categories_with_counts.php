<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

global $db;

// Get categories with product counts (from approved products only)
$categories = $db->select("SELECT p.category, COUNT(*) as count 
                           FROM products p
                           JOIN brands b ON p.brand_id = b.id
                           WHERE p.is_active = 1 AND b.approval_status = 'approved'
                           GROUP BY p.category 
                           ORDER BY count DESC");

echo json_encode([
    'success' => true,
    'data' => $categories
]);
?>