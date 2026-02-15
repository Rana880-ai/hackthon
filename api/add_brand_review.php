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
$brand_id = $_POST['brand_id'] ?? 0;
$rating = $_POST['rating'] ?? 0;
$title = $_POST['title'] ?? '';
$review = $_POST['review'] ?? '';
$communication_rating = $_POST['communication_rating'] ?? null;
$shipping_rating = $_POST['shipping_rating'] ?? null;
$quality_rating = $_POST['quality_rating'] ?? null;

if (!$brand_id || !$rating) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Handle image uploads
$images = [];
if (!empty($_FILES['images']['name'][0])) {
    $upload_dir = '../assets/uploads/brand_reviews/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            if (move_uploaded_file($tmp_name, $upload_dir . $filename)) {
                $images[] = 'assets/uploads/brand_reviews/' . $filename;
            }
        }
    }
}

$result = addBrandReview($brand_id, $user_id, [
    'rating' => $rating,
    'title' => $title,
    'review' => $review,
    'communication_rating' => $communication_rating,
    'shipping_rating' => $shipping_rating,
    'quality_rating' => $quality_rating,
    'images' => $images
]);

echo json_encode($result);
?>