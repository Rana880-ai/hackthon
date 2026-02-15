<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$brand_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$brand = getBrand($brand_id);

if (!$brand) {
    header('Location: brands.php');
    exit;
}

// Get brand reviews
global $db;
$reviews = $db->select("SELECT r.*, u.name as user_name, u.avatar 
                       FROM brand_reviews r
                       JOIN users u ON r.user_id = u.id
                       WHERE r.brand_id = ? AND r.status = 'approved'
                       ORDER BY r.created_at DESC", 
                       [$brand_id]);

// Calculate average ratings
$avg_ratings = $db->selectOne("SELECT 
                              AVG(rating) as overall,
                              AVG(communication_rating) as communication,
                              AVG(shipping_rating) as shipping,
                              AVG(quality_rating) as quality
                              FROM brand_reviews 
                              WHERE brand_id = ? AND status = 'approved'", 
                              [$brand_id]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($brand['name']); ?> Reviews</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .rating-box {
            background: linear-gradient(135deg, #198754, #146c43);
            color: white;
            padding: 30px;
            border-radius: 15px;
            text-align: center;
        }
        .rating-number {
            font-size: 4rem;
            font-weight: bold;
            line-height: 1;
        }
        .rating-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        .review-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }
        .review-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container my-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="rating-box">
                <div class="rating-number"><?php echo number_format($avg_ratings['overall'] ?? 0, 1); ?></div>
                <div class="rating-label mb-3">Overall Rating</div>
                <div class="mb-3">
                    <?php for($i = 1; $i <= 5; $i++): ?>
                    <i class="fas fa-star <?php echo $i <= round($avg_ratings['overall'] ?? 0) ? 'text-warning' : 'text-light'; ?>"></i>
                    <?php endfor; ?>
                </div>
                <div>Based on <?php echo count($reviews); ?> reviews</div>
            </div>
            
            <div class="card mt-4">
                <div class="card-body">
                    <h6>Detailed Ratings</h6>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>Communication</span>
                            <span class="fw-bold"><?php echo number_format($avg_ratings['communication'] ?? 0, 1); ?> ★</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo ($avg_ratings['communication'] ?? 0) * 20; ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>Shipping</span>
                            <span class="fw-bold"><?php echo number_format($avg_ratings['shipping'] ?? 0, 1); ?> ★</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo ($avg_ratings['shipping'] ?? 0) * 20; ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <div class="d-flex justify-content-between">
                            <span>Quality</span>
                            <span class="fw-bold"><?php echo number_format($avg_ratings['quality'] ?? 0, 1); ?> ★</span>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar bg-success" style="width: <?php echo ($avg_ratings['quality'] ?? 0) * 20; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php if(isset($_SESSION['user_id'])): ?>
            <button class="btn btn-success w-100 mt-4" data-bs-toggle="modal" data-bs-target="#reviewBrandModal">
                <i class="fas fa-pen me-2"></i>Review This Brand
            </button>
            <?php endif; ?>
        </div>
        
        <div class="col-md-8">
            <h4 class="mb-4">Customer Reviews</h4>
            
            <?php if(empty($reviews)): ?>
            <div class="text-center py-5">
                <i class="far fa-star fa-4x text-muted mb-3"></i>
                <h5>No reviews yet</h5>
                <p>Be the first to review this brand!</p>
            </div>
            <?php else: ?>
                <?php foreach($reviews as $review): ?>
                <div class="review-card">
                    <div class="d-flex justify-content-between">
                        <div class="d-flex">
                            <img src="<?php echo $review['avatar'] ?? 'assets/images/avatar-placeholder.jpg'; ?>" 
                                 class="avatar me-3">
                            <div>
                                <h6 class="mb-1"><?php echo htmlspecialchars($review['user_name']); ?></h6>
                                <div class="mb-2">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?php echo $i <= $review['rating'] ? 'text-warning' : 'text-muted'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        </div>
                        <small class="text-muted"><?php echo date('M d, Y', strtotime($review['created_at'])); ?></small>
                    </div>
                    
                    <?php if($review['verified_purchase']): ?>
                    <span class="badge bg-success mb-2"><i class="fas fa-check-circle me-1"></i> Verified Purchase</span>
                    <?php endif; ?>
                    
                    <?php if(!empty($review['title'])): ?>
                    <h6 class="mt-2"><?php echo htmlspecialchars($review['title']); ?></h6>
                    <?php endif; ?>
                    
                    <p><?php echo nl2br(htmlspecialchars($review['review'])); ?></p>
                    
                    <!-- Detailed Ratings -->
                    <div class="row mt-3">
                        <div class="col-md-4">
                            <small>Communication: <?php echo $review['communication_rating']; ?> ★</small>
                        </div>
                        <div class="col-md-4">
                            <small>Shipping: <?php echo $review['shipping_rating']; ?> ★</small>
                        </div>
                        <div class="col-md-4">
                            <small>Quality: <?php echo $review['quality_rating']; ?> ★</small>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Review Brand Modal -->
<div class="modal fade" id="reviewBrandModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Review <?php echo htmlspecialchars($brand['name']); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="api/add_brand_review.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Overall Rating *</label>
                        <select class="form-select" name="rating" required>
                            <option value="">Select rating</option>
                            <option value="5">5 ★ Excellent</option>
                            <option value="4">4 ★ Good</option>
                            <option value="3">3 ★ Average</option>
                            <option value="2">2 ★ Poor</option>
                            <option value="1">1 ★ Terrible</option>
                        </select>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Communication</label>
                            <select class="form-select" name="communication_rating">
                                <option value="5">5 ★</option>
                                <option value="4">4 ★</option>
                                <option value="3">3 ★</option>
                                <option value="2">2 ★</option>
                                <option value="1">1 ★</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Shipping</label>
                            <select class="form-select" name="shipping_rating">
                                <option value="5">5 ★</option>
                                <option value="4">4 ★</option>
                                <option value="3">3 ★</option>
                                <option value="2">2 ★</option>
                                <option value="1">1 ★</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Quality</label>
                            <select class="form-select" name="quality_rating">
                                <option value="5">5 ★</option>
                                <option value="4">4 ★</option>
                                <option value="3">3 ★</option>
                                <option value="2">2 ★</option>
                                <option value="1">1 ★</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Review Title</label>
                        <input type="text" class="form-control" name="title">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Your Review *</label>
                        <textarea class="form-control" name="review" rows="4" required></textarea>
                    </div>
                    
                    <input type="hidden" name="brand_id" value="<?php echo $brand_id; ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>