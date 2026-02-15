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
$rating = $_POST['rating'] ?? 0;
$title = $_POST['title'] ?? '';
$review = $_POST['review'] ?? '';
$pros = $_POST['pros'] ?? '';
$cons = $_POST['cons'] ?? '';

// Handle image uploads
$images = [];
if (!empty($_FILES['images']['name'][0])) {
    $upload_dir = '../assets/uploads/reviews/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
        if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
            $ext = pathinfo($_FILES['images']['name'][$key], PATHINFO_EXTENSION);
            $filename = uniqid() . '.' . $ext;
            move_uploaded_file($tmp_name, $upload_dir . $filename);
            $images[] = 'assets/uploads/reviews/' . $filename;
        }
    }
}

$result = addProductReview($product_id, $user_id, [
    'rating' => $rating,
    'title' => $title,
    'review' => $review,
    'pros' => $pros,
    'cons' => $cons,
    'images' => $images
]);

echo json_encode($result);
?>