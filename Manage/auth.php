<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    if (strpos($_SERVER['REQUEST_URI'] ?? '', '/api/') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'احراز هویت مدیر انجام نشده است.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    header("Location: login.php");
    exit;
}
