<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت کدهای تخفیف';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $type = in_array($_POST['type'] ?? '', ['percent', 'fixed']) ? $_POST['type'] : 'percent';
        $value = (float)($_POST['value'] ?? 0);
        $minOrder = (float)($_POST['min_order_amount'] ?? 0);
        $usageLimit = (int)($_POST['usage_limit'] ?? 100);
        $expiresAt = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
        $status = isset($_POST['status']) ? 1 : 0;

        if (empty($code) || $value <= 0) {
            $error = "کد تخفیف و مقدار تخفیف الزامی هستند.";
        } else {
            $stmt = $db->prepare("INSERT INTO coupons (code, type, value, min_order_amount, usage_limit, expires_at, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssddisi", $code, $type, $value, $minOrder, $usageLimit, $expiresAt, $status);
            if ($stmt->execute()) {
                $msg = "کد تخفیف جدید با موفقیت ایجاد شد.";
            } else {
                $error = "خطا در ثبت کد تخفیف (ممکن است کد تکراری باشد): " . $db->error;
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        if ($id > 0) {
            $db->query("UPDATE coupons SET status = IF(status = 1, 0, 1) WHERE id = $id");
            $msg = "وضعیت کد تخفیف تغییر یافت.";
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['coupon_id'] ?? 0);
        if ($id > 0) {
            $db->query("DELETE FROM coupons WHERE id = $id");
            $msg = "کد تخفیف با موفقیت حذف شد.";
        }
    }
}

// Fetch coupons
$coupons = $db->query("SELECT * FROM coupons ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت کدهای تخفیف</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">تعریف کوپن‌های تخفیف درصدی و مبلغی برای کمپین‌های فروش</p>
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

  <!-- Add Coupon Form -->
  <details class="panel" style="margin-bottom: 20px; padding: 20px;">
    <summary style="font-size: 14px; font-weight: 700; color: #176cff; cursor: pointer; user-select: none;">
      + ساخت کد تخفیف جدید
    </summary>
    <form method="POST" action="coupons.php" style="margin-top: 16px; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) 130px; gap: 12px; align-items: end;">
      <input type="hidden" name="action" value="create">

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">کد تخفیف (انگلیسی) *</label>
        <input type="text" name="code" required placeholder="مثال: OFF20" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr; text-transform: uppercase;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">نوع تخفیف</label>
        <select name="type" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="percent">درصدی (%)</option>
          <option value="fixed">مبلغ ثابت (تومان)</option>
        </select>
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">مقدار تخفیف *</label>
        <input type="number" name="value" required min="1" step="any" placeholder="مثال: 15 یا 100000" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">حداقل سبد خرید (تومان)</label>
        <input type="number" name="min_order_amount" value="0" min="0" step="1000" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">حداکثر دفعات استفاده</label>
        <input type="number" name="usage_limit" value="100" min="1" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">تاریخ انقضا</label>
        <input type="date" name="expires_at" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <button type="submit" style="width: 100%; padding: 9px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          ایجاد کد
        </button>
      </div>
    </form>
  </details>

  <!-- Coupons List -->
  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
      <h2>فهرست کدهای تخفیف <small>(<?= count($coupons) ?> کد)</small></h2>
    </div>

    <div style="overflow-x: auto; width: 100%;">
      <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
        <thead>
          <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
            <th style="padding: 12px 16px;">کد تخفیف</th>
            <th style="padding: 12px 16px; text-align: center;">نوع و میزان</th>
            <th style="padding: 12px 16px;">حداقل سبد خرید</th>
            <th style="padding: 12px 16px; text-align: center;">استفاده شده</th>
            <th style="padding: 12px 16px;">تاریخ انقضا</th>
            <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
            <th style="padding: 12px 16px; text-align: center;">عملیات</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($coupons as $c): ?>
            <?php
            $isPercent = $c['type'] === 'percent';
            $isActive = $c['status'] == 1;
            ?>
            <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
              <td style="padding: 12px 16px; font-weight: 800; font-family: monospace; font-size: 14px; color: #176cff; direction: ltr; text-align: right;">
                <?= htmlspecialchars($c['code']) ?>
              </td>
              <td style="padding: 12px 16px; text-align: center; font-weight: 700;">
                <?php if ($isPercent): ?>
                  <span style="color: #ff9300;"><?= (int)$c['value'] ?>% تخفیف</span>
                <?php else: ?>
                  <span style="color: #10c76f;"><?= number_format($c['value']) ?> تومان</span>
                <?php endif; ?>
              </td>
              <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                <?= $c['min_order_amount'] > 0 ? number_format($c['min_order_amount']) . ' تومان' : 'بدون حداقل' ?>
              </td>
              <td style="padding: 12px 16px; text-align: center; font-weight: 600;">
                <?= $c['used_count'] ?> از <?= $c['usage_limit'] ?>
              </td>
              <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                <?= !empty($c['expires_at']) ? DateHelper::format($c['expires_at']) : 'نامحدود' ?>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <form method="POST" action="coupons.php" style="display: inline;">
                  <input type="hidden" name="action" value="toggle_status">
                  <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                  <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $isActive ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>">
                    <?= $isActive ? 'فعال' : 'غیرفعال' ?>
                  </button>
                </form>
              </td>
              <td style="padding: 12px 16px; text-align: center;">
                <form method="POST" action="coupons.php" onsubmit="return confirm('آیا از حذف این کد تخفیف اطمینان دارید؟');" style="display: inline;">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="coupon_id" value="<?= $c['id'] ?>">
                  <button type="submit" style="padding: 4px 8px; background: rgba(255,76,96,0.15); border: 1px solid rgba(255,76,96,0.3); color: #ff4c60; border-radius: 6px; font-size: 11px; cursor: pointer;">
                    حذف
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
