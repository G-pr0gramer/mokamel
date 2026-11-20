<?php
// خط مربوط به احراز هویت پروژه خودتان را در صورت نیاز اینجا نگه دارید.
 require 'auth.php';

$pageTitle = 'داشبورد';
$assetBase = '../public';
require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main id="dashboard-content" class="dashboard-content">
  <section id="statistics-section" class="stats-grid" aria-label="آمار کلی"></section>

  <section class="dashboard-grid-primary">
    <article id="recent-orders-card" class="panel orders-panel">
      <div class="panel-heading">
        <h2>آخرین سفارش‌ها</h2>
        <button class="view-all-button" type="button">مشاهده همه</button>
      </div>
      <div id="orders-list" class="orders-list"></div>
    </article>

    <article id="sales-chart-card" class="panel sales-panel">
      <div class="panel-heading">
        <h2>نمودار فروش <small id="selected-period">(۷ روز اخیر)</small></h2>
        <select id="sales-period-filter" aria-label="بازه زمانی نمودار">
          <option>۷ روز اخیر</option>
          <option>۳۰ روز اخیر</option>
          <option>سال جاری</option>
        </select>
      </div>
      <div class="chart-legend"><i></i>فروش (تومان)</div>
      <div id="sales-chart" class="chart-wrap" aria-label="نمودار فروش">
        <div class="chart-ylabels"><span>۸۰M</span><span>۶۰M</span><span>۴۰M</span><span>۲۰M</span><span>۰</span></div>
        <svg viewBox="0 0 640 245" preserveAspectRatio="none" role="img">
          <defs>
            <linearGradient id="area" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#176cff" stop-opacity=".45"></stop>
              <stop offset="1" stop-color="#176cff" stop-opacity="0"></stop>
            </linearGradient>
          </defs>
          <g class="grid-lines">
            <path d="M0 25H640M0 75H640M0 125H640M0 175H640M0 225H640"></path>
            <path d="M80 0V225M170 0V225M260 0V225M350 0V225M440 0V225M530 0V225M620 0V225"></path>
          </g>
          <path class="chart-area" d="M0 178 C55 145 75 90 135 98 S200 155 260 128 S325 52 380 72 S445 148 510 135 S570 30 640 42 L640 225 L0 225Z"></path>
          <path class="chart-line" d="M0 178 C55 145 75 90 135 98 S200 155 260 128 S325 52 380 72 S445 148 510 135 S570 30 640 42"></path>
          <g class="chart-dots">
            <circle cx="0" cy="178" r="5"></circle><circle cx="215" cy="143" r="5"></circle>
            <circle cx="315" cy="78" r="5"></circle><circle cx="640" cy="42" r="5"></circle>
          </g>
        </svg>
        <div class="chart-tooltip"><b>دوشنبه</b><span>فروش: ۶۳,۴۰۰,۰۰۰ تومان</span></div>
        <div class="chart-xlabels"><span>جمعه</span><span>شنبه</span><span>یکشنبه</span><span>دوشنبه</span><span>سه‌شنبه</span><span>چهارشنبه</span><span>امروز</span></div>
      </div>
    </article>
  </section>

  <section class="dashboard-grid-secondary">
    <article id="latest-articles-card" class="panel compact-panel">
      <div class="panel-heading"><h2>آخرین مقالات</h2><button class="view-all-button" type="button">مشاهده همه</button></div>
      <div id="articles-list"></div>
    </article>

    <article id="order-status-card" class="panel status-panel">
      <div class="panel-heading"><h2>وضعیت سفارش‌ها</h2></div>
      <div class="status-content">
        <div class="donut-chart"><div><strong>۱۲۸</strong><span>کل سفارش‌ها</span></div></div>
        <ul>
          <li><i class="green"></i>پرداخت شده <b>۷۸ (۶۱٪)</b></li>
          <li><i class="orange"></i>در انتظار پرداخت <b>۲۴ (۱۹٪)</b></li>
          <li><i class="red"></i>لغو شده <b>۱۵ (۱۲٪)</b></li>
          <li><i class="blue"></i>در حال پردازش <b>۱۱ (۸٪)</b></li>
        </ul>
      </div>
    </article>

    <article id="top-products-card" class="panel products-panel">
      <div class="panel-heading"><h2>محصولات پرفروش</h2><button class="view-all-button" type="button">مشاهده همه</button></div>
      <div id="products-list"></div>
    </article>
  </section>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
