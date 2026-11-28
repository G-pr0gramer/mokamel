<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/ProductStock.php';

$db = Database::connect();

$pageTitle = 'افزودن محصول جدید';
$assetBase = '../public';

$error = null;
$success = null;

// Categories & Brands
$categories = $db->query("SELECT id, title FROM categories WHERE status = 1 ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);
$brands = $db->query("SELECT id, title FROM brands WHERE status = 1 ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

$stockAvailability = '';
$stockInput = '';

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
    $imagePath = 'images/svg/shop.png';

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
        if (empty($slug)) {
            // Auto generate slug
            $slug = preg_replace('/\s+/', '-', mb_strtolower($title, 'UTF-8'));
            $slug = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '', $slug);
            $slug .= '-' . time();
        }
        if (empty($sku)) {
            $sku = 'SKU-' . strtoupper(substr(md5(uniqid()), 0, 8));
        }

        $db->begin_transaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO products (category_id, brand_id, title, slug, short_description, description, status, rating, reviews_count) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 5.0, 0)
            ");
            $stmt->bind_param("iissssi", $categoryId, $brandId, $title, $slug, $shortDesc, $desc, $status);
            if (!$stmt->execute()) {
                throw new RuntimeException($stmt->error);
            }
            $newProductId = $stmt->insert_id;

            // Insert default variant
            $vStmt = $db->prepare("
                INSERT INTO product_variants (product_id, sku, price, discount_price, stock, is_default, status) 
                VALUES (?, ?, ?, ?, ?, 1, 1)
            ");
            $vStmt->bind_param("isddi", $newProductId, $sku, $price, $discountPrice, $stock);
            if (!$vStmt->execute()) {
                throw new RuntimeException($vStmt->error);
            }

            // Insert image
            if (!empty($imagePath)) {
                $iStmt = $db->prepare("
                    INSERT INTO product_images (product_id, image, alt, sort_order) 
                    VALUES (?, ?, ?, 1)
                ");
                $iStmt->bind_param("iss", $newProductId, $imagePath, $title);
                if (!$iStmt->execute()) {
                    throw new RuntimeException($iStmt->error);
                }
            }

            $db->commit();
            header("Location: products.php?msg=" . urlencode("محصول جدید با موفقیت اضافه شد."));
            exit;
        } catch (Throwable $e) {
            $db->rollback();
            error_log($e->getMessage());
            $error = 'ثبت محصول انجام نشد. اسلاگ و کد محصول را بررسی کنید.';
        }
    }
}

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">افزودن محصول جدید</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">ثبت اطلاعات کامل مکمل، قیمت، تنوع اولیه و موجودی انبار</p>
    </div>
    <a href="products.php" style="padding: 8px 16px; border-radius: 8px; border: 1px solid var(--line); color: var(--text); font-size: 13px; text-decoration: none;">
      بازگشت به فهرست محصولات
    </a>
  </div>

  <?php if ($error): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(255,76,96,0.15); border: 1px solid #ff4c60; color: #ff4c60; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="POST" action="product-create.php" enctype="multipart/form-data" class="panel" style="padding: 24px; max-width: 900px;">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
      <!-- Title -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">نام و عنوان محصول *</label>
        <input type="text" name="title" required value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="مثال: پروتئین وی ۱۰۰٪ گلد استاندارد اپتیموم نوتریشن ۲۲۷۰ گرم" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Slug -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">نامک (Slug انگلیسی یا فارسی)</label>
        <input type="text" name="slug" value="<?= htmlspecialchars($_POST['slug'] ?? '') ?>" placeholder="اختیاری - در صورت خالی بودن خودکار ساخته می‌شود" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- SKU -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">شناسه محصول (SKU)</label>
        <input type="text" name="sku" value="<?= htmlspecialchars($_POST['sku'] ?? '') ?>" placeholder="مثال: ON-WHEY-2270" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Category -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">دسته‌بندی محصول *</label>
        <select name="category_id" required style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="">انتخاب دسته‌بندی</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Brand -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">برند سازنده</label>
        <select name="brand_id" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="0">بدون برند</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>"><?= htmlspecialchars($b['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <!-- Price -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">قیمت اصلی (تومان) *</label>
        <input type="number" name="price" required min="1000" step="1000" placeholder="مثال: 5750000" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <!-- Discount Price -->
      <div>
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">قیمت با تخفیف (تومان)</label>
        <input type="number" name="discount_price" min="0" step="1000" placeholder="اختیاری - در صورت داشتن تخفیف" style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <?php require __DIR__ . '/includes/ProductStockFields.php'; ?>

      <!-- Image Upload (Mobile & Desktop Friendly) -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">تصویر اصلی محصول (آپلود مستقیم یا عکس‌برداری با گوشی)</label>
        <div style="display: flex; flex-wrap: wrap; gap: 15px; align-items: center;">
          <label style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; background: #2680ff; color: #fff; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 600;">
            <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            انتخاب تصویر از گوشی / کامپیوتر
            <input type="file" name="product_image" id="product_image_input" accept="image/*" style="display: none;" onchange="previewProductImg(event)">
          </label>
          <span style="font-size: 12px; color: var(--muted);" id="image_filename_text">هیچ فایلی انتخاب نشده است</span>
        </div>
        <div id="product_preview_container" style="display: none; margin-top: 12px;">
          <img id="product_preview_img" src="" alt="پیش‌نمایش تصویر" style="max-height: 140px; border-radius: 8px; border: 1px solid var(--line); object-fit: contain; background: #fff; padding: 4px;">
        </div>
        <script>
          function previewProductImg(e) {
            var file = e.target.files[0];
            if (file) {
              document.getElementById('image_filename_text').innerText = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
              var reader = new FileReader();
              reader.onload = function(evt) {
                var img = document.getElementById('product_preview_img');
                img.src = evt.target.result;
                document.getElementById('product_preview_container').style.display = 'block';
              };
              reader.readAsDataURL(file);
            }
          }
        </script>
      </div>

      <!-- Short Description -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">توضیحات کوتاه</label>
        <textarea name="short_description" rows="2" placeholder="خلاصه ویژگی‌های کلیدی محصول..." style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
      </div>

      <!-- Full Description -->
      <div style="grid-column: span 2;">
        <label style="display: block; font-size: 13px; font-weight: 600; color: var(--text); margin-bottom: 8px;">توضیحات و مشخصات تخصصی (با ویرایشگر هوشمند)</label>
        <textarea name="description" class="tinymce-editor" rows="6" placeholder="توضیحات کامل، نحوه مصرف، جدول ارزش غذایی و ترکیبات..." style="width: 100%; padding: 10px 14px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
      </div>

      <!-- Status Checkbox -->
      <div style="grid-column: span 2; display: flex; align-items: center; gap: 8px;">
        <input type="checkbox" id="status-toggle" name="status" value="1" checked style="width: 18px; height: 18px; cursor: pointer;">
        <label for="status-toggle" style="font-size: 13px; font-weight: 600; color: var(--text); cursor: pointer;">محصول بلافاصله در فروشگاه فعال و قابل سفارش باشد</label>
      </div>
    </div>

    <div style="margin-top: 24px; padding-top: 20px; border-top: 1px solid var(--line); display: flex; gap: 12px;">
      <button type="submit" style="padding: 10px 24px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
        ذخیره و ثبت محصول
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
