<?php
// Global session guard - include this at the top of every protected page
require_once 'includes/session.php';

// Check if current page should be accessible without authentication
if (!isPublicPage()) {
    // Require authentication for all non-public pages
    requireLogin();
    
    // Update last activity time for active sessions
    if (isset($_SESSION['user_id'])) {
        $_SESSION['last_activity'] = time();
    }
}

// Clean expired sessions occasionally (1% chance per page load)
if (rand(1, 100) === 1) {
    cleanExpiredSessions();
}
?>