<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../services/CartService.php';

$db = Database::connect();

// Support both JSON body and standard POST/GET
$rawInput = file_get_contents('php://input');
$jsonData = json_decode($rawInput, true);

$action = '';
if (is_array($jsonData) && isset($jsonData['action'])) {
    $action = $jsonData['action'];
} elseif (isset($_POST['action'])) {
    $action = $_POST['action'];
} elseif (isset($_GET['action'])) {
    $action = $_GET['action'];
}

$variantId = 0;
if (is_array($jsonData) && isset($jsonData['variant_id'])) {
    $variantId = (int)$jsonData['variant_id'];
} elseif (isset($_POST['variant_id'])) {
    $variantId = (int)$_POST['variant_id'];
} elseif (isset($_GET['variant_id'])) {
    $variantId = (int)$_GET['variant_id'];
}

$quantity = 1;
if (is_array($jsonData) && isset($jsonData['quantity'])) {
    $quantity = (int)$jsonData['quantity'];
} elseif (isset($_POST['quantity'])) {
    $quantity = (int)$_POST['quantity'];
} elseif (isset($_GET['quantity'])) {
    $quantity = (int)$_GET['quantity'];
}

switch ($action) {
    case 'add':
        $res = CartService::add($variantId, $quantity, $db);
        $totals = CartService::getTotals($db);
        echo json_encode(array_merge($res, [
            'totals' => $totals,
            'items' => $totals['items']
        ]), JSON_UNESCAPED_UNICODE);
        break;

    case 'update':
        $res = CartService::update($variantId, $quantity, $db);
        $totals = CartService::getTotals($db);
        echo json_encode(array_merge($res, [
            'totals' => $totals,
            'items' => $totals['items']
        ]), JSON_UNESCAPED_UNICODE);
        break;

    case 'remove':
        $res = CartService::remove($variantId);
        $totals = CartService::getTotals($db);
        echo json_encode(array_merge($res, [
            'totals' => $totals,
            'items' => $totals['items']
        ]), JSON_UNESCAPED_UNICODE);
        break;

    case 'clear':
        $res = CartService::clear();
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        break;

    case 'get':
    default:
        $totals = CartService::getTotals($db);
        echo json_encode([
            'success' => true,
            'count' => $totals['count'],
            'raw_total' => $totals['raw_total'],
            'discount_total' => $totals['discount_total'],
            'payable_total' => $totals['payable_total'],
            'items' => $totals['items']
        ], JSON_UNESCAPED_UNICODE);
        break;
}
