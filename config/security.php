<?php
/**
 * Security Configuration for HR & Inventory Management System
 * This file contains security settings and functions
 */

// Prevent direct access
if (!defined('SECURITY_CHECK')) {
    define('SECURITY_CHECK', true);
}

// Security Headers Function
function setSecurityHeaders() {
    // Prevent XSS attacks
    header('X-XSS-Protection: 1; mode=block');
    
    // Prevent MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Prevent clickjacking
    header('X-Frame-Options: SAMEORIGIN');
    
    // Referrer Policy
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Remove server information
    header_remove('Server');
    header_remove('X-Powered-By');
    
    // Content Security Policy
    $csp = "default-src 'self'; " .
           "script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://api.qrserver.com; " .
           "style-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.tailwindcss.com; " .
           "img-src 'self' data: https: http:; " .
           "font-src 'self' https://cdnjs.cloudflare.com; " .
           "connect-src 'self';";
    header("Content-Security-Policy: $csp");
}

// Input Validation Functions
function validateInput($input, $type = 'string', $max_length = 255) {
    if (empty($input)) {
        return false;
    }
    
    switch ($type) {
        case 'email':
            return filter_var($input, FILTER_VALIDATE_EMAIL) && strlen($input) <= $max_length;
        case 'int':
            return filter_var($input, FILTER_VALIDATE_INT) !== false;
        case 'float':
            return filter_var($input, FILTER_VALIDATE_FLOAT) !== false;
        case 'url':
            return filter_var($input, FILTER_VALIDATE_URL) !== false;
        case 'alphanumeric':
            return ctype_alnum($input) && strlen($input) <= $max_length;
        case 'string':
        default:
            return is_string($input) && strlen($input) <= $max_length;
    }
}

// File Upload Security
function validateFileUpload($file, $allowed_types = [], $max_size = 5242880) {
    $errors = [];
    
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'File upload error';
        return $errors;
    }
    
    // Check file size
    if ($file['size'] > $max_size) {
        $errors[] = 'File too large. Maximum size: ' . formatBytes($max_size);
    }
    
    // Check file type by MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!empty($allowed_types) && !in_array($mime_type, $allowed_types)) {
        $errors[] = 'Invalid file type';
    }
    
    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_extensions = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/gif' => ['gif'],
        'image/webp' => ['webp'],
        'application/pdf' => ['pdf'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'text/plain' => ['txt']
    ];
    
    if (!empty($allowed_types)) {
        $valid_extensions = [];
        foreach ($allowed_types as $type) {
            if (isset($allowed_extensions[$type])) {
                $valid_extensions = array_merge($valid_extensions, $allowed_extensions[$type]);
            }
        }
        
        if (!in_array($extension, $valid_extensions)) {
            $errors[] = 'Invalid file extension';
        }
    }
    
    return $errors;
}

// Generate secure filename
function generateSecureFilename($original_name, $prefix = '') {
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    $timestamp = time();
    $random = bin2hex(random_bytes(8));
    return $prefix . $timestamp . '_' . $random . '.' . $extension;
}

// Rate Limiting
function checkRateLimit($action, $limit = 10, $window = 3600) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $key = "rate_limit_{$action}_{$ip}";
    
    if (!isset($_SESSION[$key])) {
        $_SESSION[$key] = ['count' => 0, 'start_time' => time()];
    }
    
    $data = $_SESSION[$key];
    
    // Reset if window expired
    if (time() - $data['start_time'] > $window) {
        $_SESSION[$key] = ['count' => 1, 'start_time' => time()];
        return true;
    }
    
    // Check limit
    if ($data['count'] >= $limit) {
        return false;
    }
    
    // Increment counter
    $_SESSION[$key]['count']++;
    return true;
}

// CSRF Token Functions
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Password Security
function validatePasswordStrength($password) {
    $errors = [];
    
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long';
    }
    
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Password must contain at least one uppercase letter';
    }
    
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Password must contain at least one lowercase letter';
    }
    
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must contain at least one number';
    }
    
    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = 'Password must contain at least one special character';
    }
    
    return $errors;
}

// Secure Random String Generation
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Format bytes for display
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}

// IP Address Validation
function validateIPAddress($ip) {
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

// SQL Injection Prevention Helper
function sanitizeForSQL($input) {
    // This should be used in conjunction with prepared statements
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// Directory Traversal Prevention
function sanitizePath($path) {
    // Remove any directory traversal attempts
    $path = str_replace(['../', '..\\', '../', '..\\'], '', $path);
    $path = preg_replace('/[^a-zA-Z0-9\/_\-\.]/', '', $path);
    return $path;
}

// Initialize security headers on every request
if (!headers_sent()) {
    setSecurityHeaders();
}

// Production Environment Check
function isProduction() {
    return !in_array($_SERVER['HTTP_HOST'] ?? '', ['localhost', '127.0.0.1', '::1']);
}

// Error Reporting for Production
if (isProduction()) {
    error_reporting(0);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}
?>