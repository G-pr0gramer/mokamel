<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$pageTitle = 'مدیریت سفارش‌ها';
$assetBase = '../public';

// Filters
$statusFilter = trim($_GET['status'] ?? 'all');
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = ["1=1"];
$params = [];
$types = "";

if ($statusFilter !== 'all' && in_array($statusFilter, ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'])) {
    $where[] = "status = ?";
    $params[] = $statusFilter;
    $types .= "s";
}

if ($search !== '') {
    $where[] = "(order_number LIKE ? OR receiver_name LIKE ? OR receiver_mobile LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

$whereSql = implode(" AND ", $where);

// Count
$countStmt = $db->prepare("SELECT COUNT(*) AS total FROM orders WHERE $whereSql");
if (!empty($params)) {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalOrders = (int)($countStmt->get_result()->fetch_assoc()['total'] ?? 0);
$totalPages = max(1, ceil($totalOrders / $perPage));

// Fetch
$orderSql = "SELECT * FROM orders WHERE $whereSql ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = $db->prepare($orderSql);
$bindParams = $params;
$bindParams[] = $perPage;
$bindParams[] = $offset;
$stmt->bind_param($types . "ii", ...$bindParams);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Counts per status for tabs
$statusCounts = [];
$scQuery = $db->query("SELECT status, COUNT(*) as cnt FROM orders GROUP BY status");
if ($scQuery) {
    while ($r = $scQuery->fetch_assoc()) {
        $statusCounts[$r['status']] = (int)$r['cnt'];
    }
}
$totalAllOrders = array_sum($statusCounts);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="padding: 10px 0; margin-bottom: 15px;">
    <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">مدیریت و پیگیری سفارش‌ها</h1>
    <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">مشاهده، تغییر وضعیت، و صدور فاکتور سفارش‌های مشتریان</p>
  </div>

  <!-- Status Tabs -->
  <div style="display: flex; gap: 8px; margin-bottom: 18px; flex-wrap: wrap;">
    <a href="orders.php?status=all" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'all' ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      همه سفارش‌ها (<?= $totalAllOrders ?>)
    </a>
    <a href="orders.php?status=pending" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'pending' ? 'background: #ff9e00; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      در انتظار پرداخت (<?= $statusCounts['pending'] ?? 0 ?>)
    </a>
    <a href="orders.php?status=processing" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'processing' ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      در حال پردازش (<?= $statusCounts['processing'] ?? 0 ?>)
    </a>
    <a href="orders.php?status=shipped" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'shipped' ? 'background: #6c5ce7; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      ارسال شده (<?= $statusCounts['shipped'] ?? 0 ?>)
    </a>
    <a href="orders.php?status=delivered" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'delivered' ? 'background: #0ee383; color: #111;' : 'background: var(--surface); color: var(--text);' ?>">
      تحویل شده (<?= $statusCounts['delivered'] ?? 0 ?>)
    </a>
    <a href="orders.php?status=cancelled" style="padding: 7px 14px; border-radius: 20px; font-size: 13px; text-decoration: none; border: 1px solid var(--line); <?= $statusFilter === 'cancelled' ? 'background: #ff4c60; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
      لغو شده (<?= $statusCounts['cancelled'] ?? 0 ?>)
    </a>
  </div>

  <div class="panel">
    <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
      <h2>فهرست سفارش‌ها <small>(<?= $totalOrders ?> سفارش)</small></h2>
      <form method="GET" action="orders.php" style="display: flex; gap: 8px;">
        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
        <input type="search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="جستجوی شماره سفارش یا مشتری..." style="padding: 6px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 12px; width: 220px;">
        <button type="submit" style="padding: 6px 12px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 12px;">جستجو</button>
      </form>
    </div>

    <?php if (empty($orders)): ?>
      <div class="empty-state">سفارشی با این مشخصات یافت نشد.</div>
    <?php else: ?>
      <div style="overflow-x: auto; width: 100%;">
        <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
          <thead>
            <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
              <th style="padding: 12px 16px;">شماره سفارش</th>
              <th style="padding: 12px 16px;">مشتری</th>
              <th style="padding: 12px 16px;">شماره تماس</th>
              <th style="padding: 12px 16px;">تاریخ ثبت</th>
              <th style="padding: 12px 16px;">مبلغ کل</th>
              <th style="padding: 12px 16px;">وضعیت پرداخت</th>
              <th style="padding: 12px 16px;">وضعیت سفارش</th>
              <th style="padding: 12px 16px; text-align: center;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o): ?>
              <?php
              $statusMap = [
                  'pending' => ['label' => 'در انتظار پرداخت', 'class' => 'status pending'],
                  'processing' => ['label' => 'در حال پردازش', 'class' => 'status', 'style' => 'background:#2680ff16; color:#2680ff;'],
                  'shipped' => ['label' => 'ارسال شده', 'class' => 'status', 'style' => 'background:#6c5ce716; color:#6c5ce7;'],
                  'delivered' => ['label' => 'تحویل داده شده', 'class' => 'status paid'],
                  'cancelled' => ['label' => 'لغو شده', 'class' => 'status cancelled'],
                  'refunded' => ['label' => 'مرجوع شده', 'class' => 'status cancelled']
              ];
              $st = $statusMap[$o['status']] ?? ['label' => $o['status'], 'class' => 'status'];

              $payMap = [
                  'paid' => ['label' => 'پرداخت شده', 'class' => 'status paid'],
                  'unpaid' => ['label' => 'پرداخت نشده', 'class' => 'status pending'],
                  'failed' => ['label' => 'ناموفق', 'class' => 'status cancelled'],
                  'refunded' => ['label' => 'مرجوعی', 'class' => 'status cancelled']
              ];
              $pt = $payMap[$o['payment_status']] ?? ['label' => $o['payment_status'], 'class' => 'status'];
              ?>
              <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                <td style="padding: 12px 16px; font-weight: 700; color: #2680ff;">
                  <?= htmlspecialchars($o['order_number']) ?>
                </td>
                <td style="padding: 12px 16px; font-weight: 600;">
                  <?= htmlspecialchars($o['receiver_name']) ?>
                </td>
                <td style="padding: 12px 16px; direction: ltr; text-align: right; color: var(--muted);">
                  <?= htmlspecialchars($o['receiver_mobile']) ?>
                </td>
                <td style="padding: 12px 16px; color: var(--muted); font-size: 12px;">
                  <?= DateHelper::format($o['created_at'], true) ?>
                </td>
                <td style="padding: 12px 16px; font-weight: 700;">
                  <?= number_format($o['payable_amount']) ?> تومان
                </td>
                <td style="padding: 12px 16px;">
                  <span class="<?= $pt['class'] ?>"><?= $pt['label'] ?></span>
                </td>
                <td style="padding: 12px 16px;">
                  <span class="<?= $st['class'] ?>" style="<?= $st['style'] ?? '' ?>"><?= $st['label'] ?></span>
                </td>
                <td style="padding: 12px 16px; text-align: center;">
                  <a href="order-details.php?id=<?= $o['id'] ?>" style="padding: 5px 12px; background: #2680ff; color: #fff; border-radius: 6px; font-size: 12px; text-decoration: none; display: inline-block;">
                    مدیریت و فاکتور
                  </a>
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
            <a href="orders.php?status=<?= urlencode($statusFilter) ?>&search=<?= urlencode($search) ?>&page=<?= $i ?>" style="padding: 6px 12px; border-radius: 6px; border: 1px solid var(--line); text-decoration: none; font-size: 12px; <?= $i === $page ? 'background: #2680ff; color: #fff;' : 'background: var(--surface); color: var(--text);' ?>">
              <?= $i ?>
            </a>
          <?php endfor; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
