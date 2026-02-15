<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'] ?? 0;

$existing = $db->selectOne("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", 
                           [$user_id, $product_id]);

if ($existing) {
    $db->delete("DELETE FROM wishlists WHERE id = ?", [$existing['id']]);
    echo json_encode(['success' => true, 'action' => 'removed']);
} else {
    $db->insert("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)", 
               [$user_id, $product_id]);
    echo json_encode(['success' => true, 'action' => 'added']);
}
?>