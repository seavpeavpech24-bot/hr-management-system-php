<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Department ID required']);
    exit();
}

$dept_id = (int)$_GET['id'];
$db = new Database();

try {
    $db->query("SELECT * FROM departments WHERE id = :id");
    $db->bind(':id', $dept_id);
    $department = $db->single();
    
    if ($department) {
        echo json_encode([
            'success' => true,
            'department' => $department
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Department not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>