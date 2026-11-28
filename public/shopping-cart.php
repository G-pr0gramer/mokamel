<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/CartService.php';

$db = Database::connect();
$totals = CartService::getTotals($db);
$cartItems = $totals['items'];
$cartCount = $totals['count'];
$rawTotal = $totals['raw_total'];
$discountTotal = $totals['discount_total'];
$payableTotal = $totals['payable_total'];
?>
<!doctype html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/vite.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>سبد خرید | کارین شاپ</title>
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
    <!-- ALL ICONS -->
    <svg class="hidden">
        <symbol id="shield" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
        </symbol>
        <symbol id='trash' xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
        </symbol>
        <symbol id="plus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </symbol>
        <symbol id="minus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
        </symbol>
        <symbol id="x-mark" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </symbol>
        <symbol id="truck" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
        </symbol>
        <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
        </symbol>
        <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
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
                <li aria-current="page">
                    <div class="flex items-center">
                        <svg class="rtl:rotate-180 w-3 h-3 text-gray-400 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4" />
                        </svg>
                        <span class="ms-1 text-sm text-gray-500 md:ms-2 dark:text-gray-400">سبد خرید</span>
                    </div>
                </li>
            </ol>
        </nav>

        <!-- Shopping Cart Container -->
        <div id="cart-empty-message" class="<?= empty($cartItems) ? 'block' : 'hidden' ?> my-16 py-16 bg-white dark:bg-gray-800 rounded-2xl shadow text-center">
            <div class="flex flex-col items-center justify-center gap-y-4">
                <div class="p-6 bg-blue-50 dark:bg-gray-700 rounded-full text-blue-600 dark:text-blue-400">
                    <svg class="size-16"><use href="#shopping-bag" /></svg>
                </div>
                <h3 class="text-xl font-DanaDemiBold text-gray-800 dark:text-gray-200">سبد خرید شما خالی است!</h3>
                <p class="text-gray-500 dark:text-gray-400 text-sm">می‌توانید برای مشاهده محصولات و مکمل‌های ورزشی به فروشگاه بروید.</p>
                <a href="shop.php" class="mt-4 px-6 py-2.5 bg-blue-600 text-white rounded-xl font-DanaMedium hover:bg-blue-700 transition-all shadow-lg shadow-blue-500/30">
                    مشاهده محصولات فروشگاه
                </a>
            </div>
        </div>

        <section id="cart-content-section" class="<?= empty($cartItems) ? 'hidden' : 'flex' ?> flex-col lg:flex-row justify-between items-start gap-4 child:rounded-lg child:bg-white child:dark:bg-gray-800 child:shadow child:p-4 mt-5">
            <!-- Products list -->
            <div class="w-full lg:w-3/4 flex flex-col gap-y-6">
                <!-- Shopping cart header -->
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                    <span class="flex items-center gap-x-2">
                        <h2 class="font-DanaMedium text-xl text-gray-800 dark:text-gray-100">سبد خرید شما</h2>
                        <p class="text-gray-400 font-Dana" id="cart-header-count">(<?= $cartCount ?> کالا)</p>
                    </span>
                    <button type="button" id="cart-clear-all-btn" class="flex items-center gap-x-1 text-red-500 hover:text-red-700 transition-colors cursor-pointer text-sm font-DanaMedium">
                        <span>حذف همه</span>
                        <svg class="w-5 h-5"><use href="#trash"></use></svg>
                    </button>
                </div>

                <!-- Product items -->
                <div class="w-full flex flex-col gap-y-4 divide-y divide-gray-100 dark:divide-gray-700" id="cart-items-wrapper">
                    <?php foreach ($cartItems as $item): ?>
                    <div class="w-full pt-4 flex justify-between relative cart-row-item" data-variant-id="<?= $item['variant_id'] ?>">
                        <div class="flex flex-col sm:flex-row items-center gap-6 w-full">
                            <!-- Image and quantity buttons -->
                            <div class="flex w-fit flex-col items-center">
                                <a href="product-details.php?id=<?= $item['product_id'] ?>" class="w-32 h-28 flex-center">
                                    <img src="./<?= htmlspecialchars($item['image']) ?>" class="object-contain h-full max-h-28" alt="<?= htmlspecialchars($item['title']) ?>">
                                </a>
                                <div class="flex items-center justify-between gap-x-1 rounded-lg border border-gray-200 dark:border-white/20 py-1 px-2 mt-3">
                                    <button type="button" class="w-5 h-5 flex-center text-green-600 cart-row-inc" data-variant-id="<?= $item['variant_id'] ?>" <?= $item['can_increase'] ? '' : 'disabled' ?>>
                                        <svg class="w-4 h-4"><use href="#plus"></use></svg>
                                    </button>
                                    <input type="number" min="1" value="<?= $item['quantity'] ?>"
                                           class="w-8 text-center text-base bg-transparent font-DanaMedium focus:outline-none cart-row-qty-input"
                                           data-variant-id="<?= $item['variant_id'] ?>">
                                    <button type="button" class="w-5 h-5 flex-center text-red-500 cart-row-dec" data-variant-id="<?= $item['variant_id'] ?>">
                                        <svg class="w-4 h-4"><use href="#minus"></use></svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Details -->
                            <div class="flex flex-col gap-y-3 flex-1">
                                <h3 class="font-DanaMedium text-base text-gray-800 dark:text-gray-100 line-clamp-2">
                                    <a href="product-details.php?id=<?= $item['product_id'] ?>" class="hover:text-blue-600 transition-colors">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </a>
                                </h3>

                                <ul class="space-y-2 text-sm text-gray-500 dark:text-gray-400">
                                    <?php if (!empty($item['attributes'])): ?>
                                    <li class="flex items-center gap-x-1.5 font-Dana">
                                        <span class="size-2 rounded-full bg-blue-500 inline-block"></span>
                                        <p><?= htmlspecialchars($item['attributes']) ?></p>
                                    </li>
                                    <?php endif; ?>
                                    <li class="flex items-center gap-x-1.5">
                                        <svg class="w-4 h-4 text-green-500"><use href="#shield"></use></svg>
                                        <p>تضمین اصالت ۱۰۰٪ فیزیکی</p>
                                    </li>
                                    <li class="flex items-center gap-x-1.5">
                                        <svg class="w-4 h-4 text-blue-500"><use href="#truck"></use></svg>
                                        <p>آماده ارسال فوری از انبار</p>
                                    </li>
                                </ul>

                                <div class="flex items-center justify-between mt-2 pt-2 border-t border-gray-50 dark:border-gray-700/50">
                                    <div class="flex items-center gap-x-1 text-gray-700 dark:text-gray-300 font-DanaMedium">
                                        <span class="text-xs text-gray-400">قیمت نهایی:</span>
                                        <p class="font-DanaDemiBold text-lg text-blue-600 dark:text-blue-400 cart-row-subtotal">
                                            <?= number_format($item['subtotal']) ?>
                                        </p>
                                        <span class="text-xs font-Dana">تومان</span>
                                    </div>
                                    <button type="button" class="text-gray-400 hover:text-red-500 p-1.5 rounded-lg transition-colors cart-row-remove-btn"
                                            data-variant-id="<?= $item['variant_id'] ?>" title="حذف کالا">
                                        <svg class="w-5 h-5"><use href="#x-mark"></use></svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Price Summary Box -->
            <div class="w-full lg:w-1/4 lg:sticky top-5 flex flex-col gap-y-4">
                <h3 class="font-DanaDemiBold text-lg text-gray-800 dark:text-gray-100 pb-2 border-b border-gray-100 dark:border-gray-700">
                    خلاصه فاکتور
                </h3>

                <ul class="space-y-4 text-sm font-Dana">
                    <li class="flex items-center justify-between text-gray-600 dark:text-gray-300">
                        <p>قیمت کل اقلام (<span id="summary-items-count"><?= $cartCount ?></span> کالا)</p>
                        <p><span id="summary-raw-total"><?= number_format($rawTotal) ?></span> تومان</p>
                    </li>
                    <li class="flex items-center justify-between text-red-500">
                        <p>مجموع تخفیف‌ها</p>
                        <p><span id="summary-discount-total"><?= number_format($discountTotal) ?></span> تومان</p>
                    </li>
                    <li class="border-t-2 border-dashed border-gray-200 dark:border-gray-700 pt-4 flex items-center justify-between font-DanaDemiBold text-base text-gray-800 dark:text-gray-100">
                        <p>مبلغ قابل پرداخت:</p>
                        <p class="text-blue-600 dark:text-blue-400 text-lg"><span id="summary-payable-total"><?= number_format($payableTotal) ?></span> تومان</p>
                    </li>
                </ul>

                <a href="checkout.php"
                   class="w-full mt-4 flex items-center gap-x-2 justify-center bg-blue-600 text-white hover:bg-blue-700 transition-all rounded-xl shadow-lg shadow-blue-500/20 py-3 font-DanaMedium text-base">
                    <span>تایید و تکمیل سفارش</span>
                    <svg class="w-5 h-5"><use href="#shopping-bag"></use></svg>
                </a>

                <div class="mt-2 text-xs text-gray-400 flex items-center gap-x-1.5">
                    <span class="size-2 rounded-full bg-green-500"></span>
                    <p>هزینه ارسال در مرحله پرداخت محاسبه خواهد شد.</p>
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
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const cartContent = document.getElementById('cart-content-section');
        const emptyMessage = document.getElementById('cart-empty-message');
        const headerCount = document.getElementById('cart-header-count');
        const summaryCount = document.getElementById('summary-items-count');
        const summaryRaw = document.getElementById('summary-raw-total');
        const summaryDiscount = document.getElementById('summary-discount-total');
        const summaryPayable = document.getElementById('summary-payable-total');

        function updateCartUI(data) {
            // Header drawer updates
            const badgeWrapper = document.getElementById('header-cart-badge-wrapper');
            const badgeCount = document.getElementById('header-cart-count');
            const miniHeaderCount = document.getElementById('mini-cart-header-count');
            const miniPayable = document.getElementById('mini-cart-total-payable');

            const count = data.totals ? data.totals.count : data.count;
            (data.items || []).forEach(item => {
                const increaseButton = document.querySelector(`.cart-row-inc[data-variant-id="${Number(item.variant_id)}"]`);
                if (increaseButton) increaseButton.disabled = !item.can_increase;
            });
            if (badgeCount) badgeCount.textContent = count;
            if (badgeWrapper) badgeWrapper.style.display = count > 0 ? 'flex' : 'none';
            if (miniHeaderCount) miniHeaderCount.textContent = '(' + count + ' مورد)';

            if (headerCount) headerCount.textContent = '(' + count + ' کالا)';
            if (summaryCount) summaryCount.textContent = count;

            if (data.totals) {
                if (summaryRaw) summaryRaw.textContent = Number(data.totals.raw_total).toLocaleString();
                if (summaryDiscount) summaryDiscount.textContent = Number(data.totals.discount_total).toLocaleString();
                if (summaryPayable) summaryPayable.textContent = Number(data.totals.payable_total).toLocaleString();
                if (miniPayable) miniPayable.innerHTML = Number(data.totals.payable_total).toLocaleString() + ' <span class="font-Dana text-sm">تومان</span>';
            }

            if (count === 0) {
                if (cartContent) cartContent.classList.add('hidden');
                if (emptyMessage) emptyMessage.classList.remove('hidden');
            }
        }

        document.addEventListener('mini-cart-updated', function(event) {
            const data = event.detail;
            updateCartUI(data);
            document.querySelectorAll('.cart-row-item').forEach(row => {
                const item = data.items.find(item => Number(item.variant_id) === Number(row.dataset.variantId));
                if (!item) {
                    row.remove();
                    return;
                }
                row.querySelector('.cart-row-qty-input').value = item.quantity;
                row.querySelector('.cart-row-subtotal').textContent = Number(item.subtotal).toLocaleString();
            });
        });

        function callCartApi(action, variantId, qty) {
            return fetch('api/cart.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: action, variant_id: variantId, quantity: qty })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateCartUI(data);
                    window.updateHeaderMiniCart(data);
                } else {
                    alert(data.message || 'خطا در عملیات سبد خرید.');
                }
                return data;
            });
        }

        // Increase quantity
        document.querySelectorAll('.cart-row-inc').forEach(btn => {
            btn.addEventListener('click', function() {
                const vid = this.getAttribute('data-variant-id');
                const row = document.querySelector(`.cart-row-item[data-variant-id="${vid}"]`);
                const input = row.querySelector('.cart-row-qty-input');
                const newQty = (parseInt(input.value) || 1) + 1;
                callCartApi('update', vid, newQty).then(data => {
                    if (data.success) {
                        input.value = newQty;
                        const item = data.items.find(i => i.variant_id == vid);
                        if (item) {
                            row.querySelector('.cart-row-subtotal').textContent = Number(item.subtotal).toLocaleString();
                        }
                    }
                });
            });
        });

        // Decrease quantity
        document.querySelectorAll('.cart-row-dec').forEach(btn => {
            btn.addEventListener('click', function() {
                const vid = this.getAttribute('data-variant-id');
                const row = document.querySelector(`.cart-row-item[data-variant-id="${vid}"]`);
                const input = row.querySelector('.cart-row-qty-input');
                let current = parseInt(input.value) || 1;
                if (current > 1) {
                    const newQty = current - 1;
                    callCartApi('update', vid, newQty).then(data => {
                        if (data.success) {
                            input.value = newQty;
                            const item = data.items.find(i => i.variant_id == vid);
                            if (item) {
                                row.querySelector('.cart-row-subtotal').textContent = Number(item.subtotal).toLocaleString();
                            }
                        }
                    });
                } else {
                    // Remove if 1
                    if (confirm('آیا می‌خواهید این محصول را از سبد خرید حذف کنید؟')) {
                        callCartApi('remove', vid, 0).then(data => {
                            if (data.success) {
                                row.remove();
                            }
                        });
                    }
                }
            });
        });

        // Remove item
        document.querySelectorAll('.cart-row-remove-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const vid = this.getAttribute('data-variant-id');
                const row = document.querySelector(`.cart-row-item[data-variant-id="${vid}"]`);
                if (confirm('آیا از حذف این کالا مطمئن هستید؟')) {
                    callCartApi('remove', vid, 0).then(data => {
                        if (data.success) {
                            row.remove();
                        }
                    });
                }
            });
        });

        // Clear all
        const clearAllBtn = document.getElementById('cart-clear-all-btn');
        clearAllBtn?.addEventListener('click', function() {
            if (confirm('آیا از حذف تمام اقلام سبد خرید مطمئن هستید؟')) {
                callCartApi('clear', 0, 0).then(data => {
                    if (data.success) {
                        const wrapper = document.getElementById('cart-items-wrapper');
                        if (wrapper) wrapper.innerHTML = '';
                        updateCartUI({ count: 0, totals: { count: 0, raw_total: 0, discount_total: 0, payable_total: 0 } });
                    }
                });
            }
        });
    });
    </script>
</body>
</html>
