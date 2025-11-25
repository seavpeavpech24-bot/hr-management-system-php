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
$condition_filter = $_GET['condition'] ?? '';
$branch_filter = $_GET['branch'] ?? '';

$query = "SELECT a.*, 
          ac.name as category_name,
          b.name as branch_name,
          (SELECT COUNT(*) FROM asset_assignments aa WHERE aa.asset_id = a.id AND aa.status = 'Assigned') as active_assignments
          FROM assets a
          LEFT JOIN asset_categories ac ON a.category_id = ac.id
          LEFT JOIN branches b ON a.branch_id = b.id
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (a.name_en LIKE ? OR a.asset_code LIKE ? OR a.serial_number LIKE ? OR a.model LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category_filter)) {
    $query .= " AND a.category_id = ?";
    $params[] = $category_filter;
}

if (!empty($status_filter)) {
    $query .= " AND a.status = ?";
    $params[] = $status_filter;
}

if (!empty($condition_filter)) {
    $query .= " AND a.condition_status = ?";
    $params[] = $condition_filter;
}

if (!empty($branch_filter)) {
    $query .= " AND a.branch_id = ?";
    $params[] = $branch_filter;
}

$query .= " ORDER BY a.id DESC LIMIT 50";

$db->query($query);

// Bind parameters using positional binding
foreach ($params as $index => $value) {
    $db->bind($index + 1, $value);
}

$assets = $db->resultset();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'assets' => $assets
]);
