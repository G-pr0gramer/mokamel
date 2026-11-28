<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();
$db->set_charset('utf8mb4');

$productId = (int)($_GET['id'] ?? 0);
if (!$productId) {
    header("Location: products.php");
    exit;
}

// Fetch Product
$pStmt = $db->prepare("SELECT p.*, c.title as category_title, b.title as brand_title FROM products p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN brands b ON b.id = p.brand_id WHERE p.id = ?");
$pStmt->bind_param("i", $productId);
$pStmt->execute();
$product = $pStmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: products.php");
    exit;
}

$pageTitle = 'تنوع‌ها و طعم/وزن: ' . $product['title'];
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Variant Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create_variant') {
        $sku = trim($_POST['sku'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
        $stock = (int)($_POST['stock'] ?? 0);
        $isDefault = isset($_POST['is_default']) ? 1 : 0;
        $flavorValId = (int)($_POST['flavor_val_id'] ?? 0);
        $weightValId = (int)($_POST['weight_val_id'] ?? 0);

        if (empty($sku)) {
            $sku = 'MK-' . $productId . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
        }

        if ($price <= 0) {
            $error = "قیمت محصول باید بزرگتر از صفر باشد.";
        } else {
            // If setting default, unset others
            if ($isDefault) {
                $db->query("UPDATE product_variants SET is_default = 0 WHERE product_id = $productId");
            }

            $stmt = $db->prepare("INSERT INTO product_variants (product_id, sku, price, discount_price, stock, is_default, status) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param("isddii", $productId, $sku, $price, $discountPrice, $stock, $isDefault);
            if ($stmt->execute()) {
                $newVarId = $stmt->insert_id;

                // Insert Flavor attribute if selected
                if ($flavorValId > 0) {
                    $db->query("INSERT IGNORE INTO variant_attributes (variant_id, attribute_value_id) VALUES ($newVarId, $flavorValId)");
                }
                // Insert Weight attribute if selected
                if ($weightValId > 0) {
                    $db->query("INSERT IGNORE INTO variant_attributes (variant_id, attribute_value_id) VALUES ($newVarId, $weightValId)");
                }

                $msg = "تنوع جدید با موفقیت به محصول افزوده شد.";
            } else {
                $error = "خطا در افزودن تنوع: " . $db->error;
            }
        }
    } elseif ($action === 'set_default') {
        $varId = (int)($_POST['variant_id'] ?? 0);
        if ($varId > 0) {
            $db->query("UPDATE product_variants SET is_default = 0 WHERE product_id = $productId");
            $db->query("UPDATE product_variants SET is_default = 1 WHERE id = $varId");
            $msg = "تنوع پیش‌فرض تغییر یافت.";
        }
    } elseif ($action === 'delete_variant') {
        $varId = (int)($_POST['variant_id'] ?? 0);
        if ($varId > 0) {
            // Count total variants
            $cnt = $db->query("SELECT COUNT(*) as c FROM product_variants WHERE product_id = $productId")->fetch_assoc()['c'];
            if ($cnt <= 1) {
                $error = "امکان حذف تنها تنوع موجود برای محصول وجود ندارد (حداقل یک تنوع قیمت باید وجود داشته باشد).";
            } else {
                $db->query("DELETE FROM variant_attributes WHERE variant_id = $varId");
                $db->query("DELETE FROM product_variants WHERE id = $varId");
                // Ensure at least one default
                $chkDef = $db->query("SELECT id FROM product_variants WHERE product_id = $productId AND is_default = 1")->fetch_assoc();
                if (!$chkDef) {
                    $db->query("UPDATE product_variants SET is_default = 1 WHERE product_id = $productId LIMIT 1");
                }
                $msg = "تنوع با موفقیت حذف شد.";
            }
        }
    }
}

// Fetch all variants for this product
$vSql = "SELECT * FROM product_variants WHERE product_id = ? ORDER BY is_default DESC, id ASC";
$vStmt = $db->prepare($vSql);
$vStmt->bind_param("i", $productId);
$vStmt->execute();
$variants = $vStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Fetch flavor and weight options from attributes
$flavors = $db->query("SELECT id, value FROM attribute_values WHERE attribute_id = 1 ORDER BY value ASC")->fetch_all(MYSQLI_ASSOC);
$weights = $db->query("SELECT id, value FROM attribute_values WHERE attribute_id = 2 ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <!-- Page Header -->
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 18px; font-weight: 700; color: var(--text);">
        مدیریت تنوع‌ها، طعم و وزن: <span style="color: #176cff;"><?= htmlspecialchars($product['title']) ?></span>
      </h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">تعریف طعم‌های مختلف، وزن‌ها و اندازه‌ها، قیمت و موجودی انبار برای هر تنوع</p>
    </div>
    <div style="display: flex; gap: 8px;">
      <a href="product-edit.php?id=<?= $productId ?>" style="padding: 8px 14px; border-radius: 8px; border: 1px solid var(--line); color: var(--text); font-size: 13px; text-decoration: none;">
        ویرایش مشخصات اصلی محصول
      </a>
      <a href="../public/product-details.php?id=<?= $productId ?>" target="_blank" style="padding: 8px 14px; border-radius: 8px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); font-size: 13px; text-decoration: none;">
        نمایش در فروشگاه
      </a>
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

  <div style="display: grid; grid-template-columns: 360px 1fr; gap: 20px; align-items: start;" class="responsive-grid-2">
    <!-- Add New Variant Form -->
    <div class="panel" style="padding: 20px;">
      <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 16px; color: var(--text);">
        + افزودن تنوع جدید (طعم / وزن)
      </h2>
      <form method="POST" action="product-variants.php?id=<?= $productId ?>">
        <input type="hidden" name="action" value="create_variant">

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">طعم محصول</label>
          <select name="flavor_val_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
            <option value="0">بدون طعم / طعم مشخص نشده</option>
            <?php foreach ($flavors as $fl): ?>
              <option value="<?= $fl['id'] ?>"><?= htmlspecialchars($fl['value']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">وزن یا حجم بسته‌بندی</label>
          <select name="weight_val_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
            <option value="0">بدون وزن مشخص</option>
            <?php foreach ($weights as $wt): ?>
              <option value="<?= $wt['id'] ?>"><?= htmlspecialchars($wt['value']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">قیمت اصلی این تنوع (تومان) *</label>
          <input type="number" name="price" required min="1000" step="1000" placeholder="مثال: 5750000" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
        </div>

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">قیمت با تخفیف (تومان)</label>
          <input type="number" name="discount_price" min="0" step="1000" placeholder="اختیاری" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
        </div>

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">موجودی انبار *</label>
          <input type="number" name="stock" required min="0" value="10" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
        </div>

        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">شناسه اختصاصی (SKU)</label>
          <input type="text" name="sku" placeholder="اختیاری (خودکار ساخته می‌شود)" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
        </div>

        <div style="margin-bottom: 16px; display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" id="var-default" name="is_default" value="1" style="width: 16px; height: 16px;">
          <label for="var-default" style="font-size: 12px; color: var(--text); cursor: pointer;">تنوع پیش‌فرض این محصول باشد</label>
        </div>

        <button type="submit" style="width: 100%; padding: 10px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          ثبت تنوع
        </button>
      </form>
    </div>

    <!-- Existing Variants List -->
    <div class="panel">
      <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
        <h2>تنوع‌های فعال محصول <small>(<?= count($variants) ?> تنوع)</small></h2>
      </div>

      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 14px;">ویژگی‌ها (طعم و وزن)</th>
              <th style="padding: 12px 14px;">کد SKU</th>
              <th style="padding: 12px 14px;">قیمت و تخفیف</th>
              <th style="padding: 12px 14px; text-align: center;">موجودی</th>
              <th style="padding: 12px 14px; text-align: center;">پیش‌فرض</th>
              <th style="padding: 12px 14px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($variants as $idx => $v): ?>
              <?php
              $vid = (int)$v['id'];
              // Fetch attributes for this variant
              $vaSql = "SELECT av.value FROM variant_attributes va JOIN attribute_values av ON av.id = va.attribute_value_id WHERE va.variant_id = $vid";
              $vaRes = $db->query($vaSql);
              $attrVals = [];
              if ($vaRes) {
                  while ($row = $vaRes->fetch_assoc()) {
                      $attrVals[] = $row['value'];
                  }
              }
              $attrText = !empty($attrVals) ? implode(' - ', $attrVals) : 'تنوع بدون مشخصه #' . ($idx + 1);
              $hasDisc = ($v['discount_price'] > 0 && $v['discount_price'] < $v['price']);
              ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <!-- Attributes -->
                <td style="padding: 12px 14px; font-weight: 700;">
                  <span style="display: inline-block; padding: 4px 10px; border-radius: 6px; background: rgba(38,128,255,0.12); color: #176cff;">
                    <?= htmlspecialchars($attrText) ?>
                  </span>
                </td>

                <!-- SKU -->
                <td style="padding: 12px 14px; direction: ltr; text-align: right; font-family: monospace; font-size: 12px; color: var(--muted);">
                  <?= htmlspecialchars($v['sku']) ?>
                </td>

                <!-- Price -->
                <td style="padding: 12px 14px;">
                  <?php if ($hasDisc): ?>
                    <del style="font-size: 11px; color: var(--muted); display: block;"><?= number_format($v['price']) ?></del>
                    <span style="font-weight: 700; color: #10c76f;"><?= number_format($v['discount_price']) ?> تومان</span>
                  <?php else: ?>
                    <span style="font-weight: 700;"><?= number_format($v['price']) ?> تومان</span>
                  <?php endif; ?>
                </td>

                <!-- Stock -->
                <td style="padding: 12px 14px; text-align: center;">
                  <?php if ($v['stock'] === null || $v['stock'] > 0): ?>
                    <span style="padding: 3px 8px; border-radius: 6px; background: #10c76f22; color: #10c76f; font-weight: 700; font-size: 12px;">
                      <?= $v['stock'] === null ? 'موجود، بدون شمارش' : (int)$v['stock'] . ' عدد' ?>
                    </span>
                  <?php else: ?>
                    <span style="padding: 3px 8px; border-radius: 6px; background: #ff4c6022; color: #ff4c60; font-weight: 700; font-size: 11px;">
                      ناموجود
                    </span>
                  <?php endif; ?>
                </td>

                <!-- Default Badge -->
                <td style="padding: 12px 14px; text-align: center;">
                  <?php if ($v['is_default']): ?>
                    <span style="padding: 3px 8px; border-radius: 12px; background: #176cff; color: #fff; font-size: 11px; font-weight: 700;">
                      پیش‌فرض
                    </span>
                  <?php else: ?>
                    <form method="POST" action="product-variants.php?id=<?= $productId ?>" style="display: inline;">
                      <input type="hidden" name="action" value="set_default">
                      <input type="hidden" name="variant_id" value="<?= $v['id'] ?>">
                      <button type="submit" style="padding: 3px 8px; border-radius: 12px; background: var(--surface-2); border: 1px solid var(--line); color: var(--muted); font-size: 11px; cursor: pointer;">
                        انتخاب
                      </button>
                    </form>
                  <?php endif; ?>
                </td>

                <!-- Actions -->
                <td style="padding: 12px 14px; text-align: center;">
                  <form method="POST" action="product-variants.php?id=<?= $productId ?>" onsubmit="return confirm('آیا از حذف این تنوع اطمینان دارید؟');" style="display: inline;">
                    <input type="hidden" name="action" value="delete_variant">
                    <input type="hidden" name="variant_id" value="<?= $v['id'] ?>">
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
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
