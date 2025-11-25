<?php
// Utility functions

// Sanitize input data
function sanitize($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Generate employee code
function generateEmployeeCode($db) {
    $db->query("SELECT employee_code FROM employees ORDER BY id DESC LIMIT 1");
    $result = $db->single();
    
    if ($result) {
        $lastCode = $result['employee_code'];
        $number = (int)substr($lastCode, 3) + 1;
    } else {
        $number = 1;
    }
    
    return 'EMP' . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Generate asset code
function generateAssetCode($db, $category = '') {
    $prefix = 'AST';
    
    // Category-specific prefixes
    $categoryPrefixes = [
        'Laptop' => 'LP',
        'Desktop' => 'DT',
        'Monitor' => 'MN',
        'Phone' => 'PH',
        'Printer' => 'PR'
    ];
    
    if (isset($categoryPrefixes[$category])) {
        $prefix = $categoryPrefixes[$category];
    }
    
    $db->query("SELECT asset_code FROM assets WHERE asset_code LIKE :prefix ORDER BY id DESC LIMIT 1");
    $db->bind(':prefix', $prefix . '%');
    $result = $db->single();
    
    if ($result) {
        $lastCode = $result['asset_code'];
        $number = (int)substr($lastCode, strlen($prefix)) + 1;
    } else {
        $number = 1;
    }
    
    return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Generate stock item code
function generateStockItemCode($db) {
    $prefix = 'STK-';
    
    $db->query("SELECT item_code FROM stock_items WHERE item_code LIKE :prefix ORDER BY id DESC LIMIT 1");
    $db->bind(':prefix', $prefix . '%');
    $result = $db->single();
    
    if ($result) {
        $lastCode = $result['item_code'];
        // Extract number after 'STK-'
        $number = (int)substr($lastCode, 4) + 1;
    } else {
        $number = 1;
    }
    
    return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Generate vendor code
function generateVendorCode($db) {
    $prefix = 'VEN-';
    
    $db->query("SELECT code FROM vendors WHERE code LIKE :prefix ORDER BY id DESC LIMIT 1");
    $db->bind(':prefix', $prefix . '%');
    $result = $db->single();
    
    if ($result) {
        $lastCode = $result['code'];
        // Extract number after 'VEN-'
        $number = (int)substr($lastCode, 4) + 1;
    } else {
        $number = 1;
    }
    
    return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Generate stock category code
function generateStockCategoryCode($db) {
    $prefix = 'CAT-';
    
    $db->query("SELECT code FROM stock_categories WHERE code LIKE :prefix ORDER BY id DESC LIMIT 1");
    $db->bind(':prefix', $prefix . '%');
    $result = $db->single();
    
    if ($result) {
        $lastCode = $result['code'];
        // Extract number after 'CAT-'
        $number = (int)substr($lastCode, 4) + 1;
    } else {
        $number = 1;
    }
    
    return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// Format date for display
function formatDate($date, $format = 'M d, Y') {
    if (empty($date) || $date === '0000-00-00') {
        return '-';
    }
    return date($format, strtotime($date));
}

// Get status badge HTML
function getStatusBadge($status, $type = 'default') {
    $status_lower = strtolower($status);
    
    $badges = [
        'employee' => [
            'active' => 'bg-green-100 text-green-800',
            'resigned' => 'bg-red-100 text-red-800',
            'terminated' => 'bg-red-100 text-red-800',
            'on leave' => 'bg-blue-100 text-blue-800',
            'probation' => 'bg-yellow-100 text-yellow-800'
        ],
        'asset' => [
            'available' => 'bg-green-100 text-green-800',
            'assigned' => 'bg-blue-100 text-blue-800',
            'maintenance' => 'bg-yellow-100 text-yellow-800',
            'lost' => 'bg-red-100 text-red-800',
            'disposed' => 'bg-gray-100 text-gray-800'
        ],
        'condition' => [
            'new' => 'bg-blue-100 text-blue-800',
            'good' => 'bg-green-100 text-green-800',
            'fair' => 'bg-yellow-100 text-yellow-800',
            'poor' => 'bg-orange-100 text-orange-800',
            'damaged' => 'bg-red-100 text-red-800'
        ],
        'attendance' => [
            'present' => 'bg-green-100 text-green-800',
            'absent' => 'bg-red-100 text-red-800',
            'late' => 'bg-yellow-100 text-yellow-800',
            'half day' => 'bg-orange-100 text-orange-800',
            'on leave' => 'bg-blue-100 text-blue-800',
            'holiday' => 'bg-purple-100 text-purple-800'
        ],
        'assignment' => [
            'assigned' => 'bg-blue-100 text-blue-800',
            'returned' => 'bg-green-100 text-green-800',
            'overdue' => 'bg-orange-100 text-orange-800',
            'lost' => 'bg-red-100 text-red-800'
        ],
        'resignation' => [
            'pending' => 'bg-yellow-100 text-yellow-800',
            'approved' => 'bg-blue-100 text-blue-800',
            'completed' => 'bg-green-100 text-green-800',
            'cancelled' => 'bg-red-100 text-red-800'
        ]
    ];
    
    $class = $badges[$type][$status_lower] ?? 'bg-gray-100 text-gray-800';
    return "<span class=\"px-2 py-1 text-xs font-medium {$class} rounded-full\">" . ucfirst($status) . "</span>";
}

// Log audit activity
function logAudit($db, $user_id, $action, $entity_type, $description, $entity_id = null, $additional_data = null) {
    try {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Convert additional data to JSON if it's an array
        if (is_array($additional_data)) {
            $additional_data = json_encode($additional_data);
        }
        
        $db->query("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent, additional_data) 
                   VALUES (:user_id, :action, :entity_type, :entity_id, :description, :ip_address, :user_agent, :additional_data)");
        $db->bind(':user_id', $user_id);
        $db->bind(':action', $action);
        $db->bind(':entity_type', $entity_type);
        $db->bind(':entity_id', $entity_id);
        $db->bind(':description', $description);
        $db->bind(':ip_address', $ip_address);
        $db->bind(':user_agent', $user_agent);
        $db->bind(':additional_data', $additional_data);
        $db->execute();
    } catch (Exception $e) {
        // Silently fail to avoid breaking the main operation
        error_log("Failed to log audit: " . $e->getMessage());
    }
}

// Get dashboard statistics
function getDashboardStats($db) {
    $stats = [];
    
    // Total active employees
    $db->query("SELECT COUNT(*) as count FROM employees WHERE status = 'Active'");
    $stats['total_employees'] = $db->single()['count'] ?? 0;
    
    // Total assets quantity (sum of all asset quantities)
    $db->query("SELECT SUM(total_quantity) as total FROM assets");
    $stats['total_assets'] = $db->single()['total'] ?? 0;
    
    // Currently assigned assets quantity (sum of quantities in active assignments)
    $db->query("SELECT SUM(quantity) as total FROM asset_assignments WHERE status = 'Assigned'");
    $stats['assigned_assets'] = $db->single()['total'] ?? 0;
    
    // Total active departments
    $db->query("SELECT COUNT(*) as count FROM departments WHERE is_active = 1");
    $stats['total_departments'] = $db->single()['count'] ?? 0;
    
    return $stats;
}

// Get recent activities
function getRecentActivities($db, $limit = 10) {
    $db->query("SELECT al.*, u.username 
                FROM activity_logs al 
                LEFT JOIN users u ON al.user_id = u.id 
                ORDER BY al.created_at DESC 
                LIMIT :limit");
    $db->bind(':limit', $limit);
    return $db->resultset();
}

// Get chart data for dashboard
function getChartData($db) {
    $data = [];
    
    // Asset status distribution - Calculate actual quantities
    // Get available quantity (units ready to be assigned)
    $db->query("SELECT COALESCE(SUM(available_quantity), 0) as total FROM assets");
    $available_qty = $db->single()['total'] ?? 0;
    
    // Get assigned quantity from active assignments
    $db->query("SELECT COALESCE(SUM(quantity), 0) as total FROM asset_assignments WHERE status = 'Assigned'");
    $assigned_qty = $db->single()['total'] ?? 0;
    
    // Get maintenance quantity from ongoing/pending maintenance
    $db->query("SELECT COALESCE(SUM(quantity), 0) as total FROM asset_maintenance WHERE status IN ('Ongoing', 'Pending')");
    $maintenance_qty = $db->single()['total'] ?? 0;
    
    // Calculate other (lost, disposed, etc.) - Total minus accounted for
    $db->query("SELECT COALESCE(SUM(total_quantity), 0) as total FROM assets");
    $total_qty = $db->single()['total'] ?? 0;
    $other_qty = $total_qty - $available_qty - $assigned_qty - $maintenance_qty;
    
    $data['asset_status'] = [
        'Available' => (int)$available_qty,
        'Assigned' => (int)$assigned_qty,
        'Maintenance' => (int)$maintenance_qty,
        'Lost/Disposed' => (int)$other_qty
    ];
    
    // Employees by department - Updated to use new schema
    $db->query("SELECT d.name, COUNT(e.id) as count 
                FROM departments d 
                LEFT JOIN employees e ON d.id = e.department_id AND e.status = 'Active'
                WHERE d.is_active = 1
                GROUP BY d.id, d.name 
                ORDER BY count DESC 
                LIMIT 10");
    $dept_results = $db->resultset();
    $data['departments'] = [];
    foreach ($dept_results as $row) {
        $data['departments'][$row['name']] = (int)$row['count'];
    }
    
    // Fallback data if no departments exist
    if (empty($data['departments'])) {
        $data['departments'] = [
            'No Departments' => 0
        ];
    }
    
    // Monthly attendance trend (last 6 months) - Updated to use new schema
    $data['attendance_trend'] = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $month_name = date('M Y', strtotime("-$i months"));
        
        // Get present count (Present and Late)
        $db->query("SELECT COUNT(*) as count FROM attendance 
                    WHERE DATE_FORMAT(date, '%Y-%m') = :month 
                    AND status IN ('Present', 'Late')");
        $db->bind(':month', $month);
        $present = $db->single()['count'] ?? 0;
        
        // Get absent count (Absent, On Leave, Holiday)
        $db->query("SELECT COUNT(*) as count FROM attendance 
                    WHERE DATE_FORMAT(date, '%Y-%m') = :month 
                    AND status IN ('Absent', 'On Leave', 'Holiday')");
        $db->bind(':month', $month);
        $absent = $db->single()['count'] ?? 0;
        
        $data['attendance_trend'][$month_name] = [
            'present' => (int)$present,
            'absent' => (int)$absent
        ];
    }
    
    // Stock levels data - Updated to use actual min/max stock levels from database
    $db->query("SELECT si.name, si.quantity, si.min_stock_level, si.max_stock_level, sc.name as category 
                FROM stock_items si 
                LEFT JOIN stock_categories sc ON si.category_id = sc.id 
                WHERE si.is_active = 1
                ORDER BY 
                    CASE 
                        WHEN si.quantity = 0 THEN 1
                        WHEN si.quantity <= si.min_stock_level THEN 2
                        ELSE 3
                    END,
                    si.name
                LIMIT 20");
    $stock_results = $db->resultset();
    $data['stock_levels'] = [];
    
    foreach ($stock_results as $row) {
        $quantity = (int)$row['quantity'];
        $min_level = (int)($row['min_stock_level'] ?? 0);
        $max_level = $row['max_stock_level'] ? (int)$row['max_stock_level'] : null;
        $status = 'high'; // Default
        
        // Determine stock level status based on actual min/max from database
        if ($quantity == 0) {
            $status = 'out';
        } elseif ($quantity <= $min_level) {
            $status = 'low';
        } elseif ($max_level !== null && $quantity >= $max_level) {
            // If max level is set and quantity exceeds it, mark as high (overstock)
            $status = 'high';
        } elseif ($min_level > 0) {
            // Calculate medium range dynamically based on min and max levels
            if ($max_level !== null) {
                // If max is set, medium is between min and max
                $medium_threshold = $min_level + (($max_level - $min_level) / 2);
                $status = $quantity <= $medium_threshold ? 'medium' : 'high';
            } else {
                // If no max, medium is up to 3x the min level
                $status = $quantity <= ($min_level * 3) ? 'medium' : 'high';
            }
        } else {
            // If no min level set, use simple thresholds
            if ($quantity <= 5) {
                $status = 'low';
            } elseif ($quantity <= 20) {
                $status = 'medium';
            } else {
                $status = 'high';
            }
        }
        
        $data['stock_levels'][] = [
            'name' => $row['name'],
            'quantity' => $quantity,
            'min_level' => $min_level,
            'max_level' => $max_level,
            'category' => $row['category'] ?? 'General',
            'status' => $status
        ];
    }
    
    // Fallback data if no stock items exist
    if (empty($data['stock_levels'])) {
        $data['stock_levels'] = [
            [
                'name' => 'No Stock Items',
                'quantity' => 0,
                'category' => 'General',
                'status' => 'out'
            ]
        ];
    }
    
    return $data;
}

// Pagination helper
function paginate($total_records, $records_per_page, $current_page) {
    $total_pages = ceil($total_records / $records_per_page);
    $offset = ($current_page - 1) * $records_per_page;
    
    return [
        'total_pages' => $total_pages,
        'current_page' => $current_page,
        'offset' => $offset,
        'records_per_page' => $records_per_page,
        'total_records' => $total_records
    ];
}

// Validation functions
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validatePhone($phone) {
    // Remove all non-digit characters
    $phone = preg_replace('/[^0-9]/', '', $phone);
    // Check if it's between 10-15 digits
    return strlen($phone) >= 10 && strlen($phone) <= 15;
}

function validateDate($date, $format = 'Y-m-d') {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function validateRequired($fields) {
    $errors = [];
    foreach ($fields as $field => $value) {
        if (empty(trim($value))) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    return $errors;
}

// Flash message functions
function setFlashMessage($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function getFlashMessage($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return null;
}

function hasFlashMessage($type) {
    return isset($_SESSION['flash'][$type]);
}
?>