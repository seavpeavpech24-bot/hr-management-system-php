<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Position ID required']);
    exit();
}

$pos_id = (int)$_GET['id'];
$db = new Database();

try {
    $db->query("SELECT * FROM positions WHERE id = :id");
    $db->bind(':id', $pos_id);
    $position = $db->single();
    
    if ($position) {
        echo json_encode([
            'success' => true,
            'position' => $position
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Position not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>