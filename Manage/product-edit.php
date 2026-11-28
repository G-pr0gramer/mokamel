<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/ProductStock.php';

$db = Database::connect();

$productId = (int)($_GET['id'] ?? 0);
if (!$productId) {
    header("Location: products.php");
    exit;
}

$pageTitle = 'ویرایش محصول';
$assetBase = '../public';

$error = null;
$success = null;

// Fetch Product
$pStmt = $db->prepare("SELECT * FROM products WHERE id = ?");
$pStmt->bind_param("i", $productId);
$pStmt->execute();
$product = $pStmt->get_result()->fetch_assoc();

if (!$product) {
    header("Location: products.php");
    exit;
}

// Fetch Primary Variant
$vStmt = $db->prepare("SELECT * FROM product_variants WHERE product_id = ? ORDER BY is_default DESC, id ASC LIMIT 1");
$vStmt->bind_param("i", $productId);
$vStmt->execute();
$variant = $vStmt->get_result()->fetch_assoc();

// Fetch Main Image
$imgStmt = $db->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1");
$imgStmt->bind_param("i", $productId);
$imgStmt->execute();
$img = $imgStmt->get_result()->fetch_assoc();

// Categories & Brands
$categories = $db->query("SELECT id, title FROM categories ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);
$brands = $db->query("SELECT id, title FROM brands ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

$stockAvailability = $variant && ($variant['stock'] === null || (int)$variant['stock'] > 0) ? 'available' : 'unavailable';
$stockInput = (string)($variant['stock'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $brandId = (int)($_POST['brand_id'] ?? 0);
    $shortDesc = trim($_POST['short_description'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $discountPrice = !empty($_POST['discount_price']) ? (float)$_POST['discount_price'] : null;
    $stockAvailability = is_string($_POST['stock_availability'] ?? null) ? $_POST['stock_availability'] : '';
    $stockInput = isset($_POST['stock']) && !is_string($_POST['stock']) ? '-' : trim($_POST['stock'] ?? '');
    try {
        $stock = parseProductStock($stockAvailability, $stockInput);
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }
    $sku = trim($_POST['sku'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;
    $imagePath = $img['image'] ?? 'images/svg/shop.png';

    // Handle Mobile/Desktop File Upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['product_image']['tmp_name'];
        $fileName = $_FILES['product_image']['name'];
        $fileSize = $_FILES['product_image']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

        if (in_array($ext, $allowedExts) && $fileSize <= 10 * 1024 * 1024) {
            $uploadDir = __DIR__ . '/../public/images/products/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $newFileName = 'product_' . time() . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
            $destPath = $uploadDir . $newFileName;
            if (move_uploaded_file($fileTmp, $destPath)) {
                $imagePath = 'images/products/' . $newFileName;
            }
        }
    } elseif (!empty($_POST['image_path'])) {
        $imagePath = trim($_POST['image_path']);
    }

    if (empty($title)) {
        $error = 'عنوان محصول نمی‌تواند خالی باشد.';
    } elseif ($categoryId <= 0) {
        $error = 'لطفاً دسته‌بندی محصول را انتخاب کنید.';
    } elseif ($price <= 0) {
        $error = 'قیمت محصول باید بزرگتر از صفر باشد.';
    } elseif ($error === null) {
        // Update product
        $upStmt = $db->prepare("
            UPDATE products 
            SET category_id = ?, brand_id = ?, title = ?, slug = ?, short_description = ?, description = ?, status = ? 
            WHERE id = ?
        ");
        $upStmt->bind_param("iissssii", $categoryId, $brandId, $title, $slug, $shortDesc, $desc, $status, $productId);
        
        if ($upStmt->execute()) {
            // Update or Insert variant
            if ($variant) {
                $upVar = $db->prepare("UPDATE product_variants SET sku = ?, price = ?, discount_price = ?, stock = ? WHERE id = ?");
                $upVar->bind_param("sddii", $sku, $price, $discountPrice, $stock, $variant['id']);
                $upVar->execute();
            } else {
                $inVar = $db->prepare("INSERT INTO product_variants (product_id, sku, price, discount_price, stock, is_default, status) VALUES (?, ?, ?, ?, ?, 1, 1)");
                $inVar->bind_param("isddi", $productId, $sku, $price, $discountPrice, $stock);
                $inVar->execute();
            }

            // Update or Insert image
            if (!empty($imagePath)) {
                if ($img) {
                    $upImg = $db->prepare("UPDATE product_images SET image = ? WHERE id = ?");
                    $upImg->bind_param("si", $imagePath, $img['id']);
                    $upImg->execute();
                } else {
                    $inImg = $db->prepare("INSERT INTO product_images (product_id, image, sort_order) VALUES (?, ?, 1)");
                    $inImg->bind_param("is", $productId, $imagePath);
                    $inImg->execute();
                }
            }

            $success = "محصول با موفقیت ویرایش شد.";

            // Reload fresh values
            $pStmt->execute();
            $product = $pStmt->get_result()->fetch_assoc();
            $vStmt->execute();
            $variant = $vStmt->get_result()->fetch_assoc();
            $imgStmt->execute();
            $img = $imgStmt->get_result()->fetch_assoc();
        } else {
            $error = "خطا در به‌روزرسانی محصول: " . $db->error;
        }
    }
}

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">ویرایش محصول</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">ویرایش اطلاعات، قیمت‌گذاری و وضعیت موجودی محصول #<?= $product['id'] ?></p>
    </div>
    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
      <a href="product-variants.php?id=<?= $product['id'] ?>" style="padding: 8px 14px; border-radius: 8px; background: #6c5ce7; color: #fff; font-size: 13px; text-decoration: none; font-weight: 700;">
        مدیریت طعم‌ها و وزن‌ها (تنوع‌ها)
      </a>
      <a href="../public/product-details.php?id=<?= $product['id'] ?>" target="_blank" style="padding: 8px 14px; border-radius: 8px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); font-size: 13px; text-decoration: none;">
        نمایش در فروشگاه
      </a>
      <a href="products.php" style="padding: 8px 14px; border-radius: 8px; border: 1px solid var(--line); color: var(--text); font-size: 13px; text-decoration: none;">
        بازگشت به فهرست
      </a>
    </div>
  </div>

  <?php if ($success): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(16,199,111,0.15); border: 1px solid #10c76f; color: #10c76f; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($success) ?>
    </div>
  <?php endif; ?>
  <?php if ($error): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(255,76,96,0.15); border: 1px solid #ff4c60; color: #ff4c60; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="product-edit.php?id=<?= $product['id'] ?>" enctype="multipart/form-data" class="panel" style="padding: 24px; max-width: 900px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <!-- Title -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">نام و عنوان محصول *</label>
        <input type="text" name="title" required value="<?= htmlspecialchars($product['title']) ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Slug -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">نامک (Slug)</label>
        <input type="text" name="slug" required value="<?= htmlspecialchars($product['slug']) ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- SKU -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">شناسه محصول (SKU)</label>
        <input type="text" name="sku" value="<?= htmlspecialchars($variant['sku'] ?? '') ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Category -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">دسته‌بندی محصول *</label>
        <select name="category_id" required style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $product['category_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Brand -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">برند سازنده</label>
        <select name="brand_id" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="0">بدون برند</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>" <?= $product['brand_id'] == $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Price -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">قیمت اصلی (تومان) *</label>
        <input type="number" name="price" required min="1000" step="1000" value="<?= (int)($variant['price'] ?? 0) ?>" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Discount Price -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">قیمت با تخفیف (تومان)</label>
        <input type="number" name="discount_price" min="0" step="1000" value="<?= $variant['discount_price'] > 0 ? (int)$variant['discount_price'] : '' ?>" placeholder="اختیاری" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <?php require __DIR__ . '/includes/ProductStockFields.php'; ?>

      <!-- Image Upload (Mobile & Desktop Friendly) -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">تصویر اصلی محصول (آپلود مستقیم یا تغییر با گوشی)</label>
        <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
          <label style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; background: #2680ff; color: #fff; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">
            <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            تغییر تصویر از گوشی / کامپیوتر
            <input type="file" name="product_image" id="product_edit_image_input" accept="image/*" style="display: none;" onchange="previewEditProductImg(event)">
          </label>
          <input type="hidden" name="image_path" value="<?= htmlspecialchars($img['image'] ?? '') ?>">
          <span style="font-size: 12px; color: var(--muted);" id="edit_image_filename_text"><?= !empty($img['image']) ? 'تصویر فعلی: ' . htmlspecialchars($img['image']) : 'تصویری ثبت نشده' ?></span>
        </div>
        <div id="product_edit_preview_container" style="margin-top: 12px;">
          <img id="product_edit_preview_img" src="../public/<?= htmlspecialchars($img['image'] ?? 'images/svg/shop.png') ?>" alt="پیش‌نمایش تصویر" style="max-height: 140px; border-radius: 8px; border: 1px solid var(--line); object-fit: contain; background: #fff; padding: 4px;">
        </div>
        <script>
          function previewEditProductImg(e) {
            var file = e.target.files[0];
            if (file) {
              document.getElementById('edit_image_filename_text').innerText = 'تصویر جدید: ' + file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
              var reader = new FileReader();
              reader.onload = function(evt) {
                var img = document.getElementById('product_edit_preview_img');
                img.src = evt.target.result;
              };
              reader.readAsDataURL(file);
            }
          }
        </script>
      </div>

      <!-- Short Description -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">توضیحات کوتاه</label>
        <textarea name="short_description" rows="2" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"><?= htmlspecialchars($product['short_description'] ?? '') ?></textarea>
      </div>

      <!-- Full Description -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">توضیحات تخصصی و مشخصات (با ویرایشگر هوشمند)</label>
        <textarea name="description" class="tinymce-editor" rows="6" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
      </div>

      <!-- Status Checkbox -->
      <div style="grid-column: span 2; display: flex; align-items: center; gap: 8px;">
        <input type="checkbox" id="status-toggle" name="status" value="1" <?= $product['status'] == 1 ? 'checked' : '' ?> style="width: 18px; height: 18px; cursor: pointer;">
        <label for="status-toggle" style="font-size: 13px; font-weight: 600; color: var(--text); cursor: pointer;">وضعیت انتشار: فعال در فروشگاه</label>
      </div>
    </div>

    <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line); display: flex; gap: 12px;">
      <button type="submit" style="padding: 10px 24px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
        ذخیره تغییرات
      </button>
      <a href="products.php" style="padding: 10px 18px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); border-radius: 8px; font-size: 13px; text-decoration: none;">
        انصراف
      </a>
    </div>
  </form>
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/tinymce/6.8.3/tinymce.min.js"></script>
<script>
  if (typeof tinymce !== 'undefined') {
    tinymce.init({
      selector: 'textarea.tinymce-editor',
      directionality: 'rtl',
      height: 300,
      menubar: false,
      plugins: 'link lists table code wordcount',
      toolbar: 'undo redo | bold italic underline | formatselect | alignleft aligncenter alignright | bullist numlist | link table | code',
      content_style: 'body { font-family: Vazirmatn, Tahoma, sans-serif; font-size: 14px; direction: rtl; text-align: right; line-height: 1.8; }'
    });
  }
</script>

<?php require __DIR__ . '/includes/Footer.php'; ?>
