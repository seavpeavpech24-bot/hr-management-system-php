<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignment_id = (int)$_POST['assignment_id'];
    $condition_on_return = sanitize($_POST['condition_on_return']);
    $return_notes = sanitize($_POST['return_notes'] ?? '');
    $actual_return_date = sanitize($_POST['actual_return_date']);
    
    // Validate inputs
    $errors = [];
    if (empty($assignment_id)) {
        $errors[] = 'Assignment ID is required';
    }
    if (empty($condition_on_return)) {
        $errors[] = 'Condition on return is required';
    }
    if (empty($actual_return_date)) {
        $errors[] = 'Return date is required';
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Get assignment details
            $db->query("SELECT aa.*, a.name_en as asset_name, e.first_name_en, e.last_name_en 
                        FROM asset_assignments aa
                        JOIN assets a ON aa.asset_id = a.id
                        JOIN employees e ON aa.employee_id = e.id
                        WHERE aa.id = :id AND aa.status = 'Assigned'");
            $db->bind(':id', $assignment_id);
            $assignment = $db->single();
            
            if (!$assignment) {
                throw new Exception('Assignment not found or already returned');
            }
            
            // Update assignment status
            $db->query("UPDATE asset_assignments 
                        SET status = 'Returned',
                            actual_return_date = :return_date,
                            condition_on_return = :condition,
                            returned_to = :returned_to,
                            notes = CONCAT(COALESCE(notes, ''), '\n\nReturn Notes: ', :return_notes),
                            updated_at = NOW()
                        WHERE id = :id");
            $db->bind(':return_date', $actual_return_date);
            $db->bind(':condition', $condition_on_return);
            $db->bind(':returned_to', $current_user['employee_id']);
            $db->bind(':return_notes', $return_notes);
            $db->bind(':id', $assignment_id);
            $db->execute();
            
            // Update asset or variant quantity
            if ($assignment['variant_id']) {
                // Update variant quantity
                $db->query("UPDATE asset_variants 
                            SET available_quantity = available_quantity + :quantity,
                                status = CASE 
                                    WHEN available_quantity + :quantity > 0 THEN 'Available'
                                    ELSE status
                                END,
                                updated_at = NOW()
                            WHERE id = :variant_id");
                $db->bind(':quantity', $assignment['quantity']);
                $db->bind(':variant_id', $assignment['variant_id']);
                $db->execute();
                
                // Update main asset status if all variants are available
                $db->query("UPDATE assets a
                            SET status = CASE 
                                WHEN (SELECT COUNT(*) FROM asset_assignments WHERE asset_id = a.id AND status = 'Assigned') = 0 
                                THEN 'Available'
                                ELSE 'Assigned'
                            END,
                            updated_at = NOW()
                            WHERE id = :asset_id");
                $db->bind(':asset_id', $assignment['asset_id']);
                $db->execute();
            } else {
                // Update main asset quantity and status
                $db->query("UPDATE assets 
                            SET available_quantity = available_quantity + :quantity,
                                status = CASE 
                                    WHEN (SELECT COUNT(*) FROM asset_assignments WHERE asset_id = :asset_id AND status = 'Assigned') = 0 
                                    THEN 'Available'
                                    ELSE 'Assigned'
                                END,
                                updated_at = NOW()
                            WHERE id = :asset_id");
                $db->bind(':quantity', $assignment['quantity']);
                $db->bind(':asset_id', $assignment['asset_id']);
                $db->execute();
            }
            
            // Log transaction
            $db->query("INSERT INTO asset_transactions 
                        (asset_id, variant_id, employee_id, transaction_type, quantity, 
                         reference_id, previous_status, new_status, previous_condition, 
                         new_condition, performed_by, remarks, created_at)
                        VALUES 
                        (:asset_id, :variant_id, :employee_id, 'Returned', :quantity,
                         :reference_id, 'Assigned', 'Available', :prev_condition,
                         :new_condition, :performed_by, :remarks, NOW())");
            $db->bind(':asset_id', $assignment['asset_id']);
            $db->bind(':variant_id', $assignment['variant_id']);
            $db->bind(':employee_id', $assignment['employee_id']);
            $db->bind(':quantity', $assignment['quantity']);
            $db->bind(':reference_id', $assignment_id);
            $db->bind(':prev_condition', $assignment['condition_on_assignment']);
            $db->bind(':new_condition', $condition_on_return);
            $db->bind(':performed_by', $current_user['employee_id']);
            $db->bind(':remarks', $return_notes);
            $db->execute();
            
            // Log activity
            $description = "Returned asset '{$assignment['asset_name']}' from {$assignment['first_name_en']} {$assignment['last_name_en']}";
            logAudit($db, $current_user['id'], 'Return', 'Assignment', $description, $assignment_id);
            
            $db->endTransaction();
            
            setFlashMessage('success', 'Asset returned successfully');
            header('Location: assignment_details.php?id=' . $assignment_id);
            exit();
            
        } catch (Exception $e) {
            $db->cancelTransaction();
            setFlashMessage('error', 'Failed to return asset: ' . $e->getMessage());
            header('Location: assignment_details.php?id=' . $assignment_id);
            exit();
        }
    } else {
        setFlashMessage('error', implode('<br>', $errors));
        header('Location: assignment_details.php?id=' . $assignment_id);
        exit();
    }
} else {
    header('Location: assignments.php');
    exit();
}
