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
                
                $query = "SELECT em.*, 
                                   d1.name as from_department_name,
                                   d2.name as to_department_name,
                                   p1.name as from_position_name,
                                   p2.name as to_position_name,
                                   b1.name as from_branch_name,
                                   b2.name as to_branch_name,
                                   emp.employee_code,
                                   CONCAT(emp.first_name_en, ' ', emp.last_name_en) as employee_name,
                                   e.first_name_en as approved_by_first_name,
                                   e.last_name_en as approved_by_last_name
                            FROM employee_movements em
                            LEFT JOIN departments d1 ON em.from_department_id = d1.id
                            LEFT JOIN departments d2 ON em.to_department_id = d2.id
                            LEFT JOIN positions p1 ON em.from_position_id = p1.id
                            LEFT JOIN positions p2 ON em.to_position_id = p2.id
                            LEFT JOIN branches b1 ON em.from_branch_id = b1.id
                            LEFT JOIN branches b2 ON em.to_branch_id = b2.id
                            LEFT JOIN employees emp ON em.employee_id = emp.id
                            LEFT JOIN employees e ON em.approved_by = e.id";
                
                if ($employee_id) {
                    $query .= " WHERE em.employee_id = :employee_id";
                }
                
                $query .= " ORDER BY em.effective_date DESC, em.created_at DESC";
                
                $db->query($query);
                if ($employee_id) {
                    $db->bind(':employee_id', $employee_id);
                }
                $movements = $db->resultset();
                
                echo json_encode(['success' => true, 'movements' => $movements ?: [], 'count' => count($movements)]);
                
            } elseif ($action === 'get') {
                $movement_id = $_GET['id'] ?? 0;
                
                $db->query("SELECT em.*, 
                                   d1.name as from_department_name,
                                   d2.name as to_department_name,
                                   p1.name as from_position_name,
                                   p2.name as to_position_name,
                                   b1.name as from_branch_name,
                                   b2.name as to_branch_name,
                                   e.first_name_en as approved_by_first_name,
                                   e.last_name_en as approved_by_last_name
                            FROM employee_movements em
                            LEFT JOIN departments d1 ON em.from_department_id = d1.id
                            LEFT JOIN departments d2 ON em.to_department_id = d2.id
                            LEFT JOIN positions p1 ON em.from_position_id = p1.id
                            LEFT JOIN positions p2 ON em.to_position_id = p2.id
                            LEFT JOIN branches b1 ON em.from_branch_id = b1.id
                            LEFT JOIN branches b2 ON em.to_branch_id = b2.id
                            LEFT JOIN employees e ON em.approved_by = e.id
                            WHERE em.id = :id");
                $db->bind(':id', $movement_id);
                $movement = $db->single();
                
                if ($movement) {
                    echo json_encode(['success' => true, 'movement' => $movement]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Movement not found']);
                }
            } elseif ($action === 'options') {
                // Get dropdown options
                $db->query("SELECT id, name FROM branches ORDER BY name");
                $branches = $db->resultset();
                
                $db->query("SELECT id, name FROM departments ORDER BY name");
                $departments = $db->resultset();
                
                $db->query("SELECT id, name FROM positions ORDER BY name");
                $positions = $db->resultset();
                
                $db->query("SELECT id, CONCAT(first_name_en, ' ', last_name_en) as name FROM employees WHERE status = 'Active' ORDER BY first_name_en");
                $employees = $db->resultset();
                
                echo json_encode([
                    'success' => true,
                    'branches' => $branches,
                    'departments' => $departments,
                    'positions' => $positions,
                    'employees' => $employees
                ]);
            } elseif ($action === 'employee_current') {
                // Get current employee data for "from" fields
                $employee_id = $_GET['employee_id'] ?? 0;
                
                if (!$employee_id) {
                    echo json_encode(['success' => false, 'message' => 'Employee ID required']);
                    exit;
                }
                
                $db->query("SELECT branch_id, department_id, position_id, salary, employment_type FROM employees WHERE id = :id");
                $db->bind(':id', $employee_id);
                $employee = $db->single();
                
                if ($employee) {
                    echo json_encode(['success' => true, 'employee' => $employee]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Employee not found']);
                }
            }
            break;
            
        case 'POST':
            $employee_id = $_POST['employee_id'] ?? 0;
            $movement_type = $_POST['movement_type'] ?? '';
            $effective_date = $_POST['effective_date'] ?? '';
            $from_branch_id = $_POST['from_branch_id'] ?? null;
            $to_branch_id = $_POST['to_branch_id'] ?? null;
            $from_department_id = $_POST['from_department_id'] ?? null;
            $to_department_id = $_POST['to_department_id'] ?? null;
            $from_position_id = $_POST['from_position_id'] ?? null;
            $to_position_id = $_POST['to_position_id'] ?? null;
            $from_salary = $_POST['from_salary'] ?? null;
            $to_salary = $_POST['to_salary'] ?? null;
            $from_employment_type = $_POST['from_employment_type'] ?? null;
            $to_employment_type = $_POST['to_employment_type'] ?? null;
            $reason = $_POST['reason'] ?? '';
            $approved_by = $_POST['approved_by'] ?? null;
            $notes = $_POST['notes'] ?? '';
            
            if (!$employee_id || !$movement_type || !$effective_date) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit;
            }
            
            // Insert movement record
            $db->query("INSERT INTO employee_movements 
                       (employee_id, movement_type, from_branch_id, to_branch_id, 
                        from_department_id, to_department_id, from_position_id, to_position_id,
                        from_salary, from_employment_type, to_salary, to_employment_type, 
                        effective_date, reason, approved_by, notes) 
                       VALUES (:employee_id, :movement_type, :from_branch_id, :to_branch_id,
                               :from_department_id, :to_department_id, :from_position_id, :to_position_id,
                               :from_salary, :from_employment_type, :to_salary, :to_employment_type,
                               :effective_date, :reason, :approved_by, :notes)");
            
            $db->bind(':employee_id', $employee_id);
            $db->bind(':movement_type', $movement_type);
            $db->bind(':from_branch_id', $from_branch_id ?: null);
            $db->bind(':to_branch_id', $to_branch_id ?: null);
            $db->bind(':from_department_id', $from_department_id ?: null);
            $db->bind(':to_department_id', $to_department_id ?: null);
            $db->bind(':from_position_id', $from_position_id ?: null);
            $db->bind(':to_position_id', $to_position_id ?: null);
            $db->bind(':from_salary', $from_salary ?: null);
            $db->bind(':from_employment_type', $from_employment_type ?: null);
            $db->bind(':to_salary', $to_salary ?: null);
            $db->bind(':to_employment_type', $to_employment_type ?: null);
            $db->bind(':effective_date', $effective_date);
            $db->bind(':reason', $reason);
            $db->bind(':approved_by', $approved_by ?: null);
            $db->bind(':notes', $notes);
            
            if ($db->execute()) {
                // Update employee record with new values
                $updateFields = [];
                $updateParams = [];
                
                if ($to_branch_id) {
                    $updateFields[] = "branch_id = :branch_id";
                    $updateParams[':branch_id'] = $to_branch_id;
                }
                if ($to_department_id) {
                    $updateFields[] = "department_id = :department_id";
                    $updateParams[':department_id'] = $to_department_id;
                }
                if ($to_position_id) {
                    $updateFields[] = "position_id = :position_id";
                    $updateParams[':position_id'] = $to_position_id;
                }
                if ($to_salary) {
                    $updateFields[] = "salary = :salary";
                    $updateParams[':salary'] = $to_salary;
                }
                if ($to_employment_type) {
                    $updateFields[] = "employment_type = :employment_type";
                    $updateParams[':employment_type'] = $to_employment_type;
                }
                
                if (!empty($updateFields)) {
                    $updateQuery = "UPDATE employees SET " . implode(", ", $updateFields) . " WHERE id = :employee_id";
                    $db->query($updateQuery);
                    foreach ($updateParams as $key => $value) {
                        $db->bind($key, $value);
                    }
                    $db->bind(':employee_id', $employee_id);
                    $db->execute();
                }
                
                // Log activity in background (non-blocking)
                if (isset($current_user['id'])) {
                    $movement_id = $db->lastInsertId();
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'create',
                            'Movement',
                            $movement_id,
                            "Created movement: $movement_type for employee ID: $employee_id",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $employee_id, 'movement_type' => $movement_type, 'effective_date' => $effective_date])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail - don't break the main operation
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Movement recorded and employee updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to record movement']);
            }
            break;
            
        case 'PUT':
            parse_str(file_get_contents("php://input"), $_PUT);
            
            $movement_id = $_PUT['movement_id'] ?? 0;
            $employee_id = $_PUT['employee_id'] ?? 0;
            $movement_type = $_PUT['movement_type'] ?? '';
            $effective_date = $_PUT['effective_date'] ?? '';
            $from_branch_id = $_PUT['from_branch_id'] ?? null;
            $to_branch_id = $_PUT['to_branch_id'] ?? null;
            $from_department_id = $_PUT['from_department_id'] ?? null;
            $to_department_id = $_PUT['to_department_id'] ?? null;
            $from_position_id = $_PUT['from_position_id'] ?? null;
            $to_position_id = $_PUT['to_position_id'] ?? null;
            $from_salary = $_PUT['from_salary'] ?? null;
            $to_salary = $_PUT['to_salary'] ?? null;
            $from_employment_type = $_PUT['from_employment_type'] ?? null;
            $to_employment_type = $_PUT['to_employment_type'] ?? null;
            $reason = $_PUT['reason'] ?? '';
            $approved_by = $_PUT['approved_by'] ?? null;
            $notes = $_PUT['notes'] ?? '';
            
            if (!$movement_id) {
                echo json_encode(['success' => false, 'message' => 'Movement ID required']);
                exit;
            }
            
            // Get employee_id from movement if not provided
            if (!$employee_id) {
                $db->query("SELECT employee_id FROM employee_movements WHERE id = :id");
                $db->bind(':id', $movement_id);
                $result = $db->single();
                $employee_id = $result['employee_id'] ?? 0;
            }
            
            $db->query("UPDATE employee_movements 
                       SET movement_type = :movement_type,
                           from_branch_id = :from_branch_id,
                           to_branch_id = :to_branch_id,
                           from_department_id = :from_department_id,
                           to_department_id = :to_department_id,
                           from_position_id = :from_position_id,
                           to_position_id = :to_position_id,
                           from_salary = :from_salary,
                           from_employment_type = :from_employment_type,
                           to_salary = :to_salary,
                           to_employment_type = :to_employment_type,
                           effective_date = :effective_date,
                           reason = :reason,
                           approved_by = :approved_by,
                           notes = :notes
                       WHERE id = :id");
            
            $db->bind(':movement_type', $movement_type);
            $db->bind(':from_branch_id', $from_branch_id ?: null);
            $db->bind(':to_branch_id', $to_branch_id ?: null);
            $db->bind(':from_department_id', $from_department_id ?: null);
            $db->bind(':to_department_id', $to_department_id ?: null);
            $db->bind(':from_position_id', $from_position_id ?: null);
            $db->bind(':to_position_id', $to_position_id ?: null);
            $db->bind(':from_salary', $from_salary ?: null);
            $db->bind(':from_employment_type', $from_employment_type ?: null);
            $db->bind(':to_salary', $to_salary ?: null);
            $db->bind(':to_employment_type', $to_employment_type ?: null);
            $db->bind(':effective_date', $effective_date);
            $db->bind(':reason', $reason);
            $db->bind(':approved_by', $approved_by ?: null);
            $db->bind(':notes', $notes);
            $db->bind(':id', $movement_id);
            
            if ($db->execute()) {
                // Update employee record with new values
                if ($employee_id) {
                    $updateFields = [];
                    $updateParams = [];
                    
                    if ($to_branch_id) {
                        $updateFields[] = "branch_id = :branch_id";
                        $updateParams[':branch_id'] = $to_branch_id;
                    }
                    if ($to_department_id) {
                        $updateFields[] = "department_id = :department_id";
                        $updateParams[':department_id'] = $to_department_id;
                    }
                    if ($to_position_id) {
                        $updateFields[] = "position_id = :position_id";
                        $updateParams[':position_id'] = $to_position_id;
                    }
                    if ($to_salary) {
                        $updateFields[] = "salary = :salary";
                        $updateParams[':salary'] = $to_salary;
                    }
                    if ($to_employment_type) {
                        $updateFields[] = "employment_type = :employment_type";
                        $updateParams[':employment_type'] = $to_employment_type;
                    }
                    
                    if (!empty($updateFields)) {
                        $updateQuery = "UPDATE employees SET " . implode(", ", $updateFields) . " WHERE id = :employee_id";
                        $db->query($updateQuery);
                        foreach ($updateParams as $key => $value) {
                            $db->bind($key, $value);
                        }
                        $db->bind(':employee_id', $employee_id);
                        $db->execute();
                    }
                }
                
                // Log activity in background (non-blocking)
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'update',
                            'Movement',
                            $movement_id,
                            "Updated movement ID: $movement_id - Type: $movement_type for employee ID: $employee_id",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $employee_id, 'movement_type' => $movement_type, 'effective_date' => $effective_date])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail - don't break the main operation
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Movement updated and employee record synchronized successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
            break;
            
        case 'DELETE':
            $movement_id = $_GET['id'] ?? 0;
            
            if (!$movement_id) {
                echo json_encode(['success' => false, 'message' => 'Movement ID required']);
                exit;
            }
            
            // Get movement data before deleting to rollback employee record
            $db->query("SELECT employee_id, from_branch_id, from_department_id, from_position_id, from_salary, from_employment_type 
                       FROM employee_movements WHERE id = :id");
            $db->bind(':id', $movement_id);
            $movement = $db->single();
            
            if (!$movement) {
                echo json_encode(['success' => false, 'message' => 'Movement not found']);
                exit;
            }
            
            // Delete the movement
            $db->query("DELETE FROM employee_movements WHERE id = :id");
            $db->bind(':id', $movement_id);
            
            if ($db->execute()) {
                // Rollback employee record to "from" values
                $employee_id = $movement['employee_id'];
                $updateFields = [];
                $updateParams = [];
                
                if ($movement['from_branch_id']) {
                    $updateFields[] = "branch_id = :branch_id";
                    $updateParams[':branch_id'] = $movement['from_branch_id'];
                }
                if ($movement['from_department_id']) {
                    $updateFields[] = "department_id = :department_id";
                    $updateParams[':department_id'] = $movement['from_department_id'];
                }
                if ($movement['from_position_id']) {
                    $updateFields[] = "position_id = :position_id";
                    $updateParams[':position_id'] = $movement['from_position_id'];
                }
                if ($movement['from_salary']) {
                    $updateFields[] = "salary = :salary";
                    $updateParams[':salary'] = $movement['from_salary'];
                }
                if ($movement['from_employment_type']) {
                    $updateFields[] = "employment_type = :employment_type";
                    $updateParams[':employment_type'] = $movement['from_employment_type'];
                }
                
                if (!empty($updateFields)) {
                    $updateQuery = "UPDATE employees SET " . implode(", ", $updateFields) . " WHERE id = :employee_id";
                    $db->query($updateQuery);
                    foreach ($updateParams as $key => $value) {
                        $db->bind($key, $value);
                    }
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
                            'delete',
                            'Movement',
                            $movement_id,
                            "Deleted movement ID: $movement_id for employee ID: $employee_id",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                            json_encode(['employee_id' => $employee_id, 'from_department_id' => $movement['from_department_id'], 'from_position_id' => $movement['from_position_id']])
                        ]);
                    } catch (Exception $e) {
                        // Silently fail - don't break the main operation
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Movement deleted and employee record restored successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Delete failed']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch (Exception $e) {
    ob_clean();
    error_log('Employee Movements API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

ob_end_flush();
