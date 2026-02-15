<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$products = getComparisonProducts($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compare Products - Egyptian Brands</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .comparison-table th {
            background: #f8f9fa;
            width: 200px;
        }
        .comparison-table td {
            text-align: center;
            vertical-align: middle;
        }
        .product-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .winner {
            background: #d1e7dd;
            position: relative;
        }
        .winner-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #198754;
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        .remove-compare {
            color: #dc3545;
            cursor: pointer;
            font-size: 1.2rem;
        }
        .remove-compare:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <h2 class="mb-4"><i class="fas fa-balance-scale text-success me-2"></i> Compare Products</h2>
    
    <?php if(count($products) < 2): ?>
    <div class="alert alert-info">
        <i class="fas fa-info-circle me-2"></i>
        Add at least 2 products to compare. 
        <a href="products.php" class="alert-link">Browse Products</a>
    </div>
    <?php endif; ?>
    
    <?php if(!empty($products)): ?>
    <div class="table-responsive">
        <table class="table table-bordered comparison-table">
            <tr>
                <th>Product</th>
                <?php foreach($products as $p): ?>
                <td class="position-relative">
                    <span class="remove-compare float-end" onclick="removeFromComparison(<?php echo $p['id']; ?>)">
                        <i class="fas fa-times-circle"></i>
                    </span>
                    <img src="<?php echo $p['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                         class="product-image">
                    <h6><?php echo htmlspecialchars($p['name']); ?></h6>
                    <small class="text-muted">by <?php echo htmlspecialchars($p['brand_name']); ?></small>
                </td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Price</th>
                <?php 
                $prices = array_column($products, 'price');
                $min_price = min($prices);
                foreach($products as $p): 
                ?>
                <td class="<?php echo $p['price'] == $min_price ? 'winner' : ''; ?>">
                    <span class="fw-bold text-success">EGP <?php echo number_format($p['price']); ?></span>
                    <?php if($p['price'] == $min_price): ?>
                    <span class="winner-badge">Best Price</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Rating</th>
                <?php 
                $ratings = array_column($products, 'rating');
                $max_rating = max($ratings);
                foreach($products as $p): 
                ?>
                <td class="<?php echo $p['rating'] == $max_rating ? 'winner' : ''; ?>">
                    <?php for($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star <?php echo $i <= round($p['rating']) ? 'text-warning' : 'text-muted'; ?>"></i>
                    <?php endfor; ?>
                    <br>
                    <small>(<?php echo $p['reviews_count']; ?> reviews)</small>
                    <?php if($p['rating'] == $max_rating): ?>
                    <span class="winner-badge">Top Rated</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Views</th>
                <?php 
                $views = array_column($products, 'views');
                $max_views = max($views);
                foreach($products as $p): 
                ?>
                <td class="<?php echo $p['views'] == $max_views ? 'winner' : ''; ?>">
                    <i class="fas fa-eye me-1"></i> <?php echo number_format($p['views']); ?>
                    <?php if($p['views'] == $max_views): ?>
                    <span class="winner-badge">Most Popular</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Availability</th>
                <?php foreach($products as $p): ?>
                <td>
                    <?php if($p['in_stock']): ?>
                    <span class="badge bg-success">In Stock (<?php echo $p['quantity']; ?>)</span>
                    <?php else: ?>
                    <span class="badge bg-danger">Out of Stock</span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Location</th>
                <?php foreach($products as $p): ?>
                <td><i class="fas fa-map-marker-alt me-1"></i> <?php echo htmlspecialchars($p['location']); ?></td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Category</th>
                <?php foreach($products as $p): ?>
                <td><?php echo htmlspecialchars($p['category']); ?></td>
                <?php endforeach; ?>
            </tr>
            
            <tr>
                <th>Actions</th>
                <?php foreach($products as $p): ?>
                <td>
                    <a href="product.php?id=<?php echo $p['id']; ?>" class="btn btn-success btn-sm">
                        View Details
                    </a>
                </td>
                <?php endforeach; ?>
            </tr>
        </table>
    </div>
    <?php endif; ?>
</div>

<script>
function removeFromComparison(productId) {
    fetch('api/remove_from_comparison.php', {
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
</script>

</body>
</html>