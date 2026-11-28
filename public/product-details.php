<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/CartService.php';

$db = Database::connect();

$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$productSlug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

if ($productId <= 0 && empty($productSlug)) {
    header("Location: index.php");
    exit;
}

// Fetch product
$stmt = $db->prepare("SELECT p.*, c.title as category_title, c.slug as category_slug, b.title as brand_title, b.slug as brand_slug 
                      FROM products p 
                      LEFT JOIN categories c ON c.id = p.category_id 
                      LEFT JOIN brands b ON b.id = p.brand_id 
                      WHERE (p.id = ? OR p.slug = ?) AND p.status = 1 
                      LIMIT 1");
$stmt->bind_param("is", $productId, $productSlug);
$stmt->execute();
$productRes = $stmt->get_result();
$product = $productRes->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: index.php");
    exit;
}

$productId = (int)$product['id'];

// Increment view count
$db->query("UPDATE products SET view_count = view_count + 1 WHERE id = $productId");

// Fetch gallery images
$imgStmt = $db->prepare("SELECT image FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
$imgStmt->bind_param("i", $productId);
$imgStmt->execute();
$imgRes = $imgStmt->get_result();
$images = [];
while ($imgRow = $imgRes->fetch_assoc()) {
    $images[] = $imgRow['image'];
}
$imgStmt->close();
if (empty($images)) {
    $images[] = 'images/svg/shop.png';
}

// Fetch all variants
$varStmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY (stock IS NULL OR stock > 0) DESC, is_default DESC, id ASC");
$varStmt->bind_param("i", $productId);
$varStmt->execute();
$varRes = $varStmt->get_result();
$variants = $varRes->fetch_all(MYSQLI_ASSOC);
$varStmt->close();
$defaultVariant = $variants[0] ?? null;

// Fetch variant attributes
$variantAttributes = [];
if (!empty($variants)) {
    $varIds = array_map(function($v) { return (int)$v['id']; }, $variants);
    $varIdsList = implode(',', $varIds);
    $attrSql = "SELECT va.variant_id, a.id as attr_id, a.title as attr_title, av.id as attr_val_id, av.value as attr_value
                FROM variant_attributes va
                JOIN attribute_values av ON av.id = va.attribute_value_id
                JOIN attributes a ON a.id = av.attribute_id
                WHERE va.variant_id IN ($varIdsList)
                ORDER BY a.sort_order ASC, a.id ASC";
    $attrRes = $db->query($attrSql);
    if ($attrRes) {
        while ($aRow = $attrRes->fetch_assoc()) {
            $vid = (int)$aRow['variant_id'];
            if (!isset($variantAttributes[$vid])) {
                $variantAttributes[$vid] = [];
            }
            $variantAttributes[$vid][] = $aRow;
        }
    }
}

// Extract unique flavors and weights for specifications table
$allFlavors = [];
$allWeights = [];
foreach ($variantAttributes as $vid => $attrs) {
    foreach ($attrs as $a) {
        if (mb_strpos($a['attr_title'], 'طعم') !== false) {
            $allFlavors[$a['attr_value']] = true;
        } elseif (mb_strpos($a['attr_title'], 'وزن') !== false || mb_strpos($a['attr_title'], 'حجم') !== false) {
            $allWeights[$a['attr_value']] = true;
        }
    }
}
$flavorListStr = !empty($allFlavors) ? implode('، ', array_keys($allFlavors)) : 'طعم‌های متنوع و استاندارد';
$weightListStr = !empty($allWeights) ? implode('، ', array_keys($allWeights)) : 'بسته‌بندی اورجینال کارخانه‌ای';

// Related products in same category
$catId = (int)$product['category_id'];
$relatedSql = "SELECT p.id, p.title, p.slug, v.id as variant_id, v.price, v.discount_price,
                      (v.id IS NOT NULL AND (v.stock IS NULL OR v.stock > 0)) AS is_available,
                      (SELECT image FROM product_images WHERE product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) as primary_image,
                      (SELECT image FROM product_images WHERE product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1 OFFSET 1) as secondary_image
               FROM products p
               LEFT JOIN product_variants v ON v.id = (
                   SELECT pv.id
                   FROM product_variants pv
                   WHERE pv.product_id = p.id
                   ORDER BY (pv.stock IS NULL OR pv.stock > 0) DESC, pv.is_default DESC, pv.id ASC
                   LIMIT 1
               )
               WHERE p.category_id = $catId AND p.id != $productId AND p.status = 1
               ORDER BY p.id DESC LIMIT 4";
$relatedRes = $db->query($relatedSql);
$relatedProducts = [];
if ($relatedRes) {
    while ($rRow = $relatedRes->fetch_assoc()) {
        $rPrice = (float)$rRow['price'];
        $rDisc = (float)$rRow['discount_price'];
        $rRow['price_num'] = $rPrice;
        $rRow['has_discount'] = ($rDisc > 0 && $rDisc < $rPrice);
        $rRow['final_price_num'] = $rRow['has_discount'] ? $rDisc : $rPrice;
        $rRow['discount_percent'] = $rRow['has_discount'] ? round((($rPrice - $rDisc) / $rPrice) * 100) : 0;
        $rRow['img1'] = !empty($rRow['primary_image']) ? $rRow['primary_image'] : 'images/svg/shop.png';
        $rRow['img2'] = !empty($rRow['secondary_image']) ? $rRow['secondary_image'] : $rRow['img1'];
        $relatedProducts[] = $rRow;
    }
}

// Fetch approved reviews
$reviewsStmt = $db->prepare("SELECT user_name, rating, comment, created_at FROM product_reviews WHERE product_id = ? AND status = 1 ORDER BY id DESC LIMIT 20");
$reviewsStmt->bind_param("i", $productId);
$reviewsStmt->execute();
$reviewsRes = $reviewsStmt->get_result();
$productReviews = [];
while ($rev = $reviewsRes->fetch_assoc()) {
    $productReviews[] = $rev;
}
$reviewsStmt->close();

$productRating = (float)($product['rating'] ?? 5.0);
$productReviewsCount = (int)($product['reviews_count'] ?? count($productReviews));

// Active variant initial values
$activeVariantId = $defaultVariant ? (int)$defaultVariant['id'] : 0;
$activeAvailable = $defaultVariant && ($defaultVariant['stock'] === null || (int)$defaultVariant['stock'] > 0);
$activePrice = $activeAvailable ? (float)$defaultVariant['price'] : 0;
$activeDiscountPrice = $activeAvailable ? (float)$defaultVariant['discount_price'] : 0;
$activeHasDiscount = ($activeDiscountPrice > 0 && $activeDiscountPrice < $activePrice);
$activeFinalPrice = $activeHasDiscount ? $activeDiscountPrice : $activePrice;
$activeDiscountPercent = $activeHasDiscount ? round((($activePrice - $activeDiscountPrice) / $activePrice) * 100) : 0;
?>
<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/vite.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($product['title']) ?> | کارین شاپ</title>
    <link rel="stylesheet" href="./styles/app.css">
    <style>
        .product-gallery-photo {
            display: block;
            width: min(100%, 264px);
            height: 264px;
            object-fit: contain;
        }
    </style>
    <link rel="stylesheet" href="./swiper/swiper.css">
    <script type="text/javascript">
        if (
            localStorage.theme === "dark" ||
            (!("theme" in localStorage) &&
                window.matchMedia("(prefers-color-scheme: dark)").matches)
        ) {
            document.documentElement.classList.add("dark");
        } else {
            document.documentElement.classList.remove("dark");
        }
    </script>
</head>

<body>
    <!-- ALL ICONS -->
    <svg class="hidden">
        <symbol id="share" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
            <path fill-rule="evenodd" d="M15.75 4.5a3 3 0 1 1 .825 2.066l-8.421 4.679a3.002 3.002 0 0 1 0 1.51l8.421 4.679a3 3 0 1 1-.729 1.31l-8.421-4.678a3 3 0 1 1 0-4.132l8.421-4.679a3 3 0 0 1-.096-.755Z" clip-rule="evenodd" />
        </symbol>
        <symbol id="hand-up" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.633 10.25c.806 0 1.533-.446 2.031-1.08a9.041 9.041 0 0 1 2.861-2.4c.723-.384 1.35-.956 1.653-1.715a4.498 4.498 0 0 0 .322-1.672V2.75a.75.75 0 0 1 .75-.75 2.25 2.25 0 0 1 2.25 2.25c0 1.152-.26 2.243-.723 3.218-.266.558.107 1.282.725 1.282m0 0h3.126c1.026 0 1.945.694 2.054 1.715.045.422.068.85.068 1.285a11.95 11.95 0 0 1-2.649 7.521c-.388.482-.987.729-1.605.729H13.48c-.483 0-.964-.078-1.423-.23l-3.114-1.04a4.501 4.501 0 0 0-1.423-.23H5.904m10.598-9.75H14.25M5.904 18.5c.083.205.173.405.27.602.197.4-.078.898-.523.898h-.908c-.889 0-1.713-.518-1.972-1.368a12 12 0 0 1-.521-3.507c0-1.553.295-3.036.831-4.398C3.387 9.953 4.167 9.5 5 9.5h1.053c.472 0 .745.556.5.96a8.958 8.958 0 0 0-1.302 4.665c0 1.194.232 2.333.654 3.375Z" />
        </symbol>
        <symbol id="hand-down" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7.498 15.25H4.372c-1.026 0-1.945-.694-2.054-1.715a12.137 12.137 0 0 1-.068-1.285c0-2.848.992-5.464 2.649-7.521C5.287 4.247 5.886 4 6.504 4h4.016a4.5 4.5 0 0 1 1.423.23l3.114 1.04a4.5 4.5 0 0 0 1.423.23h1.294M7.498 15.25c.618 0 .991.724.725 1.282A7.471 7.471 0 0 0 7.5 19.75 2.25 2.25 0 0 0 9.75 22a.75.75 0 0 0 .75-.75v-.633c0-.573.11-1.14.322-1.672.304-.76.93-1.33 1.653-1.715a9.04 9.04 0 0 0 2.86-2.4c.498-.634 1.226-1.08 2.032-1.08h.384m-10.253 1.5H9.7m8.075-9.75c.01.05.027.1.05.148.593 1.2.925 2.55.925 3.977 0 1.487-.36 2.89-.999 4.125m.023-8.25c-.076-.365.183-.75.575-.75h.908c.889 0 1.713.518 1.972 1.368.339 1.11.521 2.287.521 3.507 0 1.553-.295 3.036-.831 4.398-.306.774-1.086 1.227-1.918 1.227h-1.053c-.472 0-.745-.556-.5-.96a8.95 8.95 0 0 0 .303-.54" />
        </symbol>
        <symbol id="arrow-path-rounded-square" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M19.5 12l3-3m-3 3-3-3m-12 3c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12l3 3m-3-3-3 3" />
        </symbol>
        <symbol id="check-badge" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
        </symbol>
        <symbol id="truke" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
        </symbol>
        <symbol id="calender-day" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
        </symbol>  
        <symbol id="chevron-left" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </symbol>
        <symbol id="star" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
        </symbol>
        <symbol id="rocket" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
        </symbol>
        <symbol id="plus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </symbol>
        <symbol id="minus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
        </symbol>
        <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
        </symbol>
        <symbol id="chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </symbol>
        <symbol id="x-mark" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </symbol>
        <symbol id="arrows-up-down" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
        </symbol>
        <symbol id="heart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </symbol>
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="info" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
        </symbol>
        <symbol id="shopping-cart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
        </symbol>
    </svg>

    <!-- Header -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container">
        <!-- Breadcrumb -->
        <nav class="flex mt-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-2 rtl:space-x-reverse">
                <li class="inline-flex items-center">
                    <a href="index.php" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <svg class="size-4 mb-0.5"><use href="#home" /></svg>
                        صفحه اصلی
                    </a>
                </li>
                <?php if (!empty($product['category_title'])): ?>
                <li class="inline-flex items-center">
                    <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                    </svg>
                    <a href="shop.php?category=<?= urlencode($product['category_slug']) ?>" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <?= htmlspecialchars($product['category_title']) ?>
                    </a>
                </li>
                <?php endif; ?>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <span class="ms-1 text-sm text-gray-500 md:ms-2 dark:text-gray-400"><?= htmlspecialchars($product['title']) ?></span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- PRODUCT DETAILS SECTION -->
        <section class="mt-5 flex flex-col lg:flex-row items-start gap-4 child:rounded-lg child:bg-white child:dark:bg-gray-800 child:shadow child:p-4">
            <!-- IMAGE & INFO BOX Container -->
            <div class="w-full lg:w-3/4">
                <div class="flex flex-col md:flex-row justify-start gap-x-8 xl:gap-x-2 items-start">
                    <!-- IMAGE SLIDER -->
                    <div class="w-2/4 hidden md:flex flex-col justify-center items-center gap-y-4">
                        <span class="open-sliderModal w-full flex justify-center">
                            <img src="./<?= htmlspecialchars($images[0]) ?>" id="main-product-img" class="product-gallery-photo cursor-pointer rounded-lg" alt="<?= htmlspecialchars($product['title']) ?>">
                        </span>
                        <div class="grid grid-cols-12 child:col-span-3 child:app-border gap-x-4 child:size-16 child:rounded-lg child:cursor-pointer">
                            <?php foreach ($images as $idx => $img): ?>
                            <div class="p-1 open-sliderModal thumbnail-click" data-img-src="./<?= htmlspecialchars($img) ?>">
                                <img src="./<?= htmlspecialchars($img) ?>" class="object-contain h-full w-full rounded-lg" alt="">
                            </div>
                            <?php endforeach; ?>
                        </div>                        
                    </div>

                    <!-- INFOS -->
                    <div class="w-full md:w-3/4 flex flex-col gap-y-7">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-x-2 font-DanaMedium text-sky-400">
                                <?php if (!empty($product['brand_title'])): ?>
                                <a href="shop.php?brand=<?= urlencode($product['brand_slug']) ?>" class="hover:underline"><?= htmlspecialchars($product['brand_title']) ?></a>
                                <?php endif; ?>
                                <?php if (!empty($product['brand_title']) && !empty($product['category_title'])): ?>/<?php endif; ?>
                                <?php if (!empty($product['category_title'])): ?>
                                <a href="shop.php?category=<?= urlencode($product['category_slug']) ?>" class="hover:underline"><?= htmlspecialchars($product['category_title']) ?></a>
                                <?php endif; ?>
                            </div>
                            <div class="hidden md:flex items-center gap-x-2">
                                <div class="tooltip">
                                    <button class="rounded-full p-1.5 app-border app-hover">
                                        <svg class="size-4 md:size-5"><use href="#share"></use></svg>
                                    </button>
                                    <div class="tooltiptext">اشتراک‌گذاری</div>
                                </div>
                                <div class="tooltip">
                                    <button class="rounded-full p-1.5 app-border app-hover">
                                        <svg class="size-4 md:size-5"><use href="#heart"></use></svg>
                                    </button>
                                    <div class="tooltiptext">علاقه‌مندی</div>
                                </div>
                            </div>
                        </div>

                        <!-- MOBILE SLIDER -->
                        <div class="flex md:hidden">
                            <div class="swiper MobileProductSlider w-full">
                                <div class="swiper-wrapper w-full child:w-full child:overflow-hidden child:rounded-lg">
                                    <?php foreach ($images as $img): ?>
                                    <div class="swiper-slide flex justify-center">
                                        <img src="./<?= htmlspecialchars($img) ?>" class="product-gallery-photo" alt="">
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="swiper-pagination MobileProductSlider-pagination"></div>
                            </div>
                        </div>
                       
                        <div class="flex flex-col gap-y-3">
                            <h1 class="text-xl font-DanaDemiBold text-gray-800 dark:text-gray-100">
                                <?= htmlspecialchars($product['title']) ?>
                            </h1>
                            <?php if (!empty($product['short_description'])): ?>
                            <p class="text-sm text-gray-500 dark:text-gray-400 leading-6">
                                <?= htmlspecialchars($product['short_description']) ?>
                            </p>
                            <?php endif; ?>
                            <div class="flex items-center gap-x-2">
                                <span class="flex items-center gap-x-1 text-sm text-gray-600 dark:text-gray-300">
                                    <svg class="text-yellow-400 fill-yellow-400 mb-0.5" style="width: 16px; height: 16px; min-width: 16px; min-height: 16px;"><use href="#star"></use></svg>
                                    <span class="font-DanaDemiBold" id="header-rating-val"><?= number_format($productRating, 1) ?></span>
                                    <span class="text-gray-400 font-Dana">(<span id="header-reviews-count"><?= $productReviewsCount ?></span> نظر)</span>
                                </span>
                                <span class="h-6 bg-slate-100 text-gray-500 dark:bg-slate-700 dark:text-gray-300 flex items-center justify-center rounded-full px-2 text-xs font-DanaMedium">
                                    کد کالا: <?= htmlspecialchars($defaultVariant['sku'] ?? 'MK-' . $productId) ?>
                                </span>
                            </div>
                        </div>

                        <!-- VARIANTS (Flavors / Sizes / Weights) -->
                        <?php if (!empty($variants)): ?>
                        <div class="flex flex-col gap-y-3">
                            <h3 class="font-DanaDemiBold text-base text-gray-800 dark:text-gray-200">
                                انتخاب تنوع (طعم / وزن) :
                            </h3>
                            <div class="flex flex-wrap gap-2" id="variant-buttons-container">
                                <?php foreach ($variants as $idx => $vr): 
                                    $vAttrs = isset($variantAttributes[$vr['id']]) ? $variantAttributes[$vr['id']] : [];
                                    $attrLabel = [];
                                    foreach ($vAttrs as $va) {
                                        $attrLabel[] = $va['attr_value'];
                                    }
                                    $label = !empty($attrLabel) ? implode(' - ', $attrLabel) : 'تنوع ' . ($idx + 1);
                                    $vAvailable = $vr['stock'] === null || (int)$vr['stock'] > 0;
                                    $vPrice = $vAvailable ? (float)$vr['price'] : 0;
                                    $vDisc = $vAvailable ? (float)$vr['discount_price'] : 0;
                                    $vHasDisc = ($vDisc > 0 && $vDisc < $vPrice);
                                    $vFinal = $vHasDisc ? $vDisc : $vPrice;
                                    $isSelected = ($vr['id'] == $activeVariantId);
                                ?>
                                <button type="button" 
                                        class="variant-btn border px-3 py-1.5 rounded-lg text-sm font-DanaMedium transition-all duration-200 <?= $isSelected ? 'border-blue-500 bg-blue-50 text-blue-600 dark:bg-blue-700 dark:border-blue-500 dark:text-white font-DanaDemiBold ring-2 ring-blue-400' : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:border-blue-400' ?>"
                                        data-variant-id="<?= $vr['id'] ?>"
                                        data-price="<?= $vPrice ?>"
                                        data-discount-price="<?= $vDisc ?>"
                                        data-final-price="<?= $vFinal ?>"
                                        data-has-discount="<?= $vHasDisc ? '1' : '0' ?>"
                                        data-available="<?= $vAvailable ? '1' : '0' ?>"
                                        data-sku="<?= htmlspecialchars($vr['sku']) ?>">
                                    <?= htmlspecialchars($label) ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Features Box -->
                        <div class="w-full flex flex-col gap-y-3 mt-2">
                            <h3 class="font-DanaDemiBold text-base text-gray-800 dark:text-gray-200">ویژگی‌های اصلی محصول</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">برند سازنده:</span>
                                    <span class="text-xs sm:text-sm font-DanaDemiBold text-gray-800 dark:text-gray-200"><?= htmlspecialchars($product['brand_title'] ?? 'اورجینال') ?></span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">دسته‌بندی:</span>
                                    <span class="text-xs sm:text-sm font-DanaDemiBold text-gray-800 dark:text-gray-200"><?= htmlspecialchars($product['category_title'] ?? 'مکمل ورزشی') ?></span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">تضمین اصالت:</span>
                                    <span class="text-xs sm:text-sm font-DanaDemiBold text-blue-600 dark:text-blue-400">۱۰۰٪ اصل با برچسب سلامت</span>
                                </div>
                                <div class="flex items-center justify-between p-3 rounded-xl bg-gray-100 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                                    <span class="text-xs text-gray-500 dark:text-gray-400">وضعیت انبار:</span>
                                    <span class="text-xs sm:text-sm font-DanaDemiBold <?= $activeAvailable ? 'text-green-500' : 'text-red-500 dark:text-red-400' ?>" id="stock-status-text">
                                        <?= $activeAvailable ? 'موجود' : 'ناموجود' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Guarantee badges -->
                <div class="mt-8 grid grid-cols-12 gap-3 child:col-span-6 xl:child:col-span-3 text-gray-600 dark:text-gray-300">
                    <div class="flex items-center gap-x-2 py-2 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm">
                        <svg class="w-5 h-5 text-blue-500 flex-shrink-0"><use href="#arrow-path-rounded-square"></use></svg>
                        <span class="line-clamp-1">ضمانت بازگشت کالا</span>
                    </div>
                    <div class="flex items-center gap-x-2 py-2 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm">
                        <svg class="w-5 h-5 text-blue-500 flex-shrink-0"><use href="#check-badge"></use></svg>
                        <span class="line-clamp-1">تضمین ۱۰۰٪ اصالت</span>
                    </div>
                    <div class="flex items-center gap-x-2 py-2 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm">
                        <svg class="w-5 h-5 text-blue-500 flex-shrink-0"><use href="#calender-day"></use></svg>
                        <span class="line-clamp-1">تاریخ انقضای معتبر</span>
                    </div>
                    <div class="flex items-center gap-x-2 py-2 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm">
                        <svg class="w-5 h-5 text-blue-500 flex-shrink-0"><use href="#truke"></use></svg>
                        <span class="line-clamp-1">ارسال سریع به کل کشور</span>
                    </div>
                </div>
            </div>

            <!-- PRICE & ADD TO CART BOX -->
            <div class="w-full lg:w-1/4 lg:sticky top-5 flex flex-col gap-y-6">
                <p id="purchase-unavailable" role="status" class="font-DanaDemiBold text-lg text-red-500 dark:text-red-400<?= $activeAvailable ? ' hidden' : '' ?>">ناموجود</p>
                <div id="product-purchase-controls" class="flex flex-col gap-y-6<?= !$activeAvailable ? ' hidden' : '' ?>">
                    <!-- PRICE -->
                    <div class="flex flex-col gap-y-1">
                        <div id="price-discount-wrapper" class="<?= $activeHasDiscount ? 'flex' : 'hidden' ?> items-center gap-x-2">
                            <del id="display-raw-price" class="text-gray-400 text-sm"><?= number_format($activePrice) ?> تومان</del>
                            <span id="display-discount-badge" class="bg-red-500 text-white text-xs px-2 py-1 rounded-full font-DanaMedium"><?= $activeDiscountPercent ?>% تخفیف</span>
                        </div>
                        <div class="flex items-center gap-x-1">
                            <p class="text-2xl font-DanaDemiBold text-blue-600 dark:text-blue-400" id="display-final-price"><?= number_format($activeFinalPrice) ?></p>
                            <p class="text-sm font-DanaMedium text-gray-500 dark:text-gray-400">تومان</p>
                        </div>
                    </div>

                    <!-- Quantity input -->
                    <div class="w-full flex items-center justify-between rounded-lg border border-gray-200 dark:border-gray-700 py-2 px-3">
                        <button type="button" id="qty-plus-btn" class="w-6 h-6 flex-center text-green-600 hover:scale-110">
                            <svg class="w-5 h-5"><use href="#plus"></use></svg>
                        </button>
                        <input type="number" id="detail-qty-input" min="1" value="1"
                               class="w-12 text-center text-lg bg-transparent font-DanaMedium focus:outline-none">
                        <button type="button" id="qty-minus-btn" class="w-6 h-6 flex-center text-red-500 hover:scale-110">
                            <svg class="w-5 h-5"><use href="#minus"></use></svg>
                        </button>
                    </div>

                    <!-- Total purchase calculation -->
                    <div class="w-full flex items-center gap-x-1 justify-between dark:bg-gray-900 dark:text-gray-300 bg-gray-100 rounded-lg py-2 px-3 font-DanaMedium text-sm">
                        <p>مجموع خرید :</p>
                        <p id="display-subtotal-price" class="text-blue-500 dark:text-blue-400 font-DanaDemiBold"><?= number_format($activeFinalPrice) ?> تومان</p>
                    </div>

                    <!-- Add to cart button -->
                    <input type="hidden" id="selected-variant-id" value="<?= $activeVariantId ?>">
                    <button type="button" id="main-add-to-cart-btn"
                            class="w-full flex items-center gap-x-2 justify-center bg-blue-600 hover:bg-blue-700 text-white font-DanaMedium transition-all rounded-lg shadow py-3"
                            <?= !$activeAvailable ? 'disabled' : '' ?>>
                        <span>افزودن به سبد خرید</span>
                        <svg class="w-5 h-5"><use href="#shopping-bag"></use></svg>
                    </button>

                    <div class="text-xs text-gray-400 flex items-center gap-x-1 leading-5">
                        <svg class="w-4 h-4 flex-shrink-0"><use href="#info"></use></svg>
                        <p>ارسال فوری با بسته‌بندی ایمن و تضمین اصالت مکمل.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- RELATED PRODUCTS -->
        <?php if (!empty($relatedProducts)): ?>
        <section class="mx-4 mt-10 lg:mt-20">
            <div class="flex flex-col gap-y-4 xs:flex-row items-center justify-between w-full">
                <div class="flex items-center gap-x-2 sm:gap-x-4">
                    <span class="size-12 hidden xs:flex rounded-lg bg-white shadow-lg dark:bg-gray-800 flex-center">
                        <svg class="size-7 text-gray-700 dark:text-gray-100"><use href="#shopping-bag"></use></svg>
                    </span>
                    <div class="space-y-1">
                        <h3 class="text-xl md:text-2xl font-MorabbaMedium text-gray-800 dark:text-gray-50">محصولات <span class="text-blue-600 dark:text-blue-500">مرتبط</span></h3>
                        <p class="text-sm text-gray-500 dark:text-gray-300">سایر مکمل‌های این دسته‌بندی</p>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 xxs:grid-cols-2 xs:grid-cols-2 sm:grid-cols-2 xl:grid-cols-3 gap-4 mt-6">
                <?php foreach ($relatedProducts as $rel): ?>
                <div class="product-card group bg-white dark:bg-gray-800 rounded-xl shadow p-4 flex flex-col justify-between">
                    <div>
                        <a href="product-details.php?id=<?= $rel['id'] ?>" class="block h-52 flex-center">
                            <img src="./<?= htmlspecialchars($rel['img1']) ?>" class="object-contain h-full" alt="<?= htmlspecialchars($rel['title']) ?>">
                        </a>
                        <h4 class="mt-4 font-DanaMedium text-sm line-clamp-2">
                            <a href="product-details.php?id=<?= $rel['id'] ?>" class="hover:text-blue-600"><?= htmlspecialchars($rel['title']) ?></a>
                        </h4>
                    </div>
                    <div class="mt-4 pt-2 border-t border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <?php if ($rel['is_available']): ?>
                        <div>
                            <?php if ($rel['has_discount']): ?>
                            <del class="text-xs text-gray-400 font-Dana"><?= number_format($rel['price_num']) ?></del>
                            <?php endif; ?>
                            <p class="font-DanaDemiBold text-base text-blue-600 dark:text-blue-400"><?= number_format($rel['final_price_num']) ?> <span class="text-xs font-Dana">تومان</span></p>
                        </div>
                        <a href="product-details.php?id=<?= $rel['id'] ?>" class="p-2 rounded-lg bg-blue-50 dark:bg-gray-700 text-blue-600 hover:bg-blue-600 hover:text-white transition-all">
                            <svg class="size-5"><use href="#shopping-cart"></use></svg>
                        </a>
                        <?php else: ?>
                        <strong class="text-red-500 dark:text-red-400 font-DanaDemiBold text-sm">ناموجود</strong>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- PRODUCT DESCRIPTION & TABS -->
        <section class="relative mt-10 flex flex-col items-start gap-4 rounded-lg bg-white dark:bg-gray-800 shadow p-4">
            <div class="w-full py-3 flex items-center gap-x-6 child:font-DanaMedium tab-buttons z-10 border-b border-gray-200 dark:border-gray-700">
                <button class="tab-btn text-blue-500" data-target="tab1">معرفی محصول</button>
                <button class="tab-btn text-gray-500 dark:text-gray-300" data-target="tab2">مشخصات فنی</button>
                <button class="tab-btn text-gray-500 dark:text-gray-300" data-target="tab3">نظرات و امتیازات (<span id="tab-reviews-badge"><?= $productReviewsCount ?></span>)</button>
            </div>
            <div class="tab-content tab1 block w-full">
                <h2 class="font-DanaDemiBold border-b-2 border-blue-500 w-fit p-1 text-lg mb-4 text-gray-800 dark:text-gray-100">معرفی و نقد و بررسی</h2>
                <div class="leading-8 text-gray-700 dark:text-gray-300 space-y-4">
                    <p><?= nl2br(htmlspecialchars($product['description'] ?? 'توضیحات این محصول به زودی تکمیل خواهد شد.')) ?></p>
                </div>
            </div>
            <div class="tab-content tab2 hidden w-full">
                <div class="flex items-center gap-x-2 border-b-2 border-blue-500 w-fit pb-1 mb-6">
                    <svg class="size-6 text-blue-500"><use href="#squares"></use></svg>
                    <h2 class="font-DanaDemiBold text-lg text-gray-800 dark:text-gray-100">مشخصات فنی و تخصصی مکمل</h2>
                </div>
                
                <div class="w-full rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden divide-y divide-gray-200 dark:divide-gray-700">
                    <!-- Row: Brand -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            برند سازنده
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-DanaMedium text-gray-800 dark:text-gray-200 flex items-center">
                            <?= htmlspecialchars($product['brand_title'] ?? 'اورجینال') ?>
                        </div>
                    </div>

                    <!-- Row: Category -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            دسته‌بندی تخصصی
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            <?= htmlspecialchars($product['category_title'] ?? 'مکمل ورزشی') ?>
                        </div>
                    </div>

                    <!-- Row: SKU -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            شناسه محصول (SKU)
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center" id="spec-table-sku">
                            <?= htmlspecialchars($defaultVariant['sku'] ?? 'N/A') ?>
                        </div>
                    </div>

                    <!-- Row: Flavors -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            طعم‌های عرضه شده
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            <?= htmlspecialchars($flavorListStr) ?>
                        </div>
                    </div>

                    <!-- Row: Weights -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            وزن و حجم بسته‌بندی
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            <?= htmlspecialchars($weightListStr) ?>
                        </div>
                    </div>

                    <!-- Row: Form -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            فرم و بافت محصول
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            پودر با حلالیت آنی (Instantized) و جذب بهینه عضلانی
                        </div>
                    </div>

                    <!-- Row: Target -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            گروه هدف مصرف‌کننده
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            ورزشکاران، بدنسازان و تمامی علاقه‌مندان به تناسب اندام
                        </div>
                    </div>

                    <!-- Row: Usage -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            نحوه پیشنهادی مصرف
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            یک اسکوپ بعد از تمرین یا صبح ناشتا همراه با ۲۵۰ تا ۳۰۰ میلی‌لیتر آب یا شیر
                        </div>
                    </div>

                    <!-- Row: Authenticity -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            اصالت و گواهی سلامت
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-green-500 flex items-center gap-x-1.5">
                            <svg class="size-4 flex-shrink-0"><use href="#check-badge"></use></svg>
                            دارای لیبل اصالت کالا، استعلام سامانه TTAC و ضمانت ۱۰۰٪ بازگشت
                        </div>
                    </div>

                    <!-- Row: Storage -->
                    <div class="grid grid-cols-12">
                        <div class="col-span-4 p-3 bg-gray-100 dark:bg-gray-900 text-xs sm:text-sm font-DanaMedium text-gray-600 dark:text-gray-400 flex items-center">
                            شرایط نگهداری
                        </div>
                        <div class="col-span-8 p-3 bg-white dark:bg-gray-800 text-xs sm:text-sm font-Dana text-gray-800 dark:text-gray-200 flex items-center">
                            در جای خشک و خنک (کمتر از ۲۵ درجه سانتی‌گراد) و دور از تابش مستقیم آفتاب
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: REVIEWS & RATINGS -->
            <div class="tab-content tab3 hidden w-full">
                <div class="flex items-center gap-x-2 border-b-2 border-blue-500 w-fit pb-1 mb-6">
                    <svg class="text-yellow-400 fill-yellow-400" style="width: 22px; height: 22px;"><use href="#star"></use></svg>
                    <h2 class="font-DanaDemiBold text-lg text-gray-800 dark:text-gray-100">امتیاز و دیدگاه‌های کاربران</h2>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 w-full">
                    <!-- Rating Summary & Submission Box -->
                    <div class="lg:col-span-5 flex flex-col gap-y-4">
                        <!-- Rating Stats -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 flex items-center justify-between">
                            <div>
                                <span class="text-3xl font-DanaBold text-gray-800 dark:text-gray-100" id="reviews-avg-rating"><?= number_format($productRating, 1) ?></span>
                                <span class="text-sm text-gray-400 font-Dana">از ۵</span>
                                <p class="text-xs text-gray-400 font-Dana mt-1">بر اساس <span id="reviews-total-count"><?= $productReviewsCount ?></span> نظر ثبت‌شده</p>
                            </div>
                            <div class="flex items-center gap-x-1 text-yellow-400">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <svg class="<?= $s <= round($productRating) ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300 dark:text-gray-600' ?>" style="width: 20px; height: 20px;"><use href="#star"></use></svg>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <!-- Add Review Form -->
                        <div class="p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
                            <h3 class="font-DanaDemiBold text-base text-gray-800 dark:text-gray-200 mb-3">ثبت دیدگاه و امتیاز شما</h3>
                            
                            <form id="product-review-form" class="space-y-3">
                                <input type="hidden" name="product_id" value="<?= $productId ?>">

                                <!-- Star rating selector -->
                                <div>
                                    <label class="block text-xs font-DanaMedium text-gray-600 dark:text-gray-400 mb-1.5">امتیاز شما به این مکمل :</label>
                                    <div class="flex items-center gap-x-2" id="star-rating-picker" dir="ltr">
                                        <input type="hidden" name="rating" id="selected-rating-val" value="5">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <button type="button" class="star-picker-btn text-yellow-400 transition-transform hover:scale-125 focus:outline-none" data-rating="<?= $i ?>">
                                                <svg class="w-6 h-6 fill-yellow-400 text-yellow-400" style="width: 24px; height: 24px;"><use href="#star"></use></svg>
                                            </button>
                                        <?php endfor; ?>
                                        <span class="text-xs font-DanaMedium text-gray-500 dark:text-gray-300 ml-2" id="star-rating-text">۵ ستاره (عالی)</span>
                                    </div>
                                </div>

                                <!-- User Name -->
                                <div>
                                    <label class="block text-xs font-DanaMedium text-gray-600 dark:text-gray-400 mb-1">نام شما :</label>
                                    <input type="text" name="user_name" required 
                                           value="<?= htmlspecialchars($_SESSION['user']['fullname'] ?? ($_SESSION['admin_name'] ?? '')) ?>" 
                                           placeholder="نام و نام خانوادگی"
                                           class="w-full px-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-gray-100 font-Dana focus:outline-none focus:border-blue-500">
                                </div>

                                <!-- Comment -->
                                <div>
                                    <label class="block text-xs font-DanaMedium text-gray-600 dark:text-gray-400 mb-1">نظر یا تجربه مصرف :</label>
                                    <textarea name="comment" rows="3" required placeholder="تجربه خود را از کیفیت، طعم یا اثربخشی این مکمل بنویسید..."
                                              class="w-full px-3 py-2 text-sm rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-gray-100 font-Dana focus:outline-none focus:border-blue-500"></textarea>
                                </div>

                                <button type="submit" id="submit-review-btn" class="w-full py-2.5 px-4 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-DanaMedium text-sm transition-all shadow">
                                    ثبت امتیاز و دیدگاه
                                </button>
                                <div id="review-msg" class="hidden text-xs font-DanaMedium p-2 rounded-lg text-center"></div>
                            </form>
                        </div>
                    </div>

                    <!-- Reviews List -->
                    <div class="lg:col-span-7 flex flex-col gap-y-3" id="reviews-list-container">
                        <?php if (empty($productReviews)): ?>
                            <div class="text-center py-10 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl" id="no-reviews-box">
                                <p class="text-sm font-DanaMedium text-gray-500 dark:text-gray-400">هنوز دیدگاهی برای این مکمل ثبت نشده است.</p>
                                <p class="text-xs text-gray-400 mt-1">اولین نفری باشید که تجربه خود را با دیگران به اشتراک می‌گذارد!</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($productReviews as $rev): ?>
                                <div class="p-3.5 rounded-xl border border-gray-100 dark:border-gray-700/80 bg-gray-50 dark:bg-gray-900 flex flex-col gap-y-2">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-x-2">
                                            <div class="w-7 h-7 rounded-full bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-DanaDemiBold text-xs">
                                                <?= mb_substr($rev['user_name'], 0, 1) ?>
                                            </div>
                                            <span class="font-DanaMedium text-sm text-gray-800 dark:text-gray-100"><?= htmlspecialchars($rev['user_name']) ?></span>
                                        </div>
                                        <div class="flex items-center gap-x-0.5 text-yellow-400" dir="ltr">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <svg class="<?= $s <= (int)$rev['rating'] ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300 dark:text-gray-600' ?>" style="width: 14px; height: 14px;"><use href="#star"></use></svg>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 font-Dana leading-6">
                                        <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                    </p>
                                    <span class="text-[11px] text-gray-400 font-Dana text-left">
                                        <?= date('Y/m/d', strtotime($rev['created_at'])) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./swiper/swiper.js"></script>
    <script src="./scripts/app.js"></script>
    <script src="./scripts/productDetails.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const variantButtons = document.querySelectorAll('.variant-btn');
        const priceWrapper = document.getElementById('price-discount-wrapper');
        const rawPriceEl = document.getElementById('display-raw-price');
        const discountBadgeEl = document.getElementById('display-discount-badge');
        const finalPriceEl = document.getElementById('display-final-price');
        const subtotalEl = document.getElementById('display-subtotal-price');
        const stockStatusEl = document.getElementById('stock-status-text');
        const purchaseControls = document.getElementById('product-purchase-controls');
        const purchaseUnavailable = document.getElementById('purchase-unavailable');
        const selectedVariantInput = document.getElementById('selected-variant-id');
        const qtyInput = document.getElementById('detail-qty-input');
        const plusBtn = document.getElementById('qty-plus-btn');
        const minusBtn = document.getElementById('qty-minus-btn');
        const addToCartBtn = document.getElementById('main-add-to-cart-btn');

        let currentFinalPrice = <?= (float)$activeFinalPrice ?>;
        let currentAvailable = <?= $activeAvailable ? 'true' : 'false' ?>;

        function updateCalculatedTotal() {
            const qty = parseInt(qtyInput.value) || 1;
            const subtotal = currentFinalPrice * qty;
            if (subtotalEl) {
                subtotalEl.textContent = subtotal.toLocaleString() + ' تومان';
            }
        }

        // Variant selection
        variantButtons.forEach(btn => {
            btn.addEventListener('click', function() {
                variantButtons.forEach(b => {
                    b.classList.remove('border-blue-500', 'bg-blue-50', 'text-blue-600', 'dark:bg-blue-700', 'dark:border-blue-500', 'dark:text-white', 'font-DanaDemiBold', 'ring-2', 'ring-blue-400');
                    b.classList.add('border-gray-200', 'dark:border-gray-700', 'bg-white', 'dark:bg-gray-800', 'text-gray-700', 'dark:text-gray-300');
                });
                this.classList.remove('border-gray-200', 'dark:border-gray-700', 'bg-white', 'dark:bg-gray-800', 'text-gray-700', 'dark:text-gray-300');
                this.classList.add('border-blue-500', 'bg-blue-50', 'text-blue-600', 'dark:bg-blue-700', 'dark:border-blue-500', 'dark:text-white', 'font-DanaDemiBold', 'ring-2', 'ring-blue-400');

                const vId = this.getAttribute('data-variant-id');
                const price = parseFloat(this.getAttribute('data-price')) || 0;
                const finalPrice = parseFloat(this.getAttribute('data-final-price')) || price;
                const hasDisc = this.getAttribute('data-has-discount') === '1';
                const available = this.dataset.available === '1';

                selectedVariantInput.value = vId;
                currentFinalPrice = finalPrice;
                currentAvailable = available;

                const specSkuEl = document.getElementById('spec-table-sku');
                if (specSkuEl) specSkuEl.textContent = this.getAttribute('data-sku') || 'N/A';

                if (hasDisc) {
                    const discPrice = parseFloat(this.getAttribute('data-discount-price')) || 0;
                    const pct = Math.round(((price - discPrice) / price) * 100);
                    if (rawPriceEl) rawPriceEl.textContent = price.toLocaleString() + ' تومان';
                    if (discountBadgeEl) discountBadgeEl.textContent = pct + '% تخفیف';
                    if (priceWrapper) priceWrapper.classList.remove('hidden');
                } else {
                    if (priceWrapper) priceWrapper.classList.add('hidden');
                }

                if (finalPriceEl) finalPriceEl.textContent = finalPrice.toLocaleString();
                purchaseControls.classList.toggle('hidden', !available);
                purchaseUnavailable.classList.toggle('hidden', available);
                addToCartBtn.disabled = !available;
                if (stockStatusEl) {
                    stockStatusEl.textContent = available ? 'موجود' : 'ناموجود';
                    stockStatusEl.classList.toggle('text-green-500', available);
                    stockStatusEl.classList.toggle('text-red-500', !available);
                    stockStatusEl.classList.toggle('dark:text-red-400', !available);
                }

                updateCalculatedTotal();
            });
        });

        // Quantity + / -
        plusBtn?.addEventListener('click', function() {
            if (!currentAvailable) return;
            const current = parseInt(qtyInput.value) || 1;
            qtyInput.value = current + 1;
            updateCalculatedTotal();
        });

        minusBtn?.addEventListener('click', function() {
            let current = parseInt(qtyInput.value) || 1;
            if (current > 1) {
                qtyInput.value = current - 1;
                updateCalculatedTotal();
            }
        });

        qtyInput?.addEventListener('input', updateCalculatedTotal);

        // Add to cart click
        addToCartBtn?.addEventListener('click', function(e) {
            e.preventDefault();
            const variantId = selectedVariantInput.value;
            const quantity = parseInt(qtyInput.value) || 1;

            if (!variantId || !currentAvailable) return;

            const btnText = this.querySelector('span');
            const originalText = btnText.textContent;
            btnText.textContent = 'در حال ثبت...';
            this.disabled = true;

            fetch('api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'add', variant_id: variantId, quantity: quantity })
            })
            .then(res => res.json())
            .then(data => {
                this.disabled = false;
                btnText.textContent = originalText;
                if (data.success) {
                    if (typeof window.updateHeaderMiniCart === 'function') {
                        window.updateHeaderMiniCart(data, true);
                    }
                } else {
                    alert(data.message || 'خطا در افزودن به سبد خرید.');
                }
            })
            .catch(err => {
                this.disabled = false;
                btnText.textContent = originalText;
                console.error(err);
                alert('خطا در برقراری ارتباط با سرور.');
            });
        });

        // Thumbnail image clicks
        const thumbs = document.querySelectorAll('.thumbnail-click');
        const mainImg = document.getElementById('main-product-img');
        thumbs.forEach(thumb => {
            thumb.addEventListener('click', function() {
                const src = this.getAttribute('data-img-src');
                if (mainImg && src) {
                    mainImg.src = src;
                }
            });
        });

        // Star Picker & Review Submit
        const starBtns = document.querySelectorAll('.star-picker-btn');
        const selectedRatingInput = document.getElementById('selected-rating-val');
        const starRatingText = document.getElementById('star-rating-text');
        const reviewForm = document.getElementById('product-review-form');
        const reviewMsg = document.getElementById('review-msg');
        const submitReviewBtn = document.getElementById('submit-review-btn');

        const ratingLabels = {
            1: '۱ ستاره (ضعیف)',
            2: '۲ ستاره (متوسط)',
            3: '۳ ستاره (خوب)',
            4: '۴ ستاره (خیلی خوب)',
            5: '۵ ستاره (عالی)'
        };

        function setStarRating(val) {
            if (selectedRatingInput) selectedRatingInput.value = val;
            if (starRatingText) starRatingText.textContent = ratingLabels[val] || (val + ' ستاره');
            starBtns.forEach(btn => {
                const bVal = parseInt(btn.getAttribute('data-rating'));
                const svg = btn.querySelector('svg');
                if (svg) {
                    if (bVal <= val) {
                        svg.setAttribute('class', 'w-6 h-6 fill-yellow-400 text-yellow-400');
                    } else {
                        svg.setAttribute('class', 'w-6 h-6 text-gray-300 dark:text-gray-600');
                    }
                }
            });
        }

        starBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const val = parseInt(this.getAttribute('data-rating')) || 5;
                setStarRating(val);
            });
        });

        reviewForm?.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const data = {
                product_id: parseInt(formData.get('product_id')),
                rating: parseInt(formData.get('rating')),
                user_name: formData.get('user_name'),
                comment: formData.get('comment')
            };

            submitReviewBtn.disabled = true;
            submitReviewBtn.textContent = 'در حال ارسال...';
            reviewMsg.className = 'hidden';

            fetch('api/reviews.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(res => res.json())
            .then(resData => {
                submitReviewBtn.disabled = false;
                submitReviewBtn.textContent = 'ثبت امتیاز و دیدگاه';
                reviewMsg.classList.remove('hidden');

                if (resData.success) {
                    reviewMsg.className = 'text-xs font-DanaMedium p-2 rounded-lg text-center bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-400 block';
                    reviewMsg.textContent = resData.message;

                    if (resData.new_rating) {
                        const hRating = document.getElementById('header-rating-val');
                        const hCount = document.getElementById('header-reviews-count');
                        const rAvg = document.getElementById('reviews-avg-rating');
                        const rTotal = document.getElementById('reviews-total-count');
                        const tBadge = document.getElementById('tab-reviews-badge');

                        if (hRating) hRating.textContent = parseFloat(resData.new_rating).toFixed(1);
                        if (rAvg) rAvg.textContent = parseFloat(resData.new_rating).toFixed(1);
                        if (hCount) hCount.textContent = resData.reviews_count;
                        if (rTotal) rTotal.textContent = resData.reviews_count;
                        if (tBadge) tBadge.textContent = resData.reviews_count;
                    }

                    const listContainer = document.getElementById('reviews-list-container');
                    const noBox = document.getElementById('no-reviews-box');
                    if (noBox) noBox.remove();

                    if (listContainer) {
                        let starsHtml = '';
                        for (let s = 1; s <= 5; s++) {
                            const fillClass = s <= data.rating ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300 dark:text-gray-600';
                            starsHtml += `<svg class="${fillClass}" style="width: 14px; height: 14px;"><use href="#star"></use></svg>`;
                        }

                        const newRevDiv = document.createElement('div');
                        newRevDiv.className = 'p-3.5 rounded-xl border border-green-200 dark:border-green-800 bg-gray-50 dark:bg-gray-900 flex flex-col gap-y-2';
                        newRevDiv.innerHTML = `
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-x-2">
                                    <div class="w-7 h-7 rounded-full bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center font-DanaDemiBold text-xs">
                                        ${data.user_name.charAt(0)}
                                    </div>
                                    <span class="font-DanaMedium text-sm text-gray-800 dark:text-gray-100">${data.user_name} (دیدگاه شما)</span>
                                </div>
                                <div class="flex items-center gap-x-0.5 text-yellow-400" dir="ltr">
                                    ${starsHtml}
                                </div>
                            </div>
                            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 font-Dana leading-6">
                                ${data.comment.replace(/\n/g, '<br>')}
                            </p>
                            <span class="text-[11px] text-gray-400 font-Dana text-left">همین الان</span>
                        `;
                        listContainer.prepend(newRevDiv);
                    }

                    reviewForm.querySelector('textarea[name="comment"]').value = '';
                } else {
                    reviewMsg.className = 'text-xs font-DanaMedium p-2 rounded-lg text-center bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400 block';
                    reviewMsg.textContent = resData.message || 'خطا در ثبت نظر.';
                }
            })
            .catch(err => {
                submitReviewBtn.disabled = false;
                submitReviewBtn.textContent = 'ثبت امتیاز و دیدگاه';
                reviewMsg.className = 'text-xs font-DanaMedium p-2 rounded-lg text-center bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400 block';
                reviewMsg.textContent = 'خطا در ارتباط با سرور.';
            });
        });
    });
    </script>
</body>
</html>
