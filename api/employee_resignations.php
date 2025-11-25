<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/api_guard.php';

ob_clean();

$db = new Database();
$current_user = getCurrentUser();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                $employee_id = $_GET['employee_id'] ?? '';
                
                $query = "SELECT r.*, 
                                 CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                                 emp.employee_code,
                                 CONCAT(a.first_name_en, ' ', a.last_name_en) as approved_by_name
                          FROM resignations r
                          LEFT JOIN employees e ON r.employee_id = e.id
                          LEFT JOIN employees emp ON r.employee_id = emp.id
                          LEFT JOIN employees a ON r.approved_by = a.id";
                
                if ($employee_id) {
                    $query .= " WHERE r.employee_id = :employee_id";
                }
                
                $query .= " ORDER BY r.created_at DESC";
                
                $db->query($query);
                if ($employee_id) {
                    $db->bind(':employee_id', $employee_id);
                }
                $resignations = $db->resultset();
                
                echo json_encode(['success' => true, 'resignations' => $resignations ?: []]);
                
            } elseif ($action === 'get') {
                $resignation_id = $_GET['id'] ?? 0;
                
                $db->query("SELECT r.*, 
                                   CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                                   emp.employee_code,
                                   CONCAT(a.first_name_en, ' ', a.last_name_en) as approved_by_name
                            FROM resignations r
                            LEFT JOIN employees e ON r.employee_id = e.id
                            LEFT JOIN employees emp ON r.employee_id = emp.id
                            LEFT JOIN employees a ON r.approved_by = a.id
                            WHERE r.id = :id");
                $db->bind(':id', $resignation_id);
                $resignation = $db->single();
                
                if ($resignation) {
                    echo json_encode(['success' => true, 'resignation' => $resignation]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Resignation not found']);
                }
            }
            break;
            
        case 'POST':
            $employee_id = $_POST['employee_id'] ?? 0;
            $resignation_date = $_POST['resignation_date'] ?? '';
            $last_working_day = $_POST['last_working_day'] ?? '';
            $resignation_type = $_POST['resignation_type'] ?? '';
            $reason = $_POST['reason'] ?? '';
            $notice_period_days = $_POST['notice_period_days'] ?? null;
            $status = $_POST['status'] ?? 'Pending';
            $approved_by = $_POST['approved_by'] ?? null;
            $exit_interview_completed = isset($_POST['exit_interview_completed']) ? 1 : 0;
            $exit_interview_notes = $_POST['exit_interview_notes'] ?? '';
            $assets_returned = isset($_POST['assets_returned']) ? 1 : 0;
            $final_settlement_amount = $_POST['final_settlement_amount'] ?? null;
            $clearance_completed = isset($_POST['clearance_completed']) ? 1 : 0;
            
            if (!$employee_id || !$resignation_date || !$last_working_day || !$resignation_type) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit;
            }
            
            $db->query("INSERT INTO resignations 
                       (employee_id, resignation_date, last_working_day, resignation_type, reason, 
                        notice_period_days, status, approved_by, exit_interview_completed, 
                        exit_interview_notes, assets_returned, final_settlement_amount, clearance_completed) 
                       VALUES (:employee_id, :resignation_date, :last_working_day, :resignation_type, :reason,
                               :notice_period_days, :status, :approved_by, :exit_interview_completed,
                               :exit_interview_notes, :assets_returned, :final_settlement_amount, :clearance_completed)");
            
            $db->bind(':employee_id', $employee_id);
            $db->bind(':resignation_date', $resignation_date);
            $db->bind(':last_working_day', $last_working_day);
            $db->bind(':resignation_type', $resignation_type);
            $db->bind(':reason', $reason);
            $db->bind(':notice_period_days', $notice_period_days ?: null);
            $db->bind(':status', $status);
            $db->bind(':approved_by', $approved_by ?: null);
            $db->bind(':exit_interview_completed', $exit_interview_completed);
            $db->bind(':exit_interview_notes', $exit_interview_notes);
            $db->bind(':assets_returned', $assets_returned);
            $db->bind(':final_settlement_amount', $final_settlement_amount ?: null);
            $db->bind(':clearance_completed', $clearance_completed);
            
            if ($db->execute()) {
                $resignation_id = $db->lastInsertId();
                
                // If status is Completed, update employee status to Resigned
                if ($status === 'Completed') {
                    $db->query("UPDATE employees SET status = 'Resigned' WHERE id = :employee_id");
                    $db->bind(':employee_id', $employee_id);
                    $db->execute();
                }
                
                // Log activity in background (non-blocking)
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'create',
                            'Resignation',
                            $resignation_id,
                            "Created resignation for employee ID: $employee_id - Type: $resignation_type",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $employee_id, 'resignation_type' => $resignation_type, 'status' => $status])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Resignation recorded successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to record resignation']);
            }
            break;
            
        case 'PUT':
            parse_str(file_get_contents("php://input"), $_PUT);
            
            $resignation_id = $_PUT['resignation_id'] ?? 0;
            $resignation_date = $_PUT['resignation_date'] ?? '';
            $last_working_day = $_PUT['last_working_day'] ?? '';
            $resignation_type = $_PUT['resignation_type'] ?? '';
            $reason = $_PUT['reason'] ?? '';
            $notice_period_days = $_PUT['notice_period_days'] ?? null;
            $status = $_PUT['status'] ?? 'Pending';
            $approved_by = $_PUT['approved_by'] ?? null;
            $exit_interview_completed = isset($_PUT['exit_interview_completed']) && $_PUT['exit_interview_completed'] == '1' ? 1 : 0;
            $exit_interview_notes = $_PUT['exit_interview_notes'] ?? '';
            $assets_returned = isset($_PUT['assets_returned']) && $_PUT['assets_returned'] == '1' ? 1 : 0;
            $final_settlement_amount = $_PUT['final_settlement_amount'] ?? null;
            $clearance_completed = isset($_PUT['clearance_completed']) && $_PUT['clearance_completed'] == '1' ? 1 : 0;
            
            if (!$resignation_id) {
                echo json_encode(['success' => false, 'message' => 'Resignation ID required']);
                exit;
            }
            
            // Get employee_id
            $db->query("SELECT employee_id FROM resignations WHERE id = :id");
            $db->bind(':id', $resignation_id);
            $result = $db->single();
            $employee_id = $result['employee_id'] ?? 0;
            
            $db->query("UPDATE resignations 
                       SET resignation_date = :resignation_date,
                           last_working_day = :last_working_day,
                           resignation_type = :resignation_type,
                           reason = :reason,
                           notice_period_days = :notice_period_days,
                           status = :status,
                           approved_by = :approved_by,
                           exit_interview_completed = :exit_interview_completed,
                           exit_interview_notes = :exit_interview_notes,
                           assets_returned = :assets_returned,
                           final_settlement_amount = :final_settlement_amount,
                           clearance_completed = :clearance_completed
                       WHERE id = :id");
            
            $db->bind(':resignation_date', $resignation_date);
            $db->bind(':last_working_day', $last_working_day);
            $db->bind(':resignation_type', $resignation_type);
            $db->bind(':reason', $reason);
            $db->bind(':notice_period_days', $notice_period_days ?: null);
            $db->bind(':status', $status);
            $db->bind(':approved_by', $approved_by ?: null);
            $db->bind(':exit_interview_completed', $exit_interview_completed);
            $db->bind(':exit_interview_notes', $exit_interview_notes);
            $db->bind(':assets_returned', $assets_returned);
            $db->bind(':final_settlement_amount', $final_settlement_amount ?: null);
            $db->bind(':clearance_completed', $clearance_completed);
            $db->bind(':id', $resignation_id);
            
            if ($db->execute()) {
                // If status is Completed, update employee status to Resigned
                if ($status === 'Completed' && $employee_id) {
                    $db->query("UPDATE employees SET status = 'Resigned' WHERE id = :employee_id");
                    $db->bind(':employee_id', $employee_id);
                    $db->execute();
                }
                
                // Log activity in background (non-blocking)
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'update',
                            'Resignation',
                            $resignation_id,
                            "Updated resignation ID: $resignation_id - Status: $status",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $employee_id, 'status' => $status])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Resignation updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
            break;
            
        case 'DELETE':
            $resignation_id = $_GET['id'] ?? 0;
            
            if (!$resignation_id) {
                echo json_encode(['success' => false, 'message' => 'Resignation ID required']);
                exit;
            }
            
            // Get resignation details before deleting
            $db->query("SELECT r.*, CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name 
                       FROM resignations r 
                       LEFT JOIN employees e ON r.employee_id = e.id 
                       WHERE r.id = :id");
            $db->bind(':id', $resignation_id);
            $resignation_data = $db->single();
            
            $db->query("DELETE FROM resignations WHERE id = :id");
            $db->bind(':id', $resignation_id);
            
            if ($db->execute()) {
                // Log activity in background (non-blocking)
                if (isset($current_user['id']) && $resignation_data) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'delete',
                            'Resignation',
                            $resignation_id,
                            "Deleted resignation ID: $resignation_id for " . ($resignation_data['employee_name'] ?? 'Unknown'),
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $resignation_data['employee_id'] ?? null])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Resignation deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Delete failed']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch (Exception $e) {
    ob_clean();
    error_log('Employee Resignations API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

ob_end_flush();
