<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$product = getProduct($product_id);

if (!$product) {
    header('Location: products.php');
    exit;
}

// Track view with detailed analytics
trackProductView($product_id, $_SESSION['user_id'] ?? null);

// Get review stats
$review_stats = getProductReviewStats($product_id);

// Get reviews with pagination
$page = isset($_GET['review_page']) ? intval($_GET['review_page']) : 1;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$reviews = getProductReviews($product_id, $page, 5, $sort);

// Get questions
$questions = getProductQuestions($product_id);

// Get similar products recommendations (same category)
$similar_products = getSimilarProducts($product_id, 4);

// Get also viewed products
$also_viewed = getAlsoViewedProducts($product_id, 4);

// Get personalized recommendations for user
$personalized = [];
if (isset($_SESSION['user_id'])) {
    $personalized = getPersonalizedProductRecommendations($_SESSION['user_id'], 4);
}

// Get trending products
$trending_products = getTrendingProducts(4);

// Check if in wishlist
$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    global $db;
    $wishlist = $db->selectOne("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", 
                               [$_SESSION['user_id'], $product_id]);
    $in_wishlist = !empty($wishlist);
}

// Check if user can review
$can_review = false;
$user_review = null;
$user_purchased = false;

if (isset($_SESSION['user_id'])) {
    $user_review = $db->selectOne("SELECT * FROM product_reviews 
                                   WHERE product_id = ? AND user_id = ?", 
                                   [$product_id, $_SESSION['user_id']]);
    
    // Check if user purchased this product
    $purchased = $db->selectOne("SELECT id FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id 
                                 WHERE o.user_id = ? AND oi.product_id = ? 
                                 AND o.status = 'delivered'", 
                                 [$_SESSION['user_id'], $product_id]);
    $user_purchased = !empty($purchased);
    
    $can_review = !$user_review && $user_purchased;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - <?php echo htmlspecialchars($product['brand_name']); ?> | Egyptian Brands</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Lightbox for images -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #198754;
            --primary-dark: #146c43;
        }
        
        .product-gallery {
            position: sticky;
            top: 100px;
        }
        
        .main-image-container {
            position: relative;
            overflow: hidden;
            border-radius: 15px;
            cursor: zoom-in;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .main-image {
            width: 100%;
            height: 450px;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .main-image:hover {
            transform: scale(1.05);
        }
        
        .thumbnail-images {
            display: flex;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        
        .thumbnail {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            opacity: 0.7;
            transition: all 0.3s;
            border: 2px solid transparent;
        }
        
        .thumbnail:hover, .thumbnail.active {
            opacity: 1;
            border-color: var(--primary-color);
            transform: translateY(-2px);
        }
        
        .badge-made-in-egypt {
            position: absolute;
            top: 20px;
            right: 20px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: bold;
            z-index: 10;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .badge-discount {
            position: absolute;
            top: 20px;
            left: 20px;
            background: linear-gradient(135deg, #dc3545, #b02a37);
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: bold;
            z-index: 10;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        
        .rating-stars {
            color: #ffc107;
            font-size: 1.1rem;
        }
        
        .rating-stars-lg {
            font-size: 1.5rem;
        }
        
        .rating-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            overflow: hidden;
            margin: 5px 0;
        }
        
        .rating-bar-fill {
            height: 100%;
            background: var(--primary-color);
        }
        
        .review-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            background: white;
        }
        
        .review-card:hover {
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        
        .review-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .review-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .review-image:hover {
            transform: scale(1.1);
            box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        }
        
        .verified-badge {
            background: var(--primary-color);
            color: white;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .pros-cons {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
        }
        
        .pros {
            color: var(--primary-color);
        }
        
        .cons {
            color: #dc3545;
        }
        
        .question-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .answer-card {
            background: white;
            border-left: 3px solid var(--primary-color);
            padding: 10px 15px;
            margin-left: 30px;
            margin-top: 10px;
            border-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .wishlist-btn.active {
            background: #dc3545;
            color: white;
            border-color: #dc3545;
        }
        
        .share-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: all 0.3s;
        }
        
        .share-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        }
        
        .share-facebook { background: #3b5998; }
        .share-twitter { background: #1da1f2; }
        .share-whatsapp { background: #25d366; }
        .share-pinterest { background: #bd081c; }
        
        .specs-table {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        
        .specs-table td {
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        
        .specs-table tr:last-child td {
            border-bottom: none;
        }
        
        .specs-label {
            font-weight: 600;
            color: #495057;
            width: 40%;
        }
        
        .recommendation-card {
            transition: all 0.3s;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
            height: 100%;
            background: white;
        }
        
        .recommendation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(25,135,84,0.15);
        }
        
        .recommendation-card .product-image-sm {
            height: 150px;
            object-fit: cover;
            transition: transform 0.5s;
        }
        
        .recommendation-card:hover .product-image-sm {
            transform: scale(1.1);
        }
        
        .section-header {
            margin-bottom: 30px;
            position: relative;
        }
        
        .section-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .section-header h3:after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background: var(--primary-color);
            margin-top: 10px;
        }
        
        .view-all-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .view-all-link:hover {
            color: var(--primary-dark);
            transform: translateX(5px);
        }
        
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
            padding: 12px 25px;
            border: none;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary-color);
            background: #f8f9fa;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary-color);
            font-weight: 600;
            border-bottom: 3px solid var(--primary-color);
            background: transparent;
        }
        
        .modal-content {
            border-radius: 15px;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        #ratingStars i {
            cursor: pointer;
            transition: all 0.2s;
            margin: 0 3px;
        }
        
        #ratingStars i:hover {
            transform: scale(1.2);
        }
        
        @media (max-width: 768px) {
            .main-image {
                height: 300px;
            }
            
            .thumbnail {
                width: 60px;
                height: 60px;
            }
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <img src="assets/images/egypt-flag.png" alt="Egypt" width="30" height="20" class="d-inline-block align-text-top">
            <span class="fw-bold text-success">Egyptian Brands</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <form class="d-flex mx-auto" style="width: 400px;" action="products.php" method="GET">
                <div class="input-group">
                    <input class="form-control" type="search" name="search" placeholder="Search products...">
                    <button class="btn btn-outline-success" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="brands.php">Browse Brands</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="products.php">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="register.php">Become a Partner</a>
                </li>
                <?php if(isset($_SESSION['user_id'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Account'); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php">My Profile</a></li>
                        <li><a class="dropdown-item" href="wishlist.php">My Wishlist</a></li>
                        <li><a class="dropdown-item" href="orders.php">My Orders</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="api/logout.php">Logout</a></li>
                    </ul>
                </li>
                <?php elseif(isset($_SESSION['brand_id'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-store"></i> <?php echo htmlspecialchars($_SESSION['brand_name']); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                        <li><a class="dropdown-item" href="brand.php?id=<?php echo $_SESSION['brand_id']; ?>">View My Store</a></li>
                        <li><a class="dropdown-item" href="edit-brand.php">Edit Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="api/logout.php">Logout</a></li>
                    </ul>
                </li>
                <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link" href="login.php">
                        <i class="fas fa-user"></i> Login
                    </a>
                </li>
                <?php endif; ?>
                <li class="nav-item">
                    <a class="nav-link" href="admin-login.php">
                        <i class="fas fa-crown"></i> Admin
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Product Details -->
<div class="container my-5">
    <div class="row">
        <!-- Product Gallery -->
        <div class="col-lg-6 mb-4">
            <div class="product-gallery">
                <div class="main-image-container">
                    <img src="<?php echo $product['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                         class="main-image" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                         id="mainProductImage">
                    
                    <span class="badge-made-in-egypt">
                        <i class="fas fa-flag me-1"></i> Made in Egypt
                    </span>
                    
                    <?php 
                    $discount = 0;
                    if ($product['compare_price'] && $product['compare_price'] > $product['price']) {
                        $discount = round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100);
                    }
                    if ($discount > 0): 
                    ?>
                    <span class="badge-discount">
                        <i class="fas fa-tag me-1"></i> -<?php echo $discount; ?>%
                    </span>
                    <?php endif; ?>
                </div>
                
                <!-- Thumbnail Images -->
                <?php 
                $gallery_images = [];
                if (!empty($product['image'])) {
                    $gallery_images[] = $product['image'];
                }
                if (!empty($product['gallery_images'])) {
                    $gallery = json_decode($product['gallery_images'], true);
                    if (is_array($gallery)) {
                        $gallery_images = array_merge($gallery_images, $gallery);
                    }
                }
                ?>
                
                <?php if(count($gallery_images) > 1): ?>
                <div class="thumbnail-images">
                    <?php foreach($gallery_images as $index => $img): ?>
                    <img src="<?php echo htmlspecialchars($img); ?>" 
                         class="thumbnail <?php echo $index == 0 ? 'active' : ''; ?>" 
                         onclick="changeMainImage(this.src)"
                         alt="Thumbnail <?php echo $index + 1; ?>">
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Product Info -->
        <div class="col-lg-6">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.html" class="text-success">Home</a></li>
                    <li class="breadcrumb-item"><a href="products.php?category=<?php echo urlencode($product['category']); ?>" class="text-success"><?php echo htmlspecialchars($product['category']); ?></a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
                </ol>
            </nav>
            
            <h1 class="display-5 mb-3"><?php echo htmlspecialchars($product['name']); ?></h1>
            
            <!-- Brand Info -->
            <div class="d-flex align-items-center justify-content-between mb-4">
                <a href="brand.php?id=<?php echo $product['brand_id']; ?>" class="text-decoration-none">
                    <div class="d-flex align-items-center">
                        <img src="<?php echo $product['brand_logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                             alt="<?php echo htmlspecialchars($product['brand_name']); ?>" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 50%; border: 2px solid var(--primary-color);"
                             class="me-3">
                        <div>
                            <span class="text-success fw-bold fs-5"><?php echo htmlspecialchars($product['brand_name']); ?></span>
                            <br>
                            <small class="text-muted">
                                <i class="fas fa-map-marker-alt text-success me-1"></i>
                                <?php echo htmlspecialchars($product['location']); ?>
                            </small>
                        </div>
                    </div>
                </a>
            </div>
            
            <!-- Rating Summary -->
            <div class="d-flex align-items-center mb-3">
                <div class="rating-stars rating-stars-lg me-3">
                    <?php 
                    $rating = round($product['rating'] * 2) / 2;
                    for($i = 1; $i <= 5; $i++):
                        if ($i <= $rating) {
                            echo '<i class="fas fa-star text-warning"></i>';
                        } elseif ($i - 0.5 <= $rating) {
                            echo '<i class="fas fa-star-half-alt text-warning"></i>';
                        } else {
                            echo '<i class="far fa-star text-warning"></i>';
                        }
                    endfor;
                    ?>
                </div>
                <span class="fw-bold fs-4 me-2"><?php echo number_format($product['rating'], 1); ?></span>
                <span class="text-muted">(<?php echo $review_stats['total_reviews']; ?> reviews)</span>
            </div>
            
            <!-- Price -->
            <div class="mb-4">
                <?php if ($discount > 0): ?>
                <span class="text-muted text-decoration-line-through fs-5 me-2">EGP <?php echo number_format($product['compare_price']); ?></span>
                <span class="display-4 text-success fw-bold">EGP <?php echo number_format($product['price']); ?></span>
                <span class="badge bg-danger ms-2 fs-6">Save <?php echo $discount; ?>%</span>
                <?php else: ?>
                <span class="display-4 text-success fw-bold">EGP <?php echo number_format($product['price']); ?></span>
                <?php endif; ?>
            </div>
            
            <!-- Stock Status -->
            <div class="mb-4">
                <?php if($product['in_stock'] && $product['quantity'] > 0): ?>
                <span class="badge bg-success p-2">
                    <i class="fas fa-check-circle me-1"></i> In Stock (<?php echo $product['quantity']; ?> available)
                </span>
                <?php else: ?>
                <span class="badge bg-danger p-2">
                    <i class="fas fa-times-circle me-1"></i> Out of Stock
                </span>
                <?php endif; ?>
            </div>
            
            <!-- Short Description -->
            <div class="mb-4">
                <h5>Quick Overview</h5>
                <p class="text-muted"><?php echo nl2br(htmlspecialchars($product['short_description'] ?? substr($product['description'], 0, 200) . '...')); ?></p>
            </div>
            
            <!-- Action Buttons -->
            <div class="d-flex gap-3 mb-4">
                <?php if($product['in_stock'] && $product['quantity'] > 0): ?>
                <a href="<?php echo $product['redirect_url'] ?? $product['website_url']; ?>" 
                   target="_blank" 
                   class="btn btn-success btn-lg flex-grow-1"
                   onclick="trackClick(<?php echo $product['id']; ?>, 'buy_now')">
                    <i class="fas fa-shopping-cart me-2"></i>Buy Now
                </a>
                <?php endif; ?>
                
                <a href="<?php echo $product['website_url']; ?>" 
                   target="_blank" 
                   class="btn btn-outline-success btn-lg flex-grow-1"
                   onclick="trackClick(<?php echo $product['id']; ?>, 'website')">
                    <i class="fas fa-store me-2"></i>Visit Store
                </a>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                <button class="btn btn-outline-danger btn-lg wishlist-btn <?php echo $in_wishlist ? 'active' : ''; ?>"
                        onclick="toggleWishlist(<?php echo $product['id']; ?>)"
                        id="wishlistBtn">
                    <i class="fas fa-heart"></i>
                </button>
                <?php endif; ?>
            </div>
            
            <!-- Product Stats -->
            <div class="row g-3 mb-4">
                <div class="col-4">
                    <div class="text-center p-3 bg-light rounded">
                        <i class="fas fa-eye text-success fa-2x mb-2"></i>
                        <h6 class="mb-0"><?php echo number_format($product['views']); ?></h6>
                        <small class="text-muted">Views</small>
                    </div>
                </div>
                <div class="col-4">
                    <div class="text-center p-3 bg-light rounded">
                        <i class="fas fa-mouse-pointer text-primary fa-2x mb-2"></i>
                        <h6 class="mb-0"><?php echo number_format($product['clicks']); ?></h6>
                        <small class="text-muted">Clicks</small>
                    </div>
                </div>
                <div class="col-4">
                    <div class="text-center p-3 bg-light rounded">
                        <i class="fas fa-heart text-danger fa-2x mb-2"></i>
                        <h6 class="mb-0"><?php echo rand(50, 500); ?></h6>
                        <small class="text-muted">Wishlists</small>
                    </div>
                </div>
            </div>
            
            <!-- Share buttons -->
            <div class="mt-4">
                <p class="mb-2 fw-bold">Share this product:</p>
                <div class="d-flex gap-2">
                    <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="share-btn share-facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode('Check out this product: ' . $product['name']); ?>&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="share-btn share-twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://api.whatsapp.com/send?text=<?php echo urlencode('Check out this product: ' . $product['name'] . ' - http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                       target="_blank" class="share-btn share-whatsapp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <a href="https://pinterest.com/pin/create/button/?url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>&media=<?php echo urlencode($product['image'] ?? ''); ?>&description=<?php echo urlencode($product['name']); ?>" 
                       target="_blank" class="share-btn share-pinterest">
                        <i class="fab fa-pinterest-p"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Product Details Tabs -->
    <div class="row mt-5">
        <div class="col-12">
            <ul class="nav nav-tabs" id="productTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-tab" data-bs-toggle="tab" data-bs-target="#description" type="button" role="tab">
                        <i class="fas fa-align-left me-2"></i>Full Description
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="specs-tab" data-bs-toggle="tab" data-bs-target="#specs" type="button" role="tab">
                        <i class="fas fa-list me-2"></i>Specifications
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                        <i class="fas fa-star me-2"></i>Reviews (<?php echo $review_stats['total_reviews']; ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="questions-tab" data-bs-toggle="tab" data-bs-target="#questions" type="button" role="tab">
                        <i class="fas fa-question-circle me-2"></i>Q&A (<?php echo count($questions); ?>)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="shipping-tab" data-bs-toggle="tab" data-bs-target="#shipping" type="button" role="tab">
                        <i class="fas fa-truck me-2"></i>Shipping Info
                    </button>
                </li>
            </ul>
            
            <div class="tab-content p-4 border border-top-0 rounded-bottom">
                <!-- Description Tab -->
                <div class="tab-pane fade show active" id="description" role="tabpanel">
                    <h5 class="mb-3">Product Description</h5>
                    <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                    
                    <?php if(!empty($product['tags'])): 
                        $tags = json_decode($product['tags'], true);
                        if(is_array($tags)):
                    ?>
                    <div class="mt-4">
                        <h6>Tags:</h6>
                        <?php foreach($tags as $tag): ?>
                        <a href="products.php?tag=<?php echo urlencode($tag); ?>" class="badge bg-light text-dark text-decoration-none me-1 p-2">#<?php echo htmlspecialchars($tag); ?></a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; endif; ?>
                </div>
                
                <!-- Specifications Tab -->
                <div class="tab-pane fade" id="specs" role="tabpanel">
                    <h5 class="mb-3">Product Specifications</h5>
                    <table class="specs-table">
                        <tr>
                            <td class="specs-label">Brand</td>
                            <td><?php echo htmlspecialchars($product['brand_name']); ?></td>
                        </tr>
                        <tr>
                            <td class="specs-label">Category</td>
                            <td><?php echo htmlspecialchars($product['category']); ?></td>
                        </tr>
                        <tr>
                            <td class="specs-label">Location</td>
                            <td><?php echo htmlspecialchars($product['location']); ?></td>
                        </tr>
                        <tr>
                            <td class="specs-label">SKU</td>
                            <td><?php echo $product['sku'] ?? 'N/A'; ?></td>
                        </tr>
                        <tr>
                            <td class="specs-label">Availability</td>
                            <td><?php echo $product['in_stock'] ? 'In Stock' : 'Out of Stock'; ?></td>
                        </tr>
                        <?php if($product['quantity'] > 0): ?>
                        <tr>
                            <td class="specs-label">Quantity Available</td>
                            <td><?php echo $product['quantity']; ?></td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td class="specs-label">Added Date</td>
                            <td><?php echo date('F j, Y', strtotime($product['created_at'])); ?></td>
                        </tr>
                    </table>
                </div>
                
                <!-- Reviews Tab -->
                <div class="tab-pane fade" id="reviews" role="tabpanel">
                    <div class="row">
                        <!-- Review Summary -->
                        <div class="col-md-4 mb-4">
                            <div class="card bg-light">
                                <div class="card-body text-center">
                                    <h1 class="display-3 text-success"><?php echo number_format($product['rating'], 1); ?></h1>
                                    <div class="rating-stars rating-stars-lg mb-2">
                                        <?php
                                        for($i = 1; $i <= 5; $i++):
                                            if ($i <= round($product['rating'])) {
                                                echo '<i class="fas fa-star text-warning"></i>';
                                            } else {
                                                echo '<i class="far fa-star text-warning"></i>';
                                            }
                                        endfor;
                                        ?>
                                    </div>
                                    <p class="mb-0">Based on <?php echo $review_stats['total_reviews']; ?> reviews</p>
                                </div>
                            </div>
                            
                            <!-- Rating Breakdown -->
                            <div class="mt-3">
                                <div class="d-flex align-items-center mb-2">
                                    <span class="me-2" style="width: 30px;">5 ★</span>
                                    <div class="rating-bar flex-grow-1">
                                        <div class="rating-bar-fill" style="width: <?php echo $review_stats['five_percent']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small"><?php echo $review_stats['five_star']; ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <span class="me-2" style="width: 30px;">4 ★</span>
                                    <div class="rating-bar flex-grow-1">
                                        <div class="rating-bar-fill" style="width: <?php echo $review_stats['four_percent']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small"><?php echo $review_stats['four_star']; ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <span class="me-2" style="width: 30px;">3 ★</span>
                                    <div class="rating-bar flex-grow-1">
                                        <div class="rating-bar-fill" style="width: <?php echo $review_stats['three_percent']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small"><?php echo $review_stats['three_star']; ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <span class="me-2" style="width: 30px;">2 ★</span>
                                    <div class="rating-bar flex-grow-1">
                                        <div class="rating-bar-fill" style="width: <?php echo $review_stats['two_percent']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small"><?php echo $review_stats['two_star']; ?></span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="me-2" style="width: 30px;">1 ★</span>
                                    <div class="rating-bar flex-grow-1">
                                        <div class="rating-bar-fill" style="width: <?php echo $review_stats['one_percent']; ?>%"></div>
                                    </div>
                                    <span class="ms-2 small"><?php echo $review_stats['one_star']; ?></span>
                                </div>
                            </div>
                            
                            <!-- Write Review Button -->
                            <?php if(isset($_SESSION['user_id'])): ?>
                                <?php if($can_review): ?>
                                <button class="btn btn-success w-100 mt-3" data-bs-toggle="modal" data-bs-target="#reviewModal">
                                    <i class="fas fa-pen me-2"></i>Write a Review
                                </button>
                                <?php elseif($user_review): ?>
                                <div class="alert alert-info mt-3">
                                    <i class="fas fa-info-circle me-2"></i> You already reviewed this product
                                </div>
                                <?php elseif(!$user_purchased): ?>
                                <div class="alert alert-warning mt-3">
                                    <i class="fas fa-exclamation-triangle me-2"></i> You can only review products you've purchased
                                </div>
                                <?php endif; ?>
                            <?php else: ?>
                            <a href="login.php?redirect=product.php?id=<?php echo $product_id; ?>" class="btn btn-outline-success w-100 mt-3">
                                <i class="fas fa-sign-in me-2"></i>Login to Review
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Reviews List -->
                        <div class="col-md-8">
                            <!-- Sort Dropdown -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5>Customer Reviews</h5>
                                <select class="form-select w-auto" onchange="changeReviewSort(this.value)">
                                    <option value="recent" <?php echo $sort == 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                                    <option value="highest" <?php echo $sort == 'highest' ? 'selected' : ''; ?>>Highest Rated</option>
                                    <option value="lowest" <?php echo $sort == 'lowest' ? 'selected' : ''; ?>>Lowest Rated</option>
                                    <option value="helpful" <?php echo $sort == 'helpful' ? 'selected' : ''; ?>>Most Helpful</option>
                                </select>
                            </div>
                            
                            <?php if(empty($reviews)): ?>
                            <div class="text-center py-5">
                                <i class="far fa-star fa-4x text-muted mb-3"></i>
                                <h5>No reviews yet</h5>
                                <p class="text-muted">Be the first to review this product!</p>
                            </div>
                            <?php else: ?>
                                <?php foreach($reviews as $review): ?>
                                <div class="review-card" id="review-<?php echo $review['id']; ?>">
                                    <div class="d-flex justify-content-between">
                                        <div class="d-flex">
                                            <img src="<?php echo $review['user_avatar'] ?? 'assets/images/avatar-placeholder.jpg'; ?>" 
                                                 class="review-avatar me-3" 
                                                 alt="<?php echo htmlspecialchars($review['user_name']); ?>">
                                            <div>
                                                <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                                <div class="rating-stars mb-2">
                                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                    </div>
                                    
                                    <?php if($review['verified_purchase']): ?>
                                    <span class="verified-badge mb-2">
                                        <i class="fas fa-check-circle me-1"></i> Verified Purchase
                                    </span>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($review['title'])): ?>
                                    <h6 class="mt-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                                    <?php endif; ?>
                                    
                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                                    
                                    <!-- Pros & Cons -->
                                    <?php if(!empty($review['pros']) || !empty($review['cons'])): ?>
                                    <div class="row pros-cons mb-3">
                                        <?php if(!empty($review['pros'])): ?>
                                        <div class="col-md-6">
                                            <p class="pros mb-1"><i class="fas fa-plus-circle me-1"></i> Pros:</p>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['pros'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <?php if(!empty($review['cons'])): ?>
                                        <div class="col-md-6">
                                            <p class="cons mb-1"><i class="fas fa-minus-circle me-1"></i> Cons:</p>
                                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($review['cons'])); ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <!-- Review Images -->
                                    <?php if(!empty($review['images'])): 
                                        $images = json_decode($review['images'], true);
                                        if(is_array($images) && count($images) > 0):
                                    ?>
                                    <div class="d-flex gap-2 mb-3">
                                        <?php foreach($images as $img): ?>
                                        <a href="<?php echo htmlspecialchars($img); ?>" data-lightbox="review-<?php echo $review['id']; ?>">
                                            <img src="<?php echo htmlspecialchars($img); ?>" class="review-image" alt="Review image">
                                        </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; endif; ?>
                                    
                                    <!-- Helpful Buttons -->
                                    <div class="d-flex align-items-center">
                                        <button class="btn btn-sm btn-outline-success me-2" onclick="reactToReview(<?php echo $review['id']; ?>, 'like')">
                                            <i class="far fa-thumbs-up me-1"></i> Helpful (<?php echo $review['likes_count']; ?>)
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="reactToReview(<?php echo $review['id']; ?>, 'dislike')">
                                            <i class="far fa-thumbs-down me-1"></i> (<?php echo $review['dislikes_count'] ?? 0; ?>)
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                
                                <!-- Pagination -->
                                <?php if($review_stats['total_reviews'] > 5): ?>
                                <nav class="mt-4">
                                    <ul class="pagination justify-content-center">
                                        <?php for($i = 1; $i <= ceil($review_stats['total_reviews'] / 5); $i++): ?>
                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                            <a class="page-link" href="?id=<?php echo $product_id; ?>&review_page=<?php echo $i; ?>&sort=<?php echo $sort; ?>#reviews">
                                                <?php echo $i; ?>
                                            </a>
                                        </li>
                                        <?php endfor; ?>
                                    </ul>
                                </nav>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Questions Tab -->
                <div class="tab-pane fade" id="questions" role="tabpanel">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5>Questions & Answers</h5>
                        <?php if(isset($_SESSION['user_id'])): ?>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#questionModal">
                            <i class="fas fa-question me-2"></i>Ask a Question
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <?php if(empty($questions)): ?>
                    <div class="text-center py-5">
                        <i class="far fa-question-circle fa-4x text-muted mb-3"></i>
                        <h5>No questions yet</h5>
                        <p class="text-muted">Be the first to ask about this product!</p>
                    </div>
                    <?php else: ?>
                        <?php foreach($questions as $q): ?>
                        <div class="question-card">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <p class="mb-1"><strong><?php echo htmlspecialchars($q['user_name']); ?></strong> asked:</p>
                                    <p class="mb-2"><?php echo nl2br(htmlspecialchars($q['question'])); ?></p>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($q['created_at'])); ?></small>
                                </div>
                            </div>
                            
                            <?php if(!empty($q['answer'])): ?>
                            <div class="answer-card">
                                <p class="mb-1"><strong class="text-success">Answer:</strong></p>
                                <p class="mb-2"><?php echo nl2br(htmlspecialchars($q['answer'])); ?></p>
                                <small class="text-muted">Answered on <?php echo date('M d, Y', strtotime($q['answered_at'])); ?></small>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Shipping Tab -->
                <div class="tab-pane fade" id="shipping" role="tabpanel">
                    <h5 class="mb-3">Shipping Information</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card bg-light mb-3">
                                <div class="card-body">
                                    <h6><i class="fas fa-truck text-success me-2"></i> Delivery Options</h6>
                                    <p class="mb-1"><strong>Standard Shipping:</strong> 3-5 business days</p>
                                    <p class="mb-1"><strong>Express Shipping:</strong> 1-2 business days</p>
                                    <p><strong>Free Shipping:</strong> On orders over 500 EGP</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card bg-light mb-3">
                                <div class="card-body">
                                    <h6><i class="fas fa-map-marker-alt text-success me-2"></i> Ships From</h6>
                                    <p class="mb-1"><?php echo htmlspecialchars($product['location']); ?>, Egypt</p>
                                    <p class="mb-1"><strong>Returns:</strong> 14-day return policy</p>
                                    <p><strong>Warranty:</strong> 1-year manufacturer warranty</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Similar Products Recommendations -->
<?php if(!empty($similar_products)): ?>
<section class="container my-5">
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-clone text-success me-2"></i> Similar Products</h3>
            <p class="text-muted">You might also like these</p>
        </div>
        <a href="products.php?category=<?php echo urlencode($product['category']); ?>" class="view-all-link">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    
    <div class="row g-4">
        <?php foreach($similar_products as $similar): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card">
                <img src="<?php echo $similar['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                     class="product-image-sm w-100" 
                     alt="<?php echo htmlspecialchars($similar['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($similar['name']); ?></h6>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($similar['brand_name']); ?></p>
                    <div class="rating-stars small mb-2">
                        <?php 
                        $sim_rating = round($similar['rating'] ?? 0);
                        for($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="fas fa-star <?php echo $i <= $sim_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                        <span class="text-muted ms-1">(<?php echo $similar['reviews_count'] ?? 0; ?>)</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-success">EGP <?php echo number_format($similar['price']); ?></span>
                        <a href="product.php?id=<?php echo $similar['id']; ?>" class="btn btn-sm btn-outline-success">
                            View
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Also Viewed Products -->
<?php if(!empty($also_viewed)): ?>
<section class="container my-5">
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-history text-success me-2"></i> Recently Viewed</h3>
            <p class="text-muted">Products other customers viewed</p>
        </div>
    </div>
    
    <div class="row g-4">
        <?php foreach($also_viewed as $viewed): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card">
                <img src="<?php echo $viewed['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                     class="product-image-sm w-100" 
                     alt="<?php echo htmlspecialchars($viewed['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($viewed['name']); ?></h6>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($viewed['brand_name']); ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-success">EGP <?php echo number_format($viewed['price']); ?></span>
                        <a href="product.php?id=<?php echo $viewed['id']; ?>" class="btn btn-sm btn-outline-success">
                            View
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Personalized Recommendations -->
<?php if(!empty($personalized) && isset($_SESSION['user_id'])): ?>
<section class="container my-5">
    <div class="section-header">
        <h3><i class="fas fa-magic text-success me-2"></i> Recommended For You</h3>
        <p class="text-muted">Based on your shopping preferences</p>
    </div>
    
    <div class="row g-4">
        <?php foreach($personalized as $rec): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card">
                <img src="<?php echo $rec['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                     class="product-image-sm w-100" 
                     alt="<?php echo htmlspecialchars($rec['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($rec['name']); ?></h6>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($rec['brand_name']); ?></p>
                    <div class="rating-stars small mb-2">
                        <?php 
                        $rec_rating = round($rec['rating'] ?? 0);
                        for($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="fas fa-star <?php echo $i <= $rec_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-success">EGP <?php echo number_format($rec['price']); ?></span>
                        <a href="product.php?id=<?php echo $rec['id']; ?>" class="btn btn-sm btn-outline-success">
                            View
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Trending Products -->
<?php if(!empty($trending_products)): ?>
<section class="container my-5">
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h3><i class="fas fa-fire text-danger me-2"></i> Trending Now</h3>
            <p class="text-muted">Hot products this week</p>
        </div>
        <a href="products.php?sort=trending" class="view-all-link">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    
    <div class="row g-4">
        <?php foreach($trending_products as $trending): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card">
                <img src="<?php echo $trending['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                     class="product-image-sm w-100" 
                     alt="<?php echo htmlspecialchars($trending['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($trending['name']); ?></h6>
                    <p class="text-muted small mb-1"><?php echo htmlspecialchars($trending['brand_name']); ?></p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold text-success">EGP <?php echo number_format($trending['price']); ?></span>
                        <a href="product.php?id=<?php echo $trending['id']; ?>" class="btn btn-sm btn-outline-success">
                            View
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="reviewModalLabel">
                    <i class="fas fa-star me-2"></i> Write a Review
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="api/add_review.php" method="POST" enctype="multipart/form-data" id="reviewForm">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <label class="form-label fw-bold fs-5">Your Rating *</label>
                        <div class="rating-stars" id="ratingStars">
                            <i class="far fa-star fs-1" data-rating="1"></i>
                            <i class="far fa-star fs-1" data-rating="2"></i>
                            <i class="far fa-star fs-1" data-rating="3"></i>
                            <i class="far fa-star fs-1" data-rating="4"></i>
                            <i class="far fa-star fs-1" data-rating="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="ratingValue" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Review Title</label>
                        <input type="text" class="form-control" name="title" placeholder="Summarize your experience">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Your Review *</label>
                        <textarea class="form-control" name="review" rows="4" required 
                                  placeholder="Tell others about your experience with this product..."></textarea>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Pros (What did you like?)</label>
                            <textarea class="form-control" name="pros" rows="2" placeholder="e.g., Quality, design, value..."></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cons (What could be better?)</label>
                            <textarea class="form-control" name="cons" rows="2" placeholder="e.g., Size, color, shipping..."></textarea>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Add Photos (Optional)</label>
                        <input type="file" class="form-control" name="images[]" multiple accept="image/*">
                        <small class="text-muted">You can upload up to 5 images (Max 2MB each)</small>
                    </div>
                    
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="submitReviewBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="reviewSpinner"></span>
                        Submit Review
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Question Modal -->
<div class="modal fade" id="questionModal" tabindex="-1" aria-labelledby="questionModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="questionModalLabel">
                    <i class="fas fa-question-circle me-2"></i> Ask a Question
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="api/add_question.php" method="POST" id="questionForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Your Question *</label>
                        <textarea class="form-control" name="question" rows="3" required 
                                  placeholder="What would you like to know about this product?"></textarea>
                    </div>
                    <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success" id="submitQuestionBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" id="questionSpinner"></span>
                        Submit Question
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5>Egyptian Brands Platform</h5>
                <p>Connecting you with the best Egyptian products and brands across the country.</p>
                <div class="social-links">
                    <a href="#" class="me-2"><i class="fab fa-facebook fa-lg"></i></a>
                    <a href="#" class="me-2"><i class="fab fa-instagram fa-lg"></i></a>
                    <a href="#" class="me-2"><i class="fab fa-twitter fa-lg"></i></a>
                    <a href="#"><i class="fab fa-linkedin fa-lg"></i></a>
                </div>
            </div>
            <div class="col-md-2 mb-4">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="index.html">Home</a></li>
                    <li><a href="brands.php">Brands</a></li>
                    <li><a href="products.php">Products</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h5>For Brands</h5>
                <ul class="list-unstyled">
                    <li><a href="register.php">Become a Partner</a></li>
                    <li><a href="login.php">Brand Login</a></li>
                    <li><a href="dashboard.php">Dashboard</a></li>
                </ul>
            </div>
            <div class="col-md-3 mb-4">
                <h5>Contact Us</h5>
                <ul class="list-unstyled">
                    <li><i class="fas fa-phone me-2"></i> +20 123 456 7890</li>
                    <li><i class="fas fa-envelope me-2"></i> info@egyptianbrands.com</li>
                </ul>
            </div>
        </div>
        <hr class="bg-light">
        <div class="text-center">
            <p class="mb-0">&copy; 2024 Egyptian Brands Platform. All rights reserved. 🇪🇬</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>

<!-- AOS Animation Library -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<script src="assets/js/main.js"></script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Initialize AOS
AOS.init({
    duration: 800,
    once: true,
    offset: 50
});

// Rating stars
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('#ratingStars i');
    const ratingInput = document.getElementById('ratingValue');
    
    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            highlightStars(this.dataset.rating);
        });
        
        star.addEventListener('mouseout', function() {
            highlightStars(ratingInput.value);
        });
        
        star.addEventListener('click', function() {
            ratingInput.value = this.dataset.rating;
            highlightStars(this.dataset.rating);
        });
    });
    
    function highlightStars(rating) {
        stars.forEach(star => {
            if(star.dataset.rating <= rating) {
                star.classList.remove('far');
                star.classList.add('fas', 'text-warning');
            } else {
                star.classList.remove('fas', 'text-warning');
                star.classList.add('far');
            }
        });
    }
});

// Change main image
function changeMainImage(src) {
    document.getElementById('mainProductImage').src = src;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
        if(thumb.src === src) {
            thumb.classList.add('active');
        }
    });
}

// Change review sort
function changeReviewSort(sort) {
    window.location.href = '?id=<?php echo $product_id; ?>&review_page=1&sort=' + sort + '#reviews';
}

// Track click
function trackClick(productId, type) {
    fetch('api/track_click.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + productId + '&click_type=' + type
    });
}

// Toggle wishlist
function toggleWishlist(productId) {
    <?php if(!isset($_SESSION['user_id'])): ?>
    window.location.href = 'login.php?redirect=product.php?id=<?php echo $product_id; ?>';
    return;
    <?php endif; ?>
    
    const btn = document.getElementById('wishlistBtn');
    
    fetch('api/toggle_wishlist.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            if(data.action === 'added') {
                btn.classList.add('active');
                Swal.fire({
                    icon: 'success',
                    title: 'Added to Wishlist!',
                    showConfirmButton: false,
                    timer: 1500
                });
            } else {
                btn.classList.remove('active');
                Swal.fire({
                    icon: 'info',
                    title: 'Removed from Wishlist',
                    showConfirmButton: false,
                    timer: 1500
                });
            }
        }
    });
}

// React to review
function reactToReview(reviewId, type) {
    <?php if(!isset($_SESSION['user_id'])): ?>
    window.location.href = 'login.php?redirect=product.php?id=<?php echo $product_id; ?>';
    return;
    <?php endif; ?>
    
    fetch('api/react_review.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'review_id=' + reviewId + '&type=' + type
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        }
    });
}

// Handle review form submission
document.getElementById('reviewForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const rating = document.getElementById('ratingValue').value;
    if(!rating) {
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Please select a rating'
        });
        return;
    }
    
    const formData = new FormData(this);
    const submitBtn = document.getElementById('submitReviewBtn');
    const spinner = document.getElementById('reviewSpinner');
    
    submitBtn.disabled = true;
    spinner.classList.remove('d-none');
    
    fetch('api/add_review.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Hide modal
            bootstrap.Modal.getInstance(document.getElementById('reviewModal')).hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Review Submitted!',
                text: 'Thank you for your review. It will be published after approval.',
                timer: 3000
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: data.message
            });
            
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Network error. Please try again.'
        });
        
        submitBtn.disabled = false;
        spinner.classList.add('d-none');
    });
});

// Handle question form submission
document.getElementById('questionForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = document.getElementById('submitQuestionBtn');
    const spinner = document.getElementById('questionSpinner');
    
    submitBtn.disabled = true;
    spinner.classList.remove('d-none');
    
    fetch('api/add_question.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Hide modal
            bootstrap.Modal.getInstance(document.getElementById('questionModal')).hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Question Submitted!',
                text: 'Your question has been submitted. You will be notified when answered.',
                timer: 3000
            }).then(() => {
                location.reload();
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: data.message
            });
            
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'Network error. Please try again.'
        });
        
        submitBtn.disabled = false;
        spinner.classList.add('d-none');
    });
});
</script>

</body>
</html>