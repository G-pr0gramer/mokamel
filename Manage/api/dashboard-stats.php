<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::connect();

    // 1. Overall Totals
    $stats = [
        'total_users' => 0,
        'total_orders' => 0,
        'paid_orders' => 0,
        'pending_orders' => 0,
        'cancelled_orders' => 0,
        'processing_orders' => 0,
        'total_revenue' => 0,
        'total_products' => 0,
        'active_products' => 0,
        'total_articles' => 0,
        'total_reviews' => 0,
    ];

    // Users
    $uRes = $db->query("SELECT COUNT(*) AS c FROM users");
    if ($uRes) $stats['total_users'] = (int)$uRes->fetch_assoc()['c'];

    // Orders counts & revenue
    $oRes = $db->query("
        SELECT 
            COUNT(*) AS total_orders,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END), 0) AS paid_orders,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_orders,
            COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) AS cancelled_orders,
            COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing_orders,
            COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN payable_amount ELSE 0 END), 0) AS total_revenue
        FROM orders
    ");
    if ($oRes && $oRow = $oRes->fetch_assoc()) {
        $stats['total_orders'] = (int)$oRow['total_orders'];
        $stats['paid_orders'] = (int)$oRow['paid_orders'];
        $stats['pending_orders'] = (int)$oRow['pending_orders'];
        $stats['cancelled_orders'] = (int)$oRow['cancelled_orders'];
        $stats['processing_orders'] = (int)$oRow['processing_orders'];
        $stats['total_revenue'] = (float)$oRow['total_revenue'];
    }

    // Products
    $pRes = $db->query("
        SELECT 
            COUNT(*) AS total_products,
            COALESCE(SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END), 0) AS active_products
        FROM products
    ");
    if ($pRes && $pRow = $pRes->fetch_assoc()) {
        $stats['total_products'] = (int)$pRow['total_products'];
        $stats['active_products'] = (int)$pRow['active_products'];
    }

    // Articles
    $aRes = $db->query("SELECT COUNT(*) AS c FROM articles");
    if ($aRes) $stats['total_articles'] = (int)$aRes->fetch_assoc()['c'];

    // Reviews
    $rRes = $db->query("SELECT COUNT(*) AS c FROM product_reviews");
    if ($rRes) $stats['total_reviews'] = (int)$rRes->fetch_assoc()['c'];

    // 2. Recent Orders
    $recentOrdersSql = "
        SELECT 
            id, 
            order_number, 
            receiver_name, 
            payable_amount, 
            status, 
            payment_status, 
            created_at 
        FROM orders 
        ORDER BY id DESC 
        LIMIT 6
    ";
    $recentResult = $db->query($recentOrdersSql);
    $recentOrders = [];
    if ($recentResult) {
        while ($row = $recentResult->fetch_assoc()) {
            $recentOrders[] = $row;
        }
    }
    $stats['recent_orders'] = $recentOrders;

    // 3. Top Products (real supplement products from DB)
    $topProductsSql = "
        SELECT 
            p.id, 
            p.title, 
            p.view_count, 
            COALESCE(pv.price, 0) AS price,
            COALESCE(pv.discount_price, 0) AS discount_price,
            (
                SELECT pi.image 
                FROM product_images pi 
                WHERE pi.product_id = p.id 
                ORDER BY pi.sort_order ASC, pi.id ASC 
                LIMIT 1
            ) AS image
        FROM products p
        LEFT JOIN (
            SELECT product_id, MIN(price) AS price, MIN(discount_price) AS discount_price
            FROM product_variants
            WHERE status = 1
            GROUP BY product_id
        ) pv ON pv.product_id = p.id
        WHERE p.status = 1
        ORDER BY p.view_count DESC, p.id DESC
        LIMIT 5
    ";
    $topProductsRes = $db->query($topProductsSql);
    $topProducts = [];
    if ($topProductsRes) {
        while ($pRow = $topProductsRes->fetch_assoc()) {
            $effectivePrice = ($pRow['discount_price'] > 0 && $pRow['discount_price'] < $pRow['price']) 
                ? (float)$pRow['discount_price'] 
                : (float)$pRow['price'];
            $topProducts[] = [
                'id' => (int)$pRow['id'],
                'title' => $pRow['title'],
                'views' => (int)$pRow['view_count'],
                'price' => number_format($effectivePrice) . ' تومان',
                'image' => $pRow['image'] ?? 'images/svg/shop.png'
            ];
        }
    }
    $stats['top_products'] = $topProducts;

    // 4. Latest Articles
    $articlesSql = "SELECT id, title, views, created_at FROM articles WHERE status = 1 ORDER BY id DESC LIMIT 4";
    $articlesRes = $db->query($articlesSql);
    $latestArticles = [];
    if ($articlesRes) {
        while ($aRow = $articlesRes->fetch_assoc()) {
            $latestArticles[] = [
                'id' => (int)$aRow['id'],
                'title' => $aRow['title'],
                'views' => (int)$aRow['views'],
                'created_at' => $aRow['created_at']
            ];
        }
    }
    $stats['latest_articles'] = $latestArticles;

    echo json_encode([
        'success' => true,
        'data' => $stats
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت آمار داشبورد: ' . $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
