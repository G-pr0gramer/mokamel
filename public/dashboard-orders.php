<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

require_once __DIR__ . '/../helpers/OrderAccess.php';
header('Cache-Control: private, no-store');
$db = Database::connect();

// Resolve current authenticated user
$authUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
$currentUser = null;
if ($authUserId) {
    $uStmt = $db->prepare("SELECT id, fullname, mobile, email, role FROM users WHERE id = ? LIMIT 1");
    if ($uStmt) {
        $uStmt->bind_param("i", $authUserId);
        $uStmt->execute();
        $currentUser = $uStmt->get_result()->fetch_assoc();
        if ($currentUser) {
            $_SESSION['user'] = $currentUser;
            $_SESSION['user_id'] = (int)$currentUser['id'];
        }
    }
}
$orders = customerOrders($db);

// Preload items for each order
$orderItemsMap = [];
if (!empty($orders)) {
    $orderIds = array_column($orders, 'id');
    $inClause = implode(',', array_map('intval', $orderIds));
    $itemsQuery = $db->query("SELECT * FROM order_items WHERE order_id IN ($inClause) ORDER BY id ASC");
    if ($itemsQuery) {
        while ($item = $itemsQuery->fetch_assoc()) {
            $orderItemsMap[$item['order_id']][] = $item;
        }
    }
}

$pageTitle = 'سفارش‌های من | فروشگاه مکمل اصل';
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
        <symbol id="document" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
        </symbol>
        <symbol id="squares" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
        </symbol>
        <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
        </symbol>
        <symbol id="heart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
        </symbol>
        <symbol id="map" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
        </symbol>
        <symbol id="cog" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
        </symbol>
        <symbol id="arrow-left-end" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
        </symbol>
    </svg>

    <!-- HEADER -->
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container relative my-8">
        <div class="flex flex-col lg:flex-row gap-x-8 mt-5">
            <?php 
            $activePage = 'orders';
            $user = $currentUser;
            require __DIR__ . '/includes/UserSidebar.php'; 
            ?>

            <!-- MAIN CONTENT -->
            <div class="lg:w-3/4 w-full">
                <div class="flex flex-col shadow rounded-lg p-5 dark:bg-gray-800 bg-white">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-4">
                        <span class="flex items-center gap-x-2">
                            <img src="./images/svg/status-delivered.svg" class="w-8 h-8" alt="">
                            <h2 class="font-DanaDemiBold text-lg text-gray-800 dark:text-gray-100">تاریخچه سفارش‌های من</h2>
                        </span>
                        <span class="text-sm text-gray-400 font-DanaMedium">
                            تعداد کل سفارش‌ها: <b class="text-blue-500"><?= count($orders) ?></b>
                        </span>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="text-center py-12">
                            <p class="text-gray-500 dark:text-gray-400 font-DanaMedium text-base">تاکنون سفارشی ثبت نشده است.</p>
                            <a href="shop.php" class="inline-block mt-4 px-6 py-2 bg-blue-500 text-white rounded-lg text-sm font-DanaMedium hover:bg-blue-600 transition-all">
                                شروع خرید از فروشگاه
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="relative mt-5 overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table class="w-full text-sm text-right text-gray-500 dark:text-gray-400">
                                <thead class="text-xs text-gray-700 bg-gray-100 dark:bg-gray-900 dark:text-gray-200">
                                    <tr>
                                        <th scope="col" class="px-5 py-3.5">شماره سفارش و اقلام</th>
                                        <th scope="col" class="px-5 py-3.5">تاریخ ثبت</th>
                                        <th scope="col" class="px-5 py-3.5">مبلغ کل</th>
                                        <th scope="col" class="px-5 py-3.5">وضعیت پرداخت</th>
                                        <th scope="col" class="px-5 py-3.5">وضعیت ارسال</th>
                                        <th scope="col" class="px-5 py-3.5 text-center">عملیات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <?php
                                        $items = $orderItemsMap[$order['id']] ?? [];
                                        $firstItemTitle = !empty($items) ? $items[0]['product_title'] : 'محصولات سفارش';
                                        $otherCount = count($items) - 1;

                                        // Payment Status Map
                                        $payStatusMap = [
                                            'paid' => ['label' => 'پرداخت شده', 'class' => 'text-green-500 bg-green-50 dark:bg-green-950/40'],
                                            'unpaid' => ['label' => 'در انتظار پرداخت', 'class' => 'text-yellow-600 bg-yellow-50 dark:bg-yellow-950/40'],
                                            'failed' => ['label' => 'ناموفق', 'class' => 'text-red-500 bg-red-50 dark:bg-red-950/40'],
                                            'refunded' => ['label' => 'مرجوعی', 'class' => 'text-gray-500 bg-gray-100 dark:bg-gray-700']
                                        ];
                                        $payStatus = $payStatusMap[$order['payment_status']] ?? ['label' => $order['payment_status'], 'class' => 'text-gray-500'];

                                        // Shipping Status Map
                                        $shipStatusMap = [
                                            'pending' => ['label' => 'در انتظار بررسی', 'class' => 'text-gray-500'],
                                            'processing' => ['label' => 'در حال پردازش انبار', 'class' => 'text-blue-500'],
                                            'shipped' => ['label' => 'ارسال شده', 'class' => 'text-indigo-500'],
                                            'delivered' => ['label' => 'تحویل داده شده', 'class' => 'text-green-500'],
                                            'cancelled' => ['label' => 'لغو شده', 'class' => 'text-red-500']
                                        ];
                                        $shipStatus = $shipStatusMap[$order['status']] ?? ['label' => $order['status'], 'class' => 'text-gray-500'];
                                        ?>
                                        <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50 transition-all">
                                            <th scope="row" class="px-5 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                                <div class="flex flex-col gap-y-1">
                                                    <span class="font-DanaBold text-blue-600 dark:text-blue-400"><?= htmlspecialchars($order['order_number']) ?></span>
                                                    <span class="text-xs text-gray-500 dark:text-gray-400 font-DanaMedium">
                                                        <?= htmlspecialchars($firstItemTitle) ?>
                                                        <?php if ($otherCount > 0): ?>
                                                            <span class="text-xs text-gray-400">(و <?= $otherCount ?> قلم دیگر)</span>
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                            </th>
                                            <td class="px-5 py-4 text-xs font-DanaMedium">
                                                <?= DateHelper::format($order['created_at'], true) ?>
                                            </td>
                                            <td class="px-5 py-4 font-DanaDemiBold text-gray-800 dark:text-gray-200">
                                                <?= number_format($order['payable_amount']) ?> تومان
                                            </td>
                                            <td class="px-5 py-4">
                                                <span class="px-2.5 py-1 rounded text-xs font-DanaMedium <?= $payStatus['class'] ?>">
                                                    <?= $payStatus['label'] ?>
                                                </span>
                                            </td>
                                            <td class="px-5 py-4">
                                                <span class="text-xs font-DanaMedium <?= $shipStatus['class'] ?>">
                                                    <?= $shipStatus['label'] ?>
                                                </span>
                                            </td>
                                            <td class="px-5 py-4 text-center">
                                                <?php if ($order['payment_status'] !== 'paid'): ?>
                                                    <a href="payment.php?order_id=<?= $order['id'] ?>" class="inline-block px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white text-xs rounded transition-all font-DanaMedium shadow">
                                                        پرداخت آنلاین
                                                    </a>
                                                <?php else: ?>
                                                    <a href="successful-payment.php?order_id=<?= $order['id'] ?>" class="inline-block px-3 py-1 bg-green-50 dark:bg-green-950/40 text-green-600 dark:text-green-400 border border-green-200 dark:border-green-800 text-xs rounded transition-all font-DanaMedium">
                                                        مشاهده رسید
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./scripts/app.js"></script>
    <script src="./scripts/dashboard.js"></script>
</body>
</html>
