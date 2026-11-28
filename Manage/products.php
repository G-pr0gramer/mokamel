<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت محصولات';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Actions (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $prodId = (int)($_POST['product_id'] ?? 0);

    if ($action === 'toggle_status' && $prodId > 0) {
        $stmt = $db->prepare("UPDATE products SET status = IF(status = 1, 0, 1) WHERE id = ?");
        $stmt->bind_param("i", $prodId);
        if ($stmt->execute()) {
            $msg = "وضعیت محصول با موفقیت تغییر کرد.";
        } else {
            $error = "خطا در تغییر وضعیت محصول.";
        }
    } elseif ($action === 'delete_product' && $prodId > 0) {
        // Delete related variants, images, reviews first
        $db->query("DELETE FROM product_images WHERE product_id = $prodId");
        $db->query("DELETE FROM product_variants WHERE product_id = $prodId");
        $db->query("DELETE FROM product_reviews WHERE product_id = $prodId");
        $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $prodId);
        if ($stmt->execute()) {
            $msg = "محصول و کلیه اطلاعات مربوطه با موفقیت حذف شد.";
        } else {
            $error = "خطا در حذف محصول: " . $stmt->error;
        }
    }
}

// Filters
$search = trim($_GET['search'] ?? '');
$catFilter = (int)($_GET['category'] ?? 0);
$brandFilter = (int)($_GET['brand'] ?? 0);
$stockFilter = trim($_GET['stock'] ?? 'all');
$statusFilter = trim($_GET['status'] ?? 'all');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where[] = "(p.title LIKE ? OR p.slug LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($catFilter > 0) {
    $where[] = "p.category_id = ?";
    $params[] = $catFilter;
    $types .= "i";
}

if ($brandFilter > 0) {
    $where[] = "p.brand_id = ?";
    $params[] = $brandFilter;
    $types .= "i";
}

if ($statusFilter === '1' || $statusFilter === '0') {
    $where[] = "p.status = ?";
    $params[] = (int)$statusFilter;
    $types .= "i";
}

$having = "";
if ($stockFilter === 'in_stock') {
    $having = "HAVING total_stock > 0 OR has_untracked_stock = 1";
} elseif ($stockFilter === 'out_of_stock') {
    $having = "HAVING total_stock = 0 AND has_untracked_stock = 0";
}

$whereSql = implode(" AND ", $where);

// Categories & Brands for filters
$categories = $db->query("SELECT id, title FROM categories ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);
$brands = $db->query("SELECT id, title FROM brands ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

// Count Query
$countSql = "
    SELECT COUNT(*) as total FROM (
        SELECT p.id, COALESCE(SUM(pv.stock), 0) AS total_stock,
               MAX(CASE WHEN pv.id IS NOT NULL AND pv.stock IS NULL THEN 1 ELSE 0 END) AS has_untracked_stock
        FROM products p
        LEFT JOIN product_variants pv ON pv.product_id = p.id
        WHERE $whereSql
        GROUP BY p.id
        $having
    ) as filtered_prods
";
$countStmt = $db->prepare($countSql);
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalProducts = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, ceil($totalProducts / $perPage));

// Products Fetch Query
$fetchSql = "
    SELECT 
        p.id, 
        p.title, 
        p.slug, 
        p.status, 
        p.rating, 
        p.reviews_count, 
        p.created_at,
        c.title AS category_title,
        b.title AS brand_title,
        COALESCE(SUM(pv.stock), 0) AS total_stock,
        MAX(CASE WHEN pv.id IS NOT NULL AND pv.stock IS NULL THEN 1 ELSE 0 END) AS has_untracked_stock,
        MIN(pv.price) AS min_price,
        MIN(pv.discount_price) AS min_discount_price,
        (
            SELECT pi.image 
            FROM product_images pi 
            WHERE pi.product_id = p.id 
            ORDER BY pi.sort_order ASC, pi.id ASC 
            LIMIT 1
        ) AS main_image
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    LEFT JOIN brands b ON b.id = p.brand_id
    LEFT JOIN product_variants pv ON pv.product_id = p.id
    WHERE $whereSql
    GROUP BY p.id
    $having
    ORDER BY p.id DESC
    LIMIT ? OFFSET ?
";

$fetchStmt = $db->prepare($fetchSql);
$bindParams = $params;
$bindParams[] = $perPage;
$bindParams[] = $offset;
$fetchStmt->bind_param($types . "ii", ...$bindParams);
$fetchStmt->execute();
$products = $fetchStmt->get_result()->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <!-- Page Header -->
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت محصولات فروشگاه</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">فهرست کامل محصولات، مدیریت موجودی، قیمت و وضعیت نمایش در فروشگاه</p>
    </div>
    <a href="product-create.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: linear-gradient(135deg, #176cff, #1e7aff); color: #fff; font-size: 13px; font-weight: 700; border-radius: 10px; text-decoration: none; box-shadow: 0 4px 15px rgba(23,108,255,0.35);">
      <svg style="width: 18px; height: 18px;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      افزودن محصول جدید
    </a>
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

  <!-- Filters Panel -->
  <div class="panel" style="margin-bottom: 20px; padding: 16px;">
    <form method="GET" action="products.php" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)) 100px; gap: 12px; align-items: end;">
      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">جستجوی محصول</label>
        <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="نام یا اسلاگ..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">دسته‌بندی</label>
        <select name="category" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="0">همه دسته‌ها</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">برند سازنده</label>
        <select name="brand" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="0">همه برندها</option>
          <?php foreach ($brands as $b): ?>
            <option value="<?= $b['id'] ?>" <?= $brandFilter == $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">وضعیت موجودی</label>
        <select name="stock" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="all" <?= $stockFilter === 'all' ? 'selected' : '' ?>>همه</option>
          <option value="in_stock" <?= $stockFilter === 'in_stock' ? 'selected' : '' ?>>فقط موجود</option>
          <option value="out_of_stock" <?= $stockFilter === 'out_of_stock' ? 'selected' : '' ?>>ناموجود</option>
        </select>
      </div>

      <div>
        <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">وضعیت انتشار</label>
        <select name="status" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>همه</option>
          <option value="1" <?= $statusFilter === '1' ? 'selected' : '' ?>>فعال (منتشر شده)</option>
          <option value="0" <?= $statusFilter === '0' ? 'selected' : '' ?>>پیش‌نویس / غیرفعال</option>
        </select>
      </div>

      <div>
        <button type="submit" style="width: 100%; padding: 9px 12px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; border: none;">
          اعمال فیلتر
        </button>
      </div>
    </form>
  </div>

  <!-- Products Table Panel -->
  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center;">
      <h2>فهرست محصولات <small>(<?= $totalProducts ?> محصول)</small></h2>
    </div>

    <?php if (empty($products)): ?>
      <div class="empty-state">هیچ محصولی با معیارهای جستجو یافت نشد.</div>
    <?php else: ?>
      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 16px; width: 60px;">تصویر</th>
              <th style="padding: 12px 16px;">نام و عنوان محصول</th>
              <th style="padding: 12px 16px;">دسته‌بندی و برند</th>
              <th style="padding: 12px 16px;">قیمت پایه</th>
              <th style="padding: 12px 16px; text-align: center;">موجودی</th>
              <th style="padding: 12px 16px; text-align: center;">امتیاز</th>
              <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
              <th style="padding: 12px 16px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p): ?>
              <?php
              $imgUrl = !empty($p['main_image']) ? '../public/' . htmlspecialchars($p['main_image']) : '../public/assets/images/placeholder.png';
              $isAvailable = $p['total_stock'] > 0 || $p['has_untracked_stock'];
              $hasDiscount = $p['min_discount_price'] > 0 && $p['min_discount_price'] < $p['min_price'];
              ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <!-- Image -->
                <td style="padding: 12px 16px;">
                  <div style="width: 48px; height: 48px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    <img src="<?= $imgUrl ?>" alt="" style="max-width: 100%; max-height: 100%; object-fit: contain;">
                  </div>
                </td>

                <!-- Title & Slug -->
                <td style="padding: 12px 16px;">
                  <a href="../public/product-details.php?id=<?= $p['id'] ?>" target="_blank" style="font-weight: 700; color: var(--text); text-decoration: none; display: block; font-size: 14px;" title="<?= htmlspecialchars($p['title']) ?>">
                    <?= htmlspecialchars($p['title']) ?>
                  </a>
                  <span style="font-size: 11px; color: var(--muted); direction: ltr; display: inline-block;">
                    slug: <?= htmlspecialchars($p['slug']) ?>
                  </span>
                </td>

                <!-- Category & Brand -->
                <td style="padding: 12px 16px;">
                  <span style="display: block; font-size: 12px; color: #176cff; font-weight: 600;">
                    <?= htmlspecialchars($p['brand_title'] ?? 'بدون برند') ?>
                  </span>
                  <span style="font-size: 12px; color: var(--muted);">
                    <?= htmlspecialchars($p['category_title'] ?? 'بدون دسته') ?>
                  </span>
                </td>

                <!-- Price -->
                <td style="padding: 12px 16px;">
                  <?php if ($hasDiscount): ?>
                    <del style="font-size: 11px; color: var(--muted); display: block;"><?= number_format($p['min_price']) ?></del>
                    <span style="font-weight: 700; color: #10c76f;"><?= number_format($p['min_discount_price']) ?> تومان</span>
                  <?php elseif ($p['min_price'] > 0): ?>
                    <span style="font-weight: 700;"><?= number_format($p['min_price']) ?> تومان</span>
                  <?php else: ?>
                    <span style="color: var(--muted); font-size: 12px;">تعیین نشده</span>
                  <?php endif; ?>
                </td>

                <!-- Stock -->
                <td style="padding: 12px 16px; text-align: center;">
                  <?php if ($isAvailable): ?>
                    <span style="padding: 3px 8px; border-radius: 6px; background: rgba(16,199,111,0.15); color: #10c76f; font-weight: 700; font-size: 12px;">
                      <?= $p['has_untracked_stock'] ? 'موجود، بدون شمارش' : (int)$p['total_stock'] . ' عدد' ?>
                    </span>
                  <?php else: ?>
                    <span style="padding: 3px 8px; border-radius: 6px; background: rgba(255,76,96,0.15); color: #ff4c60; font-weight: 700; font-size: 11px;">
                      ناموجود
                    </span>
                  <?php endif; ?>
                </td>

                <!-- Rating -->
                <td style="padding: 12px 16px; text-align: center;">
                  <div style="display: inline-flex; align-items: center; gap: 4px; font-weight: 700; font-size: 12px;">
                    <span style="color: #ff9300;">★</span>
                    <span><?= number_format($p['rating'], 1) ?></span>
                    <small style="color: var(--muted); font-size: 10px;">(<?= $p['reviews_count'] ?>)</small>
                  </div>
                </td>

                <!-- Status -->
                <td style="padding: 12px 16px; text-align: center;">
                  <form method="POST" action="products.php" style="display: inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                    <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $p['status'] == 1 ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>" title="کلیک برای تغییر وضعیت">
                      <?= $p['status'] == 1 ? 'فعال' : 'غیرفعال' ?>
                    </button>
                  </form>
                </td>

                <!-- Actions -->
                <td style="padding: 12px 16px; text-align: center; white-space: nowrap;">
                  <div style="display: inline-flex; gap: 6px;">
                    <a href="product-variants.php?id=<?= $p['id'] ?>" style="padding: 5px 8px; background: #6c5ce7; color: #fff; border-radius: 6px; font-size: 11px; text-decoration: none;" title="مدیریت طعم‌ها و وزن‌ها (تنوع‌ها)">
                      طعم و وزن
                    </a>
                    <a href="product-edit.php?id=<?= $p['id'] ?>" style="padding: 5px 8px; background: #2680ff; color: #fff; border-radius: 6px; font-size: 11px; text-decoration: none;" title="ویرایش مشخصات">
                      ویرایش
                    </a>
                    <a href="../public/product-details.php?id=<?= $p['id'] ?>" target="_blank" style="padding: 5px 8px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); border-radius: 6px; font-size: 11px; text-decoration: none;" title="مشاهده در فروشگاه">
                      نمایش
                    </a>
                    <form method="POST" action="products.php" onsubmit="return confirm('آیا از حذف این محصول و تمام تنوع‌های آن اطمینان دارید؟');" style="display: inline;">
                      <input type="hidden" name="action" value="delete_product">
                      <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                      <button type="submit" style="padding: 5px 8px; background: rgba(255,76,96,0.15); border: 1px solid rgba(255,76,96,0.3); color: #ff4c60; border-radius: 6px; font-size: 11px; cursor: pointer;">
                        حذف
                      </button>
                    </form>
                  </div>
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
            <?php
            $queryUrl = http_build_query(array_merge($_GET, ['page' => $i]));
            ?>
            <a href="products.php?<?= $queryUrl ?>" style="padding: 6px 12px; border-radius: 6px; border: 1px solid var(--line); text-decoration: none; font-size: 12px; <?= $i === $page ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
              <?= $i ?>
            </a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
