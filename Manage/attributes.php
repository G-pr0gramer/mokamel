<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';

$db = Database::connect();
$db->set_charset('utf8mb4');

$pageTitle = 'مدیریت ویژگی‌ها (طعم و وزن)';
$assetBase = '../public';

$msg = null;
$error = null;

// Handle Add Attribute or Value
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'create_attribute') {
        $title = trim($_POST['title'] ?? '');
        if (!empty($title)) {
            $stmt = $db->prepare("INSERT INTO attributes (title) VALUES (?)");
            $stmt->bind_param("s", $title);
            if ($stmt->execute()) {
                $msg = "ویژگی جدید با موفقیت ایجاد شد.";
            } else {
                $error = "خطا در ثبت ویژگی: " . $db->error;
            }
        }
    } elseif ($action === 'add_value') {
        $attrId = (int)($_POST['attribute_id'] ?? 0);
        $value = trim($_POST['value'] ?? '');
        if ($attrId > 0 && !empty($value)) {
            $stmt = $db->prepare("INSERT INTO attribute_values (attribute_id, value) VALUES (?, ?)");
            $stmt->bind_param("is", $attrId, $value);
            if ($stmt->execute()) {
                $msg = "مقدار جدید به ویژگی افزوده شد.";
            } else {
                $error = "خطا در ثبت مقدار ویژگی: " . $db->error;
            }
        }
    } elseif ($action === 'delete_value') {
        $valId = (int)($_POST['value_id'] ?? 0);
        if ($valId > 0) {
            $db->query("DELETE FROM variant_attributes WHERE attribute_value_id = $valId");
            $db->query("DELETE FROM attribute_values WHERE id = $valId");
            $msg = "مقدار ویژگی حذف شد.";
        }
    }
}

// Fetch all attributes with their values
$attributes = $db->query("SELECT * FROM attributes ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">ویژگی‌های محصولات (طعم، وزن و حجم)</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">تعریف ویژگی‌های پایه‌ای مکمل‌ها برای ایجاد تنوع‌های خرید (واریانت‌ها) توسط خریدار</p>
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

  <!-- Add New Attribute Form -->
  <details class="panel" style="margin-bottom: 20px; padding: 16px;">
    <summary style="font-size: 14px; font-weight: 700; color: #176cff; cursor: pointer; user-select: none;">
      + تعریف ویژگی جدید (مثلاً: نوع بسته‌بندی، دوز مصرف و ...)
    </summary>
    <form method="POST" action="attributes.php" style="margin-top: 16px; display: flex; gap: 12px; align-items: center; max-width: 500px;">
      <input type="hidden" name="action" value="create_attribute">
      <input type="text" name="title" required placeholder="نام ویژگی جدید (مثلاً: نوع قوطی)..." style="flex: 1; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
      <button type="submit" style="padding: 8px 16px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; border: none; cursor: pointer;">
        ثبت ویژگی
      </button>
    </form>
  </details>

  <!-- Attributes Grid -->
  <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px;">
    <?php foreach ($attributes as $attr): ?>
      <?php
      $attrId = (int)$attr['id'];
      $values = $db->query("SELECT * FROM attribute_values WHERE attribute_id = $attrId ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
      ?>
      <div class="panel" style="padding: 20px; display: flex; flex-direction: column;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--line); padding-bottom: 10px;">
          <h2 style="font-size: 16px; font-weight: 700; color: var(--text); margin: 0; display: flex; align-items: center; gap: 8px;">
            <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: #176cff;"></span>
            <?= htmlspecialchars($attr['title']) ?>
          </h2>
          <span style="font-size: 11px; padding: 3px 8px; border-radius: 12px; background: var(--surface-2); color: var(--muted);">
            <?= count($values) ?> مقدار تعریف‌شده
          </span>
        </div>

        <!-- Add Value Form -->
        <form method="POST" action="attributes.php" style="display: flex; gap: 8px; margin-bottom: 16px;">
          <input type="hidden" name="action" value="add_value">
          <input type="hidden" name="attribute_id" value="<?= $attrId ?>">
          <input type="text" name="value" required placeholder="مقدار جدید (مثلاً: شکلاتی یا ۲۲۷۰ گرم)..." style="flex: 1; padding: 7px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 12px;">
          <button type="submit" style="padding: 7px 14px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 12px; font-weight: 600; border: none; cursor: pointer; white-space: nowrap;">
            افزودن
          </button>
        </form>

        <!-- Values Badges List -->
        <div style="display: flex; flex-wrap: wrap; gap: 8px; flex: 1; align-content: flex-start;">
          <?php if (empty($values)): ?>
            <p style="font-size: 12px; color: var(--muted);">هنوز هیچ مقداری برای این ویژگی ثبت نشده است.</p>
          <?php else: ?>
            <?php foreach ($values as $val): ?>
              <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 20px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); font-size: 12px; font-weight: 600;">
                <?= htmlspecialchars($val['value']) ?>
                <form method="POST" action="attributes.php" onsubmit="return confirm('آیا از حذف مقدار «<?= htmlspecialchars($val['value']) ?>» مطمئن هستید؟');" style="display: inline; line-height: 0;">
                  <input type="hidden" name="action" value="delete_value">
                  <input type="hidden" name="value_id" value="<?= $val['id'] ?>">
                  <button type="submit" style="background: none; border: none; color: #ff4c60; cursor: pointer; padding: 0; font-size: 14px; line-height: 1;" title="حذف">&times;</button>
                </form>
              </span>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
