<?php
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/Database.php';

$db = Database::connect();

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'شناسه محصول نامعتبر است.']);
        exit;
    }

    $stmt = $db->prepare("SELECT id, user_name, rating, comment, created_at FROM product_reviews WHERE product_id = ? AND status = 1 ORDER BY id DESC");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $res = $stmt->get_result();
    $reviews = [];
    while ($row = $res->fetch_assoc()) {
        $reviews[] = [
            'id' => (int)$row['id'],
            'user_name' => $row['user_name'],
            'rating' => (int)$row['rating'],
            'comment' => $row['comment'],
            'date' => date('Y/m/d', strtotime($row['created_at']))
        ];
    }
    $stmt->close();

    $stats = $db->query("SELECT rating, reviews_count FROM products WHERE id = $productId")->fetch_assoc();

    echo json_encode([
        'success' => true,
        'rating' => (float)($stats['rating'] ?? 5.0),
        'reviews_count' => (int)($stats['reviews_count'] ?? 0),
        'reviews' => $reviews
    ]);
    exit;
}

if ($method === 'POST') {
    // Read JSON input or POST form
    $rawInput = file_get_contents('php://input');
    $data = json_decode($rawInput, true);
    if (!is_array($data)) {
        $data = $_POST;
    }

    $productId = isset($data['product_id']) ? (int)$data['product_id'] : 0;
    $rating = isset($data['rating']) ? (int)$data['rating'] : 0;
    $comment = isset($data['comment']) ? trim($data['comment']) : '';

    // Determine user
    $userId = $_SESSION['user']['id'] ?? ($_SESSION['user_id'] ?? ($_SESSION['admin_id'] ?? null));
    $userName = '';
    if (!empty($_SESSION['user']['fullname'])) {
        $userName = $_SESSION['user']['fullname'];
    } elseif (!empty($_SESSION['admin_name'])) {
        $userName = $_SESSION['admin_name'];
    } elseif (!empty($data['user_name'])) {
        $userName = trim($data['user_name']);
    }

    if (empty($userName)) {
        $userName = 'کاربر مهمان';
    }

    if ($productId <= 0) {
        echo json_encode(['success' => false, 'message' => 'شناسه محصول نامعتبر است.']);
        exit;
    }

    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'امتیاز باید عددی بین ۱ تا ۵ باشد.']);
        exit;
    }

    // Insert review
    $stmt = $db->prepare("INSERT INTO product_reviews (product_id, user_id, user_name, rating, comment, status) VALUES (?, ?, ?, ?, ?, 1)");
    $stmt->bind_param("iisis", $productId, $userId, $userName, $rating, $comment);
    $success = $stmt->execute();
    $stmt->close();

    if (!$success) {
        echo json_encode(['success' => false, 'message' => 'خطا در ثبت نظر. لطفاً دوباره تلاش کنید.']);
        exit;
    }

    // Recalculate average rating & count for this product
    $stats = $db->query("SELECT ROUND(AVG(rating), 1) as avg_rating, COUNT(id) as count FROM product_reviews WHERE product_id = $productId AND status = 1")->fetch_assoc();
    $avgRating = (float)($stats['avg_rating'] ?? $rating);
    $count = (int)($stats['count'] ?? 1);

    $upStmt = $db->prepare("UPDATE products SET rating = ?, reviews_count = ? WHERE id = ?");
    $upStmt->bind_param("dii", $avgRating, $count, $productId);
    $upStmt->execute();
    $upStmt->close();

    echo json_encode([
        'success' => true,
        'message' => 'امتیاز و نظر شما با موفقیت ثبت شد.',
        'new_rating' => $avgRating,
        'reviews_count' => $count
    ]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'متد نامعتبر است.']);
