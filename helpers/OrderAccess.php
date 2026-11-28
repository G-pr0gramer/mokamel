<?php
// Guest order IDs come exclusively from completed checkouts in this session.
function customerOrders(mysqli $db, ?int $orderId = null): array
{
    $userId = (int)($_SESSION['user']['id'] ?? $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0);
    if ($userId > 0) {
        $where = 'user_id = ?';
        $params = [$userId];
    } else {
        $ids = $_SESSION['guest_order_ids'] ?? [];
        if (!empty($_SESSION['last_order_id'])) {
            $ids[] = (int)$_SESSION['last_order_id'];
        }
        $params = array_values(array_unique($ids));
        if (!$params) {
            return [];
        }
        $where = 'user_id IS NULL AND id IN (' . implode(',', array_fill(0, count($params), '?')) . ')';
    }
    if ($orderId !== null) {
        $where .= ' AND id = ?';
        $params[] = $orderId;
    }
    $stmt = $db->prepare("SELECT * FROM orders WHERE $where ORDER BY id DESC");
    $stmt->bind_param(str_repeat('i', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function requireCustomerOrder(mysqli $db, int $orderId): array
{
    $orders = customerOrders($db, $orderId);
    if (!$orders) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        exit('سفارش پیدا نشد.');
    }
    return $orders[0];
}
