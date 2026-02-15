<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$review_id = $_POST['review_id'] ?? 0;
$type = $_POST['type'] ?? 'like';

$result = reactToReview($review_id, $user_id, $type);
echo json_encode(['success' => true] + $result);
?>