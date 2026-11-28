<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/CartService.php';

$db = Database::connect();

// Redirect if cart is empty
if (CartService::getCount() === 0) {
    header('Location: shopping-cart.php');
    exit;
}

$cartTotals = CartService::getTotals($db);
if (empty($cartTotals['items'])) {
    header('Location: shopping-cart.php');
    exit;
}

$error = null;

// Read settings for dynamic shipping
$setRes = $db->query("SELECT key_name, value FROM settings");
$siteSettings = [];
if ($setRes) {
    while ($sr = $setRes->fetch_assoc()) {
        $siteSettings[$sr['key_name']] = $sr['value'];
    }
}
$defaultShippingCost = (float)($siteSettings['shipping_cost'] ?? 50000);
$freeShippingThreshold = (float)($siteSettings['free_shipping_threshold'] ?? 2000000);
$isFreeShipping = ($cartTotals['payable_total'] >= $freeShippingThreshold && $freeShippingThreshold > 0);
$shippingCost = $isFreeShipping ? 0 : $defaultShippingCost;

// Check auth user from DB
$authUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
$authUser = null;
if ($authUserId) {
    $uStmt = $db->prepare("SELECT id, fullname, mobile, email FROM users WHERE id = ? LIMIT 1");
    if ($uStmt) {
        $uStmt->bind_param("i", $authUserId);
        $uStmt->execute();
        $authUser = $uStmt->get_result()->fetch_assoc();
        if ($authUser) {
            $_SESSION['user'] = $authUser;
            $_SESSION['user_id'] = (int)$authUser['id'];
        }
    }
}

// Split fullname for default fields
$defaultFirstName = '';
$defaultLastName = '';
$defaultMobile = '';
if ($authUser) {
    $nameParts = explode(' ', trim($authUser['fullname']), 2);
    $defaultFirstName = $nameParts[0] ?? '';
    $defaultLastName = $nameParts[1] ?? '';
    $defaultMobile = $authUser['mobile'] ?? '';
}

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'place_order') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $receiverName = trim($firstName . ' ' . $lastName);
    $receiverMobile = trim($_POST['mobile'] ?? '');
    $receiverProvince = trim($_POST['province'] ?? '');
    $receiverCity = trim($_POST['city'] ?? '');
    $receiverAddress = trim($_POST['address'] ?? '');
    $receiverPostalCode = trim($_POST['postal_code'] ?? '');
    $customerNotes = trim($_POST['notes'] ?? '');
    $shippingMethod = trim($_POST['shipping_method'] ?? 'post_express');

    if ($shippingMethod === 'post_regular') {
        $shippingCost = 20000;
    } else {
        $shippingCost = 70000;
        $shippingMethod = 'post_express';
    }

    if (empty($firstName) || empty($receiverMobile) || empty($receiverProvince) || empty($receiverCity) || empty($receiverAddress) || empty($receiverPostalCode)) {
        $error = 'لطفاً تمامی فیلدهای الزامی ستاره‌دار را تکمیل نمایید.';
    } elseif (!preg_match('/^09[0-9]{9}$/', $receiverMobile)) {
        $error = 'شماره تلفن همراه وارد شده نامعتبر است (مثال: 09123456789).';
    } else {
        // Start Transaction
        $db->begin_transaction();

        try {
            // 1. Verify stock with row locking
            foreach ($cartTotals['items'] as $item) {
                $checkStmt = $db->prepare("SELECT stock, price, discount_price FROM product_variants WHERE id = ? FOR UPDATE");
                $checkStmt->bind_param("i", $item['variant_id']);
                $checkStmt->execute();
                $vRow = $checkStmt->get_result()->fetch_assoc();

                if (!$vRow || ($vRow['stock'] !== null && (int)$vRow['stock'] < $item['quantity'])) {
                    throw new Exception("متأسفانه موجودی کالای «" . $item['title'] . "» در انبار کافی نمی‌باشد.");
                }
            }

            // 2. Generate Unique Order Number
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
            $subtotal = (float)$cartTotals['raw_total'];
            $discount = (float)$cartTotals['discount_total'];
            $payable = (float)$cartTotals['payable_total'] + $shippingCost;
            $userId = $authUser ? (int)$authUser['id'] : null;

            // 3. Insert into orders
            $orderStmt = $db->prepare("
                INSERT INTO orders (
                    user_id, order_number, receiver_name, receiver_mobile,
                    receiver_province, receiver_city, receiver_address,
                    receiver_postal_code, shipping_method, shipping_cost,
                    subtotal_amount, discount_amount, payable_amount,
                    status, payment_status, payment_method, customer_notes,
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'unpaid', 'online', ?, NOW(), NOW())
            ");

            $orderStmt->bind_param(
                "isssssssddddds",
                $userId,
                $orderNumber,
                $receiverName,
                $receiverMobile,
                $receiverProvince,
                $receiverCity,
                $receiverAddress,
                $receiverPostalCode,
                $shippingMethod,
                $shippingCost,
                $subtotal,
                $discount,
                $payable,
                $customerNotes
            );

            if (!$orderStmt->execute()) {
                throw new Exception("خطا در ایجاد سفارش: " . $orderStmt->error);
            }

            $orderId = (int)$db->insert_id;

            // 4. Insert items into order_items and decrement stock
            $itemStmt = $db->prepare("
                INSERT INTO order_items (
                    order_id, product_id, variant_id, product_title,
                    variant_sku, variant_attributes, unit_price,
                    discount_unit_price, final_unit_price, quantity,
                    total_price, created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stockStmt = $db->prepare("UPDATE product_variants SET stock = stock - ? WHERE id = ? AND stock IS NOT NULL");

            foreach ($cartTotals['items'] as $item) {
                $attrString = is_array($item['attributes']) ? implode(' | ', $item['attributes']) : (string)($item['attributes'] ?? '');
                $productTitle = $item['title'] ?? ($item['product_title'] ?? 'محصول');
                $variantSku = $item['sku'] ?? ($item['variant_sku'] ?? '');
                $rawPrice = (float)($item['price'] ?? ($item['raw_price'] ?? 0));
                $itemTotal = (float)($item['final_price'] * $item['quantity']);

                $itemStmt->bind_param(
                    "iiisssdddid",
                    $orderId,
                    $item['product_id'],
                    $item['variant_id'],
                    $productTitle,
                    $variantSku,
                    $attrString,
                    $rawPrice,
                    $item['discount_amount'],
                    $item['final_price'],
                    $item['quantity'],
                    $itemTotal
                );

                if (!$itemStmt->execute()) {
                    throw new Exception("خطا در ثبت ردیف سفارش: " . $itemStmt->error);
                }

                // Decrement variant stock
                $stockStmt->bind_param("ii", $item['quantity'], $item['variant_id']);
                $stockStmt->execute();
            }

            // 5. Commit Transaction
            $db->commit();

            // 6. Clear Cart
            CartService::clear();
            if ($userId === null) {
                // Preserve the previous guest checkout from older sessions as well.
                if (!empty($_SESSION['last_order_id'])) {
                    $_SESSION['guest_order_ids'][] = (int)$_SESSION['last_order_id'];
                }
                $_SESSION['guest_order_ids'][] = (int)$orderId;
                $_SESSION['guest_order_ids'] = array_values(array_unique($_SESSION['guest_order_ids']));
            }
            $_SESSION['last_order_id'] = $orderId;
            $_SESSION['last_order_number'] = $orderNumber;

            // Redirect to payment simulation
            header("Location: payment.php?order_id=" . $orderId);
            exit;

        } catch (Exception $ex) {
            $db->rollback();
            $error = $ex->getMessage();
        }
    }
}

$pageTitle = 'ثبت و تکمیل سفارش | فروشگاه مکمل اصل';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="./styles/app.css">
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
        <symbol id="arrow-right" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
        </symbol>
        <symbol id="truck" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.948c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V15" />
        </symbol>
        <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
        </symbol>
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="check-circle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
            <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
        </symbol>
        <symbol id="x-circle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
            <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25Zm-1.72 6.97a.75.75 0 1 0-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 1 0 1.06 1.06L12 13.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L13.06 12l1.72-1.72a.75.75 0 1 0-1.06-1.06L12 10.94l-1.72-1.72Z" clip-rule="evenodd" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container">
        <!-- Breadcrumb -->
        <nav class="flex mt-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-2 rtl:space-x-reverse">
                <li class="inline-flex items-center">
                    <a href="index.php" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <svg class="size-4 mb-0.5">
                            <use href="#home" />
                        </svg>
                        صفحه اصلی
                    </a>
                </li>
                <li class="inline-flex items-center">
                    <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                    </svg>
                    <a href="shopping-cart.php" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        سبد خرید
                    </a>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <span class="ms-1 text-sm text-gray-500 md:ms-2 dark:text-gray-400">
                            آدرس و تکمیل سفارش
                        </span>
                    </div>
                </li>
            </ol>
        </nav>

        <?php if ($error): ?>
            <div class="mt-4 p-4 rounded-lg bg-red-100 border border-red-300 text-red-700 dark:bg-red-900/40 dark:border-red-800 dark:text-red-300 font-DanaMedium text-sm">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form id="checkout-form" method="POST" action="checkout.php">
            <input type="hidden" name="action" value="place_order">

            <section class="flex flex-col lg:flex-row justify-between items-start gap-4 mt-5">
                <!-- FORM & DETAILS -->
                <div class="w-full lg:w-3/4 flex flex-col gap-y-4 child:rounded-lg child:bg-white child:dark:bg-gray-800 child:shadow child:p-4">
                    
                    <!-- Address Section -->
                    <div class="w-full flex flex-col">
                        <span class="flex items-center gap-x-2">
                            <a href="shopping-cart.php">
                                <svg class="size-5">
                                    <use href="#arrow-right"></use>
                                </svg>
                            </a>
                            <p class="font-DanaDemiBold text-lg">آدرس و مشخصات تحویل گیرنده</p>
                        </span>
                        <p class="text-gray-500 dark:text-gray-400 font-DanaMedium mt-4 mb-8 text-sm lg:text-base">
                            لطفاً اطلاعات خود را با دقت وارد فرمایید تا سفارش در سریع‌ترین زمان ارسال گردد.
                        </p>

                        <div class="w-full grid grid-cols-12 gap-4">
                            <input type="text" name="first_name" required placeholder="نام*" value="<?= htmlspecialchars($_POST['first_name'] ?? $defaultFirstName) ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <input type="text" name="last_name" placeholder="نام خانوادگی (اختیاری)" value="<?= htmlspecialchars($_POST['last_name'] ?? $defaultLastName) ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <input type="text" name="province" required placeholder="استان*" value="<?= htmlspecialchars($_POST['province'] ?? '') ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <input type="text" name="city" required placeholder="شهر*" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <input type="text" name="mobile" required placeholder="شماره موبایل (0912...)*" value="<?= htmlspecialchars($_POST['mobile'] ?? $defaultMobile) ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <input type="text" name="postal_code" required placeholder="کد پستی (۱۰ رقم)*" value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 sm:col-span-6
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 h-11">

                            <textarea name="address" required placeholder="آدرس دقیق پستی (خیابان، کوچه، پلاک، زنگ، واحد)*" rows="2"
                                class="block w-full py-2 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400"><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>

                            <input type="text" name="notes" placeholder="یادداشت یا توضیحات تکمیلی برای سفارش (اختیاری)" value="<?= htmlspecialchars($_POST['notes'] ?? '') ?>"
                                class="block w-full py-1.5 px-3 text-base outline-none dark:outline-none placeholder:text-gray-400 transition-all col-span-12 h-11
                                text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400">
                        </div>
                    </div>

                    <!-- Shipping Method Section -->
                    <div>
                        <span class="flex items-center gap-x-1">
                            <svg class="size-5 mb-1 text-blue-500">
                                <use href="#truck"></use>
                            </svg>
                            <h2 class="font-DanaDemiBold">انتخاب شیوه ارسال</h2>
                        </span>
                        <div class="grid grid-cols-12 gap-3 mt-4">
                            <label class="col-span-12 sm:col-span-6 flex items-center justify-between p-3.5 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-blue-400 dark:hover:border-blue-500 transition-all">
                                <div class="flex items-center gap-x-3">
                                    <input type="radio" name="shipping_method" value="post_express" class="shipping-radio h-4 w-4 text-blue-600 focus:ring-blue-500" checked onchange="updateShipping(70000)">
                                    <span class="font-DanaMedium text-gray-700 dark:text-gray-200">پست پیشتاز (سریع)</span>
                                </div>
                                <span class="font-DanaDemiBold text-blue-600 dark:text-blue-400 text-sm">۷۰,۰۰۰ تومان</span>
                            </label>

                            <label class="col-span-12 sm:col-span-6 flex items-center justify-between p-3.5 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-blue-400 dark:hover:border-blue-500 transition-all">
                                <div class="flex items-center gap-x-3">
                                    <input type="radio" name="shipping_method" value="post_regular" class="shipping-radio h-4 w-4 text-blue-600 focus:ring-blue-500" onchange="updateShipping(20000)">
                                    <span class="font-DanaMedium text-gray-700 dark:text-gray-200">پست سفارشی (معمولی)</span>
                                </div>
                                <span class="font-DanaDemiBold text-gray-600 dark:text-gray-400 text-sm">۲۰,۰۰۰ تومان</span>
                            </label>
                        </div>
                    </div>

                    <!-- Order Items Summary Section -->
                    <div>
                        <h2 class="font-DanaDemiBold text-lg">کالاهای موجود در سفارش (<span data-checkout-count><?= $cartTotals['count'] ?></span> عدد)</h2>
                        <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-700">
                            <?php foreach ($cartTotals['items'] as $item): ?>
                                <div data-checkout-variant="<?= (int)$item['variant_id'] ?>" class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 py-4">
                                    <div class="flex items-center gap-x-4">
                                        <img src="<?= htmlspecialchars($item['image'] ?: './images/svg/shop.png') ?>" class="w-20 h-20 object-cover rounded-lg border border-gray-100 dark:border-gray-700" alt="">
                                        <div class="flex flex-col gap-y-1">
                                            <h3 class="font-DanaDemiBold text-gray-800 dark:text-gray-100 text-base">
                                                <?= htmlspecialchars($item['title'] ?? ($item['product_title'] ?? 'محصول')) ?>
                                            </h3>
                                            <?php if (!empty($item['attributes'])): ?>
                                                <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                                    <?= htmlspecialchars(is_array($item['attributes']) ? implode(' | ', $item['attributes']) : $item['attributes']) ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="text-xs text-gray-400 mt-1">شناسه کالا: <?= htmlspecialchars($item['sku'] ?? ($item['variant_sku'] ?? '—')) ?></span>
                                        </div>
                                    </div>

                                    <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-y-1">
                                        <span class="text-sm text-gray-500 dark:text-gray-400">تعداد: <b class="text-gray-800 dark:text-gray-200"><?= $item['quantity'] ?></b></span>
                                        <span data-checkout-subtotal class="font-DanaDemiBold text-blue-600 dark:text-blue-400 text-base">
                                            <?= number_format($item['final_price'] * $item['quantity']) ?> تومان
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                </div>

                <!-- PRICE BOX / SIDEBAR -->
                <div class="w-full lg:w-1/4 lg:sticky top-5 flex flex-col gap-y-4 rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                    <ul class="child:flex child:items-center child:justify-between space-y-6">
                        <li>
                            <p class="text-gray-600 dark:text-gray-400 text-sm">قیمت کالاها (<span data-checkout-count><?= $cartTotals['count'] ?></span>)</p>
                            <p id="checkout-raw" class="font-DanaMedium text-gray-800 dark:text-gray-200"><?= number_format($cartTotals['raw_total']) ?> تومان</p>
                        </li>
                        <li class="text-red-500 dark:text-red-400 text-sm">
                            <p>سود شما از خرید</p>
                            <p id="checkout-discount" class="font-DanaMedium"><?= number_format($cartTotals['discount_total']) ?> تومان</p>
                        </li>
                        <li>
                            <p class="text-gray-600 dark:text-gray-400 text-sm">هزینه ارسال</p>
                            <p id="shipping-display" class="font-DanaMedium text-gray-800 dark:text-gray-200">۷۰,۰۰۰ تومان</p>
                        </li>
                        <li class="border-t-2 border-dashed border-gray-200 dark:border-gray-700 pt-6">
                            <p class="font-DanaDemiBold text-gray-800 dark:text-gray-100 text-base">مبلغ قابل پرداخت:</p>
                            <p id="total-payable-display" class="font-DanaBold text-blue-600 dark:text-blue-400 text-lg">
                                <?= number_format($cartTotals['payable_total'] + 70000) ?> تومان
                            </p>
                        </li>
                    </ul>

                    <button type="submit"
                        class="w-full mt-4 flex items-center gap-x-2 justify-center bg-blue-500 text-white hover:bg-blue-600 transition-all rounded-lg shadow py-3 font-DanaMedium">
                        ثبت سفارش و پرداخت
                        <svg class="w-5 h-5">
                            <use href="#shopping-bag"></use>
                        </svg>
                    </button>
                    <p class="text-xs text-gray-400 text-center">پرداخت امن از طریق کلیه کارت‌های عضو شتاب</p>
                </div>
            </section>
        </form>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./scripts/app.js"></script>
    <script>
        let basePayable = <?= (float)$cartTotals['payable_total'] ?>;
        document.addEventListener('mini-cart-updated', function(event) {
            const totals = event.detail.totals;
            if (!totals.count) {
                location.replace('shopping-cart.php');
                return;
            }
            const money = amount => Number(amount).toLocaleString('fa-IR') + ' تومان';
            document.querySelectorAll('[data-checkout-count]').forEach(el => el.textContent = totals.count);
            document.querySelectorAll('[data-checkout-variant]').forEach(row => {
                const item = totals.items.find(item => Number(item.variant_id) === Number(row.dataset.checkoutVariant));
                if (!item) {
                    row.remove();
                    return;
                }
                row.querySelector('b').textContent = item.quantity;
                row.querySelector('[data-checkout-subtotal]').textContent = money(item.subtotal);
            });
            document.getElementById('checkout-raw').textContent = money(totals.raw_total);
            document.getElementById('checkout-discount').textContent = money(totals.discount_total);
            basePayable = Number(totals.payable_total);
            document.querySelector('.shipping-radio:checked').dispatchEvent(new Event('change'));
        });
        function updateShipping(cost) {
            const total = basePayable + cost;
            document.getElementById('shipping-display').innerText = cost.toLocaleString('fa-IR') + ' تومان';
            document.getElementById('total-payable-display').innerText = total.toLocaleString('fa-IR') + ' تومان';
        }
    </script>
</body>
</html>
