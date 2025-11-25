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
$department_filter = $_GET['department'] ?? '';
$status_filter = $_GET['status'] ?? '';

$query = "SELECT e.*, 
          d.name as department_name,
          p.name as position_name,
          b.name as branch_name
          FROM employees e
          LEFT JOIN departments d ON e.department_id = d.id
          LEFT JOIN positions p ON e.position_id = p.id
          LEFT JOIN branches b ON e.branch_id = b.id
          WHERE 1=1";

$params = [];

if (!empty($search)) {
    $query .= " AND (e.first_name_en LIKE ? OR e.last_name_en LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($department_filter)) {
    $query .= " AND e.department_id = ?";
    $params[] = $department_filter;
}

if (!empty($status_filter)) {
    $query .= " AND e.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY e.id DESC LIMIT 50";

$db->query($query);

// Bind parameters using positional binding
foreach ($params as $index => $value) {
    $db->bind($index + 1, $value);
}

$employees = $db->resultset();

// Return JSON response
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'employees' => $employees
]);
