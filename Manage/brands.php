<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();

$pageTitle = 'مدیریت برندها';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Add / Delete / Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = isset($_POST['status']) ? 1 : 0;

        if (empty($title)) {
            $error = "عنوان برند الزامی است.";
        } else {
            if (empty($slug)) {
                $slug = preg_replace('/\s+/', '-', mb_strtolower($title, 'UTF-8'));
                $slug = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '', $slug) . '-' . time();
            }
            $stmt = $db->prepare("INSERT INTO brands (title, slug, description, status) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("sssi", $title, $slug, $desc, $status);
            if ($stmt->execute()) {
                $msg = "برند جدید با موفقیت اضافه شد.";
            } else {
                $error = "خطا در افزودن برند: " . $db->error;
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['brand_id'] ?? 0);
        if ($id > 0) {
            $db->query("UPDATE brands SET status = IF(status = 1, 0, 1) WHERE id = $id");
            $msg = "وضعیت برند تغییر کرد.";
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['brand_id'] ?? 0);
        if ($id > 0) {
            $chk = $db->query("SELECT COUNT(*) as c FROM products WHERE brand_id = $id")->fetch_assoc()['c'];
            if ($chk > 0) {
                $error = "امکان حذف این برند وجود ندارد زیرا $chk محصول به آن متصل است.";
            } else {
                $db->query("DELETE FROM brands WHERE id = $id");
                $msg = "برند با موفقیت حذف شد.";
            }
        }
    }
}

// Fetch all brands with product count
$sql = "
    SELECT 
        b.*,
        COUNT(pr.id) AS product_count
    FROM brands b
    LEFT JOIN products pr ON pr.brand_id = b.id
    GROUP BY b.id
    ORDER BY b.id DESC
";
$brands = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت برندهای سازنده</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">برندهای معتبر مکمل (Optimum Nutrition, MuscleTech, Kevin Levrone, BioTechUSA, Cellucor و ...)</p>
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

  <div style="display: grid; grid-template-columns: 340px 1fr; gap: 20px; align-items: start;">
    <!-- Add New Brand Form -->
    <div class="panel" style="padding: 20px;">
      <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 16px; color: var(--text);">افزودن برند جدید</h2>
      <form method="POST" action="brands.php">
        <input type="hidden" name="action" value="create">

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">عنوان برند *</label>
          <input type="text" name="title" required placeholder="مثال: اپتیموم نوتریشن (Optimum Nutrition)" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">نامک انگلیسی (Slug)</label>
          <input type="text" name="slug" placeholder="مثال: optimum-nutrition" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">توضیحات برند</label>
          <textarea name="description" rows="3" placeholder="توضیحاتی در مورد تاریخچه و مبدأ این برند..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
        </div>

        <div style="margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" id="brand-status" name="status" value="1" checked style="width: 16px; height: 16px;">
          <label for="brand-status" style="font-size: 12px; color: var(--text); cursor: pointer;">وضعیت برند فعال باشد</label>
        </div>

        <button type="submit" style="width: 100%; padding: 10px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          ثبت برند
        </button>
      </form>
    </div>

    <!-- Brands Table -->
    <div class="panel">
      <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
        <h2>فهرست برندها <small>(<?= count($brands) ?> برند)</small></h2>
      </div>

      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 16px;">عنوان برند</th>
              <th style="padding: 12px 16px;">نامک (Slug)</th>
              <th style="padding: 12px 16px; text-align: center;">محصولات فعال</th>
              <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
              <th style="padding: 12px 16px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($brands as $b): ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <td style="padding: 12px 16px; font-weight: 700;">
                  <?= htmlspecialchars($b['title']) ?>
                </td>
                <td style="padding: 12px 16px; direction: ltr; text-align: right; color: var(--muted); font-size: 12px;">
                  <?= htmlspecialchars($b['slug']) ?>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <span style="padding: 3px 10px; border-radius: 12px; background: rgba(38,128,255,0.15); color: #2680ff; font-weight: 700; font-size: 12px;">
                    <?= $b['product_count'] ?> محصول
                  </span>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <form method="POST" action="brands.php" style="display: inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="brand_id" value="<?= $b['id'] ?>">
                    <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $b['status'] == 1 ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>">
                      <?= $b['status'] == 1 ? 'فعال' : 'غیرفعال' ?>
                    </button>
                  </form>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <form method="POST" action="brands.php" onsubmit="return confirm('آیا از حذف این برند مطمئن هستید؟');" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="brand_id" value="<?= $b['id'] ?>">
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
