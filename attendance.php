<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'mark_attendance':
                $employee_id = (int)$_POST['employee_id'];
                $date = $_POST['date'];
                $check_in = !empty($_POST['check_in']) ? $_POST['check_in'] : null;
                $check_out = !empty($_POST['check_out']) ? $_POST['check_out'] : null;
                $status = $_POST['status'];
                $notes = sanitize($_POST['notes']);
                
                // Get employee's standard work hours
                $db->query("SELECT work_start_time, work_end_time FROM employees WHERE id = :employee_id");
                $db->bind(':employee_id', $employee_id);
                $emp_work_hours = $db->single();
                
                // Calculate standard work hours for this employee
                $standard_hours = 8.0; // Default
                if ($emp_work_hours && $emp_work_hours['work_start_time'] && $emp_work_hours['work_end_time']) {
                    // Use DateTime for accurate time calculation
                    $start = new DateTime($emp_work_hours['work_start_time']);
                    $end = new DateTime($emp_work_hours['work_end_time']);
                    $interval = $start->diff($end);
                    // Round to 2 decimal places for consistency
                    $standard_hours = round($interval->h + ($interval->i / 60), 2);
                }
                
                // Calculate work hours and overtime based on employee's standard hours
                $work_hours = null;
                $overtime_hours = null;
                if ($check_in && $check_out) {
                    // Use DateTime for accurate time calculation
                    $check_in_dt = new DateTime($check_in);
                    $check_out_dt = new DateTime($check_out);
                    $work_interval = $check_in_dt->diff($check_out_dt);
                    $work_hours = round($work_interval->h + ($work_interval->i / 60), 2);
                    
                    // Calculate overtime based on employee's standard work hours
                    // Only count as overtime if worked more than standard hours
                    // Use a small epsilon for floating point comparison
                    if ($work_hours > ($standard_hours + 0.01)) {
                        $overtime_hours = round($work_hours - $standard_hours, 2);
                    } else {
                        $overtime_hours = 0;
                    }
                }
                
                if ($employee_id <= 0 || empty($date) || empty($status)) {
                    setFlashMessage('error', 'Please fill in all required fields');
                    break;
                }
                
                try {
                    // Check if attendance already exists for this date
                    $db->query("SELECT id FROM attendance WHERE employee_id = :employee_id AND date = :date");
                    $db->bind(':employee_id', $employee_id);
                    $db->bind(':date', $date);
                    $existing = $db->single();
                    
                    if ($existing) {
                        // Update existing attendance
                        $db->query("UPDATE attendance SET check_in = :check_in, check_out = :check_out, status = :status, 
                                   work_hours = :work_hours, overtime_hours = :overtime_hours, notes = :notes WHERE id = :id");
                        $db->bind(':check_in', $check_in);
                        $db->bind(':check_out', $check_out);
                        $db->bind(':status', $status);
                        $db->bind(':work_hours', $work_hours);
                        $db->bind(':overtime_hours', $overtime_hours);
                        $db->bind(':notes', $notes);
                        $db->bind(':id', $existing['id']);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Update', 'Attendance', "Updated attendance for employee ID: $employee_id on $date to $status");
                        setFlashMessage('success', 'Attendance updated successfully!');
                    } else {
                        // Create new attendance record
                        $db->query("INSERT INTO attendance (employee_id, date, check_in, check_out, status, work_hours, overtime_hours, notes) 
                                   VALUES (:employee_id, :date, :check_in, :check_out, :status, :work_hours, :overtime_hours, :notes)");
                        $db->bind(':employee_id', $employee_id);
                        $db->bind(':date', $date);
                        $db->bind(':check_in', $check_in);
                        $db->bind(':check_out', $check_out);
                        $db->bind(':status', $status);
                        $db->bind(':work_hours', $work_hours);
                        $db->bind(':overtime_hours', $overtime_hours);
                        $db->bind(':notes', $notes);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Create', 'Attendance', "Marked attendance for employee ID: $employee_id on $date as $status");
                        setFlashMessage('success', 'Attendance marked successfully!');
                    }
                    
                    // Sync with roster table
                    // Get employee's shift_type
                    $db->query("SELECT shift_type FROM employees WHERE id = :employee_id");
                    $db->bind(':employee_id', $employee_id);
                    $emp_data = $db->single();
                    $employee_shift_type = $emp_data['shift_type'] ?? 'Morning';
                    
                    // Determine roster shift_type based on attendance status
                    // If Present -> use employee's shift_type (Morning/Evening/Night/Flexible/Split)
                    // Otherwise use the attendance status (Late/Absent/On Leave/etc.)
                    $roster_shift_type = $status;
                    if ($status === 'Present') {
                        $roster_shift_type = $employee_shift_type;
                    }
                    
                    // Calculate late minutes for notes
                    $roster_notes = $notes;
                    if ($status === 'Late' && $check_in && $emp_work_hours && $emp_work_hours['work_start_time']) {
                        $check_in_time = strtotime($check_in);
                        $work_start = strtotime($emp_work_hours['work_start_time']);
                        if ($check_in_time > $work_start) {
                            $late_minutes = round(($check_in_time - $work_start) / 60);
                            $late_info = "Late by $late_minutes minutes. ";
                            $roster_notes = $late_info . $roster_notes;
                        }
                    }
                    
                    // Check if roster entry exists
                    $db->query("SELECT id FROM roster WHERE employee_id = :employee_id AND date = :date");
                    $db->bind(':employee_id', $employee_id);
                    $db->bind(':date', $date);
                    $roster_existing = $db->single();
                    
                    if ($roster_existing) {
                        // Update roster
                        $db->query("UPDATE roster SET shift_type = :shift_type, notes = :notes WHERE id = :id");
                        $db->bind(':shift_type', $roster_shift_type);
                        $db->bind(':notes', $roster_notes);
                        $db->bind(':id', $roster_existing['id']);
                        $db->execute();
                    } else {
                        // Insert into roster
                        $db->query("INSERT INTO roster (employee_id, date, shift_type, shift_start, shift_end, notes, created_by) 
                                   VALUES (:employee_id, :date, :shift_type, :shift_start, :shift_end, :notes, :created_by)");
                        $db->bind(':employee_id', $employee_id);
                        $db->bind(':date', $date);
                        $db->bind(':shift_type', $roster_shift_type);
                        $db->bind(':shift_start', $emp_work_hours['work_start_time'] ?? '09:00:00');
                        $db->bind(':shift_end', $emp_work_hours['work_end_time'] ?? '17:00:00');
                        $db->bind(':notes', $roster_notes);
                        $db->bind(':created_by', $current_user['id']);
                        $db->execute();
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error marking attendance: ' . $e->getMessage());
                }
                break;
                

            case 'bulk_attendance':
                $date = $_POST['date'];
                $department_id = (int)$_POST['department_id'];
                $default_status = $_POST['default_status'];
                
                if (empty($date) || $department_id <= 0) {
                    setFlashMessage('error', 'Please select date and department');
                    break;
                }
                
                try {
                    // Get all employees in the department
                    $db->query("SELECT id FROM employees WHERE department_id = :dept_id AND status = 'Active'");
                    $db->bind(':dept_id', $department_id);
                    $employees = $db->resultset();
                    
                    $count = 0;
                    foreach ($employees as $emp) {
                        // Check if attendance already exists
                        $db->query("SELECT id FROM attendance WHERE employee_id = :employee_id AND date = :date");
                        $db->bind(':employee_id', $emp['id']);
                        $db->bind(':date', $date);
                        $existing = $db->single();
                        
                        if (!$existing) {
                            $db->query("INSERT INTO attendance (employee_id, date, status) VALUES (:employee_id, :date, :status)");
                            $db->bind(':employee_id', $emp['id']);
                            $db->bind(':date', $date);
                            $db->bind(':status', $default_status);
                            $db->execute();
                            $count++;
                        }
                    }
                    
                    logAudit($db, $current_user['id'], 'Create', 'Attendance', "Bulk attendance marked for $count employees on $date");
                    setFlashMessage('success', "Bulk attendance marked for $count employees!");
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error marking bulk attendance: ' . $e->getMessage());
                }
                break;
                
            case 'delete_attendance':
                $attendance_id = (int)$_POST['attendance_id'];
                
                try {
                    $db->query("DELETE FROM attendance WHERE id = :id");
                    $db->bind(':id', $attendance_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Delete', 'Attendance', "Deleted attendance record ID: $attendance_id");
                    setFlashMessage('success', 'Attendance record deleted successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting attendance: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: attendance.php');
        exit();
    }
}

// Get current date for default
$current_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$department_filter = isset($_GET['department']) ? (int)$_GET['department'] : 0;

// Get attendance for the selected date
$where_dept = $department_filter > 0 ? "AND e.department_id = :dept_filter" : "";

$db->query("SELECT e.id as employee_id, CONCAT(e.first_name_en, ' ', e.last_name_en) as name, e.employee_code, d.name as department_name,
            e.work_start_time, e.work_end_time,
            a.id as attendance_id, a.check_in, a.check_out, a.status, a.work_hours, a.overtime_hours, a.notes
            FROM employees e 
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = :date
            WHERE e.status = 'Active' $where_dept
            ORDER BY e.first_name_en, e.last_name_en");

$db->bind(':date', $current_date);
if ($department_filter > 0) {
    $db->bind(':dept_filter', $department_filter);
}

$attendance_data = $db->resultset();

// Get departments for filter
$db->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");
$departments = $db->resultset();

// Get attendance statistics for the date
$db->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN a.status = 'Present' THEN 1 ELSE 0 END) as present,
            SUM(CASE WHEN a.status = 'Absent' THEN 1 ELSE 0 END) as absent,
            SUM(CASE WHEN a.status = 'Late' THEN 1 ELSE 0 END) as late,
            SUM(CASE WHEN a.status IN ('On Leave', 'Half Day') THEN 1 ELSE 0 END) as leave_count,
            SUM(CASE WHEN a.status = 'Holiday' THEN 1 ELSE 0 END) as holiday,
            SUM(CASE WHEN a.status IS NULL THEN 1 ELSE 0 END) as unmarked
            FROM employees e 
            LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = :date
            WHERE e.status = 'Active'" . ($department_filter > 0 ? " AND e.department_id = $department_filter" : ""));

$db->bind(':date', $current_date);
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Management - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @media (max-width: 640px) {
            @keyframes slideIn {
                from {
                    transform: translateY(-20px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }
        }
        .animate-slide-in {
            animation: slideIn 0.3s ease-out;
        }
        #toast-success, #toast-error {
            transition: all 0.3s ease-out;
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <!-- Page Content -->
        <main class="container mx-auto p-3 sm:p-4 md:p-6">
            <!-- Toast Notifications -->
            <?php if (hasFlashMessage('success')): ?>
            <div id="toast-success" class="fixed top-20 right-2 sm:right-4 left-2 sm:left-auto z-50 flex items-center p-3 sm:p-4 mb-4 text-green-800 bg-green-100 border border-green-400 rounded-lg shadow-lg animate-slide-in max-w-md">
                <i class="fas fa-check-circle mr-2 sm:mr-3 text-lg sm:text-xl flex-shrink-0"></i>
                <span class="font-medium text-sm sm:text-base"><?php echo getFlashMessage('success'); ?></span>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div id="toast-error" class="fixed top-20 right-2 sm:right-4 left-2 sm:left-auto z-50 flex items-center p-3 sm:p-4 mb-4 text-red-800 bg-red-100 border border-red-400 rounded-lg shadow-lg animate-slide-in max-w-md">
                <i class="fas fa-exclamation-circle mr-2 sm:mr-3 text-lg sm:text-xl flex-shrink-0"></i>
                <span class="font-medium text-sm sm:text-base"><?php echo getFlashMessage('error'); ?></span>
            </div>
            <?php endif; ?>

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Attendance Management</h2>
                    <p class="text-sm sm:text-base text-gray-600">Date: <?php echo formatDate($current_date, 'l, F d, Y'); ?></p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                    <button onclick="openModal('bulk-modal')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center justify-center space-x-2 w-full sm:w-auto">
                        <i class="fas fa-users"></i>
                        <span>Bulk Mark</span>
                    </button>
                    <button onclick="openModal('attendance-modal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center justify-center space-x-2 w-full sm:w-auto">
                        <i class="fas fa-plus"></i>
                        <span>Mark Attendance</span>
                    </button>
                </div>
            </div>


            <!-- Date and Filter Bar -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <form method="GET" class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date</label>
                        <input type="date" name="date" value="<?php echo $current_date; ?>" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                        <select name="department" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>" <?php echo $department_filter == $dept['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($dept['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                            <i class="fas fa-search mr-1"></i>Filter
                        </button>
                    </div>
                </form>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3 sm:gap-4 mb-6">
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Total</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $stats['present']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Present</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-red-600"><?php echo $stats['absent']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Absent</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-yellow-600"><?php echo $stats['late']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Late</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $stats['leave_count']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Leave</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-purple-600"><?php echo $stats['holiday']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Holiday</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-gray-600"><?php echo $stats['unmarked']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Unmarked</div>
                </div>
            </div>

            <!-- Attendance Table -->
            <div class="bg-white shadow-md rounded-xl overflow-hidden">
                <!-- Mobile Card View -->
                <div class="block lg:hidden p-3 sm:p-4 space-y-3">
                    <?php if (empty($attendance_data)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-calendar-check text-3xl mb-2"></i>
                        <p>No employees found</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($attendance_data as $record): ?>
                    <div class="border border-gray-200 rounded-lg p-3">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex-1 min-w-0">
                                <h4 class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($record['name']); ?></h4>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($record['employee_code']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($record['department_name'] ?? '-'); ?></p>
                            </div>
                            <div class="flex-shrink-0 ml-2">
                                <?php if ($record['status']): ?>
                                    <?php echo getStatusBadge($record['status'], 'attendance'); ?>
                                <?php else: ?>
                                    <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">Not Marked</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="text-xs text-gray-600 mb-2">
                            <div class="flex items-center justify-between">
                                <span><i class="fas fa-briefcase mr-1"></i>Shift: <?php echo date('h:i A', strtotime($record['work_start_time'])); ?> - <?php echo date('h:i A', strtotime($record['work_end_time'])); ?></span>
                            </div>
                        </div>
                        <?php if ($record['check_in'] || $record['check_out']): ?>
                        <div class="text-xs text-gray-600 mb-2">
                            <i class="fas fa-clock mr-1"></i>
                            <?php echo $record['check_in'] ? date('h:i A', strtotime($record['check_in'])) : '-'; ?> - 
                            <?php echo $record['check_out'] ? date('h:i A', strtotime($record['check_out'])) : '-'; ?>
                            <?php 
                            // Calculate employee's standard hours using DateTime
                            $emp_standard_hours = 8;
                            if ($record['work_start_time'] && $record['work_end_time']) {
                                try {
                                    $start_dt = new DateTime($record['work_start_time']);
                                    $end_dt = new DateTime($record['work_end_time']);
                                    $interval = $start_dt->diff($end_dt);
                                    $emp_standard_hours = round($interval->h + ($interval->i / 60), 1);
                                } catch (Exception $e) {
                                    $emp_standard_hours = 8;
                                }
                            }
                            ?>
                            <?php if ($record['work_hours']): ?>
                            <span class="ml-2">(<?php echo $record['work_hours']; ?>h / <?php echo $emp_standard_hours; ?>h)</span>
                            <?php if ($record['overtime_hours'] && $record['overtime_hours'] > 0): ?>
                            <span class="ml-2 text-orange-600"><i class="fas fa-clock"></i> +<?php echo $record['overtime_hours']; ?>h OT</span>
                            <?php endif; ?>
                            <?php endif; ?>
                            <?php 
                            // Check if late
                            if ($record['check_in'] && $record['work_start_time']) {
                                $check_in_time = strtotime($record['check_in']);
                                $work_start = strtotime($record['work_start_time']);
                                if ($check_in_time > $work_start) {
                                    $late_minutes = round(($check_in_time - $work_start) / 60);
                                    echo '<span class="ml-2 text-red-600"><i class="fas fa-exclamation-triangle"></i> Late by ' . $late_minutes . ' min</span>';
                                }
                            }
                            ?>
                        </div>
                        <?php endif; ?>
                        <?php if ($record['notes']): ?>
                        <p class="text-xs text-gray-600 mb-2"><i class="fas fa-sticky-note mr-1"></i><?php echo htmlspecialchars($record['notes']); ?></p>
                        <?php endif; ?>
                        <div class="flex gap-2 pt-2 border-t">
                            <button onclick='editAttendance(<?php echo json_encode($record); ?>)' 
                                    class="flex-1 text-blue-600 hover:text-blue-800 text-xs py-1.5 px-2 border border-blue-600 rounded hover:bg-blue-50">
                                <i class="fas fa-edit mr-1"></i>Edit
                            </button>
                            <?php if ($record['attendance_id']): ?>
                            <button onclick="deleteAttendance(<?php echo $record['attendance_id']; ?>)" 
                                    class="flex-1 text-red-600 hover:text-red-800 text-xs py-1.5 px-2 border border-red-600 rounded hover:bg-red-50">
                                <i class="fas fa-trash mr-1"></i>Delete
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Desktop Table View -->
                <div class="hidden lg:block overflow-x-auto">
                    <table class="w-full text-sm text-gray-700">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-3 text-left">Employee</th>
                                <th class="px-6 py-3 text-left">Department</th>
                                <th class="px-6 py-3 text-left">Shift & Check In/Out</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Hours</th>
                                <th class="px-6 py-3 text-left">Notes</th>
                                <th class="px-6 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($attendance_data)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    No employees found
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($attendance_data as $record): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo htmlspecialchars($record['name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($record['employee_code']); ?></div>
                                </td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($record['department_name'] ?? '-'); ?></td>
                                <td class="px-6 py-4 text-xs">
                                    <div class="text-gray-500 mb-1">
                                        <i class="fas fa-briefcase mr-1"></i><?php echo date('h:i A', strtotime($record['work_start_time'])); ?> - <?php echo date('h:i A', strtotime($record['work_end_time'])); ?>
                                    </div>
                                    <?php if ($record['check_in'] || $record['check_out']): ?>
                                    <div class="font-medium"><?php echo $record['check_in'] ? date('h:i A', strtotime($record['check_in'])) : '-'; ?></div>
                                    <div class="font-medium"><?php echo $record['check_out'] ? date('h:i A', strtotime($record['check_out'])) : '-'; ?></div>
                                    <?php 
                                    // Check if late
                                    if ($record['check_in'] && $record['work_start_time']) {
                                        $check_in_time = strtotime($record['check_in']);
                                        $work_start = strtotime($record['work_start_time']);
                                        if ($check_in_time > $work_start) {
                                            $late_minutes = round(($check_in_time - $work_start) / 60);
                                            echo '<div class="text-red-600 mt-1"><i class="fas fa-exclamation-triangle"></i> Late: ' . $late_minutes . ' min</div>';
                                        }
                                    }
                                    ?>
                                    <?php else: ?>
                                    <span class="text-gray-400">Not checked in</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($record['status']): ?>
                                        <?php echo getStatusBadge($record['status'], 'attendance'); ?>
                                    <?php else: ?>
                                        <span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">Not Marked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-xs">
                                    <?php 
                                    // Calculate employee's standard hours using DateTime
                                    $emp_standard_hours = 8; // Default
                                    if ($record['work_start_time'] && $record['work_end_time']) {
                                        try {
                                            $start_dt = new DateTime($record['work_start_time']);
                                            $end_dt = new DateTime($record['work_end_time']);
                                            $interval = $start_dt->diff($end_dt);
                                            $emp_standard_hours = round($interval->h + ($interval->i / 60), 1);
                                        } catch (Exception $e) {
                                            $emp_standard_hours = 8;
                                        }
                                    }
                                    ?>
                                    <?php if ($record['work_hours']): ?>
                                    <div class="text-gray-500 mb-1">Standard: <?php echo $emp_standard_hours; ?>h</div>
                                    <div class="font-medium">Worked: <?php echo $record['work_hours']; ?>h</div>
                                    <?php if ($record['overtime_hours'] && $record['overtime_hours'] > 0): ?>
                                    <div class="text-orange-600 font-medium mt-1">
                                        <i class="fas fa-clock"></i> OT: <?php echo $record['overtime_hours']; ?>h
                                    </div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <div class="text-gray-500 mb-1">Standard: <?php echo $emp_standard_hours; ?>h</div>
                                    <span class="text-gray-400">Not worked</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 text-xs"><?php echo htmlspecialchars($record['notes'] ?? '-'); ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-2">
                                        <button onclick='editAttendance(<?php echo json_encode($record); ?>)' 
                                                class="text-blue-600 hover:text-blue-800 p-1" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($record['attendance_id']): ?>
                                        <button onclick="deleteAttendance(<?php echo $record['attendance_id']; ?>)" 
                                                class="text-red-600 hover:text-red-800 p-1" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Mark Attendance Modal -->
    <div id="attendance-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-md max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800" id="attendance-modal-title">Mark Attendance</h3>
                <button onclick="closeModal('attendance-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-3 sm:space-y-4">
                <input type="hidden" name="action" value="mark_attendance">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee *</label>
                    <select name="employee_id" id="attendance-employee-id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm" required>
                        <option value="">Select Employee</option>
                        <?php foreach ($attendance_data as $record): ?>
                        <option value="<?php echo $record['employee_id']; ?>">
                            <?php echo htmlspecialchars($record['name'] . ' (' . $record['employee_code'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date *</label>
                    <input type="date" name="date" id="attendance-date" value="<?php echo $current_date; ?>" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent text-sm" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Check In</label>
                        <input type="time" name="check_in" id="attendance-check-in" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Check Out</label>
                        <input type="time" name="check_out" id="attendance-check-out" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                    <select name="status" id="attendance-status" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm" required>
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Late">Late</option>
                        <option value="Half Day">Half Day</option>
                        <option value="On Leave">On Leave</option>
                        <option value="Holiday">Holiday</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" id="attendance-notes" rows="2" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent text-sm" placeholder="Enter any notes"></textarea>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1 text-sm sm:text-base">
                        Save Attendance
                    </button>
                    <button type="button" onclick="closeModal('attendance-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm sm:text-base">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bulk Attendance Modal -->
    <div id="bulk-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-md max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Bulk Mark Attendance</h3>
                <button onclick="closeModal('bulk-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-3 sm:space-y-4">
                <input type="hidden" name="action" value="bulk_attendance">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Date *</label>
                    <input type="date" name="date" value="<?php echo $current_date; ?>" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent text-sm" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                    <select name="department_id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm" required>
                        <option value="">Select Department</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Default Status *</label>
                    <select name="default_status" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm" required>
                        <option value="Present">Present</option>
                        <option value="Absent">Absent</option>
                        <option value="Late">Late</option>
                        <option value="Half Day">Half Day</option>
                        <option value="On Leave">On Leave</option>
                        <option value="Holiday">Holiday</option>
                    </select>
                </div>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3">
                    <p class="text-xs sm:text-sm text-yellow-800">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        This will mark attendance for all active employees in the selected department who don't already have attendance marked for this date.
                    </p>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex-1 text-sm sm:text-base">
                        Bulk Mark
                    </button>
                    <button type="button" onclick="closeModal('bulk-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm sm:text-base">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Confirm Delete</h3>
                <button onclick="closeModal('delete-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <p class="text-sm sm:text-base text-gray-600 mb-6">Are you sure you want to delete this attendance record? This action cannot be undone.</p>
            <form method="POST" class="flex space-x-2">
                <input type="hidden" name="action" value="delete_attendance">
                <input type="hidden" name="attendance_id" id="delete-attendance-id">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1 text-sm sm:text-base">
                    Delete
                </button>
                <button type="button" onclick="closeModal('delete-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm sm:text-base">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <script>
        // Auto-dismiss toast notifications after 2 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const toastSuccess = document.getElementById('toast-success');
            const toastError = document.getElementById('toast-error');
            
            if (toastSuccess) {
                setTimeout(function() {
                    toastSuccess.style.opacity = '0';
                    toastSuccess.style.transform = 'translateX(100%)';
                    setTimeout(() => toastSuccess.remove(), 300);
                }, 2000);
            }
            
            if (toastError) {
                setTimeout(function() {
                    toastError.style.opacity = '0';
                    toastError.style.transform = 'translateX(100%)';
                    setTimeout(() => toastError.remove(), 300);
                }, 2000);
            }
        });

        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
            // Reset form when closing attendance modal
            if (modalId === 'attendance-modal') {
                document.getElementById('attendance-modal-title').textContent = 'Mark Attendance';
                document.getElementById('attendance-employee-id').value = '';
                document.getElementById('attendance-date').value = '<?php echo $current_date; ?>';
                document.getElementById('attendance-check-in').value = '';
                document.getElementById('attendance-check-out').value = '';
                document.getElementById('attendance-status').value = 'Present';
                document.getElementById('attendance-notes').value = '';
            }
        }

        function editAttendance(record) {
            document.getElementById('attendance-modal-title').textContent = 'Edit Attendance - ' + record.name;
            document.getElementById('attendance-employee-id').value = record.employee_id;
            document.getElementById('attendance-date').value = '<?php echo $current_date; ?>';
            document.getElementById('attendance-check-in').value = record.check_in ? record.check_in.substring(0, 5) : '';
            document.getElementById('attendance-check-out').value = record.check_out ? record.check_out.substring(0, 5) : '';
            document.getElementById('attendance-status').value = record.status || 'Present';
            document.getElementById('attendance-notes').value = record.notes || '';
            openModal('attendance-modal');
        }

        function deleteAttendance(attendanceId) {
            document.getElementById('delete-attendance-id').value = attendanceId;
            openModal('delete-modal');
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });
    </script>
</body>
</html>