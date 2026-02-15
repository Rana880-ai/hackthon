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
$review_id = $_POST['review_id'] ?? 0;

if (!$review_id) {
    echo json_encode(['success' => false, 'message' => 'Review ID required']);
    exit;
}

$result = likeBrandReview($review_id, $user_id);
echo json_encode(['success' => true] + $result);
?>