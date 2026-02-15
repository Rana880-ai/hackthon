<?php
require_once '../includes/config.php';
require_once '../includes/database.php';
require_once '../includes/functions.php';

// Enable error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set headers for JSON response and CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Check if user is logged in
if (!isset($_SESSION['brand_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Please login first',
        'redirect' => '../login.php'
    ]);
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method. Please use POST.'
    ]);
    exit;
}

// Get form data
$brand_id = $_SESSION['brand_id'];
$name = isset($_POST['name']) ? trim($_POST['name']) : '';
$price = isset($_POST['price']) ? floatval($_POST['price']) : 0;
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$category = isset($_POST['category']) ? $_POST['category'] : '';
$location = isset($_POST['location']) ? trim($_POST['location']) : '';
$redirect_url = isset($_POST['redirect_url']) ? trim($_POST['redirect_url']) : '';
$in_stock = isset($_POST['in_stock']) ? 1 : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

// Debug log
error_log("Add product attempt - Brand ID: $brand_id, Name: $name, Price: $price");

// Validate required fields
$errors = [];

if (empty($name)) {
    $errors[] = 'Product name is required';
}

if ($price <= 0) {
    $errors[] = 'Valid price greater than 0 is required';
}

if (empty($description)) {
    $errors[] = 'Product description is required';
}

if (empty($category)) {
    $errors[] = 'Category is required';
}

if (empty($location)) {
    $errors[] = 'Location is required';
}

// If there are validation errors
if (!empty($errors)) {
    echo json_encode([
        'success' => false,
        'message' => implode('<br>', $errors)
    ]);
    exit;
}

// Handle image upload
$image_path = null;

if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
    $upload_dir = '../assets/uploads/products/';
    
    // Create directory if it doesn't exist
    if (!file_exists($upload_dir)) {
        if (!mkdir($upload_dir, 0777, true)) {
            error_log("Failed to create upload directory: $upload_dir");
            echo json_encode([
                'success' => false,
                'message' => 'Failed to create upload directory'
            ]);
            exit;
        }
    }
    
    // Check if directory is writable
    if (!is_writable($upload_dir)) {
        error_log("Upload directory not writable: $upload_dir");
        echo json_encode([
            'success' => false,
            'message' => 'Upload directory is not writable'
        ]);
        exit;
    }
    
    $file_info = pathinfo($_FILES['image']['name']);
    $file_extension = strtolower($file_info['extension'] ?? '');
    $filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_path = $upload_dir . $filename;
    
    // Validate file type
    $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($file_extension, $allowed_types)) {
        echo json_encode([
            'success' => false,
            'message' => 'Invalid file type. Only JPG, JPEG, PNG, GIF, and WEBP are allowed.'
        ]);
        exit;
    }
    
    // Validate file size (max 2MB)
    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        echo json_encode([
            'success' => false,
            'message' => 'File size too large. Maximum size is 2MB.'
        ]);
        exit;
    }
    
    // Move uploaded file
    if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
        $image_path = 'assets/uploads/products/' . $filename;
        error_log("Image uploaded successfully: $image_path");
    } else {
        error_log("Failed to move uploaded file. Error: " . $_FILES['image']['error']);
        echo json_encode([
            'success' => false,
            'message' => 'Failed to upload image. Please try again.'
        ]);
        exit;
    }
}

// Insert product into database
global $db;

try {
    // Check if database connection is working
    if (!$db || !$db->getConnection()) {
        error_log("Database connection failed");
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed'
        ]);
        exit;
    }
    
    // Generate slug from name
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
    
    $sql = "INSERT INTO products (
        brand_id, 
        name, 
        slug,
        price, 
        description, 
        category, 
        location, 
        image, 
        redirect_url,
        in_stock,
        quantity,
        views,
        clicks,
        created_at
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, NOW())";
    
    $params = [
        $brand_id,
        $name,
        $slug,
        $price,
        $description,
        $category,
        $location,
        $image_path,
        $redirect_url,
        $in_stock,
        $quantity
    ];
    
    error_log("Executing SQL: " . $sql);
    error_log("Params: " . json_encode($params));
    
    $product_id = $db->insert($sql, $params);
    
    if ($product_id) {
        error_log("Product added successfully. ID: $product_id");
        
        echo json_encode([
            'success' => true,
            'message' => 'Product added successfully!',
            'product_id' => $product_id,
            'product' => [
                'id' => $product_id,
                'name' => $name,
                'price' => $price,
                'image' => $image_path
            ]
        ]);
    } else {
        error_log("Failed to insert product into database");
        echo json_encode([
            'success' => false,
            'message' => 'Failed to add product to database. Please try again.'
        ]);
    }
} catch (Exception $e) {
    error_log("Exception in add_product.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}

exit;
?>