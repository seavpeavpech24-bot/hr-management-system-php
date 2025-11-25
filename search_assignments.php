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
$status_filter = $_GET['status'] ?? '';
$department_filter = $_GET['department'] ?? '';
$asset_filter = $_GET['asset'] ?? '';
$variant_filter = $_GET['variant'] ?? '';

$query = "SELECT aa.*, 
          e.employee_code, e.first_name_en, e.last_name_en, e.department_id,
          a.asset_code, a.name_en as asset_name,
          ac.name as category_name,
          av.variant_code, av.color, av.size
          FROM asset_assignments aa
          JOIN employees e ON aa.employee_id = e.id
          JOIN assets a ON aa.asset_id = a.id
          LEFT JOIN asset_categories ac ON a.category_id = ac.id
          LEFT JOIN asset_variants av ON aa.variant_id = av.id
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (e.first_name_en LIKE ? OR e.last_name_en LIKE ? OR e.employee_code LIKE ? 
                     OR a.asset_code LIKE ? OR a.name_en LIKE ? OR av.variant_code LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($status_filter)) {
    $query .= " AND aa.status = ?";
    $params[] = $status_filter;
}

if (!empty($department_filter)) {
    $query .= " AND e.department_id = ?";
    $params[] = $department_filter;
}

if (!empty($asset_filter)) {
    $query .= " AND aa.asset_id = ?";
    $params[] = $asset_filter;
}

if (!empty($variant_filter)) {
    $query .= " AND aa.variant_id = ?";
    $params[] = $variant_filter;
}

$query .= " ORDER BY aa.created_at DESC, aa.id DESC LIMIT 50";

$db->query($query);

// Bind parameters using positional binding
foreach ($params as $index => $value) {
    $db->bind($index + 1, $value);
}

$assignments = $db->resultset();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'assignments' => $assignments
]);
