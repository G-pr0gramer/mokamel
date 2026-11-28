<?php
require_once __DIR__ . '/../config/Database.php';
$db = Database::connect();

// Check if brand Cellucor exists or create it
$bRes = $db->query("SELECT id FROM brands WHERE slug = 'cellucor' LIMIT 1");
if ($bRes && $bRes->num_rows > 0) {
    $brandId = (int)$bRes->fetch_assoc()['id'];
} else {
    $db->query("INSERT INTO brands (title, slug, status, created_at, updated_at) VALUES ('سلکور (Cellucor)', 'cellucor', 1, NOW(), NOW())");
    $brandId = (int)$db->insert_id;
}

// Find category "قبل از تمرین و پمپ" (slug: pre-workout)
$cRes = $db->query("SELECT id FROM categories WHERE slug LIKE '%pump%' OR slug LIKE '%pre%' OR title LIKE '%پمپ%' LIMIT 1");
if ($cRes && $cRes->num_rows > 0) {
    $catId = (int)$cRes->fetch_assoc()['id'];
} else {
    $catId = 1; // fallback
}

// Check if product already exists
$pCheck = $db->query("SELECT id FROM products WHERE slug = 'cellucor-c4-original-390g' LIMIT 1");
if ($pCheck && $pCheck->num_rows > 0) {
    echo "Product already exists.\n";
    $pId = (int)$pCheck->fetch_assoc()['id'];
} else {
    $stmt = $db->prepare("
        INSERT INTO products (
            category_id, brand_id, title, slug, short_description, description, 
            status, view_count, created_at, updated_at
        ) VALUES (
            ?, ?, 'مکمل پمپ سی ۴ اورجینال سلکور ۳۹۰ گرم', 'cellucor-c4-original-390g',
            'مکمل قبل تمرین فوق‌العاده برای افزایش انرژی، تمرکز و پمپاژ خون عضلانی شدید در تمرینات سنگین.',
            'مکمل افسانه‌ای C4 سلکور یکی از پرفروش‌ترین مکمل‌های پمپ در جهان است. این محصول با فرمولاسیون پیشرفته حاوی بتا آلانین، کافئین و کراتین نیترات برای افزایش انرژی بی‌نظیر طراحی شده است.',
            1, 24, NOW(), NOW()
        )
    ");
    $stmt->bind_param("ii", $catId, $brandId);
    $stmt->execute();
    $pId = (int)$db->insert_id;
    echo "Created out-of-stock product ID: $pId\n";

    // Add out-of-stock variant (stock = 0)
    $vStmt = $db->prepare("
        INSERT INTO product_variants (
            product_id, sku, price, discount_price, stock, status, created_at, updated_at
        ) VALUES (?, 'C4-PUMP-FRUIT-390', 1650000.00, 0, 0, 1, NOW(), NOW())
    ");
    $vStmt->bind_param("i", $pId);
    $vStmt->execute();
    $vId = (int)$db->insert_id;

    // Add image
    $db->query("INSERT INTO product_images (product_id, image, is_primary, sort_order) VALUES ($pId, './images/products/1.png', 1, 1)");
    echo "Variant created with stock = 0.\n";
}
