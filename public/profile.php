<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();

$authUserId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
if (!$authUserId) {
    header("Location: login.php?redirect=profile.php");
    exit;
}

// Fetch latest user data from DB
$stmt = $db->prepare("SELECT id, fullname, mobile, email, role, created_at FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $authUserId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    header("Location: logout.php");
    exit;
}

$_SESSION['user'] = $user;
$_SESSION['user_id'] = (int)$user['id'];

$error = null;
$success = null;

// Handle profile update
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($fullname)) {
        $error = 'نام و نام خانوادگی نمی‌تواند خالی باشد.';
    } else {
        if (!empty($newPassword)) {
            $pwdStmt = $db->prepare("SELECT password FROM users WHERE id = ?");
            $pwdStmt->bind_param("i", $authUserId);
            $pwdStmt->execute();
            $currHash = $pwdStmt->get_result()->fetch_assoc()['password'] ?? '';

            if (!password_verify($currentPassword, $currHash)) {
                $error = 'رمز عبور فعلی وارد شده نادرست است.';
            } elseif (mb_strlen($newPassword) < 6) {
                $error = 'رمز عبور جدید باید حداقل ۶ کاراکتر باشد.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'رمز عبور جدید و تکرار آن یکسان نیستند.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $upStmt = $db->prepare("UPDATE users SET fullname = ?, email = ?, password = ?, updated_at = NOW() WHERE id = ?");
                $upStmt->bind_param("sssi", $fullname, $email, $newHash, $authUserId);
                $upStmt->execute();
                $success = 'اطلاعات کاربری و رمز عبور شما با موفقیت بروزرسانی شد.';
                $user['fullname'] = $fullname;
                $user['email'] = $email;
                $_SESSION['user'] = $user;
            }
        } else {
            $upStmt = $db->prepare("UPDATE users SET fullname = ?, email = ?, updated_at = NOW() WHERE id = ?");
            $upStmt->bind_param("ssi", $fullname, $email, $authUserId);
            $upStmt->execute();
            $success = 'اطلاعات کاربری شما با موفقیت بروزرسانی شد.';
            $user['fullname'] = $fullname;
            $user['email'] = $email;
            $_SESSION['user'] = $user;
        }
    }
}

$pageTitle = 'اطلاعات حساب کاربری | کارین شاپ';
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
    <!-- MASTER SVG SPRITE -->
    <svg class="hidden" style="display:none;" aria-hidden="true">
        <symbol id="bars-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
        </symbol>
        <symbol id="x-mark" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </symbol>
        <symbol id="user" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
        </symbol>
        <symbol id="shopping-bag" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 1 0-7.5 0v4.5m11.356-1.993 1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 0 1-1.12-1.243l1.264-12A1.125 1.125 0 0 1 5.513 7.5h12.974c.576 0 1.059.435 1.119 1.007ZM8.625 10.5a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm7.5 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
        </symbol>
        <symbol id="squares" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-6">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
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
            $activePage = 'profile';
            require __DIR__ . '/includes/UserSidebar.php'; 
            ?>

            <!-- MAIN CONTENT AREA -->
            <div class="lg:w-3/4 w-full">

                <!-- FORM CARD -->
                <div class="flex flex-col shadow rounded-lg p-5 dark:bg-gray-800 bg-white">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-4 mb-4">
                        <h2 class="font-DanaMedium text-lg text-gray-800 dark:text-gray-100">اطلاعات حساب کاربری</h2>
                        <span class="text-xs text-gray-400 font-Dana">عضویت: <?= date('Y/m/d', strtotime($user['created_at'])) ?></span>
                    </div>

                    <?php if ($success): ?>
                        <div class="mb-5 p-3 rounded-lg bg-green-100 text-green-700 dark:bg-green-950/40 dark:text-green-400 font-DanaMedium text-sm flex items-center gap-x-2">
                            <span><?= htmlspecialchars($success) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="mb-5 p-3 rounded-lg bg-red-100 text-red-700 dark:bg-red-950/40 dark:text-red-400 font-DanaMedium text-sm flex items-center gap-x-2">
                            <span><?= htmlspecialchars($error) ?></span>
                        </div>
                    <?php endif; ?>

                    <form class="grid grid-cols-12 gap-5 child:col-span-12 child:lg:col-span-6" action="profile.php" method="POST">
                        <input type="hidden" name="action" value="update_profile">

                        <!-- Fullname -->
                        <div>
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                نام و نام خانوادگی
                            </label>
                            <div class="mt-2 relative">
                                <input type="text" name="fullname" required value="<?= htmlspecialchars($user['fullname']) ?>"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 placeholder:text-gray-400 transition-all text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md outline-none focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 font-Dana">
                            </div>
                        </div>

                        <!-- Mobile -->
                        <div>
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                شماره موبایل (غیرقابل تغییر)
                            </label>
                            <div class="mt-2 relative">
                                <input type="text" disabled value="<?= htmlspecialchars($user['mobile']) ?>" dir="ltr"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 text-gray-400 dark:bg-gray-900 bg-slate-100 border border-transparent appearance-none rounded-md cursor-not-allowed font-Dana">
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="col-span-12 lg:col-span-12">
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                آدرس ایمیل
                            </label>
                            <div class="mt-2 relative">
                                <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" dir="ltr" placeholder="example@mail.com"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 placeholder:text-gray-400 transition-all text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md outline-none focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 font-Dana">
                            </div>
                        </div>

                        <!-- Password Header -->
                        <div class="col-span-12 lg:col-span-12 pt-3 border-t border-gray-100 dark:border-gray-700">
                            <h3 class="font-DanaMedium text-base text-gray-800 dark:text-gray-200 mb-1">تغییر رمز عبور (در صورت تمایل)</h3>
                            <p class="text-xs text-gray-400 font-Dana">اگر قصد تغییر کلمه عبور را ندارید، این فیلدها را خالی بگذارید.</p>
                        </div>

                        <!-- Current Password -->
                        <div>
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                رمز عبور فعلی
                            </label>
                            <div class="mt-2 relative">
                                <input type="password" name="current_password" placeholder="رمز عبور فعلی" dir="ltr"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 placeholder:text-gray-400 transition-all text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md outline-none focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 font-Dana">
                            </div>
                        </div>

                        <!-- New Password -->
                        <div>
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                رمز عبور جدید (حداقل ۶ کاراکتر)
                            </label>
                            <div class="mt-2 relative">
                                <input type="password" name="new_password" placeholder="رمز عبور جدید" dir="ltr"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 placeholder:text-gray-400 transition-all text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md outline-none focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 font-Dana">
                            </div>
                        </div>

                        <!-- Confirm Password -->
                        <div class="col-span-12 lg:col-span-6">
                            <label class="block text-sm font-DanaMedium text-gray-500 dark:text-gray-300">
                                تکرار رمز عبور جدید
                            </label>
                            <div class="mt-2 relative">
                                <input type="password" name="confirm_password" placeholder="تکرار رمز جدید" dir="ltr"
                                       class="block w-full p-2.5 text-base outline dark:outline-none outline-1 -outline-offset-1 placeholder:text-gray-400 transition-all text-gray-800 dark:text-gray-100 dark:bg-gray-900 bg-slate-100 border border-transparent hover:border-slate-200 appearance-none rounded-md outline-none focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-blue-400 font-Dana">
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="col-span-12 lg:col-span-12 pt-4 flex justify-end">
                            <button type="submit" class="py-2.5 px-6 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-DanaMedium text-sm transition-all shadow">
                                ذخیره تغییرات
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>

    <!-- FOOTER -->
    <?php require __DIR__ . '/Footer.php'; ?>

    <!-- Overlay for mobile drawer -->
    <div class="overlay"></div>
    <div class="search-overlay"></div>

    <script src="./scripts/app.js"></script>
    <script src="./scripts/dashboard.js"></script>
</body>
</html>
