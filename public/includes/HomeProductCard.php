<!-- PRODUCT ITEM -->
<div class="product-card group">
    <!-- product header -->
    <div class="product-card_header">
        <div class="flex items-center gap-x-2">
            <?php if ($product['is_available']): ?>
            <div class="tooltip">
                <button class="rounded-full p-1.5 app-border app-hover add-to-cart-btn" data-variant-id="<?= $product['variant_id'] ?>" title="افزودن به سبد خرید">
                    <svg class="size-4">
                        <use href="#shopping-cart"></use>
                    </svg>
                </button>
                <div class="tooltiptext">
                    سبد خرید
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($product['has_discount']): ?>
        <span class="product-card_badge"><?= $product['discount_percent'] ?>% تخفیف‌</span>
        <?php endif; ?>
    </div>
    <!-- product img -->
    <a href="product-details.php?id=<?= $product['id'] ?>" class="relative max-w-full">
        <img class="product-card_img group-hover:opacity-0 absolute" src="./<?= htmlspecialchars($product['img1']) ?>"
            alt="<?= htmlspecialchars($product['title']) ?>">
        <img class="product-card_img opacity-0 group-hover:opacity-100"
            src="./<?= htmlspecialchars($product['img2']) ?>" alt="<?= htmlspecialchars($product['title']) ?>">
    </a>
    <!--  product footer -->
    <div class="home-product-card_footer space-y-2">
        <a href="product-details.php?id=<?= $product['id'] ?>" class="product-card_link" title="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($product['title']) ?>
        </a>
        <!-- Rate and Price -->
        <div class="product-card_price-wrapper">
            <!-- RATE -->
            <div class="product-card_rate">
                <?php if ($product['is_available']): ?>
                <span class="flex items-center gap-x-0.5">
                    <svg class="size-4 text-blue-500 mb-0.5">
                        <use href="#rocket"></use>
                    </svg>
                    <p class="text-xs">ارسال امروز</p>
                </span>
                <?php else: ?>
                <span></span>
                <?php endif; ?>
                <span class="text-gray-400 flex items-center text-sm gap-x-0.5">
                    <p><?= number_format($product['rating'] ?? 5.0, 1) ?></p>
                    <svg class="size-4 mb-1">
                        <use href="#star"></use>
                    </svg>
                </span>
            </div>
            <!-- Price -->
            <?php if ($product['is_available']): ?>
            <div class="product-card_price">
                <?php if ($product['has_discount']): ?>
                <del><?= number_format($product['price_num']) ?> <h6>تومان</h6></del>
                <?php endif; ?>
                <p><?= number_format($product['final_price_num']) ?></p>
                <span>تومان</span>
            </div>
            <?php else: ?>
            <strong class="text-red-500 dark:text-red-400 font-DanaDemiBold text-sm">ناموجود</strong>
            <?php endif; ?>
        </div>
    </div>
</div>
