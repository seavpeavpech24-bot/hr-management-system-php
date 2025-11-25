<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

header('Content-Type: application/json');

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Asset ID is required']);
    exit();
}

$asset_id = (int)$_GET['id'];
$db = new Database();

try {
    $db->query("SELECT * FROM inventory_items WHERE id = :asset_id");
    $db->bind(':asset_id', $asset_id);
    $asset = $db->single();
    
    if ($asset) {
        echo json_encode([
            'success' => true,
            'asset' => $asset
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Asset not found'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>