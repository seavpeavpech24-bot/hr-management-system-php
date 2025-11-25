<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';

header('Content-Type: application/json');

$db = new Database();

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'Employee ID is required']);
    exit();
}

$emp_id = (int)$_GET['id'];

try {
    $db->query("SELECT e.*, 
                       d.name as department_name, 
                       p.name as position_name,
                       b.name as branch_name
                FROM employees e 
                LEFT JOIN departments d ON e.department_id = d.id 
                LEFT JOIN positions p ON e.position_id = p.id 
                LEFT JOIN branches b ON e.branch_id = b.id
                WHERE e.id = :emp_id");
    $db->bind(':emp_id', $emp_id);
    $employee = $db->single();

    if ($employee) {
        echo json_encode([
            'success' => true,
            'employee' => $employee
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'error' => 'Employee not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
