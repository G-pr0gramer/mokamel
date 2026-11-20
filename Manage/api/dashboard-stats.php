
<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../auth.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = Database::connect();

    $sql = "
        SELECT
            (SELECT COUNT(*) FROM users WHERE role = 'customer') AS total_users,
            (SELECT COUNT(*) FROM orders) AS total_orders,
            (SELECT COUNT(*) FROM orders WHERE payment_status = 'paid') AS paid_orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'pending') AS pending_orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'cancelled') AS cancelled_orders,
            (SELECT COUNT(*) FROM orders WHERE status = 'processing') AS processing_orders,
            (SELECT COALESCE(SUM(payable_amount), 0) FROM orders WHERE payment_status = 'paid') AS total_revenue,

            COUNT(*) AS total_products,

            COALESCE(SUM(CASE
                WHEN p.status = 1 THEN 1
                ELSE 0
            END), 0) AS active_products,

            COALESCE(SUM(CASE
                WHEN p.status = 0 THEN 1
                ELSE 0
            END), 0) AS inactive_products,

            COALESCE(SUM(v.total_stock), 0) AS total_stock,

            COALESCE(SUM(CASE
                WHEN COALESCE(v.total_stock, 0) = 0 THEN 1
                ELSE 0
            END), 0) AS out_of_stock_products

        FROM products p

        LEFT JOIN (
            SELECT
                product_id,
                SUM(CASE
                    WHEN status = 1 THEN stock
                    ELSE 0
                END) AS total_stock
            FROM product_variants
            GROUP BY product_id
        ) v ON v.product_id = p.id
    ";

    $result = $db->query($sql);

    if (!$result) {
        throw new Exception($db->error);
    }

    $stats = $result->fetch_assoc();

    // دریافت آخرین سفارش‌ها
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
        LIMIT 5
    ";
    $recentResult = $db->query($recentOrdersSql);
    $recentOrders = [];
    if ($recentResult) {
        while ($row = $recentResult->fetch_assoc()) {
            $recentOrders[] = $row;
        }
    }
    $stats['recent_orders'] = $recentOrders;

    echo json_encode([
        'success' => true,
        'data' => $stats
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'خطا در دریافت آمار داشبورد'
    ], JSON_UNESCAPED_UNICODE);
}
