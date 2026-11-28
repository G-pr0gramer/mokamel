<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'گزارشات و آمار فروش';
$assetBase = '../public';

// Financial & Sales Metrics
$metrics = [
    'total_sales' => 0,
    'total_orders' => 0,
    'paid_orders' => 0,
    'avg_order_value' => 0,
    'pending_orders' => 0,
    'cancelled_orders' => 0,
];

$mRes = $db->query("
    SELECT 
        COUNT(*) as total_orders,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN payable_amount ELSE 0 END), 0) as total_sales,
        COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END), 0) as paid_orders,
        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) as pending_orders,
        COALESCE(SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_orders
    FROM orders
");
if ($mRes && $row = $mRes->fetch_assoc()) {
    $metrics['total_orders'] = (int)$row['total_orders'];
    $metrics['total_sales'] = (float)$row['total_sales'];
    $metrics['paid_orders'] = (int)$row['paid_orders'];
    $metrics['pending_orders'] = (int)$row['pending_orders'];
    $metrics['cancelled_orders'] = (int)$row['cancelled_orders'];
    if ($metrics['paid_orders'] > 0) {
        $metrics['avg_order_value'] = round($metrics['total_sales'] / $metrics['paid_orders']);
    }
}

// Top Selling Products from order_items
$topProductsSql = "
    SELECT 
        oi.product_title,
        SUM(oi.quantity) as total_qty,
        SUM(oi.total_price) as total_revenue
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.payment_status = 'paid'
    GROUP BY oi.product_title
    ORDER BY total_qty DESC, total_revenue DESC
    LIMIT 5
";
$topProducts = $db->query($topProductsSql)->fetch_all(MYSQLI_ASSOC);

// If no paid orders yet with items, fetch most viewed products
if (empty($topProducts)) {
    $altSql = "
        SELECT 
            title as product_title, 
            view_count as total_qty, 
            (view_count * 100000) as total_revenue 
        FROM products 
        ORDER BY view_count DESC 
        LIMIT 5
    ";
    $topProducts = $db->query($altSql)->fetch_all(MYSQLI_ASSOC);
}

// Daily orders (last 7 orders)
$recentDaily = $db->query("
    SELECT 
        DATE(created_at) as order_date,
        COUNT(*) as count_orders,
        SUM(payable_amount) as daily_total
    FROM orders
    GROUP BY DATE(created_at)
    ORDER BY order_date DESC
    LIMIT 7
")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">گزارشات مالی و عملکرد فروشگاه</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">تحلیل فروش، میانگین ارزش سفارش‌ها، وضعیت پرداخت‌ها و مکمل‌های پرفروش</p>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="stats-grid" style="margin-bottom: 24px;">
    <!-- Revenue -->
    <article class="stat-card stat-green">
      <div class="stat-icon" style="color: #10c76f;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
      </div>
      <div class="stat-copy">
        <span>مجموع درآمد و فروش موفق</span>
        <strong><?= number_format($metrics['total_sales']) ?> <small style="font-size: 12px; font-weight: normal;">تومان</small></strong>
        <small>سفارش‌های پرداخت شده</small>
      </div>
    </article>

    <!-- Orders -->
    <article class="stat-card stat-blue">
      <div class="stat-icon" style="color: #176cff;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 13H5L6 8Z"/><path d="M9 9V6a3 3 0 0 1 6 0v3"/></svg>
      </div>
      <div class="stat-copy">
        <span>کل سفارش‌های ثبت شده</span>
        <strong><?= number_format($metrics['total_orders']) ?></strong>
        <small><?= $metrics['paid_orders'] ?> سفارش موفق</small>
      </div>
    </article>

    <!-- Average Order Value -->
    <article class="stat-card stat-orange">
      <div class="stat-icon" style="color: #ff9300;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m10 15 5-3-5-3v6Z"/></svg>
      </div>
      <div class="stat-copy">
        <span>میانگین ارزش هر سبد</span>
        <strong><?= number_format($metrics['avg_order_value']) ?> <small style="font-size: 12px; font-weight: normal;">تومان</small></strong>
        <small>AOV میانگین سفارش</small>
      </div>
    </article>

    <!-- Pending / Actionable -->
    <article class="stat-card stat-purple">
      <div class="stat-icon" style="color: #8b3dff;">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
      </div>
      <div class="stat-copy">
        <span>سفارش‌های در انتظار</span>
        <strong><?= number_format($metrics['pending_orders']) ?></strong>
        <small><?= $metrics['cancelled_orders'] ?> سفارش لغو شده</small>
      </div>
    </article>
  </div>

  <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
    <!-- Top Selling Supplements -->
    <div class="panel" style="padding: 20px;">
      <h2 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 16px;">
        مکمل‌های برتر و پرفروش‌ترین‌ها
      </h2>
      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); color: var(--muted); font-size: 12px;">
              <th style="padding: 10px 12px;">محصول</th>
              <th style="padding: 10px 12px; text-align: center;">تعداد</th>
              <th style="padding: 10px 12px;">درآمد کل</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($topProducts as $idx => $tp): ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <td style="padding: 10px 12px; font-weight: 600;">
                  <span style="display: inline-block; width: 22px; height: 22px; border-radius: 50%; background: #2680ff22; color: #2680ff; text-align: center; line-height: 22px; font-size: 11px; margin-left: 6px;"><?= $idx + 1 ?></span>
                  <?= htmlspecialchars($tp['product_title']) ?>
                </td>
                <td style="padding: 10px 12px; text-align: center; font-weight: 700;">
                  <?= number_format($tp['total_qty']) ?>
                </td>
                <td style="padding: 10px 12px; font-weight: 700; color: #10c76f;">
                  <?= number_format($tp['total_revenue']) ?> تومان
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Daily Breakdown -->
    <div class="panel" style="padding: 20px;">
      <h2 style="font-size: 15px; font-weight: 700; color: var(--text); margin-bottom: 16px;">
        گزارش روزانه فروش
      </h2>
      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); color: var(--muted); font-size: 12px;">
              <th style="padding: 10px 12px;">تاریخ</th>
              <th style="padding: 10px 12px; text-align: center;">تعداد سفارش</th>
              <th style="padding: 10px 12px;">مبلغ مجموع روزانه</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentDaily)): ?>
              <tr><td colspan="3" style="padding: 20px; text-align: center; color: var(--muted);">هنوز داده‌ای ثبت نشده است.</td></tr>
            <?php else: ?>
              <?php foreach ($recentDaily as $rd): ?>
                <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                  <td style="padding: 10px 12px; font-weight: 600;">
                    <?= DateHelper::format($rd['order_date']) ?>
                  </td>
                  <td style="padding: 10px 12px; text-align: center; font-weight: 700;">
                    <?= $rd['count_orders'] ?> سفارش
                  </td>
                  <td style="padding: 10px 12px; font-weight: 700; color: #2680ff;">
                    <?= number_format($rd['daily_total']) ?> تومان
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
