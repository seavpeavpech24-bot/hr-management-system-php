<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

header('Content-Type: application/json');

// Get search parameters
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

try {
    // Build WHERE clause
    $where_conditions = [];
    
    if (!empty($search)) {
        $search_escaped = addslashes($search);
        $where_conditions[] = "(name LIKE '%{$search_escaped}%' OR category LIKE '%{$search_escaped}%' OR vendor LIKE '%{$search_escaped}%')";
    }
    
    if (!empty($category_filter)) {
        $category_escaped = addslashes($category_filter);
        $where_conditions[] = "category = '{$category_escaped}'";
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    // Get total count
    $count_db = new Database();
    $count_sql = "SELECT COUNT(*) as count FROM stock_items $where_clause";
    $count_db->query($count_sql);
    $total_records = $count_db->single()['count'];
    
    // Get stock items
    $main_db = new Database();
    $main_sql = "SELECT * FROM stock_items 
                 $where_clause 
                 ORDER BY updated_at DESC 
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
            'name' => $item['name'],
            'category' => $item['category'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
            'vendor' => $item['vendor'],
            'updated_at' => $item['updated_at']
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
            'category' => $category_filter
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>