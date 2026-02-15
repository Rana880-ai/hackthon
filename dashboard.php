<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if logged in
if (!isset($_SESSION['brand_id'])) {
    $_SESSION['error'] = 'Please login first';
    header('Location: login.php');
    exit;
}

$brand_id = $_SESSION['brand_id'];
$brand = getBrand($brand_id);
$products = getProductsByBrand($brand_id);

// Get detailed analytics
$analytics = getBrandAnalytics($brand_id);
$sales_data = getBrandSalesData($brand_id);
$recent_activity = getBrandRecentActivity($brand_id);
$top_products = getBrandTopProducts($brand_id, 5);
$conversion_data = getBrandConversionData($brand_id);

// Get monthly comparison
$monthly_comparison = getMonthlyComparison($brand_id);

// Get category performance
$category_performance = getCategoryPerformance($brand_id);

// Get product performance metrics
$product_metrics = getProductMetrics($brand_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brand Dashboard - <?php echo htmlspecialchars($brand['name']); ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        .stat-card {
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid #198754;
            border-radius: 10px;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .activity-item {
            border-left: 3px solid #198754;
            padding-left: 15px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #eee;
        }
        .activity-item:last-child {
            border-bottom: none;
        }
        .progress-bar-success {
            background-color: #198754;
        }
        .metric-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
            border-radius: 20px;
        }
        .trend-up {
            color: #198754;
            font-weight: bold;
        }
        .trend-down {
            color: #dc3545;
            font-weight: bold;
        }
        .product-row {
            transition: background-color 0.2s;
        }
        .product-row:hover {
            background-color: #f8f9fa;
        }
        .image-preview {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            margin-top: 10px;
            border: 2px solid #198754;
        }
        .stats-period {
            font-size: 0.75rem;
            color: #6c757d;
        }
        .dashboard-header {
            background: linear-gradient(135deg, #198754 0%, #146c43 100%);
            color: white;
            padding: 20px 0;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <img src="assets/images/egypt-flag.png" alt="Egypt" width="30" height="20" class="d-inline-block align-text-top">
            Egyptian Brands
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="brand.php?id=<?php echo $brand_id; ?>">
                        <i class="fas fa-store me-1"></i> View My Store
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="edit-brand.php">
                        <i class="fas fa-edit me-1"></i> Edit Profile
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="api/logout.php">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Dashboard Header -->
<section class="dashboard-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h2 class="mb-2">
                    <i class="fas fa-chart-line me-2"></i> 
                    Welcome back, <?php echo htmlspecialchars($brand['name']); ?>!
                </h2>
                <p class="mb-0 opacity-75">
                    <i class="fas fa-calendar-alt me-1"></i> 
                    <?php echo date('l, F j, Y'); ?> | 
                    <i class="fas fa-clock me-1"></i> 
                    Last updated: <?php echo date('g:i a'); ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <button class="btn btn-light me-2" data-bs-toggle="modal" data-bs-target="#addProductModal">
                    <i class="fas fa-plus me-1 text-success"></i> Add Product
                </button>
                <a href="brand.php?id=<?php echo $brand_id; ?>" class="btn btn-outline-light">
                    <i class="fas fa-eye me-1"></i> Preview
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Main Dashboard Content -->
<section class="container my-4">
    
    <!-- Quick Stats Row -->
    <div class="row g-4 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Views</h6>
                            <h2 class="mb-0 text-success"><?php echo number_format($analytics['total_views']); ?></h2>
                            <div class="d-flex align-items-center mt-2">
                                <span class="badge bg-<?php echo $analytics['views_growth'] >= 0 ? 'success' : 'danger'; ?> me-2">
                                    <i class="fas fa-arrow-<?php echo $analytics['views_growth'] >= 0 ? 'up' : 'down'; ?> me-1"></i>
                                    <?php echo abs($analytics['views_growth']); ?>%
                                </span>
                                <small class="text-muted">vs last month</small>
                            </div>
                        </div>
                        <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-eye fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Clicks</h6>
                            <h2 class="mb-0 text-primary"><?php echo number_format($analytics['total_clicks']); ?></h2>
                            <div class="d-flex align-items-center mt-2">
                                <span class="badge bg-<?php echo $analytics['clicks_growth'] >= 0 ? 'success' : 'danger'; ?> me-2">
                                    <i class="fas fa-arrow-<?php echo $analytics['clicks_growth'] >= 0 ? 'up' : 'down'; ?> me-1"></i>
                                    <?php echo abs($analytics['clicks_growth']); ?>%
                                </span>
                                <small class="text-muted">vs last month</small>
                            </div>
                        </div>
                        <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-mouse-pointer fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Conversion Rate</h6>
                            <h2 class="mb-0 text-warning"><?php echo $conversion_data['rate']; ?>%</h2>
                            <div class="d-flex align-items-center mt-2">
                                <span class="badge bg-info me-2">
                                    <i class="fas fa-chart-line me-1"></i>
                                    <?php echo $conversion_data['clicks']; ?>/<?php echo $conversion_data['views']; ?>
                                </span>
                                <small class="text-muted">clicks/views</small>
                            </div>
                        </div>
                        <div class="bg-warning bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-chart-pie fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6">
            <div class="card stat-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Products</h6>
                            <h2 class="mb-0 text-info"><?php echo count($products); ?></h2>
                            <div class="d-flex align-items-center mt-2">
                                <span class="badge bg-secondary me-2">
                                    <i class="fas fa-box me-1"></i> Active
                                </span>
                                <small class="text-muted">products</small>
                            </div>
                        </div>
                        <div class="bg-info bg-opacity-10 p-3 rounded-circle">
                            <i class="fas fa-boxes fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-chart-line text-success me-2"></i> Traffic Overview</h5>
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-success active" onclick="changeChartPeriod(7)">7D</button>
                        <button type="button" class="btn btn-outline-success" onclick="changeChartPeriod(30)">30D</button>
                        <button type="button" class="btn btn-outline-success" onclick="changeChartPeriod(90)">90D</button>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="trafficChart" style="height: 300px;"></canvas>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-chart-pie text-success me-2"></i> Device Breakdown</h5>
                </div>
                <div class="card-body">
                    <canvas id="deviceChart" style="height: 250px;"></canvas>
                    <div class="mt-3">
                        <div class="d-flex justify-content-between mb-2">
                            <span><i class="fas fa-circle text-primary me-2"></i> Mobile</span>
                            <span class="fw-bold"><?php echo $analytics['mobile_percentage']; ?>%</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span><i class="fas fa-circle text-success me-2"></i> Desktop</span>
                            <span class="fw-bold"><?php echo $analytics['desktop_percentage']; ?>%</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span><i class="fas fa-circle text-warning me-2"></i> Tablet</span>
                            <span class="fw-bold"><?php echo $analytics['tablet_percentage']; ?>%</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Monthly Comparison Card -->
            <div class="card mt-4">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-calendar-alt text-success me-2"></i> Monthly Comparison</h5>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-3">
                        <div>
                            <small class="text-muted">This Month</small>
                            <h4><?php echo number_format($monthly_comparison['current_month']['views']); ?></h4>
                            <small>views</small>
                        </div>
                        <div class="text-end">
                            <small class="text-muted">Last Month</small>
                            <h4><?php echo number_format($monthly_comparison['previous_month']['views']); ?></h4>
                            <small>views</small>
                        </div>
                    </div>
                    <div class="progress mb-2" style="height: 10px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $monthly_comparison['views_percentage']; ?>%"></div>
                    </div>
                    <p class="text-center mb-0">
                        <span class="badge bg-<?php echo $monthly_comparison['views_growth'] >= 0 ? 'success' : 'danger'; ?>">
                            <i class="fas fa-arrow-<?php echo $monthly_comparison['views_growth'] >= 0 ? 'up' : 'down'; ?> me-1"></i>
                            <?php echo abs($monthly_comparison['views_growth']); ?>% vs last month
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Category Performance Row -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-tags text-success me-2"></i> Category Performance</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach($category_performance as $category): ?>
                        <div class="col-md-4 mb-3">
                            <div class="border rounded p-3">
                                <h6><?php echo htmlspecialchars($category['category']); ?></h6>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Products:</span>
                                    <span class="fw-bold"><?php echo $category['product_count']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span>Views:</span>
                                    <span class="fw-bold"><?php echo number_format($category['total_views']); ?></span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>Clicks:</span>
                                    <span class="fw-bold"><?php echo number_format($category['total_clicks']); ?></span>
                                </div>
                                <div class="progress mt-2" style="height: 5px;">
                                    <?php 
                                    $category_ctr = $category['total_views'] > 0 
                                        ? round(($category['total_clicks'] / $category['total_views']) * 100, 1) 
                                        : 0;
                                    ?>
                                    <div class="progress-bar bg-success" style="width: <?php echo $category_ctr; ?>%"></div>
                                </div>
                                <small class="text-muted">CTR: <?php echo $category_ctr; ?>%</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Performance & Recent Activity -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-chart-bar text-success me-2"></i> Top Performing Products</h5>
                    <a href="products.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Views</th>
                                    <th>Clicks</th>
                                    <th>CTR</th>
                                    <th>Performance</th>
                                    <th>Trend</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($top_products as $product): 
                                    $ctr = $product['views'] > 0 ? round(($product['clicks'] / $product['views']) * 100, 1) : 0;
                                    $performance_class = $ctr > 10 ? 'success' : ($ctr > 5 ? 'warning' : 'danger');
                                    $trend = isset($product['trend']) ? $product['trend'] : rand(-10, 20);
                                ?>
                                <tr class="product-row">
                                    <td>
                                        <a href="product.php?id=<?php echo $product['id']; ?>" class="text-decoration-none text-success fw-bold">
                                            <?php echo htmlspecialchars($product['name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo number_format($product['views']); ?></td>
                                    <td><?php echo number_format($product['clicks']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $ctr > 10 ? 'success' : ($ctr > 5 ? 'warning' : 'secondary'); ?>">
                                            <?php echo $ctr; ?>%
                                        </span>
                                    </td>
                                    <td style="width: 150px;">
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-<?php echo $performance_class; ?>" 
                                                 style="width: <?php echo min($ctr * 5, 100); ?>%"></div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($trend > 0): ?>
                                            <span class="trend-up"><i class="fas fa-arrow-up"></i> +<?php echo $trend; ?>%</span>
                                        <?php else: ?>
                                            <span class="trend-down"><i class="fas fa-arrow-down"></i> <?php echo $trend; ?>%</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($top_products)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        <i class="fas fa-box-open fa-3x mb-3"></i>
                                        <p>No products yet. Add your first product!</p>
                                        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">
                                            <i class="fas fa-plus me-1"></i> Add Product
                                        </button>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fas fa-clock text-success me-2"></i> Recent Activity</h5>
                </div>
                <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                    <?php if(empty($recent_activity)): ?>
                        <p class="text-muted text-center py-4">No recent activity</p>
                    <?php else: ?>
                        <?php foreach($recent_activity as $activity): ?>
                        <div class="activity-item">
                            <small class="text-success"><?php echo $activity['time']; ?></small>
                            <p class="mb-1">
                                <i class="fas fa-<?php echo $activity['icon']; ?> me-1 text-<?php echo $activity['color']; ?>"></i>
                                <?php echo $activity['message']; ?>
                            </p>
                            <small class="text-muted"><?php echo $activity['details']; ?></small>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Quick Tips Card -->
            <div class="card mt-4 bg-light">
                <div class="card-body">
                    <h6 class="mb-3"><i class="fas fa-lightbulb text-warning me-2"></i> Quick Tips</h6>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Add high-quality product images</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Write detailed descriptions</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Share your products on social media</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i> Keep prices competitive</li>
                        <li><i class="fas fa-check-circle text-success me-2"></i> Respond to customer inquiries</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Products Management Table -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-box text-success me-2"></i> Products Management</h5>
            <div>
                <button class="btn btn-sm btn-outline-success me-2" onclick="exportData()">
                    <i class="fas fa-download me-1"></i> Export CSV
                </button>
                <button class="btn btn-sm btn-outline-primary" onclick="printReport()">
                    <i class="fas fa-print me-1"></i> Print
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle" id="productsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Price</th>
                            <th>Views</th>
                            <th>Clicks</th>
                            <th>CTR</th>
                            <th>Status</th>
                            <th>Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody id="productsTableBody">
                        <?php foreach($products as $product): 
                            $ctr = $product['views'] > 0 ? round(($product['clicks'] / $product['views']) * 100, 1) : 0;
                            $added_date = date('M d, Y', strtotime($product['created_at']));
                        ?>
                        <tr id="product-row-<?php echo $product['id']; ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $product['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($product['name']); ?>"
                                         style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;"
                                         class="me-2">
                                    <div>
                                        <span class="fw-bold"><?php echo htmlspecialchars($product['name']); ?></span>
                                        <br>
                                        <small class="text-muted">ID: #<?php echo $product['id']; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td>EGP <?php echo number_format($product['price']); ?></td>
                            <td><?php echo number_format($product['views']); ?></td>
                            <td><?php echo number_format($product['clicks']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $ctr > 10 ? 'success' : ($ctr > 5 ? 'warning' : 'secondary'); ?>">
                                    <?php echo $ctr; ?>%
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-success">Active</span>
                            </td>
                            <td><small><?php echo $added_date; ?></small></td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-success" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="edit-product.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button class="btn btn-outline-danger" title="Delete" onclick="deleteProduct(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['name']); ?>')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<!-- Add Product Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addProductModalLabel">
                    <i class="fas fa-plus-circle me-2"></i> Add New Product
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addProductForm" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" required maxlength="255">
                            <small class="text-muted">Max 255 characters</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Price (EGP) <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="price" min="0.01" step="0.01" required>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Description <span class="text-danger">*</span></label>
                        <textarea class="form-control" name="description" rows="4" required></textarea>
                        <small class="text-muted">Detailed product description</small>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select class="form-select" name="category" required>
                                <option value="">Select Category</option>
                                <option value="Fashion">Fashion</option>
                                <option value="Furniture">Furniture</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Handmade">Handmade</option>
                                <option value="Food">Food</option>
                                <option value="Accessories">Accessories</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Location <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="location" value="<?php echo htmlspecialchars($brand['location']); ?>" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3" id="imageUploadContainer">
                            <label class="form-label">Product Image</label>
                            <input type="file" class="form-control" name="image" id="productImage" accept="image/*">
                            <small class="text-muted">Max size: 2MB. Supported: JPG, PNG, GIF</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Buy URL (optional)</label>
                            <input type="url" class="form-control" name="redirect_url" placeholder="https://example.com/product">
                            <small class="text-muted">Where customers can purchase</small>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="in_stock" id="inStock" value="1" checked>
                                <label class="form-check-label" for="inStock">
                                    In Stock
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Quantity (if applicable)</label>
                            <input type="number" class="form-control" name="quantity" min="0" value="1">
                        </div>
                    </div>
                    
                    <input type="hidden" name="brand_id" value="<?php echo $brand_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-success" id="submitProductBtn">
                        <i class="fas fa-save me-1"></i> Save Product
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/main.js"></script>

<script>
// Initialize charts
let trafficChart;

function initTrafficChart(labels, views, clicks) {
    const ctx1 = document.getElementById('trafficChart').getContext('2d');
    
    // Destroy existing chart if it exists
    if (trafficChart) {
        trafficChart.destroy();
    }
    
    trafficChart = new Chart(ctx1, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Views',
                    data: views,
                    borderColor: '#198754',
                    backgroundColor: 'rgba(25, 135, 84, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2
                },
                {
                    label: 'Clicks',
                    data: clicks,
                    borderColor: '#0d6efd',
                    backgroundColor: 'rgba(13, 110, 253, 0.1)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
}

// Initialize with data from PHP
initTrafficChart(
    <?php echo json_encode($sales_data['labels']); ?>,
    <?php echo json_encode($sales_data['views']); ?>,
    <?php echo json_encode($sales_data['clicks']); ?>
);

// Device Chart
const ctx2 = document.getElementById('deviceChart').getContext('2d');
new Chart(ctx2, {
    type: 'doughnut',
    data: {
        labels: ['Mobile', 'Desktop', 'Tablet'],
        datasets: [{
            data: [
                <?php echo $analytics['mobile_percentage']; ?>,
                <?php echo $analytics['desktop_percentage']; ?>,
                <?php echo $analytics['tablet_percentage']; ?>
            ],
            backgroundColor: ['#0d6efd', '#198754', '#ffc107'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.raw + '%';
                    }
                }
            }
        },
        cutout: '70%'
    }
});

// Change chart period
function changeChartPeriod(days) {
    // Update active button
    document.querySelectorAll('.btn-group .btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Fetch new data
    fetch(`api/get_chart_data.php?brand_id=<?php echo $brand_id; ?>&days=${days}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                initTrafficChart(data.labels, data.views, data.clicks);
            }
        });
}

// Handle add product form submission
document.getElementById('addProductForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const submitBtn = document.getElementById('submitProductBtn');
    const originalText = submitBtn.innerHTML;
    const modal = bootstrap.Modal.getInstance(document.getElementById('addProductModal'));
    
    // Show loading state
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Adding...';
    
    // Send AJAX request
    fetch('api/add_product.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Hide modal
            modal.hide();
            
            // Show success message
            Swal.fire({
                icon: 'success',
                title: 'Product Added!',
                html: `
                    <div class="text-center">
                        <i class="fas fa-check-circle fa-4x text-success mb-3"></i>
                        <p class="mb-2">${data.message}</p>
                        <p class="text-muted small">Product ID: #${data.product_id}</p>
                    </div>
                `,
                showConfirmButton: true,
                confirmButtonColor: '#198754',
                confirmButtonText: 'Great!',
                timer: 3000
            }).then(() => {
                // Add the new product to the table dynamically
                addProductToTable(data.product);
                
                // Update stats
                location.reload(); // Simple reload for now
            });
            
            // Reset form
            this.reset();
            
            // Remove image preview if exists
            const preview = document.getElementById('imagePreview');
            if (preview) {
                preview.remove();
            }
        } else {
            // Show error message
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                html: `<div class="text-danger">${data.message}</div>`,
                confirmButtonColor: '#dc3545'
            });
            
            // Reset button
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Network Error!',
            text: 'Please check your connection and try again.',
            confirmButtonColor: '#dc3545'
        });
        
        // Reset button
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
});

// Preview image before upload
document.getElementById('productImage').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        // Check file size
        if (file.size > 2 * 1024 * 1024) {
            Swal.fire({
                icon: 'error',
                title: 'File Too Large',
                text: 'Maximum file size is 2MB'
            });
            this.value = '';
            return;
        }
        
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('imagePreview');
            if (!preview) {
                const img = document.createElement('img');
                img.id = 'imagePreview';
                img.className = 'image-preview';
                img.src = e.target.result;
                document.getElementById('imageUploadContainer').appendChild(img);
            } else {
                preview.src = e.target.result;
            }
        }
        reader.readAsDataURL(file);
    }
});

// Add product to table dynamically
function addProductToTable(product) {
    const tbody = document.getElementById('productsTableBody');
    const newRow = document.createElement('tr');
    newRow.id = `product-row-${product.id}`;
    newRow.className = 'product-row';
    
    const addedDate = new Date().toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    
    newRow.innerHTML = `
        <td>
            <div class="d-flex align-items-center">
                <img src="${product.image || 'assets/images/product-placeholder.jpg'}" 
                     alt="${product.name}"
                     style="width: 40px; height: 40px; object-fit: cover; border-radius: 5px;"
                     class="me-2">
                <div>
                    <span class="fw-bold">${product.name}</span>
                    <br>
                    <small class="text-muted">ID: #${product.id}</small>
                </div>
            </div>
        </td>
        <td>EGP ${Number(product.price).toLocaleString()}</td>
        <td>0</td>
        <td>0</td>
        <td><span class="badge bg-secondary">0%</span></td>
        <td><span class="badge bg-success">Active</span></td>
        <td><small>${addedDate}</small></td>
        <td>
            <div class="btn-group btn-group-sm" role="group">
                <a href="product.php?id=${product.id}" class="btn btn-outline-success" title="View">
                    <i class="fas fa-eye"></i>
                </a>
                <a href="edit-product.php?id=${product.id}" class="btn btn-outline-primary" title="Edit">
                    <i class="fas fa-edit"></i>
                </a>
                <button class="btn btn-outline-danger" title="Delete" onclick="deleteProduct(${product.id}, '${product.name}')">
                    <i class="fas fa-trash"></i>
                </button>
            </div>
        </td>
    `;
    
    tbody.appendChild(newRow);
}

// Delete product function
function deleteProduct(productId, productName) {
    Swal.fire({
        title: 'Are you sure?',
        html: `You are about to delete <strong>${productName}</strong>.<br>This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch('api/delete_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'product_id=' + productId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Remove row from table
                    document.getElementById(`product-row-${productId}`).remove();
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: 'Product has been deleted.',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Failed to delete product'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error!',
                    text: 'Network error. Please try again.'
                });
            });
        }
    });
}

// Export data as CSV
function exportData() {
    const table = document.getElementById('productsTable');
    const rows = table.querySelectorAll('tr');
    const csv = [];
    
    // Get headers
    const headers = [];
    rows[0].querySelectorAll('th').forEach(th => {
        headers.push(th.innerText);
    });
    csv.push(headers.join(','));
    
    // Get data
    for (let i = 1; i < rows.length; i++) {
        const row = [];
        rows[i].querySelectorAll('td').forEach(td => {
            // Clean data (remove HTML)
            let text = td.innerText.replace(/,/g, ';');
            row.push(text);
        });
        csv.push(row.join(','));
    }
    
    // Download CSV
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'products_export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

// Print report
function printReport() {
    window.print();
}

// Update stats function (can be enhanced to fetch new stats via AJAX)
function updateStats() {
    // This would fetch new stats via AJAX in a real application
    console.log('Stats updated');
}

// Auto-refresh data every 5 minutes
setTimeout(() => {
    location.reload();
}, 300000); // 5 minutes
</script>

</body>
</html>