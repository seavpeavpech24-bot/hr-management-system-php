<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Attendance ID required']);
    exit();
}

$attendance_id = (int)$_GET['id'];
$db = new Database();

try {
    $db->query("SELECT a.*, e.name as employee_name, e.emp_code, d.name as department_name 
                FROM attendance a 
                JOIN employees e ON a.emp_id = e.emp_id 
                LEFT JOIN departments d ON e.department_id = d.id 
                WHERE a.id = :id");
    $db->bind(':id', $attendance_id);
    $attendance = $db->single();
    
    if ($attendance) {
        echo json_encode([
            'success' => true,
            'attendance' => $attendance
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Attendance record not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>