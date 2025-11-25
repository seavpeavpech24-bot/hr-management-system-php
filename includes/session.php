<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    // Set session cookie parameters (4 hours = 14400 seconds)
    session_set_cookie_params([
        'lifetime' => 14400, // 4 hours
        'path' => '/',
        'domain' => '',
        'secure' => isset($_SERVER['HTTPS']), // Only secure if HTTPS
        'httponly' => true, // Prevent XSS attacks
        'samesite' => 'Strict' // CSRF protection
    ]);
    session_start();
}

// Check if user is logged in and session is valid
function isLoggedIn() {
    // Check if session variables exist
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return false;
    }
    
    // Check if session has expired
    if (isset($_SESSION['login_time'])) {
        $session_duration = 4 * 60 * 60; // 4 hours in seconds
        if (time() - $_SESSION['login_time'] > $session_duration) {
            // Session expired, destroy it
            session_destroy();
            return false;
        }
        
        // Update last activity time
        $_SESSION['last_activity'] = time();
    }
    
    // Check remember me cookie if session is not active
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['session_token'])) {
        return validateSessionToken($_COOKIE['session_token']);
    }
    
    return true;
}

// Check if user has required role
function hasRole($required_role) {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_role = $_SESSION['user_role'] ?? '';
    
    if ($required_role === 'root') {
        return $user_role === 'root';
    } elseif ($required_role === 'admin') {
        return in_array($user_role, ['root', 'admin']);
    } elseif ($required_role === 'manager') {
        return in_array($user_role, ['root', 'admin', 'manager']);
    }
    
    return false;
}

// Validate session token (remember me)
function validateSessionToken($token) {
    if (empty($token)) {
        return false;
    }
    
    try {
        require_once 'config/database.php';
        $db = new Database();
        
        // Check if token exists and is not expired
        $db->query("SELECT u.*, us.expires_at 
                    FROM users u 
                    JOIN user_sessions us ON u.id = us.user_id 
                    WHERE us.session_token = :token AND us.expires_at > NOW() AND u.is_active = 1");
        $db->bind(':token', hash('sha256', $token));
        $user = $db->single();
        
        if ($user) {
            // Restore session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_time'] = time();
            $_SESSION['last_activity'] = time();
            $_SESSION['remember_login'] = true;
            
            // Update token expiry
            $db->query("UPDATE user_sessions SET expires_at = DATE_ADD(NOW(), INTERVAL 4 HOUR) WHERE session_token = :token");
            $db->bind(':token', hash('sha256', $token));
            $db->execute();
            
            return true;
        } else {
            // Invalid or expired token, remove cookie
            setcookie('session_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
            return false;
        }
    } catch (Exception $e) {
        error_log("Session token validation error: " . $e->getMessage());
        return false;
    }
}

// Redirect to login if not authenticated
function requireLogin() {
    if (!isLoggedIn()) {
        // Clear any invalid cookies
        if (isset($_COOKIE['session_token'])) {
            setcookie('session_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
        }
        header('Location: login.php');
        exit();
    }
}

// Check if current page should be accessible without authentication
function isPublicPage() {
    $current_page = basename($_SERVER['PHP_SELF']);
    $public_pages = ['login.php', 'index.php'];
    return in_array($current_page, $public_pages);
}

// Redirect to login if insufficient permissions
function requireRole($required_role) {
    requireLogin();
    
    if (!hasRole($required_role)) {
        $_SESSION['error'] = 'Insufficient permissions';
        header('Location: dashboard.php');
        exit();
    }
}

// Get current user info
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['user_role']
    ];
}

// Create session token (remember me)
function createSessionToken($user_id) {
    try {
        require_once 'config/database.php';
        $db = new Database();
        
        // Generate secure random token
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        
        // Get IP and user agent
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Remove old tokens for this user
        $db->query("DELETE FROM user_sessions WHERE user_id = :user_id");
        $db->bind(':user_id', $user_id);
        $db->execute();
        
        // Insert new token (expires in 4 hours)
        $db->query("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) 
                   VALUES (:user_id, :token, :ip, :agent, DATE_ADD(NOW(), INTERVAL 4 HOUR))");
        $db->bind(':user_id', $user_id);
        $db->bind(':token', $token_hash);
        $db->bind(':ip', $ip_address);
        $db->bind(':agent', $user_agent);
        $db->execute();
        
        // Set cookie (4 hours)
        setcookie('session_token', $token, time() + (4 * 60 * 60), '/', '', isset($_SERVER['HTTPS']), true);
        
        return true;
    } catch (Exception $e) {
        error_log("Session token creation error: " . $e->getMessage());
        return false;
    }
}

// Logout user
function logout() {
    $user_id = $_SESSION['user_id'] ?? null;
    
    // Log logout activity
    if ($user_id) {
        try {
            require_once 'config/database.php';
            $db = new Database();
            
            // Log activity
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
            logActivity($db, $user_id, 'Logout', 'System', NULL, 'User logged out', $ip_address, $user_agent);
            
            // Remove session token from database
            $db->query("DELETE FROM user_sessions WHERE user_id = :user_id");
            $db->bind(':user_id', $user_id);
            $db->execute();
        } catch (Exception $e) {
            error_log("Logout cleanup error: " . $e->getMessage());
        }
    }
    
    // Clear remember me cookie
    if (isset($_COOKIE['session_token'])) {
        setcookie('session_token', '', time() - 3600, '/', '', isset($_SERVER['HTTPS']), true);
    }
    
    // Destroy session
    session_destroy();
    header('Location: login.php?message=logged_out');
    exit();
}

// Clean expired sessions (call this periodically)
function cleanExpiredSessions() {
    try {
        require_once 'config/database.php';
        $db = new Database();
        $db->query("DELETE FROM user_sessions WHERE expires_at < NOW()");
        $db->execute();
    } catch (Exception $e) {
        error_log("Session cleanup error: " . $e->getMessage());
    }
}

// Log activity helper function
function logActivity($db, $user_id, $action, $entity_type, $entity_id, $description, $ip_address, $user_agent) {
    try {
        $db->query("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent) 
                   VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip, :agent)");
        $db->bind(':user_id', $user_id);
        $db->bind(':action', $action);
        $db->bind(':entity_type', $entity_type);
        $db->bind(':entity_id', $entity_id);
        $db->bind(':description', $description);
        $db->bind(':ip', $ip_address);
        $db->bind(':agent', $user_agent);
        $db->execute();
    } catch (Exception $e) {
        error_log("Activity logging error: " . $e->getMessage());
    }
}
?>
