<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#081528">
  <meta name="description" content="داشبورد مدیریت بارق شاپ">
  <title><?= htmlspecialchars($pageTitle ?? 'پنل مدیریت | بارق شاپ', ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="<?= htmlspecialchars($assetBase ?? '../public', ENT_QUOTES, 'UTF-8') ?>/styles/style.css">
</head>
<body>
  <div id="admin-dashboard" class="theme-dark" dir="rtl">
    <div class="dashboard-shell">
      <header id="dashboard-header" class="dashboard-header">
        <button id="mobile-menu-button" class="icon-button mobile-only" type="button" aria-label="نمایش منو" data-icon="menu"></button>
        <button id="refresh-button" class="icon-button refresh-button" type="button" aria-label="بروزرسانی" data-icon="refresh"></button>

        <label class="search-box" for="dashboard-search">
          <span data-icon="search"></span>
          <input id="dashboard-search" type="search" autocomplete="off" placeholder="جستجو در پنل مدیریت...">
          <kbd>Ctrl + K</kbd>
        </label>

        <div class="header-actions">
          <button id="theme-toggle" class="icon-button desktop-theme-button" type="button" aria-label="تغییر پوسته" data-icon="sun"></button>
          <button id="notification-button" class="icon-button notification-button" type="button" aria-label="اعلان‌ها">
            <span data-icon="bell"></span>
            <b>۳</b>
          </button>
          <button id="profile-button" class="profile-button" type="button">
            <span class="avatar">م</span>
            <span class="profile-copy"><b>بردیا اعتماد</b><small>مدیر سیستم</small></span>
            <span class="profile-chevron" data-icon="chevron"></span>
          </button>
        </div>
      </header>
