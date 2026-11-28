<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

require_once __DIR__ . '/../helpers/OrderAccess.php';
header('Cache-Control: private, no-store');
$db = Database::connect();

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : (int)($_SESSION['last_order_id'] ?? 0);

$order = requireCustomerOrder($db, $orderId);

// If already paid, redirect to success
if ($order['payment_status'] === 'paid') {
    header('Location: successful-payment.php?order_id=' . $orderId);
    exit;
}

// Fetch order items
$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();
$orderItems = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Handle payment simulation action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_action'])) {
    if ($_POST['payment_action'] === 'success') {
        $trxId = 'TRX-' . rand(100000, 999999);
        $updateStmt = $db->prepare("UPDATE orders SET payment_status = 'paid', status = 'processing', transaction_id = ?, paid_at = NOW() WHERE id = ?");
        $updateStmt->bind_param("si", $trxId, $orderId);
        $updateStmt->execute();

        header('Location: successful-payment.php?order_id=' . $orderId);
        exit;
    } elseif ($_POST['payment_action'] === 'fail') {
        $updateStmt = $db->prepare("UPDATE orders SET payment_status = 'failed' WHERE id = ?");
        $updateStmt->bind_param("i", $orderId);
        $updateStmt->execute();

        header('Location: failed-payment.php?order_id=' . $orderId);
        exit;
    }
}

$pageTitle = 'درگاه پرداخت سفارش ' . $order['order_number'];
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
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="card" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
        </symbol>
        <symbol id="shield-check" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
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
                            پرداخت الکترونیک
                        </span>
                    </div>
                </li>
            </ol>
        </nav>

        <section class="flex flex-col lg:flex-row justify-between items-start gap-4 mt-5">
            <!-- MAIN PAYMENT GATEWAY -->
            <div class="w-full lg:w-3/4 flex flex-col gap-y-4 child:rounded-lg child:bg-white child:dark:bg-gray-800 child:shadow child:p-4">
                
                <!-- Gateway Selector -->
                <div class="w-full flex flex-col">
                    <span class="flex items-center gap-x-2">
                        <a href="checkout.php">
                            <svg class="size-5">
                                <use href="#arrow-right"></use>
                            </svg>
                        </a>
                        <p class="font-DanaDemiBold text-lg">انتخاب درگاه پرداخت شاپرک</p>
                    </span>

                    <p class="text-gray-500 dark:text-gray-400 font-DanaMedium mt-2 mb-4 text-sm">
                        پرداخت از طریق کلیه کارت‌های بانکی عضو شبکه شتاب امکان‌پذیر می‌باشد.
                    </p>

                    <div class="grid grid-cols-12 gap-3 mt-2">
                        <label class="col-span-12 sm:col-span-6 flex items-center justify-between p-4 rounded-lg border-2 border-blue-500 bg-blue-50/50 dark:bg-gray-700/50 cursor-pointer transition-all">
                            <div class="flex items-center gap-x-3">
                                <input type="radio" name="gateway" value="saman" checked class="h-4 w-4 text-blue-600">
                                <div>
                                    <h4 class="font-DanaMedium text-gray-800 dark:text-gray-100">درگاه پرداخت الکترونیک سامان (سپ)</h4>
                                    <p class="text-xs text-gray-400 mt-0.5">سریع‌ترین درگاه شتابی متصل به سیستم بانکی</p>
                                </div>
                            </div>
                            <svg class="size-6 text-blue-500">
                                <use href="#card"></use>
                            </svg>
                        </label>

                        <label class="col-span-12 sm:col-span-6 flex items-center justify-between p-4 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer hover:border-gray-400 transition-all">
                            <div class="flex items-center gap-x-3">
                                <input type="radio" name="gateway" value="mellat" class="h-4 w-4 text-blue-600">
                                <div>
                                    <h4 class="font-DanaMedium text-gray-800 dark:text-gray-100">درگاه به‌پرداخت ملت</h4>
                                    <p class="text-xs text-gray-400 mt-0.5">پشتیبانی پایدار از تمامی کارت‌های شتاب</p>
                                </div>
                            </div>
                            <svg class="size-6 text-gray-400">
                                <use href="#card"></use>
                            </svg>
                        </label>
                    </div>

                    <div class="mt-6 p-4 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 flex items-center gap-x-3">
                        <svg class="size-6 text-green-500 flex-shrink-0">
                            <use href="#shield-check"></use>
                        </svg>
                        <p class="text-xs text-gray-500 dark:text-gray-400 leading-5">
                            این درگاه به سامانه امن پرداخت شاپرک متصل است. در این مرحله جهت تست و تکمیل فرآیند فروشگاه، شبیه‌سازی پرداخت واقعی پیاده‌سازی گردیده است.
                        </p>
                    </div>

                    <!-- Payment Action Form (Simulation) -->
                    <form method="POST" action="payment.php?order_id=<?= $orderId ?>" class="mt-6 flex flex-col sm:flex-row items-center gap-3">
                        <button type="submit" name="payment_action" value="success"
                            class="w-full sm:w-1/2 py-3 px-6 rounded-lg bg-green-500 hover:bg-green-600 text-white font-DanaMedium text-center transition-all shadow-md flex items-center justify-center gap-x-2">
                            <span>تایید و پرداخت موفق (شبیه‌سازی بانکی)</span>
                        </button>

                        <button type="submit" name="payment_action" value="fail"
                            class="w-full sm:w-1/2 py-3 px-6 rounded-lg bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 hover:bg-red-500 hover:text-white font-DanaMedium text-center transition-all">
                            <span>شبیه‌سازی انصراف / پرداخت ناموفق</span>
                        </button>
                    </form>
                </div>

                <!-- Order Details Review -->
                <div>
                    <h3 class="font-DanaDemiBold text-lg">اقلام این سفارش (<?= count($orderItems) ?> ردیف)</h3>
                    <div class="mt-4 divide-y divide-gray-100 dark:divide-gray-700">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="flex items-center justify-between py-3">
                                <div class="flex items-center gap-x-3">
                                    <div class="size-10 rounded-lg bg-blue-50 dark:bg-gray-700 flex items-center justify-center font-DanaBold text-blue-500">
                                        <?= $item['quantity'] ?>×
                                    </div>
                                    <div>
                                        <h4 class="font-DanaMedium text-gray-800 dark:text-gray-200 text-sm"><?= htmlspecialchars($item['product_title']) ?></h4>
                                        <?php if ($item['variant_attributes']): ?>
                                            <p class="text-xs text-gray-400 mt-0.5"><?= htmlspecialchars($item['variant_attributes']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <span class="font-DanaDemiBold text-gray-800 dark:text-gray-200 text-sm">
                                    <?= number_format($item['total_price']) ?> تومان
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- PRICE BOX / SIDEBAR -->
            <div class="w-full lg:w-1/4 lg:sticky top-5 flex flex-col gap-y-4 rounded-lg bg-white dark:bg-gray-800 shadow p-4">
                <div class="border-b border-gray-100 dark:border-gray-700 pb-3">
                    <span class="text-xs text-gray-400">شماره سفارش:</span>
                    <p class="font-DanaBold text-base text-gray-800 dark:text-gray-100 mt-1"><?= htmlspecialchars($order['order_number']) ?></p>
                </div>

                <div class="border-b border-gray-100 dark:border-gray-700 pb-3">
                    <span class="text-xs text-gray-400">تحویل گیرنده:</span>
                    <p class="font-DanaMedium text-sm text-gray-800 dark:text-gray-200 mt-1"><?= htmlspecialchars($order['receiver_name']) ?></p>
                    <p class="text-xs text-gray-400 mt-0.5"><?= htmlspecialchars($order['receiver_mobile']) ?></p>
                </div>

                <ul class="child:flex child:items-center child:justify-between space-y-4 pt-1">
                    <li>
                        <p class="text-gray-500 dark:text-gray-400 text-sm">مجموع اقلام:</p>
                        <p class="font-DanaMedium text-gray-800 dark:text-gray-200"><?= number_format($order['subtotal_amount']) ?> تومان</p>
                    </li>
                    <?php if ($order['discount_amount'] > 0): ?>
                        <li class="text-red-500 text-sm">
                            <p>تخفیف کالاها:</p>
                            <p class="font-DanaMedium"><?= number_format($order['discount_amount']) ?> تومان</p>
                        </li>
                    <?php endif; ?>
                    <li>
                        <p class="text-gray-500 dark:text-gray-400 text-sm">هزینه ارسال:</p>
                        <p class="font-DanaMedium text-gray-800 dark:text-gray-200"><?= number_format($order['shipping_cost']) ?> تومان</p>
                    </li>
                    <li class="border-t border-dashed border-gray-200 dark:border-gray-700 pt-4">
                        <p class="font-DanaDemiBold text-gray-800 dark:text-gray-100">مبلغ نهایی پرداختی:</p>
                        <p class="font-DanaBold text-blue-600 dark:text-blue-400 text-lg">
                            <?= number_format($order['payable_amount']) ?> تومان
                        </p>
                    </li>
                </ul>
            </div>
        </section>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./scripts/app.js"></script>
</body>
</html>
