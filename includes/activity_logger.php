<?php
/**
 * Activity Logger
 * Logs all user activities to the database
 */

function logActivity($user_id, $action, $entity_type, $entity_id = null, $description = '', $additional_data = null) {
    // Skip if no user_id provided
    if (!$user_id) {
        return false;
    }
    
    try {
        // Get IP address
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'Unknown';
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
        }
        
        // Get user agent
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        // Convert additional data to JSON if it's an array
        $additional_data_json = null;
        if ($additional_data !== null) {
            $additional_data_json = is_array($additional_data) ? json_encode($additional_data) : $additional_data;
        }
        
        // Create a direct PDO connection for logging (independent of main queries)
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]);
        
        $stmt = $pdo->prepare("INSERT INTO activity_logs 
                  (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) 
                  VALUES 
                  (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $stmt->execute([
            $user_id,
            $action,
            $entity_type,
            $entity_id,
            $description,
            $ip_address,
            $user_agent,
            $additional_data_json
        ]);
        
        return true;
    } catch (Exception $e) {
        // Log error but don't break the main operation
        error_log("Activity logging failed: " . $e->getMessage());
        return false;
    }
}

/**
 * Common activity actions
 */
class ActivityAction {
    const CREATE = 'create';
    const UPDATE = 'update';
    const DELETE = 'delete';
    const VIEW = 'view';
    const LOGIN = 'login';
    const LOGOUT = 'logout';
    const EXPORT = 'export';
    const IMPORT = 'import';
    const APPROVE = 'approve';
    const REJECT = 'reject';
    const ASSIGN = 'assign';
    const RETURN = 'return';
    const UPLOAD = 'upload';
    const DOWNLOAD = 'download';
}

/**
 * Entity types
 */
class EntityType {
    const EMPLOYEE = 'Employee';
    const ASSET = 'Asset';
    const ASSIGNMENT = 'Assignment';
    const USER = 'User';
    const SYSTEM = 'System';
    const REPORT = 'Report';
    const RESIGNATION = 'Resignation';
    const MOVEMENT = 'Movement';
    const DEPARTMENT = 'Department';
    const POSITION = 'Position';
    const STOCK = 'Stock';
    const VENDOR = 'Vendor';
    const ATTENDANCE = 'Attendance';
    const LEAVE = 'Leave';
    const DOCUMENT = 'Document';
    const MAINTENANCE = 'Maintenance';
}
