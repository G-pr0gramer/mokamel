<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../services/CartService.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

if (!isset($db) || !$db) {
    $db = Database::connect();
}

require_once __DIR__ . '/../services/StorefrontCategories.php';
$headerCategories = $storefrontCategories ?? getStorefrontCategories($db);

// Fetch brands for menu
$headerBrandsQuery = $db->query("SELECT id, title, slug FROM brands WHERE status = 1 ORDER BY id ASC LIMIT 8");
$headerBrands = [];
if ($headerBrandsQuery) {
    while ($bRow = $headerBrandsQuery->fetch_assoc()) {
        $headerBrands[] = $bRow;
    }
}

// Cart summary
$headerCartTotals = CartService::getTotals($db);
$cartCount = (int)$headerCartTotals['count'];
$cartItems = $headerCartTotals['items'];
$cartPayable = (float)$headerCartTotals['payable_total'];

// Auth User Resolver
$authUser = null;
$authUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
if ($authUserId) {
    $uStmt = $db->prepare("SELECT id, fullname, mobile, email, role, status FROM users WHERE id = ? LIMIT 1");
    if ($uStmt) {
        $uStmt->bind_param("i", $authUserId);
        $uStmt->execute();
        $authUser = $uStmt->get_result()->fetch_assoc();
        if ($authUser && (int)$authUser['status'] === 1) {
            $_SESSION['user'] = $authUser;
            $_SESSION['user_id'] = (int)$authUser['id'];
        } else {
            $authUser = null;
            unset($_SESSION['user'], $_SESSION['user_id']);
        }
    }
}
// Fetch Shop Settings
$siteSettings = [];
$settingsQuery = $db->query("SELECT key_name, value FROM settings");
if ($settingsQuery) {
    while ($sRow = $settingsQuery->fetch_assoc()) {
        $siteSettings[$sRow['key_name']] = $sRow['value'];
    }
}
$shopTitle = !empty($siteSettings['shop_title']) ? $siteSettings['shop_title'] : 'کارین شاپ - مرجع تخصصی مکمل‌های ورزشی و اورجینال';
$shopPhone = !empty($siteSettings['shop_phone']) ? $siteSettings['shop_phone'] : '021-88990011';
$shopEmail = !empty($siteSettings['shop_email']) ? $siteSettings['shop_email'] : 'info@karinshop.ir';
$shopAddress = !empty($siteSettings['shop_address']) ? $siteSettings['shop_address'] : 'تهران، سعادت‌آباد، میدان کاج، مجتمع ورزشی کارین';
?>
<link rel="stylesheet" href="./styles/storefront-components.css?v=<?= filemtime(__DIR__ . '/styles/storefront-components.css') ?>">
<!-- MASTER SVG SPRITE -->
<svg class="hidden" style="display:none;" aria-hidden="true">
    <symbol id="arrow-left-circle" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 9-3 3m0 0 3 3m-3-3h7.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
    </symbol>
    <symbol id="star" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" />
    </symbol>
    <symbol id="arrows-up-down" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5" />
    </symbol>
    <symbol id="rocket" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 0 1-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 0 0 6.16-12.12A14.98 14.98 0 0 0 9.631 8.41m5.96 5.96a14.926 14.926 0 0 1-5.841 2.58m-.119-8.54a6 6 0 0 0-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 0 0-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 0 1-2.448-2.448 14.9 14.9 0 0 1 .06-.312m-2.24 2.39a4.493 4.493 0 0 0-1.757 4.306 4.493 4.493 0 0 0 4.306-1.758M16.5 9a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z" />
    </symbol>
    <symbol id="mobile" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
    </symbol>
    <symbol id="tv" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 20.25h12m-7.5-3v3m3-3v3m-10.125-3h17.25c.621 0 1.125-.504 1.125-1.125V4.875c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125Z" />
    </symbol>
    <symbol id="tag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
    </symbol>
    <symbol id="tablet" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5h3m-6.75 2.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-15a2.25 2.25 0 0 0-2.25-2.25H6.75A2.25 2.25 0 0 0 4.5 4.5v15a2.25 2.25 0 0 0 2.25 2.25Z" />
    </symbol>
    <symbol id="headphone" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <path stroke="currentColor" stroke-linejoin="round" stroke-width="1.5" d="M20 16v-4a8 8 0 1 0-16 0v4m16 0v2a2 2 0 0 1-2 2h-2v-6h2a2 2 0 0 1 2 2ZM4 16v2a2 2 0 0 0 2 2h2v-6H6a2 2 0 0 0-2 2Z" />
    </symbol>
    <symbol id="arrow" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
    </symbol>
    <symbol id="arrow-up-right" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 19.5 15-15m0 0H8.25m11.25 0v11.25" />
    </symbol>
    <symbol id="search" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
    </symbol>
    <symbol id="arrow-left-end" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
    </symbol>
    <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
    </symbol>
    <symbol id="shopping-cart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 0 0-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 0 0-16.536-1.84M7.5 14.25 5.106 5.272M6 20.25a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Zm12.75 0a.75.75 0 1 1-1.5 0 .75.75 0 0 1 1.5 0Z" />
    </symbol>
    <symbol id="moon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
    </symbol>
    <symbol id="sun" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
    </symbol>
    <symbol id="user" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
    </symbol>
    <symbol id="heart" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
    </symbol>
    <symbol id="chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
    </symbol>
    <symbol id="chevron-left" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
    </symbol>
    <symbol id="x-mark" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
    </symbol>
    <symbol id="fire" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15.362 5.214A8.252 8.252 0 0 1 12 21 8.25 8.25 0 0 1 6.038 7.047 8.287 8.287 0 0 0 9 9.601a8.983 8.983 0 0 1 3.361-6.867 8.21 8.21 0 0 0 3 2.48Z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 18a3.75 3.75 0 0 0 .495-7.468 5.99 5.99 0 0 0-1.925 3.547 5.975 5.975 0 0 1-2.133-1.001A3.75 3.75 0 0 0 12 18Z" />
    </symbol>
    <symbol id="bars" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
    </symbol>
    <symbol id="squares" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
    </symbol>
    <symbol id="check-badge" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z" />
    </symbol>
    <symbol id="check-circle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
        <path fill-rule="evenodd" d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z" clip-rule="evenodd" />
    </symbol>
    <symbol id="x-circle" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-6">
        <path fill-rule="evenodd" d="M12 2.25c-5.385 0-9.75 4.365-9.75 9.75s4.365 9.75 9.75 9.75 9.75-4.365 9.75-9.75S17.385 2.25 12 2.25Zm-1.72 6.97a.75.75 0 1 0-1.06 1.06L10.94 12l-1.72 1.72a.75.75 0 1 0 1.06 1.06L12 13.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L13.06 12l1.72-1.72a.75.75 0 1 0-1.06-1.06L12 10.94l-1.72-1.72Z" clip-rule="evenodd" />
    </symbol>
    <symbol id="phone" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
    </symbol>
    <symbol id="home" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
    </symbol>
    <symbol id="plus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
    </symbol>
    <symbol id="minus" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14" />
    </symbol>
    <symbol id="envelope" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
    </symbol>
    <symbol id="cog" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
    </symbol>
    <symbol id="shield" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
    </symbol>
    <symbol id="trash" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
    </symbol>
    <symbol id="truck" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
    </symbol>
    <symbol id="arrow-path-rounded-square" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 12c0-1.232-.046-2.453-.138-3.662a4.006 4.006 0 0 0-3.7-3.7 48.678 48.678 0 0 0-7.324 0 4.006 4.006 0 0 0-3.7 3.7c-.017.22-.032.441-.046.662M4.5 12c0 1.232.046 2.453.138 3.662a4.006 4.006 0 0 0 3.7 3.7 48.656 48.656 0 0 0 7.324 0 4.006 4.006 0 0 0 3.7-3.7c.017-.22.032-.441.046-.662M4.5 12h3m-3 0 1.5-1.5m-1.5 1.5 1.5 1.5m15 0h-3m3 0-1.5-1.5m1.5 1.5-1.5 1.5" />
    </symbol>
    <symbol id="calender-day" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
    </symbol>
    <symbol id="truke" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
    </symbol>
    <symbol id="instagram" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <path fill="currentColor" fill-rule="evenodd" d="M3 8a5 5 0 0 1 5-5h8a5 5 0 0 1 5 5v8a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5V8Zm5-3a3 3 0 0 0-3 3v8a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V8a3 3 0 0 0-3-3H8Zm7.597 2.214a1 1 0 0 1 1-1h.01a1 1 0 1 1 0 2h-.01a1 1 0 0 1-1-1ZM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm-5 3a5 5 0 1 1 10 0 5 5 0 0 1-10 0Z" clip-rule="evenodd" />
    </symbol>
    <symbol id="whatsapp" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
        <path fill="currentColor" fill-rule="evenodd" d="M12 4a8 8 0 0 0-6.895 12.06l.569.718-.697 2.359 2.32-.648.379.243A8 8 0 1 0 12 4ZM2 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10a9.96 9.96 0 0 1-5.016-1.347l-4.948 1.382 1.426-4.829-.006-.007-.033-.055A9.958 9.958 0 0 1 2 12Z" clip-rule="evenodd" />
    </symbol>
    <symbol id="linkedin" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
        <path fill-rule="evenodd" d="M12.51 8.796v1.697a3.738 3.738 0 0 1 3.288-1.684c3.455 0 4.202 2.16 4.202 4.97V19.5h-3.2v-5.072c0-1.21-.244-2.766-2.128-2.766-1.827 0-2.139 1.317-2.139 2.676V19.5h-3.19V8.796h3.168ZM7.2 6.106a1.61 1.61 0 0 1-.988 1.483 1.595 1.595 0 0 1-1.743-.348A1.607 1.607 0 0 1 5.6 4.5a1.601 1.601 0 0 1 1.6 1.606Z" clip-rule="evenodd" />
        <path d="M7.2 8.809H4V19.5h3.2V8.809Z" />
    </symbol>
    <symbol id="youtube" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
        <path fill-rule="evenodd" d="M21.7 8.037a4.26 4.26 0 0 0-.789-1.964 2.84 2.84 0 0 0-1.984-.839c-2.767-.2-6.926-.2-6.926-.2s-4.157 0-6.928.2a2.836 2.836 0 0 0-1.983.839 4.225 4.225 0 0 0-.79 1.965 30.146 30.146 0 0 0-.2 3.206v1.5a30.12 30.12 0 0 0 .2 3.206c.094.712.364 1.39.784 1.972.604.536 1.38.837 2.187.848 1.583.151 6.731.2 6.731.2s4.161 0 6.928-.2a2.844 2.844 0 0 0 1.985-.84 4.27 4.27 0 0 0 .787-1.965 30.12 30.12 0 0 0 .2-3.206v-1.516a30.672 30.672 0 0 0-.202-3.206Zm-11.692 6.554v-5.62l5.4 2.819-5.4 2.801Z" clip-rule="evenodd" />
    </symbol>
</svg>
<header class="header">
        <!-- Desktop -->
        <div class="container mt-5 hidden flex-col gap-y-6 lg:flex">
            <!-- TOPBAR -->
            <div class="flex-between">
                <!-- Search Box -->
                <div class="relative z-20">
                    <!-- INPUT -->
                    <div
                        class="search-btn-open flex gap-x-2 app-border bg-gray-50 dark:bg-gray-700 p-1 rounded-full cursor-pointer ring-blue-400 w-84 transition-all">
                        <svg class="size-6 p-1.5 flex-center text-gray-100 bg-blue-600 rounded-full w-9 h-9">
                            <use href="#search" />
                        </svg>
                        <input placeholder="جستجو در کارین..." type="text">
                    </div>
                    <!-- Search Modal -->
                    <div class="search-modal space-y-4">
                        <!-- Result -->
                        <div>
                            <span class="flex items-center text-sm gap-x-1 text-gray-600 dark:text-gray-200">
                                <p>نتیجه جستجو : <span class="font-DanaMedium text-blue-400">iphone</span></p>
                            </span>
                            <ul
                                class="pt-4 text-gray-500 dark:text-gray-300 flex flex-col gap-y-4 child:flex-between child:cursor-pointer">
                                <li>
                                    <a href="#" class="flex items-center gap-x-2">
                                        <svg class="size-5">
                                            <use href="#search" />
                                        </svg>
                                        آیفون 14
                                    </a>
                                    <svg class="size-4">
                                        <use href="#arrow-up-right" />
                                    </svg>
                                </li>
                                <li>
                                    <a href="#" class="flex items-center gap-x-2">
                                        <svg class="size-5">
                                            <use href="#search" />
                                        </svg>
                                        قاب آیفون
                                    </a>
                                    <svg class="size-4">
                                        <use href="#arrow-up-right" />
                                    </svg>
                                </li>
                                <li>
                                    <a href="#" class="flex items-center gap-x-2">
                                        <svg class="size-5">
                                            <use href="#search" />
                                        </svg>
                                        کاور ایفون 16
                                    </a>
                                    <svg class="size-4">
                                        <use href="#arrow-up-right" />
                                    </svg>
                                </li>
                            </ul>
                        </div>
                        <!-- Trend -->
                        <div class="pt-4">
                            <span class="flex items-center gap-x-1 text-sm text-gray-500 dark:text-gray-200">
                                <svg class="size-4">
                                    <use href="#fire" />
                                </svg>
                                <p>جستجو های پرطرفدار :</p>
                            </span>
                            <ul class="w-full flex items-center gap-1.5 mt-3 child:search-modal-list-item">
                                <li>
                                    <a href="#">#آیفون</a>
                                </li>
                                <li>
                                    <a href="#">#لپ تاپ</a>
                                </li>
                                <li>
                                    <a href="#">#هدفون</a>
                                </li>
                                <li>
                                    <a href="#">#هلدر</a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <!-- Logo -->
                <a href="index.php" class="flex flex-col text-center ml-20">
                    <span class="font-MorabbaMedium text-4xl flex items-center">
                        <span class="text-blue-500">کارین</span> شاپ
                    </span>
                    <p class="font-DanaMedium text-gray-400 text-xs mt-1">مرجع تخصصی مکمل‌های ورزشی و اورجینال</p>
                </a>
                <!--  Action -->
                <div class="flex items-center gap-x-3">
                    <?php if ($authUser): ?>
                        <!-- Account Btn -->
                        <div class="group relative flex-center py-2 px-4 app-border rounded-full app-hover delay-75">
                            <a href="profile.php" class="flex items-center gap-x-1 font-DanaMedium text-sm">
                                <svg class="size-5 text-blue-500">
                                    <use href="#user" />
                                </svg>
                                <span><?= htmlspecialchars($authUser['fullname']) ?></span>
                            </a>
                            <div class="absolute dark:border-none border border-gray-100 w-52 p-2 bg-white text-gray-900 dark:text-gray-100 flex flex-col gap-y-2 opacity-0 invisible group-hover:opacity-100 group-hover:visible group-hover:top-12 transition-all delay-100 dark:bg-gray-700 top-20 rounded-lg text-sm shadow child:transition-all duration-300 child:py-2 child:px-2.5 z-30 child:rounded-lg child:w-full font-DanaMedium">
                                <div class="px-2.5 py-1 text-xs border-b border-gray-100 dark:border-gray-600 text-gray-500 dark:text-gray-300">
                                    <p class="font-DanaDemiBold text-gray-800 dark:text-gray-100"><?= htmlspecialchars($authUser['fullname']) ?></p>
                                    <p class="font-Dana text-gray-400 mt-0.5"><?= htmlspecialchars($authUser['mobile']) ?></p>
                                </div>
                                <a href="dashboard-orders.php" class="flex items-center gap-x-2 hover:bg-blue-500 hover:text-gray-100">
                                    <svg class="size-5">
                                        <use href="#shopping-bag"></use>
                                    </svg>
                                    <span>سفارشات من</span>
                                </a>
                                <a href="profile.php" class="flex items-center gap-x-2 hover:bg-blue-500 hover:text-gray-100">
                                    <svg class="size-5">
                                        <use href="#user"></use>
                                    </svg>
                                    <span>اطلاعات حساب</span>
                                </a>
                                <?php if ($authUser['role'] === 'admin'): ?>
                                <a href="../Manage/index.php" class="flex items-center gap-x-2 text-blue-500 hover:bg-blue-500 hover:text-gray-100">
                                    <svg class="size-5">
                                        <use href="#squares"></use>
                                    </svg>
                                    <span>پنل مدیریت فروشگاه</span>
                                </a>
                                <?php endif; ?>
                                <a href="logout.php" class="flex items-center gap-x-2 text-red-500 hover:bg-red-500 hover:text-gray-100">
                                    <svg class="size-5">
                                        <use href="#arrow-left-end"></use>
                                    </svg>
                                    <span>خروج از حساب</span>
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Guest Login Button -->
                        <a href="login.php" class="flex items-center gap-x-2 py-2 px-4 app-border rounded-full app-hover text-sm font-DanaMedium transition-all">
                            <svg class="size-5">
                                <use href="#user" />
                            </svg>
                            <span>ورود | ثبت‌نام</span>
                        </a>
                    <?php endif; ?>
                    <!-- Toggle theme -->
                    <button class="toggle-theme flex-center p-2 app-border rounded-full app-hover">
                        <svg class="inline-block dark:hidden size-6">
                            <use href="#moon" />
                        </svg>
                        <svg class="hidden dark:inline size-6">
                            <use href="#sun" />
                        </svg>
                    </button>
                    <!-- Shoping cart -->
                    <button class="flex-center p-2 bg-blue-600 text-gray-100 rounded-full open-cart relative">
                        <svg class="size-6">
                            <use href="#shopping-bag" />
                        </svg>
                        <?php if ($cartCount > 0): ?>
                        <span class="absolute -top-1 -right-1 flex h-4 w-4" id="header-cart-badge-wrapper">
                            <span
                                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-600 opacity-75"></span>
                            <span
                                class="relative inline-flex rounded-full h-4 w-4 bg-red-500 text-xs pt-1 flex-center text-white" id="header-cart-count"><?= $cartCount ?></span>
                        </span>
                        <?php else: ?>
                        <span class="absolute -top-1 -right-1 flex h-4 w-4" style="display:none;" id="header-cart-badge-wrapper">
                            <span
                                class="relative inline-flex rounded-full h-4 w-4 bg-red-500 text-xs pt-1 flex-center text-white" id="header-cart-count">0</span>
                        </span>
                        <?php endif; ?>
                    </button>
                    <!-- Cart -->
                    <div class="cart ">
                        <!-- HEADER -->
                        <div
                            class="flex items-center justify-between pb-2 border-b-2 border-gray-200 dark:border-gray-600 text-gray-800 dark:text-gray-300">
                            <h2 class="font-DanaMedium text-lg">سبد خرید <span class="text-sm text-gray-400 font-Dana" id="mini-cart-header-count">
                                    (<?= $cartCount ?>
                                    مورد)</span></h2>
                            <svg class="size-5 cursor-pointer close-cart mb-.5">
                                <use href="#x-mark" />
                            </svg>
                        </div>
                        <template id="mini-cart-stepper">
                            <div class="mini-cart-stepper font-DanaMedium" role="group" aria-label="تعداد محصول">
                                <button type="button" data-step="1" aria-label="افزایش تعداد">
                                    <span aria-hidden="true">+</span>
                                </button>
                                <span data-value></span>
                                <button type="button" data-step="-1" aria-label="کاهش تعداد">
                                    <span aria-hidden="true">−</span>
                                </button>
                            </div>
                        </template>
                        <p id="mini-cart-message" class="text-xs font-Dana" role="status"></p>
                        <div class="flex flex-col divide-y-2 divide-gray-200 dark:divide-gray-600 my-4 overflow-y-auto max-h-[60vh]" id="mini-cart-items-container">
                            <?php if (empty($cartItems)): ?>
                            <div class="py-10 text-center text-gray-400 font-Dana">
                                <p>سبد خرید شما در حال حاضر خالی است.</p>
                            </div>
                            <?php else: ?>
                                <?php foreach ($cartItems as $cItem): ?>
                                <div class="mini-cart-item py-4" data-variant-id="<?= $cItem['variant_id'] ?>">
                                    <!-- img -->
                                    <div class="mini-cart-thumbnail">
                                        <img src="./<?= htmlspecialchars($cItem['image']) ?>" alt="<?= htmlspecialchars($cItem['title']) ?>">
                                    </div>
                                    <!-- detail -->
                                    <div class="mini-cart-item-details">
                                        <h2 class="font-DanaMedium line-clamp-2 text-sm">
                                            <a href="product-details.php?id=<?= $cItem['product_id'] ?>"><?= htmlspecialchars($cItem['title']) ?></a>
                                        </h2>
                                        <?php if (!empty($cItem['attributes'])): ?>
                                        <p class="text-xs text-gray-400 font-Dana line-clamp-1"><?= htmlspecialchars($cItem['attributes']) ?></p>
                                        <?php endif; ?>
                                        <div class="mini-cart-item-actions">
                                            <div data-mini-qty="<?= (int)$cItem['quantity'] ?>" data-can-increase="<?= $cItem['can_increase'] ? '1' : '0' ?>"></div>
                                            <p class="mini-cart-item-price text-blue-500 dark:text-blue-400 font-DanaMedium"><?= number_format($cItem['subtotal']) ?> <span class="font-Dana text-xs">تومان</span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <!-- FOOTER -->
                        <div
                            class="w-[90%] fixed bottom-2 flex items-center justify-between border-t-2 border-gray-200 dark:border-gray-600 pt-4 bg-white dark:bg-gray-800">
                            <div>
                                <p class="text-gray-500 dark:text-gray-300 text-sm">مبلغ قابل پرداخت :</p>
                                <p class="text-lg text-blue-500 dark:text-blue-400 font-DanaDemiBold" id="mini-cart-total-payable">
                                    <?= number_format($cartPayable) ?>
                                    <span class="font-Dana text-sm">تومان</span>
                                </p>
                            </div>
                            <a href="shopping-cart.php"
                                class="py-2 px-4 bg-blue-600 flex-center hover:bg-blue-700 transition-all rounded-lg text-gray-200">
                                مشاهده سبد خرید
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- NAVBAR -->
            <div class="storefront-navbar relative flex-between h-16 bg-gray-900 dark:bg-gray-800 rounded-full text-gray-200 px-10">
                <!-- MENU -->
                <ul class="flex items-center gap-x-8">
                    <li class="menu-item">
                        <a href="index.php" class="menu-item_link">
                            صفحه اصلی
                        </a>
                    </li>
                    <!-- MENU ITEM --- Mega Menu -->
                    <li class="menu-item megamenu-link">
                        <a href="" class="menu-item_link flex items-center justify-center gap-x-1">
                            دسته بندی ها
                            <svg class="size-4">
                                <use href="#chevron" />
                            </svg>
                        </a>
                        <div
                            class="megamenu">
                            <!-- RIGHT MENU -->
                            <ul class="megamenu_category">
                                <?php foreach ($headerCategories as $idx => $hCat): ?>
                                <li class="megamenu_category-item <?= $idx === 0 ? 'active' : '' ?>">
                                    <svg class="w-5 h-5">
                                        <use href="#squares"></use>
                                    </svg>
                                    <a href="shop.php?category=<?= urlencode($hCat['slug']) ?>"><?= htmlspecialchars($hCat['title']) ?></a>
                                </li>
                                <?php endforeach; ?>
                            </ul>

                            <div class="megamenu_left">
                               <a href="shop.php" class="text-blue-400 flex items-center gap-x-0.5 text-sm mb-4">
                                مشاهده همه محصولات
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                               </a>
                                <ul class="megamenu_left-item active">
                                   <div class="megamenu_left-menu">
                                    <h2 class="megamenu_left-title">برندهای برتر مکمل :</h2>
                                    <?php foreach ($headerBrands as $hBrand): ?>
                                    <li>
                                        <a href="shop.php?brand=<?= urlencode($hBrand['slug']) ?>"><?= htmlspecialchars($hBrand['title']) ?></a>
                                    </li>
                                    <?php endforeach; ?>
                                   </div>
                                   <div class="megamenu_left-menu">
                                    <h2 class="megamenu_left-title">دسته‌بندی‌های مکمل :</h2>
                                    <?php foreach ($headerCategories as $hCat): ?>
                                    <li>
                                        <a href="shop.php?category=<?= urlencode($hCat['slug']) ?>"><?= htmlspecialchars($hCat['title']) ?></a>
                                    </li>
                                    <?php endforeach; ?>
                                   </div>
                                </ul>
                            </div>
                        </div>
                    </li>

                    <li class="menu-item">
                        <a href="shop.php" class="menu-item_link">
                            فروشگاه
                        </a>
                    </li>
                    <li class="menu-item">
                        <a href="articles.php" class="menu-item_link">
                            وبلاگ
                        </a>
                    </li>
                    <!-- MENU ITEM --- Solid submenu -->
                    <li class="menu-item group">
                        <a class="menu-item_link cursor-pointer">
                            منوی ساده
                            <svg class="size-4 group-hover:rotate-180 duration-300">
                                <use href="#chevron" />
                            </svg>
                        </a>
                        <ul class="solid-menu">
                            <li>
                                <a href="aboute-us.html">درباره ما</a>
                            </li>
                            <li>
                                <a href="questions.html">سوالات متداول</a>
                            </li>
                            <li>
                                <a href="contact-us.html">تماس با ما</a>
                            </li>
                            <li class="solid-submenu_link">
                                <a href="#">صفحات</a>
                                <svg class="size-4 rotate-90 duration-300">
                                    <use href="#chevron" />
                                </svg>
                                <ul class="solid-submenu">
                                    <li>
                                        <a href="shop.php">فروشگاه</a>
                                    </li>
                                    <li>
                                        <a href="product-details.php">جزئیات محصول</a>
                                    </li>
                                    <li>
                                        <a href="dashboard-orders.php">پنل کاربری</a>
                                    </li>
                                    <li>
                                        <a href="shopping-cart.php">سبد خرید</a>
                                    </li>
                                    <li>
                                        <a href="login.html">صفحه ورود</a>
                                    </li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
                <!-- Addres -->
                <div class="relative">
                    <button class="flex items-center gap-x-1 citylist-open">
                        <svg class="size-6">
                            <use href="#map" />
                        </svg>
                        <p>آدرس خود را انتخاب کنید</p>
                    </button>
                    <div class="citylist-menu z-30">
                        <!-- Search city -->
                        <button class="flex bg-gray-200 dark:bg-gray-700 gap-x-1 w-full items-center p-2 rounded-lg">
                            <svg class="size-6 text-gray-400">
                                <use href="#search" />
                            </svg>
                            <input type="text" class="w-full placeholder:text-gray-400" placeholder="جستجوی شهر...">
                        </button>
                        <h2 class="my-3 pr-1.5 font-DanaMedium">شهرهای پرتکرار :</h2>
                        <!-- City list -->
                        <ul class="city-list">
                            <li>
                                <a href="#">
                                    <svg class="size-5">
                                        <use href="#map" />
                                    </svg>
                                    تهران
                                </a>
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                            </li>
                            <li>
                                <a href="#">
                                    <svg class="size-5">
                                        <use href="#map" />
                                    </svg>
                                    اصفهان
                                </a>
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                            </li>
                            <li>
                                <a href="#">
                                    <svg class="size-5">
                                        <use href="#map" />
                                    </svg>
                                    مشهد
                                </a>
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                            </li>
                            <li>
                                <a href="#">
                                    <svg class="size-5">
                                        <use href="#map" />
                                    </svg>
                                    شیراز
                                </a>
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                            </li>
                            <li>
                                <a href="#">
                                    <svg class="size-5">
                                        <use href="#map" />
                                    </svg>
                                    تبریز
                                </a>
                                <svg class="size-4 rotate-90">
                                    <use href="#chevron" />
                                </svg>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Mobile -->
        <div class="flex justify-center lg:hidden">
            <!-- Top Navbar -->
            <nav
                class="absolute top-0 inset-x-0 w-full h-16 px-4 shadow-sm dark:bg-gray-800 flex items-center justify-between">
                <!-- Menu -->
                <button class="open-menu-mobile flex-center p-2 app-border rounded-full">
                    <svg class=" size-6">
                        <use href="#bars" />
                    </svg>
                </button>
                <div class="mobile-menu z-50 flex flex-col">
                    <!--  MENU MOBILE header -->
                    <div class="flex w-full items-center justify-between border-b-normal pb-4">
                        <a href="index.php" class="text-xl font-MorabbaMedium">
                            <span class="text-blue-500">کارین</span> شاپ
                        </a>
                        <button class="close-menu-mobile">
                            <svg class="size-5 text-gray-500 dark:text-gray-200">
                                <use href="#x-mark" />
                            </svg>
                        </button>
                    </div>
                    <!-- MENU MOBILE CATEGORY & ACTION  -->
                    <ul class="flex flex-col gap-y-2 text-gray-800 dark:text-gray-100 mt-4">
                        <li>
                            <span class="open-category mobile-menu-item">
                                <svg class="size-5">
                                    <use href="#squares" />
                                </svg>
                                <a href="#">دسته بندی</a>
                            </span>
                            <!-- MENU CATEGORY SLIDE -->
                            <div class="category-slide">
                                <div class=" w-full border-b-normal pb-4">
                                    <span class="close-category-slide flex items-center gap-x-1 cursor-pointer">
                                        <svg class="size-4">
                                            <use href="#arrow" />
                                        </svg>
                                        دسته بندی
                                    </span>
                                </div>
                                <ul class="space-y-2 pt-4">
                                    <?php foreach ($headerCategories as $hCat): ?>
                                    <li>
                                        <a href="shop.php?category=<?= urlencode($hCat['slug']) ?>" class="flex items-center gap-x-3 rounded-lg p-2 bg-gray-100 dark:bg-gray-900">
                                            <span class="w-12 h-12 flex-center shrink-0">
                                                <?php if ($hCat['image'] !== null): ?>
                                                <img src="./<?= htmlspecialchars($hCat['image'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-contain" alt="" loading="lazy">
                                                <?php else: ?>
                                                <svg class="size-6 text-gray-400" aria-hidden="true"><use href="#squares" /></svg>
                                                <?php endif; ?>
                                            </span>
                                            <span><?= htmlspecialchars($hCat['title']) ?></span>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </li>
                        <?php if ($authUser): ?>
                            <li class="mobile-menu-item">
                                <svg class="size-5 text-blue-500"><use href="#user" /></svg>
                                <a href="profile.php"><?= htmlspecialchars($authUser['fullname']) ?> (حساب کاربری)</a>
                            </li>
                            <li class="mobile-menu-item">
                                <svg class="size-5"><use href="#shopping-bag" /></svg>
                                <a href="dashboard-orders.php">سفارش‌های من</a>
                            </li>
                            <?php if ($authUser['role'] === 'admin'): ?>
                                <li class="mobile-menu-item">
                                    <svg class="size-5 text-blue-500"><use href="#squares" /></svg>
                                    <a href="../Manage/index.php">پنل مدیریت فروشگاه</a>
                                </li>
                            <?php endif; ?>
                            <li class="mobile-menu-item">
                                <svg class="size-5 text-red-500"><use href="#arrow-left-end" /></svg>
                                <a href="logout.php" class="text-red-500">خروج از حساب</a>
                            </li>
                        <?php else: ?>
                            <li class="mobile-menu-item">
                                <svg class="size-5"><use href="#user" /></svg>
                                <a href="login.php">ورود | ثبت‌نام</a>
                            </li>
                        <?php endif; ?>
                        <li class="mobile-menu-item">
                            <svg class="size-5">
                                <use href="#heart" />
                            </svg>
                            <a href="dashboard-favorite.html">علاقه مندی ها</a>
                        </li>
                        <li class="mobile-menu-item">
                            <svg class="size-5">
                                <use href="#shopping-cart" />
                            </svg>
                            <a href="shopping-cart.php">سبد خرید</a>
                        </li>
                        <li class="mobile-menu-item">
                            <svg class="size-5">
                                <use href="#check-badge" />
                            </svg>
                            <a href="#">دربـاره مـا</a>
                        </li>
                        <li class="mobile-menu-item">
                            <svg class="size-5">
                                <use href="#phone" />
                            </svg>
                            <a href="contact-us.html">تـماس بـا مـا</a>
                        </li>
                    </ul>
                </div>
                <!-- Logo -->
                <a href="index.php" class="flex flex-col text-center">
                    <span class="font-MorabbaMedium text-3xl flex items-center">
                        <span class="text-blue-500">کارین</span> شاپ
                    </span>
                </a>
                <!-- Toggle theme -->
                <button class="toggle-theme flex-center p-2 app-border rounded-full ">
                    <svg class="inline-block dark:hidden size-6">
                        <use href="#moon" />
                    </svg>
                    <svg class="hidden dark:inline size-6">
                        <use href="#sun" />
                    </svg>
                </button>
            </nav>
            <!-- Search baer -->
            <button class="open-mobile_search-modal">
                <svg class=" size-6">
                    <use href="#search" />
                </svg>
                <p>جستجو در <span class="font-MorabbaMedium">کارین شاپ</span></p>
            </button>
            <!-- Search Moadal -->
            <div class="mobile_search-modal">
                <!-- TOP -->
                <div class="w-full flex items-center gap-x-2">
                    <button
                        class="w-full flex items-center gap-x-1 bg-gray-200 dark:bg-gray-800 text-gray-500 py-2 px-4 rounded-3xl">
                        <svg class="size-6">
                            <use href="#search" />
                        </svg>
                        <input type="text" placeholder="جستجو در همه کالاها">
                    </button>
                    <svg class="size-6 close-mobile_search-modal">
                        <use href="#x-mark" />
                    </svg>
                </div>
                <div class="w-full space-y-4">
                    <!-- Result -->
                    <div ">
                        <span class=" flex items-center text-sm gap-x-1 text-gray-600 dark:text-gray-200">
                        <p>نتیجه جستجو : <span class="font-DanaMedium text-blue-400">iphone</span></p>
                        </span>
                        <ul
                            class="pt-4 text-gray-500 dark:text-gray-300 flex flex-col gap-y-4 child:flex-between child:cursor-pointer">
                            <li>
                                <a href="#" class="flex items-center gap-x-2">
                                    <svg class="size-5">
                                        <use href="#search" />
                                    </svg>
                                    آیفون 14
                                </a>
                                <svg class="size-4">
                                    <use href="#arrow-up-right" />
                                </svg>
                            </li>
                            <li>
                                <a href="#" class="flex items-center gap-x-2">
                                    <svg class="size-5">
                                        <use href="#search" />
                                    </svg>
                                    قاب آیفون
                                </a>
                                <svg class="size-4">
                                    <use href="#arrow-up-right" />
                                </svg>
                            </li>
                            <li>
                                <a href="#" class="flex items-center gap-x-2">
                                    <svg class="size-5">
                                        <use href="#search" />
                                    </svg>
                                    کاور ایفون 16
                                </a>
                                <svg class="size-4">
                                    <use href="#arrow-up-right" />
                                </svg>
                            </li>
                        </ul>
                    </div>
                    <!-- Trend -->
                    <div class="pt-4">
                        <span class="flex items-center gap-x-1 text-sm text-gray-500 dark:text-gray-200">
                            <svg class="size-4">
                                <use href="#fire" />
                            </svg>
                            <p>جستجو های پرطرفدار :</p>
                        </span>
                        <ul class="w-full flex items-center gap-1.5 mt-3 child:search-modal-list-item">
                            <li>
                                <a href="#">#آیفون</a>
                            </li>
                            <li>
                                <a href="#">#لپ تاپ</a>
                            </li>
                            <li>
                                <a href="#">#هدفون</a>
                            </li>
                            <li>
                                <a href="#">#هلدر</a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- bottom Navbar-->
            <ul class="bottom-navbar">
                <li class="dark:text-sky-400 text-blue-500 font-DanaMedium">
                    <svg class="size-5">
                        <use href="#home" />
                    </svg>
                    <a href="index.php">خانه</a>
                </li>
                <li>
                    <svg class="size-5">
                        <use href="#squares" />
                    </svg>
                    <a href="shop.php">فروشگاه</a>
                </li>
                <li>
                    <svg class="size-5">
                        <use href="#shopping-bag" />
                    </svg>
                    <a href="shopping-cart.php">سبد خرید</a>
                </li>
                <li>
                    <svg class="size-5">
                        <use href="#user" />
                    </svg>
                    <a href="dashboard-orders.php">حساب من</a>
                </li>
            </ul>
        </div>
        
    </header>

<script>
window.escapeHtml = function(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
};

function renderMiniCartControls() {
    document.querySelectorAll('#mini-cart-items-container [data-mini-qty]').forEach(function(slot) {
        var controls = document.getElementById('mini-cart-stepper').content.cloneNode(true);
        var quantity = Number(slot.dataset.miniQty);
        controls.querySelector('[data-value]').textContent = quantity.toLocaleString('fa-IR');
        var plus = controls.querySelector('[data-step="1"]');
        plus.disabled = slot.dataset.canIncrease !== '1';
        if (quantity === 1) controls.querySelector('[data-step="-1"]').setAttribute('aria-label', 'حذف از سبد خرید');
        slot.replaceChildren(controls);
    });
}
renderMiniCartControls();

document.getElementById('mini-cart-items-container').addEventListener('click', async function(event) {
    var button = event.target.closest('button[data-step]');
    if (!button || button.disabled || this.dataset.pending) return;
    var row = button.closest('.mini-cart-item');
    var quantity = Number(row.querySelector('[data-mini-qty]').dataset.miniQty) + Number(button.dataset.step);
    var message = document.getElementById('mini-cart-message');
    this.dataset.pending = '1';
    message.textContent = '';
    try {
        var response = await fetch('api/cart.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({action: 'update', variant_id: Number(row.dataset.variantId), quantity: quantity})
        });
        if (!response.ok) throw new Error();
        var data = await response.json();
        if (data.totals) {
            window.updateHeaderMiniCart(data);
            document.dispatchEvent(new CustomEvent('mini-cart-updated', {detail: data}));
        }
        if (!data.success) {
            message.textContent = data.message || 'تعداد کالا به‌روز نشد.';
        }
    } catch (error) {
        message.textContent = 'ارتباط با سبد خرید برقرار نشد. دوباره تلاش کنید.';
    } finally {
        delete this.dataset.pending;
    }
});

window.updateHeaderMiniCart = function(data, openDrawer = false) {
    if (!data) return;
    
    // Normalize count and totals
    var count = 0;
    if (data.count !== undefined) {
        count = Number(data.count);
    } else if (data.totals && data.totals.count !== undefined) {
        count = Number(data.totals.count);
    }

    var badgeWrapper = document.getElementById('header-cart-badge-wrapper');
    var badgeCount = document.getElementById('header-cart-count');
    var miniHeaderCount = document.getElementById('mini-cart-header-count');
    var miniPayable = document.getElementById('mini-cart-total-payable');
    var itemsContainer = document.getElementById('mini-cart-items-container');

    if (badgeCount) badgeCount.textContent = count;
    if (badgeWrapper) badgeWrapper.style.display = count > 0 ? 'flex' : 'none';
    if (miniHeaderCount) miniHeaderCount.textContent = '(' + count + ' مورد)';

    var payable = 0;
    if (data.totals && data.totals.payable_total !== undefined) {
        payable = data.totals.payable_total;
    } else if (data.payable_total !== undefined) {
        payable = data.payable_total;
    }
    if (miniPayable) {
        miniPayable.innerHTML = Number(payable).toLocaleString() + ' <span class="font-Dana text-sm">تومان</span>';
    }

    var items = (data.totals && data.totals.items) ? data.totals.items : (data.items || []);
    if (itemsContainer) {
        if (!items || items.length === 0) {
            itemsContainer.innerHTML = '<div class="py-10 text-center text-gray-400 font-Dana"><p>سبد خرید شما در حال حاضر خالی است.</p></div>';
        } else {
            var html = '';
            items.forEach(function(item) {
                var attrHtml = item.attributes ? '<p class="text-xs text-gray-400 font-Dana line-clamp-1">' + window.escapeHtml(item.attributes) + '</p>' : '';
                var subtotalVal = item.subtotal || (item.final_price * item.quantity);
                var subtotalStr = Number(subtotalVal).toLocaleString('en-US');
                var imgSrc = item.image || 'images/svg/shop.png';
                if (!imgSrc.startsWith('http') && !imgSrc.startsWith('./')) {
                    imgSrc = './' + imgSrc;
                }
                
                html += '<div class="mini-cart-item py-4" data-variant-id="' + item.variant_id + '">' +
                    '<div class="mini-cart-thumbnail">' +
                        '<img src="' + window.escapeHtml(imgSrc) + '" alt="' + window.escapeHtml(item.title) + '">' +
                    '</div>' +
                    '<div class="mini-cart-item-details">' +
                        '<h2 class="font-DanaMedium line-clamp-2 text-sm text-gray-800 dark:text-gray-200">' +
                            '<a href="product-details.php?id=' + item.product_id + '" class="hover:text-blue-500 transition-colors">' + window.escapeHtml(item.title) + '</a>' +
                        '</h2>' +
                        attrHtml +
                        '<div class="mini-cart-item-actions">' +
                            '<div data-mini-qty="' + Number(item.quantity) + '" data-can-increase="' + (item.can_increase ? '1' : '0') + '"></div>' +
                            '<p class="mini-cart-item-price text-blue-500 dark:text-blue-400 font-DanaMedium">' + subtotalStr + ' <span class="font-Dana text-xs">تومان</span></p>' +
                        '</div>' +
                    '</div>' +
                '</div>';
            });
            itemsContainer.innerHTML = html;
            renderMiniCartControls();
        }
    }

    if (openDrawer) {
        var cartEl = document.querySelector('.cart');
        var overlayEl = document.querySelector('.overlay');
        if (cartEl && overlayEl) {
            cartEl.classList.add('active');
            overlayEl.classList.add('active');
        }
    }
};
</script>
