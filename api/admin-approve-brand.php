<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$brand_id = $_POST['brand_id'] ?? 0;
$action = $_POST['action'] ?? '';
$reason = $_POST['reason'] ?? '';

if (!$brand_id || !in_array($action, ['approve', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

global $db;

// Get brand details
$brand = $db->selectOne("SELECT * FROM brands WHERE id = ?", [$brand_id]);
if (!$brand) {
    echo json_encode(['success' => false, 'message' => 'Brand not found']);
    exit;
}

if ($action == 'approve') {
    // Approve brand
    $db->update("UPDATE brands SET approval_status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?", 
                [$_SESSION['admin_id'], $brand_id]);
    
    // Send notification to brand (you can implement email later)
    // sendBrandApprovalEmail($brand['email'], $brand['name']);
    
    // Log action
    $db->insert("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) 
                VALUES (?, 'approve_brand', 'brand', ?, ?, ?)",
                [$_SESSION['admin_id'], $brand_id, json_encode(['brand_name' => $brand['name']]), $_SERVER['REMOTE_ADDR']]);
    
    echo json_encode(['success' => true, 'message' => 'Brand approved successfully']);
    
} else {
    // Reject brand
    $db->update("UPDATE brands SET approval_status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ? WHERE id = ?", 
                [$_SESSION['admin_id'], $reason, $brand_id]);
    
    // Log action
    $db->insert("INSERT INTO admin_logs (admin_id, action, target_type, target_id, details, ip_address) 
                VALUES (?, 'reject_brand', 'brand', ?, ?, ?)",
                [$_SESSION['admin_id'], $brand_id, json_encode(['brand_name' => $brand['name'], 'reason' => $reason]), $_SERVER['REMOTE_ADDR']]);
    
    echo json_encode(['success' => true, 'message' => 'Brand rejected']);
}
?>