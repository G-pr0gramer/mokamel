<?php

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../helpers/StorefrontSearch.php';

header('Content-Type: application/json; charset=utf-8');

$query = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$terms = storefrontSearchTerms($query);
if (preg_match('/^.{2,120}$/us', $query) !== 1 || !$terms) {
    echo '{"products":[]}';
    exit;
}

[$conditions, $params] = storefrontProductSearch($terms);
$where = implode(' AND ', $conditions);
try {
    $db = Database::connect();
    $stmt = $db->prepare("
        SELECT p.id, p.title, b.title AS brand
        FROM products p
        JOIN brands b ON b.id = p.brand_id
        JOIN categories c ON c.id = p.category_id
        WHERE p.status = 1 AND $where
        ORDER BY p.view_count DESC, p.id DESC
        LIMIT 6
    ");
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['products' => $products], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo '{"products":[]}';
}
