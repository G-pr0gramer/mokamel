<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/StorefrontSections.php';

$db = Database::connect();

$pageTitle = 'تنظیمات فروشگاه';
$assetBase = '../public';

$msg = null;
$sectionError = null;
$sectionSaved = !empty($_SESSION['storefront_sections_saved']);
unset($_SESSION['storefront_sections_saved']);
if (empty($_SESSION['storefront_sections_token'])) {
    $_SESSION['storefront_sections_token'] = bin2hex(random_bytes(32));
}
$sectionsToken = $_SESSION['storefront_sections_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['form'] ?? '') === 'storefront_sections') {
    $postedToken = $_POST['csrf_token'] ?? '';
    $visibility = $_POST['section_visibility'] ?? [];
    if (!is_string($postedToken) || !hash_equals($sectionsToken, $postedToken)) {
        http_response_code(403);
        $sectionError = 'نشست فرم معتبر نیست. صفحه را تازه‌سازی کنید.';
    } else {
        foreach (STOREFRONT_SECTIONS as $key => $label) {
            if (!in_array($visibility[$key] ?? null, ['0', '1'], true)) {
                http_response_code(422);
                $sectionError = 'وضعیت نمایش بخش‌ها را مشخص کنید.';
                break;
            }
        }

        if ($sectionError === null) {
            $stmt = $db->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
            $db->begin_transaction();
            try {
                foreach (STOREFRONT_SECTIONS as $key => $label) {
                    $value = $visibility[$key];
                    $stmt->bind_param('ss', $key, $value);
                    if (!$stmt->execute()) {
                        throw new RuntimeException('Failed to save storefront section visibility.');
                    }
                }
                $db->commit();
                $_SESSION['storefront_sections_saved'] = true;
                header('Location: settings.php#storefront-sections', true, 303);
                exit;
            } catch (Throwable $e) {
                $db->rollback();
                error_log($e->getMessage());
                $sectionError = 'وضعیت نمایش ذخیره نشد. دوباره تلاش کنید.';
            }
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'shop_title' => trim($_POST['shop_title'] ?? ''),
        'shop_phone' => trim($_POST['shop_phone'] ?? ''),
        'shop_email' => trim($_POST['shop_email'] ?? ''),
        'shipping_cost' => trim($_POST['shipping_cost'] ?? '50000'),
        'free_shipping_threshold' => trim($_POST['free_shipping_threshold'] ?? '2000000'),
        'shop_address' => trim($_POST['shop_address'] ?? ''),
        'support_hours' => trim($_POST['support_hours'] ?? 'شنبه تا چهارشنبه ۹ الی ۱۸'),
    ];

    foreach ($fields as $k => $v) {
        $stmt = $db->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = ?");
        $stmt->bind_param("sss", $k, $v, $v);
        $stmt->execute();
    }

    $msg = "تنظیمات فروشگاه با موفقیت ذخیره شد.";
}

// Fetch all settings
$settings = [];
$res = $db->query("SELECT key_name, value FROM settings");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $settings[$r['key_name']] = $r['value'];
    }
}

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">تنظیمات عمومی فروشگاه</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">پیکربندی اطلاعات تماس، هزینه ارسال سفارش‌ها، و مشخصات کلی فروشگاه کارین</p>
    </div>
  </div>

  <?php if ($msg): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(16,199,111,0.15); border: 1px solid #10c76f; color: #10c76f; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="settings.php" class="panel" style="padding: 24px; max-width: 800px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <!-- Shop Title -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">نام و عنوان فروشگاه</label>
        <input type="text" name="shop_title" value="<?= htmlspecialchars($settings['shop_title'] ?? 'کارین شاپ - مرجع تخصصی مکمل‌های ورزشی و اورجینال') ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Phone -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">شماره تماس پشتیبانی</label>
        <input type="text" name="shop_phone" value="<?= htmlspecialchars($settings['shop_phone'] ?? '021-88990011') ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
      </div>

      <!-- Email -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">ایمیل رسمی فروشگاه</label>
        <input type="email" name="shop_email" value="<?= htmlspecialchars($settings['shop_email'] ?? 'info@karinshop.ir') ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
      </div>

      <!-- Shipping Cost -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">هزینه ثابت ارسال (تومان)</label>
        <input type="number" name="shipping_cost" value="<?= htmlspecialchars($settings['shipping_cost'] ?? '50000') ?>" step="1000" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Free Shipping Threshold -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">حداقل سفارش برای ارسال رایگان (تومان)</label>
        <input type="number" name="free_shipping_threshold" value="<?= htmlspecialchars($settings['free_shipping_threshold'] ?? '2000000') ?>" step="50000" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Support Hours -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">ساعات پاسخگویی و پشتیبانی</label>
        <input type="text" name="support_hours" value="<?= htmlspecialchars($settings['support_hours'] ?? 'شنبه تا چهارشنبه ۹ الی ۱۸ - پنجشنبه‌ها ۹ الی ۱۴') ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Address -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">آدرس فروشگاه / انبار مرکزی</label>
        <textarea name="shop_address" rows="3" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"><?= htmlspecialchars($settings['shop_address'] ?? 'تهران، سعادت‌آباد، میدان کاج، مجتمع ورزشی کارین') ?></textarea>
      </div>
    </div>

    <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line);">
      <button type="submit" style="padding: 10px 24px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
        ذخیره تنظیمات
      </button>
    </div>
  </form>
  <section id="storefront-sections" class="panel" style="padding: 24px; max-width: 800px; margin-top: 24px;" aria-labelledby="storefront-sections-title">
    <h2 id="storefront-sections-title" style="font-size: 18px; font-weight: 700;">نمایش بخش‌های سایت</h2>
    <?php if ($sectionError !== null || $sectionSaved): ?>
      <p role="status" style="margin-top: 12px;"><?= htmlspecialchars($sectionError ?? 'وضعیت نمایش بخش‌ها ذخیره شد.') ?></p>
    <?php endif; ?>
    <form method="POST" action="settings.php#storefront-sections">
      <input type="hidden" name="form" value="storefront_sections">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($sectionsToken) ?>">
      <?php foreach (STOREFRONT_SECTIONS as $key => $label): ?>
        <?php $visible = isStorefrontSectionVisible($settings, $key); ?>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 16px;">
          <label for="<?= $key ?>" style="font-weight: 600;"><?= htmlspecialchars($label) ?></label>
          <select id="<?= $key ?>" name="section_visibility[<?= $key ?>]" style="font-family: inherit; min-height: 44px; min-width: 150px; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text);">
            <option value="1"<?= $visible ? ' selected' : '' ?>>نمایش داده شود</option>
            <option value="0"<?= !$visible ? ' selected' : '' ?>>مخفی باشد</option>
          </select>
        </div>
      <?php endforeach; ?>
      <button type="submit" style="margin-top: 20px; min-height: 44px; padding: 10px 24px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
        ذخیره وضعیت نمایش
      </button>
    </form>
  </section>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
