<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid assignment ID']);
    exit();
}

$assignment_id = (int)$_GET['id'];
$db = new Database();

try {
    // Get assignment details with employee and asset information
    $db->query("SELECT aa.*, 
                       e.first_name_en, e.last_name_en, e.employee_code, e.email, e.phone,
                       d.name as department_name,
                       p.name as position_name,
                       a.asset_code, a.name_en as asset_name, a.model, a.serial_number, 
                       a.purchase_date, a.purchase_price, a.condition_status as asset_condition,
                       ac.name as category_name,
                       av.variant_code, av.color, av.size, av.material, av.gender,
                       b.name as branch_name,
                       assigner.first_name_en as assigned_by_first, assigner.last_name_en as assigned_by_last,
                       returner.first_name_en as returned_to_first, returner.last_name_en as returned_to_last
                FROM asset_assignments aa
                JOIN employees e ON aa.employee_id = e.id 
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN positions p ON e.position_id = p.id
                JOIN assets a ON aa.asset_id = a.id
                LEFT JOIN asset_categories ac ON a.category_id = ac.id
                LEFT JOIN asset_variants av ON aa.variant_id = av.id
                LEFT JOIN branches b ON a.branch_id = b.id
                LEFT JOIN employees assigner ON aa.assigned_by = assigner.id
                LEFT JOIN employees returner ON aa.returned_to = returner.id
                WHERE aa.id = :assignment_id");
    
    $db->bind(':assignment_id', $assignment_id);
    $assignment = $db->single();
    
    if (!$assignment) {
        echo json_encode(['success' => false, 'message' => 'Assignment not found']);
        exit();
    }
    
    // Format employee name
    $assignment['employee_name'] = $assignment['first_name_en'] . ' ' . $assignment['last_name_en'];
    $assignment['assigned_by_name'] = $assignment['assigned_by_first'] . ' ' . $assignment['assigned_by_last'];
    if ($assignment['returned_to_first']) {
        $assignment['returned_to_name'] = $assignment['returned_to_first'] . ' ' . $assignment['returned_to_last'];
    }
    
    echo json_encode(['success' => true, 'assignment' => $assignment]);
    
} catch (Exception $e) {
    // Log the full error for debugging
    error_log("Assignment details error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'debug' => [
            'assignment_id' => $assignment_id,
            'error_code' => $e->getCode()
        ]
    ]);
}
?>