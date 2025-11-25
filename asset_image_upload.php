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

// Verify asset exists
$db->query("SELECT * FROM assets WHERE id = :id");
$db->bind(':id', $asset_id);
$asset = $db->single();

if (!$asset) {
    echo json_encode(['success' => false, 'message' => 'Asset not found']);
    exit();
}

// Check if file was uploaded
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
    exit();
}

$file = $_FILES['image'];
$allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
$max_size = 5 * 1024 * 1024; // 5MB

// Validate file type
if (!in_array($file['type'], $allowed_types)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed']);
    exit();
}

// Validate file size
if ($file['size'] > $max_size) {
    echo json_encode(['success' => false, 'message' => 'File too large. Maximum size is 5MB']);
    exit();
}

// Create upload directory if it doesn't exist
$upload_dir = 'uploads/assets/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Generate unique filename
$extension = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'asset_' . $asset_id . '_' . time() . '.' . $extension;
$filepath = $upload_dir . $filename;

// Delete old image if exists
if ($asset['image_url'] && file_exists($asset['image_url'])) {
    unlink($asset['image_url']);
}

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Update database
    $db->query("UPDATE assets SET image_url = :image_url WHERE id = :id");
    $db->bind(':image_url', $filepath);
    $db->bind(':id', $asset_id);
    $db->execute();
    
    // Log transaction
    $db->query("INSERT INTO asset_transactions (asset_id, transaction_type, performed_by, remarks) 
               VALUES (:asset_id, 'Updated', :performed_by, 'Image uploaded')");
    $db->bind(':asset_id', $asset_id);
    $db->bind(':performed_by', $current_user['id']);
    $db->execute();
    
    logAudit($db, $current_user['id'], 'Update', 'Asset', "Uploaded image for asset {$asset['asset_code']}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Image uploaded successfully',
        'image_url' => $filepath
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save file']);
}
