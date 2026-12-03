<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/CartService.php';

$db = Database::connect();

// 1. Categories for sidebar
$categories = [];
$catQuery = $db->query("
    SELECT c.id, c.title, c.slug, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 1 
    WHERE c.status = 1 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC, c.id ASC
");
if ($catQuery) {
    while ($c = $catQuery->fetch_assoc()) {
        $categories[] = $c;
    }
}

// 2. Brands for sidebar
$brands = [];
$brandQuery = $db->query("
    SELECT b.id, b.title, b.slug, COUNT(p.id) AS product_count 
    FROM brands b 
    LEFT JOIN products p ON p.brand_id = b.id AND p.status = 1 
    WHERE b.status = 1 
    GROUP BY b.id 
    ORDER BY b.id ASC
");
if ($brandQuery) {
    while ($b = $brandQuery->fetch_assoc()) {
        $brands[] = $b;
    }
}

// 3. Filter Parameters
$selectedCategory = trim($_GET['category'] ?? '');
$selectedBrand = trim($_GET['brand'] ?? '');
$searchInput = $_GET['search'] ?? $_GET['q'] ?? '';
$searchQuery = is_string($searchInput) ? trim($searchInput) : '';
$shopSearchValue = htmlspecialchars($searchQuery, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$inStockOnly = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$sort = trim($_GET['sort'] ?? 'popular');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

// 4. Build WHERE clause
$whereConditions = ["p.status = 1"];
$params = [];
$paramTypes = "";

if ($selectedCategory !== '') {
    if (is_numeric($selectedCategory)) {
        $whereConditions[] = "p.category_id = ?";
        $params[] = (int)$selectedCategory;
        $paramTypes .= "i";
    } else {
        $whereConditions[] = "c.slug = ?";
        $params[] = $selectedCategory;
        $paramTypes .= "s";
    }
}

if ($selectedBrand !== '') {
    if (is_numeric($selectedBrand)) {
        $whereConditions[] = "p.brand_id = ?";
        $params[] = (int)$selectedBrand;
        $paramTypes .= "i";
    } else {
        $whereConditions[] = "b.slug = ?";
        $params[] = $selectedBrand;
        $paramTypes .= "s";
    }
}

require_once __DIR__ . '/../helpers/StorefrontSearch.php';
[$searchConditions, $searchParams] = storefrontProductSearch(storefrontSearchTerms($searchQuery));
$whereConditions = array_merge($whereConditions, $searchConditions);
$params = array_merge($params, $searchParams);
$paramTypes .= str_repeat('s', count($searchParams));

if ($inStockOnly) {
    $whereConditions[] = "EXISTS (SELECT 1 FROM product_variants pv_st WHERE pv_st.product_id = p.id AND (pv_st.stock IS NULL OR pv_st.stock > 0))";
}

$whereSql = implode(" AND ", $whereConditions);

// Sort Order
$orderBy = "p.view_count DESC, p.id DESC";
if ($sort === 'newest') {
    $orderBy = "p.id DESC";
} elseif ($sort === 'cheapest') {
    $orderBy = "(SELECT MIN(price) FROM product_variants WHERE product_id = p.id) ASC";
} elseif ($sort === 'expensive') {
    $orderBy = "(SELECT MAX(price) FROM product_variants WHERE product_id = p.id) DESC";
} elseif ($sort === 'bestselling') {
    $orderBy = "p.view_count DESC, p.id DESC";
}

// Count total matching products
$countSql = "
    SELECT COUNT(DISTINCT p.id) AS total
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN brands b ON b.id = p.brand_id
    WHERE $whereSql
";
$countStmt = $db->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($paramTypes, ...$params);
}
$countStmt->execute();
$totalProducts = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, ceil($totalProducts / $perPage));

// Fetch products
$productSql = "
    SELECT 
        p.id, p.title, p.slug, p.view_count, p.rating, p.reviews_count,
        c.title AS category_title, c.slug AS category_slug,
        b.title AS brand_title,
        EXISTS (SELECT 1 FROM product_variants WHERE product_id = p.id AND (stock IS NULL OR stock > 0)) AS available,
        (SELECT id FROM product_variants WHERE product_id = p.id ORDER BY (stock IS NULL OR stock > 0) DESC, id ASC LIMIT 1) AS variant_id,
        (SELECT sku FROM product_variants WHERE product_id = p.id ORDER BY (stock IS NULL OR stock > 0) DESC, id ASC LIMIT 1) AS sku,
        (SELECT price FROM product_variants WHERE product_id = p.id ORDER BY (stock IS NULL OR stock > 0) DESC, id ASC LIMIT 1) AS price,
        (SELECT discount_price FROM product_variants WHERE product_id = p.id ORDER BY (stock IS NULL OR stock > 0) DESC, id ASC LIMIT 1) AS discount_price,
        (SELECT image FROM product_images WHERE product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) AS image
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN brands b ON b.id = p.brand_id
    WHERE $whereSql
    ORDER BY $orderBy
    LIMIT ? OFFSET ?
";

$productStmt = $db->prepare($productSql);
$bindParams = $params;
$bindParams[] = $perPage;
$bindParams[] = $offset;
$bindTypes = $paramTypes . "ii";
$productStmt->bind_param($bindTypes, ...$bindParams);
$productStmt->execute();
$products = $productStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Helper for filter links
if (!function_exists('filterUrl')) {
    function filterUrl($overrides = []) {
        $params = $_GET;
        foreach ($overrides as $k => $v) {
            if ($v === null || $v === '') {
                unset($params[$k]);
            } else {
                $params[$k] = $v;
            }
        }
        // reset page if filter changed unless explicitly setting page
        if (!isset($overrides['page'])) {
            unset($params['page']);
        }
        return 'shop.php' . (!empty($params) ? '?' . http_build_query($params) : '');
    }
}

$pageTitle = 'فروشگاه مکمل‌های ورزشی اورجینال';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="./styles/app.css">
    <style>
        .shop-card-photo {
            display: block;
            width: 200px;
            max-width: 92%;
            height: 200px;
            object-fit: contain;
            object-position: center;
        }

        .shop-card-title {
            display: block;
            line-height: 22px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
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
    <!-- ICONS SPRITE -->
    <svg class="hidden">
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="chevron-left" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
        </symbol>
        <symbol id="shopping-cart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
        </symbol>
        <symbol id="heart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </symbol>
        <symbol id="star" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
        </symbol>
        <symbol id="rocket" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
        </symbol>
        <symbol id="sort-list" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v12m0 0-3.75-3.75M17.25 21 21 17.25" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container my-6">
        <!-- Breadcrumb -->
        <nav class="flex mb-6" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-2 rtl:space-x-reverse">
                <li class="inline-flex items-center">
                    <a href="index.php" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <svg class="size-4 mb-0.5">
                            <use href="#home" />
                        </svg>
                        صفحه اصلی
                    </a>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <span class="ms-1 text-sm text-gray-500 md:ms-2 dark:text-gray-400">فروشگاه مکمل‌های ورزشی</span>
                    </div>
                </li>
            </ol>
        </nav>

        <div class="flex flex-col lg:flex-row gap-6">
            <!-- SIDEBAR FILTERS -->
            <div class="lg:sticky top-4 h-fit lg:w-1/4 flex flex-col gap-y-4 shadow rounded-lg p-4 dark:bg-gray-800 bg-white">
                <div class="flex items-center justify-between w-full pb-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="font-DanaDemiBold text-gray-800 dark:text-gray-100 text-lg">فیلترهای محصولات</h3>
                    <?php if ($selectedCategory || $selectedBrand || $searchQuery !== '' || $inStockOnly): ?>
                        <a href="shop.php" class="text-xs text-red-500 hover:underline">حذف همه فیلترها</a>
                    <?php endif; ?>
                </div>

                <!-- Categories Filter -->
                <div class="space-y-2 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h4 class="font-DanaMedium text-sm text-gray-700 dark:text-gray-200">دسته‌بندی‌ها</h4>
                    <div class="flex flex-col gap-y-1.5 text-sm">
                        <a href="<?= filterUrl(['category' => null]) ?>" 
                           class="flex items-center justify-between py-1.5 px-2 rounded-md transition-all <?= empty($selectedCategory) ? 'bg-blue-50 text-blue-600 dark:bg-gray-700 font-DanaMedium' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50' ?>">
                            <span>همه دسته‌بندی‌ها</span>
                            <span class="text-xs text-gray-400"><?= $totalProducts ?></span>
                        </a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="<?= filterUrl(['category' => $cat['slug']]) ?>" 
                               class="flex items-center justify-between py-1.5 px-2 rounded-md transition-all <?= ($selectedCategory === $cat['slug'] || $selectedCategory == $cat['id']) ? 'bg-blue-50 text-blue-600 dark:bg-gray-700 font-DanaMedium' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50' ?>">
                                <span><?= htmlspecialchars($cat['title']) ?></span>
                                <span class="text-xs text-gray-400"><?= $cat['product_count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Brands Filter -->
                <div class="space-y-2 border-b border-gray-100 dark:border-gray-700 pb-4">
                    <h4 class="font-DanaMedium text-sm text-gray-700 dark:text-gray-200">برندهای سازنده</h4>
                    <div class="flex flex-col gap-y-1.5 text-sm">
                        <a href="<?= filterUrl(['brand' => null]) ?>" 
                           class="flex items-center justify-between py-1.5 px-2 rounded-md transition-all <?= empty($selectedBrand) ? 'bg-blue-50 text-blue-600 dark:bg-gray-700 font-DanaMedium' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50' ?>">
                            <span>همه برندها</span>
                        </a>
                        <?php foreach ($brands as $brand): ?>
                            <a href="<?= filterUrl(['brand' => $brand['slug']]) ?>" 
                               class="flex items-center justify-between py-1.5 px-2 rounded-md transition-all <?= ($selectedBrand === $brand['slug'] || $selectedBrand == $brand['id']) ? 'bg-blue-50 text-blue-600 dark:bg-gray-700 font-DanaMedium' : 'text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700/50' ?>">
                                <span><?= htmlspecialchars($brand['title']) ?></span>
                                <span class="text-xs text-gray-400"><?= $brand['product_count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- In-Stock Filter -->
                <a href="<?= filterUrl(['in_stock' => $inStockOnly ? null : '1']) ?>" class="flex items-center justify-between py-2 group cursor-pointer select-none">
                    <span class="text-sm font-DanaMedium text-gray-700 dark:text-gray-200 group-hover:text-blue-500 transition-colors">فقط کالاهای موجود</span>
                    <div class="relative w-11 h-6 rounded-full transition-colors duration-200 <?= $inStockOnly ? 'bg-blue-600' : 'bg-gray-300 dark:bg-gray-700' ?>">
                        <span class="absolute top-1 size-4 rounded-full bg-white shadow transition-all duration-200" style="<?= $inStockOnly ? 'left: 4px;' : 'right: 4px;' ?>"></span>
                    </div>
                </a>
            </div>

            <!-- MAIN CATALOG CONTENT -->
            <div class="lg:w-3/4 w-full">
                <!-- TOP SORTING BAR -->
                <div class="flex flex-col sm:flex-row items-center justify-between bg-white dark:bg-gray-800 p-4 rounded-lg shadow mb-5 gap-y-3">
                    <div class="flex items-center gap-x-3 w-full sm:w-auto">
                        <svg class="size-5 text-gray-400">
                            <use href="#sort-list"></use>
                        </svg>
                        <span class="font-DanaDemiBold text-sm text-gray-400">مرتب‌سازی:</span>
                        <div class="flex items-center gap-x-2 text-xs sm:text-sm font-DanaMedium">
                            <a href="<?= filterUrl(['sort' => 'popular']) ?>" class="px-2.5 py-1 rounded <?= $sort === 'popular' ? 'bg-blue-50 text-blue-600 dark:bg-gray-700' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white' ?>">محبوب‌ترین</a>
                            <a href="<?= filterUrl(['sort' => 'newest']) ?>" class="px-2.5 py-1 rounded <?= $sort === 'newest' ? 'bg-blue-50 text-blue-600 dark:bg-gray-700' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white' ?>">جدیدترین</a>
                            <a href="<?= filterUrl(['sort' => 'cheapest']) ?>" class="px-2.5 py-1 rounded <?= $sort === 'cheapest' ? 'bg-blue-50 text-blue-600 dark:bg-gray-700' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white' ?>">ارزان‌ترین</a>
                            <a href="<?= filterUrl(['sort' => 'expensive']) ?>" class="px-2.5 py-1 rounded <?= $sort === 'expensive' ? 'bg-blue-50 text-blue-600 dark:bg-gray-700' : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-white' ?>">گران‌ترین</a>
                        </div>
                    </div>
                    <span class="text-xs text-gray-400 font-DanaMedium self-end sm:self-center">
                        نمایش <?= count($products) ?> از <?= $totalProducts ?> محصول
                    </span>
                </div>

                <!-- PRODUCTS GRID -->
                <?php if ($searchQuery !== ''): ?>
                    <h1 class="font-DanaDemiBold text-lg mb-4 text-gray-800 dark:text-gray-100">نتایج جستجو برای «<?= $shopSearchValue ?>»</h1>
                <?php endif; ?>
                <?php if (empty($products)): ?>
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-12 text-center shadow">
                        <p class="font-DanaMedium text-gray-500 dark:text-gray-400"><?= $searchQuery !== '' ? 'محصولی برای این جستجو یافت نشد.' : 'هیچ محصولی با فیلترهای انتخابی یافت نشد.' ?></p>
                        <a href="shop.php" class="inline-block mt-4 px-5 py-2 bg-blue-500 text-white rounded-lg text-sm font-DanaMedium hover:bg-blue-600 transition-all">
                            مشاهده تمامی محصولات
                        </a>
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 xxs:grid-cols-2 xs:grid-cols-2 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                        <?php foreach ($products as $p): ?>
                            <?php
                            $isAvailable = (bool)$p['available'];
                            $rawPrice = (float)$p['price'];
                            $discountPrice = (float)($p['discount_price'] ?? 0);
                            $finalPrice = ($discountPrice > 0 && $discountPrice < $rawPrice) ? $discountPrice : $rawPrice;
                            $discountPercent = ($discountPrice > 0 && $rawPrice > $discountPrice) ? round((($rawPrice - $discountPrice) / $rawPrice) * 100) : 0;
                            $img = htmlspecialchars($p['image'] ?: './images/svg/shop.png');
                            ?>
                            <div class="product-card group relative bg-white dark:bg-gray-800 rounded-2xl shadow hover:shadow-lg transition-all duration-300 p-3.5 flex flex-col justify-between border border-gray-100 dark:border-gray-700" style="height: 430px !important; min-height: 430px !important; max-height: 430px !important;">
                                <!-- Card header and image -->
                                <div class="w-full flex flex-col flex-1">
                                    <!-- Card Header (Fixed Height: ~28px) -->
                                    <div class="product-card_header flex items-center justify-between w-full" style="height: 28px; flex-shrink: 0;">
                                        <div>
                                            <?php if (!$isAvailable): ?>
                                                <span class="bg-red-500 text-white text-xs px-2.5 py-0.5 rounded-full font-DanaMedium shadow-sm">
                                                    ناموجود
                                                </span>
                                            <?php elseif ($discountPercent > 0): ?>
                                                <span class="bg-red-500 text-white text-xs px-2.5 py-0.5 rounded-full font-DanaDemiBold shadow-sm">
                                                    <?= $discountPercent ?>% تخفیف
                                                </span>
                                            <?php else: ?>
                                                <span class="text-xs text-green-500 font-DanaMedium">
                                                    موجود
                                                </span>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex items-center gap-x-2">
                                            <?php if ($isAvailable): ?>
                                                <button type="button" class="add-to-cart-btn p-1.5 rounded-full bg-blue-50 dark:bg-gray-700 text-blue-600 dark:text-blue-400 hover:bg-blue-600 hover:text-white dark:hover:bg-blue-600 dark:hover:text-white transition-all shadow-sm" data-variant-id="<?= $p['variant_id'] ?>" title="افزودن سریع به سبد خرید">
                                                    <svg class="size-4" style="width: 16px; height: 16px;">
                                                        <use href="#shopping-cart"></use>
                                                    </svg>
                                                </button>
                                            <?php else: ?>
                                                <span class="p-1.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-400 cursor-not-allowed opacity-50" title="محصول ناموجود است">
                                                    <svg class="size-4" style="width: 16px; height: 16px;">
                                                        <use href="#shopping-cart"></use>
                                                    </svg>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Product image frame -->
                                    <a href="product-details.php?id=<?= $p['id'] ?>" class="relative w-full flex items-center justify-center my-2 overflow-hidden rounded-xl bg-gray-50/50 dark:bg-gray-900/40" style="height: 212px; flex-shrink: 0;">
                                        <img class="shop-card-photo transition-transform duration-300 <?= !$isAvailable ? 'opacity-50 grayscale' : 'group-hover:scale-105' ?>" 
                                             src="<?= $img ?>" 
                                             alt="<?= htmlspecialchars($p['title']) ?>"
                                             width="200" height="200">
                                        <?php if (!$isAvailable): ?>
                                            <div class="absolute inset-0 flex items-center justify-center bg-gray-900/50 backdrop-blur-[1px] rounded-xl">
                                                <span class="bg-gray-900/90 text-white text-xs px-3 py-1 rounded-full font-DanaMedium shadow-md">
                                                    اتمام موجودی
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    </a>
                                </div>

                                <!-- Product information directly above the price separator -->
                                <div class="w-full flex flex-col justify-start" style="flex-shrink: 0;">
                                    <!-- Brand & Category (Strict Fixed Height: 20px) -->
                                    <div class="flex items-center justify-between text-xs font-DanaMedium mb-1" style="height: 20px; line-height: 20px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
                                        <span class="text-blue-500 dark:text-blue-400 truncate" style="max-width: 60%;"><?= htmlspecialchars($p['brand_title']) ?></span>
                                        <?php if (!empty($p['category_title'])): ?>
                                            <span class="text-gray-400 truncate" style="max-width: 38%;"><?= htmlspecialchars($p['category_title']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <a href="product-details.php?id=<?= $p['id'] ?>" class="shop-card-title font-DanaMedium text-sm text-gray-800 dark:text-gray-100 hover:text-blue-500 transition-colors" title="<?= htmlspecialchars($p['title']) ?>">
                                        <?= htmlspecialchars($p['title']) ?>
                                    </a>
                                </div>

                                <!-- Card Footer: Rate & Price (Pinned at bottom) -->
                                <div class="w-full flex items-center pt-2.5 border-t border-gray-100 dark:border-gray-700" style="flex-shrink: 0; min-height: 42px;">
                                    <div class="flex items-center justify-between w-full">
                                        <div class="flex items-center gap-x-1 text-xs text-gray-400">
                                            <svg class="size-3.5 text-yellow-400 fill-yellow-400" style="width: 14px; height: 14px;">
                                                <use href="#star"></use>
                                            </svg>
                                            <span class="font-Dana"><?= number_format($p['rating'] ?? 5.0, 1) ?></span>
                                        </div>

                                        <div class="flex flex-col items-end">
                                            <?php if (!$isAvailable): ?>
                                                <span class="text-red-500 dark:text-red-400 font-DanaDemiBold text-sm">ناموجود</span>
                                            <?php else: ?>
                                                <?php if ($discountPercent > 0): ?>
                                                    <del class="text-xs text-gray-400 font-Dana leading-none mb-0.5"><?= number_format($rawPrice) ?></del>
                                                <?php endif; ?>
                                                <div class="flex items-baseline gap-x-1">
                                                    <span class="font-DanaDemiBold text-base text-gray-800 dark:text-gray-100"><?= number_format($finalPrice) ?></span>
                                                    <span class="text-xs text-gray-400 font-Dana">تومان</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- PAGINATION -->
                    <?php if ($totalPages > 1): ?>
                        <div class="mt-10 w-full flex items-center justify-center">
                            <ul class="flex items-center gap-x-2 text-sm font-DanaMedium">
                                <?php if ($page > 1): ?>
                                    <li>
                                        <a href="<?= filterUrl(['page' => $page - 1]) ?>" class="flex items-center justify-center size-8 bg-white dark:bg-gray-800 hover:bg-blue-500 hover:text-white rounded-lg shadow transition-all">
                                            <svg class="size-4 rotate-180"><use href="#chevron-left"></use></svg>
                                        </a>
                                    </li>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li>
                                        <a href="<?= filterUrl(['page' => $i]) ?>" class="flex items-center justify-center size-8 rounded-lg shadow transition-all <?= $i === $page ? 'bg-blue-500 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-blue-500 hover:text-white' ?>">
                                            <?= $i ?>
                                        </a>
                                    </li>
                                <?php endfor; ?>

                                <?php if ($page < $totalPages): ?>
                                    <li>
                                        <a href="<?= filterUrl(['page' => $page + 1]) ?>" class="flex items-center justify-center size-8 bg-white dark:bg-gray-800 hover:bg-blue-500 hover:text-white rounded-lg shadow transition-all">
                                            <svg class="size-4"><use href="#chevron-left"></use></svg>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./scripts/app.js"></script>
    <script>
    // AJAX Add-to-Cart for product cards in shop
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            e.preventDefault();
            const variantId = btn.dataset.variantId;
            if (!variantId) return;

            try {
                btn.classList.add('opacity-50');
                const res = await fetch('api/cart.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ action: 'add', variant_id: variantId, quantity: 1 })
                });
                const data = await res.json();
                if (data.success) {
                    if (typeof window.updateHeaderMiniCart === 'function') {
                        window.updateHeaderMiniCart(data, true);
                    }
                } else {
                    alert(data.message || 'خطا در افزودن به سبد خرید');
                }
            } catch (err) {
                console.error(err);
                alert('خطا در برقراری ارتباط با سرور');
            } finally {
                btn.classList.remove('opacity-50');
            }
        });
    });
    </script>
</body>
</html>
