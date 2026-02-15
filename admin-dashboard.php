<?php
session_start();
require_once 'includes/config.php';
require_once 'includes/database.php';
require_once 'includes/functions.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}

global $db;

// Get statistics
$stats = [
    'total_brands' => $db->selectOne("SELECT COUNT(*) as count FROM brands")['count'],
    'pending_brands' => $db->selectOne("SELECT COUNT(*) as count FROM brands WHERE approval_status = 'pending'")['count'],
    'total_products' => $db->selectOne("SELECT COUNT(*) as count FROM products")['count'],
    'total_users' => $db->selectOne("SELECT COUNT(*) as count FROM users")['count'],
    'total_views' => $db->selectOne("SELECT SUM(views) as total FROM products")['total'] ?? 0,
    'total_clicks' => $db->selectOne("SELECT SUM(clicks) as total FROM products")['total'] ?? 0,
    'total_reviews' => $db->selectOne("SELECT COUNT(*) as count FROM product_reviews")['count'],
    'pending_reviews' => $db->selectOne("SELECT COUNT(*) as count FROM product_reviews WHERE status = 'pending'")['count']
];

// Get recent pending brands
$pending_brands = $db->select("SELECT * FROM brands WHERE approval_status = 'pending' ORDER BY created_at DESC LIMIT 10");

// Get recent activity
$recent_activity = $db->select("SELECT * FROM admin_logs ORDER BY created_at DESC LIMIT 20");

// Get daily views for chart
$daily_views = $db->select("SELECT 
                            DATE(created_at) as date,
                            COUNT(*) as count
                            FROM products 
                            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                            GROUP BY DATE(created_at)
                            ORDER BY date");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Egyptian Brands Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        body {
            background: #f4f6f9;
        }
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 15px 20px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
            padding-left: 30px;
        }
        .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.2);
            border-left: 3px solid white;
        }
        .sidebar .nav-link i {
            width: 25px;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
        }
        .stat-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3rem;
            opacity: 0.2;
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
        }
        .stat-label {
            color: #6c757d;
            text-transform: uppercase;
            font-size: 0.85rem;
            letter-spacing: 1px;
        }
        .badge-pending {
            background: #ffc107;
            color: #000;
        }
        .badge-approved {
            background: #28a745;
            color: white;
        }
        .badge-rejected {
            background: #dc3545;
            color: white;
        }
        .activity-log {
            max-height: 400px;
            overflow-y: auto;
        }
        .activity-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }
        .activity-item:hover {
            background: #f8f9fa;
        }
        .activity-time {
            font-size: 0.8rem;
            color: #6c757d;
        }
        .action-badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.8rem;
        }
        .action-badge.approve {
            background: #d4edda;
            color: #155724;
        }
        .action-badge.reject {
            background: #f8d7da;
            color: #721c24;
        }
        .action-badge.pending {
            background: #fff3cd;
            color: #856404;
        }
        .header {
            background: white;
            padding: 15px 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="p-3 text-center">
            <i class="fas fa-crown fa-3x mb-3"></i>
            <h5>Admin Panel</h5>
            <p class="small opacity-75">Egyptian Brands</p>
        </div>
        
        <hr class="opacity-25">
        
        <nav class="nav flex-column">
            <a class="nav-link active" href="admin-dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link" href="admin-brands.php">
                <i class="fas fa-store"></i> Brands 
                <?php if($stats['pending_brands'] > 0): ?>
                <span class="badge bg-warning float-end"><?php echo $stats['pending_brands']; ?></span>
                <?php endif; ?>
            </a>
            <a class="nav-link" href="admin-products.php">
                <i class="fas fa-box"></i> Products
            </a>
            <a class="nav-link" href="admin-users.php">
                <i class="fas fa-users"></i> Users
            </a>
            <a class="nav-link" href="admin-reviews.php">
                <i class="fas fa-star"></i> Reviews
                <?php if($stats['pending_reviews'] > 0): ?>
                <span class="badge bg-warning float-end"><?php echo $stats['pending_reviews']; ?></span>
                <?php endif; ?>
            </a>
            <a class="nav-link" href="admin-analytics.php">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            <a class="nav-link" href="admin-settings.php">
                <i class="fas fa-cog"></i> Settings
            </a>
            <hr class="opacity-25">
            <a class="nav-link" href="api/admin-logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? $_SESSION['admin_username']); ?>!</h4>
                <p class="text-muted mb-0"><i class="fas fa-calendar me-1"></i> <?php echo date('l, F j, Y'); ?></p>
            </div>
            <div class="d-flex align-items-center">
                <div class="dropdown me-3">
                    <button class="btn btn-light position-relative" data-bs-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <?php if($stats['pending_brands'] + $stats['pending_reviews'] > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            <?php echo $stats['pending_brands'] + $stats['pending_reviews']; ?>
                        </span>
                        <?php endif; ?>
                    </button>
                </div>
                <div class="dropdown">
                    <div class="d-flex align-items-center" data-bs-toggle="dropdown">
                        <div class="admin-avatar me-2">
                            <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
                        </div>
                        <div>
                            <small class="d-block fw-bold"><?php echo htmlspecialchars($_SESSION['admin_username']); ?></small>
                            <small class="text-muted"><?php echo $_SESSION['admin_role']; ?></small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-store"></i></div>
                    <div class="stat-label">Total Brands</div>
                    <div class="stat-number"><?php echo number_format($stats['total_brands']); ?></div>
                    <div class="d-flex justify-content-between">
                        <small class="text-success">
                            <i class="fas fa-arrow-up"></i> +<?php echo $stats['pending_brands']; ?> pending
                        </small>
                        <a href="admin-brands.php" class="small">View all</a>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-box"></i></div>
                    <div class="stat-label">Total Products</div>
                    <div class="stat-number"><?php echo number_format($stats['total_products']); ?></div>
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Across all brands</small>
                        <a href="admin-products.php" class="small">View all</a>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-number"><?php echo number_format($stats['total_users']); ?></div>
                    <div class="d-flex justify-content-between">
                        <small class="text-muted">Registered users</small>
                        <a href="admin-users.php" class="small">View all</a>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-eye"></i></div>
                    <div class="stat-label">Total Views</div>
                    <div class="stat-number"><?php echo number_format($stats['total_views']); ?></div>
                    <div class="d-flex justify-content-between">
                        <small class="text-primary">
                            <i class="fas fa-mouse-pointer"></i> <?php echo number_format($stats['total_clicks']); ?> clicks
                        </small>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Pending Approvals & Activity -->
        <div class="row g-4">
            <!-- Pending Brands -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-clock text-warning me-2"></i>
                            Pending Brand Approvals
                            <?php if($stats['pending_brands'] > 0): ?>
                            <span class="badge bg-warning ms-2"><?php echo $stats['pending_brands']; ?></span>
                            <?php endif; ?>
                        </h5>
                        <a href="admin-brands.php?filter=pending" class="btn btn-sm btn-outline-primary">View All</a>
                    </div>
                    <div class="card-body p-0">
                        <?php if(empty($pending_brands)): ?>
                        <p class="text-muted text-center py-4">No pending approvals</p>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Brand</th>
                                        <th>Category</th>
                                        <th>Submitted</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($pending_brands as $brand): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                                                     style="width: 30px; height: 30px; object-fit: cover; border-radius: 50%;"
                                                     class="me-2">
                                                <div>
                                                    <span class="fw-bold"><?php echo htmlspecialchars($brand['name']); ?></span>
                                                    <br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($brand['email']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($brand['category']); ?></td>
                                        <td>
                                            <small><?php echo date('M d, Y', strtotime($brand['created_at'])); ?></small>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="approveBrand(<?php echo $brand['id']; ?>)">
                                                <i class="fas fa-check"></i>
                                            </button>
                                            <button class="btn btn-sm btn-danger" onclick="rejectBrand(<?php echo $brand['id']; ?>)">
                                                <i class="fas fa-times"></i>
                                            </button>
                                            <button class="btn btn-sm btn-info" onclick="viewBrand(<?php echo $brand['id']; ?>)">
                                                <i class="fas fa-eye"></i>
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
            </div>
            
            <!-- Recent Activity -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Activity</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="activity-log">
                            <?php if(empty($recent_activity)): ?>
                            <p class="text-muted text-center py-4">No recent activity</p>
                            <?php else: ?>
                                <?php foreach($recent_activity as $activity): ?>
                                <div class="activity-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <span class="fw-bold"><?php echo htmlspecialchars($activity['action']); ?></span>
                                            <p class="mb-0 small text-muted">
                                                <?php 
                                                $details = json_decode($activity['details'], true);
                                                if($details) {
                                                    echo htmlspecialchars(json_encode($details));
                                                }
                                                ?>
                                            </p>
                                        </div>
                                        <div class="text-end">
                                            <div class="activity-time"><?php echo date('M d, H:i', strtotime($activity['created_at'])); ?></div>
                                            <small class="text-muted">IP: <?php echo $activity['ip_address']; ?></small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Stats Chart -->
                <div class="card mt-4">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i>New Products (Last 7 Days)</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="viewsChart" style="height: 200px;"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Chart
        const ctx = document.getElementById('viewsChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: [<?php 
                    foreach($daily_views as $day) {
                        echo "'" . date('M d', strtotime($day['date'])) . "',";
                    }
                ?>],
                datasets: [{
                    label: 'New Products',
                    data: [<?php foreach($daily_views as $day) { echo $day['count'] . ","; } ?>],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                }
            }
        });
        
        // Approve brand
        function approveBrand(brandId) {
            if(confirm('Approve this brand?')) {
                fetch('api/admin-approve-brand.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'brand_id=' + brandId + '&action=approve'
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        // Reject brand
        function rejectBrand(brandId) {
            const reason = prompt('Please enter rejection reason:');
            if(reason) {
                fetch('api/admin-approve-brand.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'brand_id=' + brandId + '&action=reject&reason=' + encodeURIComponent(reason)
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
        
        function viewBrand(brandId) {
            window.open('brand.php?id=' + brandId, '_blank');
        }
    </script>
</body>
</html>