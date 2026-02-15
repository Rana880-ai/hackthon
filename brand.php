<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get brand ID from URL
$brand_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get brand data (only approved brands)
$brand = getBrand($brand_id);

if (!$brand || $brand['approval_status'] != 'approved') {
    $_SESSION['error'] = 'Brand not found or not approved yet';
    header('Location: brands.php');
    exit;
}

// Update brand views
updateBrandViews($brand_id);

// Get brand products
$products = getProductsByBrand($brand_id);

// Get brand stats
$brand_stats = getBrandStats($brand_id);

// Get brand reviews stats
$review_stats = getBrandReviewStats($brand_id);

// Get brand reviews with pagination
$review_page = isset($_GET['review_page']) ? intval($_GET['review_page']) : 1;
$review_sort = isset($_GET['review_sort']) ? $_GET['review_sort'] : 'recent';
$reviews = getBrandReviews($brand_id, $review_page, 5, $review_sort);

// Get similar brands recommendations
$similar_brands = getSimilarBrands($brand_id, 4);

// Get also viewed brands
$also_viewed = getAlsoViewedBrands($brand_id, 4);

// Get personalized recommendations for user
$personalized = [];
if (isset($_SESSION['user_id'])) {
    $personalized = getPersonalizedBrandRecommendations($_SESSION['user_id'], 4);
}

// Check if user can review
$can_review = false;
$user_review = null;
$user_purchased = false;

if (isset($_SESSION['user_id'])) {
    // Check if user already reviewed this brand
    global $db;
    $user_review = $db->selectOne("SELECT * FROM brand_reviews 
                                   WHERE brand_id = ? AND user_id = ?", 
                                   [$brand_id, $_SESSION['user_id']]);
    
    // Check if user purchased from this brand
    $purchased = $db->selectOne("SELECT o.id FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id
                                 JOIN products p ON oi.product_id = p.id
                                 WHERE o.user_id = ? AND p.brand_id = ? 
                                 AND o.status = 'delivered' 
                                 LIMIT 1", 
                                 [$_SESSION['user_id'], $brand_id]);
    $user_purchased = !empty($purchased);
    
    $can_review = !$user_review && $user_purchased;
}

// Check if user follows brand
$is_following = false;
if (isset($_SESSION['user_id'])) {
    $is_following = isFollowingBrand($_SESSION['user_id'], $brand_id);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($brand['name']); ?> - Egyptian Brands Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Lightbox for images -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #198754;
            --primary-dark: #146c43;
        }
        
        .brand-cover {
            height: 350px;
            background-size: cover;
            background-position: center;
            position: relative;
            background-color: #f8f9fa;
        }
        
        .brand-cover-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.1), rgba(0,0,0,0.5));
        }
        
        .brand-logo-large {
            width: 180px;
            height: 180px;
            border-radius: 50%;
            border: 4px solid white;
            position: absolute;
            bottom: -90px;
            left: 50px;
            object-fit: cover;
            background: white;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            transition: all 0.3s;
            z-index: 10;
        }
        
        .brand-logo-large:hover {
            transform: scale(1.05);
        }
        
        .brand-info {
            margin-top: 100px;
            padding: 20px 0;
        }
        
        .stat-box {
            text-align: center;
            padding: 20px;
            border-radius: 15px;
            background: #f8f9fa;
            transition: all 0.3s;
            height: 100%;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            background: white;
        }
        
        .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--primary-color);
            line-height: 1.2;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .social-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #f8f9fa;
            color: var(--primary-color);
            margin: 0 5px;
            transition: all 0.3s;
            text-decoration: none;
            font-size: 1.2rem;
        }
        
        .social-link:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }
        
        .product-card {
            transition: all 0.3s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            height: 100%;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .product-image {
            height: 200px;
            object-fit: cover;
            transition: all 0.5s;
        }
        
        .product-card:hover .product-image {
            transform: scale(1.1);
        }
        
        .rating-stars {
            color: #ffc107;
            font-size: 0.9rem;
        }
        
        .rating-stars-lg {
            font-size: 1.5rem;
        }
        
        .contact-info {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 25px;
            border-radius: 15px;
            height: 100%;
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
        
        .nav-tabs .nav-link i {
            margin-right: 8px;
        }
        
        .review-card {
            border: 1px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        
        .review-card:hover {
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .review-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .rating-breakdown {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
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
        
        .badge-verified {
            background: var(--primary-color);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .follow-btn {
            padding: 10px 25px;
            border-radius: 30px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .follow-btn.following {
            background: var(--primary-color);
            color: white;
        }
        
        .recommendation-card {
            transition: all 0.3s;
            border: none;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }
        
        .recommendation-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        
        .empty-state {
            text-align: center;
            padding: 60px;
            background: #f8f9fa;
            border-radius: 20px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .product-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            z-index: 1;
        }
        
        .modal-content {
            border-radius: 20px;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            border-radius: 20px 20px 0 0;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        #brandRatingStars i {
            cursor: pointer;
            transition: all 0.2s;
            margin: 0 5px;
        }
        
        #brandRatingStars i:hover {
            transform: scale(1.2);
        }
        
        @media (max-width: 768px) {
            .brand-logo-large {
                width: 120px;
                height: 120px;
                left: 20px;
                bottom: -60px;
            }
            
            .brand-info {
                margin-top: 70px;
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
                    <a class="nav-link" href="products.php">Products</a>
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

<!-- Brand Cover -->
<div class="brand-cover" style="background-image: url('<?php echo $brand['cover_image'] ?? 'assets/images/default-cover.jpg'; ?>');">
    <div class="brand-cover-overlay"></div>
    <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
         class="brand-logo-large" 
         alt="<?php echo htmlspecialchars($brand['name']); ?>"
         id="brandLogo">
</div>

<!-- Brand Info -->
<div class="container brand-info">
    <div class="row">
        <div class="col-lg-8">
            <div class="d-flex align-items-center mb-3">
                <h1 class="display-5 mb-0 me-3"><?php echo htmlspecialchars($brand['name']); ?></h1>
                <?php if($brand['is_verified']): ?>
                <span class="badge-verified">
                    <i class="fas fa-check-circle me-1"></i> Verified
                </span>
                <?php endif; ?>
                <?php if($brand['is_featured']): ?>
                <span class="badge bg-warning text-dark ms-2">
                    <i class="fas fa-star me-1"></i> Featured
                </span>
                <?php endif; ?>
            </div>
            
            <p class="text-muted mb-3">
                <i class="fas fa-map-marker-alt text-success me-1"></i> 
                <?php echo htmlspecialchars($brand['location']); ?>
                <?php if($brand['established_year']): ?>
                | <i class="fas fa-calendar-alt text-success me-1"></i> 
                Est. <?php echo $brand['established_year']; ?>
                <?php endif; ?>
            </p>
            
            <!-- Rating Summary -->
            <div class="d-flex align-items-center mb-4">
                <div class="rating-stars rating-stars-lg me-3">
                    <?php 
                    $rating = round($brand['rating'] * 2) / 2;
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
                <span class="fw-bold fs-4 me-2"><?php echo number_format($brand['rating'], 1); ?></span>
                <span class="text-muted">(<?php echo $review_stats['total_reviews']; ?> reviews)</span>
            </div>
            
            <!-- Description -->
            <p class="lead mb-4"><?php echo nl2br(htmlspecialchars($brand['description'])); ?></p>
        </div>
        
        <div class="col-lg-4">
            <!-- Action Buttons -->
            <div class="d-flex gap-3 mb-4">
                <?php if(isset($_SESSION['user_id'])): ?>
                <button class="btn <?php echo $is_following ? 'btn-success' : 'btn-outline-success'; ?> follow-btn flex-grow-1"
                        onclick="toggleFollow(<?php echo $brand['id']; ?>)">
                    <i class="fas <?php echo $is_following ? 'fa-check' : 'fa-plus'; ?> me-2"></i>
                    <span><?php echo $is_following ? 'Following' : 'Follow'; ?></span>
                </button>
                <?php endif; ?>
                
                <?php if($brand['website_url']): ?>
                <a href="<?php echo $brand['website_url']; ?>" target="_blank" class="btn btn-outline-success flex-grow-1">
                    <i class="fas fa-globe me-2"></i> Website
                </a>
                <?php endif; ?>
            </div>
            
            <!-- Contact Info -->
            <div class="contact-info">
                <h6 class="mb-3"><i class="fas fa-address-card text-success me-2"></i> Contact Info</h6>
                
                <?php if($brand['phone']): ?>
                <p class="mb-2">
                    <i class="fas fa-phone text-success me-2"></i> 
                    <a href="tel:<?php echo $brand['phone']; ?>" class="text-decoration-none text-dark">
                        <?php echo htmlspecialchars($brand['phone']); ?>
                    </a>
                </p>
                <?php endif; ?>
                
                <?php if($brand['email']): ?>
                <p class="mb-2">
                    <i class="fas fa-envelope text-success me-2"></i> 
                    <a href="mailto:<?php echo $brand['email']; ?>" class="text-decoration-none text-dark">
                        <?php echo htmlspecialchars($brand['email']); ?>
                    </a>
                </p>
                <?php endif; ?>
                
                <?php if($brand['whatsapp_number']): ?>
                <p class="mb-2">
                    <i class="fab fa-whatsapp text-success me-2"></i> 
                    <a href="https://wa.me/<?php echo $brand['whatsapp_number']; ?>" target="_blank" class="text-decoration-none text-dark">
                        WhatsApp
                    </a>
                </p>
                <?php endif; ?>
                
                <!-- Social Links -->
                <div class="mt-3">
                    <?php if($brand['facebook_url']): ?>
                    <a href="<?php echo $brand['facebook_url']; ?>" target="_blank" class="social-link">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php if($brand['instagram_url']): ?>
                    <a href="<?php echo $brand['instagram_url']; ?>" target="_blank" class="social-link">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <?php endif; ?>
                    
                    <?php if($brand['twitter_url']): ?>
                    <a href="<?php echo $brand['twitter_url']; ?>" target="_blank" class="social-link">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Stats Row -->
    <div class="row g-4 mt-4">
        <div class="col-md-3 col-6">
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($brand_stats['total_products']); ?></div>
                <div class="stat-label">Products</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($brand['total_views']); ?></div>
                <div class="stat-label">Profile Views</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($brand['followers_count']); ?></div>
                <div class="stat-label">Followers</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-box">
                <div class="stat-number"><?php echo number_format($brand_stats['total_clicks']); ?></div>
                <div class="stat-label">Clicks</div>
            </div>
        </div>
    </div>
    
    <!-- Tabs -->
    <ul class="nav nav-tabs mt-5" id="brandTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab">
                <i class="fas fa-box me-2"></i>Products (<?php echo count($products); ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                <i class="fas fa-star me-2"></i>Reviews (<?php echo $review_stats['total_reviews']; ?>)
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="about-tab" data-bs-toggle="tab" data-bs-target="#about" type="button" role="tab">
                <i class="fas fa-info-circle me-2"></i>About
            </button>
        </li>
    </ul>
    
    <!-- Tab Content -->
    <div class="tab-content mt-4" id="brandTabsContent">
        <!-- Products Tab -->
        <div class="tab-pane fade show active" id="products" role="tabpanel">
            <?php if(empty($products)): ?>
            <div class="empty-state">
                <i class="fas fa-box-open"></i>
                <h4>No Products Yet</h4>
                <p class="text-muted">This brand hasn't added any products yet.</p>
            </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach($products as $product): 
                    $ctr = $product['views'] > 0 ? round(($product['clicks'] / $product['views']) * 100, 1) : 0;
                ?>
                <div class="col-lg-3 col-md-4 col-sm-6">
                    <div class="card product-card">
                        <div class="position-relative overflow-hidden">
                            <img src="<?php echo $product['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                 class="card-img-top product-image" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <span class="product-badge">Made in Egypt</span>
                        </div>
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h6>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold text-success">EGP <?php echo number_format($product['price']); ?></span>
                                <small class="text-muted">
                                    <i class="far fa-eye"></i> <?php echo number_format($product['views']); ?>
                                </small>
                            </div>
                            <div class="rating-stars mb-2">
                                <?php 
                                $prod_rating = round($product['rating']);
                                for($i = 1; $i <= 5; $i++):
                                ?>
                                <i class="fas fa-star <?php echo $i <= $prod_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                                <span class="text-muted ms-1">(<?php echo $product['reviews_count']; ?>)</span>
                            </div>
                            <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-success w-100">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Reviews Tab -->
        <div class="tab-pane fade" id="reviews" role="tabpanel">
            <div class="row">
                <!-- Review Summary -->
                <div class="col-md-4 mb-4">
                    <div class="card bg-light">
                        <div class="card-body text-center">
                            <h1 class="display-4 text-success"><?php echo number_format($review_stats['average_rating'], 1); ?></h1>
                            <div class="rating-stars rating-stars-lg mb-2">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= round($review_stats['average_rating']) ? 'text-warning' : 'text-muted'; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p class="mb-0">Based on <?php echo $review_stats['total_reviews']; ?> reviews</p>
                        </div>
                    </div>
                    
                    <!-- Detailed Ratings -->
                    <?php if($review_stats['total_reviews'] > 0): ?>
                    <div class="rating-breakdown mt-3">
                        <h6 class="mb-3">Detailed Ratings</h6>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Communication</span>
                                <span class="fw-bold"><?php echo number_format($review_stats['avg_communication'], 1); ?> ★</span>
                            </div>
                            <div class="rating-bar">
                                <div class="rating-bar-fill" style="width: <?php echo ($review_stats['avg_communication'] / 5) * 100; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Shipping</span>
                                <span class="fw-bold"><?php echo number_format($review_stats['avg_shipping'], 1); ?> ★</span>
                            </div>
                            <div class="rating-bar">
                                <div class="rating-bar-fill" style="width: <?php echo ($review_stats['avg_shipping'] / 5) * 100; ?>%"></div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Quality</span>
                                <span class="fw-bold"><?php echo number_format($review_stats['avg_quality'], 1); ?> ★</span>
                            </div>
                            <div class="rating-bar">
                                <div class="rating-bar-fill" style="width: <?php echo ($review_stats['avg_quality'] / 5) * 100; ?>%"></div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Rating Breakdown -->
                    <div class="mt-3">
                        <div class="d-flex align-items-center mb-2">
                            <span class="me-2" style="width: 40px;">5 ★</span>
                            <div class="rating-bar flex-grow-1">
                                <div class="rating-bar-fill" style="width: <?php echo $review_stats['five_percent']; ?>%"></div>
                            </div>
                            <span class="ms-2"><?php echo $review_stats['five_star']; ?></span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <span class="me-2" style="width: 40px;">4 ★</span>
                            <div class="rating-bar flex-grow-1">
                                <div class="rating-bar-fill" style="width: <?php echo $review_stats['four_percent']; ?>%"></div>
                            </div>
                            <span class="ms-2"><?php echo $review_stats['four_star']; ?></span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <span class="me-2" style="width: 40px;">3 ★</span>
                            <div class="rating-bar flex-grow-1">
                                <div class="rating-bar-fill" style="width: <?php echo $review_stats['three_percent']; ?>%"></div>
                            </div>
                            <span class="ms-2"><?php echo $review_stats['three_star']; ?></span>
                        </div>
                        <div class="d-flex align-items-center mb-2">
                            <span class="me-2" style="width: 40px;">2 ★</span>
                            <div class="rating-bar flex-grow-1">
                                <div class="rating-bar-fill" style="width: <?php echo $review_stats['two_percent']; ?>%"></div>
                            </div>
                            <span class="ms-2"><?php echo $review_stats['two_star']; ?></span>
                        </div>
                        <div class="d-flex align-items-center">
                            <span class="me-2" style="width: 40px;">1 ★</span>
                            <div class="rating-bar flex-grow-1">
                                <div class="rating-bar-fill" style="width: <?php echo $review_stats['one_percent']; ?>%"></div>
                            </div>
                            <span class="ms-2"><?php echo $review_stats['one_star']; ?></span>
                        </div>
                    </div>
                    
                    <!-- Write Review Button -->
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php if($can_review): ?>
                        <button class="btn btn-success w-100 mt-3" data-bs-toggle="modal" data-bs-target="#brandReviewModal">
                            <i class="fas fa-star me-2"></i>Write a Review
                        </button>
                        <?php elseif($user_review): ?>
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle me-2"></i> You already reviewed this brand
                        </div>
                        <?php elseif(!$user_purchased): ?>
                        <div class="alert alert-warning mt-3">
                            <i class="fas fa-exclamation-triangle me-2"></i> You can only review brands you've purchased from
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                    <a href="login.php?redirect=brand.php?id=<?php echo $brand_id; ?>" class="btn btn-outline-success w-100 mt-3">
                        <i class="fas fa-sign-in me-2"></i>Login to Review
                    </a>
                    <?php endif; ?>
                </div>
                
                <!-- Reviews List -->
                <div class="col-md-8">
                    <!-- Sort Dropdown -->
                    <div class="d-flex justify-content-end mb-3">
                        <select class="form-select w-auto" onchange="changeReviewSort(this.value)">
                            <option value="recent" <?php echo $review_sort == 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                            <option value="highest" <?php echo $review_sort == 'highest' ? 'selected' : ''; ?>>Highest Rated</option>
                            <option value="lowest" <?php echo $review_sort == 'lowest' ? 'selected' : ''; ?>>Lowest Rated</option>
                            <option value="helpful" <?php echo $review_sort == 'helpful' ? 'selected' : ''; ?>>Most Helpful</option>
                        </select>
                    </div>
                    
                    <?php if(empty($reviews)): ?>
                    <div class="empty-state">
                        <i class="far fa-star"></i>
                        <h5>No reviews yet</h5>
                        <p class="text-muted">Be the first to review this brand!</p>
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
                            <span class="badge-verified mb-2"><i class="fas fa-check-circle me-1"></i> Verified Purchase</span>
                            <?php endif; ?>
                            
                            <?php if(!empty($review['title'])): ?>
                            <h6 class="mt-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                            <?php endif; ?>
                            
                            <p><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                            
                            <!-- Detailed Ratings -->
                            <?php if($review['communication_rating'] || $review['shipping_rating'] || $review['quality_rating']): ?>
                            <div class="row mt-2 mb-2 bg-light p-2 rounded">
                                <div class="col-md-4">
                                    <small>Communication: 
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['communication_rating'] ? 'text-warning' : 'text-muted'; ?> fa-sm"></i>
                                        <?php endfor; ?>
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <small>Shipping: 
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['shipping_rating'] ? 'text-warning' : 'text-muted'; ?> fa-sm"></i>
                                        <?php endfor; ?>
                                    </small>
                                </div>
                                <div class="col-md-4">
                                    <small>Quality: 
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star <?php echo $i <= $review['quality_rating'] ? 'text-warning' : 'text-muted'; ?> fa-sm"></i>
                                        <?php endfor; ?>
                                    </small>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <!-- Helpful Button -->
                            <div class="d-flex align-items-center mt-3">
                                <button class="btn btn-sm btn-outline-success" onclick="likeBrandReview(<?php echo $review['id']; ?>)">
                                    <i class="far fa-thumbs-up me-1"></i> Helpful (<?php echo $review['likes_count']; ?>)
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <!-- Pagination -->
                        <?php if($review_stats['total_reviews'] > 5): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for($i = 1; $i <= ceil($review_stats['total_reviews'] / 5); $i++): ?>
                                <li class="page-item <?php echo $i == $review_page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?id=<?php echo $brand_id; ?>&review_page=<?php echo $i; ?>&review_sort=<?php echo $review_sort; ?>#reviews">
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
        
        <!-- About Tab -->
        <div class="tab-pane fade" id="about" role="tabpanel">
            <div class="row">
                <div class="col-md-8">
                    <h5 class="mb-3">About <?php echo htmlspecialchars($brand['name']); ?></h5>
                    <p><?php echo nl2br(htmlspecialchars($brand['description'])); ?></p>
                    
                    <?php if($brand['established_year']): ?>
                    <p><strong>Established:</strong> <?php echo $brand['established_year']; ?></p>
                    <?php endif; ?>
                    
                    <?php if($brand['employees_count']): ?>
                    <p><strong>Employees:</strong> <?php echo $brand['employees_count']; ?>+</p>
                    <?php endif; ?>
                    
                    <?php if($brand['subcategories']): 
                        $subcats = json_decode($brand['subcategories'], true);
                        if(is_array($subcats)):
                    ?>
                    <p><strong>Specialties:</strong></p>
                    <ul>
                        <?php foreach($subcats as $sub): ?>
                        <li><?php echo htmlspecialchars($sub); ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; endif; ?>
                </div>
                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-body">
                            <h6 class="mb-3"><i class="fas fa-clock text-success me-2"></i> Business Hours</h6>
                            <p class="mb-1">Saturday - Thursday: 9:00 AM - 9:00 PM</p>
                            <p>Friday: Closed</p>
                            
                            <hr>
                            
                            <h6 class="mb-3"><i class="fas fa-truck text-success me-2"></i> Delivery Info</h6>
                            <p class="mb-1">Free delivery on orders over 500 EGP</p>
                            <p>Delivery within 2-3 business days</p>
                            
                            <hr>
                            
                            <h6 class="mb-3"><i class="fas fa-undo text-success me-2"></i> Return Policy</h6>
                            <p>14-day return policy for unused items</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Similar Brands Recommendations -->
<?php if(!empty($similar_brands)): ?>
<section class="container my-5">
    <h3 class="mb-4"><i class="fas fa-clone text-success me-2"></i> Similar Brands You Might Like</h3>
    <div class="row g-4">
        <?php foreach($similar_brands as $similar): ?>
        <div class="col-lg-3 col-md-6">
            <div class="card recommendation-card h-100">
                <div class="card-body text-center">
                    <img src="<?php echo $similar['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                         class="rounded-circle mb-3" 
                         style="width: 80px; height: 80px; object-fit: cover; border: 2px solid var(--primary-color);"
                         alt="<?php echo htmlspecialchars($similar['name']); ?>">
                    <h6 class="card-title"><?php echo htmlspecialchars($similar['name']); ?></h6>
                    <p class="text-muted small"><?php echo htmlspecialchars($similar['category']); ?></p>
                    <div class="rating-stars mb-2">
                        <?php 
                        $sim_rating = round($similar['rating']);
                        for($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="fas fa-star <?php echo $i <= $sim_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <a href="brand.php?id=<?php echo $similar['id']; ?>" class="btn btn-outline-success btn-sm w-100">
                        View Brand
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Also Viewed Brands -->
<?php if(!empty($also_viewed)): ?>
<section class="container my-5">
    <h4 class="mb-4"><i class="fas fa-history text-success me-2"></i> Users Also Viewed</h4>
    <div class="row g-4">
        <?php foreach($also_viewed as $viewed): ?>
        <div class="col-lg-3 col-md-6">
            <div class="card recommendation-card h-100">
                <div class="card-body text-center">
                    <img src="<?php echo $viewed['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                         class="rounded-circle mb-3" 
                         style="width: 70px; height: 70px; object-fit: cover;"
                         alt="<?php echo htmlspecialchars($viewed['name']); ?>">
                    <h6 class="card-title"><?php echo htmlspecialchars($viewed['name']); ?></h6>
                    <a href="brand.php?id=<?php echo $viewed['id']; ?>" class="btn btn-sm btn-outline-success">
                        View
                    </a>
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
    <h4 class="mb-4"><i class="fas fa-magic text-success me-2"></i> Recommended For You</h4>
    <div class="row g-4">
        <?php foreach($personalized as $rec): ?>
        <div class="col-lg-3 col-md-6">
            <div class="card recommendation-card h-100">
                <div class="card-body text-center">
                    <img src="<?php echo $rec['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                         class="rounded-circle mb-3" 
                         style="width: 70px; height: 70px; object-fit: cover;"
                         alt="<?php echo htmlspecialchars($rec['name']); ?>">
                    <h6 class="card-title"><?php echo htmlspecialchars($rec['name']); ?></h6>
                    <a href="brand.php?id=<?php echo $rec['id']; ?>" class="btn btn-sm btn-outline-success">
                        Explore
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Brand Review Modal -->
<div class="modal fade" id="brandReviewModal" tabindex="-1" aria-labelledby="brandReviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="brandReviewModalLabel">
                    <i class="fas fa-star me-2"></i>Review <?php echo htmlspecialchars($brand['name']); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="api/add_brand_review.php" method="POST" enctype="multipart/form-data" id="brandReviewForm">
                <div class="modal-body">
                    <!-- Overall Rating -->
                    <div class="text-center mb-4">
                        <label class="form-label fw-bold fs-5">Overall Rating *</label>
                        <div class="rating-stars" id="brandRatingStars">
                            <i class="far fa-star fs-1" data-rating="1"></i>
                            <i class="far fa-star fs-1" data-rating="2"></i>
                            <i class="far fa-star fs-1" data-rating="3"></i>
                            <i class="far fa-star fs-1" data-rating="4"></i>
                            <i class="far fa-star fs-1" data-rating="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="brandRatingValue" required>
                    </div>
                    
                    <!-- Detailed Ratings -->
                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Communication</label>
                            <select class="form-select" name="communication_rating">
                                <option value="5">5 ★ Excellent</option>
                                <option value="4">4 ★ Good</option>
                                <option value="3">3 ★ Average</option>
                                <option value="2">2 ★ Poor</option>
                                <option value="1">1 ★ Terrible</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Shipping</label>
                            <select class="form-select" name="shipping_rating">
                                <option value="5">5 ★ Excellent</option>
                                <option value="4">4 ★ Good</option>
                                <option value="3">3 ★ Average</option>
                                <option value="2">2 ★ Poor</option>
                                <option value="1">1 ★ Terrible</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Quality</label>
                            <select class="form-select" name="quality_rating">
                                <option value="5">5 ★ Excellent</option>
                                <option value="4">4 ★ Good</option>
                                <option value="3">3 ★ Average</option>
                                <option value="2">2 ★ Poor</option>
                                <option value="1">1 ★ Terrible</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Review Title -->
                    <div class="mb-3">
                        <label class="form-label">Review Title</label>
                        <input type="text" class="form-control" name="title" placeholder="Summarize your experience">
                    </div>
                    
                    <!-- Review Text -->
                    <div class="mb-3">
                        <label class="form-label">Your Review *</label>
                        <textarea class="form-control" name="review" rows="4" required 
                                  placeholder="Tell others about your experience with this brand..."></textarea>
                    </div>
                    
                    <!-- Images -->
                    <div class="mb-3">
                        <label class="form-label">Add Photos (Optional)</label>
                        <input type="file" class="form-control" name="images[]" multiple accept="image/*">
                        <small class="text-muted">You can upload up to 5 images (Max 2MB each)</small>
                    </div>
                    
                    <input type="hidden" name="brand_id" value="<?php echo $brand_id; ?>">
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
<script src="assets/js/main.js"></script>

<script>
// Brand rating stars
document.addEventListener('DOMContentLoaded', function() {
    const stars = document.querySelectorAll('#brandRatingStars i');
    const ratingInput = document.getElementById('brandRatingValue');
    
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

// Change review sort
function changeReviewSort(sort) {
    window.location.href = '?id=<?php echo $brand_id; ?>&review_page=1&review_sort=' + sort + '#reviews';
}

// Toggle follow brand
function toggleFollow(brandId) {
    <?php if(!isset($_SESSION['user_id'])): ?>
    window.location.href = 'login.php?redirect=brand.php?id=<?php echo $brand_id; ?>';
    return;
    <?php endif; ?>
    
    const btn = event.currentTarget;
    const icon = btn.querySelector('i');
    const text = btn.querySelector('span');
    
    fetch('api/toggle_follow.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'brand_id=' + brandId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            if(data.action === 'followed') {
                btn.classList.remove('btn-outline-success');
                btn.classList.add('btn-success');
                icon.classList.remove('fa-plus');
                icon.classList.add('fa-check');
                text.textContent = 'Following';
            } else {
                btn.classList.remove('btn-success');
                btn.classList.add('btn-outline-success');
                icon.classList.remove('fa-check');
                icon.classList.add('fa-plus');
                text.textContent = 'Follow';
            }
            location.reload(); // Refresh to update follower count
        }
    });
}

// Like brand review
function likeBrandReview(reviewId) {
    <?php if(!isset($_SESSION['user_id'])): ?>
    window.location.href = 'login.php?redirect=brand.php?id=<?php echo $brand_id; ?>';
    return;
    <?php endif; ?>
    
    fetch('api/like_brand_review.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'review_id=' + reviewId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            location.reload();
        }
    });
}

// Handle review form submission
document.getElementById('brandReviewForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const rating = document.getElementById('brandRatingValue').value;
    if(!rating) {
        alert('Please select a rating');
        return;
    }
    
    const formData = new FormData(this);
    const submitBtn = document.getElementById('submitReviewBtn');
    const spinner = document.getElementById('reviewSpinner');
    
    submitBtn.disabled = true;
    spinner.classList.remove('d-none');
    
    fetch('api/add_brand_review.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            // Hide modal
            bootstrap.Modal.getInstance(document.getElementById('brandReviewModal')).hide();
            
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
</script>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>