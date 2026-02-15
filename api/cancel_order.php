<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = $_POST['order_id'] ?? 0;

global $db;

// Check if order exists and belongs to user
$order = $db->selectOne("SELECT * FROM orders WHERE id = ? AND user_id = ?", [$order_id, $user_id]);

if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

// Check if order can be cancelled
if (!in_array($order['status'], ['pending', 'processing'])) {
    echo json_encode(['success' => false, 'message' => 'This order cannot be cancelled']);
    exit;
}

// Update order status
$db->update("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$order_id]);

// Add to status history
$db->insert("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'cancelled', 'Cancelled by customer')", 
            [$order_id]);

echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
?>