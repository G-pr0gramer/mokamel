<?php
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SCRIPT_NAME'] = '/shop.php';

// Test 1: all products
$_GET = [];
ob_start();
require __DIR__ . '/../public/shop.php';
$html1 = ob_get_clean();

echo "All products test:\n";
echo "Contains 'ناموجود': " . (strpos($html1, 'ناموجود') !== false ? "YES" : "NO") . "\n";
echo "Contains 'اتمام موجودی': " . (strpos($html1, 'اتمام موجودی') !== false ? "YES" : "NO") . "\n";
preg_match_all('/product-card group/', $html1, $m1);
echo "Cards rendered: " . count($m1[0]) . "\n";

// Test 2: in_stock = 1
$_GET = ['in_stock' => '1'];
ob_start();
require __DIR__ . '/../public/shop.php';
$html2 = ob_get_clean();

echo "\nIn-stock only test:\n";
preg_match_all('/product-card group/', $html2, $m2);
echo "Cards rendered: " . count($m2[0]) . "\n";
echo "Contains 'اتمام موجودی': " . (strpos($html2, 'اتمام موجودی') !== false ? "YES" : "NO") . "\n";
