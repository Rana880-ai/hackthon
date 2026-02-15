<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please login first';
    header('Location: login.php?redirect=orders.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get order details
global $db;
$order = $db->selectOne("SELECT o.*, u.name as user_name, u.email, u.phone, u.location 
                         FROM orders o
                         JOIN users u ON o.user_id = u.id
                         WHERE o.id = ? AND o.user_id = ?", 
                         [$order_id, $user_id]);

if (!$order) {
    $_SESSION['error'] = 'Order not found';
    header('Location: profile.php#orders');
    exit;
}

// Get order items
$order_items = $db->select("SELECT oi.*, p.name as product_name, p.image as product_image, 
                           p.brand_id, b.name as brand_name
                           FROM order_items oi
                           JOIN products p ON oi.product_id = p.id
                           JOIN brands b ON p.brand_id = b.id
                           WHERE oi.order_id = ?", 
                           [$order_id]);

// Get order status history
$status_history = $db->select("SELECT * FROM order_status_history 
                               WHERE order_id = ? 
                               ORDER BY created_at DESC", 
                               [$order_id]);

// Calculate order summary
$subtotal = 0;
foreach ($order_items as $item) {
    $subtotal += $item['price'] * $item['quantity'];
}
$shipping = $order['shipping_cost'] ?? 50; // Example shipping cost
$tax = $order['tax_amount'] ?? 0;
$discount = $order['discount_amount'] ?? 0;
$total = $subtotal + $shipping + $tax - $discount;

// Get tracking information if available
$tracking = null;
if (!empty($order['tracking_number'])) {
    $tracking = [
        'number' => $order['tracking_number'],
        'carrier' => $order['shipping_carrier'] ?? 'Egypt Post',
        'estimated' => $order['estimated_delivery'] ?? null,
        'url' => getTrackingUrl($order['tracking_number'], $order['shipping_carrier'] ?? '')
    ];
}

// Helper function for tracking URL
function getTrackingUrl($tracking_number, $carrier) {
    switch(strtolower($carrier)) {
        case 'aramex':
            return "https://www.aramex.com/track?number=" . $tracking_number;
        case 'dhl':
            return "https://www.dhl.com/eg-en/home/tracking/tracking-express.html?submit=1&tracking-id=" . $tracking_number;
        case 'fedex':
            return "https://www.fedex.com/fedextrack/?trknbr=" . $tracking_number;
        case 'ups':
            return "https://www.ups.com/track?tracknum=" . $tracking_number;
        default:
            return "#";
    }
}

// Get status badge class
function getStatusBadge($status) {
    switch(strtolower($status)) {
        case 'pending':
            return 'bg-warning text-dark';
        case 'processing':
            return 'bg-info text-white';
        case 'shipped':
            return 'bg-primary text-white';
        case 'delivered':
            return 'bg-success text-white';
        case 'cancelled':
            return 'bg-danger text-white';
        case 'refunded':
            return 'bg-secondary text-white';
        default:
            return 'bg-light text-dark';
    }
}

// Get status icon
function getStatusIcon($status) {
    switch(strtolower($status)) {
        case 'pending':
            return 'fa-clock';
        case 'processing':
            return 'fa-cog fa-spin';
        case 'shipped':
            return 'fa-truck';
        case 'delivered':
            return 'fa-check-circle';
        case 'cancelled':
            return 'fa-times-circle';
        case 'refunded':
            return 'fa-undo';
        default:
            return 'fa-circle';
    }
}

// Format currency
function formatCurrency($amount) {
    return 'EGP ' . number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order #<?php echo $order['id']; ?> - Egyptian Brands</title>
    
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
        
        .order-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        
        .order-status-timeline {
            display: flex;
            justify-content: space-between;
            margin: 40px 0;
            position: relative;
        }
        
        .order-status-timeline::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e9ecef;
            z-index: 1;
        }
        
        .status-step {
            position: relative;
            z-index: 2;
            text-align: center;
            flex: 1;
        }
        
        .status-icon {
            width: 40px;
            height: 40px;
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: #6c757d;
            transition: all 0.3s;
        }
        
        .status-step.completed .status-icon {
            background: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        
        .status-step.active .status-icon {
            border-color: var(--primary-color);
            color: var(--primary-color);
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(25, 135, 84, 0); }
            100% { box-shadow: 0 0 0 0 rgba(25, 135, 84, 0); }
        }
        
        .status-label {
            font-size: 0.9rem;
            font-weight: 600;
            color: #495057;
        }
        
        .status-date {
            font-size: 0.8rem;
            color: #6c757d;
        }
        
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 25px;
            transition: all 0.3s;
        }
        
        .order-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .product-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s;
        }
        
        .product-item:last-child {
            border-bottom: none;
        }
        
        .product-item:hover {
            background: #f8f9fa;
        }
        
        .product-image {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 10px;
            margin-right: 20px;
        }
        
        .product-details {
            flex: 1;
        }
        
        .product-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        
        .product-brand {
            color: var(--primary-color);
            font-size: 0.9rem;
            text-decoration: none;
        }
        
        .product-brand:hover {
            text-decoration: underline;
        }
        
        .product-price {
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .product-quantity {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #eee;
        }
        
        .summary-row.total {
            border-bottom: none;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--primary-color);
            padding-top: 15px;
        }
        
        .info-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-label {
            color: #6c757d;
            font-size: 0.85rem;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-weight: 600;
        }
        
        .tracking-box {
            background: #e8f5e9;
            border-left: 4px solid var(--primary-color);
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .tracking-number {
            font-family: monospace;
            font-size: 1.2rem;
            letter-spacing: 2px;
        }
        
        .status-history-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        .status-history-item:last-child {
            border-bottom: none;
        }
        
        .history-icon {
            width: 40px;
            height: 40px;
            background: #f8f9fa;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary-color);
        }
        
        .history-details {
            flex: 1;
        }
        
        .history-status {
            font-weight: 600;
            margin-bottom: 3px;
        }
        
        .history-time {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .btn-outline-success {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            font-weight: 600;
            padding: 10px 25px;
            transition: all 0.3s;
        }
        
        .btn-outline-success:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }
        
        .badge-status {
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        
        .invoice-link {
            color: var(--primary-color);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .invoice-link:hover {
            text-decoration: underline;
        }
        
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 20px rgba(25, 135, 84, 0.3);
            cursor: pointer;
            transition: all 0.3s;
            z-index: 1000;
            border: none;
        }
        
        .print-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(25, 135, 84, 0.4);
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
            .order-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>

<!-- Navbar (no-print) -->
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm sticky-top no-print">
    <div class="container">
        <a class="navbar-brand" href="index.html">
            <img src="assets/images/egypt-flag.png" alt="Egypt" width="30" height="20" class="d-inline-block align-text-top">
            <span class="fw-bold text-success">Egyptian Brands</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarMain">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="brands.php">Browse Brands</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="products.php">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="profile.php">
                        <i class="fas fa-user"></i> My Profile
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Order Header -->
<section class="order-header no-print">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="display-6 mb-2">Order #<?php echo $order['id']; ?></h1>
                <p class="lead mb-0 opacity-75">
                    <i class="fas fa-calendar-alt me-2"></i>Placed on <?php echo date('F j, Y \a\t g:i A', strtotime($order['created_at'])); ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <span class="badge-status <?php echo getStatusBadge($order['status']); ?>">
                    <i class="fas <?php echo getStatusIcon($order['status']); ?> me-2"></i>
                    <?php echo ucfirst($order['status']); ?>
                </span>
            </div>
        </div>
    </div>
</section>

<!-- Main Content -->
<section class="container my-4">
    <!-- Status Timeline -->
    <?php 
    $statuses = ['pending', 'processing', 'shipped', 'delivered'];
    $current_status = strtolower($order['status']);
    $current_index = array_search($current_status, $statuses);
    ?>
    
    <div class="order-card no-print">
        <h5 class="mb-4"><i class="fas fa-chart-line text-success me-2"></i>Order Status</h5>
        
        <div class="order-status-timeline">
            <?php foreach($statuses as $index => $status): ?>
                <?php 
                $is_completed = $index <= $current_index && $current_status != 'cancelled';
                $is_active = $index == $current_index && $current_status != 'cancelled';
                $is_cancelled = $current_status == 'cancelled';
                ?>
                <div class="status-step <?php echo $is_completed ? 'completed' : ''; ?> <?php echo $is_active ? 'active' : ''; ?>">
                    <div class="status-icon">
                        <?php if($is_cancelled && $index == 0): ?>
                            <i class="fas fa-times"></i>
                        <?php else: ?>
                            <i class="fas <?php 
                                echo $status == 'pending' ? 'fa-clock' : 
                                    ($status == 'processing' ? 'fa-cog' : 
                                    ($status == 'shipped' ? 'fa-truck' : 'fa-check-circle')); 
                            ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="status-label"><?php echo ucfirst($status); ?></div>
                    <?php if($is_active && !$is_cancelled): ?>
                        <div class="status-date">Current</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if($current_status == 'cancelled'): ?>
        <div class="alert alert-danger mt-4 mb-0">
            <i class="fas fa-exclamation-circle me-2"></i>
            This order has been cancelled. If you have any questions, please contact support.
        </div>
        <?php endif; ?>
    </div>
    
    <div class="row">
        <!-- Order Items -->
        <div class="col-lg-8">
            <div class="order-card">
                <h5 class="mb-4"><i class="fas fa-box text-success me-2"></i>Order Items</h5>
                
                <?php foreach($order_items as $item): ?>
                <div class="product-item">
                    <img src="<?php echo $item['product_image'] ?? 'assets/images/product-placeholder.jpg'; ?>" 
                         class="product-image" 
                         alt="<?php echo htmlspecialchars($item['product_name']); ?>">
                    
                    <div class="product-details">
                        <h6 class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></h6>
                        <a href="brand.php?id=<?php echo $item['brand_id']; ?>" class="product-brand">
                            <i class="fas fa-store me-1"></i><?php echo htmlspecialchars($item['brand_name']); ?>
                        </a>
                        
                        <div class="d-flex align-items-center mt-2">
                            <span class="product-price me-3"><?php echo formatCurrency($item['price']); ?></span>
                            <span class="product-quantity">Qty: <?php echo $item['quantity']; ?></span>
                        </div>
                    </div>
                    
                    <div class="text-end">
                        <span class="fw-bold"><?php echo formatCurrency($item['price'] * $item['quantity']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <!-- Order Summary -->
                <div class="mt-4 pt-4 border-top">
                    <div class="row">
                        <div class="col-md-6 offset-md-6">
                            <div class="summary-row">
                                <span>Subtotal:</span>
                                <span><?php echo formatCurrency($subtotal); ?></span>
                            </div>
                            <div class="summary-row">
                                <span>Shipping:</span>
                                <span><?php echo formatCurrency($shipping); ?></span>
                            </div>
                            <?php if($tax > 0): ?>
                            <div class="summary-row">
                                <span>Tax:</span>
                                <span><?php echo formatCurrency($tax); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if($discount > 0): ?>
                            <div class="summary-row">
                                <span>Discount:</span>
                                <span>-<?php echo formatCurrency($discount); ?></span>
                            </div>
                            <?php endif; ?>
                            <div class="summary-row total">
                                <span>Total:</span>
                                <span><?php echo formatCurrency($total); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Status History -->
            <?php if(!empty($status_history)): ?>
            <div class="order-card">
                <h5 class="mb-4"><i class="fas fa-history text-success me-2"></i>Status History</h5>
                
                <?php foreach($status_history as $history): ?>
                <div class="status-history-item">
                    <div class="history-icon">
                        <i class="fas <?php echo getStatusIcon($history['status']); ?>"></i>
                    </div>
                    <div class="history-details">
                        <div class="history-status">
                            <?php echo ucfirst($history['status']); ?>
                            <?php if(!empty($history['note'])): ?>
                            <small class="text-muted">- <?php echo htmlspecialchars($history['note']); ?></small>
                            <?php endif; ?>
                        </div>
                        <div class="history-time">
                            <i class="far fa-clock me-1"></i><?php echo date('F j, Y \a\t g:i A', strtotime($history['created_at'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Order Information Sidebar -->
        <div class="col-lg-4">
            <!-- Customer Information -->
            <div class="order-card">
                <h5 class="mb-4"><i class="fas fa-user text-success me-2"></i>Customer Information</h5>
                
                <div class="info-box">
                    <div class="info-label">Name</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['user_name']); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label">Email</div>
                    <div class="info-value">
                        <a href="mailto:<?php echo $order['email']; ?>" class="text-success">
                            <?php echo htmlspecialchars($order['email']); ?>
                        </a>
                    </div>
                </div>
                
                <?php if($order['phone']): ?>
                <div class="info-box">
                    <div class="info-label">Phone</div>
                    <div class="info-value">
                        <a href="tel:<?php echo $order['phone']; ?>" class="text-success">
                            <?php echo htmlspecialchars($order['phone']); ?>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Shipping Information -->
            <div class="order-card">
                <h5 class="mb-4"><i class="fas fa-truck text-success me-2"></i>Shipping Information</h5>
                
                <?php if(!empty($order['shipping_address'])): ?>
                <div class="info-box">
                    <div class="info-label">Shipping Address</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($order['shipping_address'])); ?></div>
                </div>
                <?php endif; ?>
                
                <?php if(!empty($order['shipping_city'])): ?>
                <div class="info-box">
                    <div class="info-label">City</div>
                    <div class="info-value"><?php echo htmlspecialchars($order['shipping_city']); ?></div>
                </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <div class="info-label">Shipping Method</div>
                    <div class="info-value"><?php echo $order['shipping_method'] ?? 'Standard Shipping'; ?></div>
                </div>
                
                <?php if($order['estimated_delivery']): ?>
                <div class="info-box">
                    <div class="info-label">Estimated Delivery</div>
                    <div class="info-value"><?php echo date('F j, Y', strtotime($order['estimated_delivery'])); ?></div>
                </div>
                <?php endif; ?>
                
                <!-- Tracking Information -->
                <?php if($tracking): ?>
                <div class="tracking-box">
                    <h6 class="mb-3"><i class="fas fa-map-marker-alt me-2"></i>Tracking Information</h6>
                    <div class="info-label">Tracking Number</div>
                    <div class="tracking-number mb-2"><?php echo $tracking['number']; ?></div>
                    
                    <div class="info-label">Carrier</div>
                    <div class="mb-2"><?php echo $tracking['carrier']; ?></div>
                    
                    <?php if($tracking['estimated']): ?>
                    <div class="info-label">Estimated Delivery</div>
                    <div class="mb-3"><?php echo date('F j, Y', strtotime($tracking['estimated'])); ?></div>
                    <?php endif; ?>
                    
                    <a href="<?php echo $tracking['url']; ?>" target="_blank" class="btn btn-success w-100">
                        <i class="fas fa-search me-2"></i>Track Package
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Payment Information -->
            <div class="order-card">
                <h5 class="mb-4"><i class="fas fa-credit-card text-success me-2"></i>Payment Information</h5>
                
                <div class="info-box">
                    <div class="info-label">Payment Method</div>
                    <div class="info-value"><?php echo ucfirst(str_replace('_', ' ', $order['payment_method'] ?? 'Cash on Delivery')); ?></div>
                </div>
                
                <div class="info-box">
                    <div class="info-label">Payment Status</div>
                    <div class="info-value">
                        <?php if($order['payment_status'] == 'paid'): ?>
                        <span class="badge bg-success">Paid</span>
                        <?php elseif($order['payment_status'] == 'pending'): ?>
                        <span class="badge bg-warning">Pending</span>
                        <?php elseif($order['payment_status'] == 'failed'): ?>
                        <span class="badge bg-danger">Failed</span>
                        <?php else: ?>
                        <span class="badge bg-secondary"><?php echo ucfirst($order['payment_status'] ?? 'Pending'); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <?php if($order['payment_status'] == 'paid' && !empty($order['transaction_id'])): ?>
                <div class="info-box">
                    <div class="info-label">Transaction ID</div>
                    <div class="info-value small"><?php echo $order['transaction_id']; ?></div>
                </div>
                <?php endif; ?>
                
                <!-- Invoice Download -->
                <div class="mt-3">
                    <a href="#" class="invoice-link" onclick="window.print()">
                        <i class="fas fa-download me-1"></i>Download Invoice
                    </a>
                </div>
            </div>
            
            <!-- Need Help? -->
            <div class="order-card no-print">
                <h5 class="mb-3"><i class="fas fa-question-circle text-success me-2"></i>Need Help?</h5>
                
                <p class="text-muted small mb-3">If you have any questions about your order, please contact our support team.</p>
                
                <div class="d-grid gap-2">
                    <a href="mailto:support@egyptianbrands.com?subject=Question about Order #<?php echo $order['id']; ?>" class="btn btn-outline-success">
                        <i class="fas fa-envelope me-2"></i>Email Support
                    </a>
                    
                    <?php if($current_status != 'delivered' && $current_status != 'cancelled'): ?>
                    <button class="btn btn-outline-danger" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                        <i class="fas fa-times me-2"></i>Request Cancellation
                    </button>
                    <?php endif; ?>
                    
                    <a href="profile.php#orders" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to Orders
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Print Button -->
<button class="print-btn no-print" onclick="window.print()" title="Print Order">
    <i class="fas fa-print"></i>
</button>

<!-- Footer (no-print) -->
<footer class="footer no-print">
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
// Cancel order
function cancelOrder(orderId) {
    Swal.fire({
        title: 'Cancel Order?',
        text: 'Are you sure you want to cancel this order?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, cancel it',
        cancelButtonText: 'No, keep it'
    }).then((result) => {
        if (result.isConfirmed) {
            // Here you would make an AJAX call to cancel the order
            fetch('api/cancel_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'order_id=' + orderId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Cancelled!',
                        text: 'Your order has been cancelled.',
                        timer: 2000
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error!',
                        text: data.message || 'Failed to cancel order'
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

// Print order
function printOrder() {
    window.print();
}

// Track package
function trackPackage() {
    <?php if($tracking): ?>
    window.open('<?php echo $tracking['url']; ?>', '_blank');
    <?php else: ?>
    Swal.fire({
        icon: 'info',
        title: 'No Tracking Info',
        text: 'Tracking information is not available yet.'
    });
    <?php endif; ?>
}

// Download invoice
function downloadInvoice() {
    // You can implement PDF generation here
    Swal.fire({
        icon: 'info',
        title: 'Coming Soon',
        text: 'Invoice download feature will be available soon.'
    });
}

// Show shipping details
function showShippingDetails() {
    const shippingInfo = `<?php echo addslashes($order['shipping_address'] ?? ''); ?>`;
    Swal.fire({
        title: 'Shipping Details',
        text: shippingInfo,
        icon: 'info'
    });
}
</script>

<!-- Add SweetAlert2 for better alerts -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</body>
</html>