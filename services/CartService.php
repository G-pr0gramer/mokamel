<?php
/**
 * CartService - Manages session-based shopping cart for raw PHP 7.4
 */
class CartService
{
    private const MAX_ITEM_QUANTITY = 4294967295; // order_items.quantity is an unsigned INT.

    private static function initSession()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /**
     * Get total quantity of items in cart
     */
    public static function getCount()
    {
        self::initSession();
        $count = 0;
        foreach ($_SESSION['cart'] as $qty) {
            $count += (int)$qty;
        }
        return $count;
    }

    /**
     * Add variant to cart
     */
    public static function add($variantId, $quantity = 1, $db = null)
    {
        self::initSession();
        $variantId = (int)$variantId;
        $quantity = max(1, (int)$quantity);

        if ($variantId <= 0) {
            return ['success' => false, 'message' => 'شناسه محصول نامعتبر است.'];
        }

        if (!$db) {
            require_once __DIR__ . '/../config/Database.php';
            $db = Database::connect();
        }

        // Check variant & stock in DB
        $stmt = $db->prepare("SELECT v.id, v.stock, p.status, p.title 
                              FROM product_variants v 
                              JOIN products p ON p.id = v.product_id 
                              WHERE v.id = ?");
        $stmt->bind_param("i", $variantId);
        $stmt->execute();
        $res = $stmt->get_result();
        $variant = $res->fetch_assoc();
        $stmt->close();

        if (!$variant || (int)$variant['status'] !== 1) {
            return ['success' => false, 'message' => 'محصول مورد نظر یافت نشد یا غیرفعال است.'];
        }

        $stock = $variant['stock'] === null ? null : (int)$variant['stock'];
        $currentQty = isset($_SESSION['cart'][$variantId]) ? (int)$_SESSION['cart'][$variantId] : 0;
        if ($quantity > self::MAX_ITEM_QUANTITY - $currentQty) {
            return ['success' => false, 'message' => 'تعداد کالا قابل ثبت نیست.'];
        }
        $newQty = $currentQty + $quantity;

        if ($stock === 0) {
            return ['success' => false, 'message' => 'این محصول در حال حاضر ناموجود است.'];
        }

        if ($stock !== null && $newQty > $stock) {
            return [
                'success' => false, 
                'message' => 'موجودی کالا برای این تعداد کافی نیست.'
            ];
        }

        $_SESSION['cart'][$variantId] = $newQty;

        return [
            'success' => true, 
            'message' => 'محصول به سبد خرید اضافه شد.',
            'count' => self::getCount()
        ];
    }

    /**
     * Update quantity of variant
     */
    public static function update($variantId, $quantity, $db = null)
    {
        self::initSession();
        $variantId = (int)$variantId;
        $quantity = (int)$quantity;

        if ($quantity <= 0) {
            return self::remove($variantId);
        }
        if ($quantity > self::MAX_ITEM_QUANTITY) {
            return ['success' => false, 'message' => 'تعداد کالا قابل ثبت نیست.'];
        }

        if (!$db) {
            require_once __DIR__ . '/../config/Database.php';
            $db = Database::connect();
        }

        $stmt = $db->prepare("SELECT stock FROM product_variants WHERE id = ?");
        $stmt->bind_param("i", $variantId);
        $stmt->execute();
        $res = $stmt->get_result();
        $variant = $res->fetch_assoc();
        $stmt->close();

        if (!$variant) {
            unset($_SESSION['cart'][$variantId]);
            return ['success' => false, 'message' => 'تنوع محصول یافت نشد.'];
        }

        $stock = $variant['stock'] === null ? null : (int)$variant['stock'];
        $currentQty = (int)($_SESSION['cart'][$variantId] ?? 0);
        if ($stock !== null && $quantity > $stock && $quantity >= $currentQty) {
            return ['success' => false, 'message' => 'موجودی کالا برای این تعداد کافی نیست.'];
        }

        $_SESSION['cart'][$variantId] = $quantity;
        return [
            'success' => true, 
            'message' => 'تعداد به‌روزرسانی شد.',
            'quantity' => $quantity,
            'count' => self::getCount()
        ];
    }

    /**
     * Remove item from cart
     */
    public static function remove($variantId)
    {
        self::initSession();
        $variantId = (int)$variantId;
        if (isset($_SESSION['cart'][$variantId])) {
            unset($_SESSION['cart'][$variantId]);
        }
        return [
            'success' => true, 
            'message' => 'محصول از سبد خرید حذف شد.',
            'count' => self::getCount()
        ];
    }

    /**
     * Clear all items from cart
     */
    public static function clear()
    {
        self::initSession();
        $_SESSION['cart'] = [];
        return ['success' => true, 'message' => 'سبد خرید خالی شد.', 'count' => 0];
    }

    /**
     * Get all items in cart with full product & variant details
     */
    public static function getItems($db = null)
    {
        self::initSession();
        if (empty($_SESSION['cart'])) {
            return [];
        }

        if (!$db) {
            require_once __DIR__ . '/../config/Database.php';
            $db = Database::connect();
        }

        $variantIds = array_keys($_SESSION['cart']);
        $cleanIds = array_map('intval', $variantIds);
        $cleanIds = array_filter($cleanIds, function($id) { return $id > 0; });

        if (empty($cleanIds)) {
            $_SESSION['cart'] = [];
            return [];
        }

        $idList = implode(',', $cleanIds);
        $query = "SELECT v.id as variant_id, v.sku, v.price, v.discount_price, v.stock,
                         p.id as product_id, p.title, p.slug,
                         (SELECT image FROM product_images WHERE product_id = p.id ORDER BY sort_order ASC, id ASC LIMIT 1) as image
                  FROM product_variants v
                  JOIN products p ON p.id = v.product_id
                  WHERE v.id IN ($idList) AND p.status = 1";

        $res = $db->query($query);
        $items = [];

        // Also fetch attributes for these variants
        $attrQuery = "SELECT va.variant_id, a.title as attr_title, av.value as attr_value
                      FROM variant_attributes va
                      JOIN attribute_values av ON av.id = va.attribute_value_id
                      JOIN attributes a ON a.id = av.attribute_id
                      WHERE va.variant_id IN ($idList)";
        $attrRes = $db->query($attrQuery);
        $attributesByVariant = [];
        if ($attrRes) {
            while ($attrRow = $attrRes->fetch_assoc()) {
                $vid = (int)$attrRow['variant_id'];
                if (!isset($attributesByVariant[$vid])) {
                    $attributesByVariant[$vid] = [];
                }
                $attributesByVariant[$vid][] = $attrRow['attr_title'] . ': ' . $attrRow['attr_value'];
            }
        }

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $vid = (int)$row['variant_id'];
                $qty = isset($_SESSION['cart'][$vid]) ? (int)$_SESSION['cart'][$vid] : 1;
                $price = (float)$row['price'];
                $discountPrice = (float)$row['discount_price'];
                $finalPrice = ($discountPrice > 0 && $discountPrice < $price) ? $discountPrice : $price;
                $itemSubtotal = $finalPrice * $qty;
                $itemRawTotal = $price * $qty;
                $itemDiscount = ($price - $finalPrice) * $qty;

                $attrText = isset($attributesByVariant[$vid]) ? implode(' | ', $attributesByVariant[$vid]) : '';

                $items[] = [
                    'variant_id' => $vid,
                    'product_id' => (int)$row['product_id'],
                    'title' => $row['title'],
                    'slug' => $row['slug'],
                    'sku' => $row['sku'],
                    'price' => $price,
                    'discount_price' => $discountPrice,
                    'final_price' => $finalPrice,
                    'quantity' => $qty,
                    'can_increase' => $qty < self::MAX_ITEM_QUANTITY && ($row['stock'] === null || $qty < (int)$row['stock']),
                    'image' => !empty($row['image']) ? $row['image'] : 'images/svg/shop.png',
                    'attributes' => $attrText,
                    'subtotal' => $itemSubtotal,
                    'raw_total' => $itemRawTotal,
                    'discount_amount' => $itemDiscount
                ];
            }
        }

        return $items;
    }

    /**
     * Calculate summary totals for cart
     */
    public static function getTotals($db = null)
    {
        $items = self::getItems($db);
        $totalItems = 0;
        $rawTotal = 0;
        $discountTotal = 0;
        $payableTotal = 0;

        foreach ($items as $item) {
            $totalItems += $item['quantity'];
            $rawTotal += $item['raw_total'];
            $discountTotal += $item['discount_amount'];
            $payableTotal += $item['subtotal'];
        }

        return [
            'count' => $totalItems,
            'raw_total' => $rawTotal,
            'discount_total' => $discountTotal,
            'payable_total' => $payableTotal,
            'items' => $items
        ];
    }
}
