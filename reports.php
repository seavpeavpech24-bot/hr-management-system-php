<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle export requests
if (isset($_GET['export']) && isset($_GET['data'])) {
    $export_type = $_GET['export'];
    $report_data = json_decode(base64_decode($_GET['data']), true);
    $report_type = $_GET['report_type'];
    $report_title = $_GET['report_title'];
    
    if ($export_type === 'excel') {
        generateExcelReport($report_data, $report_type, $report_title);
        exit();
    } elseif ($export_type === 'pdf') {
        generatePDFReport($report_data, $report_type, $report_title);
        exit();
    }
}

// Handle report generation
$report_data = null;
$report_type = '';
$report_title = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['generate_report'])) {
    $report_type = sanitize($_POST['report_type']);
    $start_date = sanitize($_POST['start_date']);
    $end_date = sanitize($_POST['end_date']);
    $department_filter = isset($_POST['department_id']) ? (int)$_POST['department_id'] : 0;
    $branch_filter = isset($_POST['branch_id']) ? (int)$_POST['branch_id'] : 0;
    $category_filter = isset($_POST['category_id']) ? (int)$_POST['category_id'] : 0;
    
    // Validate dates
    if (strtotime($start_date) > strtotime($end_date)) {
        setFlashMessage('error', 'Start date cannot be later than end date');
    } elseif (empty($report_type)) {
        setFlashMessage('error', 'Please select a report type');
    } else {
        try {
            switch ($report_type) {
                case 'employee_list':
                    $report_title = 'Employee List Report';
                    $query = "SELECT e.employee_code, CONCAT(e.first_name_en, ' ', e.last_name_en) as name, 
                              d.name as department, p.name as position, b.name as branch,
                              e.phone, e.email, e.hire_date, e.status, e.employment_type
                              FROM employees e 
                              LEFT JOIN departments d ON e.department_id = d.id 
                              LEFT JOIN positions p ON e.position_id = p.id 
                              LEFT JOIN branches b ON e.branch_id = b.id 
                              WHERE 1=1";
                    
                    if ($department_filter > 0) {
                        $query .= " AND e.department_id = :dept_filter";
                    }
                    if ($branch_filter > 0) {
                        $query .= " AND e.branch_id = :branch_filter";
                    }
                    $query .= " ORDER BY e.first_name_en";
                    
                    $db->query($query);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    if ($branch_filter > 0) $db->bind(':branch_filter', $branch_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'asset_inventory':
                    $report_title = 'Asset Inventory Report';
                    $query = "SELECT a.asset_code, a.name_en, ac.name as category, b.name as branch,
                              a.model, a.serial_number, a.total_quantity, a.available_quantity,
                              a.condition_status, a.status, a.purchase_date, a.purchase_price, a.current_value
                              FROM assets a
                              JOIN asset_categories ac ON a.category_id = ac.id
                              JOIN branches b ON a.branch_id = b.id
                              WHERE a.purchase_date BETWEEN :start_date AND :end_date";
                    
                    if ($category_filter > 0) {
                        $query .= " AND a.category_id = :cat_filter";
                    }
                    if ($branch_filter > 0) {
                        $query .= " AND a.branch_id = :branch_filter";
                    }
                    $query .= " ORDER BY a.asset_code";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($category_filter > 0) $db->bind(':cat_filter', $category_filter);
                    if ($branch_filter > 0) $db->bind(':branch_filter', $branch_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'asset_assignments':
                    $report_title = 'Asset Assignments Report';
                    $query = "SELECT CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name, 
                              e.employee_code, d.name as department,
                              a.asset_code, a.name_en as asset_name, ac.name as category,
                              aa.quantity, aa.assignment_date, aa.expected_return_date, aa.actual_return_date,
                              aa.condition_on_assignment, aa.condition_on_return, aa.status
                              FROM asset_assignments aa
                              JOIN employees e ON aa.employee_id = e.id
                              JOIN departments d ON e.department_id = d.id
                              JOIN assets a ON aa.asset_id = a.id
                              JOIN asset_categories ac ON a.category_id = ac.id
                              WHERE aa.assignment_date BETWEEN :start_date AND :end_date";
                    
                    if ($department_filter > 0) {
                        $query .= " AND e.department_id = :dept_filter";
                    }
                    $query .= " ORDER BY aa.assignment_date DESC";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'stock_levels':
                    $report_title = 'Stock Levels Report';
                    $query = "SELECT si.item_code, si.name, sc.name as category, v.name as vendor,
                              si.quantity, si.min_stock_level, si.max_stock_level, si.unit_price,
                              (si.quantity * si.unit_price) as total_value,
                              CASE 
                                  WHEN si.quantity = 0 THEN 'Out of Stock'
                                  WHEN si.quantity <= si.min_stock_level THEN 'Low Stock'
                                  WHEN si.max_stock_level IS NOT NULL AND si.quantity >= si.max_stock_level THEN 'Overstock'
                                  ELSE 'Normal'
                              END as stock_status
                              FROM stock_items si
                              LEFT JOIN stock_categories sc ON si.category_id = sc.id
                              LEFT JOIN vendors v ON si.vendor_id = v.id
                              WHERE si.is_active = 1";
                    
                    if ($category_filter > 0) {
                        $query .= " AND si.category_id = :cat_filter";
                    }
                    $query .= " ORDER BY si.name";
                    
                    $db->query($query);
                    if ($category_filter > 0) $db->bind(':cat_filter', $category_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'stock_transactions':
                    $report_title = 'Stock Transactions Report';
                    $query = "SELECT st.transaction_date, st.transaction_type, si.item_code, si.name as item_name,
                              sc.name as category, st.quantity, st.unit_price, st.total_amount,
                              st.reference_no, CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                              v.name as vendor_name
                              FROM stock_transactions st
                              JOIN stock_items si ON st.stock_item_id = si.id
                              LEFT JOIN stock_categories sc ON si.category_id = sc.id
                              LEFT JOIN employees e ON st.employee_id = e.id
                              LEFT JOIN vendors v ON st.vendor_id = v.id
                              WHERE st.transaction_date BETWEEN :start_date AND :end_date";
                    
                    if ($category_filter > 0) {
                        $query .= " AND si.category_id = :cat_filter";
                    }
                    $query .= " ORDER BY st.transaction_date DESC";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($category_filter > 0) $db->bind(':cat_filter', $category_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'attendance_summary':
                    $report_title = 'Attendance Summary Report';
                    $query = "SELECT CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                              e.employee_code, d.name as department,
                              COUNT(*) as total_days,
                              SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present_days,
                              SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                              SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late_days,
                              SUM(CASE WHEN a.status = 'On Leave' THEN 1 ELSE 0 END) as leave_days,
                              ROUND((SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 1) as attendance_percentage
                              FROM attendance a
                              JOIN employees e ON a.employee_id = e.id
                              LEFT JOIN departments d ON e.department_id = d.id
                              WHERE a.date BETWEEN :start_date AND :end_date";
                    
                    if ($department_filter > 0) {
                        $query .= " AND e.department_id = :dept_filter";
                    }
                    $query .= " GROUP BY e.id ORDER BY e.first_name_en";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'leave_requests':
                    $report_title = 'Leave Requests Report';
                    $query = "SELECT CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                              e.employee_code, d.name as department, lt.name as leave_type,
                              lr.start_date, lr.end_date, lr.total_days, lr.reason, lr.status,
                              CONCAT(approver.first_name_en, ' ', approver.last_name_en) as approved_by
                              FROM leave_requests lr
                              JOIN employees e ON lr.employee_id = e.id
                              LEFT JOIN departments d ON e.department_id = d.id
                              JOIN leave_types lt ON lr.leave_type_id = lt.id
                              LEFT JOIN employees approver ON lr.approved_by = approver.id
                              WHERE lr.start_date BETWEEN :start_date AND :end_date";
                    
                    if ($department_filter > 0) {
                        $query .= " AND e.department_id = :dept_filter";
                    }
                    $query .= " ORDER BY lr.start_date DESC";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'resignations':
                    $report_title = 'Resignations Report';
                    $query = "SELECT CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                              e.employee_code, d.name as department, p.name as position,
                              r.resignation_date, r.last_working_day, r.resignation_type,
                              r.reason, r.status, r.notice_period_days
                              FROM resignations r
                              JOIN employees e ON r.employee_id = e.id
                              LEFT JOIN departments d ON e.department_id = d.id
                              LEFT JOIN positions p ON e.position_id = p.id
                              WHERE r.resignation_date BETWEEN :start_date AND :end_date";
                    
                    if ($department_filter > 0) {
                        $query .= " AND e.department_id = :dept_filter";
                    }
                    $query .= " ORDER BY r.resignation_date DESC";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'employee_movements':
                    $report_title = 'Employee Movements Report';
                    $query = "SELECT CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                              e.employee_code, em.movement_type, em.effective_date,
                              fd.name as from_department, td.name as to_department,
                              fp.name as from_position, tp.name as to_position,
                              em.from_salary, em.to_salary, em.reason
                              FROM employee_movements em
                              JOIN employees e ON em.employee_id = e.id
                              LEFT JOIN departments fd ON em.from_department_id = fd.id
                              LEFT JOIN departments td ON em.to_department_id = td.id
                              LEFT JOIN positions fp ON em.from_position_id = fp.id
                              LEFT JOIN positions tp ON em.to_position_id = tp.id
                              WHERE em.effective_date BETWEEN :start_date AND :end_date";
                    
                    if ($department_filter > 0) {
                        $query .= " AND (em.from_department_id = :dept_filter OR em.to_department_id = :dept_filter)";
                    }
                    $query .= " ORDER BY em.effective_date DESC";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date);
                    $db->bind(':end_date', $end_date);
                    if ($department_filter > 0) $db->bind(':dept_filter', $department_filter);
                    $report_data = $db->resultset();
                    break;
                    
                case 'activity_logs':
                    $report_title = 'Activity Logs Report';
                    $query = "SELECT u.username, al.action, al.entity_type, al.entity_id,
                              al.description, al.ip_address, al.created_at
                              FROM activity_logs al
                              LEFT JOIN users u ON al.user_id = u.id
                              WHERE al.created_at BETWEEN :start_date AND :end_date
                              ORDER BY al.created_at DESC
                              LIMIT 1000";
                    
                    $db->query($query);
                    $db->bind(':start_date', $start_date . ' 00:00:00');
                    $db->bind(':end_date', $end_date . ' 23:59:59');
                    $report_data = $db->resultset();
                    break;
            }
            
            // Log report generation
            logAudit($db, $current_user['id'], 'Generate', 'Report', "Generated $report_title from $start_date to $end_date", null);
            
            if ($report_data && count($report_data) > 0) {
                setFlashMessage('success', "Report generated successfully with " . count($report_data) . " records");
            } else {
                setFlashMessage('warning', 'Report generated but no data found for the selected criteria');
            }
            
        } catch (Exception $e) {
            setFlashMessage('error', 'Error generating report: ' . $e->getMessage());
        }
    }
}

// Get filter options
$db->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");
$departments = $db->resultset();

$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();

$db->query("SELECT * FROM asset_categories WHERE is_active = 1 ORDER BY name");
$asset_categories = $db->resultset();

$db->query("SELECT * FROM stock_categories WHERE is_active = 1 ORDER BY name");
$stock_categories = $db->resultset();

// Excel export function
function generateExcelReport($data, $type, $title) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $title) . '_' . date('Y-m-d') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "<table border='1'>";
    echo "<tr><td colspan='15' style='text-align:center; font-weight:bold; font-size:16px;'>$title</td></tr>";
    echo "<tr><td colspan='15' style='text-align:center;'>Generated on " . date('M d, Y H:i') . "</td></tr>";
    echo "<tr><td colspan='15'></td></tr>";
    
    if (!empty($data)) {
        // Get column headers from first row
        $headers = array_keys($data[0]);
        echo "<tr style='background-color:#f0f0f0; font-weight:bold;'>";
        foreach ($headers as $header) {
            echo "<td>" . ucwords(str_replace('_', ' ', $header)) . "</td>";
        }
        echo "</tr>";
        
        // Output data rows
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
            }
            echo "</tr>";
        }
    }
    
    echo "</table>";
}

// PDF export function
function generatePDFReport($data, $type, $title) {
    // For basic PDF, we'll output HTML that can be printed to PDF
    // For production, consider using libraries like TCPDF or DOMPDF
    
    echo "<!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>$title</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; margin: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
            th { background-color: #f2f2f2; font-weight: bold; }
            .header { text-align: center; margin-bottom: 20px; }
            .title { font-size: 18px; font-weight: bold; margin-bottom: 5px; }
            .date { font-size: 11px; color: #666; }
            @media print {
                body { margin: 0; }
                @page { margin: 1cm; }
            }
        </style>
    </head>
    <body onload='window.print();'>
        <div class='header'>
            <div class='title'>$title</div>
            <div class='date'>Generated on " . date('M d, Y H:i') . "</div>
        </div>
        <table>";
    
    if (!empty($data)) {
        $headers = array_keys($data[0]);
        echo "<tr>";
        foreach ($headers as $header) {
            echo "<th>" . ucwords(str_replace('_', ' ', $header)) . "</th>";
        }
        echo "</tr>";
        
        foreach ($data as $row) {
            echo "<tr>";
            foreach ($row as $value) {
                echo "<td>" . htmlspecialchars($value ?? '-') . "</td>";
            }
            echo "</tr>";
        }
    }
    
    echo "</table>
    </body>
    </html>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .mobile-card-default #cardsView { display: grid !important; }
            .mobile-card-default #listView { display: none !important; }
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 sm:p-6">
            <!-- Flash Messages -->
            <?php if (hasFlashMessage('success')): ?>
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i><?php echo getFlashMessage('success'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('warning')): ?>
            <div class="mb-4 p-4 bg-yellow-100 border border-yellow-400 text-yellow-700 rounded-lg">
                <i class="fas fa-exclamation-triangle mr-2"></i><?php echo getFlashMessage('warning'); ?>
            </div>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-2xl font-bold text-gray-800">Reports Management</h2>
                <?php if ($report_data): ?>
                <div class="flex flex-wrap gap-2">
                    <!-- View Toggle -->
                    <div class="flex bg-gray-200 rounded-lg p-1">
                        <button onclick="switchView('list')" id="listViewBtn" class="px-3 py-1 rounded text-sm transition-all">
                            <i class="fas fa-list mr-1"></i><span class="hidden sm:inline">List</span>
                        </button>
                        <button onclick="switchView('cards')" id="cardsViewBtn" class="px-3 py-1 rounded text-sm transition-all bg-white shadow">
                            <i class="fas fa-th-large mr-1"></i><span class="hidden sm:inline">Cards</span>
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Report Generation Form -->
            <div class="bg-white shadow-md rounded-xl p-4 sm:p-6 mb-6 no-print">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Generate Report</h3>
                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div class="sm:col-span-2 lg:col-span-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Report Type *</label>
                            <select name="report_type" id="report_type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required onchange="updateFilters()">
                                <option value="">Select Report Type</option>
                                <optgroup label="Employee Reports">
                                    <option value="employee_list">Employee List</option>
                                    <option value="employee_movements">Employee Movements</option>
                                    <option value="resignations">Resignations</option>
                                </optgroup>
                                <optgroup label="Asset Reports">
                                    <option value="asset_inventory">Asset Inventory</option>
                                    <option value="asset_assignments">Asset Assignments</option>
                                </optgroup>
                                <optgroup label="Stock Reports">
                                    <option value="stock_levels">Stock Levels</option>
                                    <option value="stock_transactions">Stock Transactions</option>
                                </optgroup>
                                <optgroup label="Attendance Reports">
                                    <option value="attendance_summary">Attendance Summary</option>
                                    <option value="leave_requests">Leave Requests</option>
                                </optgroup>
                                <optgroup label="System Reports">
                                    <option value="activity_logs">Activity Logs</option>
                                </optgroup>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Start Date *</label>
                            <input type="date" name="start_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">End Date *</label>
                            <input type="date" name="end_date" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        </div>
                        
                        <div id="department_filter" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="department_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Departments</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="branch_filter" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                            <select name="branch_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Branches</option>
                                <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['id']; ?>"><?php echo htmlspecialchars($branch['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="asset_category_filter" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Category</label>
                            <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Categories</option>
                                <?php foreach ($asset_categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="stock_category_filter" class="hidden">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Stock Category</label>
                            <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">All Categories</option>
                                <?php foreach ($stock_categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="flex flex-col sm:flex-row flex-wrap gap-2">
                        <button type="submit" name="generate_report" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm transition-colors w-full sm:w-auto">
                            <i class="fas fa-chart-bar mr-2"></i>Generate Report
                        </button>
                        <?php if ($report_data): ?>
                        <button type="button" onclick="exportToExcel()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm transition-colors w-full sm:w-auto">
                            <i class="fas fa-file-excel mr-2"></i><span class="hidden sm:inline">Export </span>Excel
                        </button>
                        <button type="button" onclick="exportToPDF()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm transition-colors w-full sm:w-auto">
                            <i class="fas fa-file-pdf mr-2"></i><span class="hidden sm:inline">Export </span>PDF
                        </button>
                        <button type="button" onclick="window.print()" class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm transition-colors w-full sm:w-auto">
                            <i class="fas fa-print mr-2"></i>Print
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Report Preview -->
            <?php if ($report_data): ?>
            <div class="mb-4 p-4 bg-blue-50 border border-blue-200 text-blue-700 rounded-lg flex justify-between items-center">
                <div>
                    <div class="font-semibold"><?php echo $report_title; ?></div>
                    <div class="text-sm">Generated on <?php echo date('M d, Y H:i'); ?> | Total Records: <?php echo count($report_data); ?></div>
                </div>
            </div>

            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php 
                if (!empty($report_data)):
                    $headers = array_keys($report_data[0]);
                    foreach ($report_data as $index => $row): 
                ?>
                <div class="bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow">
                    <div class="mb-3 pb-2 border-b border-gray-200">
                        <span class="text-xs font-semibold text-blue-600">Record #<?php echo $index + 1; ?></span>
                    </div>
                    
                    <div class="space-y-2">
                        <?php foreach ($row as $key => $value): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500 font-medium"><?php echo ucwords(str_replace('_', ' ', $key)); ?>:</span>
                            <span class="text-gray-800 text-right ml-2 truncate max-w-[60%]"><?php echo htmlspecialchars($value ?? '-'); ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>

            <!-- List View (Table) -->
            <div id="listView" class="bg-white shadow-md rounded-xl overflow-hidden hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <?php if (!empty($report_data)): 
                                    $headers = array_keys($report_data[0]);
                                    foreach ($headers as $header): ?>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase"><?php echo ucwords(str_replace('_', ' ', $header)); ?></th>
                                <?php endforeach; endif; ?>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($report_data as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <?php foreach ($row as $value): ?>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-900"><?php echo htmlspecialchars($value ?? '-'); ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php else: ?>
            <div class="bg-white shadow-md rounded-xl p-8 text-center">
                <i class="fas fa-chart-bar text-gray-400 text-5xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-800 mb-2">Generate a Report</h3>
                <p class="text-gray-600">Select a report type and date range above to generate and preview your report.</p>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script>
        function updateFilters() {
            const reportType = document.getElementById('report_type').value;
            const deptFilter = document.getElementById('department_filter');
            const branchFilter = document.getElementById('branch_filter');
            const assetCatFilter = document.getElementById('asset_category_filter');
            const stockCatFilter = document.getElementById('stock_category_filter');
            
            // Hide all filters first
            deptFilter.classList.add('hidden');
            branchFilter.classList.add('hidden');
            assetCatFilter.classList.add('hidden');
            stockCatFilter.classList.add('hidden');
            
            // Show relevant filters based on report type
            if (['employee_list', 'employee_movements', 'resignations', 'attendance_summary', 'leave_requests', 'asset_assignments'].includes(reportType)) {
                deptFilter.classList.remove('hidden');
            }
            
            if (['employee_list', 'asset_inventory'].includes(reportType)) {
                branchFilter.classList.remove('hidden');
            }
            
            if (['asset_inventory', 'asset_assignments'].includes(reportType)) {
                assetCatFilter.classList.remove('hidden');
            }
            
            if (['stock_levels', 'stock_transactions'].includes(reportType)) {
                stockCatFilter.classList.remove('hidden');
            }
        }

        function exportToExcel() {
            const reportData = <?php echo $report_data ? json_encode($report_data) : 'null'; ?>;
            const reportType = '<?php echo $report_type; ?>';
            const reportTitle = '<?php echo $report_title; ?>';
            
            if (!reportData) {
                alert('Please generate a report first');
                return;
            }
            
            const encodedData = btoa(JSON.stringify(reportData));
            const url = `reports.php?export=excel&data=${encodedData}&report_type=${reportType}&report_title=${encodeURIComponent(reportTitle)}`;
            window.location.href = url;
        }

        function exportToPDF() {
            const reportData = <?php echo $report_data ? json_encode($report_data) : 'null'; ?>;
            const reportType = '<?php echo $report_type; ?>';
            const reportTitle = '<?php echo $report_title; ?>';
            
            if (!reportData) {
                alert('Please generate a report first');
                return;
            }
            
            const encodedData = btoa(JSON.stringify(reportData));
            const url = `reports.php?export=pdf&data=${encodedData}&report_type=${reportType}&report_title=${encodeURIComponent(reportTitle)}`;
            window.open(url, '_blank');
        }

        // View Switching (same as stock items page)
        function switchView(view) {
            const cardsView = document.getElementById('cardsView');
            const listView = document.getElementById('listView');
            const cardsBtn = document.getElementById('cardsViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            
            if (view === 'cards') {
                cardsView.classList.remove('hidden');
                listView.classList.add('hidden');
                cardsBtn.classList.add('bg-white', 'shadow');
                listBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('reportViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('reportViewPreference', 'list');
            }
        }

        // Initialize view based on screen size and saved preference
        function initializeView() {
            const savedView = localStorage.getItem('reportViewPreference');
            const isMobile = window.innerWidth < 640;
            
            // Default to cards on mobile, or use saved preference on desktop
            if (isMobile) {
                switchView('cards');
            } else if (savedView) {
                switchView(savedView);
            } else {
                switchView('cards'); // Default to cards
            }
        }

        // Set default dates to current month
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            const lastDay = new Date(today.getFullYear(), today.getMonth() + 1, 0);
            
            const startDateInput = document.querySelector('input[name="start_date"]');
            const endDateInput = document.querySelector('input[name="end_date"]');
            
            if (startDateInput && !startDateInput.value) {
                startDateInput.value = firstDay.toISOString().split('T')[0];
            }
            if (endDateInput && !endDateInput.value) {
                endDateInput.value = lastDay.toISOString().split('T')[0];
            }
            
            // Initialize view if report data exists
            const cardsView = document.getElementById('cardsView');
            if (cardsView) {
                initializeView();
            }
        });

        // Re-initialize on window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('reportViewPreference');
                const cardsView = document.getElementById('cardsView');
                
                // On mobile, always show cards unless user explicitly changed it
                if (isMobile && !currentView && cardsView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>
