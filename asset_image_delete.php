<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

header('Content-Type: application/json');

$db = new Database();
$current_user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit();
}

$asset_id = (int)$_POST['asset_id'];

// Get asset
$db->query("SELECT * FROM assets WHERE id = :id");
$db->bind(':id', $asset_id);
$asset = $db->single();

if (!$asset) {
    echo json_encode(['success' => false, 'message' => 'Asset not found']);
    exit();
}

if (!$asset['image_url']) {
    echo json_encode(['success' => false, 'message' => 'No image to delete']);
    exit();
}

// Delete file
if (file_exists($asset['image_url'])) {
    unlink($asset['image_url']);
}

// Update database
$db->query("UPDATE assets SET image_url = NULL WHERE id = :id");
$db->bind(':id', $asset_id);
$db->execute();

// Log transaction
$db->query("INSERT INTO asset_transactions (asset_id, transaction_type, performed_by, remarks) 
           VALUES (:asset_id, 'Updated', :performed_by, 'Image deleted')");
$db->bind(':asset_id', $asset_id);
$db->bind(':performed_by', $current_user['id']);
$db->execute();

logAudit($db, $current_user['id'], 'Update', 'Asset', "Deleted image for asset {$asset['asset_code']}");

echo json_encode(['success' => true, 'message' => 'Image deleted successfully']);
