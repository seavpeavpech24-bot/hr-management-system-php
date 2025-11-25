<?php
// API session guard - for API endpoints that return JSON
require_once __DIR__ . '/session.php';

// For API calls, we don't redirect, we return JSON error
if (!isLoggedIn()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login']);
    exit;
}

// Update last activity time for active sessions
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}
