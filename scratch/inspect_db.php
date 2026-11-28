<?php
require_once __DIR__ . '/../config/Database.php';
$db = Database::connect();

echo "=== USERS DATA ===\n";
$uRes = $db->query("SELECT id, fullname, mobile, email, role, status FROM users");
while ($u = $uRes->fetch_assoc()) {
    print_r($u);
}

echo "\n=== PRODUCT VARIANTS AND STOCKS ===\n";
$pvRes = $db->query("
    SELECT p.id as product_id, p.title, pv.id as variant_id, pv.sku, pv.price, pv.stock 
    FROM products p 
    LEFT JOIN product_variants pv ON pv.product_id = p.id
");
while ($pv = $pvRes->fetch_assoc()) {
    echo "P[{$pv['product_id']}] {$pv['title']} -> V[{$pv['variant_id']}] SKU:{$pv['sku']}, Stock:{$pv['stock']}, Price:{$pv['price']}\n";
}

echo "\n=== ORDERS TABLE COLUMNS ===\n";
$oRes = $db->query("DESCRIBE orders");
if ($oRes) {
    while ($r = $oRes->fetch_assoc()) {
        echo "{$r['Field']} - {$r['Type']}\n";
    }
} else {
    echo "orders table does not exist or error: " . $db->error . "\n";
}
