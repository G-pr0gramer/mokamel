<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$adminName = $_SESSION['user']['fullname'] ?? 'مدیر سیستم';
$firstLetter = mb_substr($adminName, 0, 1, 'UTF-8');
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="theme-color" content="#081528">
  <meta name="description" content="داشبورد مدیریت کارین شاپ">
  <title><?= htmlspecialchars($pageTitle ?? 'پنل مدیریت | کارین شاپ', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase ?? '../public', ENT_QUOTES, 'UTF-8') ?>/styles/style.css">
  <style>
    /* Mobile Responsive Polish for Admin */
    @media (max-width: 1023px) {
      .admin-sidebar {
        position: fixed !important;
        top: 0 !important;
        right: 0 !important;
        bottom: 0 !important;
        z-index: 100 !important;
        width: 280px !important;
        max-width: 85vw !important;
        height: 100vh !important;
        background: var(--surface) !important;
        box-shadow: -10px 0 30px rgba(0,0,0,0.5) !important;
        overflow-y: auto !important;
        transform: translateX(110%) !important;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1) !important;
        display: flex !important;
        flex-direction: column !important;
      }
      .admin-sidebar.is-open {
        transform: translateX(0) !important;
      }
      .sidebar-backdrop {
        position: fixed !important;
        inset: 0 !important;
        background: rgba(0, 0, 0, 0.65) !important;
        backdrop-filter: blur(4px) !important;
        z-index: 90 !important;
        transition: opacity 0.25s ease !important;
      }
      .sidebar-backdrop.is-hidden {
        display: none !important;
      }
      .dashboard-shell {
        margin-right: 0 !important;
        width: 100% !important;
      }
      .mobile-only {
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
      }
    }
    @media (max-width: 768px) {
      .dashboard-content {
        padding: 12px 10px !important;
      }
      .dashboard-header {
        padding: 0 10px !important;
        height: 60px !important;
        gap: 8px !important;
      }
      .search-box {
        display: none !important;
      }
      .panel {
        padding: 14px !important;
        border-radius: 12px !important;
      }
      .panel-heading {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 10px !important;
      }
      .panel-heading form {
        width: 100% !important;
        flex-wrap: wrap !important;
      }
      .panel-heading form input,
      .panel-heading form select {
        width: 100% !important;
      }
      .stats-grid {
        grid-template-columns: 1fr 1fr !important;
        gap: 8px !important;
      }
      .stat-card {
        padding: 12px !important;
        min-height: 95px !important;
      }
      .stat-icon svg {
        width: 22px !important;
        height: 22px !important;
      }
      .stat-copy strong {
        font-size: 15px !important;
      }
      .stat-copy span {
        font-size: 11px !important;
      }
      .stat-card .sparkline {
        display: none !important;
      }
      .responsive-grid-2 {
        grid-template-columns: 1fr !important;
      }
    }
    @media (max-width: 480px) {
      .stats-grid {
        grid-template-columns: 1fr !important;
      }
    }
  </style>
</head>
<body>
  <div id="admin-dashboard" class="theme-dark" dir="rtl">
    <div class="dashboard-shell">
      <header id="dashboard-header" class="dashboard-header">
        <!-- Mobile Menu Toggle Button -->
        <button id="mobile-menu-button" class="icon-button mobile-only" type="button" aria-label="نمایش منو" onclick="openAdminSidebar()">
          <svg style="width: 22px; height: 22px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>

        <button id="refresh-button" class="icon-button refresh-button" type="button" aria-label="بروزرسانی" onclick="window.location.reload()">
          <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 7h-5V2M4 17h5v5"/><path d="M6.1 8a7 7 0 0 1 11.4-2.7L20 7M4 17l2.5 1.7A7 7 0 0 0 17.9 16"/></svg>
        </button>

        <label class="search-box" for="dashboard-search">
          <svg style="width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
          <input id="dashboard-search" type="search" autocomplete="off" placeholder="جستجو در بخش‌های مختلف پنل مدیریت...">
          <kbd>Ctrl + K</kbd>
        </label>

        <div class="header-actions">
          <button id="theme-toggle" class="icon-button desktop-theme-button" type="button" aria-label="تغییر پوسته" onclick="toggleAdminTheme()">
            <svg style="width: 20px; height: 20px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/></svg>
          </button>
          
          <button id="profile-button" class="profile-button" type="button" onclick="window.location.href='settings.php'" style="padding-left: 10px;">
            <span class="avatar"><?= htmlspecialchars($firstLetter) ?></span>
            <span class="profile-copy"><b><?= htmlspecialchars($adminName) ?></b><small>مدیر سیستم</small></span>
            <svg class="profile-chevron" style="width: 16px; height: 16px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
          </button>
        </div>
      </header>

      <script>
        function openAdminSidebar() {
          const sb = document.getElementById('admin-sidebar');
          const bd = document.getElementById('sidebar-backdrop');
          if (sb) sb.classList.add('is-open');
          if (bd) bd.classList.remove('is-hidden');
          document.body.classList.add('menu-open');
        }
        function closeAdminSidebar() {
          const sb = document.getElementById('admin-sidebar');
          const bd = document.getElementById('sidebar-backdrop');
          if (sb) sb.classList.remove('is-open');
          if (bd) bd.classList.add('is-hidden');
          document.body.classList.remove('menu-open');
        }
        function toggleAdminTheme() {
          const el = document.getElementById('admin-dashboard');
          if (!el) return;
          const isDark = el.classList.toggle('theme-dark');
          el.classList.toggle('theme-light', !isDark);
          localStorage.setItem('dashboard-theme', isDark ? 'dark' : 'light');
        }
      </script>
