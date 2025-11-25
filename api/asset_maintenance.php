<?php
ob_start();
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/api_guard.php';

ob_clean();

try {
    $db = new Database();
    $current_user = getCurrentUser();

    $method = $_SERVER['REQUEST_METHOD'];
    $action = $_GET['action'] ?? '';

    switch ($method) {
        case 'GET':
            if ($action === 'list') {
                $asset_id = $_GET['asset_id'] ?? '';
                
                $query = "SELECT am.*, 
                                 a.asset_code, a.name_en as asset_name,
                                 CONCAT_WS(' - ', 
                                     NULLIF(av.color, ''), 
                                     NULLIF(av.size, ''), 
                                     NULLIF(av.material, ''),
                                     NULLIF(av.gender, '')
                                 ) as variant_name,
                                 CONCAT(e.first_name_en, ' ', e.last_name_en) as performed_by_name
                          FROM asset_maintenance am
                          LEFT JOIN assets a ON am.asset_id = a.id
                          LEFT JOIN asset_variants av ON am.variant_id = av.id
                          LEFT JOIN employees e ON am.performed_by = e.id";
                
                if ($asset_id) {
                    $query .= " WHERE am.asset_id = :asset_id";
                }
                
                $query .= " ORDER BY am.maintenance_start DESC, am.created_at DESC";
                
                $db->query($query);
                if ($asset_id) {
                    $db->bind(':asset_id', $asset_id);
                }
                $maintenance = $db->resultset();
                
                echo json_encode(['success' => true, 'maintenance' => $maintenance ?: []]);
                
            } elseif ($action === 'get') {
                $id = $_GET['id'] ?? 0;
                
                $db->query("SELECT am.*, 
                                   a.asset_code, a.name_en as asset_name,
                                   CONCAT_WS(' - ', 
                                       NULLIF(av.color, ''), 
                                       NULLIF(av.size, ''), 
                                       NULLIF(av.material, ''),
                                       NULLIF(av.gender, '')
                                   ) as variant_name,
                                   CONCAT(e.first_name_en, ' ', e.last_name_en) as performed_by_name
                            FROM asset_maintenance am
                            LEFT JOIN assets a ON am.asset_id = a.id
                            LEFT JOIN asset_variants av ON am.variant_id = av.id
                            LEFT JOIN employees e ON am.performed_by = e.id
                            WHERE am.id = :id");
                $db->bind(':id', $id);
                $record = $db->single();
                
                if ($record) {
                    echo json_encode(['success' => true, 'maintenance' => $record]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Record not found']);
                }
            } elseif ($action === 'variants') {
                $asset_id = $_GET['asset_id'] ?? 0;
                
                $db->query("SELECT id, 
                           CONCAT_WS(' - ', 
                               NULLIF(color, ''), 
                               NULLIF(size, ''), 
                               NULLIF(material, ''),
                               NULLIF(gender, '')
                           ) as variant_name,
                           available_quantity 
                           FROM asset_variants 
                           WHERE asset_id = :asset_id AND available_quantity > 0
                           ORDER BY id");
                $db->bind(':asset_id', $asset_id);
                $variants = $db->resultset();
                
                echo json_encode(['success' => true, 'variants' => $variants]);
            }
            break;

        case 'POST':
            $asset_id = $_POST['asset_id'] ?? 0;
            $variant_id = $_POST['variant_id'] ?? null;
            $quantity = (int)($_POST['quantity'] ?? 1);
            $issue_description = $_POST['issue_description'] ?? '';
            $maintenance_type = $_POST['maintenance_type'] ?? '';
            $maintenance_start = $_POST['maintenance_start'] ?? '';
            $maintenance_end = $_POST['maintenance_end'] ?? null;
            $service_provider = $_POST['service_provider'] ?? null;
            $cost = $_POST['cost'] ?? null;
            $performed_by = $_POST['performed_by'] ?? null;
            $status = $_POST['status'] ?? 'Ongoing';
            $next_maintenance_date = $_POST['next_maintenance_date'] ?? null;
            $remarks = $_POST['remarks'] ?? null;
            
            if (!$asset_id || !$issue_description || !$maintenance_type || !$maintenance_start) {
                echo json_encode(['success' => false, 'message' => 'Missing required fields']);
                exit;
            }
            
            // Check if asset/variant has enough available quantity
            if ($variant_id) {
                $db->query("SELECT available_quantity FROM asset_variants WHERE id = :id");
                $db->bind(':id', $variant_id);
                $variant = $db->single();
                
                if (!$variant || $variant['available_quantity'] < $quantity) {
                    echo json_encode(['success' => false, 'message' => "Not enough available quantity. Available: " . ($variant['available_quantity'] ?? 0) . ", Requested: $quantity"]);
                    exit;
                }
            } else {
                $db->query("SELECT available_quantity FROM assets WHERE id = :id");
                $db->bind(':id', $asset_id);
                $asset = $db->single();
                
                if (!$asset || $asset['available_quantity'] < $quantity) {
                    echo json_encode(['success' => false, 'message' => "Not enough available quantity. Available: " . ($asset['available_quantity'] ?? 0) . ", Requested: $quantity"]);
                    exit;
                }
            }
            
            // Insert maintenance record
            $db->query("INSERT INTO asset_maintenance 
                       (asset_id, variant_id, quantity, issue_description, maintenance_type, maintenance_start, 
                        maintenance_end, service_provider, cost, performed_by, status, 
                        next_maintenance_date, remarks) 
                       VALUES (:asset_id, :variant_id, :quantity, :issue_description, :maintenance_type, :maintenance_start,
                               :maintenance_end, :service_provider, :cost, :performed_by, :status,
                               :next_maintenance_date, :remarks)");
            
            $db->bind(':asset_id', $asset_id);
            $db->bind(':variant_id', $variant_id ?: null);
            $db->bind(':quantity', $quantity);
            $db->bind(':issue_description', $issue_description);
            $db->bind(':maintenance_type', $maintenance_type);
            $db->bind(':maintenance_start', $maintenance_start);
            $db->bind(':maintenance_end', $maintenance_end ?: null);
            $db->bind(':service_provider', $service_provider);
            $db->bind(':cost', $cost ?: null);
            $db->bind(':performed_by', $performed_by ?: null);
            $db->bind(':status', $status);
            $db->bind(':next_maintenance_date', $next_maintenance_date ?: null);
            $db->bind(':remarks', $remarks);
            
            if ($db->execute()) {
                $maintenance_id = $db->lastInsertId();
                
                // Reduce quantity when maintenance starts (Ongoing or Pending status)
                if ($status === 'Ongoing' || $status === 'Pending') {
                    if ($variant_id) {
                        $db->query("UPDATE asset_variants SET available_quantity = available_quantity - :quantity WHERE id = :id");
                        $db->bind(':quantity', $quantity);
                        $db->bind(':id', $variant_id);
                    } else {
                        $db->query("UPDATE assets SET available_quantity = available_quantity - :quantity WHERE id = :id");
                        $db->bind(':quantity', $quantity);
                        $db->bind(':id', $asset_id);
                    }
                    $db->execute();
                }
                
                // Log activity
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'create',
                            'Maintenance',
                            $maintenance_id,
                            "Created maintenance record: $maintenance_type for asset ID: $asset_id",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Maintenance record created successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to create maintenance record']);
            }
            break;

        case 'PUT':
            parse_str(file_get_contents("php://input"), $_PUT);
            
            $id = $_PUT['id'] ?? 0;
            $asset_id = $_PUT['asset_id'] ?? 0;
            $variant_id = $_PUT['variant_id'] ?? null;
            $quantity = (int)($_PUT['quantity'] ?? 1);
            $issue_description = $_PUT['issue_description'] ?? '';
            $maintenance_type = $_PUT['maintenance_type'] ?? '';
            $maintenance_start = $_PUT['maintenance_start'] ?? '';
            $maintenance_end = $_PUT['maintenance_end'] ?? null;
            $service_provider = $_PUT['service_provider'] ?? null;
            $cost = $_PUT['cost'] ?? null;
            $performed_by = $_PUT['performed_by'] ?? null;
            $status = $_PUT['status'] ?? 'Ongoing';
            $next_maintenance_date = $_PUT['next_maintenance_date'] ?? null;
            $remarks = $_PUT['remarks'] ?? null;
            
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Maintenance ID required']);
                exit;
            }
            
            // Get old status and quantity to check if we need to restore/adjust quantity
            $db->query("SELECT status, asset_id, variant_id, quantity FROM asset_maintenance WHERE id = :id");
            $db->bind(':id', $id);
            $old_record = $db->single();
            
            if (!$old_record) {
                echo json_encode(['success' => false, 'message' => 'Record not found']);
                exit;
            }
            
            $old_status = $old_record['status'];
            $old_asset_id = $old_record['asset_id'];
            $old_variant_id = $old_record['variant_id'];
            $old_quantity = (int)$old_record['quantity'];
            
            // Update maintenance record
            $db->query("UPDATE asset_maintenance 
                       SET asset_id = :asset_id,
                           variant_id = :variant_id,
                           quantity = :quantity,
                           issue_description = :issue_description,
                           maintenance_type = :maintenance_type,
                           maintenance_start = :maintenance_start,
                           maintenance_end = :maintenance_end,
                           service_provider = :service_provider,
                           cost = :cost,
                           performed_by = :performed_by,
                           status = :status,
                           next_maintenance_date = :next_maintenance_date,
                           remarks = :remarks
                       WHERE id = :id");
            
            $db->bind(':asset_id', $asset_id);
            $db->bind(':variant_id', $variant_id ?: null);
            $db->bind(':quantity', $quantity);
            $db->bind(':issue_description', $issue_description);
            $db->bind(':maintenance_type', $maintenance_type);
            $db->bind(':maintenance_start', $maintenance_start);
            $db->bind(':maintenance_end', $maintenance_end ?: null);
            $db->bind(':service_provider', $service_provider);
            $db->bind(':cost', $cost ?: null);
            $db->bind(':performed_by', $performed_by ?: null);
            $db->bind(':status', $status);
            $db->bind(':next_maintenance_date', $next_maintenance_date ?: null);
            $db->bind(':remarks', $remarks);
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                // Handle quantity changes based on status change
                $old_in_maintenance = ($old_status === 'Ongoing' || $old_status === 'Pending');
                $new_in_maintenance = ($status === 'Ongoing' || $status === 'Pending');
                
                // Case 1: Moving FROM maintenance (Ongoing/Pending) TO completed/cancelled
                // Action: Restore quantity back to available
                if ($old_in_maintenance && !$new_in_maintenance) {
                    if ($old_variant_id) {
                        $db->query("UPDATE asset_variants SET available_quantity = available_quantity + :quantity WHERE id = :id");
                        $db->bind(':quantity', $old_quantity);
                        $db->bind(':id', $old_variant_id);
                    } else {
                        $db->query("UPDATE assets SET available_quantity = available_quantity + :quantity WHERE id = :id");
                        $db->bind(':quantity', $old_quantity);
                        $db->bind(':id', $old_asset_id);
                    }
                    $db->execute();
                }
                // Case 2: Moving FROM completed/cancelled TO maintenance (Ongoing/Pending)
                // Action: Reduce quantity from available
                elseif (!$old_in_maintenance && $new_in_maintenance) {
                    // Check if enough quantity is available
                    if ($old_variant_id) {
                        $db->query("SELECT available_quantity FROM asset_variants WHERE id = :id");
                        $db->bind(':id', $old_variant_id);
                        $check = $db->single();
                        
                        if ($check && $check['available_quantity'] >= $quantity) {
                            $db->query("UPDATE asset_variants SET available_quantity = available_quantity - :quantity WHERE id = :id");
                            $db->bind(':quantity', $quantity);
                            $db->bind(':id', $old_variant_id);
                            $db->execute();
                        } else {
                            echo json_encode(['success' => false, 'message' => 'Not enough available quantity to put back into maintenance']);
                            exit;
                        }
                    } else {
                        $db->query("SELECT available_quantity FROM assets WHERE id = :id");
                        $db->bind(':id', $old_asset_id);
                        $check = $db->single();
                        
                        if ($check && $check['available_quantity'] >= $quantity) {
                            $db->query("UPDATE assets SET available_quantity = available_quantity - :quantity WHERE id = :id");
                            $db->bind(':quantity', $quantity);
                            $db->bind(':id', $old_asset_id);
                            $db->execute();
                        } else {
                            echo json_encode(['success' => false, 'message' => 'Not enough available quantity to put back into maintenance']);
                            exit;
                        }
                    }
                }
                // Case 3: Staying IN maintenance but quantity changed
                // Action: Adjust the difference
                elseif ($old_in_maintenance && $new_in_maintenance && $old_quantity != $quantity) {
                    $quantity_diff = $quantity - $old_quantity;
                    if ($old_variant_id) {
                        $db->query("UPDATE asset_variants SET available_quantity = available_quantity - :diff WHERE id = :id");
                        $db->bind(':diff', $quantity_diff);
                        $db->bind(':id', $old_variant_id);
                    } else {
                        $db->query("UPDATE assets SET available_quantity = available_quantity - :diff WHERE id = :id");
                        $db->bind(':diff', $quantity_diff);
                        $db->bind(':id', $old_asset_id);
                    }
                    $db->execute();
                }
                // Case 4: Completed <-> Cancelled (both are not in maintenance)
                // Action: No quantity change needed
                
                // Log activity
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'update',
                            'Maintenance',
                            $id,
                            "Updated maintenance record ID: $id - Status: $status",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Maintenance record updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
            break;
            
        case 'DELETE':
            $id = $_GET['id'] ?? 0;
            
            if (!$id) {
                echo json_encode(['success' => false, 'message' => 'Maintenance ID required']);
                exit;
            }
            
            // Get record details before deleting
            $db->query("SELECT status, asset_id, variant_id, quantity FROM asset_maintenance WHERE id = :id");
            $db->bind(':id', $id);
            $record = $db->single();
            
            if (!$record) {
                echo json_encode(['success' => false, 'message' => 'Record not found']);
                exit;
            }
            
            // Delete the record
            $db->query("DELETE FROM asset_maintenance WHERE id = :id");
            $db->bind(':id', $id);
            
            if ($db->execute()) {
                // Restore quantity if it was in maintenance
                if ($record['status'] === 'Ongoing' || $record['status'] === 'Pending') {
                    $quantity = (int)$record['quantity'];
                    if ($record['variant_id']) {
                        $db->query("UPDATE asset_variants SET available_quantity = available_quantity + :quantity WHERE id = :id");
                        $db->bind(':quantity', $quantity);
                        $db->bind(':id', $record['variant_id']);
                    } else {
                        $db->query("UPDATE assets SET available_quantity = available_quantity + :quantity WHERE id = :id");
                        $db->bind(':quantity', $quantity);
                        $db->bind(':id', $record['asset_id']);
                    }
                    $db->execute();
                }
                
                // Log activity
                if (isset($current_user['id'])) {
                    try {
                        $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                        $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
                        $log_stmt->execute([
                            $current_user['id'],
                            'delete',
                            'Maintenance',
                            $id,
                            "Deleted maintenance record ID: $id",
                            $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                            $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'
                        ]);
                    } catch (Exception $e) {
                        // Silently fail
                    }
                }
                
                echo json_encode(['success' => true, 'message' => 'Maintenance record deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Delete failed']);
            }
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch (Exception $e) {
    ob_clean();
    error_log('Asset Maintenance API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);
}

ob_end_flush();
