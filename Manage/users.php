<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت کاربران و مشتریان';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $targetId = (int)($_POST['user_id'] ?? 0);

    $currentAdminId = (int)($_SESSION['admin_id'] ?? ($_SESSION['user']['id'] ?? 0));

    if ($action === 'toggle_status' && $targetId > 0) {
        // Protect self
        if ($targetId === $currentAdminId) {
            $error = "امکان تغییر وضعیت حساب کاربری جاری وجود ندارد.";
        } else {
            $db->query("UPDATE users SET status = IF(status = 1, 0, 1) WHERE id = $targetId");
            $msg = "وضعیت کاربر با موفقیت تغییر کرد.";
        }
    } elseif ($action === 'toggle_role' && $targetId > 0) {
        if ($targetId === $currentAdminId) {
            $error = "امکان تغییر نقش حساب کاربری خودتان وجود ندارد.";
        } else {
            $db->query("UPDATE users SET role = IF(role = 'admin', 'customer', 'admin') WHERE id = $targetId");
            $msg = "نقش کاربر تغییر یافت.";
        }
    } elseif ($action === 'create_user') {
        $fullname = trim($_POST['fullname'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = in_array($_POST['role'] ?? '', ['admin', 'customer']) ? $_POST['role'] : 'customer';
        $password = trim($_POST['password'] ?? '');

        if (empty($mobile) || !preg_match('/^09\d{9}$/', $mobile)) {
            $error = "شماره موبایل نامعتبر است (باید با 09 شروع شده و ۱۱ رقم باشد).";
        } else {
            // Check existing
            $chk = $db->prepare("SELECT id FROM users WHERE mobile = ? OR (email = ? AND email IS NOT NULL AND email != '')");
            $chk->bind_param("ss", $mobile, $email);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $error = "کاربری با این شماره موبایل یا ایمیل قبلاً ثبت نام کرده است.";
            } else {
                $hashedPass = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : null;
                $inStmt = $db->prepare("INSERT INTO users (fullname, mobile, email, password, role, status) VALUES (?, ?, ?, ?, ?, 1)");
                $inStmt->bind_param("sssss", $fullname, $mobile, $email, $hashedPass, $role);
                if ($inStmt->execute()) {
                    $msg = "کاربر جدید با موفقیت ثبت شد.";
                } else {
                    $error = "خطا در ثبت کاربر: " . $db->error;
                }
            }
        }
    }
}

// Filters
$roleFilter = trim($_GET['role'] ?? 'all');
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];
$types = "";

if ($roleFilter === 'admin' || $roleFilter === 'customer') {
    $where[] = "u.role = ?";
    $params[] = $roleFilter;
    $types .= "s";
}

if ($search !== '') {
    $where[] = "(u.fullname LIKE ? OR u.mobile LIKE ? OR u.email LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$whereSql = implode(" AND ", $where);

// Count
$countStmt = $db->prepare("SELECT COUNT(*) as total FROM users u WHERE $whereSql");
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalUsers = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, ceil($totalUsers / $perPage));

// Fetch Users with Order Metrics
$fetchSql = "
    SELECT 
        u.*,
        COUNT(o.id) AS orders_count,
        COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.payable_amount ELSE 0 END), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id OR o.receiver_mobile = u.mobile
    WHERE $whereSql
    GROUP BY u.id
    ORDER BY u.id DESC
    LIMIT ? OFFSET ?
";

$stmt = $db->prepare($fetchSql);
$bindParams = $params;
$bindParams[] = $perPage;
$bindParams[] = $offset;
$stmt->bind_param($types . "ii", ...$bindParams);
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت کاربران و مشتریان</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">فهرست کاربران ثبت‌نامی، تعیین نقش‌ها، بررسی وضعیت و خریدهای مشتریان</p>
    </div>
  </div>

  <?php if ($msg): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(16,199,111,0.15); border: 1px solid #10c76f; color: #10c76f; margin-bottom: 16px; font-size: 13px;">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(255,76,96,0.15); border: 1px solid #ff4c60; color: #ff4c60; margin-bottom: 16px; font-size: 13px;">
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <!-- Add User Form -->
  <details class="panel" style="margin-bottom: 20px; padding: 16px;">
    <summary style="font-size: 14px; font-weight: 700; color: #176cff; cursor: pointer; user-select: none;">
      + افزودن کاربر یا مشتری جدید
    </summary>
    <form method="POST" action="users.php" style="margin-top: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)) 140px; gap: 12px; align-items: end;">
      <input type="hidden" name="action" value="create_user">

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">نام و نام خانوادگی</label>
        <input type="text" name="fullname" required placeholder="مثال: علی رضایی" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">شماره موبایل *</label>
        <input type="text" name="mobile" required placeholder="0912..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">ایمیل (اختیاری)</label>
        <input type="email" name="email" placeholder="example@mail.com" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">کلمه عبور (اختیاری)</label>
        <input type="password" name="password" placeholder="حداقل ۶ نویسه" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">نقش کاربر</label>
        <select name="role" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="customer">مشتری عادی</option>
          <option value="admin">مدیر سیستم</option>
        </select>
      </div>

      <div>
        <button type="submit" style="width: 100%; padding: 9px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          ثبت کاربر
        </button>
      </div>
    </form>
  </details>

  <!-- Filter & Table -->
  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
      <h2>فهرست کاربران <small>(<?= $totalUsers ?> کاربر)</small></h2>
      <form method="GET" action="users.php" style="display: flex; gap: 8px; align-items: center;">
        <select name="role" style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 12px;">
          <option value="all" <?= $roleFilter === 'all' ? 'selected' : '' ?>>همه نقش‌ها</option>
          <option value="customer" <?= $roleFilter === 'customer' ? 'selected' : '' ?>>مشتریان</option>
          <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>مدیران</option>
        </select>
        <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="جستجوی نام یا موبایل..." style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 12px; width: 180px;">
        <button type="submit" style="padding: 6px 12px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 12px; border: none; cursor: pointer;">
          جستجو
        </button>
      </form>
    </div>

    <div style="overflow-x: auto; width: 100%;">
      <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
            <th style="padding: 12px 16px;">شناسه</th>
            <th style="padding: 12px 16px;">نام کاربر</th>
            <th style="padding: 12px 16px;">موبایل و ایمیل</th>
            <th style="padding: 12px 16px; text-align: center;">نقش</th>
            <th style="padding: 12px 16px; text-align: center;">سفارش‌ها</th>
            <th style="padding: 12px 16px;">مجموع خرید</th>
            <th style="padding: 12px 16px;">تاریخ عضویت</th>
            <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
            <th style="padding: 12px 16px; text-align: center;">عملیات</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php
            $isAdmin = $u['role'] === 'admin';
            $isActive = $u['status'] == 1;
            ?>
            <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
              <td style="padding: 12px 16px; font-weight: 700; color: var(--muted);">
                #<?= $u['id'] ?>
              </td>
              <td style="padding: 12px 16px; font-weight: 700;">
                <?= htmlspecialchars($u['fullname'] ?? 'کاربر مهمان') ?>
              </td>
              <td style="padding: 12px 16px;">
                <span style="direction: ltr; display: block; font-weight: 600;"><?= htmlspecialchars($u['mobile']) ?></span>
                <?php if (!empty($u['email'])): ?>
                  <span style="font-size: 11px; color: var(--muted); direction: ltr; display: block;"><?= htmlspecialchars($u['email']) ?></span>
                <?php endif; ?>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <span style="padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; <?= $isAdmin ? 'background: rgba(139,61,255,0.15); color: #8b3dff;' : 'background: rgba(38,128,255,0.15); color: #2680ff;' ?>">
                  <?= $isAdmin ? 'مدیر سیستم' : 'مشتری' ?>
                </span>
              </td>
              <td style="padding: 12px 16px; text-align: center; font-weight: 700;">
                <?= $u['orders_count'] ?> سفارش
              </td>
              <td style="padding: 12px 16px; font-weight: 700; color: #10c76f;">
                <?= number_format($u['total_spent']) ?> تومان
              </td>
              <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                <?= DateHelper::format($u['created_at']) ?>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <form method="POST" action="users.php" style="display: inline;">
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $isActive ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>">
                    <?= $isActive ? 'فعال' : 'مسدود' ?>
                  </button>
                </form>
              </td>
              <td style="padding: 12px 16px; text-align: center; white-space: nowrap;">
                <form method="POST" action="users.php" style="display: inline;">
                  <input type="hidden" name="action" value="toggle_role">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button type="submit" style="padding: 4px 10px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); border-radius: 6px; font-size: 11px; cursor: pointer;" title="تغییر نقش مدیر / مشتری">
                    <?= $isAdmin ? 'تبدیل به مشتری' : 'تبدیل به مدیر' ?>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <div style="display: flex; justify-content: center; gap: 6px; padding: 16px;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a href="users.php?role=<?= urlencode($roleFilter) ?>&search=<?= urlencode($search) ?>&page=<?= $i ?>" style="padding: 6px 12px; border-radius: 6px; border: 1px solid var(--line); text-decoration: none; font-size: 12px; <?= $i === $page ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
