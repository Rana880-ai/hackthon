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

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$where = "WHERE 1=1";
$params = [];

if ($filter == 'pending') {
    $where .= " AND approval_status = 'pending'";
} elseif ($filter == 'approved') {
    $where .= " AND approval_status = 'approved'";
} elseif ($filter == 'rejected') {
    $where .= " AND approval_status = 'rejected'";
}

if ($search) {
    $where .= " AND (name LIKE ? OR email LIKE ? OR description LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

// Get brands
$brands = $db->select("SELECT b.*, a.username as reviewer_name 
                       FROM brands b
                       LEFT JOIN admin_users a ON b.reviewed_by = a.id
                       $where
                       ORDER BY b.created_at DESC", $params);

// Get counts for tabs
$counts = [
    'all' => $db->selectOne("SELECT COUNT(*) as count FROM brands")['count'],
    'pending' => $db->selectOne("SELECT COUNT(*) as count FROM brands WHERE approval_status = 'pending'")['count'],
    'approved' => $db->selectOne("SELECT COUNT(*) as count FROM brands WHERE approval_status = 'approved'")['count'],
    'rejected' => $db->selectOne("SELECT COUNT(*) as count FROM brands WHERE approval_status = 'rejected'")['count']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Brands - Admin Panel</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    
    <style>
        /* نفس استايلات admin-dashboard.php */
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
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        /* ... باقي الاستايلات ... */
    </style>
</head>
<body>
    <!-- Sidebar (نفس sidebar في admin-dashboard.php) -->
    <div class="sidebar">
        <!-- ... نفس المحتوى ... -->
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0">Manage Brands</h5>
            </div>
            <div class="card-body">
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-3">
                    <li class="nav-item">
                        <a class="nav-link <?php echo $filter == 'all' ? 'active' : ''; ?>" 
                           href="?filter=all">All (<?php echo $counts['all']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $filter == 'pending' ? 'active' : ''; ?>" 
                           href="?filter=pending">Pending (<?php echo $counts['pending']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $filter == 'approved' ? 'active' : ''; ?>" 
                           href="?filter=approved">Approved (<?php echo $counts['approved']; ?>)</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $filter == 'rejected' ? 'active' : ''; ?>" 
                           href="?filter=rejected">Rejected (<?php echo $counts['rejected']; ?>)</a>
                    </li>
                </ul>
                
                <!-- Search -->
                <form method="GET" class="mb-3">
                    <div class="input-group">
                        <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                        <input type="text" class="form-control" name="search" placeholder="Search brands..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary" type="submit">Search</button>
                    </div>
                </form>
                
                <!-- Brands Table -->
                <div class="table-responsive">
                    <table class="table table-hover" id="brandsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Brand</th>
                                <th>Contact</th>
                                <th>Category</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Submitted</th>
                                <th>Reviewed By</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($brands as $brand): ?>
                            <tr>
                                <td>#<?php echo $brand['id']; ?></td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo $brand['logo'] ?? 'assets/images/brand-placeholder.jpg'; ?>" 
                                             style="width: 40px; height: 40px; object-fit: cover; border-radius: 50%;"
                                             class="me-2">
                                        <div>
                                            <span class="fw-bold"><?php echo htmlspecialchars($brand['name']); ?></span>
                                            <br>
                                            <small><?php echo htmlspecialchars($brand['email']); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if($brand['phone']): ?>
                                    <i class="fas fa-phone"></i> <?php echo $brand['phone']; ?><br>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($brand['category']); ?></td>
                                <td><?php echo htmlspecialchars($brand['location']); ?></td>
                                <td>
                                    <?php if($brand['approval_status'] == 'approved'): ?>
                                    <span class="badge bg-success">Approved</span>
                                    <?php elseif($brand['approval_status'] == 'pending'): ?>
                                    <span class="badge bg-warning">Pending</span>
                                    <?php else: ?>
                                    <span class="badge bg-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($brand['created_at'])); ?></td>
                                <td>
                                    <?php echo $brand['reviewer_name'] ?? '-'; ?>
                                    <?php if($brand['reviewed_at']): ?>
                                    <br><small><?php echo date('M d', strtotime($brand['reviewed_at'])); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="brand.php?id=<?php echo $brand['id']; ?>" class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    
                                    <?php if($brand['approval_status'] == 'pending'): ?>
                                    <button class="btn btn-sm btn-success" onclick="approveBrand(<?php echo $brand['id']; ?>)">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="rejectBrand(<?php echo $brand['id']; ?>)">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    
    <script>
        $(document).ready(function() {
            $('#brandsTable').DataTable({
                pageLength: 25,
                order: [[6, 'desc']],
                language: {
                    search: "Search:",
                    lengthMenu: "Show _MENU_ entries",
                    info: "Showing _START_ to _END_ of _TOTAL_ brands"
                }
            });
        });
        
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
    </script>
</body>
</html>