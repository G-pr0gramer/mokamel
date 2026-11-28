<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();

$pageTitle = 'مدیریت دسته‌بندی‌ها';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Add / Edit / Delete / Toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $desc = trim($_POST['description'] ?? '');
        $status = isset($_POST['status']) ? 1 : 0;

        if (empty($title)) {
            $error = "عنوان دسته‌بندی الزامی است.";
        } else {
            if (empty($slug)) {
                $slug = preg_replace('/\s+/', '-', mb_strtolower($title, 'UTF-8'));
                $slug = preg_replace('/[^\p{L}\p{Nd}\-]+/u', '', $slug) . '-' . time();
            }
            $stmt = $db->prepare("INSERT INTO categories (title, slug, parent_id, description, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisi", $title, $slug, $parentId, $desc, $status);
            if ($stmt->execute()) {
                $msg = "دسته‌بندی جدید با موفقیت اضافه شد.";
            } else {
                $error = "خطا در افزودن دسته: " . $db->error;
            }
        }
    } elseif ($action === 'edit') {
        $id = (int)($_POST['category_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $parentId = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
        $desc = trim($_POST['description'] ?? '');
        $status = isset($_POST['status']) ? 1 : 0;

        if ($id > 0 && !empty($title)) {
            $stmt = $db->prepare("UPDATE categories SET title = ?, slug = ?, parent_id = ?, description = ?, status = ? WHERE id = ?");
            $stmt->bind_param("ssisii", $title, $slug, $parentId, $desc, $status, $id);
            if ($stmt->execute()) {
                $msg = "دسته‌بندی با موفقیت ویرایش شد.";
            } else {
                $error = "خطا در ویرایش دسته: " . $db->error;
            }
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['category_id'] ?? 0);
        if ($id > 0) {
            $db->query("UPDATE categories SET status = IF(status = 1, 0, 1) WHERE id = $id");
            $msg = "وضعیت دسته تغییر یافت.";
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['category_id'] ?? 0);
        if ($id > 0) {
            // Check if products exist in category
            $chk = $db->query("SELECT COUNT(*) as c FROM products WHERE category_id = $id")->fetch_assoc()['c'];
            if ($chk > 0) {
                $error = "امکان حذف این دسته وجود ندارد زیرا $chk محصول به آن متصل است.";
            } else {
                $db->query("DELETE FROM categories WHERE id = $id");
                $msg = "دسته‌بندی با موفقیت حذف شد.";
            }
        }
    }
}

// Fetch all categories with product count and parent title
$sql = "
    SELECT 
        c.*,
        p.title AS parent_title,
        COUNT(pr.id) AS product_count
    FROM categories c
    LEFT JOIN categories p ON p.id = c.parent_id
    LEFT JOIN products pr ON pr.category_id = c.id
    GROUP BY c.id
    ORDER BY c.sort_order ASC, c.id DESC
";
$categories = $db->query($sql)->fetch_all(MYSQLI_ASSOC);

// For parent dropdown
$parentCategories = $db->query("SELECT id, title FROM categories WHERE parent_id IS NULL ORDER BY title ASC")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت دسته‌بندی‌های محصولات</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">دسته‌بندی مکمل‌ها (پروتئین، کراتین، گینر، آمینو، پمپ و ...)</p>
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
    <!-- Add New Category Form -->
    <div class="panel" style="padding: 20px;">
      <h2 style="font-size: 15px; font-weight: 700; margin-bottom: 16px; color: var(--text);">افزودن دسته‌بندی جدید</h2>
      <form method="POST" action="categories.php">
        <input type="hidden" name="action" value="create">

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">عنوان دسته‌بندی *</label>
          <input type="text" name="title" required placeholder="مثال: کراتین و آمینو" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">نامک انگلیسی (Slug)</label>
          <input type="text" name="slug" placeholder="اختیاری - مثال: creatine" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px; direction: ltr;">
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">دسته والد (اختیاری)</label>
          <select name="parent_id" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
            <option value="">دسته اصلی (بدون والد)</option>
            <?php foreach ($parentCategories as $pc): ?>
              <option value="<?= $pc['id'] ?>"><?= htmlspecialchars($pc['title']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div style="margin-bottom: 14px;">
          <label style="display: block; font-size: 12px; font-weight: 600; color: var(--text); margin-bottom: 6px;">توضیحات کوتاه</label>
          <textarea name="description" rows="2" placeholder="توضیحات مختصر درباره این دسته..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"></textarea>
        </div>

        <div style="margin-bottom: 18px; display: flex; align-items: center; gap: 8px;">
          <input type="checkbox" id="cat-status" name="status" value="1" checked style="width: 16px; height: 16px;">
          <label for="cat-status" style="font-size: 12px; color: var(--text); cursor: pointer;">وضعیت دسته فعال باشد</label>
        </div>

        <button type="submit" style="width: 100%; padding: 10px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
          ثبت دسته‌بندی
        </button>
      </form>
    </div>

    <!-- Categories List Table -->
    <div class="panel">
      <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
        <h2>فهرست دسته‌بندی‌ها <small>(<?= count($categories) ?> دسته)</small></h2>
      </div>

      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 16px;">عنوان دسته</th>
              <th style="padding: 12px 16px;">نامک (Slug)</th>
              <th style="padding: 12px 16px;">دسته والد</th>
              <th style="padding: 12px 16px; text-align: center;">تعداد محصولات</th>
              <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
              <th style="padding: 12px 16px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <td style="padding: 12px 16px; font-weight: 700;">
                  <?= htmlspecialchars($cat['title']) ?>
                </td>
                <td style="padding: 12px 16px; direction: ltr; text-align: right; color: var(--muted); font-size: 12px;">
                  <?= htmlspecialchars($cat['slug']) ?>
                </td>
                <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                  <?= !empty($cat['parent_title']) ? htmlspecialchars($cat['parent_title']) : '— (دسته اصلی)' ?>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <span style="padding: 3px 10px; border-radius: 12px; background: rgba(38,128,255,0.15); color: #2680ff; font-weight: 700; font-size: 12px;">
                    <?= $cat['product_count'] ?> محصول
                  </span>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <form method="POST" action="categories.php" style="display: inline;">
                    <input type="hidden" name="action" value="toggle_status">
                    <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                    <button type="submit" style="cursor: pointer; border: none; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; <?= $cat['status'] == 1 ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff4c6022; color: #ff4c60;' ?>">
                      <?= $cat['status'] == 1 ? 'فعال' : 'غیرفعال' ?>
                    </button>
                  </form>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <form method="POST" action="categories.php" onsubmit="return confirm('آیا از حذف این دسته‌بندی مطمئن هستید؟');" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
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
