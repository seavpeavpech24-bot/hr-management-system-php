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
    if ($method === 'POST') {
        $stock_item_id = (int)($_POST['stock_item_id'] ?? 0);
        $transaction_type = $_POST['transaction_type'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 0);
        $unit_price = !empty($_POST['unit_price']) ? (float)$_POST['unit_price'] : null;
        $reference_no = $_POST['reference_no'] ?? null;
        $transaction_date = $_POST['transaction_date'] ?? date('Y-m-d');
        $employee_id = !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null;
        $vendor_id = !empty($_POST['vendor_id']) ? (int)$_POST['vendor_id'] : null;
        $notes = $_POST['notes'] ?? null;
        
        if (!$stock_item_id || !$transaction_type || !$quantity) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }
        
        // Get current stock item
        $db->query("SELECT * FROM stock_items WHERE id = :id");
        $db->bind(':id', $stock_item_id);
        $item = $db->single();
        
        if (!$item) {
            echo json_encode(['success' => false, 'message' => 'Stock item not found']);
            exit;
        }
        
        $current_quantity = (int)$item['quantity'];
        $new_quantity = $current_quantity;
        
        // Calculate new quantity based on transaction type
        switch ($transaction_type) {
            case 'Purchase':
            case 'Return':
                $new_quantity = $current_quantity + $quantity;
                break;
            case 'Issue':
                if ($current_quantity < $quantity) {
                    echo json_encode(['success' => false, 'message' => "Insufficient stock. Available: $current_quantity"]);
                    exit;
                }
                $new_quantity = $current_quantity - $quantity;
                break;
            case 'Adjustment':
                // For adjustment, quantity can be positive or negative
                $new_quantity = $current_quantity + $quantity;
                if ($new_quantity < 0) {
                    echo json_encode(['success' => false, 'message' => 'Adjustment would result in negative stock']);
                    exit;
                }
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid transaction type']);
                exit;
        }

        
        // Calculate total amount
        $total_amount = $unit_price ? ($unit_price * abs($quantity)) : null;
        
        // Start transaction
        $db->beginTransaction();
        
        try {
            // Update stock quantity
            $db->query("UPDATE stock_items SET quantity = :quantity, updated_at = NOW() WHERE id = :id");
            $db->bind(':quantity', $new_quantity);
            $db->bind(':id', $stock_item_id);
            $db->execute();
            
            // Create transaction record
            $db->query("INSERT INTO stock_transactions 
                       (stock_item_id, transaction_type, quantity, unit_price, total_amount, 
                        reference_no, transaction_date, employee_id, vendor_id, notes, created_by) 
                       VALUES (:stock_item_id, :transaction_type, :quantity, :unit_price, :total_amount,
                               :reference_no, :transaction_date, :employee_id, :vendor_id, :notes, :created_by)");
            
            $db->bind(':stock_item_id', $stock_item_id);
            $db->bind(':transaction_type', $transaction_type);
            $db->bind(':quantity', $quantity);
            $db->bind(':unit_price', $unit_price);
            $db->bind(':total_amount', $total_amount);
            $db->bind(':reference_no', $reference_no);
            $db->bind(':transaction_date', $transaction_date);
            $db->bind(':employee_id', $employee_id);
            $db->bind(':vendor_id', $vendor_id);
            $db->bind(':notes', $notes);
            $db->bind(':created_by', $current_user['id']);
            $db->execute();
            
            $transaction_id = $db->lastInsertId();
            
            $db->endTransaction();
            
            // Log activity with detailed data
            try {
                $audit_data = json_encode([
                    'transaction_id' => $transaction_id,
                    'transaction_type' => $transaction_type,
                    'stock_item_id' => $stock_item_id,
                    'stock_item_name' => $item['name'],
                    'quantity' => $quantity,
                    'unit_price' => $unit_price,
                    'total_amount' => $total_amount,
                    'old_quantity' => $current_quantity,
                    'new_quantity' => $new_quantity,
                    'reference_no' => $reference_no,
                    'transaction_date' => $transaction_date,
                    'employee_id' => $employee_id,
                    'vendor_id' => $vendor_id,
                    'notes' => $notes
                ]);
                
                $log_pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
                $log_stmt = $log_pdo->prepare("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $log_stmt->execute([
                    $current_user['id'],
                    'Create',
                    'Stock',
                    $transaction_id,
                    "$transaction_type: {$item['name']} - Qty: $quantity (Old: $current_quantity, New: $new_quantity)",
                    $_SERVER['REMOTE_ADDR'] ?? 'Unknown',
                    $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                    $audit_data
                ]);
            } catch (Exception $e) {
                // Silently fail
                error_log('Failed to log stock transaction: ' . $e->getMessage());
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Transaction completed successfully',
                'old_quantity' => $current_quantity,
                'new_quantity' => $new_quantity
            ]);
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            throw $e;
        }
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    }
    
} catch (Exception $e) {
    ob_clean();
    error_log('Stock Actions API Error: ' . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}

ob_end_flush();
