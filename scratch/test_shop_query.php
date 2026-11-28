<?php
require_once __DIR__ . '/../config/Database.php';
$db = Database::connect();

$inStockOnly = true;
$whereConditions = ["p.status = 1"];
if ($inStockOnly) {
    $whereConditions[] = "EXISTS (SELECT 1 FROM product_variants pv_st WHERE pv_st.product_id = p.id AND pv_st.stock > 0)";
}
$whereSql = implode(" AND ", $whereConditions);

$sql = "
    SELECT 
        p.id, p.title, p.slug, p.view_count,
        c.title AS category_title, c.slug AS category_slug,
        b.title AS brand_title,
        COALESCE((SELECT SUM(stock) FROM product_variants WHERE product_id = p.id), 0) AS total_stock,
        (SELECT id FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS variant_id,
        (SELECT price FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS price,
        (SELECT discount_price FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS discount_price,
        (SELECT stock FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS stock
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN brands b ON b.id = p.brand_id
    WHERE $whereSql
    ORDER BY p.id DESC
";

$res = $db->query($sql);
echo "In-stock products count: " . $res->num_rows . "\n";
while ($r = $res->fetch_assoc()) {
    echo "ID: {$r['id']}, Title: {$r['title']}, TotalStock: {$r['total_stock']}, DefaultStock: {$r['stock']}, Price: {$r['price']}\n";
}
