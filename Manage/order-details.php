<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/DateHelper.php';

$db = Database::connect();

$orderId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$orderId) {
    header("Location: orders.php");
    exit;
}

$pageTitle = 'جزئیات سفارش';
$assetBase = '../public';

$successMsg = null;
$errorMsg = null;

// Handle Status & Notes Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_order') {
    $newStatus = trim($_POST['status'] ?? '');
    $newPaymentStatus = trim($_POST['payment_status'] ?? '');
    $trackingCode = trim($_POST['tracking_code'] ?? '');
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded'];
    $allowedPayStatuses = ['unpaid', 'paid', 'failed', 'refunded'];

    if (in_array($newStatus, $allowedStatuses) && in_array($newPaymentStatus, $allowedPayStatuses)) {
        $upStmt = $db->prepare("
            UPDATE orders 
            SET status = ?, payment_status = ?, tracking_code = ?, admin_notes = ?, updated_at = NOW() 
            WHERE id = ?
        ");
        $upStmt->bind_param("ssssi", $newStatus, $newPaymentStatus, $trackingCode, $adminNotes, $orderId);
        if ($upStmt->execute()) {
            $successMsg = "وضعیت سفارش با موفقیت به‌روزرسانی شد.";
        } else {
            $errorMsg = "خطا در به‌روزرسانی: " . $upStmt->error;
        }
    } else {
        $errorMsg = "مقادیر وضعیت انتخاب‌شده نامعتبر است.";
    }
}

// Fetch order
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->bind_param("i", $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (!$order) {
    header("Location: orders.php");
    exit;
}

// Fetch order items
$itemStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC");
$itemStmt->bind_param("i", $orderId);
$itemStmt->execute();
$orderItems = $itemStmt->get_result()->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/Header.php';
require __DIR__ . '/includes/Sidebar.php';
?>

<main class="dashboard-content">
  <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
    <div>
      <div style="display: flex; align-items: center; gap: 10px;">
        <a href="orders.php" style="color: #2680ff; font-size: 13px; text-decoration: none;">&larr; بازگشت به لیست سفارش‌ها</a>
        <span style="color: var(--muted);">/</span>
        <h1 style="font-size: 20px; font-weight: 700; color: var(--text);">سفارش <?= htmlspecialchars($order['order_number']) ?></h1>
      </div>
      <p style="font-size: 13px; color: var(--muted); margin-top: 4px;">
        ثبت شده در: <?= DateHelper::format($order['created_at'], true) ?>
      </p>
    </div>

    <div style="display: flex; gap: 10px;">
      <a href="invoice-print.php?id=<?= $orderId ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; background: #2680ff; color: #fff; border-radius: 8px; font-size: 13px; font-weight: 700; text-decoration: none; box-shadow: 0 4px 12px rgba(38,128,255,0.25);">
        <svg style="width: 16px; height: 16px;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        مشاهده و چاپ فاکتور رسمی
      </a>
    </div>
  </div>

  <?php if ($successMsg): ?>
    <div style="padding: 12px 18px; background: #0ee38320; border: 1px solid #0ee383; color: #0ee383; border-radius: 8px; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($successMsg) ?>
    </div>
  <?php endif; ?>

  <?php if ($errorMsg): ?>
    <div style="padding: 12px 18px; background: #ff4c6020; border: 1px solid #ff4c60; color: #ff4c60; border-radius: 8px; margin-bottom: 20px; font-size: 13px;">
      <?= htmlspecialchars($errorMsg) ?>
    </div>
  <?php endif; ?>

  <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
    
    <!-- Left Column: Products & Details -->
    <div style="display: flex; flex-col; gap: 20px; flex-direction: column;">
      
      <!-- Products Table Panel -->
      <div class="panel">
        <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
          <h2>اقلام سفارش <small>(<?= count($orderItems) ?> محصول)</small></h2>
        </div>
        <div style="overflow-x: auto;">
          <table style="width: 100%; border-collapse: collapse; text-align: right; font-size: 13px;">
            <thead>
              <tr style="border-bottom: 1px solid var(--line); background: var(--surface-2); color: var(--muted); font-size: 12px;">
                <th style="padding: 12px 16px;">ردیف</th>
                <th style="padding: 12px 16px;">عنوان محصول و مشخصات</th>
                <th style="padding: 12px 16px;">شناسه (SKU)</th>
                <th style="padding: 12px 16px;">قیمت واحد</th>
                <th style="padding: 12px 16px;">تعداد</th>
                <th style="padding: 12px 16px;">قیمت کل</th>
              </tr>
            </thead>
            <tbody>
              <?php $idx = 1; foreach ($orderItems as $item): ?>
                <tr style="border-bottom: 1px solid var(--line); color: var(--text);">
                  <td style="padding: 12px 16px; color: var(--muted);"><?= $idx++ ?></td>
                  <td style="padding: 12px 16px;">
                    <b style="display: block; font-size: 13px;"><?= htmlspecialchars($item['product_title']) ?></b>
                    <?php if ($item['variant_attributes']): ?>
                      <span style="font-size: 11px; color: var(--muted); margin-top: 3px; display: block;">
                        <?= htmlspecialchars($item['variant_attributes']) ?>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td style="padding: 12px 16px; font-family: monospace; color: var(--muted); font-size: 12px;">
                    <?= htmlspecialchars($item['variant_sku']) ?>
                  </td>
                  <td style="padding: 12px 16px;">
                    <?= number_format($item['final_unit_price']) ?> تومان
                  </td>
                  <td style="padding: 12px 16px; font-weight: 700;">
                    <?= $item['quantity'] ?> عدد
                  </td>
                  <td style="padding: 12px 16px; font-weight: 700; color: #2680ff;">
                    <?= number_format($item['total_price']) ?> تومان
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Customer & Shipping Information Panel -->
      <div class="panel">
        <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
          <h2>مشخصات تحویل گیرنده و آدرس پستی</h2>
        </div>
        <div style="padding: 18px; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; font-size: 13px; color: var(--text);">
          <div>
            <span style="color: var(--muted); display: block; font-size: 11px;">نام تحویل گیرنده:</span>
            <strong style="font-size: 14px;"><?= htmlspecialchars($order['receiver_name']) ?></strong>
          </div>
          <div>
            <span style="color: var(--muted); display: block; font-size: 11px;">تلفن همراه:</span>
            <strong style="font-size: 14px; direction: ltr; display: inline-block;"><?= htmlspecialchars($order['receiver_mobile']) ?></strong>
          </div>
          <div>
            <span style="color: var(--muted); display: block; font-size: 11px;">استان و شهر:</span>
            <span><?= htmlspecialchars($order['receiver_province']) ?>، <?= htmlspecialchars($order['receiver_city']) ?></span>
          </div>
          <div>
            <span style="color: var(--muted); display: block; font-size: 11px;">کد پستی:</span>
            <span><?= htmlspecialchars($order['receiver_postal_code']) ?></span>
          </div>
          <div style="grid-column: 1 / -1;">
            <span style="color: var(--muted); display: block; font-size: 11px;">آدرس کامل پستی:</span>
            <span style="line-height: 1.6;"><?= htmlspecialchars($order['receiver_address']) ?></span>
          </div>
          <?php if (!empty($order['customer_notes'])): ?>
            <div style="grid-column: 1 / -1; padding-top: 10px; border-top: 1px dashed var(--line);">
              <span style="color: var(--muted); display: block; font-size: 11px;">یادداشت مشتری:</span>
              <p style="color: #ff9e00; font-size: 12px; margin-top: 4px;"><?= htmlspecialchars($order['customer_notes']) ?></p>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- Right Column: Status Update & Financial Summary -->
    <div style="display: flex; flex-direction: column; gap: 20px;">
      
      <!-- Status Change Form Panel -->
      <div class="panel">
        <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
          <h2>تغییر وضعیت سفارش</h2>
        </div>
        <form method="POST" action="order-details.php?id=<?= $orderId ?>" style="padding: 18px; display: flex; flex-direction: column; gap: 14px;">
          <input type="hidden" name="action" value="update_order">

          <div>
            <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">وضعیت سفارش:</label>
            <select name="status" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
              <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>در انتظار پرداخت</option>
              <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>در حال پردازش (انبار)</option>
              <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>ارسال شده به پست</option>
              <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>تحویل داده شده به مشتری</option>
              <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>لغو شده</option>
              <option value="refunded" <?= $order['status'] === 'refunded' ? 'selected' : '' ?>>مرجوع شده</option>
            </select>
          </div>

          <div>
            <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">وضعیت پرداخت:</label>
            <select name="payment_status" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
              <option value="unpaid" <?= $order['payment_status'] === 'unpaid' ? 'selected' : '' ?>>پرداخت نشده</option>
              <option value="paid" <?= $order['payment_status'] === 'paid' ? 'selected' : '' ?>>پرداخت موفقیت‌آمیز</option>
              <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>ناموفق / انصراف</option>
              <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>استرداد وجه</option>
            </select>
          </div>

          <div>
            <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">کد رهگیری پستی (بارنامه):</label>
            <input type="text" name="tracking_code" value="<?= htmlspecialchars($order['tracking_code'] ?? '') ?>" placeholder="مثلاً 24 رقمی پست پیشتاز" style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;">
          </div>

          <div>
            <label style="display: block; font-size: 12px; color: var(--muted); margin-bottom: 6px;">یادداشت داخلی مدیر:</label>
            <textarea name="admin_notes" rows="2" placeholder="توضیحات خصوصی مدیر..." style="width: 100%; padding: 8px 12px; border-radius: 8px; border: 1px solid var(--line); background: var(--surface-2); color: var(--text); font-size: 13px;"><?= htmlspecialchars($order['admin_notes'] ?? '') ?></textarea>
          </div>

          <button type="submit" style="padding: 10px; background: #2680ff; color: #fff; border: 0; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; margin-top: 6px;">
            ثبت تغییرات سفارش
          </button>
        </form>
      </div>

      <!-- Financial Breakdown Panel -->
      <div class="panel">
        <div class="panel-heading" style="border-bottom: 1px solid var(--line);">
          <h2>خلاصه مالی فاکتور</h2>
        </div>
        <div style="padding: 18px; display: flex; flex-direction: column; gap: 12px; font-size: 13px;">
          <div style="display: flex; justify-content: space-between; color: var(--muted);">
            <span>مجموع اقلام:</span>
            <span style="color: var(--text); font-weight: 600;"><?= number_format($order['subtotal_amount']) ?> تومان</span>
          </div>
          <?php if ($order['discount_amount'] > 0): ?>
            <div style="display: flex; justify-content: space-between; color: #ff4c60;">
              <span>تخفیف سفارش:</span>
              <span style="font-weight: 600;">-<?= number_format($order['discount_amount']) ?> تومان</span>
            </div>
          <?php endif; ?>
          <div style="display: flex; justify-content: space-between; color: var(--muted);">
            <span>هزینه ارسال (<?= htmlspecialchars($order['shipping_method'] === 'post_express' ? 'پیشتاز' : 'سفارشی') ?>):</span>
            <span style="color: var(--text); font-weight: 600;"><?= number_format($order['shipping_cost']) ?> تومان</span>
          </div>
          <div style="display: flex; justify-content: space-between; border-top: 1px dashed var(--line); padding-top: 12px; font-size: 15px;">
            <b style="color: var(--text);">مبلغ نهایی پرداختی:</b>
            <b style="color: #2680ff; font-size: 16px;"><?= number_format($order['payable_amount']) ?> تومان</b>
          </div>
          <?php if (!empty($order['transaction_id'])): ?>
            <div style="display: flex; justify-content: space-between; font-size: 11px; color: var(--muted); margin-top: 6px;">
              <span>شماره تراکنش بانکی:</span>
              <span style="font-family: monospace; color: #0ee383;"><?= htmlspecialchars($order['transaction_id']) ?></span>
            </div>
          <?php endif; ?>
        </div>
      </div>

    </div>

  </div>
</main>

<?php require __DIR__ . '/includes/Footer.php'; ?>
