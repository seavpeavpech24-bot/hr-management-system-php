<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_roster':
                $employee_id = (int)$_POST['employee_id'];
                $date = $_POST['date'];
                $shift_type = sanitize($_POST['shift_type']);
                $shift_start = $_POST['shift_start'] ?? null;
                $shift_end = $_POST['shift_end'] ?? null;
                $location = sanitize($_POST['location'] ?? '');
                $notes = sanitize($_POST['notes'] ?? '');
                
                try {
                    // Check if roster exists
                    $db->query("SELECT id FROM roster WHERE employee_id = :employee_id AND date = :date");
                    $db->bind(':employee_id', $employee_id);
                    $db->bind(':date', $date);
                    $existing = $db->single();
                    
                    if ($existing) {
                        // Update
                        $db->query("UPDATE roster SET shift_type = :shift_type, shift_start = :shift_start, 
                                   shift_end = :shift_end, location = :location, notes = :notes 
                                   WHERE id = :id");
                        $db->bind(':shift_type', $shift_type);
                        $db->bind(':shift_start', $shift_start);
                        $db->bind(':shift_end', $shift_end);
                        $db->bind(':location', $location);
                        $db->bind(':notes', $notes);
                        $db->bind(':id', $existing['id']);
                        $db->execute();
                    } else {
                        // Insert
                        $db->query("INSERT INTO roster (employee_id, date, shift_type, shift_start, shift_end, location, notes, created_by) 
                                   VALUES (:employee_id, :date, :shift_type, :shift_start, :shift_end, :location, :notes, :created_by)");
                        $db->bind(':employee_id', $employee_id);
                        $db->bind(':date', $date);
                        $db->bind(':shift_type', $shift_type);
                        $db->bind(':shift_start', $shift_start);
                        $db->bind(':shift_end', $shift_end);
                        $db->bind(':location', $location);
                        $db->bind(':notes', $notes);
                        $db->bind(':created_by', $current_user['id']);
                        $db->execute();
                    }
                    
                    logAudit($db, $current_user['id'], 'Update', 'Roster', "Updated roster for employee ID: $employee_id on $date");
                    
                    // Return JSON for AJAX
                    if (isset($_POST['ajax'])) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => true]);
                        exit();
                    }
                    
                    setFlashMessage('success', 'Roster updated successfully!');
                } catch (Exception $e) {
                    if (isset($_POST['ajax'])) {
                        header('Content-Type: application/json');
                        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                        exit();
                    }
                    setFlashMessage('error', 'Error updating roster: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: roster.php');
        exit();
    }
}

// Get current month and year
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$department_filter = isset($_GET['department']) ? (int)$_GET['department'] : 0;

// Get days in month
$days_in_month = cal_days_in_month(CAL_GREGORIAN, $current_month, $current_year);

// Get all active employees
$where_dept = $department_filter > 0 ? "AND e.department_id = :dept_filter" : "";

$db->query("SELECT e.id, CONCAT(e.first_name_en, ' ', e.last_name_en) as name, e.employee_code, e.shift_type, d.name as department_name
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            WHERE e.status = 'Active' $where_dept
            ORDER BY e.first_name_en, e.last_name_en");

if ($department_filter > 0) {
    $db->bind(':dept_filter', $department_filter);
}

$employees = $db->resultset();

// Get roster data for the month with attendance details
$db->query("SELECT r.employee_id, r.date, r.shift_type, r.shift_start, r.shift_end, r.location, r.notes,
            a.check_in, a.check_out, a.work_hours, a.overtime_hours
            FROM roster r
            LEFT JOIN attendance a ON r.employee_id = a.employee_id AND r.date = a.date
            WHERE YEAR(r.date) = :year AND MONTH(r.date) = :month");
$db->bind(':year', $current_year);
$db->bind(':month', $current_month);
$roster_records = $db->resultset();

// Organize roster by employee and day
$roster_data = [];
foreach ($roster_records as $record) {
    $day = (int)date('j', strtotime($record['date']));
    $roster_data[$record['employee_id']][$day] = $record;
}

// Get departments for filter
$db->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");
$departments = $db->resultset();

// Function to get short code
function getShortCode($type) {
    $codes = [
        'Absent' => 'A',
        'Late' => 'L',
        'Half Day' => 'HD',
        'On Leave' => 'OL',
        'Holiday' => 'H',
        'Annual Leave' => 'AL',
        'Sick Leave' => 'SL',
        'Off' => 'OFF',
        'Morning' => 'M',
        'Evening' => 'E',
        'Night' => 'N',
        'Flexible' => 'F',
        'Split' => 'SP'
    ];
    return $codes[$type] ?? 'M';
}

// Function to get color class
function getColorClass($type) {
    $colors = [
        'Absent' => 'bg-red-500',
        'Late' => 'bg-yellow-500',
        'Half Day' => 'bg-orange-500',
        'On Leave' => 'bg-blue-500',
        'Holiday' => 'bg-indigo-500',
        'Annual Leave' => 'bg-teal-500',
        'Sick Leave' => 'bg-purple-500',
        'Off' => 'bg-gray-500',
        'Morning' => 'bg-green-500',
        'Evening' => 'bg-green-500',
        'Night' => 'bg-green-500',
        'Flexible' => 'bg-green-500',
        'Split' => 'bg-green-500'
    ];
    return $colors[$type] ?? 'bg-green-500';
}

// Aliases for mobile view
function getShiftAbbreviation($type) {
    return getShortCode($type);
}

function getShiftColor($type) {
    return getColorClass($type);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monthly Roster - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .animate-slide-in { animation: slideIn 0.3s ease-out; }
        #toast-success, #toast-error { transition: all 0.3s ease-out; }
        .roster-cell { min-width: 40px; max-width: 40px; }
        .roster-select {
            appearance: none;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6">
            <!-- Toast Notifications -->
            <?php if (hasFlashMessage('success')): ?>
            <div id="toast-success" class="fixed top-20 right-2 sm:right-4 left-2 sm:left-auto z-50 flex items-center p-3 sm:p-4 text-green-800 bg-green-100 border border-green-400 rounded-lg shadow-lg animate-slide-in max-w-md">
                <i class="fas fa-check-circle mr-2 sm:mr-3 text-lg flex-shrink-0"></i>
                <span class="font-medium text-sm sm:text-base"><?php echo getFlashMessage('success'); ?></span>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div id="toast-error" class="fixed top-20 right-2 sm:right-4 left-2 sm:left-auto z-50 flex items-center p-3 sm:p-4 text-red-800 bg-red-100 border border-red-400 rounded-lg shadow-lg animate-slide-in max-w-md">
                <i class="fas fa-exclamation-circle mr-2 sm:mr-3 text-lg flex-shrink-0"></i>
                <span class="font-medium text-sm sm:text-base"><?php echo getFlashMessage('error'); ?></span>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800">📅 Monthly Roster</h2>
                    <p class="text-sm text-gray-600">Click on any cell to set employee shifts</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button onclick="exportRoster()" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm flex items-center gap-2">
                        <i class="fas fa-file-excel"></i>
                        <span>Export Excel</span>
                    </button>
                    <select onchange="filterByDepartment(this.value)" class="border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>" <?php echo $department_filter == $dept['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select onchange="changeMonth(this.value)" class="border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?php echo $m; ?>" <?php echo $current_month == $m ? 'selected' : ''; ?>>
                            <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                    
                    <select onchange="changeYear(this.value)" class="border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                        <?php for ($y = date('Y') - 1; $y <= date('Y') + 2; $y++): ?>
                        <option value="<?php echo $y; ?>" <?php echo $current_year == $y ? 'selected' : ''; ?>>
                            <?php echo $y; ?>
                        </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <!-- Legend -->
            <div class="bg-white rounded-lg p-4 mb-4 shadow-sm">
                <h3 class="font-semibold text-gray-800 mb-3 text-sm">Legend</h3>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 text-xs">
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-red-500 rounded flex items-center justify-center text-white font-bold text-xs">A</span>
                        <span>Absent</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-yellow-500 rounded flex items-center justify-center text-white font-bold text-xs">L</span>
                        <span>Late</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-orange-500 rounded flex items-center justify-center text-white font-bold text-xs">HD</span>
                        <span>Half Day</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-blue-500 rounded flex items-center justify-center text-white font-bold text-xs">OL</span>
                        <span>On Leave</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-indigo-500 rounded flex items-center justify-center text-white font-bold text-xs">H</span>
                        <span>Holiday</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-teal-500 rounded flex items-center justify-center text-white font-bold text-xs">AL</span>
                        <span>Annual Leave</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-purple-500 rounded flex items-center justify-center text-white font-bold text-xs">SL</span>
                        <span>Sick Leave</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-gray-500 rounded flex items-center justify-center text-white font-bold text-xs">OFF</span>
                        <span>Off</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-green-500 rounded flex items-center justify-center text-white font-bold text-xs">M</span>
                        <span>Morning</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-green-500 rounded flex items-center justify-center text-white font-bold text-xs">E</span>
                        <span>Evening</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-green-500 rounded flex items-center justify-center text-white font-bold text-xs">N</span>
                        <span>Night</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-green-500 rounded flex items-center justify-center text-white font-bold text-xs">F</span>
                        <span>Flexible</span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-7 h-7 bg-green-500 rounded flex items-center justify-center text-white font-bold text-xs">SP</span>
                        <span>Split</span>
                    </div>
                </div>
            </div>

            <!-- Roster Table -->
            <div class="bg-white shadow-md rounded-xl overflow-hidden">
                <!-- Mobile Card View -->
                <div class="block lg:hidden p-3 sm:p-4 space-y-3">
                    <?php if (empty($employees)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-calendar-alt text-3xl mb-2"></i>
                        <p>No employees found</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($employees as $emp): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($emp['name']); ?></h4>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($emp['employee_code']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($emp['department_name'] ?? '-'); ?></p>
                            </div>
                            <span class="px-2 py-1 text-xs font-medium bg-blue-100 text-blue-800 rounded-full">
                                <?php echo $emp['shift_type'] ?? 'Morning'; ?>
                            </span>
                        </div>
                        
                        <!-- Week View for Mobile -->
                        <div class="space-y-2">
                            <?php
                            $weeks = ceil($days_in_month / 7);
                            for ($week = 0; $week < $weeks; $week++):
                                $start_day = ($week * 7) + 1;
                                $end_day = min(($week + 1) * 7, $days_in_month);
                            ?>
                            <div class="border-t pt-2">
                                <div class="text-xs font-medium text-gray-600 mb-1">
                                    Week <?php echo $week + 1; ?> (<?php echo $start_day; ?>-<?php echo $end_day; ?>)
                                </div>
                                <div class="grid grid-cols-7 gap-1">
                                    <?php for ($day = $start_day; $day <= $end_day; $day++): ?>
                                    <?php
                                    $date_str = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                                    $default_shift = $emp['shift_type'] ?? 'Morning';
                                    $shift = isset($roster_data[$emp['id']][$day]) ? $roster_data[$emp['id']][$day]['shift_type'] : $default_shift;
                                    $shift_abbr = getShiftAbbreviation($shift);
                                    $shift_color = getShiftColor($shift);
                                    $select_id = 'mobile-select-' . $emp['id'] . '-' . $day;
                                    ?>
                                    <div class="relative h-12">
                                        <!-- Hidden select for functionality -->
                                        <select id="<?php echo $select_id; ?>" 
                                                onchange="updateRoster(<?php echo $emp['id']; ?>, '<?php echo $date_str; ?>', this.value)" 
                                                class="absolute inset-0 opacity-0 w-full h-full cursor-pointer z-10"
                                                title="<?php echo $shift; ?>">
                                            <option value="Morning" <?php echo $shift === 'Morning' ? 'selected' : ''; ?>>Morning</option>
                                            <option value="Evening" <?php echo $shift === 'Evening' ? 'selected' : ''; ?>>Evening</option>
                                            <option value="Night" <?php echo $shift === 'Night' ? 'selected' : ''; ?>>Night</option>
                                            <option value="Flexible" <?php echo $shift === 'Flexible' ? 'selected' : ''; ?>>Flexible</option>
                                            <option value="Split" <?php echo $shift === 'Split' ? 'selected' : ''; ?>>Split</option>
                                            <option value="Absent" <?php echo $shift === 'Absent' ? 'selected' : ''; ?>>Absent</option>
                                            <option value="Late" <?php echo $shift === 'Late' ? 'selected' : ''; ?>>Late</option>
                                            <option value="Half Day" <?php echo $shift === 'Half Day' ? 'selected' : ''; ?>>Half Day</option>
                                            <option value="On Leave" <?php echo $shift === 'On Leave' ? 'selected' : ''; ?>>On Leave</option>
                                            <option value="Holiday" <?php echo $shift === 'Holiday' ? 'selected' : ''; ?>>Holiday</option>
                                            <option value="Annual Leave" <?php echo $shift === 'Annual Leave' ? 'selected' : ''; ?>>Annual Leave</option>
                                            <option value="Sick Leave" <?php echo $shift === 'Sick Leave' ? 'selected' : ''; ?>>Sick Leave</option>
                                            <option value="Off" <?php echo $shift === 'Off' ? 'selected' : ''; ?>>Off</option>
                                        </select>
                                        <!-- Visible button UI -->
                                        <div class="absolute inset-0 <?php echo $shift_color; ?> text-white rounded text-xs font-bold flex flex-col items-center justify-center pointer-events-none">
                                            <div><?php echo $day; ?></div>
                                            <div class="text-[10px]"><?php echo $shift_abbr; ?></div>
                                        </div>
                                    </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            <?php endfor; ?>
                        </div>
                        
                        <!-- Summary -->
                        <div class="mt-3 pt-3 border-t grid grid-cols-4 gap-2 text-xs">
                            <?php
                            $totals = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'On Leave' => 0];
                            $default_shift = $emp['shift_type'] ?? 'Morning';
                            for ($day = 1; $day <= $days_in_month; $day++) {
                                $shift = isset($roster_data[$emp['id']][$day]) ? $roster_data[$emp['id']][$day]['shift_type'] : $default_shift;
                                if (in_array($shift, ['Morning', 'Evening', 'Night', 'Flexible', 'Split'])) {
                                    $totals['Present']++;
                                } elseif ($shift === 'Absent') {
                                    $totals['Absent']++;
                                } elseif ($shift === 'Late') {
                                    $totals['Late']++;
                                } elseif (in_array($shift, ['On Leave', 'Annual Leave', 'Sick Leave'])) {
                                    $totals['On Leave']++;
                                }
                            }
                            ?>
                            <div class="text-center">
                                <div class="font-bold text-green-600"><?php echo $totals['Present']; ?></div>
                                <div class="text-gray-500">Present</div>
                            </div>
                            <div class="text-center">
                                <div class="font-bold text-red-600"><?php echo $totals['Absent']; ?></div>
                                <div class="text-gray-500">Absent</div>
                            </div>
                            <div class="text-center">
                                <div class="font-bold text-yellow-600"><?php echo $totals['Late']; ?></div>
                                <div class="text-gray-500">Late</div>
                            </div>
                            <div class="text-center">
                                <div class="font-bold text-blue-600"><?php echo $totals['On Leave']; ?></div>
                                <div class="text-gray-500">Leave</div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Desktop Table View -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="min-w-full text-sm border border-gray-300">
                        <thead class="bg-gray-200 text-gray-700 text-center">
                            <tr>
                                <th class="p-2 border sticky left-0 bg-gray-200 z-10">No</th>
                                <th class="p-2 border sticky left-12 bg-gray-200 z-10" style="min-width: 150px;">Name</th>
                                <?php for ($day = 1; $day <= $days_in_month; $day++): ?>
                                <?php
                                $date_str = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                                $day_name = date('D', strtotime($date_str)); // Mon, Tue, Wed, etc.
                                ?>
                                <th class="p-1 border roster-cell">
                                    <div class="text-xs font-bold"><?php echo str_pad($day, 2, '0', STR_PAD_LEFT); ?></div>
                                    <div class="text-xs text-gray-600"><?php echo $day_name; ?></div>
                                </th>
                                <?php endfor; ?>
                                <th class="p-2 border text-xs">P</th>
                                <th class="p-2 border text-xs">A</th>
                                <th class="p-2 border text-xs">L</th>
                                <th class="p-2 border text-xs">HD</th>
                                <th class="p-2 border text-xs">OL</th>
                                <th class="p-2 border text-xs">H</th>
                                <th class="p-2 border text-xs">AL</th>
                                <th class="p-2 border text-xs">SL</th>
                                <th class="p-2 border text-xs">OFF</th>
                            </tr>
                        </thead>
                        <tbody class="text-center">
                            <?php if (empty($employees)): ?>
                            <tr>
                                <td colspan="<?php echo $days_in_month + 6; ?>" class="border p-8 text-gray-500">
                                    No employees found
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $row_num = 1; ?>
                            <?php foreach ($employees as $emp): ?>
                            <?php
                            // Calculate totals with mapping
                            $totals = ['Present' => 0, 'Absent' => 0, 'Late' => 0, 'Half Day' => 0, 'On Leave' => 0, 'Holiday' => 0, 'Annual Leave' => 0, 'Sick Leave' => 0, 'Off' => 0];
                            $default_shift = $emp['shift_type'] ?? 'Morning';
                            for ($day = 1; $day <= $days_in_month; $day++) {
                                $shift = isset($roster_data[$emp['id']][$day]) ? $roster_data[$emp['id']][$day]['shift_type'] : $default_shift;
                                // All shift types (Morning, Evening, Night, Flexible, Split) count as Present
                                if (in_array($shift, ['Morning', 'Evening', 'Night', 'Flexible', 'Split'])) {
                                    $totals['Present']++;
                                } elseif (isset($totals[$shift])) {
                                    $totals[$shift]++;
                                }
                            }
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="border p-2 sticky left-0 bg-white"><?php echo str_pad($row_num, 2, '0', STR_PAD_LEFT); ?></td>
                                <td class="border p-2 font-medium text-left sticky left-12 bg-white">
                                    <div class="text-sm"><?php echo htmlspecialchars($emp['name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($emp['employee_code']); ?></div>
                                </td>
                                
                                <?php for ($day = 1; $day <= $days_in_month; $day++): ?>
                                <?php
                                // Use employee's default shift_type if no roster entry exists
                                $default_shift = $emp['shift_type'] ?? 'Morning';
                                $shift = isset($roster_data[$emp['id']][$day]) ? $roster_data[$emp['id']][$day]['shift_type'] : $default_shift;
                                $date = sprintf('%04d-%02d-%02d', $current_year, $current_month, $day);
                                $bg_class = getColorClass($shift);
                                $short_code = getShortCode($shift);
                                
                                // Build tooltip with attendance details
                                $tooltip = htmlspecialchars($emp['name']) . ' - ' . date('D, M d', strtotime($date)) . ' - ' . $shift;
                                if (isset($roster_data[$emp['id']][$day])) {
                                    $roster_entry = $roster_data[$emp['id']][$day];
                                    if ($roster_entry['check_in']) {
                                        $tooltip .= "\nCheck-in: " . date('h:i A', strtotime($roster_entry['check_in']));
                                    }
                                    if ($roster_entry['check_out']) {
                                        $tooltip .= "\nCheck-out: " . date('h:i A', strtotime($roster_entry['check_out']));
                                    }
                                    if ($roster_entry['work_hours']) {
                                        $tooltip .= "\nWork Hours: " . $roster_entry['work_hours'] . 'h';
                                    }
                                    if ($roster_entry['overtime_hours'] && $roster_entry['overtime_hours'] > 0) {
                                        $tooltip .= "\nOvertime: " . $roster_entry['overtime_hours'] . 'h';
                                    }
                                    if ($roster_entry['notes']) {
                                        $tooltip .= "\nNotes: " . htmlspecialchars($roster_entry['notes']);
                                    }
                                }
                                ?>
                                <td class="border p-0 roster-cell">
                                    <select onchange="updateRoster(<?php echo $emp['id']; ?>, '<?php echo $date; ?>', this.value)" 
                                            class="roster-select <?php echo $bg_class; ?> text-white border-0 w-full h-full p-1 text-center"
                                            title="<?php echo $tooltip; ?>">
                                        <option value="Morning" <?php echo $shift === 'Morning' ? 'selected' : ''; ?>>M</option>
                                        <option value="Evening" <?php echo $shift === 'Evening' ? 'selected' : ''; ?>>E</option>
                                        <option value="Night" <?php echo $shift === 'Night' ? 'selected' : ''; ?>>N</option>
                                        <option value="Flexible" <?php echo $shift === 'Flexible' ? 'selected' : ''; ?>>F</option>
                                        <option value="Split" <?php echo $shift === 'Split' ? 'selected' : ''; ?>>SP</option>
                                        <option value="Absent" <?php echo $shift === 'Absent' ? 'selected' : ''; ?>>A</option>
                                        <option value="Late" <?php echo $shift === 'Late' ? 'selected' : ''; ?>>L</option>
                                        <option value="Half Day" <?php echo $shift === 'Half Day' ? 'selected' : ''; ?>>HD</option>
                                        <option value="On Leave" <?php echo $shift === 'On Leave' ? 'selected' : ''; ?>>OL</option>
                                        <option value="Holiday" <?php echo $shift === 'Holiday' ? 'selected' : ''; ?>>H</option>
                                        <option value="Annual Leave" <?php echo $shift === 'Annual Leave' ? 'selected' : ''; ?>>AL</option>
                                        <option value="Sick Leave" <?php echo $shift === 'Sick Leave' ? 'selected' : ''; ?>>SL</option>
                                        <option value="Off" <?php echo $shift === 'Off' ? 'selected' : ''; ?>>OFF</option>
                                    </select>
                                </td>
                                <?php endfor; ?>
                                
                                <td class="border font-semibold p-1 text-green-600 text-xs"><?php echo $totals['Present']; ?></td>
                                <td class="border font-semibold p-1 text-red-600 text-xs"><?php echo $totals['Absent']; ?></td>
                                <td class="border font-semibold p-1 text-yellow-600 text-xs"><?php echo $totals['Late']; ?></td>
                                <td class="border font-semibold p-1 text-orange-600 text-xs"><?php echo $totals['Half Day']; ?></td>
                                <td class="border font-semibold p-1 text-blue-600 text-xs"><?php echo $totals['On Leave']; ?></td>
                                <td class="border font-semibold p-1 text-indigo-600 text-xs"><?php echo $totals['Holiday']; ?></td>
                                <td class="border font-semibold p-1 text-teal-600 text-xs"><?php echo $totals['Annual Leave']; ?></td>
                                <td class="border font-semibold p-1 text-purple-600 text-xs"><?php echo $totals['Sick Leave']; ?></td>
                                <td class="border font-semibold p-1 text-gray-600 text-xs"><?php echo $totals['Off']; ?></td>
                            </tr>
                            <?php $row_num++; ?>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Auto-dismiss toasts
        document.addEventListener('DOMContentLoaded', function() {
            const toastSuccess = document.getElementById('toast-success');
            const toastError = document.getElementById('toast-error');
            
            if (toastSuccess) {
                setTimeout(() => {
                    toastSuccess.style.opacity = '0';
                    toastSuccess.style.transform = 'translateX(100%)';
                    setTimeout(() => toastSuccess.remove(), 300);
                }, 2000);
            }
            
            if (toastError) {
                setTimeout(() => {
                    toastError.style.opacity = '0';
                    toastError.style.transform = 'translateX(100%)';
                    setTimeout(() => toastError.remove(), 300);
                }, 2000);
            }
        });

        function updateRoster(employeeId, date, shiftType) {
            const selectElement = event.target;
            updateSelectColor(selectElement, shiftType);
            
            const formData = new FormData();
            formData.append('action', 'update_roster');
            formData.append('employee_id', employeeId);
            formData.append('date', date);
            formData.append('shift_type', shiftType);
            formData.append('ajax', '1');

            fetch('roster.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Roster updated successfully', 'success');
                    // Reload to update totals
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showToast(data.message || 'Error updating roster', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showToast('Error updating roster', 'error');
            });
        }

        function updateSelectColor(selectElement, shift) {
            selectElement.classList.remove('bg-green-500', 'bg-red-500', 'bg-yellow-500', 'bg-orange-500', 
                                          'bg-blue-500', 'bg-indigo-500', 'bg-teal-500', 'bg-purple-500', 'bg-gray-500');
            
            const colorMap = {
                'Absent': 'bg-red-500',
                'Late': 'bg-yellow-500',
                'Half Day': 'bg-orange-500',
                'On Leave': 'bg-blue-500',
                'Holiday': 'bg-indigo-500',
                'Annual Leave': 'bg-teal-500',
                'Sick Leave': 'bg-purple-500',
                'Off': 'bg-gray-500',
                'Morning': 'bg-green-500',
                'Evening': 'bg-green-500',
                'Night': 'bg-green-500',
                'Flexible': 'bg-green-500',
                'Split': 'bg-green-500'
            };
            
            selectElement.classList.add(colorMap[shift] || 'bg-green-500');
        }

        function showToast(message, type) {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 px-4 py-2 rounded-lg text-white font-medium transition-all duration-300 transform translate-x-full ${
                type === 'success' ? 'bg-green-600' : 'bg-red-600'
            }`;
            toast.textContent = message;
            
            document.body.appendChild(toast);
            setTimeout(() => toast.classList.remove('translate-x-full'), 100);
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => document.body.contains(toast) && document.body.removeChild(toast), 300);
            }, 3000);
        }

        function filterByDepartment(deptId) {
            window.location.href = `roster.php?department=${deptId}&month=<?php echo $current_month; ?>&year=<?php echo $current_year; ?>`;
        }

        function changeMonth(month) {
            window.location.href = `roster.php?department=<?php echo $department_filter; ?>&month=${month}&year=<?php echo $current_year; ?>`;
        }

        function changeYear(year) {
            window.location.href = `roster.php?department=<?php echo $department_filter; ?>&month=<?php echo $current_month; ?>&year=${year}`;
        }
        
        function exportRoster() {
            const department = <?php echo $department_filter; ?>;
            const month = <?php echo $current_month; ?>;
            const year = <?php echo $current_year; ?>;
            
            // Open export in new window
            window.open(`export_roster.php?department=${department}&month=${month}&year=${year}`, '_blank');
        }
    </script>
</body>
</html>
