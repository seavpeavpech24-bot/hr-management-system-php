<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

$db = new Database();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$department_filter = isset($_GET['department']) ? (int)$_GET['department'] : 0;
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Build query with positional parameters
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(CONCAT(e.first_name_en, ' ', e.last_name_en) LIKE ? OR e.employee_code LIKE ? OR e.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($department_filter > 0) {
    $where_conditions[] = "e.department_id = ?";
    $params[] = $department_filter;
}

if (!empty($status_filter)) {
    $where_conditions[] = "e.status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

try {
    // Get total count for pagination
    $count_db = new Database();
    $count_db->query("SELECT COUNT(*) as count FROM employees e $where_clause");
    foreach ($params as $index => $value) {
        $count_db->bind($index + 1, $value);
    }
    $total_records = $count_db->single()['count'];
    $pagination = paginate($total_records, $records_per_page, $page);

    // Get employees
    $db->query("SELECT e.*, 
                       d.name as department_name, 
                       p.name as position_name,
                       b.name as branch_name
                FROM employees e 
                LEFT JOIN departments d ON e.department_id = d.id 
                LEFT JOIN positions p ON e.position_id = p.id 
                LEFT JOIN branches b ON e.branch_id = b.id
                $where_clause 
                ORDER BY e.id DESC 
                LIMIT ? OFFSET ?");

    // Bind search/filter parameters first
    foreach ($params as $index => $value) {
        $db->bind($index + 1, $value);
    }
    // Then bind limit and offset
    $db->bind(count($params) + 1, $records_per_page, PDO::PARAM_INT);
    $db->bind(count($params) + 2, $offset, PDO::PARAM_INT);
    $employees = $db->resultset();

    echo json_encode([
        'success' => true,
        'employees' => $employees,
        'pagination' => $pagination
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
