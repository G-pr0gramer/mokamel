<?php
/**
 * Shared User Dashboard Sidebar Component
 * Expects $activePage ('profile' or 'orders') and $user (or resolves from session)
 */
if (!isset($user) || empty($user)) {
    $sidebarUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
    if ($sidebarUserId && isset($db)) {
        $uStmt = $db->prepare("SELECT id, fullname, mobile, email, role, created_at FROM users WHERE id = ? LIMIT 1");
        $uStmt->bind_param("i", $sidebarUserId);
        $uStmt->execute();
        $user = $uStmt->get_result()->fetch_assoc();
        $uStmt->close();
    }
}
$activePage = $activePage ?? '';
$userFullname = !empty($user['fullname']) ? $user['fullname'] : 'کاربر گرامی';
$userMobile = !empty($user['mobile']) ? $user['mobile'] : '';
$userRole = !empty($user['role']) ? $user['role'] : '';
?>

<!-- SIDE MENU (DESKTOP) -->
<div class="lg:sticky mb-8 top-1 h-fit lg:w-1/4 hidden lg:flex flex-col gap-y-4 items-center shadow rounded-lg p-4 dark:bg-gray-800 bg-white">
    <!-- NAME AND AVATAR -->
    <div class="w-full flex items-center justify-between border-b border-gray-200 dark:border-white/20 py-3">
        <div class="flex items-center gap-x-3">
            <img src="./images/svg/user.png" class="size-10 ring-2 ring-gray-400/20 rounded-full" alt="AVATAR">
            <span class="flex flex-col gap-y-1">
                <p class="font-DanaMedium text-lg text-gray-800 dark:text-gray-100"><?= htmlspecialchars($userFullname) ?></p>
                <?php if ($userMobile): ?>
                    <p class="text-gray-400 text-xs font-Dana"><?= htmlspecialchars($userMobile) ?></p>
                <?php endif; ?>
            </span>
        </div>
    </div>

    <ul class="w-full relative space-y-2 child:duration-300 child:transition-all child:py-3 child:px-2 child:flex child:gap-x-2 text-base child:cursor-pointer child:rounded-lg font-DanaMedium">
        <li class="<?= $activePage === 'orders' ? 'bg-blue-500/10 text-blue-500' : 'hover:text-blue-500' ?>">
            <svg class="w-6 h-6"><use href="#shopping-bag"></use></svg>
            <a href="dashboard-orders.php">سفارشات من</a>
        </li>
        <li class="<?= $activePage === 'profile' ? 'bg-blue-500/10 text-blue-500' : 'hover:text-blue-500' ?>">
            <svg class="w-6 h-6"><use href="#cog"></use></svg>
            <a href="profile.php">اطلاعات حساب</a>
        </li>
        <li class="hover:text-blue-500">
            <svg class="w-6 h-6"><use href="#squares"></use></svg>
            <a href="shop.php">فروشگاه</a>
        </li>
        <?php if ($userRole === 'admin'): ?>
        <li class="hover:text-blue-500 text-blue-600 dark:text-blue-400">
            <svg class="w-6 h-6"><use href="#squares"></use></svg>
            <a href="../Manage/index.php">پنل مدیریت فروشگاه</a>
        </li>
        <?php endif; ?>
        <li class="text-red-400 hover:text-red-500">
            <svg class="w-6 h-6"><use href="#arrow-left-end"></use></svg>
            <a href="logout.php">خروج از حساب</a>
        </li>
    </ul>
</div>

<!-- MOBILE USER MENU BUTTON & DRAWER (Included on mobile) -->
<div class="flex lg:hidden mb-4 w-full">
    <button class="open-user-menu bg-blue-500 flex items-center gap-x-1 font-DanaMedium text-white p-2.5 rounded-lg text-sm shadow">
        <svg class="size-5" style="width: 20px; height: 20px;"><use href="#bars-3" /></svg>
        <span>منوی کاربری</span>
    </button>
    <!-- MOBILE USER DRAWER -->
    <div class="user-menu">
        <button class="close-user-menu self-end p-1">
            <svg class="size-6 text-gray-500" style="width: 24px; height: 24px;"><use href="#x-mark" /></svg>
        </button>
        <div class="w-full flex items-center justify-between border-b border-gray-200 dark:border-white/20 pb-3">
            <div class="flex items-center gap-x-3">
                <img src="./images/svg/user.png" class="size-10 ring-2 ring-gray-400/20 rounded-full" alt="AVATAR">
                <span class="flex flex-col gap-y-1">
                    <p class="font-DanaMedium text-base text-gray-800 dark:text-gray-100"><?= htmlspecialchars($userFullname) ?></p>
                    <?php if ($userMobile): ?>
                        <p class="text-gray-400 text-xs font-Dana"><?= htmlspecialchars($userMobile) ?></p>
                    <?php endif; ?>
                </span>
            </div>
        </div>
        <ul class="w-full relative space-y-2 child:py-2.5 child:px-2 child:flex child:gap-x-2 text-base child:rounded-lg font-DanaMedium">
            <li class="<?= $activePage === 'orders' ? 'bg-blue-500/10 text-blue-500' : 'hover:text-blue-500' ?>">
                <svg class="w-6 h-6"><use href="#shopping-bag"></use></svg>
                <a href="dashboard-orders.php">سفارشات من</a>
            </li>
            <li class="<?= $activePage === 'profile' ? 'bg-blue-500/10 text-blue-500' : 'hover:text-blue-500' ?>">
                <svg class="w-6 h-6"><use href="#cog"></use></svg>
                <a href="profile.php">اطلاعات حساب</a>
            </li>
            <li class="hover:text-blue-500">
                <svg class="w-6 h-6"><use href="#squares"></use></svg>
                <a href="shop.php">فروشگاه</a>
            </li>
            <?php if ($userRole === 'admin'): ?>
            <li class="text-blue-500">
                <svg class="w-6 h-6"><use href="#squares"></use></svg>
                <a href="../Manage/index.php">پنل مدیریت فروشگاه</a>
            </li>
            <?php endif; ?>
            <li class="text-red-400">
                <svg class="w-6 h-6"><use href="#arrow-left-end"></use></svg>
                <a href="logout.php">خروج از حساب</a>
            </li>
        </ul>
    </div>
</div>
