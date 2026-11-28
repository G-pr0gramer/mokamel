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

if ($order['payment_status'] !== 'paid') {
    header('Location: payment.php?order_id=' . $orderId);
    exit;
}

$customerName = $order['receiver_name'] ?: ($_SESSION['user']['fullname'] ?? '');

$pageTitle = 'پرداخت موفق | فروشگاه مکمل اصل';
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
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="check-circle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
            <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container my-10">
        <!-- Breadcrumb -->
        <nav class="flex mb-8" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-2 rtl:space-x-reverse">
                <li class="inline-flex items-center">
                    <a href="index.php" class="inline-flex items-center text-sm gap-x-1 text-gray-700 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white">
                        <svg class="w-4 h-4 mb-0.5">
                            <use href="#home" />
                        </svg>
                        صفحه اصلی
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <a href="shopping-cart.php" class="ms-1 text-sm text-gray-700 hover:text-blue-600 md:ms-2 dark:text-gray-400 dark:hover:text-white">سبد خرید</a>
                    </div>
                </li>
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <span class="ms-1 text-sm text-gray-500 md:ms-2 dark:text-gray-400">پرداخت موفق</span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- SUCCESSFUL PAYMENT CARD -->
        <section class="w-full flex items-center justify-center my-8">
            <div class="relative w-full max-w-xl bg-white dark:bg-gray-800 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 pt-12 pb-5 px-6 flex flex-col items-center gap-y-4 text-gray-700 dark:text-gray-200">
                <span class="absolute -top-7 w-14 h-14 rounded-full bg-white dark:bg-gray-800 flex items-center justify-center shadow">
                    <svg class="w-12 h-12 text-green-500">
                        <use href="#check-circle" />
                    </svg>
                </span>

                <h2 class="text-green-500 text-xl font-DanaDemiBold">پرداخت شما موفقیت‌آمیز بود!</h2>
                <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 text-center font-DanaMedium">سفارش شما در سیستم ثبت شد و به‌زودی توسط انبار پردازش و ارسال خواهد گردید.</p>
                
                <span class="w-full border-b border-gray-200 dark:border-gray-700 my-1"></span>

                <div class="w-full flex flex-col divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">شماره سفارش:</span>
                        <span class="font-DanaDemiBold text-gray-800 dark:text-gray-100"><?= htmlspecialchars($order['order_number'] ?? 'ORD-00000') ?></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">درگاه پرداخت:</span>
                        <span class="font-DanaMedium text-gray-700 dark:text-gray-300">بانک سامان (سپ)</span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">تاریخ و زمان تراکنش:</span>
                        <span class="font-DanaMedium text-gray-700 dark:text-gray-300">
                            <?= $order ? DateHelper::format($order['paid_at'] ?: $order['created_at'], true) : DateHelper::format('now', true) ?>
                        </span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">کد پیگیری تراکنش:</span>
                        <span class="font-DanaDemiBold text-blue-500"><?= htmlspecialchars($order['transaction_id'] ?? 'TRX-173849') ?></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">مبلغ پرداخت شده:</span>
                        <span class="font-DanaDemiBold text-green-500">
                            <?= $order ? number_format($order['payable_amount']) : '۰' ?> تومان
                        </span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">تحویل گیرنده:</span>
                        <span class="font-DanaMedium text-gray-700 dark:text-gray-300"><?= htmlspecialchars($order['receiver_name'] ?? '—') ?></span>
                    </div>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-gray-500 dark:text-gray-400">وضعیت پرداخت:</span>
                        <span class="text-green-500 font-DanaDemiBold">پرداخت موفق</span>
                    </div>
                </div>

                <div class="w-full mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                    <a href="index.php" class="flex-1 w-full py-2 flex items-center justify-center rounded-lg bg-blue-500 text-white hover:bg-blue-600 transition-all font-DanaMedium text-sm shadow">
                        بازگشت به فروشگاه
                    </a>
                    <a href="dashboard-orders.php" class="flex-1 w-full py-2 flex items-center justify-center rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 transition-all font-DanaMedium text-sm">
                        پیگیری سفارش‌ها
                    </a>
                </div>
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
