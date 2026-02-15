<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$wishlist = getUserWishlist($user_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist - Egyptian Brands</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .wishlist-item {
            transition: all 0.3s;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            margin-bottom: 15px;
            padding: 15px;
        }
        .wishlist-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .wishlist-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 10px;
        }
        .remove-btn {
            color: #dc3545;
            cursor: pointer;
            transition: all 0.3s;
        }
        .remove-btn:hover {
            transform: scale(1.1);
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <h2 class="mb-4"><i class="fas fa-heart text-danger me-2"></i> My Wishlist</h2>
    
    <?php if(empty($wishlist)): ?>
    <div class="text-center py-5">
        <i class="far fa-heart fa-5x text-muted mb-3"></i>
        <h4>Your wishlist is empty</h4>
        <p class="text-muted">Save your favorite products here!</p>
        <a href="products.php" class="btn btn-success">Browse Products</a>
    </div>
    <?php else: ?>
        <?php foreach($wishlist as $item): ?>
        <div class="wishlist-item" id="wishlist-<?php echo $item['product_id']; ?>">
            <div class="row align-items-center">
                <div class="col-md-2">
                    <img src="<?php echo $item['image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                         class="wishlist-image">
                </div>
                <div class="col-md-4">
                    <h5><?php echo htmlspecialchars($item['name']); ?></h5>
                    <p class="text-muted mb-0">by <?php echo htmlspecialchars($item['brand_name']); ?></p>
                    <?php if(!empty($item['notes'])): ?>
                    <small class="text-success"><i class="fas fa-sticky-note me-1"></i> <?php echo htmlspecialchars($item['notes']); ?></small>
                    <?php endif; ?>
                </div>
                <div class="col-md-2">
                    <span class="price fw-bold text-success">EGP <?php echo number_format($item['price']); ?></span>
                </div>
                <div class="col-md-2">
                    <span class="text-muted small">Added <?php echo date('M d, Y', strtotime($item['created_at'])); ?></span>
                </div>
                <div class="col-md-2 text-end">
                    <a href="product.php?id=<?php echo $item['product_id']; ?>" class="btn btn-success btn-sm me-2">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <span class="remove-btn" onclick="removeFromWishlist(<?php echo $item['product_id']; ?>)">
                        <i class="fas fa-trash"></i>
                    </span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<script>
function removeFromWishlist(productId) {
    if(confirm('Remove from wishlist?')) {
        fetch('api/remove_from_wishlist.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'product_id=' + productId
        })
        .then(response => response.json())
        .then(data => {
            if(data.success) {
                document.getElementById('wishlist-' + productId).remove();
            }
        });
    }
}
</script>

</body>
</html>