<?php
require_once 'database.php';

// لا نضع session_start() هنا لأنها موجودة في config.php

// =====================================================
// BRAND FUNCTIONS (دوال البراندات)
// =====================================================

// Get all brands
function getBrands($limit = null) {
    global $db;
    $sql = "SELECT b.*, COUNT(p.id) as products_count 
            FROM brands b 
            LEFT JOIN products p ON b.id = p.brand_id 
            GROUP BY b.id 
            ORDER BY b.name";
    
    if ($limit) {
        $sql .= " LIMIT " . intval($limit);
    }
    
    return $db->select($sql);
}

// Get single brand
function getBrand($id) {
    global $db;
    return $db->selectOne("SELECT * FROM brands WHERE id = ?", [$id]);
}

// Get brands with filters
function getBrandsWithFilters($search = '', $category = '', $location = '', $sort = 'name', $limit = 12, $offset = 0) {
    global $db;
    
    $sql = "SELECT b.*, COUNT(p.id) as products_count 
            FROM brands b 
            LEFT JOIN products p ON b.id = p.brand_id 
            WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (b.name LIKE ? OR b.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($category)) {
        $sql .= " AND b.category = ?";
        $params[] = $category;
    }
    
    if (!empty($location)) {
        $sql .= " AND b.location = ?";
        $params[] = $location;
    }
    
    $sql .= " GROUP BY b.id";
    
    // Sorting
    switch($sort) {
        case 'newest':
            $sql .= " ORDER BY b.created_at DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY b.total_views DESC";
            break;
        case 'products':
            $sql .= " ORDER BY products_count DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY b.rating DESC";
            break;
        case 'name':
        default:
            $sql .= " ORDER BY b.name ASC";
            break;
    }
    
    // Pagination
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    return $db->select($sql, $params);
}

// Get brands count with filters
function getBrandsCount($search = '', $category = '', $location = '') {
    global $db;
    
    $sql = "SELECT COUNT(DISTINCT b.id) as total 
            FROM brands b 
            WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (b.name LIKE ? OR b.description LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($category)) {
        $sql .= " AND b.category = ?";
        $params[] = $category;
    }
    
    if (!empty($location)) {
        $sql .= " AND b.location = ?";
        $params[] = $location;
    }
    
    $result = $db->selectOne($sql, $params);
    return $result['total'] ?? 0;
}

// Get brand name by ID
function getBrandName($brand_id) {
    global $db;
    $result = $db->selectOne("SELECT name FROM brands WHERE id = ?", [$brand_id]);
    return $result['name'] ?? '';
}

// Get featured brands for homepage
function getFeaturedBrands($limit = 6) {
    global $db;
    return $db->select("SELECT b.*, COUNT(p.id) as products_count 
                       FROM brands b 
                       LEFT JOIN products p ON b.id = p.brand_id 
                       WHERE b.is_featured = 1 AND b.status = 'active'
                       GROUP BY b.id 
                       ORDER BY b.rating DESC 
                       LIMIT ?", [$limit]);
}

// Update brand views
function updateBrandViews($brand_id) {
    global $db;
    return $db->update("UPDATE brands SET total_views = total_views + 1 WHERE id = ?", [$brand_id]);
}

// Get brand stats
function getBrandStats($brand_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            COUNT(DISTINCT p.id) as total_products,
                            COALESCE(SUM(p.views), 0) as total_views,
                            COALESCE(SUM(p.clicks), 0) as total_clicks,
                            COUNT(DISTINCT r.id) as total_reviews
                            FROM brands b
                            LEFT JOIN products p ON b.id = p.brand_id
                            LEFT JOIN product_reviews r ON p.id = r.product_id
                            WHERE b.id = ?", [$brand_id]);
    
    return $stats;
}

// =====================================================
// PRODUCT FUNCTIONS (دوال المنتجات)
// =====================================================

// Get products with basic filters (للاستخدام العام)
function getProducts($filters = []) {
    global $db;
    
    $sql = "SELECT p.*, b.name as brand_name, b.logo as brand_logo 
            FROM products p 
            JOIN brands b ON p.brand_id = b.id 
            WHERE 1=1";
    $params = [];
    
    if (!empty($filters['category'])) {
        $sql .= " AND p.category = ?";
        $params[] = $filters['category'];
    }
    
    if (!empty($filters['location'])) {
        $sql .= " AND p.location = ?";
        $params[] = $filters['location'];
    }
    
    if (!empty($filters['min_price'])) {
        $sql .= " AND p.price >= ?";
        $params[] = $filters['min_price'];
    }
    
    if (!empty($filters['max_price'])) {
        $sql .= " AND p.price <= ?";
        $params[] = $filters['max_price'];
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (p.name LIKE ? OR b.name LIKE ?)";
        $search = "%{$filters['search']}%";
        $params[] = $search;
        $params[] = $search;
    }
    
    $sql .= " ORDER BY p.views DESC";
    
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT " . intval($filters['limit']);
    }
    
    return $db->select($sql, $params);
}

// Get products with advanced filters (للصفحة الرئيسية وصفحة المنتجات)
function getProductsWithFilters($filters = []) {
    global $db;
    
    $sql = "SELECT p.*, b.name as brand_name, b.logo as brand_logo 
            FROM products p 
            JOIN brands b ON p.brand_id = b.id 
            WHERE 1=1";
    $params = [];
    
    // Search filter
    if (!empty($filters['search'])) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
        $searchTerm = "%{$filters['search']}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // Category filter
    if (!empty($filters['category'])) {
        $sql .= " AND p.category = ?";
        $params[] = $filters['category'];
    }
    
    // Location filter
    if (!empty($filters['location'])) {
        $sql .= " AND p.location = ?";
        $params[] = $filters['location'];
    }
    
    // Brand filter
    if (!empty($filters['brand'])) {
        $sql .= " AND p.brand_id = ?";
        $params[] = $filters['brand'];
    }
    
    // Price range
    if (isset($filters['min_price']) && $filters['min_price'] > 0) {
        $sql .= " AND p.price >= ?";
        $params[] = $filters['min_price'];
    }
    
    if (isset($filters['max_price']) && $filters['max_price'] < 100000) {
        $sql .= " AND p.price <= ?";
        $params[] = $filters['max_price'];
    }
    
    // In stock
    if (!empty($filters['in_stock'])) {
        $sql .= " AND p.in_stock = 1";
    }
    
    // Sorting
    $sort = $filters['sort'] ?? 'trending';
    switch($sort) {
        case 'newest':
            $sql .= " ORDER BY p.created_at DESC";
            break;
        case 'price_low':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_high':
            $sql .= " ORDER BY p.price DESC";
            break;
        case 'most_viewed':
            $sql .= " ORDER BY p.views DESC";
            break;
        case 'top_rated':
            $sql .= " ORDER BY p.rating DESC, p.reviews_count DESC";
            break;
        case 'trending':
        default:
            $sql .= " ORDER BY (p.views + (p.clicks * 2)) DESC, p.created_at DESC";
            break;
    }
    
    // Pagination
    if (isset($filters['limit'])) {
        $sql .= " LIMIT ?";
        $params[] = $filters['limit'];
        
        if (isset($filters['offset'])) {
            $sql .= " OFFSET ?";
            $params[] = $filters['offset'];
        }
    }
    
    return $db->select($sql, $params);
}

// Get products count with filters
function getProductsCount($filters = []) {
    global $db;
    
    $sql = "SELECT COUNT(DISTINCT p.id) as total 
            FROM products p 
            JOIN brands b ON p.brand_id = b.id 
            WHERE 1=1";
    $params = [];
    
    if (!empty($filters['search'])) {
        $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR b.name LIKE ?)";
        $searchTerm = "%{$filters['search']}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($filters['category'])) {
        $sql .= " AND p.category = ?";
        $params[] = $filters['category'];
    }
    
    if (!empty($filters['location'])) {
        $sql .= " AND p.location = ?";
        $params[] = $filters['location'];
    }
    
    if (!empty($filters['brand'])) {
        $sql .= " AND p.brand_id = ?";
        $params[] = $filters['brand'];
    }
    
    if (isset($filters['min_price']) && $filters['min_price'] > 0) {
        $sql .= " AND p.price >= ?";
        $params[] = $filters['min_price'];
    }
    
    if (isset($filters['max_price']) && $filters['max_price'] < 100000) {
        $sql .= " AND p.price <= ?";
        $params[] = $filters['max_price'];
    }
    
    $result = $db->selectOne($sql, $params);
    return $result['total'] ?? 0;
}

// Get single product
function getProduct($id) {
    global $db;
    return $db->selectOne("SELECT p.*, b.name as brand_name, b.logo as brand_logo, b.website_url 
                          FROM products p 
                          JOIN brands b ON p.brand_id = b.id 
                          WHERE p.id = ?", [$id]);
}

// Get products by brand
function getProductsByBrand($brand_id) {
    global $db;
    return $db->select("SELECT * FROM products WHERE brand_id = ? ORDER BY views DESC", [$brand_id]);
}

// Add product view
function addProductView($product_id) {
    global $db;
    
    // Update product views
    $db->update("UPDATE products SET views = views + 1 WHERE id = ?", [$product_id]);
    
    // Update daily views
    $today = date('Y-m-d');
    $existing = $db->selectOne("SELECT * FROM daily_views WHERE product_id = ? AND view_date = ?", 
                               [$product_id, $today]);
    
    if ($existing) {
        $db->update("UPDATE daily_views SET views_count = views_count + 1 
                    WHERE product_id = ? AND view_date = ?", [$product_id, $today]);
    } else {
        $db->insert("INSERT INTO daily_views (product_id, view_date, views_count) VALUES (?, ?, 1)", 
                   [$product_id, $today]);
    }
}

// Add product click
function addProductClick($product_id) {
    global $db;
    return $db->update("UPDATE products SET clicks = clicks + 1 WHERE id = ?", [$product_id]);
}

// Get trending products (آخر 7 أيام)
function getTrendingProducts($limit = 10) {
    global $db;
    return $db->select("SELECT p.*, b.name as brand_name, 
                        (p.views + (p.clicks * 2)) as trending_score 
                        FROM products p 
                        JOIN brands b ON p.brand_id = b.id 
                        WHERE p.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                        ORDER BY trending_score DESC 
                        LIMIT ?", [$limit]);
}

// Get trending products for homepage
function getTrendingProductsForHome($limit = 8) {
    global $db;
    return $db->select("SELECT p.*, b.name as brand_name, b.logo as brand_logo,
                       (p.views + (p.clicks * 2)) as trending_score 
                       FROM products p 
                       JOIN brands b ON p.brand_id = b.id 
                       WHERE p.is_active = 1 
                       ORDER BY trending_score DESC 
                       LIMIT ?", [$limit]);
}

// Get price range for filter
function getPriceRange() {
    global $db;
    $result = $db->selectOne("SELECT MIN(price) as min_price, MAX(price) as max_price FROM products");
    
    $min_price = isset($result['min_price']) ? $result['min_price'] : 0;
    $max_price = isset($result['max_price']) ? $result['max_price'] : 10000;
    
    return [
        'min' => $min_price,
        'max' => $max_price
    ];
}

// =====================================================
// CATEGORY & LOCATION FUNCTIONS (دوال التصنيفات والمواقع)
// =====================================================

// Get all categories
function getCategories() {
    global $db;
    return $db->select("SELECT category, COUNT(*) as count 
                        FROM products 
                        GROUP BY category 
                        ORDER BY count DESC");
}

// Get all locations
function getLocations() {
    global $db;
    return $db->select("SELECT location, COUNT(*) as count 
                        FROM products 
                        GROUP BY location 
                        ORDER BY location");
}

// Get categories with product counts
function getCategoriesWithCounts() {
    global $db;
    return $db->select("SELECT category, COUNT(*) as count 
                       FROM products 
                       WHERE is_active = 1 
                       GROUP BY category 
                       ORDER BY count DESC");
}

// Get locations with product counts
function getLocationsWithCounts() {
    global $db;
    return $db->select("SELECT location, COUNT(*) as count 
                       FROM products 
                       WHERE is_active = 1 
                       GROUP BY location 
                       ORDER BY location");
}

// =====================================================
// DASHBOARD & ANALYTICS FUNCTIONS (دوال لوحة التحكم والتحليلات)
// =====================================================

// Get dashboard stats for a brand
function getBrandDashboardStats($brand_id) {
    global $db;
    
    // Overall stats
    $stats = $db->selectOne("SELECT 
                            SUM(views) as total_views,
                            SUM(clicks) as total_clicks,
                            COUNT(*) as total_products
                            FROM products 
                            WHERE brand_id = ?", [$brand_id]);
    
    // Top product
    $top_product = $db->selectOne("SELECT name, views FROM products 
                                   WHERE brand_id = ? 
                                   ORDER BY views DESC LIMIT 1", [$brand_id]);
    
    // Daily views for last 7 days
    $daily_views = $db->select("SELECT 
                                dv.view_date,
                                SUM(dv.views_count) as views
                                FROM daily_views dv
                                JOIN products p ON dv.product_id = p.id
                                WHERE p.brand_id = ? 
                                    AND dv.view_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                                GROUP BY dv.view_date
                                ORDER BY dv.view_date", [$brand_id]);
    
    // Products list with stats
    $products = $db->select("SELECT id, name, views, clicks FROM products 
                            WHERE brand_id = ? 
                            ORDER BY views DESC", [$brand_id]);
    
    return [
        'stats' => $stats,
        'top_product' => $top_product,
        'daily_views' => $daily_views,
        'products' => $products
    ];
}

// Get detailed brand analytics
function getBrandAnalytics($brand_id) {
    global $db;
    
    // Get total views and clicks
    $stats = $db->selectOne("SELECT 
                            COALESCE(SUM(views), 0) as total_views,
                            COALESCE(SUM(clicks), 0) as total_clicks
                            FROM products 
                            WHERE brand_id = ?", [$brand_id]);
    
    // Get last month's stats for growth calculation
    $last_month = $db->selectOne("SELECT 
                                COALESCE(SUM(views), 0) as views,
                                COALESCE(SUM(clicks), 0) as clicks
                                FROM products 
                                WHERE brand_id = ? 
                                AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                                AND created_at < NOW()", [$brand_id]);
    
    $previous_month = $db->selectOne("SELECT 
                                    COALESCE(SUM(views), 0) as views,
                                    COALESCE(SUM(clicks), 0) as clicks
                                    FROM products 
                                    WHERE brand_id = ? 
                                    AND created_at >= DATE_SUB(NOW(), INTERVAL 60 DAY)
                                    AND created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)", [$brand_id]);
    
    // Calculate growth percentages
    $views_growth = 0;
    $clicks_growth = 0;
    
    if ($previous_month['views'] > 0) {
        $views_growth = round((($last_month['views'] - $previous_month['views']) / $previous_month['views']) * 100, 1);
    } else {
        $views_growth = 100;
    }
    
    if ($previous_month['clicks'] > 0) {
        $clicks_growth = round((($last_month['clicks'] - $previous_month['clicks']) / $previous_month['clicks']) * 100, 1);
    } else {
        $clicks_growth = 100;
    }
    
    // Device percentages (simulated - in real app, you'd track this)
    $mobile_percentage = rand(50, 70);
    $desktop_percentage = rand(20, 35);
    $tablet_percentage = 100 - $mobile_percentage - $desktop_percentage;
    
    return [
        'total_views' => $stats['total_views'],
        'total_clicks' => $stats['total_clicks'],
        'views_growth' => $views_growth,
        'clicks_growth' => $clicks_growth,
        'mobile_percentage' => $mobile_percentage,
        'desktop_percentage' => $desktop_percentage,
        'tablet_percentage' => $tablet_percentage
    ];
}

// Get brand sales data for charts
function getBrandSalesData($brand_id) {
    global $db;
    
    $labels = [];
    $views_data = [];
    $clicks_data = [];
    
    // Get last 30 days
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($date));
        
        // Get daily views for this date
        $views = $db->selectOne("SELECT COALESCE(SUM(dv.views_count), 0) as views
                                FROM daily_views dv
                                JOIN products p ON dv.product_id = p.id
                                WHERE p.brand_id = ? AND dv.view_date = ?", 
                                [$brand_id, $date]);
        
        // Get daily clicks 
        $clicks = $db->selectOne("SELECT COALESCE(SUM(p.clicks), 0) as clicks
                                FROM products p
                                WHERE p.brand_id = ? AND DATE(p.created_at) = ?", 
                                [$brand_id, $date]);
        
        $views_data[] = (int)$views['views'];
        $clicks_data[] = (int)$clicks['clicks'];
    }
    
    return [
        'labels' => $labels,
        'views' => $views_data,
        'clicks' => $clicks_data
    ];
}

// Get brand recent activity
function getBrandRecentActivity($brand_id) {
    global $db;
    
    $activities = [];
    
    // Get recent product views
    $recent_views = $db->select("SELECT 
                                p.name as product_name,
                                dv.view_date,
                                dv.views_count
                                FROM daily_views dv
                                JOIN products p ON dv.product_id = p.id
                                WHERE p.brand_id = ?
                                ORDER BY dv.view_date DESC, dv.id DESC
                                LIMIT 5", [$brand_id]);
    
    foreach ($recent_views as $view) {
        $activities[] = [
            'time' => date('M d, g:i a', strtotime($view['view_date'])),
            'icon' => 'eye',
            'color' => 'success',
            'message' => "New views on {$view['product_name']}",
            'details' => "{$view['views_count']} views"
        ];
    }
    
    // Get recent product additions
    $recent_products = $db->select("SELECT name, created_at 
                                   FROM products 
                                   WHERE brand_id = ? 
                                   ORDER BY created_at DESC 
                                   LIMIT 3", [$brand_id]);
    
    foreach ($recent_products as $product) {
        $activities[] = [
            'time' => date('M d, g:i a', strtotime($product['created_at'])),
            'icon' => 'plus-circle',
            'color' => 'primary',
            'message' => "New product added: {$product['name']}",
            'details' => "Product listing created"
        ];
    }
    
    // Sort by time (most recent first)
    usort($activities, function($a, $b) {
        return strtotime($b['time']) - strtotime($a['time']);
    });
    
    return array_slice($activities, 0, 10);
}

// Get brand top products
function getBrandTopProducts($brand_id, $limit = 5) {
    global $db;
    
    return $db->select("SELECT id, name, views, clicks 
                       FROM products 
                       WHERE brand_id = ? 
                       ORDER BY views DESC 
                       LIMIT ?", [$brand_id, $limit]);
}

// Get conversion data
function getBrandConversionData($brand_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            COALESCE(SUM(views), 0) as total_views,
                            COALESCE(SUM(clicks), 0) as total_clicks
                            FROM products 
                            WHERE brand_id = ?", [$brand_id]);
    
    $rate = 0;
    if ($stats['total_views'] > 0) {
        $rate = round(($stats['total_clicks'] / $stats['total_views']) * 100, 1);
    }
    
    return [
        'rate' => $rate,
        'views' => $stats['total_views'],
        'clicks' => $stats['total_clicks']
    ];
}

// Get monthly comparison data
function getMonthlyComparison($brand_id) {
    global $db;
    
    // Current month
    $current_month = $db->selectOne("SELECT 
                                    COALESCE(SUM(views), 0) as views,
                                    COALESCE(SUM(clicks), 0) as clicks
                                    FROM products 
                                    WHERE brand_id = ? 
                                    AND MONTH(created_at) = MONTH(CURRENT_DATE())
                                    AND YEAR(created_at) = YEAR(CURRENT_DATE())", 
                                    [$brand_id]);
    
    // Previous month
    $previous_month = $db->selectOne("SELECT 
                                     COALESCE(SUM(views), 0) as views,
                                     COALESCE(SUM(clicks), 0) as clicks
                                     FROM products 
                                     WHERE brand_id = ? 
                                     AND MONTH(created_at) = MONTH(CURRENT_DATE() - INTERVAL 1 MONTH)
                                     AND YEAR(created_at) = YEAR(CURRENT_DATE() - INTERVAL 1 MONTH)", 
                                     [$brand_id]);
    
    // Calculate growth
    $views_growth = 0;
    if ($previous_month['views'] > 0) {
        $views_growth = round((($current_month['views'] - $previous_month['views']) / $previous_month['views']) * 100, 1);
    }
    
    // Calculate percentage for progress bar
    $views_percentage = 0;
    if ($current_month['views'] > 0 || $previous_month['views'] > 0) {
        $max = max($current_month['views'], $previous_month['views']);
        $views_percentage = $max > 0 ? round(($current_month['views'] / $max) * 100) : 0;
    }
    
    return [
        'current_month' => $current_month,
        'previous_month' => $previous_month,
        'views_growth' => $views_growth,
        'views_percentage' => $views_percentage
    ];
}

// Get category performance
function getCategoryPerformance($brand_id) {
    global $db;
    
    return $db->select("SELECT 
                        p.category,
                        COUNT(DISTINCT p.id) as product_count,
                        COALESCE(SUM(p.views), 0) as total_views,
                        COALESCE(SUM(p.clicks), 0) as total_clicks
                        FROM products p
                        WHERE p.brand_id = ?
                        GROUP BY p.category
                        ORDER BY total_views DESC", 
                        [$brand_id]);
}

// Get product metrics
function getProductMetrics($brand_id) {
    global $db;
    
    return $db->select("SELECT 
                        id,
                        name,
                        views,
                        clicks,
                        CASE 
                            WHEN views > 0 THEN ROUND((clicks / views) * 100, 1)
                            ELSE 0 
                        END as ctr,
                        created_at
                        FROM products 
                        WHERE brand_id = ?
                        ORDER BY views DESC", 
                        [$brand_id]);
}

// Get chart data for specific period
function getChartData($brand_id, $days = 30) {
    global $db;
    
    $labels = [];
    $views_data = [];
    $clicks_data = [];
    
    for ($i = $days - 1; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M d', strtotime($date));
        
        // Get views for this date
        $views = $db->selectOne("SELECT COALESCE(SUM(dv.views_count), 0) as views
                                FROM daily_views dv
                                JOIN products p ON dv.product_id = p.id
                                WHERE p.brand_id = ? AND dv.view_date = ?", 
                                [$brand_id, $date]);
        
        // Get clicks for this date (simplified - you might have a daily_clicks table)
        $clicks = $db->selectOne("SELECT COALESCE(SUM(p.clicks), 0) as clicks
                                FROM products p
                                WHERE p.brand_id = ? AND DATE(p.created_at) = ?", 
                                [$brand_id, $date]);
        
        $views_data[] = (int)$views['views'];
        $clicks_data[] = (int)$clicks['clicks'];
    }
    
    return [
        'labels' => $labels,
        'views' => $views_data,
        'clicks' => $clicks_data
    ];
}

// =====================================================
// PRODUCT REVIEWS FUNCTIONS (دوال مراجعات المنتجات)
// =====================================================

// Add product review
function addProductReview($product_id, $user_id, $data) {
    global $db;
    
    // Check if user already reviewed this product
    $existing = $db->selectOne("SELECT id FROM product_reviews 
                                WHERE product_id = ? AND user_id = ?", 
                                [$product_id, $user_id]);
    
    if ($existing) {
        return ['success' => false, 'message' => 'You already reviewed this product'];
    }
    
    // Check if user purchased this product
    $purchased = $db->selectOne("SELECT id FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id 
                                 WHERE o.user_id = ? AND oi.product_id = ? 
                                 AND o.status = 'delivered'", 
                                 [$user_id, $product_id]);
    
    $sql = "INSERT INTO product_reviews (
        product_id, user_id, rating, title, review, pros, cons, images, verified_purchase, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $images = !empty($data['images']) ? json_encode($data['images']) : null;
    $verified = $purchased ? 1 : 0;
    
    $review_id = $db->insert($sql, [
        $product_id,
        $user_id,
        $data['rating'],
        $data['title'] ?? null,
        $data['review'] ?? null,
        $data['pros'] ?? null,
        $data['cons'] ?? null,
        $images,
        $verified,
        'pending'
    ]);
    
    if ($review_id) {
        // Update product rating
        updateProductRating($product_id);
        
        return ['success' => true, 'review_id' => $review_id];
    }
    
    return ['success' => false, 'message' => 'Failed to add review'];
}

// Update product rating based on reviews
function updateProductRating($product_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            AVG(rating) as avg_rating,
                            COUNT(*) as total_reviews
                            FROM product_reviews 
                            WHERE product_id = ? AND status = 'approved'", 
                            [$product_id]);
    
    return $db->update("UPDATE products 
                       SET rating = ?, reviews_count = ? 
                       WHERE id = ?", 
                       [$stats['avg_rating'] ?? 0, $stats['total_reviews'] ?? 0, $product_id]);
}

// Get product reviews with pagination
function getProductReviews($product_id, $page = 1, $limit = 10, $sort = 'recent') {
    global $db;
    
    $offset = ($page - 1) * $limit;
    
    $sql = "SELECT r.*, u.name as user_name, u.avatar as user_avatar
            FROM product_reviews r
            JOIN users u ON r.user_id = u.id
            WHERE r.product_id = ? AND r.status = 'approved'";
    
    switch($sort) {
        case 'highest':
            $sql .= " ORDER BY r.rating DESC, r.created_at DESC";
            break;
        case 'lowest':
            $sql .= " ORDER BY r.rating ASC, r.created_at DESC";
            break;
        case 'helpful':
            $sql .= " ORDER BY r.likes_count DESC, r.created_at DESC";
            break;
        case 'recent':
        default:
            $sql .= " ORDER BY r.created_at DESC";
            break;
    }
    
    $sql .= " LIMIT ? OFFSET ?";
    
    return $db->select($sql, [$product_id, $limit, $offset]);
}

// Get product review stats
function getProductReviewStats($product_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            COUNT(*) as total_reviews,
                            COALESCE(AVG(rating), 0) as average_rating,
                            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
                            FROM product_reviews 
                            WHERE product_id = ? AND status = 'approved'", 
                            [$product_id]);
    
    if (!$stats || !$stats['total_reviews']) {
        return [
            'total_reviews' => 0,
            'average_rating' => 0,
            'five_star' => 0,
            'four_star' => 0,
            'three_star' => 0,
            'two_star' => 0,
            'one_star' => 0,
            'five_percent' => 0,
            'four_percent' => 0,
            'three_percent' => 0,
            'two_percent' => 0,
            'one_percent' => 0
        ];
    }
    
    $total = $stats['total_reviews'] ?: 1;
    $stats['five_percent'] = round(($stats['five_star'] / $total) * 100);
    $stats['four_percent'] = round(($stats['four_star'] / $total) * 100);
    $stats['three_percent'] = round(($stats['three_star'] / $total) * 100);
    $stats['two_percent'] = round(($stats['two_star'] / $total) * 100);
    $stats['one_percent'] = round(($stats['one_star'] / $total) * 100);
    
    return $stats;
}

// React to review (like/dislike)
function reactToReview($review_id, $user_id, $type) {
    global $db;
    
    // Check existing reaction
    $existing = $db->selectOne("SELECT * FROM review_reactions 
                                WHERE review_id = ? AND user_id = ?", 
                                [$review_id, $user_id]);
    
    if ($existing) {
        if ($existing['reaction_type'] == $type) {
            // Remove reaction
            $db->delete("DELETE FROM review_reactions WHERE id = ?", [$existing['id']]);
            
            if ($type == 'like') {
                $db->update("UPDATE product_reviews SET likes_count = likes_count - 1 WHERE id = ?", [$review_id]);
            } else {
                $db->update("UPDATE product_reviews SET dislikes_count = dislikes_count - 1 WHERE id = ?", [$review_id]);
            }
            
            return ['action' => 'removed', 'type' => $type];
        } else {
            // Change reaction
            $db->update("UPDATE review_reactions SET reaction_type = ? WHERE id = ?", [$type, $existing['id']]);
            
            if ($type == 'like') {
                $db->update("UPDATE product_reviews SET likes_count = likes_count + 1, dislikes_count = dislikes_count - 1 WHERE id = ?", [$review_id]);
            } else {
                $db->update("UPDATE product_reviews SET likes_count = likes_count - 1, dislikes_count = dislikes_count + 1 WHERE id = ?", [$review_id]);
            }
            
            return ['action' => 'changed', 'type' => $type];
        }
    } else {
        // Add new reaction
        $db->insert("INSERT INTO review_reactions (review_id, user_id, reaction_type) VALUES (?, ?, ?)", 
                   [$review_id, $user_id, $type]);
        
        if ($type == 'like') {
            $db->update("UPDATE product_reviews SET likes_count = likes_count + 1 WHERE id = ?", [$review_id]);
        } else {
            $db->update("UPDATE product_reviews SET dislikes_count = dislikes_count + 1 WHERE id = ?", [$review_id]);
        }
        
        return ['action' => 'added', 'type' => $type];
    }
}

// =====================================================
// PRODUCT QUESTIONS FUNCTIONS (دوال أسئلة المنتجات)
// =====================================================

// Get product questions
function getProductQuestions($product_id, $limit = 10, $offset = 0) {
    global $db;
    
    return $db->select("SELECT q.*, u.name as user_name, u.avatar as user_avatar,
                        a.name as answerer_name
                        FROM product_questions q
                        JOIN users u ON q.user_id = u.id
                        LEFT JOIN users a ON q.answered_by = a.id
                        WHERE q.product_id = ?
                        ORDER BY q.answered_at IS NULL, q.created_at DESC
                        LIMIT ? OFFSET ?", 
                        [$product_id, $limit, $offset]);
}

// Add question to product
function addProductQuestion($product_id, $user_id, $question) {
    global $db;
    
    return $db->insert("INSERT INTO product_questions (product_id, user_id, question) 
                       VALUES (?, ?, ?)", 
                       [$product_id, $user_id, $question]);
}

// Answer a question
function answerQuestion($question_id, $answered_by, $answer) {
    global $db;
    
    return $db->update("UPDATE product_questions 
                       SET answer = ?, answered_by = ?, answered_at = NOW(), status = 'answered'
                       WHERE id = ?", 
                       [$answer, $answered_by, $question_id]);
}

// Get unanswered questions for a brand
function getUnansweredQuestions($brand_id) {
    global $db;
    
    return $db->select("SELECT q.*, p.name as product_name, u.name as user_name
                       FROM product_questions q
                       JOIN products p ON q.product_id = p.id
                       JOIN users u ON q.user_id = u.id
                       WHERE p.brand_id = ? AND q.answer IS NULL
                       ORDER BY q.created_at DESC", 
                       [$brand_id]);
}

// Get question count for product
function getQuestionCount($product_id) {
    global $db;
    
    $result = $db->selectOne("SELECT COUNT(*) as count 
                              FROM product_questions 
                              WHERE product_id = ?", 
                              [$product_id]);
    
    return $result['count'] ?? 0;
}

// =====================================================
// ADVANCED ANALYTICS FUNCTIONS (دوال التحليلات المتقدمة)
// =====================================================

// Track product view with details
function trackProductView($product_id, $user_id = null) {
    global $db;
    
    $session_id = session_id();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    // Detect device type
    $device_type = 'desktop';
    if (preg_match('/(android|iphone|ipad|mobile)/i', $user_agent)) {
        $device_type = 'mobile';
    } elseif (preg_match('/(tablet|ipad)/i', $user_agent)) {
        $device_type = 'tablet';
    }
    
    // Detect browser and OS
    $browser = 'Unknown';
    $os = 'Unknown';
    
    if (preg_match('/Firefox/i', $user_agent)) $browser = 'Firefox';
    elseif (preg_match('/Chrome/i', $user_agent)) $browser = 'Chrome';
    elseif (preg_match('/Safari/i', $user_agent)) $browser = 'Safari';
    elseif (preg_match('/MSIE|Trident/i', $user_agent)) $browser = 'Internet Explorer';
    
    if (preg_match('/Windows/i', $user_agent)) $os = 'Windows';
    elseif (preg_match('/Mac/i', $user_agent)) $os = 'MacOS';
    elseif (preg_match('/Linux/i', $user_agent)) $os = 'Linux';
    elseif (preg_match('/Android/i', $user_agent)) $os = 'Android';
    elseif (preg_match('/iOS/i', $user_agent)) $os = 'iOS';
    
    // Get referrer
    $referrer = $_SERVER['HTTP_REFERER'] ?? '';
    
    // Insert detailed view
    $db->insert("INSERT INTO product_views_detailed 
                (product_id, user_id, session_id, ip_address, user_agent, device_type, browser, os, referrer) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                [$product_id, $user_id, $session_id, $ip, $user_agent, $device_type, $browser, $os, $referrer]);
    
    // Update product views count
    addProductView($product_id);
    
    // Update daily analytics summary
    updateDailyAnalytics($product_id, 'view');
}

// Track product click
function trackProductClick($product_id, $user_id = null, $click_type = 'buy_now') {
    global $db;
    
    $session_id = session_id();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    $db->insert("INSERT INTO product_clicks_detailed 
                (product_id, user_id, session_id, ip_address, click_type) 
                VALUES (?, ?, ?, ?, ?)", 
                [$product_id, $user_id, $session_id, $ip, $click_type]);
    
    // Update product clicks count
    addProductClick($product_id);
    
    // Update daily analytics summary
    updateDailyAnalytics($product_id, 'click');
}

// Update daily analytics summary
function updateDailyAnalytics($product_id, $type) {
    global $db;
    
    // Get product's brand
    $product = $db->selectOne("SELECT brand_id FROM products WHERE id = ?", [$product_id]);
    if (!$product) return;
    
    $today = date('Y-m-d');
    
    // Check if summary exists for today
    $summary = $db->selectOne("SELECT * FROM daily_analytics_summary 
                               WHERE brand_id = ? AND summary_date = ?", 
                               [$product['brand_id'], $today]);
    
    if ($summary) {
        // Update existing summary
        if ($type == 'view') {
            $db->update("UPDATE daily_analytics_summary 
                        SET total_views = total_views + 1 
                        WHERE brand_id = ? AND summary_date = ?", 
                        [$product['brand_id'], $today]);
        } elseif ($type == 'click') {
            $db->update("UPDATE daily_analytics_summary 
                        SET total_clicks = total_clicks + 1 
                        WHERE brand_id = ? AND summary_date = ?", 
                        [$product['brand_id'], $today]);
        }
    } else {
        // Create new summary
        $db->insert("INSERT INTO daily_analytics_summary 
                    (brand_id, summary_date, total_views, total_clicks) 
                    VALUES (?, ?, ?, ?)", 
                    [$product['brand_id'], $today, ($type == 'view' ? 1 : 0), ($type == 'click' ? 1 : 0)]);
    }
}

// Get advanced analytics for brand dashboard
function getAdvancedAnalytics($brand_id, $period = 30) {
    global $db;
    
    $end_date = date('Y-m-d');
    $start_date = date('Y-m-d', strtotime("-$period days"));
    
    // Get daily views and clicks
    $daily_stats = $db->select("SELECT 
                                summary_date,
                                total_views,
                                total_clicks,
                                unique_visitors,
                                conversion_rate
                                FROM daily_analytics_summary 
                                WHERE brand_id = ? AND summary_date BETWEEN ? AND ?
                                ORDER BY summary_date", 
                                [$brand_id, $start_date, $end_date]);
    
    // Get device breakdown
    $device_stats = $db->select("SELECT 
                                device_type,
                                COUNT(*) as count
                                FROM product_views_detailed v
                                JOIN products p ON v.product_id = p.id
                                WHERE p.brand_id = ? AND v.viewed_at >= ?
                                GROUP BY device_type", 
                                [$brand_id, $start_date]);
    
    // Get browser breakdown
    $browser_stats = $db->select("SELECT 
                                 browser,
                                 COUNT(*) as count
                                 FROM product_views_detailed v
                                 JOIN products p ON v.product_id = p.id
                                 WHERE p.brand_id = ? AND v.viewed_at >= ?
                                 GROUP BY browser
                                 ORDER BY count DESC
                                 LIMIT 5", 
                                 [$brand_id, $start_date]);
    
    // Get top referring sources
    $referrer_stats = $db->select("SELECT 
                                   referrer,
                                   COUNT(*) as count
                                   FROM product_views_detailed v
                                   JOIN products p ON v.product_id = p.id
                                   WHERE p.brand_id = ? AND v.viewed_at >= ? AND referrer != ''
                                   GROUP BY referrer
                                   ORDER BY count DESC
                                   LIMIT 5", 
                                   [$brand_id, $start_date]);
    
    // Get peak hours
    $peak_hours = $db->select("SELECT 
                              HOUR(viewed_at) as hour,
                              COUNT(*) as count
                              FROM product_views_detailed v
                              JOIN products p ON v.product_id = p.id
                              WHERE p.brand_id = ? AND v.viewed_at >= ?
                              GROUP BY HOUR(viewed_at)
                              ORDER BY hour", 
                              [$brand_id, $start_date]);
    
    // Get review statistics
    $review_stats = $db->selectOne("SELECT 
                                   COUNT(*) as total_reviews,
                                   AVG(rating) as avg_rating
                                   FROM product_reviews r
                                   JOIN products p ON r.product_id = p.id
                                   WHERE p.brand_id = ? AND r.created_at >= ?",
                                   [$brand_id, $start_date]);
    
    // Get follower growth
    $follower_growth = $db->select("SELECT 
                                   DATE(created_at) as date,
                                   COUNT(*) as new_followers
                                   FROM brand_followers
                                   WHERE brand_id = ? AND created_at >= ?
                                   GROUP BY DATE(created_at)
                                   ORDER BY date", 
                                   [$brand_id, $start_date]);
    
    // Calculate conversion rate
    $total_views = array_sum(array_column($daily_stats, 'total_views'));
    $total_clicks = array_sum(array_column($daily_stats, 'total_clicks'));
    $conversion_rate = $total_views > 0 ? round(($total_clicks / $total_views) * 100, 2) : 0;
    
    return [
        'daily_stats' => $daily_stats,
        'device_stats' => $device_stats,
        'browser_stats' => $browser_stats,
        'referrer_stats' => $referrer_stats,
        'peak_hours' => $peak_hours,
        'review_stats' => $review_stats,
        'follower_growth' => $follower_growth,
        'total_views' => $total_views,
        'total_clicks' => $total_clicks,
        'conversion_rate' => $conversion_rate
    ];
}

// Get real-time stats
function getRealtimeStats($brand_id) {
    global $db;
    
    $today = date('Y-m-d');
    $last_hour = date('Y-m-d H:i:s', strtotime('-1 hour'));
    
    // Views in last hour
    $hourly_views = $db->selectOne("SELECT COUNT(*) as count
                                   FROM product_views_detailed v
                                   JOIN products p ON v.product_id = p.id
                                   WHERE p.brand_id = ? AND v.viewed_at >= ?",
                                   [$brand_id, $last_hour]);
    
    // Clicks in last hour
    $hourly_clicks = $db->selectOne("SELECT COUNT(*) as count
                                    FROM product_clicks_detailed c
                                    JOIN products p ON c.product_id = p.id
                                    WHERE p.brand_id = ? AND c.clicked_at >= ?",
                                    [$brand_id, $last_hour]);
    
    // Today's unique visitors
    $unique_today = $db->selectOne("SELECT COUNT(DISTINCT session_id) as count
                                   FROM product_views_detailed v
                                   JOIN products p ON v.product_id = p.id
                                   WHERE p.brand_id = ? AND DATE(v.viewed_at) = ?",
                                   [$brand_id, $today]);
    
    // Current active users (last 5 minutes)
    $active_users = $db->selectOne("SELECT COUNT(DISTINCT session_id) as count
                                   FROM product_views_detailed v
                                   JOIN products p ON v.product_id = p.id
                                   WHERE p.brand_id = ? AND v.viewed_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)",
                                   [$brand_id]);
    
    return [
        'hourly_views' => $hourly_views['count'] ?? 0,
        'hourly_clicks' => $hourly_clicks['count'] ?? 0,
        'unique_today' => $unique_today['count'] ?? 0,
        'active_users' => $active_users['count'] ?? 0
    ];
}

// =====================================================
// WISHLIST & FOLLOW FUNCTIONS (دوال المفضلة والمتابعة)
// =====================================================

// Toggle wishlist
function toggleWishlist($user_id, $product_id) {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?", 
                               [$user_id, $product_id]);
    
    if ($existing) {
        $db->delete("DELETE FROM wishlists WHERE id = ?", [$existing['id']]);
        return ['action' => 'removed', 'success' => true];
    } else {
        $db->insert("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)", 
                   [$user_id, $product_id]);
        return ['action' => 'added', 'success' => true];
    }
}

// Add to wishlist with notes
function addToWishlist($user_id, $product_id, $notes = '') {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM wishlists 
                                WHERE user_id = ? AND product_id = ?", 
                                [$user_id, $product_id]);
    
    if ($existing) {
        return ['success' => false, 'message' => 'Product already in wishlist'];
    }
    
    $db->insert("INSERT INTO wishlists (user_id, product_id, notes) VALUES (?, ?, ?)", 
               [$user_id, $product_id, $notes]);
    
    return ['success' => true, 'message' => 'Added to wishlist'];
}

// Remove from wishlist
function removeFromWishlist($user_id, $product_id) {
    global $db;
    
    $db->delete("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?", 
               [$user_id, $product_id]);
    
    return ['success' => true, 'message' => 'Removed from wishlist'];
}

// Get user wishlist
function getUserWishlist($user_id) {
    global $db;
    
    return $db->select("SELECT w.*, p.name, p.price, p.image, p.slug,
                       b.name as brand_name, b.id as brand_id
                       FROM wishlists w
                       JOIN products p ON w.product_id = p.id
                       JOIN brands b ON p.brand_id = b.id
                       WHERE w.user_id = ?
                       ORDER BY w.created_at DESC", 
                       [$user_id]);
}

// Follow brand
function followBrand($user_id, $brand_id) {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM brand_followers 
                                WHERE user_id = ? AND brand_id = ?", 
                                [$user_id, $brand_id]);
    
    if ($existing) {
        return ['success' => false, 'message' => 'Already following this brand'];
    }
    
    $db->insert("INSERT INTO brand_followers (user_id, brand_id) VALUES (?, ?)", 
               [$user_id, $brand_id]);
    
    // Update brand followers count
    $db->update("UPDATE brands SET followers_count = followers_count + 1 WHERE id = ?", 
               [$brand_id]);
    
    return ['success' => true, 'message' => 'Now following this brand'];
}

// Unfollow brand
function unfollowBrand($user_id, $brand_id) {
    global $db;
    
    $db->delete("DELETE FROM brand_followers WHERE user_id = ? AND brand_id = ?", 
               [$user_id, $brand_id]);
    
    // Update brand followers count
    $db->update("UPDATE brands SET followers_count = followers_count - 1 WHERE id = ?", 
               [$brand_id]);
    
    return ['success' => true, 'message' => 'Unfollowed brand'];
}

// Check if user follows brand
function isFollowingBrand($user_id, $brand_id) {
    global $db;
    
    $result = $db->selectOne("SELECT id FROM brand_followers 
                              WHERE user_id = ? AND brand_id = ?", 
                              [$user_id, $brand_id]);
    
    return !empty($result);
}

// =====================================================
// COMPARISON FUNCTIONS (دوال المقارنة)
// =====================================================

// Create or update comparison
function updateComparison($user_id, $product_ids) {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM product_comparisons WHERE user_id = ?", [$user_id]);
    
    if ($existing) {
        $db->update("UPDATE product_comparisons SET products = ?, updated_at = NOW() 
                    WHERE user_id = ?", 
                    [json_encode($product_ids), $user_id]);
        return $existing['id'];
    } else {
        return $db->insert("INSERT INTO product_comparisons (user_id, products) VALUES (?, ?)", 
                          [$user_id, json_encode($product_ids)]);
    }
}

// Get comparison products
function getComparisonProducts($user_id) {
    global $db;
    
    $comparison = $db->selectOne("SELECT products FROM product_comparisons WHERE user_id = ?", 
                                 [$user_id]);
    
    if (!$comparison) return [];
    
    $product_ids = json_decode($comparison['products'], true);
    if (empty($product_ids)) return [];
    
    $placeholders = implode(',', array_fill(0, count($product_ids), '?'));
    
    return $db->select("SELECT p.*, b.name as brand_name, b.logo as brand_logo
                       FROM products p
                       JOIN brands b ON p.brand_id = b.id
                       WHERE p.id IN ($placeholders)
                       ORDER BY FIELD(p.id, " . implode(',', $product_ids) . ")", 
                       $product_ids);
}

// =====================================================
// APPROVED BRANDS FUNCTIONS (دوال البراندات المعتمدة)
// =====================================================

// Get approved brands with filters
function getApprovedBrandsWithFilters($search = '', $category = '', $location = '', $sort = 'name', $verified = false, $featured = false, $limit = 12, $offset = 0) {
    global $db;
    
    $sql = "SELECT b.*, COUNT(p.id) as products_count 
            FROM brands b 
            LEFT JOIN products p ON b.id = p.brand_id 
            WHERE b.approval_status = 'approved'";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (b.name LIKE ? OR b.description LIKE ? OR b.category LIKE ? OR b.location LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($category)) {
        $sql .= " AND b.category = ?";
        $params[] = $category;
    }
    
    if (!empty($location)) {
        $sql .= " AND b.location = ?";
        $params[] = $location;
    }
    
    if ($verified) {
        $sql .= " AND b.is_verified = 1";
    }
    
    if ($featured) {
        $sql .= " AND b.is_featured = 1";
    }
    
    $sql .= " GROUP BY b.id";
    
    // Sorting
    switch($sort) {
        case 'newest':
            $sql .= " ORDER BY b.created_at DESC";
            break;
        case 'popular':
            $sql .= " ORDER BY b.total_views DESC";
            break;
        case 'products':
            $sql .= " ORDER BY products_count DESC";
            break;
        case 'rating':
            $sql .= " ORDER BY b.rating DESC, b.reviews_count DESC";
            break;
        case 'name':
        default:
            $sql .= " ORDER BY b.name ASC";
            break;
    }
    
    // Pagination
    $sql .= " LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    
    return $db->select($sql, $params);
}

// Get approved brands count with filters
function getApprovedBrandsCount($search = '', $category = '', $location = '', $verified = false, $featured = false) {
    global $db;
    
    $sql = "SELECT COUNT(DISTINCT b.id) as total 
            FROM brands b 
            WHERE b.approval_status = 'approved'";
    $params = [];
    
    if (!empty($search)) {
        $sql .= " AND (b.name LIKE ? OR b.description LIKE ? OR b.category LIKE ? OR b.location LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    if (!empty($category)) {
        $sql .= " AND b.category = ?";
        $params[] = $category;
    }
    
    if (!empty($location)) {
        $sql .= " AND b.location = ?";
        $params[] = $location;
    }
    
    if ($verified) {
        $sql .= " AND b.is_verified = 1";
    }
    
    if ($featured) {
        $sql .= " AND b.is_featured = 1";
    }
    
    $result = $db->selectOne($sql, $params);
    return $result['total'] ?? 0;
}

// Get categories from approved brands only
function getCategoriesFromApprovedBrands() {
    global $db;
    
    return $db->select("SELECT b.category, COUNT(*) as count 
                        FROM brands b 
                        WHERE b.approval_status = 'approved'
                        GROUP BY b.category 
                        ORDER BY count DESC");
}

// Get locations from approved brands only
function getLocationsFromApprovedBrands() {
    global $db;
    
    return $db->select("SELECT b.location, COUNT(*) as count 
                        FROM brands b 
                        WHERE b.approval_status = 'approved'
                        GROUP BY b.location 
                        ORDER BY location");
}

// Get featured brands count
function getFeaturedBrandsCount() {
    global $db;
    
    $result = $db->selectOne("SELECT COUNT(*) as count 
                              FROM brands 
                              WHERE approval_status = 'approved' AND is_featured = 1");
    return $result['count'] ?? 0;
}

// =====================================================
// BRAND REVIEWS FUNCTIONS (دوال تقييمات البراندات)
// =====================================================

// Add brand review
function addBrandReview($brand_id, $user_id, $data) {
    global $db;
    
    // Check if user already reviewed this brand
    $existing = $db->selectOne("SELECT id FROM brand_reviews 
                                WHERE brand_id = ? AND user_id = ?", 
                                [$brand_id, $user_id]);
    
    if ($existing) {
        return ['success' => false, 'message' => 'You already reviewed this brand'];
    }
    
    // Check if user has purchased from this brand
    $purchased = $db->selectOne("SELECT o.id FROM orders o 
                                 JOIN order_items oi ON o.id = oi.order_id
                                 JOIN products p ON oi.product_id = p.id
                                 WHERE o.user_id = ? AND p.brand_id = ? 
                                 AND o.status = 'delivered' 
                                 LIMIT 1", 
                                 [$user_id, $brand_id]);
    
    $sql = "INSERT INTO brand_reviews (
        brand_id, user_id, rating, title, review, 
        communication_rating, shipping_rating, quality_rating, 
        images, verified_purchase, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $images = !empty($data['images']) ? json_encode($data['images']) : null;
    $verified = $purchased ? 1 : 0;
    
    $review_id = $db->insert($sql, [
        $brand_id,
        $user_id,
        $data['rating'],
        $data['title'] ?? null,
        $data['review'] ?? null,
        $data['communication_rating'] ?? null,
        $data['shipping_rating'] ?? null,
        $data['quality_rating'] ?? null,
        $images,
        $verified,
        'pending'
    ]);
    
    if ($review_id) {
        // Update brand rating
        updateBrandRating($brand_id);
        
        return ['success' => true, 'review_id' => $review_id];
    }
    
    return ['success' => false, 'message' => 'Failed to add review'];
}

// Update brand rating based on reviews
function updateBrandRating($brand_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            AVG(rating) as avg_rating,
                            COUNT(*) as total_reviews,
                            AVG(communication_rating) as avg_communication,
                            AVG(shipping_rating) as avg_shipping,
                            AVG(quality_rating) as avg_quality
                            FROM brand_reviews 
                            WHERE brand_id = ? AND status = 'approved'", 
                            [$brand_id]);
    
    return $db->update("UPDATE brands 
                       SET rating = ?, 
                           reviews_count = ?,
                           communication_rating = ?,
                           shipping_rating = ?,
                           quality_rating = ?
                       WHERE id = ?", 
                       [
                           $stats['avg_rating'] ?? 0, 
                           $stats['total_reviews'] ?? 0,
                           $stats['avg_communication'] ?? 0,
                           $stats['avg_shipping'] ?? 0,
                           $stats['avg_quality'] ?? 0,
                           $brand_id
                       ]);
}

// Get brand reviews with pagination
function getBrandReviewsPaginated($brand_id, $page = 1, $limit = 10, $sort = 'recent') {
    global $db;
    
    $offset = ($page - 1) * $limit;
    
    $sql = "SELECT r.*, u.name as user_name, u.avatar as user_avatar
            FROM brand_reviews r
            JOIN users u ON r.user_id = u.id
            WHERE r.brand_id = ? AND r.status = 'approved'";
    
    switch($sort) {
        case 'highest':
            $sql .= " ORDER BY r.rating DESC, r.created_at DESC";
            break;
        case 'lowest':
            $sql .= " ORDER BY r.rating ASC, r.created_at DESC";
            break;
        case 'helpful':
            $sql .= " ORDER BY r.likes_count DESC, r.created_at DESC";
            break;
        case 'recent':
        default:
            $sql .= " ORDER BY r.created_at DESC";
            break;
    }
    
    $sql .= " LIMIT ? OFFSET ?";
    
    return $db->select($sql, [$brand_id, $limit, $offset]);
}

// Get brand review statistics
function getBrandReviewStats($brand_id) {
    global $db;
    
    $stats = $db->selectOne("SELECT 
                            COUNT(*) as total_reviews,
                            AVG(rating) as average_rating,
                            AVG(communication_rating) as avg_communication,
                            AVG(shipping_rating) as avg_shipping,
                            AVG(quality_rating) as avg_quality,
                            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
                            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
                            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
                            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
                            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
                            FROM brand_reviews 
                            WHERE brand_id = ? AND status = 'approved'", 
                            [$brand_id]);
    
    if (!$stats || !$stats['total_reviews']) {
        return [
            'total_reviews' => 0,
            'average_rating' => 0,
            'avg_communication' => 0,
            'avg_shipping' => 0,
            'avg_quality' => 0,
            'five_star' => 0,
            'four_star' => 0,
            'three_star' => 0,
            'two_star' => 0,
            'one_star' => 0,
            'five_percent' => 0,
            'four_percent' => 0,
            'three_percent' => 0,
            'two_percent' => 0,
            'one_percent' => 0
        ];
    }
    
    $total = $stats['total_reviews'] ?: 1;
    $stats['five_percent'] = round(($stats['five_star'] / $total) * 100);
    $stats['four_percent'] = round(($stats['four_star'] / $total) * 100);
    $stats['three_percent'] = round(($stats['three_star'] / $total) * 100);
    $stats['two_percent'] = round(($stats['two_star'] / $total) * 100);
    $stats['one_percent'] = round(($stats['one_star'] / $total) * 100);
    
    return $stats;
}

// Like brand review
function likeBrandReview($review_id, $user_id) {
    global $db;
    
    $existing = $db->selectOne("SELECT id FROM brand_review_likes 
                                WHERE review_id = ? AND user_id = ?", 
                                [$review_id, $user_id]);
    
    if ($existing) {
        $db->delete("DELETE FROM brand_review_likes WHERE id = ?", [$existing['id']]);
        $db->update("UPDATE brand_reviews SET likes_count = likes_count - 1 WHERE id = ?", [$review_id]);
        return ['action' => 'unliked'];
    } else {
        $db->insert("INSERT INTO brand_review_likes (review_id, user_id) VALUES (?, ?)", 
                   [$review_id, $user_id]);
        $db->update("UPDATE brand_reviews SET likes_count = likes_count + 1 WHERE id = ?", [$review_id]);
        return ['action' => 'liked'];
    }
}

// Check if user liked brand review
function userLikedBrandReview($review_id, $user_id) {
    global $db;
    
    $result = $db->selectOne("SELECT id FROM brand_review_likes 
                              WHERE review_id = ? AND user_id = ?", 
                              [$review_id, $user_id]);
    
    return !empty($result);
}

// =====================================================
// RECOMMENDATION FUNCTIONS (دوال التوصيات)
// =====================================================

// Get similar brands based on category, rating, and views
function getSimilarBrands($brand_id, $limit = 4) {
    global $db;
    
    // Get current brand
    $brand = getBrand($brand_id);
    if (!$brand) return [];
    
    // Find brands in same category with similar rating
    $similar = $db->select("SELECT b.*, 
                            COUNT(p.id) as products_count,
                            (SELECT COUNT(*) FROM brand_followers WHERE brand_id = b.id) as followers
                            FROM brands b
                            LEFT JOIN products p ON b.id = p.brand_id
                            WHERE b.category = ? 
                            AND b.id != ? 
                            AND b.approval_status = 'approved'
                            GROUP BY b.id
                            ORDER BY 
                                ABS(b.rating - ?) ASC,
                                b.total_views DESC,
                                b.followers_count DESC
                            LIMIT ?", 
                            [$brand['category'], $brand_id, $brand['rating'], $limit]);
    
    // If not enough similar brands, get popular brands in same category
    if (count($similar) < $limit) {
        $remaining = $limit - count($similar);
        $exclude_ids = array_merge([$brand_id], array_column($similar, 'id'));
        $placeholders = implode(',', array_fill(0, count($exclude_ids), '?'));
        
        $more = $db->select("SELECT b.*, COUNT(p.id) as products_count
                            FROM brands b
                            LEFT JOIN products p ON b.id = p.brand_id
                            WHERE b.category = ? 
                            AND b.id NOT IN ($placeholders)
                            AND b.approval_status = 'approved'
                            GROUP BY b.id
                            ORDER BY b.total_views DESC, b.rating DESC
                            LIMIT ?", 
                            array_merge([$brand['category']], $exclude_ids, [$remaining]));
        
        $similar = array_merge($similar, $more);
    }
    
    return $similar;
}

// Get personalized brand recommendations for user
function getPersonalizedBrandRecommendations($user_id, $limit = 6) {
    global $db;
    
    // Get user's followed brands categories
    $followed_categories = $db->select("SELECT DISTINCT b.category 
                                       FROM brand_followers bf
                                       JOIN brands b ON bf.brand_id = b.id
                                       WHERE bf.user_id = ?", 
                                       [$user_id]);
    
    // Get user's reviewed brands categories
    $reviewed_categories = $db->select("SELECT DISTINCT b.category 
                                       FROM brand_reviews br
                                       JOIN brands b ON br.brand_id = b.id
                                       WHERE br.user_id = ?", 
                                       [$user_id]);
    
    // Combine categories
    $categories = [];
    foreach ($followed_categories as $fc) {
        $categories[$fc['category']] = true;
    }
    foreach ($reviewed_categories as $rc) {
        $categories[$rc['category']] = true;
    }
    
    $category_list = array_keys($categories);
    
    if (empty($category_list)) {
        // If no user history, return popular brands
        return getPopularBrands($limit);
    }
    
    $placeholders = implode(',', array_fill(0, count($category_list), '?'));
    
    // Get brands in user's preferred categories that they don't follow or review
    $recommendations = $db->select("SELECT b.*, 
                                   COUNT(p.id) as products_count,
                                   (SELECT COUNT(*) FROM brand_followers WHERE brand_id = b.id) as followers
                                   FROM brands b
                                   LEFT JOIN products p ON b.id = p.brand_id
                                   WHERE b.category IN ($placeholders)
                                   AND b.id NOT IN (
                                       SELECT brand_id FROM brand_followers WHERE user_id = ?
                                       UNION
                                       SELECT brand_id FROM brand_reviews WHERE user_id = ?
                                   )
                                   AND b.approval_status = 'approved'
                                   GROUP BY b.id
                                   ORDER BY b.rating DESC, b.total_views DESC
                                   LIMIT ?", 
                                   array_merge($category_list, [$user_id, $user_id, $limit]));
    
    // If not enough recommendations, fill with popular brands
    if (count($recommendations) < $limit) {
        $remaining = $limit - count($recommendations);
        $popular = getPopularBrands($remaining);
        $recommendations = array_merge($recommendations, $popular);
    }
    
    return $recommendations;
}

// Get popular brands (based on views and followers)
function getPopularBrands($limit = 6) {
    global $db;
    
    return $db->select("SELECT b.*, COUNT(p.id) as products_count
                       FROM brands b
                       LEFT JOIN products p ON b.id = p.brand_id
                       WHERE b.approval_status = 'approved'
                       GROUP BY b.id
                       ORDER BY b.total_views DESC, b.followers_count DESC
                       LIMIT ?", 
                       [$limit]);
}

// Get trending brands (based on recent activity)
function getTrendingBrands($limit = 6) {
    global $db;
    
    $last_week = date('Y-m-d', strtotime('-7 days'));
    
    return $db->select("SELECT b.*, 
                       COUNT(DISTINCT pv.id) as recent_views,
                       COUNT(DISTINCT bf.id) as new_followers
                       FROM brands b
                       LEFT JOIN products p ON b.id = p.brand_id
                       LEFT JOIN product_views_detailed pv ON p.id = pv.product_id AND pv.viewed_at >= ?
                       LEFT JOIN brand_followers bf ON b.id = bf.brand_id AND bf.created_at >= ?
                       WHERE b.approval_status = 'approved'
                       GROUP BY b.id
                       ORDER BY recent_views DESC, new_followers DESC
                       LIMIT ?", 
                       [$last_week, $last_week, $limit]);
}

// Get brand recommendations based on viewed brand
function getBrandRecommendations($brand_id, $user_id = null, $limit = 4) {
    global $db;
    
    // Get current brand
    $brand = getBrand($brand_id);
    if (!$brand) return [];
    
    // Get similar brands by category
    $similar = getSimilarBrands($brand_id, $limit);
    
    // If user is logged in, add personalization
    if ($user_id) {
        // Get user's preferred brands
        $preferred = getPersonalizedBrandRecommendations($user_id, 2);
        
        // Merge and remove duplicates
        $all = array_merge($similar, $preferred);
        $unique = [];
        $seen = [];
        
        foreach ($all as $b) {
            if (!in_array($b['id'], $seen)) {
                $unique[] = $b;
                $seen[] = $b['id'];
            }
        }
        
        return array_slice($unique, 0, $limit);
    }
    
    return $similar;
}

// Get "Users also viewed" recommendations
function getAlsoViewedBrands($brand_id, $limit = 4) {
    global $db;
    
    // Find users who viewed this brand
    $users = $db->select("SELECT DISTINCT user_id 
                         FROM product_views_detailed pv
                         JOIN products p ON pv.product_id = p.id
                         WHERE p.brand_id = ? AND user_id IS NOT NULL
                         LIMIT 50", 
                         [$brand_id]);
    
    if (empty($users)) {
        return getSimilarBrands($brand_id, $limit);
    }
    
    $user_ids = array_column($users, 'user_id');
    $placeholders = implode(',', array_fill(0, count($user_ids), '?'));
    
    // Find other brands these users viewed
    $also_viewed = $db->select("SELECT b.*, 
                               COUNT(DISTINCT pv.user_id) as viewer_count
                               FROM brands b
                               JOIN products p ON b.id = p.brand_id
                               JOIN product_views_detailed pv ON p.id = pv.product_id
                               WHERE pv.user_id IN ($placeholders)
                               AND b.id != ?
                               AND b.approval_status = 'approved'
                               GROUP BY b.id
                               ORDER BY viewer_count DESC
                               LIMIT ?", 
                               array_merge($user_ids, [$brand_id, $limit]));
    
    return $also_viewed;
}
?>