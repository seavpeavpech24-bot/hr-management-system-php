<?php
/**
 * Production Configuration
 * Copy this file and rename to config.php for production deployment
 */

// Prevent direct access
if (!defined('SECURITY_CHECK')) {
    die('Direct access not allowed');
}

// Production Database Configuration
// IMPORTANT: Update these values for your production environment
define('PROD_DB_HOST', 'localhost'); // Your production database host
define('PROD_DB_USER', 'hr_user'); // Create a dedicated database user
define('PROD_DB_PASS', 'CHANGE_THIS_PASSWORD'); // Use a strong password
define('PROD_DB_NAME', 'hr_inventory_system');

// Production Security Settings
define('PRODUCTION_MODE', true);
define('DEBUG_MODE', false);

// Session Configuration for Production
ini_set('session.cookie_secure', '1'); // HTTPS only
ini_set('session.cookie_httponly', '1'); // Prevent XSS
ini_set('session.use_strict_mode', '1'); // Strict session handling
ini_set('session.cookie_samesite', 'Strict'); // CSRF protection

// Error Reporting for Production
error_reporting(0);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Security Headers for Production
function setProductionHeaders() {
    // Strict Transport Security (HTTPS enforcement)
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    
    // Enhanced Content Security Policy
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; " .
           "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.tailwindcss.com; " .
           "img-src 'self' data: https:; " .
           "font-src 'self' https://cdnjs.cloudflare.com; " .
           "connect-src 'self'; " .
           "frame-ancestors 'none'; " .
           "base-uri 'self'; " .
           "form-action 'self';";
    header("Content-Security-Policy: $csp");
    
    // Additional security headers
    header('X-XSS-Protection: 1; mode=block');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    
    // Remove server information
    header_remove('Server');
    header_remove('X-Powered-By');
}

// File Upload Limits for Production
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_DOCUMENT_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'text/plain'
]);

// Rate Limiting Configuration
define('LOGIN_RATE_LIMIT', 5); // Max 5 login attempts
define('LOGIN_RATE_WINDOW', 900); // 15 minutes
define('API_RATE_LIMIT', 100); // Max 100 API calls
define('API_RATE_WINDOW', 3600); // Per hour

// Backup Configuration
define('BACKUP_ENABLED', true);
define('BACKUP_RETENTION_DAYS', 30);
define('BACKUP_PATH', __DIR__ . '/../backups/');

// Logging Configuration
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR
define('LOG_PATH', __DIR__ . '/../logs/');
define('AUDIT_LOG_RETENTION_DAYS', 90);

// Email Configuration (for notifications)
define('SMTP_HOST', 'your-smtp-server.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@domain.com');
define('SMTP_PASSWORD', 'your-email-password');
define('SMTP_ENCRYPTION', 'tls');

// System Maintenance
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'System is under maintenance. Please try again later.');

// Performance Settings
define('ENABLE_CACHING', true);
define('CACHE_DURATION', 3600); // 1 hour

// Initialize production settings
if (PRODUCTION_MODE) {
    setProductionHeaders();
    
    // Create logs directory if it doesn't exist
    if (!is_dir(LOG_PATH)) {
        mkdir(LOG_PATH, 0755, true);
    }
    
    // Create backups directory if it doesn't exist
    if (BACKUP_ENABLED && !is_dir(BACKUP_PATH)) {
        mkdir(BACKUP_PATH, 0755, true);
    }
}

// Production Database Class Extension
class ProductionDatabase extends Database {
    public function __construct() {
        if (PRODUCTION_MODE) {
            // Use production database credentials
            $this->host = PROD_DB_HOST;
            $this->user = PROD_DB_USER;
            $this->pass = PROD_DB_PASS;
            $this->dbname = PROD_DB_NAME;
        }
        
        parent::__construct();
    }
    
    // Enhanced error handling for production
    public function handleError($error) {
        if (PRODUCTION_MODE) {
            // Log error without exposing details
            error_log("Database Error: " . $error);
            throw new Exception("A database error occurred. Please try again later.");
        } else {
            throw new Exception($error);
        }
    }
}

// Security Monitoring Functions
function logSecurityEvent($event, $details = []) {
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];
    
    $log_file = LOG_PATH . 'security_' . date('Y-m-d') . '.log';
    file_put_contents($log_file, json_encode($log_entry) . "\n", FILE_APPEND | LOCK_EX);
}

function checkMaintenanceMode() {
    if (MAINTENANCE_MODE && !isAdminUser()) {
        http_response_code(503);
        echo '<!DOCTYPE html><html><head><title>Maintenance</title></head><body>';
        echo '<h1>System Maintenance</h1><p>' . MAINTENANCE_MESSAGE . '</p></body></html>';
        exit();
    }
}

function isAdminUser() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], ['root', 'admin']);
}

// Initialize maintenance check
checkMaintenanceMode();
?>