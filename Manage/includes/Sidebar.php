<?php
require_once __DIR__ . '/../../config/Database.php';

$currentPage = basename($_SERVER['PHP_SELF'] ?? '');

// Get pending counts for badges
$pendingOrdersCount = 0;
$pendingReviewsCount = 0;
try {
    $db_sidebar = Database::connect();
    $poRes = $db_sidebar->query("SELECT COUNT(*) as c FROM orders WHERE status = 'pending'");
    if ($poRes) {
        $pendingOrdersCount = (int)$poRes->fetch_assoc()['c'];
    }
    $prRes = $db_sidebar->query("SELECT COUNT(*) as c FROM product_reviews WHERE status = 0");
    if ($prRes) {
        $pendingReviewsCount = (int)$prRes->fetch_assoc()['c'];
    }
} catch (Throwable $e) {}

$isProductsActive = in_array($currentPage, ['products.php', 'product-create.php', 'product-edit.php', 'categories.php', 'brands.php', 'attributes.php', 'product-variants.php']);
?>
<button id="sidebar-backdrop" class="sidebar-backdrop is-hidden" type="button" aria-label="بستن منو" onclick="closeAdminSidebar()"></button>

<aside id="admin-sidebar" class="admin-sidebar">
  <div class="brand-row">
    <button class="icon-button mobile-only sidebar-close-button" type="button" aria-label="بستن منو" onclick="closeAdminSidebar()">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
    </button>
    <div style="display: flex; align-items: center; gap: 10px;">
      <div style="width: 36px; height: 36px; border-radius: 10px; background: linear-gradient(135deg, #176cff, #6c5ce7); display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 18px;">ک</div>
      <div>
        <h1 style="font-size: 15px; font-weight: 700; color: var(--text); margin: 0;">کارین شاپ</h1>
        <span style="font-size: 11px; color: var(--muted);">پنل مدیریت مکمل‌های ورزشی</span>
      </div>
    </div>
  </div>

  <nav id="main-navigation" class="sidebar-nav" aria-label="منوی اصلی">
    <!-- Dashboard -->
    <a href="dashboard.php" class="nav-item <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="6" height="6" rx="1"/><rect x="14" y="4" width="6" height="6" rx="1"/><rect x="4" y="14" width="6" height="6" rx="1"/><rect x="14" y="14" width="6" height="6" rx="1"/></svg>
      <span>داشبورد</span>
    </a>

    <!-- Products Group -->
    <div class="nav-group">
      <button class="nav-item product-menu-button <?= $isProductsActive ? 'active' : '' ?>" type="button">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v9"/></svg>
        <span>محصولات</span>
        <svg class="nav-chevron <?= $isProductsActive ? 'expanded' : '' ?>" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
      </button>
      <div class="sub-nav <?= $isProductsActive ? '' : 'is-collapsed' ?>">
        <a href="products.php" class="<?= $currentPage === 'products.php' ? 'active' : '' ?>" style="<?= $currentPage === 'products.php' ? 'color: #176cff; font-weight: 700;' : '' ?>">همه محصولات</a>
        <a href="product-create.php" class="<?= $currentPage === 'product-create.php' ? 'active' : '' ?>" style="<?= $currentPage === 'product-create.php' ? 'color: #176cff; font-weight: 700;' : '' ?>">افزودن محصول جدید</a>
        <a href="attributes.php" class="<?= in_array($currentPage, ['attributes.php', 'product-variants.php']) ? 'active' : '' ?>" style="<?= in_array($currentPage, ['attributes.php', 'product-variants.php']) ? 'color: #176cff; font-weight: 700;' : '' ?>">ویژگی‌ها (طعم و وزن)</a>
        <a href="categories.php" class="<?= $currentPage === 'categories.php' ? 'active' : '' ?>" style="<?= $currentPage === 'categories.php' ? 'color: #176cff; font-weight: 700;' : '' ?>">دسته‌بندی‌ها</a>
        <a href="brands.php" class="<?= $currentPage === 'brands.php' ? 'active' : '' ?>" style="<?= $currentPage === 'brands.php' ? 'color: #176cff; font-weight: 700;' : '' ?>">برندها</a>
      </div>
    </div>

    <!-- Orders -->
    <a href="orders.php" class="nav-item <?= in_array($currentPage, ['orders.php', 'order-details.php']) ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
      <span>سفارش‌ها</span>
      <?php if ($pendingOrdersCount > 0): ?>
        <b class="nav-badge" style="background: #ff9300;"><?= $pendingOrdersCount ?></b>
      <?php endif; ?>
    </a>

    <!-- Users / Customers -->
    <a href="users.php" class="nav-item <?= $currentPage === 'users.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>مشتریان و کاربران</span>
    </a>

    <!-- Reviews -->
    <a href="reviews.php" class="nav-item <?= $currentPage === 'reviews.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3 1.7-5A7 7 0 0 1 3 12V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/></svg>
      <span>دیدگاه‌ها و نظرات</span>
      <?php if ($pendingReviewsCount > 0): ?>
        <b class="nav-badge"><?= $pendingReviewsCount ?></b>
      <?php endif; ?>
    </a>

    <!-- Articles / Blog -->
    <a href="articles.php" class="nav-item <?= $currentPage === 'articles.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h8"/></svg>
      <span>مقالات و وبلاگ</span>
    </a>

    <!-- Coupons -->
    <a href="coupons.php" class="nav-item <?= $currentPage === 'coupons.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="7" cy="7" r="2"/><circle cx="17" cy="17" r="2"/><path d="m19 5-14 14"/></svg>
      <span>کدهای تخفیف</span>
    </a>

    <!-- Reports -->
    <a href="reports.php" class="nav-item <?= $currentPage === 'reports.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>
      <span>گزارشات و آمار فروش</span>
    </a>

    <!-- Settings -->
    <a href="settings.php" class="nav-item <?= $currentPage === 'settings.php' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 1 1-14 0 7 7 0 0 1 14 0ZM12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
      <span>تنظیمات فروشگاه</span>
    </a>

    <!-- Storefront Link -->
    <a href="../public/index.php" target="_blank" class="nav-item" style="margin-top: 15px; border: 1px dashed var(--line); color: #176cff;">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
      <span>مشاهده فروشگاه</span>
    </a>
  </nav>

  <button id="logout-button" class="logout-button" type="button" onclick="window.location.href='logout.php'">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/></svg>
    خروج از حساب
  </button>
</aside>
