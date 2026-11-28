<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت دیدگاه‌ها و امتیازات';
$assetBase = '../public';

$msg = null;
$error = null;

// Helper to update product rating
function updateProductRating($db, $productId) {
    if (!$productId) return;
    $calc = $db->query("
        SELECT 
            COUNT(*) as total_reviews,
            COALESCE(AVG(rating), 5.0) as avg_rating
        FROM product_reviews
        WHERE product_id = $productId AND status = 1
    ")->fetch_assoc();

    $cnt = (int)($calc['total_reviews'] ?? 0);
    $avg = round((float)($calc['avg_rating'] ?? 5.0), 1);
    if ($cnt === 0) $avg = 5.0;

    $stmt = $db->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?");
    $stmt->bind_param("dii", $avg, $cnt, $productId);
    $stmt->execute();
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $reviewId = (int)($_POST['review_id'] ?? 0);

    // Get product ID for review
    $rev = $db->query("SELECT product_id FROM product_reviews WHERE id = $reviewId")->fetch_assoc();
    $prodId = (int)($rev['product_id'] ?? 0);

    if ($action === 'approve' && $reviewId > 0) {
        $db->query("UPDATE product_reviews SET status = 1 WHERE id = $reviewId");
        updateProductRating($db, $prodId);
        $msg = "دیدگاه تایید شد و امتیاز میانگین محصول به‌روز شد.";
    } elseif ($action === 'reject' && $reviewId > 0) {
        $db->query("UPDATE product_reviews SET status = 0 WHERE id = $reviewId");
        updateProductRating($db, $prodId);
        $msg = "دیدگاه از وضعیت تایید خارج شد.";
    } elseif ($action === 'delete' && $reviewId > 0) {
        $db->query("DELETE FROM product_reviews WHERE id = $reviewId");
        updateProductRating($db, $prodId);
        $msg = "دیدگاه با موفقیت حذف شد.";
    }
}

// Filter by status
$statusFilter = trim($_GET['status'] ?? 'all');
$where = ["1=1"];
$params = [];
$types = "";

if ($statusFilter === '1' || $statusFilter === '0') {
    $where[] = "pr.status = ?";
    $params[] = (int)$statusFilter;
    $types .= "i";
}

$whereSql = implode(" AND ", $where);

// Counts for tabs
$counts = ['all' => 0, 'pending' => 0, 'approved' => 0];
$cRes = $db->query("SELECT status, COUNT(*) as c FROM product_reviews GROUP BY status");
if ($cRes) {
    while ($r = $cRes->fetch_assoc()) {
        if ($r['status'] == 1) $counts['approved'] = (int)$r['c'];
        if ($r['status'] == 0) $counts['pending'] = (int)$r['c'];
    }
}
$counts['all'] = $counts['approved'] + $counts['pending'];

// Fetch reviews
$sql = "
    SELECT 
        pr.*,
        p.title AS product_title
    FROM product_reviews pr
    LEFT JOIN products p ON p.id = pr.product_id
    WHERE $whereSql
    ORDER BY pr.id DESC
";
$stmt = $db->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
      <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت دیدگاه‌ها و امتیازات</h1>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">بررسی نظرات خریداران، تایید نمایش در سایت و تاثیر بر امتیاز محصولات</p>
    </div>
  </div>

  <?php if ($msg): ?>
    <div style="padding: 12px 16px; border-radius: 8px; background: rgba(16,199,111,0.15); border: 1px solid #10c76f; color: #10c76f; margin-bottom: 16px; font-size: 13px;">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>

  <!-- Status Tabs -->
  <div style="display: flex; gap: 8px; margin-bottom: 20px;">
    <a href="reviews.php?status=all" style="padding: 8px 16px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'all' ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      همه دیدگاه‌ها (<?= $counts['all'] ?>)
    </a>
    <a href="reviews.php?status=0" style="padding: 8px 16px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === '0' ? 'background: #ff9300; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      در انتظار تایید (<?= $counts['pending'] ?>)
    </a>
    <a href="reviews.php?status=1" style="padding: 8px 16px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === '1' ? 'background: #10c76f; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      تایید شده (<?= $counts['approved'] ?>)
    </a>
  </div>

  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
      <h2>فهرست دیدگاه‌ها <small>(<?= count($reviews) ?> دیدگاه)</small></h2>
    </div>

    <?php if (empty($reviews)): ?>
      <div class="empty-state">هیچ دیدگاهی برای نمایش یافت نشد.</div>
    <?php else: ?>
      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 16px;">محصول</th>
              <th style="padding: 12px 16px;">نام نویسنده</th>
              <th style="padding: 12px 16px; text-align: center;">امتیاز</th>
              <th style="padding: 12px 16px; width: 35%;">متن نظر</th>
              <th style="padding: 12px 16px;">تاریخ ثبت</th>
              <th style="padding: 12px 16px; text-align: center;">وضعیت</th>
              <th style="padding: 12px 16px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($reviews as $rev): ?>
              <?php $isApproved = $rev['status'] == 1; ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <!-- Product -->
                <td style="padding: 12px 16px; font-weight: 600;">
                  <a href="../public/product-details.php?id=<?= $rev['product_id'] ?>" target="_blank" style="color: #176cff; text-decoration: none;">
                    <?= htmlspecialchars($rev['product_title'] ?? 'محصول نامشخص') ?>
                  </a>
                </td>

                <!-- Reviewer -->
                <td style="padding: 12px 16px; font-weight: 700;">
                  <?= htmlspecialchars($rev['user_name']) ?>
                </td>

                <!-- Rating -->
                <td style="padding: 12px 16px; text-align: center;">
                  <span style="color: #ff9300; font-weight: 700;">
                    <?= str_repeat('★', (int)$rev['rating']) ?>
                    <span style="color: var(--line);"><?= str_repeat('★', 5 - (int)$rev['rating']) ?></span>
                  </span>
                </td>

                <!-- Comment -->
                <td style="padding: 12px 16px; font-size: 12px; line-height: 1.6;">
                  <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                </td>

                <!-- Date -->
                <td style="padding: 12px 16px; color: var(--muted); font-size: 12px; white-space: nowrap;">
                  <?= DateHelper::format($rev['created_at']) ?>
                </td>

                <!-- Status -->
                <td style="padding: 12px 16px; text-align: center;">
                  <span style="padding: 3px 8px; border-radius: 12px; font-size: 11px; font-weight: 700; <?= $isApproved ? 'background: #10c76f22; color: #10c76f;' : 'background: #ff930022; color: #ff9300;' ?>">
                    <?= $isApproved ? 'تایید شده' : 'در انتظار' ?>
                  </span>
                </td>

                <!-- Actions -->
                <td style="padding: 12px 16px; text-align: center; white-space: nowrap;">
                  <div style="display: inline-flex; gap: 6px;">
                    <?php if (!$isApproved): ?>
                      <form method="POST" action="reviews.php" style="display: inline;">
                        <input type="hidden" name="action" value="approve">
                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                        <button type="submit" style="padding: 4px 8px; background: #10c76f; color: #fff; border-radius: 6px; font-size: 11px; border: none; cursor: pointer;">
                          تایید دیدگاه
                        </button>
                      </form>
                    <?php else: ?>
                      <form method="POST" action="reviews.php" style="display: inline;">
                        <input type="hidden" name="action" value="reject">
                        <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                        <button type="submit" style="padding: 4px 8px; background: var(--surface-2); border: 1px solid var(--line); color: var(--text); border-radius: 6px; font-size: 11px; cursor: pointer;">
                          رد / مخفی‌سازی
                        </button>
                      </form>
                    <?php endif; ?>

                    <form method="POST" action="reviews.php" onsubmit="return confirm('آیا از حذف این نظر اطمینان دارید؟');" style="display: inline;">
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="review_id" value="<?= $rev['id'] ?>">
                      <button type="submit" style="padding: 4px 8px; background: rgba(255,76,96,0.15); border: 1px solid rgba(255,76,96,0.3); color: #ff4c60; border-radius: 6px; font-size: 11px; cursor: pointer;">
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
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
