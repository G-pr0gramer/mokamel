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

// Fetch shop settings
$settings = [];
$sRes = $db->query("SELECT setting_key, setting_value FROM settings");
if ($sRes) {
    while ($row = $sRes->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
$shopTitle = $settings['shop_title'] ?? 'کارین شاپ';
$shopPhone = $settings['shop_phone'] ?? '۰۲۱-۸۸۸۸۴۳۲۱';
$shopEmail = $settings['shop_email'] ?? 'info@karinshop.com';
$shopAddress = $settings['shop_address'] ?? 'تهران، میدان ونک، خیابان خدامی، پلاک ۲۴، واحد ۶';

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

// Number to Persian Words Helper
function numToPersianWords($number) {
    if ($number == 0) return 'صفر';
    $ones = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
    $teens = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
    $tens = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
    $hundreds = ['', 'یکصد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];
    $scales = ['', 'هزار', 'میلیون', 'میلیارد'];

    $parts = [];
    $numStr = (string)(int)$number;
    $length = strlen($numStr);
    $groups = [];
    while ($length > 0) {
        $groupLen = $length % 3 == 0 ? 3 : $length % 3;
        $groups[] = (int)substr($numStr, 0, $groupLen);
        $numStr = substr($numStr, $groupLen);
        $length = strlen($numStr);
    }

    $scaleIdx = count($groups) - 1;
    foreach ($groups as $g) {
        if ($g > 0) {
            $h = (int)($g / 100);
            $rem = $g % 100;
            $t = (int)($rem / 10);
            $o = $rem % 10;
            $gWords = [];
            if ($h > 0) $gWords[] = $hundreds[$h];
            if ($rem >= 10 && $rem < 20) {
                $gWords[] = $teens[$rem - 10];
            } else {
                if ($t > 0) $gWords[] = $tens[$t];
                if ($o > 0) $gWords[] = $ones[$o];
            }
            $scaleName = $scales[$scaleIdx] ?? '';
            $subWord = implode(' و ', $gWords);
            if (!empty($scaleName)) $subWord .= ' ' . $scaleName;
            $parts[] = $subWord;
        }
        $scaleIdx--;
    }
    return implode(' و ', $parts) . ' تومان';
}

$statusLabels = [
    'pending' => 'در انتظار پرداخت',
    'processing' => 'در حال پردازش در انبار',
    'shipped' => 'تحویل به پست / ارسال شده',
    'delivered' => 'تحویل داده شده به مشتری',
    'cancelled' => 'لغو شده',
    'refunded' => 'مرجوع شده',
];
$payStatusLabels = [
    'unpaid' => 'پرداخت نشده',
    'paid' => 'پرداخت شده (موفق)',
    'failed' => 'ناموفق',
    'refunded' => 'مسترد شده',
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>صورتحساب فروش کالا و خدمات - سفارش <?= htmlspecialchars($order['order_number']) ?></title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700;800;900&display=swap');
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, Tahoma, sans-serif;
        }
        body {
            background: #f0f3f8;
            color: #1a202c;
            padding: 24px;
            font-size: 13px;
            line-height: 1.5;
        }
        .actions-bar {
            max-width: 860px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-primary {
            background: #176cff;
            color: #fff;
            border: none;
            box-shadow: 0 4px 12px rgba(23,108,255,0.25);
        }
        .btn-primary:hover {
            background: #0f58d6;
        }
        .btn-outline {
            background: #fff;
            color: #4a5568;
            border: 1px solid #cbd5e0;
        }
        .btn-outline:hover {
            background: #edf2f7;
        }
        .invoice-card {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border: 2px solid #2d3748;
            border-radius: 12px;
            padding: 28px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.06);
        }
        .invoice-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #2d3748;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }
        .header-title {
            text-align: center;
            flex: 1;
        }
        .header-title h1 {
            font-size: 20px;
            font-weight: 900;
            color: #1a202c;
            margin-bottom: 4px;
        }
        .header-title h2 {
            font-size: 14px;
            font-weight: 700;
            color: #4a5568;
        }
        .header-meta {
            text-align: left;
            font-size: 12px;
            line-height: 1.8;
            direction: rtl;
        }
        .header-meta b {
            color: #1a202c;
        }
        .parties-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid #718096;
            margin-bottom: 20px;
            border-radius: 8px;
            overflow: hidden;
        }
        .party-box {
            padding: 14px 18px;
        }
        .party-box:first-child {
            border-left: 1px solid #718096;
            background: #f8fafc;
        }
        .party-box:last-child {
            background: #ffffff;
        }
        .party-title {
            font-size: 13px;
            font-weight: 800;
            color: #2b6cb0;
            border-bottom: 1px dashed #cbd5e0;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }
        .party-row {
            display: flex;
            margin-bottom: 6px;
            font-size: 12px;
        }
        .party-row .lbl {
            width: 105px;
            color: #718096;
            flex-shrink: 0;
            font-weight: 600;
        }
        .party-row .val {
            color: #1a202c;
            font-weight: 600;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: 1px solid #718096;
        }
        .items-table th, .items-table td {
            border: 1px solid #cbd5e0;
            padding: 10px 12px;
            text-align: center;
        }
        .items-table th {
            background: #edf2f7;
            font-weight: 800;
            font-size: 12px;
            color: #2d3748;
        }
        .items-table td {
            font-size: 12.5px;
            color: #2d3748;
        }
        .items-table td.desc-cell {
            text-align: right;
            font-weight: 600;
        }
        .items-table tr:nth-child(even) {
            background: #fbfcfe;
        }
        .totals-container {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }
        .words-box {
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            padding: 14px;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .words-title {
            font-size: 12px;
            color: #718096;
            margin-bottom: 6px;
            font-weight: 600;
        }
        .words-val {
            font-size: 13px;
            font-weight: 800;
            color: #2b6cb0;
            line-height: 1.7;
        }
        .calc-box {
            border: 1px solid #718096;
            border-radius: 8px;
            overflow: hidden;
        }
        .calc-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 14px;
            border-bottom: 1px solid #edf2f7;
            font-size: 12.5px;
        }
        .calc-row:last-child {
            border-bottom: none;
            background: #ebf8ff;
            font-size: 14px;
            font-weight: 800;
            color: #2b6cb0;
            border-top: 2px solid #2d3748;
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border: 1px solid #cbd5e0;
            border-radius: 8px;
            margin-top: 10px;
            min-height: 110px;
        }
        .sign-box {
            padding: 14px;
            text-align: center;
        }
        .sign-box:first-child {
            border-left: 1px solid #cbd5e0;
        }
        .sign-title {
            font-weight: 700;
            font-size: 12px;
            color: #4a5568;
            margin-bottom: 45px;
        }
        .stamp-placeholder {
            color: #a0aec0;
            font-size: 11px;
            font-style: italic;
        }
        .invoice-footer-note {
            margin-top: 14px;
            text-align: center;
            font-size: 11px;
            color: #718096;
            line-height: 1.6;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .actions-bar {
                display: none !important;
            }
            .invoice-card {
                border: 2px solid #000;
                box-shadow: none;
                padding: 18px;
                max-width: 100%;
            }
            .parties-grid, .items-table, .calc-box, .signatures {
                border-color: #000 !important;
            }
            .items-table th, .items-table td {
                border-color: #000 !important;
            }
            @page {
                size: A4;
                margin: 10mm;
            }
        }
    </style>
</head>
<body>

    <!-- Top Action Buttons -->
    <div class="actions-bar">
        <a href="order-details.php?id=<?= $orderId ?>" class="btn btn-outline">
            &rarr; بازگشت به پنل مدیریت
        </a>
        <div style="display: flex; gap: 10px;">
            <button onclick="window.print()" class="btn btn-primary">
                <svg style="width: 18px; height: 18px;" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                چاپ یا ذخیره PDF فاکتور
            </button>
        </div>
    </div>

    <!-- Official Invoice Container -->
    <div class="invoice-card">
        
        <!-- Header -->
        <div class="invoice-header">
            <div style="width: 180px;">
                <div style="font-size: 22px; font-weight: 900; color: #176cff;"><?= htmlspecialchars($shopTitle) ?></div>
                <div style="font-size: 11px; color: #718096; margin-top: 2px;">سامانه توزیع مکمل‌های ورزشی اورجینال</div>
            </div>

            <div class="header-title">
                <h1>صورتحساب رسمی فروش کالا و خدمات</h1>
                <h2>(فاکتور سفارش رسمی فروشگاه اینترنتی)</h2>
            </div>

            <div class="header-meta">
                <div>شماره سفارش: <b><?= htmlspecialchars($order['order_number']) ?></b></div>
                <div>تاریخ صدور: <b><?= DateHelper::format($order['created_at']) ?></b></div>
                <div>وضعیت پرداخت: <b style="color: <?= $order['payment_status'] === 'paid' ? '#10c76f' : '#e53e3e' ?>"><?= $payStatusLabels[$order['payment_status']] ?? $order['payment_status'] ?></b></div>
                <?php if (!empty($order['tracking_code'])): ?>
                    <div>کد رهگیری پستی: <b><?= htmlspecialchars($order['tracking_code']) ?></b></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Parties Information Grid -->
        <div class="parties-grid">
            <!-- Seller Box -->
            <div class="party-box">
                <div class="party-title">مشخصات فروشنده (عرضه‌کننده)</div>
                <div class="party-row">
                    <span class="lbl">نام فروشگاه:</span>
                    <span class="val"><?= htmlspecialchars($shopTitle) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">کد اقتصادی / ملی:</span>
                    <span class="val">14008924610</span>
                </div>
                <div class="party-row">
                    <span class="lbl">شماره تماس:</span>
                    <span class="val" style="direction: ltr;"><?= htmlspecialchars($shopPhone) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">نشانی کامل:</span>
                    <span class="val"><?= htmlspecialchars($shopAddress) ?></span>
                </div>
            </div>

            <!-- Buyer Box -->
            <div class="party-box">
                <div class="party-title">مشخصات خریدار (تحویل‌گیرنده)</div>
                <div class="party-row">
                    <span class="lbl">نام و نام خانوادگی:</span>
                    <span class="val"><?= htmlspecialchars($order['receiver_name']) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">شماره تماس همراه:</span>
                    <span class="val" style="direction: ltr;"><?= htmlspecialchars($order['receiver_mobile']) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">استان و شهر:</span>
                    <span class="val"><?= htmlspecialchars($order['receiver_province']) ?>، <?= htmlspecialchars($order['receiver_city']) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">کد پستی ۱۰ رقمی:</span>
                    <span class="val"><?= htmlspecialchars($order['receiver_postal_code']) ?></span>
                </div>
                <div class="party-row">
                    <span class="lbl">نشانی پستی:</span>
                    <span class="val"><?= htmlspecialchars($order['receiver_address']) ?></span>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 45px;">ردیف</th>
                    <th style="width: 100px;">شناسه کالا (SKU)</th>
                    <th>شرح کالا یا خدمت</th>
                    <th style="width: 65px;">تعداد</th>
                    <th style="width: 60px;">واحد</th>
                    <th style="width: 130px;">مبلغ واحد (تومان)</th>
                    <th style="width: 140px;">مبلغ کل (تومان)</th>
                </tr>
            </thead>
            <tbody>
                <?php $r = 1; foreach ($orderItems as $item): ?>
                    <tr>
                        <td><?= $r++ ?></td>
                        <td style="font-family: monospace; font-size: 11.5px;"><?= htmlspecialchars($item['variant_sku']) ?></td>
                        <td class="desc-cell">
                            <?= htmlspecialchars($item['product_title']) ?>
                            <?php if (!empty($item['variant_attributes'])): ?>
                                <span style="display: block; font-size: 11px; color: #4a5568; margin-top: 2px;">
                                    (ویژگی‌ها: <?= htmlspecialchars($item['variant_attributes']) ?>)
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="font-weight: 700;"><?= $item['quantity'] ?></td>
                        <td>عدد</td>
                        <td><?= number_format($item['final_unit_price']) ?></td>
                        <td style="font-weight: 700;"><?= number_format($item['total_price']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Totals & Price in Words -->
        <div class="totals-container">
            <div class="words-box">
                <div>
                    <div class="words-title">مبلغ قابل پرداخت به حروف:</div>
                    <div class="words-val"><?= numToPersianWords($order['total_amount']) ?></div>
                </div>
                <?php if (!empty($order['customer_notes'])): ?>
                    <div style="margin-top: 10px; padding-top: 8px; border-top: 1px dashed #cbd5e0; font-size: 11.5px; color: #4a5568;">
                        <b>یادداشت خریدار:</b> <?= htmlspecialchars($order['customer_notes']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="calc-box">
                <div class="calc-row">
                    <span>جمع ناخالص اقلام:</span>
                    <span><?= number_format($order['subtotal_amount']) ?> تومان</span>
                </div>
                <?php if ($order['discount_amount'] > 0): ?>
                    <div class="calc-row" style="color: #e53e3e;">
                        <span>تخفیف کل سفارش:</span>
                        <span>-<?= number_format($order['discount_amount']) ?> تومان</span>
                    </div>
                <?php endif; ?>
                <div class="calc-row">
                    <span>هزینه بسته‌بندی و ارسال:</span>
                    <span><?= $order['shipping_amount'] > 0 ? number_format($order['shipping_amount']) . ' تومان' : 'رایگان' ?></span>
                </div>
                <div class="calc-row">
                    <span>مبلغ نهایی فاکتور:</span>
                    <span><?= number_format($order['total_amount']) ?> تومان</span>
                </div>
            </div>
        </div>

        <!-- Signatures and Stamps -->
        <div class="signatures">
            <div class="sign-box">
                <div class="sign-title">مهر و امضای فروشنده</div>
                <div class="stamp-placeholder">فروشگاه کارین شاپ - واحد امور مالی و انبار</div>
            </div>
            <div class="sign-box">
                <div class="sign-title">امضاء و تایید تحویل‌گیرنده</div>
                <div class="stamp-placeholder">کالا سالم و مطابق با سفارش تحویل گرفته شد</div>
            </div>
        </div>

        <div class="invoice-footer-note">
            تمامی مکمل‌های ورزشی ارائه‌شده در این فاکتور دارای ضمانت اصالت ۱۰۰٪، تاییدیه‌های بهداشتی و برچسب اصالت سازمان غذا و دارو می‌باشند.
        </div>

    </div>

</body>
</html>
