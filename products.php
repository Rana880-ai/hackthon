<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Get filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? $_GET['category'] : '';
$location = isset($_GET['location']) ? $_GET['location'] : '';
$min_price = isset($_GET['min_price']) ? floatval($_GET['min_price']) : 0;
$max_price = isset($_GET['max_price']) ? floatval($_GET['max_price']) : 100000;
$brand = isset($_GET['brand']) ? intval($_GET['brand']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'trending';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get products with filters
$products = getProductsWithFilters([
    'search' => $search,
    'category' => $category,
    'location' => $location,
    'min_price' => $min_price,
    'max_price' => $max_price,
    'brand' => $brand,
    'sort' => $sort,
    'limit' => $limit,
    'offset' => $offset
]);

$total_products = getProductsCount([
    'search' => $search,
    'category' => $category,
    'location' => $location,
    'min_price' => $min_price,
    'max_price' => $max_price,
    'brand' => $brand
]);
$total_pages = ceil($total_products / $limit);

// Get filter options
$categories = getCategories();
$locations = getLocations();
$brands = getBrands();
$price_range = getPriceRange();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Egyptian Products - Egyptian Brands Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .product-card {
            transition: transform 0.3s, box-shadow 0.3s;
            height: 100%;
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        .product-image {
            height: 250px;
            object-fit: cover;
            transition: transform 0.5s;
        }
        .product-card:hover .product-image {
            transform: scale(1.05);
        }
        .badge-made-in-egypt {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #198754;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
        }
        .badge-hot {
            position: absolute;
            top: 10px;
            left: 10px;
            background: #dc3545;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            z-index: 1;
        }
        .filter-sidebar {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            position: sticky;
            top: 100px;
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
            color: #198754;
        }
        .price-input {
            width: 80px;
            display: inline-block;
        }
        .active-filters {
            background: #f8f9fa;
            padding: 10px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .filter-badge {
            display: inline-block;
            background: #e8f5e9;
            color: #198754;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
            margin-right: 10px;
            margin-bottom: 10px;
        }
        .filter-badge button {
            background: none;
            border: none;
            color: #198754;
            margin-left: 5px;
            cursor: pointer;
        }
        .filter-badge button:hover {
            color: #dc3545;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <img src="assets/images/egypt-flag.png" alt="Egypt" width="30" height="20" class="d-inline-block align-text-top">
            Egyptian Brands
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <form class="d-flex mx-auto" style="width: 400px;" action="products.php" method="GET">
                <div class="input-group">
                    <input class="form-control" type="search" name="search" placeholder="Search products..." value="<?php echo htmlspecialchars($search); ?>">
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
                    <a class="nav-link" href="register.php">Become a Partner</a>
                </li>
                <?php if(isset($_SESSION['brand_id'])): ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['brand_name']); ?>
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
            </ul>
        </div>
    </div>
</nav>

<!-- Page Header -->
<section class="bg-light py-4">
    <div class="container">
        <h1 class="display-6 mb-0">Browse Egyptian Products</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="index.html" class="text-success">Home</a></li>
                <li class="breadcrumb-item active" aria-current="page">Products</li>
            </ol>
        </nav>
    </div>
</section>

<!-- Active Filters -->
<?php if($search || $category || $location || $min_price > 0 || $max_price < 100000 || $brand): ?>
<section class="container mt-4">
    <div class="active-filters">
        <span class="text-muted me-3"><i class="fas fa-filter me-1"></i> Active Filters:</span>
        
        <?php if($search): ?>
        <span class="filter-badge">
            <i class="fas fa-search me-1"></i> "<?php echo htmlspecialchars($search); ?>"
            <button onclick="removeFilter('search')"><i class="fas fa-times"></i></button>
        </span>
        <?php endif; ?>
        
        <?php if($category): ?>
        <span class="filter-badge">
            <i class="fas fa-tag me-1"></i> <?php echo htmlspecialchars($category); ?>
            <button onclick="removeFilter('category')"><i class="fas fa-times"></i></button>
        </span>
        <?php endif; ?>
        
        <?php if($location): ?>
        <span class="filter-badge">
            <i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($location); ?>
            <button onclick="removeFilter('location')"><i class="fas fa-times"></i></button>
        </span>
        <?php endif; ?>
        
        <?php if($min_price > 0 || $max_price < 100000): ?>
        <span class="filter-badge">
            <i class="fas fa-money-bill me-1"></i> 
            EGP <?php echo number_format($min_price); ?> - EGP <?php echo number_format($max_price); ?>
            <button onclick="removeFilter('price')"><i class="fas fa-times"></i></button>
        </span>
        <?php endif; ?>
        
        <?php if($brand): 
            $brand_name = getBrandName($brand);
        ?>
        <span class="filter-badge">
            <i class="fas fa-store me-1"></i> <?php echo htmlspecialchars($brand_name); ?>
            <button onclick="removeFilter('brand')"><i class="fas fa-times"></i></button>
        </span>
        <?php endif; ?>
        
        <a href="products.php" class="text-success ms-3">Clear All</a>
    </div>
</section>
<?php endif; ?>

<!-- Main Content -->
<section class="container my-5">
    <div class="row">
        <!-- Filters Sidebar -->
        <div class="col-lg-3 mb-4">
            <div class="filter-sidebar">
                <h5 class="mb-3"><i class="fas fa-sliders-h text-success me-2"></i> Filter Products</h5>
                
                <form action="products.php" method="GET" id="filterForm">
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
                    
                    <!-- Brand Filter -->
                    <div class="filter-section">
                        <h5>Brand</h5>
                        <select class="form-select" name="brand" onchange="this.form.submit()">
                            <option value="">All Brands</option>
                            <?php foreach($brands as $b): ?>
                            <option value="<?php echo $b['id']; ?>" <?php echo $brand == $b['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($b['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="filter-section">
                        <h5>Price Range (EGP)</h5>
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <input type="number" class="form-control form-control-sm price-input" 
                                   name="min_price" placeholder="Min" 
                                   value="<?php echo $min_price ?: ''; ?>"
                                   min="0" step="100">
                            <span>-</span>
                            <input type="number" class="form-control form-control-sm price-input" 
                                   name="max_price" placeholder="Max" 
                                   value="<?php echo $max_price < 100000 ? $max_price : ''; ?>"
                                   min="0" step="100">
                        </div>
                        <button type="submit" class="btn btn-success btn-sm w-100">Apply Price</button>
                    </div>
                    
                    <!-- In Stock Only -->
                    <div class="filter-section">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="in_stock" id="inStock" value="1"
                                <?php echo isset($_GET['in_stock']) ? 'checked' : ''; ?> onchange="this.form.submit()">
                            <label class="form-check-label" for="inStock">
                                <i class="fas fa-check-circle text-success me-1"></i> In Stock Only
                            </label>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="col-lg-9">
            <!-- Results Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h5 class="mb-0">
                        <span class="badge bg-success"><?php echo $total_products; ?></span> Products Found
                    </h5>
                </div>
                
                <!-- Sort Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-outline-success dropdown-toggle btn-sm" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-sort me-1"></i> 
                        Sort By: 
                        <?php
                        $sort_options = [
                            'trending' => 'Trending',
                            'newest' => 'Newest',
                            'price_low' => 'Price: Low to High',
                            'price_high' => 'Price: High to Low',
                            'most_viewed' => 'Most Viewed',
                            'top_rated' => 'Top Rated'
                        ];
                        echo $sort_options[$sort] ?? 'Trending';
                        ?>
                    </button>
                    <ul class="dropdown-menu">
                        <?php foreach($sort_options as $key => $label): ?>
                        <li><a class="dropdown-item <?php echo $sort == $key ? 'active' : ''; ?>" 
                               href="?<?php echo http_build_query(array_merge($_GET, ['sort' => $key, 'page' => 1])); ?>"><?php echo $label; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <!-- Products Grid -->
            <?php if(empty($products)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-box-open fa-4x text-muted mb-3"></i>
                    <h4>No Products Found</h4>
                    <p class="text-muted">Try adjusting your search or filters</p>
                    <a href="products.php" class="btn btn-success">View All Products</a>
                </div>
            <?php else: ?>
                <div class="row g-4">
                    <?php foreach($products as $product): 
                        $discount = 0;
                        if($product['compare_price'] && $product['compare_price'] > $product['price']) {
                            $discount = round((($product['compare_price'] - $product['price']) / $product['compare_price']) * 100);
                        }
                        $is_hot = ($product['views'] + ($product['clicks'] * 2)) > 1000;
                    ?>
                    <div class="col-md-6 col-xl-4">
                        <div class="card product-card">
                            <div class="position-relative overflow-hidden">
                                <img src="<?php echo $product['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                     class="card-img-top product-image" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                                
                                <span class="badge-made-in-egypt">Made in Egypt</span>
                                
                                <?php if($is_hot): ?>
                                <span class="badge-hot"><i class="fas fa-fire me-1"></i> HOT</span>
                                <?php endif; ?>
                                
                                <?php if($discount > 0): ?>
                                <span class="badge bg-danger position-absolute bottom-0 start-0 m-2">
                                    -<?php echo $discount; ?>%
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="card-title mb-1"><?php echo htmlspecialchars($product['name']); ?></h6>
                                        <small class="text-muted">
                                            <a href="brand.php?id=<?php echo $product['brand_id']; ?>" class="text-success text-decoration-none">
                                                <?php echo htmlspecialchars($product['brand_name']); ?>
                                            </a>
                                        </small>
                                    </div>
                                    <span class="text-muted small">
                                        <i class="far fa-eye"></i> <?php echo number_format($product['views']); ?>
                                    </span>
                                </div>
                                
                                <!-- Rating -->
                                <div class="mb-2">
                                    <?php 
                                    $rating = round($product['rating']);
                                    for($i = 1; $i <= 5; $i++):
                                    ?>
                                    <i class="fas fa-star <?php echo $i <= $rating ? 'text-warning' : 'text-muted'; ?> fa-sm"></i>
                                    <?php endfor; ?>
                                    <span class="text-muted small ms-1">(<?php echo $product['reviews_count']; ?>)</span>
                                </div>
                                
                                <!-- Price -->
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <div>
                                        <span class="price h5 mb-0 text-success">EGP <?php echo number_format($product['price']); ?></span>
                                        <?php if($product['compare_price'] && $product['compare_price'] > $product['price']): ?>
                                        <small class="text-muted text-decoration-line-through ms-2">
                                            EGP <?php echo number_format($product['compare_price']); ?>
                                        </small>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted">
                                        <i class="fas fa-map-marker-alt text-success me-1"></i>
                                        <?php echo htmlspecialchars($product['location']); ?>
                                    </small>
                                </div>
                                
                                <!-- Actions -->
                                <div class="d-grid gap-2">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-success">
                                        View Details <i class="fas fa-arrow-right ms-1"></i>
                                    </a>
                                    <?php if(isset($_SESSION['user_id'])): ?>
                                    <button class="btn btn-outline-success btn-sm" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                                        <i class="far fa-heart me-1"></i> Add to Wishlist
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
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Previous</a>
                        </li>
                        
                        <?php 
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        for($i = $start; $i <= $end; $i++): 
                        ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Next</a>
                        </li>
                    </ul>
                </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5>Egyptian Brands Platform</h5>
                <p>Connecting you with the best Egyptian products and brands across the country.</p>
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
function removeFilter(filter) {
    const url = new URL(window.location.href);
    
    switch(filter) {
        case 'search':
            url.searchParams.delete('search');
            break;
        case 'category':
            url.searchParams.delete('category');
            break;
        case 'location':
            url.searchParams.delete('location');
            break;
        case 'price':
            url.searchParams.delete('min_price');
            url.searchParams.delete('max_price');
            break;
        case 'brand':
            url.searchParams.delete('brand');
            break;
    }
    
    window.location.href = url.toString();
}

function addToWishlist(productId) {
    fetch('api/add_to_wishlist.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'product_id=' + productId
    })
    .then(response => response.json())
    .then(data => {
        if(data.success) {
            alert('Product added to wishlist!');
        } else {
            alert('Please login first');
            window.location.href = 'login.php';
        }
    });
}
</script>

</body>
</html>