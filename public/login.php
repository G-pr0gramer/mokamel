<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();

$redirect = $_GET['redirect'] ?? 'index.php';
// Prevent open redirect
if (strpos($redirect, 'http') === 0 || strpos($redirect, '//') === 0) {
    $redirect = 'index.php';
}

// If already logged in, redirect
if (isset($_SESSION['user']['id']) || isset($_SESSION['user_id'])) {
    header("Location: $redirect");
    exit;
}

$error = null;
$activeTab = $_POST['tab'] ?? ($_GET['tab'] ?? 'login');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $activeTab = 'login';
        $mobile = trim($_POST['mobile'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($mobile) || empty($password)) {
            $error = 'لطفاً شماره موبایل و رمز عبور را وارد نمایید.';
        } elseif (!preg_match('/^09[0-9]{9}$/', $mobile)) {
            $error = 'شماره موبایل وارد شده نامعتبر است (مثال: 09123456789).';
        } else {
            $stmt = $db->prepare("SELECT id, fullname, mobile, email, password, role, status FROM users WHERE mobile = ? LIMIT 1");
            $stmt->bind_param("s", $mobile);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if (!$user) {
                $error = 'کاربری با این شماره موبایل یافت نشد.';
            } elseif ((int)$user['status'] !== 1) {
                $error = 'حساب کاربری شما غیرفعال شده است.';
            } elseif (!password_verify($password, $user['password'])) {
                $error = 'رمز عبور وارد شده نادرست است.';
            } else {
                // Successful login
                unset($user['password']);
                $_SESSION['user'] = $user;
                $_SESSION['user_id'] = (int)$user['id'];
                if ($user['role'] === 'admin') {
                    $_SESSION['admin_id'] = (int)$user['id'];
                    $_SESSION['admin_name'] = $user['fullname'];
                    $_SESSION['admin_role'] = $user['role'];
                }

                header("Location: $redirect");
                exit;
            }
        }
    } elseif ($action === 'register') {
        $activeTab = 'register';
        $fullname = trim($_POST['fullname'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $passwordConfirm = trim($_POST['password_confirm'] ?? '');

        if (empty($fullname) || empty($mobile) || empty($password)) {
            $error = 'تکمیل نام، شماره موبایل و رمز عبور الزامی است.';
        } elseif (!preg_match('/^09[0-9]{9}$/', $mobile)) {
            $error = 'شماره موبایل وارد شده نامعتبر است (مثال: 09123456789).';
        } elseif (mb_strlen($password) < 6) {
            $error = 'رمز عبور باید حداقل ۶ کاراکتر باشد.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'رمز عبور و تکرار آن یکسان نیستند.';
        } else {
            // Check if mobile already exists
            $checkStmt = $db->prepare("SELECT id FROM users WHERE mobile = ? LIMIT 1");
            $checkStmt->bind_param("s", $mobile);
            $checkStmt->execute();
            if ($checkStmt->get_result()->num_rows > 0) {
                $error = 'این شماره موبایل قبلاً ثبت‌نام کرده است. لطفاً وارد شوید.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $ins = $db->prepare("INSERT INTO users (fullname, mobile, email, password, role, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'customer', 1, NOW(), NOW())");
                $ins->bind_param("ssss", $fullname, $mobile, $email, $hashed);
                if ($ins->execute()) {
                    $newId = (int)$db->insert_id;
                    $_SESSION['user'] = [
                        'id' => $newId,
                        'fullname' => $fullname,
                        'mobile' => $mobile,
                        'email' => $email,
                        'role' => 'customer',
                        'status' => 1
                    ];
                    $_SESSION['user_id'] = $newId;

                    header("Location: $redirect");
                    exit;
                } else {
                    $error = 'خطا در ثبت‌نام. لطفاً مجدداً تلاش نمایید.';
                }
            }
        }
    }
}

$isRegister = $activeTab === 'register';
$formAction = $isRegister ? 'register' : 'login';
$redirectQuery = 'redirect=' . urlencode($redirect);
$pageTitle = ($isRegister ? 'ثبت‌نام' : 'ورود') . ' | کارین شاپ';
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="./styles/app.css">
    <link rel="stylesheet" href="./swiper/swiper.css">
    <link rel="stylesheet" href="./styles/login.css">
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
<body class="bg-gray-100 dark:bg-gray-900 font-Dana">
    <?php require __DIR__ . '/Header.php'; ?>

    <main class="container login-page">
        <div class="login-shell">
            <header class="login-intro">
                <span class="login-brand font-MorabbaMedium">کارین شاپ</span>
                <h1><?= $isRegister ? 'ساخت حساب کاربری' : 'ورود به حساب کاربری' ?></h1>
                <p><?= $isRegister ? 'برای ساخت حساب، اطلاعات زیر را وارد کنید.' : 'با شماره موبایل و رمز عبور وارد شوید.' ?></p>
            </header>

            <section class="login-panel" aria-label="فرم حساب کاربری">
                <nav class="login-switch font-DanaDemiBold" aria-label="ورود یا ثبت‌نام">
                    <a href="login.php?<?= $redirectQuery ?>"<?= !$isRegister ? ' aria-current="page"' : '' ?>>ورود</a>
                    <a href="login.php?<?= $redirectQuery ?>&amp;tab=register"<?= $isRegister ? ' aria-current="page"' : '' ?>>ثبت‌نام</a>
                </nav>

                <?php if ($error): ?>
                    <p class="login-error" role="alert"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <form class="login-form" action="login.php?<?= $redirectQuery ?>" method="post">
                    <input type="hidden" name="action" value="<?= $formAction ?>">
                    <input type="hidden" name="tab" value="<?= $formAction ?>">

                    <?php if ($isRegister): ?>
                        <div class="login-field">
                            <label for="account-name">نام و نام خانوادگی</label>
                            <input id="account-name" type="text" name="fullname" autocomplete="name" required
                                   value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <div class="login-field">
                        <label for="account-mobile">شماره موبایل</label>
                        <input id="account-mobile" type="tel" name="mobile" autocomplete="<?= $isRegister ? 'tel-national' : 'username' ?>"
                               inputmode="tel" dir="ltr" placeholder="09123456789" required
                               value="<?= htmlspecialchars($_POST['mobile'] ?? '') ?>">
                    </div>

                    <?php if ($isRegister): ?>
                        <div class="login-field">
                            <label for="account-email">ایمیل <span>(اختیاری)</span></label>
                            <input id="account-email" type="email" name="email" autocomplete="email" dir="ltr"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    <?php endif; ?>

                    <div class="login-passwords">
                        <div class="login-field">
                            <label for="account-password">رمز عبور</label>
                            <input id="account-password" type="password" name="password" dir="ltr" required
                                   autocomplete="<?= $isRegister ? 'new-password' : 'current-password' ?>"<?= $isRegister ? ' aria-describedby="password-hint" minlength="6"' : '' ?>>
                        </div>
                        <?php if ($isRegister): ?>
                            <div class="login-field">
                                <label for="account-password-confirm">تکرار رمز عبور</label>
                                <input id="account-password-confirm" type="password" name="password_confirm" dir="ltr"
                                       autocomplete="new-password" minlength="6" required>
                            </div>
                            <p id="password-hint">حداقل ۶ کاراکتر وارد کنید.</p>
                        <?php endif; ?>
                    </div>

                    <button class="login-submit font-DanaDemiBold" type="submit"><?= $isRegister ? 'ساخت حساب و ورود' : 'ورود به حساب' ?></button>
                </form>
            </section>
        </div>
    </main>

    <?php require __DIR__ . '/Footer.php'; ?>
    <script src="./scripts/app.js"></script>
</body>
</html>
