<?php
require_once __DIR__ . '/../config/Database.php';
$db = Database::connect();

$sql = "
    SELECT 
        p.id, p.title,
        COALESCE((SELECT SUM(stock) FROM product_variants WHERE product_id = p.id), 0) AS total_stock,
        (SELECT id FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS default_variant_id,
        (SELECT price FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS default_price,
        (SELECT discount_price FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS default_discount_price,
        (SELECT stock FROM product_variants WHERE product_id = p.id ORDER BY (stock > 0) DESC, id ASC LIMIT 1) AS default_stock
    FROM products p
";
$res = $db->query($sql);
while ($r = $res->fetch_assoc()) {
    echo "Product {$r['id']}: {$r['title']} | TotalStock: {$r['total_stock']} | DefaultVariant: {$r['default_variant_id']} (Stock: {$r['default_stock']}, Price: {$r['default_price']})\n";
}
