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

// Get search parameters
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT si.*, sc.name as category_name, v.name as vendor_name,
          CASE 
              WHEN si.quantity = 0 THEN 'Out of Stock'
              WHEN si.quantity <= si.min_stock_level THEN 'Low Stock'
              WHEN si.max_stock_level IS NOT NULL AND si.quantity >= si.max_stock_level THEN 'Overstock'
              ELSE 'Normal'
          END as stock_status
          FROM stock_items si
          LEFT JOIN stock_categories sc ON si.category_id = sc.id
          LEFT JOIN vendors v ON si.vendor_id = v.id
          WHERE si.is_active = 1";

$params = [];

if (!empty($search)) {
    $query .= " AND (si.name LIKE ? OR si.item_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $query .= " AND si.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    if ($status_filter === 'out') {
        $query .= " AND si.quantity = 0";
    } elseif ($status_filter === 'low') {
        $query .= " AND si.quantity > 0 AND si.quantity <= si.min_stock_level";
    }
}

$query .= " ORDER BY si.id DESC LIMIT 50";

$db->query($query);

// Bind parameters using positional binding
foreach ($params as $index => $value) {
    $db->bind($index + 1, $value);
}

$items = $db->resultset();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'items' => $items
]);
