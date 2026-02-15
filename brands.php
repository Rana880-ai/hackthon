<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$location = isset($_GET['location']) ? $_GET['location'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$verified = isset($_GET['verified']) ? true : false;
$featured = isset($_GET['featured']) ? true : false;

$limit = 12;
$offset = ($page - 1) * $limit;

// Get brands with filters (only approved brands)
$brands = getApprovedBrandsWithFilters($search, $category, $location, $sort, $verified, $featured, $limit, $offset);
$total_brands = getApprovedBrandsCount($search, $category, $location, $verified, $featured);
$total_pages = ceil($total_brands / $limit);

// Get all categories for filter dropdown (from approved brands only)
$categories = getCategoriesFromApprovedBrands();

// Get all locations for filter dropdown (from approved brands only)
$locations = getLocationsFromApprovedBrands();

// Get featured brands count
$featured_count = getFeaturedBrandsCount();

// Get trending brands for recommendations
$trending_brands = getTrendingBrands(4);

// Get popular brands for recommendations
$popular_brands = getPopularBrands(4);

// Get personalized recommendations for logged in user
$personalized = [];
if (isset($_SESSION['user_id'])) {
    $personalized = getPersonalizedBrandRecommendations($_SESSION['user_id'], 4);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Egyptian Brands - Egyptian Brands Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-color: #198754;
            --primary-dark: #146c43;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 60px 0;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('assets/images/pattern.png') repeat;
            opacity: 0.1;
        }
        
        .page-header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 10px;
        }
        
        .filter-sidebar {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
            position: sticky;
            top: 100px;
            transition: all 0.3s;
        }
        
        .filter-sidebar:hover {
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .filter-section {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .filter-section h5 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--primary-color);
            position: relative;
            padding-right: 20px;
        }
        
        .filter-section h5:after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 15px;
            background: var(--primary-color);
            border-radius: 3px;
        }
        
        .filter-section .form-check {
            margin-bottom: 10px;
        }
        
        .filter-section .form-check-input:checked {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .brand-card {
            transition: all 0.3s;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            height: 100%;
            position: relative;
            background: white;
        }
        
        .brand-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(25,135,84,0.15);
        }
        
        .brand-logo {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            margin: 25px auto 15px;
            border: 3px solid var(--primary-color);
            transition: all 0.3s;
        }
        
        .brand-card:hover .brand-logo {
            transform: scale(1.1);
        }
        
        .featured-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
            box-shadow: 0 2px 5px rgba(255,193,7,0.3);
        }
        
        .verified-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
            box-shadow: 0 2px 5px rgba(25,135,84,0.3);
        }
        
        .rating-stars {
            color: #ffc107;
            font-size: 0.9rem;
        }
        
        .stats-badge {
            background: #f8f9fa;
            padding: 5px 10px;
            border-radius: 20px;
            transition: all 0.3s;
            font-size: 0.85rem;
        }
        
        .stats-badge:hover {
            background: #e9ecef;
        }
        
        .pagination .page-link {
            color: var(--primary-color);
            border-radius: 8px;
            margin: 0 3px;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .quick-filter-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 25px;
            padding: 8px 20px;
            transition: all 0.3s;
            margin-right: 10px;
            margin-bottom: 10px;
            display: inline-block;
            cursor: pointer;
            color: #495057;
            text-decoration: none;
        }
        
        .quick-filter-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .quick-filter-btn.active {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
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
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        
        .recommendation-card .brand-logo-sm {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
            margin: 15px auto 10px;
        }
        
        .section-header {
            margin-bottom: 30px;
            position: relative;
        }
        
        .section-header h2 {
            font-size: 1.8rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .section-header h2:after {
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
        
        .active-filters {
            background: #f8f9fa;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .filter-badge {
            display: inline-block;
            background: white;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 10px;
            margin-bottom: 5px;
        }
        
        .filter-badge button {
            background: none;
            border: none;
            color: var(--primary-color);
            margin-left: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        
        .filter-badge button:hover {
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            .page-header h1 {
                font-size: 2.2rem;
            }
            
            .brand-logo {
                width: 80px;
                height: 80px;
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
            <form class="d-flex mx-auto" style="width: 400px;" action="brands.php" method="GET">
                <div class="input-group">
                    <input class="form-control" type="search" name="search" placeholder="Search brands..." value="<?php echo htmlspecialchars($search); ?>" id="searchInput">
                    <button class="btn btn-outline-success" type="submit">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </form>
            
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="brands.php">Browse Brands</a>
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

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1>Browse Egyptian Brands</h1>
                <p class="lead mb-0 opacity-75">Discover authentic Egyptian brands across the country</p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <p class="mb-0">
                    <i class="fas fa-store me-1"></i> 
                    <span class="fw-bold"><?php echo number_format($total_brands); ?></span> brands available
                </p>
                <?php if($featured_count > 0): ?>
                <small class="text-warning">
                    <i class="fas fa-star me-1"></i> <?php echo $featured_count; ?> featured brands
                </small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Quick Filters -->
<section class="container mt-4">
    <div class="d-flex flex-wrap align-items-center">
        <span class="text-muted me-3 mb-2"><i class="fas fa-bolt me-1"></i> Quick Filters:</span>
        <a href="brands.php?sort=popular" class="quick-filter-btn <?php echo $sort == 'popular' ? 'active' : ''; ?>">
            <i class="fas fa-fire me-1"></i> Most Popular
        </a>
        <a href="brands.php?sort=newest" class="quick-filter-btn <?php echo $sort == 'newest' ? 'active' : ''; ?>">
            <i class="fas fa-clock me-1"></i> Newest
        </a>
        <a href="brands.php?verified=1" class="quick-filter-btn <?php echo $verified ? 'active' : ''; ?>">
            <i class="fas fa-check-circle me-1"></i> Verified Only
        </a>
        <a href="brands.php?featured=1" class="quick-filter-btn <?php echo $featured ? 'active' : ''; ?>">
            <i class="fas fa-star me-1"></i> Featured
        </a>
        <a href="brands.php?sort=rating" class="quick-filter-btn <?php echo $sort == 'rating' ? 'active' : ''; ?>">
            <i class="fas fa-star-half-alt me-1"></i> Top Rated
        </a>
    </div>
</section>

<!-- Main Content -->
<section class="container my-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="filter-sidebar" data-aos="fade-left">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="mb-0"><i class="fas fa-sliders-h me-2 text-success"></i> Filters</h5>
                    <a href="brands.php" class="btn btn-sm btn-outline-secondary">Clear All</a>
                </div>
                
                <form action="brands.php" method="GET" id="filterForm">
                    <?php if($search): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    <?php if($sort != 'name'): ?>
                        <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort); ?>">
                    <?php endif; ?>
                    
                    <!-- Category Filter -->
                    <div class="filter-section">
                        <h5>Category</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="category" id="catAll" value="" 
                                <?php echo empty($category) ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <label class="form-check-label" for="catAll">All Categories</label>
                        </div>
                        <?php foreach($categories as $cat): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="category" 
                                id="cat<?php echo preg_replace('/\s+/', '', $cat['category']); ?>" 
                                value="<?php echo htmlspecialchars($cat['category']); ?>"
                                <?php echo $category == $cat['category'] ? 'checked' : ''; ?>
                                onchange="this.form.submit()">
                            <label class="form-check-label" for="cat<?php echo preg_replace('/\s+/', '', $cat['category']); ?>">
                                <?php echo htmlspecialchars($cat['category']); ?> 
                                <span class="text-muted">(<?php echo $cat['count']; ?>)</span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Location Filter -->
                    <div class="filter-section">
                        <h5>Location</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="location" id="locAll" value="" 
                                <?php echo empty($location) ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <label class="form-check-label" for="locAll">All Locations</label>
                        </div>
                        <?php foreach($locations as $loc): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="location" 
                                id="loc<?php echo preg_replace('/\s+/', '', $loc['location']); ?>" 
                                value="<?php echo htmlspecialchars($loc['location']); ?>"
                                <?php echo $location == $loc['location'] ? 'checked' : ''; ?>
                                onchange="this.form.submit()">
                            <label class="form-check-label" for="loc<?php echo preg_replace('/\s+/', '', $loc['location']); ?>">
                                <?php echo htmlspecialchars($loc['location']); ?>
                                <span class="text-muted">(<?php echo $loc['count']; ?>)</span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Additional Filters -->
                    <div class="filter-section">
                        <h5>Additional Filters</h5>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="verified" id="verifiedFilter" value="1"
                                <?php echo $verified ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <label class="form-check-label" for="verifiedFilter">
                                <i class="fas fa-check-circle text-success me-1"></i> Verified Brands Only
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="featured" id="featuredFilter" value="1"
                                <?php echo $featured ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <label class="form-check-label" for="featuredFilter">
                                <i class="fas fa-star text-warning me-1"></i> Featured Brands Only
                            </label>
                        </div>
                    </div>
                </form>
                
                <!-- Active Filters -->
                <?php if($search || $category || $location || $verified || $featured): ?>
                <hr>
                <div class="mt-3">
                    <h6 class="mb-2">Active Filters:</h6>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if($search): ?>
                        <span class="filter-badge">
                            <i class="fas fa-search me-1"></i> <?php echo htmlspecialchars($search); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search' => ''])); ?>" class="text-danger">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if($category): ?>
                        <span class="filter-badge">
                            <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($category); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['category' => ''])); ?>" class="text-danger">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if($location): ?>
                        <span class="filter-badge">
                            <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($location); ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['location' => ''])); ?>" class="text-danger">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if($verified): ?>
                        <span class="filter-badge">
                            <i class="fas fa-check-circle text-success me-1"></i> Verified
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['verified' => ''])); ?>" class="text-danger">×</a>
                        </span>
                        <?php endif; ?>
                        
                        <?php if($featured): ?>
                        <span class="filter-badge">
                            <i class="fas fa-star text-warning me-1"></i> Featured
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['featured' => ''])); ?>" class="text-danger">×</a>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Brands Grid -->
        <div class="col-lg-9">
            <!-- Results Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="mb-1">
                        <span class="badge bg-success"><?php echo number_format($total_brands); ?></span> Brands Found
                    </h5>
                    <small class="text-muted">
                        Showing page <?php echo $page; ?> of <?php echo $total_pages; ?>
                    </small>
                </div>
                
                <!-- Sort Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-outline-success dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-sort me-1"></i> 
                        Sort By: 
                        <?php
                        $sort_options = [
                            'name' => 'Name',
                            'newest' => 'Newest',
                            'popular' => 'Most Popular',
                            'products' => 'Most Products',
                            'rating' => 'Highest Rated'
                        ];
                        echo $sort_options[$sort] ?? 'Name';
                        ?>
                    </button>
                    <ul class="dropdown-menu">
                        <?php foreach($sort_options as $key => $label): ?>
                        <li>
                            <a class="dropdown-item <?php echo $sort == $key ? 'active' : ''; ?>" 
                               href="?<?php echo http_build_query(array_merge($_GET, ['sort' => $key, 'page' => 1])); ?>">
                                <?php echo $label; ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Brands Grid -->
            <?php if(empty($brands)): ?>
                <div class="empty-state">
                    <i class="fas fa-store"></i>
                    <h4>No Brands Found</h4>
                    <p class="text-muted mb-4">We couldn't find any brands matching your criteria.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="brands.php" class="btn btn-success">
                            <i class="fas fa-undo me-2"></i>Clear All Filters
                        </a>
                        <a href="register.php" class="btn btn-outline-success">
                            <i class="fas fa-plus me-2"></i>Register Your Brand
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach($brands as $brand): ?>
                    <div class="col-md-6 col-xl-4" data-aos="fade-up" data-aos-delay="<?php echo $loop_index * 50; ?>">
                        <div class="brand-card">
                            <?php if($brand['is_featured']): ?>
                            <span class="featured-badge">
                                <i class="fas fa-star me-1"></i> Featured
                            </span>
                            <?php endif; ?>
                            
                            <?php if($brand['is_verified']): ?>
                            <span class="verified-badge">
                                <i class="fas fa-check-circle me-1"></i> Verified
                            </span>
                            <?php endif; ?>
                            
                            <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                                 class="brand-logo" 
                                 alt="<?php echo htmlspecialchars($brand['name']); ?>">
                            
                            <div class="card-body text-center">
                                <h5 class="card-title"><?php echo htmlspecialchars($brand['name']); ?></h5>
                                
                                <p class="text-muted small mb-2">
                                    <i class="fas fa-map-marker-alt text-success me-1"></i>
                                    <?php echo htmlspecialchars($brand['location']); ?>
                                </p>
                                
                                <p class="mb-2">
                                    <span class="badge bg-light text-dark">
                                        <?php echo htmlspecialchars($brand['category']); ?>
                                    </span>
                                </p>
                                
                                <!-- Rating -->
                                <div class="rating-stars mb-2">
                                    <?php 
                                    $rating = round($brand['rating'] ?? 0);
                                    for($i = 1; $i <= 5; $i++):
                                    ?>
                                    <i class="fas fa-star <?php echo $i <= $rating ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                    <span class="text-muted ms-1">(<?php echo $brand['reviews_count'] ?? 0; ?>)</span>
                                </div>
                                
                                <!-- Stats -->
                                <div class="d-flex justify-content-center gap-2 mb-3">
                                    <span class="stats-badge">
                                        <i class="far fa-eye text-success"></i> <?php echo number_format($brand['total_views'] ?? 0); ?>
                                    </span>
                                    <span class="stats-badge">
                                        <i class="fas fa-box text-primary"></i> <?php echo $brand['products_count'] ?? 0; ?>
                                    </span>
                                    <span class="stats-badge">
                                        <i class="fas fa-heart text-danger"></i> <?php echo number_format($brand['followers_count'] ?? 0); ?>
                                    </span>
                                </div>
                                
                                <!-- Action Buttons -->
                                <div class="d-grid gap-2">
                                    <a href="brand.php?id=<?php echo $brand['id']; ?>" class="btn btn-success">
                                        <i class="fas fa-store me-2"></i>Visit Brand
                                    </a>
                                    
                                    <?php if(isset($_SESSION['user_id'])): ?>
                                    <button class="btn btn-outline-success btn-sm" onclick="followBrand(<?php echo $brand['id']; ?>)">
                                        <i class="far fa-heart me-1"></i> Follow
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Pagination -->
                <?php if($total_pages > 1): ?>
                <nav class="mt-5">
                    <ul class="pagination justify-content-center">
                        <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="fas fa-chevron-left"></i> Previous
                            </a>
                        </li>
                        
                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        if($start > 1) {
                            echo '<li class="page-item"><a class="page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a></li>';
                            if($start > 2) {
                                echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                            }
                        }
                        
                        for($i = $start; $i <= $end; $i++):
                        ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if($end < $total_pages): ?>
                            <?php if($end < $total_pages - 1): ?>
                            <li class="page-item disabled"><span class="page-link">...</span></li>
                            <?php endif; ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $total_pages])); ?>"><?php echo $total_pages; ?></a>
                            </li>
                        <?php endif; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Trending Brands Recommendations -->
<?php if(!empty($trending_brands)): ?>
<section class="container my-5">
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fas fa-fire text-danger me-2"></i> Trending Brands</h2>
            <p class="text-muted">Most popular brands right now</p>
        </div>
        <a href="brands.php?sort=popular" class="view-all-link">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    
    <div class="row g-4">
        <?php foreach($trending_brands as $trending): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card text-center">
                <img src="<?php echo $trending['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                     class="brand-logo-sm" 
                     alt="<?php echo htmlspecialchars($trending['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($trending['name']); ?></h6>
                    <p class="text-muted small"><?php echo htmlspecialchars($trending['category']); ?></p>
                    <div class="rating-stars small mb-2">
                        <?php 
                        $trend_rating = round($trending['rating'] ?? 0);
                        for($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="fas fa-star <?php echo $i <= $trend_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <a href="brand.php?id=<?php echo $trending['id']; ?>" class="btn btn-sm btn-outline-success w-100">
                        View Brand
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<!-- Popular Brands Recommendations -->
<?php if(!empty($popular_brands)): ?>
<section class="container my-5">
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fas fa-star text-warning me-2"></i> Popular Brands</h2>
            <p class="text-muted">Most followed and viewed brands</p>
        </div>
        <a href="brands.php?sort=popular" class="view-all-link">
            View All <i class="fas fa-arrow-right ms-1"></i>
        </a>
    </div>
    
    <div class="row g-4">
        <?php foreach($popular_brands as $popular): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card text-center">
                <img src="<?php echo $popular['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                     class="brand-logo-sm" 
                     alt="<?php echo htmlspecialchars($popular['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($popular['name']); ?></h6>
                    <p class="text-muted small"><?php echo htmlspecialchars($popular['category']); ?></p>
                    <div class="d-flex justify-content-center gap-2 small text-muted mb-2">
                        <span><i class="far fa-eye"></i> <?php echo number_format($popular['total_views'] ?? 0); ?></span>
                        <span><i class="fas fa-heart"></i> <?php echo number_format($popular['followers_count'] ?? 0); ?></span>
                    </div>
                    <a href="brand.php?id=<?php echo $popular['id']; ?>" class="btn btn-sm btn-outline-success w-100">
                        View Brand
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
    <div class="section-header d-flex justify-content-between align-items-center">
        <div>
            <h2><i class="fas fa-magic text-primary me-2"></i> Recommended For You</h2>
            <p class="text-muted">Based on your interests and activity</p>
        </div>
    </div>
    
    <div class="row g-4">
        <?php foreach($personalized as $rec): ?>
        <div class="col-lg-3 col-md-6">
            <div class="recommendation-card text-center">
                <img src="<?php echo $rec['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                     class="brand-logo-sm" 
                     alt="<?php echo htmlspecialchars($rec['name']); ?>">
                <div class="card-body">
                    <h6 class="card-title"><?php echo htmlspecialchars($rec['name']); ?></h6>
                    <p class="text-muted small"><?php echo htmlspecialchars($rec['category']); ?></p>
                    <div class="rating-stars small mb-2">
                        <?php 
                        $rec_rating = round($rec['rating'] ?? 0);
                        for($i = 1; $i <= 5; $i++):
                        ?>
                        <i class="fas fa-star <?php echo $i <= $rec_rating ? 'text-warning' : 'text-muted'; ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <a href="brand.php?id=<?php echo $rec['id']; ?>" class="btn btn-sm btn-outline-success w-100">
                        Explore
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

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

<!-- AOS Animation Library -->
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>

<script src="assets/js/main.js"></script>

<script>
    // Initialize AOS
    AOS.init({
        duration: 800,
        once: true,
        offset: 50
    });

    // Follow brand function
    function followBrand(brandId) {
        <?php if(!isset($_SESSION['user_id'])): ?>
        window.location.href = 'login.php?redirect=brands.php';
        return;
        <?php endif; ?>
        
        fetch('api/toggle_follow.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'brand_id=' + brandId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                location.reload();
            }
        });
    }

    // Live search with debounce
    let searchTimeout;
    document.getElementById('searchInput')?.addEventListener('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            document.getElementById('filterForm').submit();
        }, 500);
    });

    // Save scroll position
    window.addEventListener('beforeunload', function() {
        sessionStorage.setItem('scrollPosition', window.scrollY);
    });

    window.addEventListener('load', function() {
        const scrollPosition = sessionStorage.getItem('scrollPosition');
        if(scrollPosition) {
            window.scrollTo(0, parseInt(scrollPosition));
            sessionStorage.removeItem('scrollPosition');
        }
    });
</script>

</body>
</html>