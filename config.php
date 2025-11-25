<?php
/**
 * Production Configuration File
 * Copy this file and update the values for your production environment
 */

// Environment Configuration
define('ENVIRONMENT', 'production'); // 'development' or 'production'

// Database Configuration for Production
define('DB_HOST', 'localhost'); // Your production database host
define('DB_USER', 'your_db_user'); // Your production database username
define('DB_PASS', 'your_secure_password'); // Your production database password
define('DB_NAME', 'hr_inventory_system'); // Your production database name

// Application Configuration
define('APP_NAME', 'HR & Inventory Management System');
define('APP_VERSION', '2.0');
define('APP_URL', 'https://yourdomain.com'); // Your production URL

// Security Configuration
define('SECURE_COOKIES', true); // Set to true for HTTPS
define('SESSION_LIFETIME', 14400); // 4 hours in seconds
define('CSRF_TOKEN_LIFETIME', 3600); // 1 hour in seconds

// File Upload Configuration
define('MAX_UPLOAD_SIZE', 5242880); // 5MB in bytes
define('UPLOAD_PATH', 'uploads/');
define('ALLOWED_IMAGE_TYPES', 'jpg,jpeg,png,gif,webp');
define('ALLOWED_DOCUMENT_TYPES', 'pdf,doc,docx,txt');

// Email Configuration (for notifications)
define('SMTP_HOST', 'your-smtp-server.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@domain.com');
define('SMTP_PASSWORD', 'your-email-password');
define('SMTP_ENCRYPTION', 'tls'); // 'tls' or 'ssl'
define('FROM_EMAIL', 'noreply@yourdomain.com');
define('FROM_NAME', 'HR & Inventory System');

// Backup Configuration
define('BACKUP_ENABLED', true);
define('BACKUP_PATH', 'backups/');
define('BACKUP_RETENTION_DAYS', 30);

// Logging Configuration
define('LOG_ENABLED', true);
define('LOG_PATH', 'logs/');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR

// Cache Configuration
define('CACHE_ENABLED', true);
define('CACHE_LIFETIME', 3600); // 1 hour

// Maintenance Mode
define('MAINTENANCE_MODE', false);
define('MAINTENANCE_MESSAGE', 'System is under maintenance. Please try again later.');

// API Configuration
define('API_ENABLED', true);
define('API_RATE_LIMIT', 100); // Requests per hour per IP

// Timezone
define('DEFAULT_TIMEZONE', 'UTC');
date_default_timezone_set(DEFAULT_TIMEZONE);

// Error Reporting
if (ENVIRONMENT === 'production') {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_PATH . 'php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Security Headers
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    if (SECURE_COOKIES) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}
?>