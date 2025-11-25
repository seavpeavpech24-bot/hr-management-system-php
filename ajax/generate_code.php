<?php
require_once '../config/database.php';
require_once '../includes/session.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$db = new Database();
$type = $_GET['type'] ?? '';

$code = '';

switch ($type) {
    case 'stock_item':
        $code = generateStockItemCode($db);
        break;
    case 'vendor':
        $code = generateVendorCode($db);
        break;
    case 'stock_category':
        $code = generateStockCategoryCode($db);
        break;
    case 'employee':
        $code = generateEmployeeCode($db);
        break;
    case 'asset':
        $category = $_GET['category'] ?? '';
        $code = generateAssetCode($db, $category);
        break;
    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid type']);
        exit();
}

header('Content-Type: application/json');
echo json_encode(['code' => $code]);
