<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

global $db;
$user_id = $_SESSION['user_id'];
$product_id = $_POST['product_id'] ?? 0;
$question = $_POST['question'] ?? '';

$result = $db->insert("INSERT INTO product_questions (product_id, user_id, question) 
                      VALUES (?, ?, ?)", 
                      [$product_id, $user_id, $question]);

if ($result) {
    echo json_encode(['success' => true, 'message' => 'Question submitted']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit question']);
}
?>