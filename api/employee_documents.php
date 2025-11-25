<?php
// Start output buffering to prevent any accidental output
ob_start();

// Error handling - suppress errors in production
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set JSON header first
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/api_guard.php';

// Clear any output that might have been generated
ob_clean();

$db = new Database();
$current_user = getCurrentUser();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                // Get all documents for an employee or all documents
                $employee_id = $_GET['employee_id'] ?? '';
                
                $query = "SELECT ed.*, 
                                   u.username as uploaded_by_username,
                                   e.employee_code,
                                   CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name
                            FROM employee_documents ed
                            LEFT JOIN users u ON ed.uploaded_by = u.id
                            LEFT JOIN employees e ON ed.employee_id = e.id";
                
                if ($employee_id) {
                    $query .= " WHERE ed.employee_id = :employee_id";
                }
                
                $query .= " ORDER BY ed.created_at DESC";
                
                $db->query($query);
                if ($employee_id) {
                    $db->bind(':employee_id', $employee_id);
                }
                $documents = $db->resultset();
                
                echo json_encode(['success' => true, 'documents' => $documents ?: [], 'count' => count($documents)]);
                
            } elseif ($action === 'get') {
                // Get single document details
                $doc_id = $_GET['id'] ?? 0;
                
                $db->query("SELECT ed.*, 
                                   u.username as uploaded_by_username
                            FROM employee_documents ed
                            LEFT JOIN users u ON ed.uploaded_by = u.id
                            WHERE ed.id = :id");
                $db->bind(':id', $doc_id);
                $document = $db->single();
                
                if ($document) {
                    // Log activity in background (non-blocking)
                    if (isset($current_user['id'])) {
                        try {
                            $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                            $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $log_stmt->execute([
                                $current_user['id'],
                                'view',
                                'Document',
                                $doc_id,
                                "Viewed document: " . ($document['document_type'] ?? 'Unknown') . " - " . ($document['document_name'] ?? 'Unknown'),
                                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                                json_encode(['employee_id' => $document['employee_id'] ?? null, 'document_type' => $document['document_type'] ?? null])
                            ]);
                        } catch (Exception $e) {
                            // Silently fail - don't break the main operation
                        }
                    }
                    
                    echo json_encode(['success' => true, 'document' => $document]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Document not found']);
                }
            }
            break;
            
        case 'POST':
            // Upload new document
            $employee_id = $_POST['employee_id'] ?? 0;
            $document_type = $_POST['document_type'] ?? '';
            $notes = $_POST['notes'] ?? '';
            
            if (!$employee_id || !$document_type) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit;
            }
            
            // Handle file upload
            if (!isset($_FILES['document_file']) || $_FILES['document_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'message' => 'File upload error']);
                exit;
            }
            
            $file = $_FILES['document_file'];
            $file_size = $file['size'];
            $file_tmp = $file['tmp_name'];
            $file_name = $file['name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            // Validate file size (5MB max)
            if ($file_size > 5242880) {
                echo json_encode(['success' => false, 'message' => 'File size exceeds 5MB limit']);
                exit;
            }
            
            // Validate file type
            $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'gif'];
            if (!in_array($file_ext, $allowed_extensions)) {
                echo json_encode(['success' => false, 'message' => 'Invalid file type']);
                exit;
            }
            
            // Create upload directory if it doesn't exist
            $upload_dir = '../uploads/employee_documents/' . $employee_id . '/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Generate unique filename
            $new_filename = time() . '_' . uniqid() . '.' . $file_ext;
            $file_path = $upload_dir . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $file_path)) {
                // Save to database
                $db->query("INSERT INTO employee_documents 
                           (employee_id, document_type, document_name, file_path, file_size, uploaded_by, notes) 
                           VALUES (:employee_id, :document_type, :document_name, :file_path, :file_size, :uploaded_by, :notes)");
                $db->bind(':employee_id', $employee_id);
                $db->bind(':document_type', $document_type);
                $db->bind(':document_name', $file_name);
                $db->bind(':file_path', 'uploads/employee_documents/' . $employee_id . '/' . $new_filename);
                $db->bind(':file_size', $file_size);
                $db->bind(':uploaded_by', $current_user['id']);
                $db->bind(':notes', $notes);
                
                if ($db->execute()) {
                    $document_id = $db->lastInsertId();
                    
                    // Log activity in background (non-blocking)
                    if (isset($current_user['id'])) {
                        try {
                            $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                            $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $log_stmt->execute([
                                $current_user['id'],
                                'create',
                                'Document',
                                $document_id,
                                "Uploaded document: $document_type - $file_name for employee ID: $employee_id",
                                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                                json_encode(['employee_id' => $employee_id, 'document_type' => $document_type, 'file_name' => $file_name, 'file_size' => $file_size])
                            ]);
                        } catch (Exception $e) {
                            // Silently fail - don't break the main operation
                        }
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Document uploaded successfully']);
                } else {
                    unlink($file_path); // Delete file if database insert fails
                    echo json_encode(['success' => false, 'message' => 'Database error']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file']);
            }
            break;
            

            
        case 'DELETE':
            // Delete document
            $doc_id = $_GET['id'] ?? 0;
            
            if (!$doc_id) {
                echo json_encode(['success' => false, 'message' => 'Document ID required', 'debug' => ['id' => $doc_id]]);
                exit;
            }
            
            // Get file path and details before deleting from database
            $db->query("SELECT ed.*, CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name 
                       FROM employee_documents ed 
                       LEFT JOIN employees e ON ed.employee_id = e.id 
                       WHERE ed.id = :id");
            $db->bind(':id', $doc_id);
            $document = $db->single();
            
            if ($document) {
                // Delete from database
                $db->query("DELETE FROM employee_documents WHERE id = :id");
                $db->bind(':id', $doc_id);
                
                if ($db->execute()) {
                    // Delete physical file
                    $file_path = '../' . $document['file_path'];
                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }
                    
                    // Log activity in background (non-blocking)
                    if (isset($current_user['id'])) {
                        try {
                            $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                            $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            $log_stmt->execute([
                                $current_user['id'],
                                'delete',
                                'Document',
                                $doc_id,
                                "Deleted document: " . ($document['document_type'] ?? 'Unknown') . " - " . ($document['document_name'] ?? 'Unknown') . " for " . ($document['employee_name'] ?? 'Unknown'),
                                $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                                $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                                json_encode(['employee_id' => $document['employee_id'] ?? null, 'document_type' => $document['document_type'] ?? null, 'file_name' => $document['document_name'] ?? null])
                            ]);
                        } catch (Exception $e) {
                            // Silently fail - don't break the main operation
                        }
                    }
                    
                    echo json_encode(['success' => true, 'message' => 'Document deleted successfully']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Delete failed - database error']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Document not found', 'debug' => ['id' => $doc_id]]);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch (Exception $e) {
    ob_clean(); // Clear any output
    error_log('Employee Documents API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}

// End output buffering and send
ob_end_flush();
