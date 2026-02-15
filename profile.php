<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login first';
    header('Location: login.php?redirect=profile.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Get user data
global $db;
$user = $db->selectOne("SELECT * FROM users WHERE id = ?", [$user_id]);

if (!$user) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Get user statistics
$stats = [
    'total_orders' => $db->selectOne("SELECT COUNT(*) as count FROM orders WHERE user_id = ?", [$user_id])['count'] ?? 0,
    'total_reviews' => $db->selectOne("SELECT COUNT(*) as count FROM product_reviews WHERE user_id = ?", [$user_id])['count'] ?? 0,
    'wishlist_count' => $db->selectOne("SELECT COUNT(*) as count FROM wishlists WHERE user_id = ?", [$user_id])['count'] ?? 0,
    'following_brands' => $db->selectOne("SELECT COUNT(*) as count FROM brand_followers WHERE user_id = ?", [$user_id])['count'] ?? 0
];

// Get recent orders
$recent_orders = $db->select("SELECT o.*, 
                              COUNT(oi.id) as items_count,
                              SUM(oi.total) as order_total
                              FROM orders o
                              LEFT JOIN order_items oi ON o.id = oi.order_id
                              WHERE o.user_id = ?
                              GROUP BY o.id
                              ORDER BY o.created_at DESC
                              LIMIT 5", [$user_id]);

// Get wishlist items
$wishlist = $db->select("SELECT w.*, p.name, p.price, p.image, p.slug,
                        b.name as brand_name, b.id as brand_id
                        FROM wishlists w
                        JOIN products p ON w.product_id = p.id
                        JOIN brands b ON p.brand_id = b.id
                        WHERE w.user_id = ?
                        ORDER BY w.created_at DESC
                        LIMIT 4", [$user_id]);

// Get recent reviews
$recent_reviews = $db->select("SELECT r.*, p.name as product_name, p.image as product_image
                              FROM product_reviews r
                              JOIN products p ON r.product_id = p.id
                              WHERE r.user_id = ?
                              ORDER BY r.created_at DESC
                              LIMIT 3", [$user_id]);

// Get followed brands
$followed_brands = $db->select("SELECT b.*, bf.created_at as followed_at
                               FROM brand_followers bf
                               JOIN brands b ON bf.brand_id = b.id
                               WHERE bf.user_id = ?
                               ORDER BY bf.created_at DESC
                               LIMIT 4", [$user_id]);

// Handle profile update messages
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo htmlspecialchars($user['name']); ?> | Egyptian Brands</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #198754;
            --primary-dark: #146c43;
        }
        
        body {
            background: #f8f9fa;
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 60px 0 100px;
            margin-bottom: -70px;
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/pattern.png') repeat;
            opacity: 0.1;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 4px solid white;
            object-fit: cover;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            transition: all 0.3s;
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
        }
        
        .profile-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            transition: all 0.3s;
        }
        
        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-radius: 15px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            transform: rotate(45deg);
            transition: all 0.5s;
        }
        
        .stat-card:hover::before {
            transform: rotate(45deg) translate(10%, 10%);
        }
        
        .stat-card:nth-child(2) {
            background: linear-gradient(135deg, #f093fb, #f5576c);
        }
        
        .stat-card:nth-child(3) {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
        }
        
        .stat-card:nth-child(4) {
            background: linear-gradient(135deg, #43e97b, #38f9d7);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            margin: 10px 0;
        }
        
        .stat-label {
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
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
        
        .order-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
            transition: all 0.3s;
        }
        
        .order-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .order-status {
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-processing {
            background: #cce5ff;
            color: #004085;
        }
        
        .status-shipped {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .status-delivered {
            background: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }
        
        .wishlist-item {
            display: flex;
            align-items: center;
            padding: 10px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }
        
        .wishlist-item:hover {
            background: #f8f9fa;
        }
        
        .wishlist-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }
        
        .review-item {
            border-left: 3px solid var(--primary-color);
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 0 10px 10px 0;
        }
        
        .rating-stars {
            color: #ffc107;
        }
        
        .brand-follow-card {
            text-align: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 10px;
            transition: all 0.3s;
        }
        
        .brand-follow-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .brand-follow-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 10px;
            border: 2px solid var(--primary-color);
        }
        
        .btn-edit {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            padding: 8px 20px;
            border-radius: 25px;
            transition: all 0.3s;
        }
        
        .btn-edit:hover {
            background: white;
            color: var(--primary-color);
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .info-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .info-label {
            color: #6c757d;
            font-size: 0.85rem;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 1.1rem;
            font-weight: 600;
            color: #333;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            background: #f8f9fa;
            border-radius: 15px;
        }
        
        .empty-state i {
            font-size: 3rem;
            color: #dee2e6;
            margin-bottom: 15px;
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
                <?php if(isset($_SESSION['brand_id'])): ?>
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
                    <a class="nav-link active" href="profile.php">
                        <i class="fas fa-user"></i> My Profile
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

<!-- Profile Header -->
<section class="profile-header">
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-md-8">
                <div class="d-flex align-items-center">
                    <img src="<?php echo $user['avatar'] ?? 'assets/images/avatar-placeholder.jpg'; ?>" 
                         class="profile-avatar me-4" 
                         alt="<?php echo htmlspecialchars($user['name']); ?>"
                         id="profileAvatar">
                    <div>
                        <h1 class="display-5 mb-2"><?php echo htmlspecialchars($user['name']); ?></h1>
                        <p class="lead mb-0 opacity-75">
                            <i class="fas fa-envelope me-2"></i><?php echo htmlspecialchars($user['email']); ?>
                            <?php if($user['phone']): ?>
                            | <i class="fas fa-phone ms-3 me-2"></i><?php echo htmlspecialchars($user['phone']); ?>
                            <?php endif; ?>
                        </p>
                        <p class="mb-0 mt-2">
                            <i class="fas fa-calendar-alt me-2"></i>Member since <?php echo date('F Y', strtotime($user['created_at'])); ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-md-end mt-4 mt-md-0">
                <button class="btn-edit" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                    <i class="fas fa-edit me-2"></i>Edit Profile
                </button>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="container my-5">
    <!-- Success/Error Messages -->
    <?php if($success_message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?php echo $success_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <?php if($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <?php echo $error_message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row g-4 mb-5">
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="fas fa-shopping-bag fa-3x opacity-50 mb-2"></i>
                <div class="stat-number"><?php echo $stats['total_orders']; ?></div>
                <div class="stat-label">Total Orders</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="fas fa-star fa-3x opacity-50 mb-2"></i>
                <div class="stat-number"><?php echo $stats['total_reviews']; ?></div>
                <div class="stat-label">Reviews</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="fas fa-heart fa-3x opacity-50 mb-2"></i>
                <div class="stat-number"><?php echo $stats['wishlist_count']; ?></div>
                <div class="stat-label">Wishlist</div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="stat-card">
                <i class="fas fa-store fa-3x opacity-50 mb-2"></i>
                <div class="stat-number"><?php echo $stats['following_brands']; ?></div>
                <div class="stat-label">Following</div>
            </div>
        </div>
    </div>
    
    <!-- Profile Tabs -->
    <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="overview-tab" data-bs-toggle="tab" data-bs-target="#overview" type="button" role="tab">
                <i class="fas fa-home"></i> Overview
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="orders-tab" data-bs-toggle="tab" data-bs-target="#orders" type="button" role="tab">
                <i class="fas fa-shopping-bag"></i> My Orders
                <?php if($stats['total_orders'] > 0): ?>
                <span class="badge bg-success ms-2"><?php echo $stats['total_orders']; ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="wishlist-tab" data-bs-toggle="tab" data-bs-target="#wishlist" type="button" role="tab">
                <i class="fas fa-heart"></i> Wishlist
                <?php if($stats['wishlist_count'] > 0): ?>
                <span class="badge bg-success ms-2"><?php echo $stats['wishlist_count']; ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button" role="tab">
                <i class="fas fa-star"></i> My Reviews
                <?php if($stats['total_reviews'] > 0): ?>
                <span class="badge bg-success ms-2"><?php echo $stats['total_reviews']; ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="following-tab" data-bs-toggle="tab" data-bs-target="#following" type="button" role="tab">
                <i class="fas fa-store"></i> Following
                <?php if($stats['following_brands'] > 0): ?>
                <span class="badge bg-success ms-2"><?php echo $stats['following_brands']; ?></span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="settings-tab" data-bs-toggle="tab" data-bs-target="#settings" type="button" role="tab">
                <i class="fas fa-cog"></i> Settings
            </button>
        </li>
    </ul>
    
    <!-- Tab Content -->
    <div class="tab-content">
        <!-- Overview Tab -->
        <div class="tab-pane fade show active" id="overview" role="tabpanel">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Recent Orders -->
                    <div class="profile-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0"><i class="fas fa-history text-success me-2"></i>Recent Orders</h5>
                            <a href="#orders" onclick="document.getElementById('orders-tab').click()" class="btn btn-sm btn-outline-success">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        
                        <?php if(empty($recent_orders)): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-bag"></i>
                            <h6>No orders yet</h6>
                            <p class="text-muted">Start shopping to see your orders here</p>
                            <a href="products.php" class="btn btn-success btn-sm">Browse Products</a>
                        </div>
                        <?php else: ?>
                            <?php foreach($recent_orders as $order): ?>
                            <div class="order-card">
                                <div class="row align-items-center">
                                    <div class="col-md-3">
                                        <small class="text-muted">Order #<?php echo $order['id']; ?></small>
                                        <div class="fw-bold"><?php echo date('M d, Y', strtotime($order['created_at'])); ?></div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Total</small>
                                        <div class="fw-bold text-success">EGP <?php echo number_format($order['order_total'] ?? 0); ?></div>
                                    </div>
                                    <div class="col-md-3">
                                        <small class="text-muted">Items</small>
                                        <div><?php echo $order['items_count']; ?> products</div>
                                    </div>
                                    <div class="col-md-3 text-end">
                                        <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Recent Reviews -->
                    <div class="profile-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0"><i class="fas fa-star text-success me-2"></i>Recent Reviews</h5>
                            <a href="#reviews" onclick="document.getElementById('reviews-tab').click()" class="btn btn-sm btn-outline-success">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        
                        <?php if(empty($recent_reviews)): ?>
                        <div class="empty-state">
                            <i class="fas fa-star"></i>
                            <h6>No reviews yet</h6>
                            <p class="text-muted">Share your experience with products you've bought</p>
                        </div>
                        <?php else: ?>
                            <?php foreach($recent_reviews as $review): ?>
                            <div class="review-item">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($review['product_name']); ?></h6>
                                        <div class="rating-stars mb-2">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                </div>
                                <p class="mb-0 small"><?php echo htmlspecialchars(substr($review['review'], 0, 100)) . '...'; ?></p>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <!-- Wishlist Preview -->
                    <div class="profile-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0"><i class="fas fa-heart text-success me-2"></i>Wishlist</h5>
                            <a href="#wishlist" onclick="document.getElementById('wishlist-tab').click()" class="btn btn-sm btn-outline-success">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        
                        <?php if(empty($wishlist)): ?>
                        <div class="empty-state">
                            <i class="fas fa-heart"></i>
                            <h6>Wishlist is empty</h6>
                            <p class="text-muted">Save your favorite products here</p>
                        </div>
                        <?php else: ?>
                            <?php foreach($wishlist as $item): ?>
                            <div class="wishlist-item">
                                <img src="<?php echo $item['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                     class="wishlist-image" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>">
                                <div class="flex-grow-1">
                                    <h6 class="mb-1"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <p class="text-success fw-bold mb-0">EGP <?php echo number_format($item['price']); ?></p>
                                    <small class="text-muted"><?php echo htmlspecialchars($item['brand_name']); ?></small>
                                </div>
                                <a href="product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Following Preview -->
                    <div class="profile-card">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="mb-0"><i class="fas fa-store text-success me-2"></i>Following</h5>
                            <a href="#following" onclick="document.getElementById('following-tab').click()" class="btn btn-sm btn-outline-success">
                                View All <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                        
                        <?php if(empty($followed_brands)): ?>
                        <div class="empty-state">
                            <i class="fas fa-store"></i>
                            <h6>Not following any brands</h6>
                            <p class="text-muted">Follow brands to get updates</p>
                        </div>
                        <?php else: ?>
                            <div class="row g-2">
                                <?php foreach($followed_brands as $brand): ?>
                                <div class="col-6">
                                    <a href="brand.php?id=<?php echo $brand['id']; ?>" class="text-decoration-none">
                                        <div class="brand-follow-card">
                                            <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                                                 class="brand-follow-logo" 
                                                 alt="<?php echo htmlspecialchars($brand['name']); ?>">
                                            <h6 class="mb-0 small"><?php echo htmlspecialchars($brand['name']); ?></h6>
                                        </div>
                                    </a>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Orders Tab -->
        <div class="tab-pane fade" id="orders" role="tabpanel">
            <div class="profile-card">
                <h5 class="mb-4"><i class="fas fa-shopping-bag text-success me-2"></i>My Orders</h5>
                
                <?php 
                $all_orders = $db->select("SELECT o.*, 
                                          COUNT(oi.id) as items_count,
                                          SUM(oi.total) as order_total
                                          FROM orders o
                                          LEFT JOIN order_items oi ON o.id = oi.order_id
                                          WHERE o.user_id = ?
                                          GROUP BY o.id
                                          ORDER BY o.created_at DESC", [$user_id]);
                
                if(empty($all_orders)): 
                ?>
                <div class="empty-state">
                    <i class="fas fa-shopping-bag"></i>
                    <h4>No orders yet</h4>
                    <p class="text-muted">Start shopping to see your orders here</p>
                    <a href="products.php" class="btn btn-success">Browse Products</a>
                </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($all_orders as $order): ?>
                                <tr>
                                    <td>#<?php echo $order['id']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['created_at'])); ?></td>
                                    <td><?php echo $order['items_count']; ?> items</td>
                                    <td class="fw-bold text-success">EGP <?php echo number_format($order['order_total'] ?? 0); ?></td>
                                    <td>
                                        <span class="order-status status-<?php echo strtolower($order['status']); ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-success" onclick="viewOrder(<?php echo $order['id']; ?>)">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Wishlist Tab -->
        <div class="tab-pane fade" id="wishlist" role="tabpanel">
            <div class="profile-card">
                <h5 class="mb-4"><i class="fas fa-heart text-success me-2"></i>My Wishlist</h5>
                
                <?php 
                $all_wishlist = getUserWishlist($user_id);
                
                if(empty($all_wishlist)): 
                ?>
                <div class="empty-state">
                    <i class="fas fa-heart"></i>
                    <h4>Wishlist is empty</h4>
                    <p class="text-muted">Save your favorite products here</p>
                    <a href="products.php" class="btn btn-success">Browse Products</a>
                </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach($all_wishlist as $item): ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="card product-card h-100">
                                <img src="<?php echo $item['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($item['name']); ?>"
                                     style="height: 150px; object-fit: cover;">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <p class="text-muted small">by <?php echo htmlspecialchars($item['brand_name']); ?></p>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="price">EGP <?php echo number_format($item['price']); ?></span>
                                        <div>
                                            <a href="product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button class="btn btn-sm btn-outline-danger" onclick="removeFromWishlist(<?php echo $item['product_id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Reviews Tab -->
        <div class="tab-pane fade" id="reviews" role="tabpanel">
            <div class="profile-card">
                <h5 class="mb-4"><i class="fas fa-star text-success me-2"></i>My Reviews</h5>
                
                <?php 
                $all_reviews = $db->select("SELECT r.*, p.name as product_name, p.image as product_image
                                          FROM product_reviews r
                                          JOIN products p ON r.product_id = p.id
                                          WHERE r.user_id = ?
                                          ORDER BY r.created_at DESC", [$user_id]);
                
                if(empty($all_reviews)): 
                ?>
                <div class="empty-state">
                    <i class="fas fa-star"></i>
                    <h4>No reviews yet</h4>
                    <p class="text-muted">Share your experience with products you've bought</p>
                </div>
                <?php else: ?>
                    <?php foreach($all_reviews as $review): ?>
                    <div class="review-item">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex">
                                    <img src="<?php echo $review['product_image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                         style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;"
                                         class="me-3">
                                    <div>
                                        <h6><?php echo htmlspecialchars($review['product_name']); ?></h6>
                                        <div class="rating-stars mb-2">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                                <p class="mt-2"><?php echo htmlspecialchars($review['review']); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                                <div class="mt-2">
                                    <span class="badge bg-<?php echo $review['status'] == 'approved' ? 'success' : 'warning'; ?>">
                                        <?php echo ucfirst($review['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Following Tab -->
        <div class="tab-pane fade" id="following" role="tabpanel">
            <div class="profile-card">
                <h5 class="mb-4"><i class="fas fa-store text-success me-2"></i>Brands I Follow</h5>
                
                <?php 
                $all_following = $db->select("SELECT b.*, bf.created_at as followed_at
                                            FROM brand_followers bf
                                            JOIN brands b ON bf.brand_id = b.id
                                            WHERE bf.user_id = ?
                                            ORDER BY bf.created_at DESC", [$user_id]);
                
                if(empty($all_following)): 
                ?>
                <div class="empty-state">
                    <i class="fas fa-store"></i>
                    <h4>Not following any brands</h4>
                    <p class="text-muted">Follow brands to get updates on new products</p>
                    <a href="brands.php" class="btn btn-success">Browse Brands</a>
                </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach($all_following as $brand): ?>
                        <div class="col-md-3 col-sm-4 col-6">
                            <div class="card brand-follow-card">
                                <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                                     class="brand-follow-logo" 
                                     alt="<?php echo htmlspecialchars($brand['name']); ?>">
                                <h6><?php echo htmlspecialchars($brand['name']); ?></h6>
                                <p class="small text-muted mb-2"><?php echo $brand['category']; ?></p>
                                <div class="d-flex justify-content-center gap-2">
                                    <a href="brand.php?id=<?php echo $brand['id']; ?>" class="btn btn-sm btn-success">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-outline-danger" onclick="unfollowBrand(<?php echo $brand['id']; ?>)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <small class="text-muted mt-2">Followed <?php echo date('M d', strtotime($brand['followed_at'])); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Settings Tab -->
        <div class="tab-pane fade" id="settings" role="tabpanel">
            <div class="row">
                <div class="col-md-6">
                    <div class="profile-card">
                        <h5 class="mb-4"><i class="fas fa-user text-success me-2"></i>Personal Information</h5>
                        
                        <form action="api/update_profile.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Full Name</label>
                                <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location</label>
                                <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Bio</label>
                                <textarea class="form-control" name="bio" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="profile-card">
                        <h5 class="mb-4"><i class="fas fa-lock text-success me-2"></i>Change Password</h5>
                        
                        <form action="api/change_password.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" name="current_password" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">New Password</label>
                                <input type="password" class="form-control" name="new_password" required minlength="8">
                                <small class="text-muted">Minimum 8 characters</small>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" name="confirm_password" required>
                            </div>
                            
                            <button type="submit" class="btn btn-success w-100">
                                <i class="fas fa-key me-2"></i>Change Password
                            </button>
                        </form>
                    </div>
                    
                    <div class="profile-card mt-4">
                        <h5 class="mb-4"><i class="fas fa-bell text-success me-2"></i>Notifications</h5>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="emailOrders" checked>
                            <label class="form-check-label" for="emailOrders">
                                Email me about order updates
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="emailPromotions" checked>
                            <label class="form-check-label" for="emailPromotions">
                                Email me about promotions and deals
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="emailReviews">
                            <label class="form-check-label" for="emailReviews">
                                Email me when someone likes my review
                            </label>
                        </div>
                        
                        <button class="btn btn-success w-100" onclick="saveNotifications()">
                            <i class="fas fa-save me-2"></i>Save Preferences
                        </button>
                    </div>
                    
                    <div class="profile-card mt-4 border-danger">
                        <h5 class="mb-4 text-danger"><i class="fas fa-exclamation-triangle me-2"></i>Danger Zone</h5>
                        
                        <button class="btn btn-outline-danger w-100" onclick="deleteAccount()">
                            <i class="fas fa-trash me-2"></i>Delete Account
                        </button>
                        <small class="text-muted d-block mt-2">This action cannot be undone</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Edit Profile Modal -->
<div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editProfileModalLabel">
                    <i class="fas fa-user-edit me-2"></i>Edit Profile
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="api/update_profile.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <img src="<?php echo $user['avatar'] ?? 'assets/images/avatar-placeholder.jpg'; ?>" 
                             class="profile-avatar" 
                             id="avatarPreview"
                             style="width: 100px; height: 100px; cursor: pointer;"
                             onclick="document.getElementById('avatarInput').click()">
                        <p class="mt-2">Click to change avatar</p>
                        <input type="file" class="d-none" id="avatarInput" name="avatar" accept="image/*" onchange="previewAvatar(this)">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Location</label>
                        <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Bio</label>
                        <textarea class="form-control" name="bio" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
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
<script src="assets/js/main.js"></script>

<script>
// Preview avatar before upload
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            document.getElementById('avatarPreview').src = e.target.result;
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Remove from wishlist
function removeFromWishlist(productId) {
    if(confirm('Remove this item from your wishlist?')) {
        fetch('api/toggle_wishlist.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            }
        });
    }
}

// Unfollow brand
function unfollowBrand(brandId) {
    if(confirm('Unfollow this brand?')) {
        fetch('api/toggle_follow.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'brand_id=' + brandId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            }
        });
    }
}

// View order details
function viewOrder(orderId) {
    // يمكنك توجيه المستخدم إلى صفحة تفاصيل الطلب
    alert('Order details for #' + orderId);
}

// Save notification preferences
function saveNotifications() {
    alert('Notification preferences saved!');
}

// Delete account
function deleteAccount() {
    if(confirm('Are you sure you want to delete your account? This action cannot be undone!')) {
        if(confirm('Please confirm again. All your data will be permanently deleted.')) {
            // يمكنك إضافة طلب AJAX هنا لحذف الحساب
            alert('Account deletion request sent');
        }
    }
}

// Switch tabs from links
document.querySelectorAll('[data-bs-toggle="tab"]').forEach(tab => {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        new bootstrap.Tab(this).show();
    });
});
</script>

</body>
</html>