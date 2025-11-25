<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

// Get search parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$condition_filter = isset($_GET['condition']) ? sanitize($_GET['condition']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

try {
    // Build WHERE clause
    $where_conditions = [];
    
    if (!empty($search)) {
        $search_escaped = addslashes($search);
        $where_conditions[] = "(name LIKE '%{$search_escaped}%' OR asset_code LIKE '%{$search_escaped}%' OR model LIKE '%{$search_escaped}%' OR serial_no LIKE '%{$search_escaped}%')";
    }
    
    if (!empty($category_filter)) {
        $category_escaped = addslashes($category_filter);
        $where_conditions[] = "category = '{$category_escaped}'";
    }
    
    if (!empty($status_filter)) {
        $status_escaped = addslashes($status_filter);
        $where_conditions[] = "status = '{$status_escaped}'";
    }
    
    if (!empty($condition_filter)) {
        $condition_escaped = addslashes($condition_filter);
        $where_conditions[] = "`condition` = '{$condition_escaped}'";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_db = new Database();
    $count_sql = "SELECT COUNT(*) as count FROM inventory_items $where_clause";
    $count_db->query($count_sql);
    $total_records = $count_db->single()['count'];
    
    // Get inventory items
    $main_db = new Database();
    $main_sql = "SELECT * FROM inventory_items 
                 $where_clause 
                 ORDER BY created_at DESC 
                 LIMIT {$records_per_page} OFFSET {$offset}";
    
    $main_db->query($main_sql);
    $items = $main_db->resultset();
    
    // Calculate pagination
    $total_pages = ceil($total_records / $records_per_page);
    
    // Format items data
    $formatted_items = [];
    foreach ($items as $item) {
        $formatted_items[] = [
            'id' => $item['id'],
            'asset_code' => $item['asset_code'],
            'name' => $item['name'],
            'category' => $item['category'],
            'model' => $item['model'],
            'serial_no' => $item['serial_no'],
            'purchase_date' => $item['purchase_date'],
            'cost' => $item['cost'],
            'condition' => $item['condition'],
            'status' => $item['status'],
            'created_at' => $item['created_at']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'items' => $formatted_items,
        'pagination' => [
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_records' => $total_records,
            'records_per_page' => $records_per_page,
            'offset' => $offset
        ],
        'search_params' => [
            'search' => $search,
            'category' => $category_filter,
            'status' => $status_filter,
            'condition' => $condition_filter
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>