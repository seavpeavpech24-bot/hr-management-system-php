<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

if (!isset($_GET['id'])) {
    header('Location: employees.php');
    exit();
}

$emp_id = (int)$_GET['id'];

// Get employee details
$db->query("SELECT e.*, 
                   d.name as department_name, 
                   p.name as position_name,
                   p.level as position_level,
                   b.name as branch_name,
                   b.city as branch_city
            FROM employees e 
            LEFT JOIN departments d ON e.department_id = d.id 
            LEFT JOIN positions p ON e.position_id = p.id 
            LEFT JOIN branches b ON e.branch_id = b.id
            WHERE e.id = :emp_id");
$db->bind(':emp_id', $emp_id);
$employee = $db->single();

if (!$employee) {
    setFlashMessage('error', 'Employee not found');
    header('Location: employees.php');
    exit();
}

// Get employee movements
$db->query("SELECT em.*, 
                   d1.name as from_department_name,
                   d2.name as to_department_name,
                   p1.name as from_position_name,
                   p2.name as to_position_name,
                   b1.name as from_branch_name,
                   b2.name as to_branch_name,
                   e.first_name_en as approved_by_first_name,
                   e.last_name_en as approved_by_last_name
            FROM employee_movements em
            LEFT JOIN departments d1 ON em.from_department_id = d1.id
            LEFT JOIN departments d2 ON em.to_department_id = d2.id
            LEFT JOIN positions p1 ON em.from_position_id = p1.id
            LEFT JOIN positions p2 ON em.to_position_id = p2.id
            LEFT JOIN branches b1 ON em.from_branch_id = b1.id
            LEFT JOIN branches b2 ON em.to_branch_id = b2.id
            LEFT JOIN employees e ON em.approved_by = e.id
            WHERE em.employee_id = :emp_id
            ORDER BY em.effective_date DESC, em.created_at DESC
            LIMIT 10");
$db->bind(':emp_id', $emp_id);
$movements = $db->resultset();

// Get assigned assets
$db->query("SELECT aa.*, 
                   a.asset_code,
                   a.name_en as asset_name,
                   a.model,
                   a.serial_number,
                   ac.name as category_name,
                   av.variant_code,
                   av.color,
                   av.size
            FROM asset_assignments aa
            JOIN assets a ON aa.asset_id = a.id
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            WHERE aa.employee_id = :emp_id
            ORDER BY aa.assignment_date DESC");
$db->bind(':emp_id', $emp_id);
$assigned_assets = $db->resultset();

// Get attendance summary (last 30 days)
$db->query("SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'Late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = 'On Leave' THEN 1 ELSE 0 END) as leave_days,
                SUM(work_hours) as total_work_hours,
                SUM(overtime_hours) as total_overtime_hours
            FROM attendance
            WHERE employee_id = :emp_id
            AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$db->bind(':emp_id', $emp_id);
$attendance_summary = $db->single();

// Calculate years of service
$hire_date = new DateTime($employee['hire_date']);
$today = new DateTime();
$years_of_service = $hire_date->diff($today);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($employee['first_name_en'] . ' ' . $employee['last_name_en']); ?> - Employee Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Mobile responsive styles */
        .tab-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0;
        }
        
        @media (min-width: 640px) {
            .tab-grid {
                display: flex;
                gap: 0;
            }
        }
        
        .tab-button {
            position: relative;
            transition: all 0.2s;
        }
        
        .tab-button.active {
            color: #2563eb !important;
            border-bottom-color: #2563eb !important;
        }
        
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 md:p-6">
            <!-- Back Button -->
            <div class="mb-4 md:mb-6">
                <a href="employees.php" class="inline-flex items-center text-blue-600 hover:text-blue-800 text-sm md:text-base">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Back to Employees
                </a>
            </div>

            <!-- Employee Header Card -->
            <div class="bg-white rounded-xl shadow-md p-4 md:p-6 mb-4 md:mb-6">
                <div class="flex flex-col space-y-4">
                    <div class="flex items-start space-x-3 md:space-x-4">
                        <?php if ($employee['photo_url'] && file_exists($employee['photo_url'])): ?>
                            <img src="<?php echo htmlspecialchars($employee['photo_url']); ?>" alt="Employee Photo" class="w-16 h-16 md:w-20 md:h-20 rounded-full object-cover border-4 border-white shadow-lg flex-shrink-0">
                        <?php else: ?>
                            <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold text-2xl md:text-3xl flex-shrink-0">
                                <?php echo strtoupper(substr($employee['first_name_en'], 0, 1) . substr($employee['last_name_en'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="flex-1 min-w-0">
                            <h1 class="text-xl md:text-2xl font-bold text-gray-800 truncate">
                                <?php echo htmlspecialchars($employee['first_name_en'] . ' ' . $employee['last_name_en']); ?>
                            </h1>
                            <p class="text-sm md:text-base text-gray-600"><?php echo htmlspecialchars($employee['employee_code']); ?></p>
                            <div class="flex flex-wrap items-center gap-2 mt-2">
                                <?php echo getStatusBadge($employee['status'], 'employee'); ?>
                                <span class="text-xs md:text-sm text-gray-500">
                                    <i class="fas fa-calendar-alt mr-1"></i>
                                    <span class="hidden sm:inline"><?php echo $years_of_service->y; ?> years, <?php echo $years_of_service->m; ?> months</span>
                                    <span class="sm:hidden"><?php echo $years_of_service->y; ?>y <?php echo $years_of_service->m; ?>m</span>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-2 no-print">
                        <a href="employee_edit.php?id=<?php echo $emp_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-center text-sm md:text-base flex-1 sm:flex-initial">
                            <i class="fas fa-edit mr-2"></i><span class="hidden sm:inline">Edit Profile</span><span class="sm:hidden">Edit</span>
                        </a>
                        <button onclick="printProfile()" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base flex-1 sm:flex-initial">
                            <i class="fas fa-print mr-2"></i>Print
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="bg-white rounded-xl shadow-md mb-4 md:mb-6 no-print">
                <div class="border-b border-gray-200">
                    <nav class="tab-grid" aria-label="Tabs">
                        <button onclick="switchTab('overview')" id="tab-overview" class="tab-button active border-b-2 border-blue-600 py-3 px-2 text-xs sm:text-sm font-medium text-blue-600 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-user text-sm sm:text-base"></i>
                            <span>Overview</span>
                        </button>
                        <button onclick="switchTab('movements')" id="tab-movements" class="tab-button border-b-2 border-transparent py-3 px-2 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-exchange-alt text-sm sm:text-base"></i>
                            <span>Movements</span>
                        </button>
                        <button onclick="switchTab('assets')" id="tab-assets" class="tab-button border-b-2 border-transparent py-3 px-2 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-laptop text-sm sm:text-base"></i>
                            <span>Assets</span>
                        </button>
                        <button onclick="switchTab('attendance')" id="tab-attendance" class="tab-button border-b-2 border-transparent py-3 px-2 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-clock text-sm sm:text-base"></i>
                            <span>Attendance</span>
                        </button>
                        <button onclick="switchTab('documents')" id="tab-documents" class="tab-button border-b-2 border-transparent py-3 px-2 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-file-alt text-sm sm:text-base"></i>
                            <span>Documents</span>
                        </button>
                        <button onclick="switchTab('resignation')" id="tab-resignation" class="tab-button border-b-2 border-transparent py-3 px-2 text-xs sm:text-sm font-medium text-gray-500 hover:text-gray-700 hover:bg-gray-50 flex flex-col sm:flex-row items-center justify-center gap-1">
                            <i class="fas fa-sign-out-alt text-sm sm:text-base"></i>
                            <span>Resignation</span>
                        </button>
                    </nav>
                </div>
            </div>

            <!-- Overview Tab -->
            <div id="content-overview" class="tab-content">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 md:gap-6">
                    <!-- Personal Information -->
                    <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4 flex items-center">
                            <i class="fas fa-user-circle text-blue-600 mr-2 text-sm md:text-base"></i>
                            Personal Information
                        </h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm text-gray-500">Email</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['email'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Phone</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['phone'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Date of Birth</label>
                                <p class="text-gray-800"><?php echo $employee['date_of_birth'] ? formatDate($employee['date_of_birth']) : 'N/A'; ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Gender</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['gender'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Nationality</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['nationality'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Marital Status</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['marital_status'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Employment Information -->
                    <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4 flex items-center">
                            <i class="fas fa-briefcase text-green-600 mr-2 text-sm md:text-base"></i>
                            Employment Information
                        </h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm text-gray-500">Branch</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['branch_name'] ?? 'N/A'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Department</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['department_name']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Position</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['position_name']); ?></p>
                                <?php if ($employee['position_level']): ?>
                                <span class="text-xs text-gray-500">(<?php echo htmlspecialchars($employee['position_level']); ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Employment Type</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['employment_type']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Shift Type</label>
                                <p class="text-gray-800">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        <i class="fas fa-clock mr-1"></i>
                                        <?php echo htmlspecialchars($employee['shift_type'] ?? 'Morning'); ?> Shift
                                    </span>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Hire Date</label>
                                <p class="text-gray-800"><?php echo formatDate($employee['hire_date']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Work Hours</label>
                                <p class="text-gray-800">
                                    <i class="fas fa-clock text-blue-600 mr-1"></i>
                                    <?php 
                                    $work_start = $employee['work_start_time'] ?? '09:00:00';
                                    $work_end = $employee['work_end_time'] ?? '17:00:00';
                                    echo date('h:i A', strtotime($work_start)) . ' - ' . date('h:i A', strtotime($work_end));
                                    
                                    // Calculate total work hours
                                    $start = strtotime($work_start);
                                    $end = strtotime($work_end);
                                    $hours = round(($end - $start) / 3600, 1);
                                    echo ' <span class="text-sm text-gray-500">(' . $hours . ' hours)</span>';
                                    ?>
                                </p>
                            </div>
                            <?php if ($employee['probation_end_date']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Probation End Date</label>
                                <p class="text-gray-800"><?php echo formatDate($employee['probation_end_date']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Address & Contact -->
                    <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4 flex items-center">
                            <i class="fas fa-map-marker-alt text-red-600 mr-2 text-sm md:text-base"></i>
                            Address & Contact
                        </h3>
                        <div class="space-y-3">
                            <div>
                                <label class="text-sm text-gray-500">Current Address</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($employee['current_address'] ?? 'N/A'); ?></p>
                            </div>
                            <?php if ($employee['emergency_contact_name']): ?>
                            <div class="pt-3 border-t border-gray-200">
                                <label class="text-sm text-gray-500 font-semibold">Emergency Contact</label>
                                <p class="text-gray-800 mt-1"><?php echo htmlspecialchars($employee['emergency_contact_name']); ?></p>
                                <p class="text-sm text-gray-600"><?php echo htmlspecialchars($employee['emergency_contact_phone'] ?? ''); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($employee['emergency_contact_relationship'] ?? ''); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>


            <!-- Movements Tab -->
            <div id="content-movements" class="tab-content hidden">
                <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4 md:mb-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800">Employment History</h3>
                        <button onclick="openAddMovementModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm md:text-base w-full sm:w-auto no-print">
                            <i class="fas fa-plus mr-2"></i>Add Movement
                        </button>
                    </div>
                    
                    <div id="movementsContainer" class="space-y-4">
                        <!-- Movements will be loaded here dynamically -->
                    </div>
                </div>
            </div>

            <!-- Assets Tab -->
            <div id="content-assets" class="tab-content hidden">
                <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800">Assigned Assets</h3>
                        <span class="px-2 md:px-3 py-1 bg-blue-100 text-blue-800 text-xs md:text-sm font-medium rounded-full">
                            <?php echo count(array_filter($assigned_assets, function($a) { return $a['status'] === 'Assigned'; })); ?> Active
                        </span>
                    </div>
                    
                    <?php if (empty($assigned_assets)): ?>
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-laptop text-4xl mb-4"></i>
                        <p>No assets assigned</p>
                    </div>
                    <?php else: ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 md:gap-4">
                        <?php foreach ($assigned_assets as $asset): ?>
                        <div class="border border-gray-200 rounded-lg p-3 md:p-4 hover:shadow-md transition-shadow">
                            <div class="flex items-start justify-between mb-3">
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($asset['asset_name']); ?></h4>
                                    <p class="text-sm text-gray-500"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
                                </div>
                                <?php echo getStatusBadge($asset['status'], 'assignment'); ?>
                            </div>
                            
                            <div class="space-y-2 text-sm">
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-tag w-5 text-gray-400"></i>
                                    <span class="ml-2"><?php echo htmlspecialchars($asset['category_name']); ?></span>
                                </div>
                                
                                <?php if ($asset['model']): ?>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-info-circle w-5 text-gray-400"></i>
                                    <span class="ml-2"><?php echo htmlspecialchars($asset['model']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($asset['serial_number']): ?>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-barcode w-5 text-gray-400"></i>
                                    <span class="ml-2"><?php echo htmlspecialchars($asset['serial_number']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($asset['variant_code']): ?>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-palette w-5 text-gray-400"></i>
                                    <span class="ml-2">
                                        <?php echo htmlspecialchars($asset['color'] ?? ''); ?>
                                        <?php echo $asset['size'] ? ' - ' . htmlspecialchars($asset['size']) : ''; ?>
                                    </span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center text-gray-600 pt-2 border-t border-gray-200">
                                    <i class="fas fa-calendar w-5 text-gray-400"></i>
                                    <span class="ml-2">Assigned: <?php echo formatDate($asset['assignment_date']); ?></span>
                                </div>
                                
                                <?php if ($asset['expected_return_date'] && $asset['status'] === 'Assigned'): ?>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-check w-5 text-gray-400"></i>
                                    <span class="ml-2">Expected Return: <?php echo formatDate($asset['expected_return_date']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($asset['actual_return_date']): ?>
                                <div class="flex items-center text-gray-600">
                                    <i class="fas fa-calendar-check w-5 text-gray-400"></i>
                                    <span class="ml-2">Returned: <?php echo formatDate($asset['actual_return_date']); ?></span>
                                </div>
                                <?php endif; ?>
                                
                                <div class="flex items-center justify-between pt-2">
                                    <span class="text-xs text-gray-500">
                                        Condition: <?php echo htmlspecialchars($asset['condition_on_assignment']); ?>
                                    </span>
                                    <?php if ($asset['quantity'] > 1): ?>
                                    <span class="text-xs text-gray-500">
                                        Qty: <?php echo $asset['quantity']; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Attendance Tab -->
            <div id="content-attendance" class="tab-content hidden">
                <!-- Work Schedule Card -->
                <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl shadow-md p-4 md:p-6 mb-4 md:mb-6 border border-blue-200">
                    <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-3 flex items-center">
                        <i class="fas fa-clock text-blue-600 mr-2"></i>
                        Work Schedule
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-sm text-gray-500 mb-1">Shift Start</div>
                            <div class="text-xl font-bold text-blue-600">
                                <?php echo date('h:i A', strtotime($employee['work_start_time'] ?? '09:00:00')); ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-sm text-gray-500 mb-1">Shift End</div>
                            <div class="text-xl font-bold text-blue-600">
                                <?php echo date('h:i A', strtotime($employee['work_end_time'] ?? '17:00:00')); ?>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg p-4 shadow-sm">
                            <div class="text-sm text-gray-500 mb-1">Daily Hours</div>
                            <div class="text-xl font-bold text-blue-600">
                                <?php 
                                $start = strtotime($employee['work_start_time'] ?? '09:00:00');
                                $end = strtotime($employee['work_end_time'] ?? '17:00:00');
                                $hours = round(($end - $start) / 3600, 1);
                                echo $hours . ' hrs';
                                ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                    <h3 class="text-base md:text-lg font-semibold text-gray-800 mb-3 md:mb-4">Attendance Summary (Last 30 Days)</h3>
                    
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 md:gap-4 mb-4 md:mb-6">
                        <div class="bg-green-50 rounded-lg p-4">
                            <div class="text-2xl font-bold text-green-600"><?php echo $attendance_summary['present_days'] ?? 0; ?></div>
                            <div class="text-sm text-gray-600">Present Days</div>
                        </div>
                        <div class="bg-red-50 rounded-lg p-4">
                            <div class="text-2xl font-bold text-red-600"><?php echo $attendance_summary['absent_days'] ?? 0; ?></div>
                            <div class="text-sm text-gray-600">Absent Days</div>
                        </div>
                        <div class="bg-yellow-50 rounded-lg p-4">
                            <div class="text-2xl font-bold text-yellow-600"><?php echo $attendance_summary['late_days'] ?? 0; ?></div>
                            <div class="text-sm text-gray-600">Late Days</div>
                        </div>
                        <div class="bg-blue-50 rounded-lg p-4">
                            <div class="text-2xl font-bold text-blue-600"><?php echo $attendance_summary['leave_days'] ?? 0; ?></div>
                            <div class="text-sm text-gray-600">Leave Days</div>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="text-lg font-semibold text-gray-800"><?php echo number_format($attendance_summary['total_work_hours'] ?? 0, 1); ?> hrs</div>
                            <div class="text-sm text-gray-600">Total Work Hours</div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-4">
                            <div class="text-lg font-semibold text-gray-800"><?php echo number_format($attendance_summary['total_overtime_hours'] ?? 0, 1); ?> hrs</div>
                            <div class="text-sm text-gray-600">Overtime Hours</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Documents Tab -->
            <div id="content-documents" class="tab-content hidden">
                <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4 md:mb-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800">Employee Documents</h3>
                        <button onclick="openUploadModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm md:text-base w-full sm:w-auto no-print">
                            <i class="fas fa-upload mr-2"></i>Upload Document
                        </button>
                    </div>
                    
                    <div id="documentsGrid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 md:gap-4">
                        <!-- Documents will be loaded here -->
                    </div>
                </div>
            </div>

            <!-- Resignation Tab -->
            <div id="content-resignation" class="tab-content hidden">
                <div class="bg-white rounded-xl shadow-md p-4 md:p-6">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4 md:mb-6">
                        <h3 class="text-base md:text-lg font-semibold text-gray-800">Resignation Records</h3>
                        <button onclick="openAddResignationModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm md:text-base w-full sm:w-auto no-print">
                            <i class="fas fa-plus mr-2"></i>Add Resignation
                        </button>
                    </div>
                    
                    <div id="resignationsContainer" class="space-y-3 md:space-y-4">
                        <!-- Resignations will be loaded here -->
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Upload Document Modal -->
    <div id="upload-document-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Upload Document</h3>
                <button onclick="closeUploadModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="uploadDocumentForm" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Document Type *</label>
                    <select name="document_type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">Select Type</option>
                        <option value="Resume">Resume/CV</option>
                        <option value="ID Card">ID Card</option>
                        <option value="Passport">Passport</option>
                        <option value="Certificate">Certificate</option>
                        <option value="Contract">Contract</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Upload File *</label>
                    <input type="file" name="document_file" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <p class="mt-1 text-xs text-gray-500">Max size: 5MB</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="3" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        <i class="fas fa-upload mr-2"></i>Upload
                    </button>
                    <button type="button" onclick="closeUploadModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Document Modal -->
    <div id="view-document-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-2xl mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Document Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="documentDetails" class="space-y-4">
                <!-- Document details will be loaded here -->
            </div>
            <div class="flex flex-col sm:flex-row justify-end gap-2 pt-4 border-t border-gray-200 mt-4">
                <button onclick="confirmDeleteDocument()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
                <button onclick="closeViewModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Movement Modal -->
    <div id="movement-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl p-4 md:p-6 w-full max-w-3xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 id="movement-modal-title" class="text-base md:text-lg font-semibold text-gray-800">Add Movement</h3>
                <button onclick="closeMovementModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="movementForm" class="space-y-4">
                <input type="hidden" name="movement_id" id="movement-id">
                <input type="hidden" name="employee_id" value="<?php echo $emp_id; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Movement Type *</label>
                        <select name="movement_type" id="movement-type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Promotion">Promotion</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Salary Change">Salary Change</option>
                            <option value="Position Change">Position Change</option>
                            <option value="Department Change">Department Change</option>
                            <option value="Branch Transfer">Branch Transfer</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Effective Date *</label>
                        <input type="date" name="effective_date" id="movement-effective-date" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Branch</label>
                        <select name="from_branch_id" id="movement-from-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Branch</label>
                        <select name="to_branch_id" id="movement-to-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Branch</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Department</label>
                        <select name="from_department_id" id="movement-from-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Department</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Department</label>
                        <select name="to_department_id" id="movement-to-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Department</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Position</label>
                        <select name="from_position_id" id="movement-from-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Position</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Position</label>
                        <select name="to_position_id" id="movement-to-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Position</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Salary</label>
                        <input type="number" step="0.01" name="from_salary" id="movement-from-salary" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Salary</label>
                        <input type="number" step="0.01" name="to_salary" id="movement-to-salary" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">From Employment Type</label>
                        <select name="from_employment_type" id="movement-from-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Contract">Contract</option>
                            <option value="Intern">Intern</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">To Employment Type</label>
                        <select name="to_employment_type" id="movement-to-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Contract">Contract</option>
                            <option value="Intern">Intern</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Approved By</label>
                    <select name="approved_by" id="movement-approved-by" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">Select Approver</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                    <textarea name="reason" id="movement-reason" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" id="movement-notes" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div class="flex flex-col sm:flex-row gap-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1 text-sm md:text-base">
                        <i class="fas fa-save mr-2"></i><span id="movement-submit-text">Save</span>
                    </button>
                    <button type="button" onclick="closeMovementModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Movement Modal -->
    <div id="view-movement-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl p-4 md:p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base md:text-lg font-semibold text-gray-800">Movement Details</h3>
                <button onclick="closeViewMovementModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="movementDetails" class="space-y-4">
                <!-- Movement details will be loaded here -->
            </div>
            <div class="flex flex-col sm:flex-row justify-end gap-2 pt-4 border-t border-gray-200 mt-4">
                <button onclick="editMovementFromView()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                    <i class="fas fa-edit mr-2"></i>Edit
                </button>
                <button onclick="confirmDeleteMovement()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
                <button onclick="closeViewMovementModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Add/Edit Resignation Modal -->
    <div id="resignation-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl p-4 md:p-6 w-full max-w-3xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 id="resignation-modal-title" class="text-base md:text-lg font-semibold text-gray-800">Add Resignation</h3>
                <button onclick="closeResignationModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <form id="resignationForm" class="space-y-4">
                <input type="hidden" name="resignation_id" id="resignation-id">
                <input type="hidden" name="employee_id" value="<?php echo $emp_id; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Resignation Date *</label>
                        <input type="date" name="resignation_date" id="resignation-date" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Working Day *</label>
                        <input type="date" name="last_working_day" id="resignation-last-working-day" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Resignation Type *</label>
                        <select name="resignation_type" id="resignation-type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Voluntary">Voluntary</option>
                            <option value="Termination">Termination</option>
                            <option value="Retirement">Retirement</option>
                            <option value="Contract End">Contract End</option>
                            <option value="Mutual Agreement">Mutual Agreement</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Notice Period (Days)</label>
                        <input type="number" name="notice_period_days" id="resignation-notice-period" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" id="resignation-status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Final Settlement Amount</label>
                        <input type="number" step="0.01" name="final_settlement_amount" id="resignation-settlement" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason *</label>
                    <textarea name="reason" id="resignation-reason" required rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div class="border-t pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">Exit Process</h4>
                    <div class="space-y-3">
                        <div class="flex items-center">
                            <input type="checkbox" name="exit_interview_completed" id="resignation-exit-interview" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="resignation-exit-interview" class="ml-2 text-sm text-gray-700">Exit Interview Completed</label>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" name="assets_returned" id="resignation-assets-returned" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="resignation-assets-returned" class="ml-2 text-sm text-gray-700">Assets Returned</label>
                        </div>
                        <div class="flex items-center">
                            <input type="checkbox" name="clearance_completed" id="resignation-clearance" value="1" class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="resignation-clearance" class="ml-2 text-sm text-gray-700">Clearance Completed</label>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Exit Interview Notes</label>
                    <textarea name="exit_interview_notes" id="resignation-exit-notes" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div class="flex flex-col sm:flex-row gap-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1 text-sm md:text-base">
                        <i class="fas fa-save mr-2"></i><span id="resignation-submit-text">Save</span>
                    </button>
                    <button type="button" onclick="closeResignationModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Resignation Modal -->
    <div id="view-resignation-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl p-4 md:p-6 w-full max-w-2xl max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base md:text-lg font-semibold text-gray-800">Resignation Details</h3>
                <button onclick="closeViewResignationModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            <div id="resignationDetails" class="space-y-4">
                <!-- Resignation details will be loaded here -->
            </div>
            <div class="flex flex-col sm:flex-row justify-end gap-2 pt-4 border-t border-gray-200 mt-4">
                <button onclick="editResignationFromView()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                    <i class="fas fa-edit mr-2"></i>Edit
                </button>
                <button onclick="confirmDeleteResignation()" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm md:text-base">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
                <button onclick="closeViewResignationModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirm-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl p-4 md:p-6 w-full max-w-md">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-10 h-10 md:w-12 md:h-12 rounded-full bg-yellow-100 flex items-center justify-center mr-3 md:mr-4">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-lg md:text-xl"></i>
                </div>
                <div>
                    <h3 class="text-base md:text-lg font-semibold text-gray-800">Confirm Action</h3>
                </div>
            </div>
            <p id="confirm-message" class="text-sm md:text-base text-gray-600 mb-4 md:mb-6">Are you sure you want to proceed?</p>
            <div class="flex flex-col sm:flex-row justify-end gap-2">
                <button onclick="closeConfirmModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm md:text-base order-2 sm:order-1">
                    Cancel
                </button>
                <button id="confirm-action-btn" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm md:text-base order-1 sm:order-2">
                    Confirm
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Notification -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2">
        <!-- Toasts will be added here -->
    </div>

    <script>
        const employeeId = <?php echo $emp_id; ?>;
        let currentDocumentId = null;
        let currentMovementId = null;
        let movementOptions = {};

        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            
            // Remove active state from all tabs
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-blue-600', 'text-blue-600', 'active');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            document.getElementById('content-' + tabName).classList.remove('hidden');
            
            // Add active state to selected tab
            const activeTab = document.getElementById('tab-' + tabName);
            activeTab.classList.add('border-blue-600', 'text-blue-600', 'active');
            activeTab.classList.remove('border-transparent', 'text-gray-500');

            // Load documents when documents tab is clicked
            if (tabName === 'documents') {
                loadDocuments();
            }
            
            // Load movements when movements tab is clicked
            if (tabName === 'movements') {
                loadMovements();
            }
            
            // Load resignations when resignation tab is clicked
            if (tabName === 'resignation') {
                loadResignations();
            }
        }

        function printProfile() {
            window.print();
        }

        // Document Management Functions
        function loadDocuments() {
            fetch(`api/employee_documents.php?action=list&employee_id=${employeeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDocuments(data.documents);
                    } else {
                        showError('Failed to load documents');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading documents');
                });
        }

        function displayDocuments(documents) {
            const grid = document.getElementById('documentsGrid');
            
            if (documents.length === 0) {
                grid.innerHTML = `
                    <div class="col-span-full text-center py-12 text-gray-500">
                        <i class="fas fa-folder-open text-4xl mb-4"></i>
                        <p>No documents uploaded yet</p>
                    </div>
                `;
                return;
            }

            grid.innerHTML = documents.map(doc => {
                const fileIcon = getFileIcon(doc.file_path);
                const fileSize = formatFileSize(doc.file_size);
                const uploadDate = new Date(doc.created_at).toLocaleDateString();
                
                return `
                    <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow cursor-pointer document-card" data-doc-id="${doc.id}">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="text-3xl ${fileIcon.color}">
                                    <i class="${fileIcon.icon}"></i>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-semibold text-gray-800 text-sm">${escapeHtml(doc.document_name)}</h4>
                                    <p class="text-xs text-gray-500">${escapeHtml(doc.document_type)}</p>
                                </div>
                            </div>
                        </div>
                        <div class="space-y-1 text-xs text-gray-600">
                            <div class="flex items-center">
                                <i class="fas fa-hdd w-4"></i>
                                <span class="ml-2">${fileSize}</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-calendar w-4"></i>
                                <span class="ml-2">${uploadDate}</span>
                            </div>
                            ${doc.uploaded_by_username ? `
                            <div class="flex items-center">
                                <i class="fas fa-user w-4"></i>
                                <span class="ml-2">${escapeHtml(doc.uploaded_by_username)}</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                `;
            }).join('');
            
            // Add click event listeners to all document cards
            document.querySelectorAll('.document-card').forEach(card => {
                card.addEventListener('click', function() {
                    const docId = parseInt(this.getAttribute('data-doc-id'));
                    viewDocument(docId);
                });
            });
        }

        function getFileIcon(filePath) {
            const ext = filePath.split('.').pop().toLowerCase();
            const icons = {
                'pdf': { icon: 'fas fa-file-pdf', color: 'text-red-500' },
                'doc': { icon: 'fas fa-file-word', color: 'text-blue-500' },
                'docx': { icon: 'fas fa-file-word', color: 'text-blue-500' },
                'jpg': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'jpeg': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'png': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'gif': { icon: 'fas fa-file-image', color: 'text-green-500' }
            };
            return icons[ext] || { icon: 'fas fa-file', color: 'text-gray-500' };
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Modal Functions
        function openUploadModal() {
            document.getElementById('upload-document-modal').classList.remove('hidden');
            document.getElementById('uploadDocumentForm').reset();
        }

        function closeUploadModal() {
            document.getElementById('upload-document-modal').classList.add('hidden');
        }

        function viewDocument(docId) {
            if (!docId) {
                showError('Invalid document ID');
                return;
            }
            currentDocumentId = docId;
            fetch(`api/employee_documents.php?action=get&id=${docId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDocumentDetails(data.document);
                        document.getElementById('view-document-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load document details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading document');
                });
        }

        function displayDocumentDetails(doc) {
            const fileIcon = getFileIcon(doc.file_path);
            const fileSize = formatFileSize(doc.file_size);
            const uploadDate = new Date(doc.created_at).toLocaleDateString();
            
            document.getElementById('documentDetails').innerHTML = `
                <div class="flex items-center space-x-4 mb-4">
                    <div class="text-5xl ${fileIcon.color}">
                        <i class="${fileIcon.icon}"></i>
                    </div>
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800">${escapeHtml(doc.document_name)}</h4>
                        <p class="text-sm text-gray-500">${escapeHtml(doc.document_type)}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <label class="text-gray-500">File Size</label>
                        <p class="text-gray-800">${fileSize}</p>
                    </div>
                    <div>
                        <label class="text-gray-500">Upload Date</label>
                        <p class="text-gray-800">${uploadDate}</p>
                    </div>
                    ${doc.uploaded_by_username ? `
                    <div>
                        <label class="text-gray-500">Uploaded By</label>
                        <p class="text-gray-800">${escapeHtml(doc.uploaded_by_username)}</p>
                    </div>
                    ` : ''}
                    ${doc.notes ? `
                    <div class="col-span-2">
                        <label class="text-gray-500">Notes</label>
                        <p class="text-gray-800">${escapeHtml(doc.notes)}</p>
                    </div>
                    ` : ''}
                </div>
                <div class="mt-4">
                    <a href="${doc.file_path}" target="_blank" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                        <i class="fas fa-external-link-alt mr-2"></i>
                        Open Document
                    </a>
                </div>
            `;
        }

        function closeViewModal() {
            document.getElementById('view-document-modal').classList.add('hidden');
            currentDocumentId = null;
        }

        function confirmDeleteDocument() {
            if (!currentDocumentId) {
                showError('No document selected');
                return;
            }
            showConfirmModal(
                'Are you sure you want to delete this document? This action cannot be undone.',
                () => {
                    deleteDocument(currentDocumentId);
                },
                'Delete',
                'bg-red-600 hover:bg-red-700'
            );
        }

        function deleteDocument(docId) {
            if (!docId || docId === 'null' || docId === 'undefined') {
                showError('Invalid document ID');
                return;
            }
            
            fetch(`api/employee_documents.php?id=${docId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    showSuccess('Document deleted successfully');
                    closeViewModal();
                    loadDocuments();
                } else {
                    showError(data.message || 'Failed to delete document');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error deleting document: ' + error.message);
            });
        }

        // Form Submissions
        document.getElementById('uploadDocumentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('employee_id', employeeId);
            
            fetch('api/employee_documents.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess('Document uploaded successfully');
                    closeUploadModal();
                    loadDocuments();
                } else {
                    showError(data.message || 'Upload failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error uploading document');
            });
        });

        // Movement Management Functions
        function loadMovements() {
            fetch(`api/employee_movements.php?action=list&employee_id=${employeeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayMovements(data.movements);
                    } else {
                        showError('Failed to load movements');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading movements');
                });
        }

        function displayMovements(movements) {
            const container = document.getElementById('movementsContainer');
            
            if (movements.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-12 text-gray-500">
                        <i class="fas fa-history text-4xl mb-4"></i>
                        <p>No movement history found</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = movements.map(movement => {
                return `
                    <div class="border-l-4 border-blue-500 pl-4 py-3 bg-gray-50 rounded-r-lg cursor-pointer hover:bg-gray-100 movement-card" data-movement-id="${movement.id}">
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center space-x-2 mb-2">
                                    <span class="px-3 py-1 bg-blue-100 text-blue-800 text-xs font-medium rounded-full">
                                        ${escapeHtml(movement.movement_type)}
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        ${new Date(movement.effective_date).toLocaleDateString()}
                                    </span>
                                </div>
                                
                                <div class="space-y-1 text-sm">
                                    ${movement.from_department_name && movement.to_department_name ? `
                                    <p class="text-gray-700">
                                        <span class="font-medium">Department:</span>
                                        ${escapeHtml(movement.from_department_name)}
                                        <i class="fas fa-arrow-right mx-2 text-gray-400"></i>
                                        ${escapeHtml(movement.to_department_name)}
                                    </p>
                                    ` : ''}
                                    
                                    ${movement.from_position_name && movement.to_position_name ? `
                                    <p class="text-gray-700">
                                        <span class="font-medium">Position:</span>
                                        ${escapeHtml(movement.from_position_name)}
                                        <i class="fas fa-arrow-right mx-2 text-gray-400"></i>
                                        ${escapeHtml(movement.to_position_name)}
                                    </p>
                                    ` : ''}
                                    
                                    ${movement.from_branch_name && movement.to_branch_name ? `
                                    <p class="text-gray-700">
                                        <span class="font-medium">Branch:</span>
                                        ${escapeHtml(movement.from_branch_name)}
                                        <i class="fas fa-arrow-right mx-2 text-gray-400"></i>
                                        ${escapeHtml(movement.to_branch_name)}
                                    </p>
                                    ` : ''}
                                    
                                    ${movement.from_salary && movement.to_salary ? `
                                    <p class="text-gray-700">
                                        <span class="font-medium">Salary:</span>
                                        $${parseFloat(movement.from_salary).toFixed(2)}
                                        <i class="fas fa-arrow-right mx-2 text-gray-400"></i>
                                        $${parseFloat(movement.to_salary).toFixed(2)}
                                    </p>
                                    ` : ''}
                                    
                                    ${movement.reason ? `
                                    <p class="text-gray-600 mt-2">
                                        <span class="font-medium">Reason:</span> ${escapeHtml(movement.reason)}
                                    </p>
                                    ` : ''}
                                    
                                    ${movement.approved_by_first_name ? `
                                    <p class="text-xs text-gray-500 mt-2">
                                        Approved by: ${escapeHtml(movement.approved_by_first_name + ' ' + movement.approved_by_last_name)}
                                    </p>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
            
            // Add click event listeners
            document.querySelectorAll('.movement-card').forEach(card => {
                card.addEventListener('click', function() {
                    const movementId = parseInt(this.getAttribute('data-movement-id'));
                    viewMovement(movementId);
                });
            });
        }

        function loadMovementOptions() {
            return fetch('api/employee_movements.php?action=options')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        movementOptions = data;
                        populateMovementDropdowns();
                    }
                });
        }

        function populateMovementDropdowns() {
            // Populate branches
            const fromBranch = document.getElementById('movement-from-branch');
            const toBranch = document.getElementById('movement-to-branch');
            fromBranch.innerHTML = '<option value="">Select Branch</option>';
            toBranch.innerHTML = '<option value="">Select Branch</option>';
            movementOptions.branches.forEach(branch => {
                fromBranch.innerHTML += `<option value="${branch.id}">${escapeHtml(branch.name)}</option>`;
                toBranch.innerHTML += `<option value="${branch.id}">${escapeHtml(branch.name)}</option>`;
            });

            // Populate departments
            const fromDept = document.getElementById('movement-from-department');
            const toDept = document.getElementById('movement-to-department');
            fromDept.innerHTML = '<option value="">Select Department</option>';
            toDept.innerHTML = '<option value="">Select Department</option>';
            movementOptions.departments.forEach(dept => {
                fromDept.innerHTML += `<option value="${dept.id}">${escapeHtml(dept.name)}</option>`;
                toDept.innerHTML += `<option value="${dept.id}">${escapeHtml(dept.name)}</option>`;
            });

            // Populate positions
            const fromPos = document.getElementById('movement-from-position');
            const toPos = document.getElementById('movement-to-position');
            fromPos.innerHTML = '<option value="">Select Position</option>';
            toPos.innerHTML = '<option value="">Select Position</option>';
            movementOptions.positions.forEach(pos => {
                fromPos.innerHTML += `<option value="${pos.id}">${escapeHtml(pos.name)}</option>`;
                toPos.innerHTML += `<option value="${pos.id}">${escapeHtml(pos.name)}</option>`;
            });

            // Populate approvers
            const approver = document.getElementById('movement-approved-by');
            approver.innerHTML = '<option value="">Select Approver</option>';
            movementOptions.employees.forEach(emp => {
                approver.innerHTML += `<option value="${emp.id}">${escapeHtml(emp.name)}</option>`;
            });
        }

        function openAddMovementModal() {
            loadMovementOptions().then(() => {
                document.getElementById('movement-modal-title').textContent = 'Add Movement';
                document.getElementById('movement-submit-text').textContent = 'Save';
                document.getElementById('movementForm').reset();
                document.getElementById('movement-id').value = '';
                
                // Load current employee data to populate "From" fields
                fetch(`api/employee_movements.php?action=employee_current&employee_id=${employeeId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success && data.employee) {
                            const emp = data.employee;
                            if (emp.branch_id) document.getElementById('movement-from-branch').value = emp.branch_id;
                            if (emp.department_id) document.getElementById('movement-from-department').value = emp.department_id;
                            if (emp.position_id) document.getElementById('movement-from-position').value = emp.position_id;
                            if (emp.salary) document.getElementById('movement-from-salary').value = emp.salary;
                            if (emp.employment_type) document.getElementById('movement-from-employment-type').value = emp.employment_type;
                        }
                    })
                    .catch(error => console.error('Error loading employee data:', error));
                
                document.getElementById('movement-modal').classList.remove('hidden');
            });
        }

        function closeMovementModal() {
            document.getElementById('movement-modal').classList.add('hidden');
        }

        function viewMovement(movementId) {
            if (!movementId) return;
            currentMovementId = movementId;
            
            fetch(`api/employee_movements.php?action=get&id=${movementId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayMovementDetails(data.movement);
                        document.getElementById('view-movement-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load movement details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading movement');
                });
        }

        // REPLACEMENT FOR displayMovementDetails FUNCTION IN employee_details.php
// Find the function around line 1318 and replace it with this:

function displayMovementDetails(movement) {
    // Build changes array - only show fields that have "to" values (not null)
    let changes = [];
    
    if (movement.to_branch_name) {
        changes.push({
            label: 'Branch',
            from: movement.from_branch_name || 'N/A',
            to: movement.to_branch_name
        });
    }
    
    if (movement.to_department_name) {
        changes.push({
            label: 'Department',
            from: movement.from_department_name || 'N/A',
            to: movement.to_department_name
        });
    }
    
    if (movement.to_position_name) {
        changes.push({
            label: 'Position',
            from: movement.from_position_name || 'N/A',
            to: movement.to_position_name
        });
    }
    
    if (movement.to_salary) {
        changes.push({
            label: 'Salary',
            from: movement.from_salary ? '$' + parseFloat(movement.from_salary).toFixed(2) : 'N/A',
            to: '$' + parseFloat(movement.to_salary).toFixed(2)
        });
    }
    
    if (movement.to_employment_type) {
        changes.push({
            label: 'Employment Type',
            from: movement.from_employment_type || 'N/A',
            to: movement.to_employment_type
        });
    }
    
    let changesHtml = '';
    if (changes.length > 0) {
        changesHtml = `
            <div class="border-t pt-4 mt-4">
                <h4 class="font-semibold text-gray-700 mb-3">Changes</h4>
                <div class="space-y-3">
                    ${changes.map(change => `
                        <div class="flex items-center justify-between bg-gray-50 p-3 rounded-lg">
                            <div class="flex-1">
                                <label class="text-xs text-gray-500 uppercase font-medium">${change.label}</label>
                                <div class="flex items-center mt-1">
                                    <span class="text-gray-700 font-medium">${escapeHtml(change.from)}</span>
                                    <i class="fas fa-arrow-right mx-3 text-blue-500"></i>
                                    <span class="text-blue-600 font-semibold">${escapeHtml(change.to)}</span>
                                </div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        `;
    }
    
    document.getElementById('movementDetails').innerHTML = `
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <label class="text-gray-500">Movement Type</label>
                <p class="text-gray-800 font-medium">${escapeHtml(movement.movement_type)}</p>
            </div>
            <div>
                <label class="text-gray-500">Effective Date</label>
                <p class="text-gray-800">${new Date(movement.effective_date).toLocaleDateString()}</p>
            </div>
        </div>

        ${changesHtml}

        ${movement.approved_by_first_name ? `
        <div class="border-t pt-4 mt-4">
            <label class="text-sm text-gray-500">Approved By</label>
            <p class="text-gray-800 mt-1">${escapeHtml(movement.approved_by_first_name + ' ' + movement.approved_by_last_name)}</p>
        </div>
        ` : ''}
        ${movement.reason ? `
        <div class="border-t pt-4 mt-4">
            <label class="text-sm text-gray-500">Reason</label>
            <p class="text-gray-800 mt-1">${escapeHtml(movement.reason)}</p>
        </div>
        ` : ''}
        ${movement.notes ? `
        <div class="border-t pt-4 mt-4">
            <label class="text-sm text-gray-500">Notes</label>
            <p class="text-gray-800 mt-1">${escapeHtml(movement.notes)}</p>
        </div>
        ` : ''}
    `;
}


        function closeViewMovementModal() {
            document.getElementById('view-movement-modal').classList.add('hidden');
            currentMovementId = null;
        }

        function editMovementFromView() {
            if (!currentMovementId) return;
            
            fetch(`api/employee_movements.php?action=get&id=${currentMovementId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        loadMovementOptions().then(() => {
                            const movement = data.movement;
                            document.getElementById('movement-modal-title').textContent = 'Edit Movement';
                            document.getElementById('movement-submit-text').textContent = 'Update';
                            document.getElementById('movement-id').value = movement.id;
                            document.getElementById('movement-type').value = movement.movement_type;
                            document.getElementById('movement-effective-date').value = movement.effective_date;
                            document.getElementById('movement-from-branch').value = movement.from_branch_id || '';
                            document.getElementById('movement-to-branch').value = movement.to_branch_id || '';
                            document.getElementById('movement-from-department').value = movement.from_department_id || '';
                            document.getElementById('movement-to-department').value = movement.to_department_id || '';
                            document.getElementById('movement-from-position').value = movement.from_position_id || '';
                            document.getElementById('movement-to-position').value = movement.to_position_id || '';
                            document.getElementById('movement-from-salary').value = movement.from_salary || '';
                            document.getElementById('movement-to-salary').value = movement.to_salary || '';
                            document.getElementById('movement-from-employment-type').value = movement.from_employment_type || '';
                            document.getElementById('movement-to-employment-type').value = movement.to_employment_type || '';
                            document.getElementById('movement-approved-by').value = movement.approved_by || '';
                            document.getElementById('movement-reason').value = movement.reason || '';
                            document.getElementById('movement-notes').value = movement.notes || '';
                            
                            closeViewMovementModal();
                            document.getElementById('movement-modal').classList.remove('hidden');
                        });
                    }
                });
        }

        function confirmDeleteMovement() {
            if (!currentMovementId) return;
            showConfirmModal(
                'Are you sure you want to delete this movement record? The employee data will be restored to the previous state.',
                () => {
                    deleteMovement(currentMovementId);
                },
                'Delete',
                'bg-red-600 hover:bg-red-700'
            );
        }

        function deleteMovement(movementId) {
            if (!movementId) return;
            
            fetch(`api/employee_movements.php?id=${movementId}`, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess('Movement deleted successfully');
                    closeViewMovementModal();
                    loadMovements();
                } else {
                    showError(data.message || 'Failed to delete movement');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error deleting movement');
            });
        }

        // Movement Form Submission
        document.getElementById('movementForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const movementId = document.getElementById('movement-id').value;
            const data = Object.fromEntries(formData.entries());
            
            const url = 'api/employee_movements.php';
            const method = movementId ? 'PUT' : 'POST';
            
            if (movementId) {
                data.movement_id = movementId;
            }
            
            const fetchOptions = method === 'POST' 
                ? { method: 'POST', body: formData }
                : { 
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(data)
                };
            
            fetch(url, fetchOptions)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess(movementId ? 'Movement updated successfully' : 'Movement recorded successfully');
                    closeMovementModal();
                    loadMovements();
                } else {
                    showError(data.message || 'Operation failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error saving movement');
            });
        });

        // Toast Notification System
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : type === 'error' ? 'bg-red-500' : 'bg-blue-500';
            const icon = type === 'success' ? 'fa-check-circle' : type === 'error' ? 'fa-exclamation-circle' : 'fa-info-circle';
            
            toast.className = `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg flex items-center space-x-3 transform transition-all duration-300 translate-x-full`;
            toast.innerHTML = `
                <i class="fas ${icon} text-xl"></i>
                <span class="font-medium">${escapeHtml(message)}</span>
            `;
            
            const container = document.getElementById('toast-container');
            container.appendChild(toast);
            
            // Animate in
            setTimeout(() => {
                toast.classList.remove('translate-x-full');
            }, 100);
            
            // Animate out and remove
            setTimeout(() => {
                toast.classList.add('translate-x-full');
                setTimeout(() => {
                    container.removeChild(toast);
                }, 300);
            }, 2000);
        }

        function showSuccess(message) {
            showToast(message, 'success');
        }

        function showError(message) {
            showToast(message, 'error');
        }

        // Confirmation Modal System
        let confirmCallback = null;

        function showConfirmModal(message, onConfirm, confirmText = 'Confirm', confirmClass = 'bg-red-600 hover:bg-red-700') {
            document.getElementById('confirm-message').textContent = message;
            const confirmBtn = document.getElementById('confirm-action-btn');
            confirmBtn.textContent = confirmText;
            confirmBtn.className = `${confirmClass} text-white px-4 py-2 rounded-lg`;
            confirmCallback = onConfirm;
            document.getElementById('confirm-modal').classList.remove('hidden');
        }

        function closeConfirmModal() {
            document.getElementById('confirm-modal').classList.add('hidden');
            confirmCallback = null;
        }

        document.getElementById('confirm-action-btn').addEventListener('click', function() {
            if (confirmCallback) {
                confirmCallback();
            }
            closeConfirmModal();
        });

        // resignation tab

        let currentResignationId = null;

        function loadResignations() {
            console.log('Loading resignations for employee:', employeeId);
            const container = document.getElementById('resignationsContainer');
            console.log('Container found:', container);
            
            fetch(`api/employee_resignations.php?action=list&employee_id=${employeeId}`)
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.json();
                })
                .then(data => {
                    console.log('Resignations data:', data);
                    console.log('Number of resignations:', data.resignations ? data.resignations.length : 0);
                    if (data.success) {
                        displayResignations(data.resignations);
                    } else {
                        console.error('Failed to load resignations:', data.message);
                        displayResignations([]);
                    }
                })
                .catch(error => {
                    console.error('Error loading resignations:', error);
                    displayResignations([]);
                });
        }

        function displayResignations(resignations) {
            const container = document.getElementById('resignationsContainer');
            console.log('displayResignations called with:', resignations);
            console.log('Container element:', container);
            
            if (!resignations || resignations.length === 0) {
                console.log('No resignations to display');
                container.innerHTML = `
                    <div class="text-center py-12" style="color: #6b7280;">
                        <i class="fas fa-sign-out-alt text-4xl mb-4" style="color: #9ca3af;"></i>
                        <p class="text-base" style="color: #6b7280;">No resignation records found</p>
                    </div>
                `;
                return;
            }
            
            console.log('Displaying', resignations.length, 'resignations');

            container.innerHTML = resignations.map(resignation => {
                const statusColors = {
                    'Pending': 'bg-yellow-100 text-yellow-800',
                    'Approved': 'bg-blue-100 text-blue-800',
                    'Completed': 'bg-green-100 text-green-800',
                    'Cancelled': 'bg-red-100 text-red-800'
                };
                
                const statusColor = statusColors[resignation.status] || 'bg-gray-100 text-gray-800';
                const resignationType = resignation.resignation_type || 'N/A';
                const resignationDate = resignation.resignation_date ? new Date(resignation.resignation_date).toLocaleDateString() : 'N/A';
                const lastWorkingDay = resignation.last_working_day ? new Date(resignation.last_working_day).toLocaleDateString() : 'N/A';
                
                // Calculate days until last working day
                const today = new Date();
                const lastDay = new Date(resignation.last_working_day);
                const diffTime = lastDay - today;
                const daysUntil = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
                
                let daysColor, daysText, borderColor;
                if (daysUntil < 0) {
                    daysColor = 'bg-gray-100 text-gray-600';
                    daysText = 'Completed';
                    borderColor = 'border-gray-300';
                } else if (daysUntil <= 30) {
                    daysColor = 'bg-red-100 text-red-700 border-red-300';
                    daysText = `${daysUntil} days left`;
                    borderColor = 'border-red-300';
                } else if (daysUntil <= 60) {
                    daysColor = 'bg-yellow-100 text-yellow-700 border-yellow-300';
                    daysText = `${daysUntil} days left`;
                    borderColor = 'border-yellow-300';
                } else {
                    daysColor = 'bg-green-100 text-green-700 border-green-300';
                    daysText = `${daysUntil} days left`;
                    borderColor = 'border-gray-300';
                }
                
                return `
                    <div class="bg-white border-2 ${borderColor} rounded-lg p-4 md:p-5 hover:shadow-lg transition-shadow cursor-pointer" onclick="viewResignation(${resignation.id})" style="color: #1f2937;">
                        <div class="flex items-start justify-between mb-3">
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2 mb-3">
                                    <span class="px-3 py-1 ${statusColor} text-xs font-semibold rounded-full">
                                        ${resignation.status || 'Unknown'}
                                    </span>
                                    <span class="text-sm font-medium" style="color: #374151;">${resignationType}</span>
                                </div>
                                
                                <!-- Days Until Badge -->
                                <div class="mb-3">
                                    <div class="inline-flex items-center px-3 py-1.5 rounded-lg border ${daysColor} font-semibold text-sm">
                                        <i class="fas fa-clock mr-2"></i>
                                        ${daysText}
                                    </div>
                                </div>
                                
                                <div class="space-y-2 text-sm md:text-base">
                                    <div class="flex items-start">
                                        <span class="font-semibold min-w-[140px] md:min-w-[160px]" style="color: #1f2937;">Resignation Date:</span>
                                        <span style="color: #4b5563;">${resignationDate}</span>
                                    </div>
                                    <div class="flex items-start">
                                        <span class="font-semibold min-w-[140px] md:min-w-[160px]" style="color: #1f2937;">Last Working Day:</span>
                                        <span style="color: #4b5563;">${lastWorkingDay}</span>
                                    </div>
                                    ${resignation.notice_period_days ? `
                                    <div class="flex items-start">
                                        <span class="font-semibold min-w-[140px] md:min-w-[160px]" style="color: #1f2937;">Notice Period:</span>
                                        <span style="color: #4b5563;">${resignation.notice_period_days} days</span>
                                    </div>
                                    ` : ''}
                                    ${resignation.reason ? `
                                    <div class="mt-3 pt-3 border-t border-gray-200">
                                        <span class="font-semibold" style="color: #1f2937;">Reason:</span>
                                        <p class="mt-1" style="color: #4b5563;">${resignation.reason}</p>
                                    </div>
                                    ` : ''}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function openAddResignationModal() {
            document.getElementById('resignation-modal-title').textContent = 'Add Resignation';
            document.getElementById('resignation-submit-text').textContent = 'Save';
            document.getElementById('resignationForm').reset();
            document.getElementById('resignation-id').value = '';
            document.getElementById('resignation-modal').classList.remove('hidden');
        }

        function closeResignationModal() {
            document.getElementById('resignation-modal').classList.add('hidden');
        }

        function viewResignation(resignationId) {
            if (!resignationId) return;
            currentResignationId = resignationId;
            
            fetch(`api/employee_resignations.php?action=get&id=${resignationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayResignationDetails(data.resignation);
                        document.getElementById('view-resignation-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load resignation details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading resignation');
                });
        }

        function displayResignationDetails(resignation) {
            const statusColors = {
                'Pending': 'bg-yellow-100 text-yellow-800',
                'Approved': 'bg-blue-100 text-blue-800',
                'Completed': 'bg-green-100 text-green-800',
                'Cancelled': 'bg-red-100 text-red-800'
            };
            
            document.getElementById('resignationDetails').innerHTML = `
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <label class="text-gray-500">Status</label>
                        <p class="mt-1">
                            <span class="px-3 py-1 inline-flex text-xs font-semibold rounded-full ${statusColors[resignation.status] || 'bg-gray-100 text-gray-800'}">
                                ${escapeHtml(resignation.status)}
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="text-gray-500">Resignation Type</label>
                        <p class="text-gray-800 mt-1">${escapeHtml(resignation.resignation_type)}</p>
                    </div>
                    <div>
                        <label class="text-gray-500">Resignation Date</label>
                        <p class="text-gray-800">${new Date(resignation.resignation_date).toLocaleDateString()}</p>
                    </div>
                    <div>
                        <label class="text-gray-500">Last Working Day</label>
                        <p class="text-gray-800">${new Date(resignation.last_working_day).toLocaleDateString()}</p>
                    </div>
                    ${resignation.notice_period_days ? `
                    <div>
                        <label class="text-gray-500">Notice Period</label>
                        <p class="text-gray-800">${resignation.notice_period_days} days</p>
                    </div>
                    ` : ''}
                    ${resignation.final_settlement_amount ? `
                    <div>
                        <label class="text-gray-500">Final Settlement</label>
                        <p class="text-gray-800">$${parseFloat(resignation.final_settlement_amount).toFixed(2)}</p>
                    </div>
                    ` : ''}
                    <div class="col-span-2">
                        <label class="text-gray-500">Exit Interview</label>
                        <p class="text-gray-800">${resignation.exit_interview_completed == 1 ? 'Completed' : 'Not Completed'}</p>
                    </div>
                    <div class="col-span-2">
                        <label class="text-gray-500">Assets Returned</label>
                        <p class="text-gray-800">${resignation.assets_returned == 1 ? 'Yes' : 'No'}</p>
                    </div>
                    <div class="col-span-2">
                        <label class="text-gray-500">Clearance Completed</label>
                        <p class="text-gray-800">${resignation.clearance_completed == 1 ? 'Yes' : 'No'}</p>
                    </div>
                    ${resignation.reason ? `
                    <div class="col-span-2">
                        <label class="text-gray-500">Reason</label>
                        <p class="text-gray-800">${escapeHtml(resignation.reason)}</p>
                    </div>
                    ` : ''}
                    ${resignation.exit_interview_notes ? `
                    <div class="col-span-2">
                        <label class="text-gray-500">Exit Interview Notes</label>
                        <p class="text-gray-800">${escapeHtml(resignation.exit_interview_notes)}</p>
                    </div>
                    ` : ''}
                    ${resignation.approved_by_name ? `
                    <div class="col-span-2">
                        <label class="text-gray-500">Approved By</label>
                        <p class="text-gray-800">${escapeHtml(resignation.approved_by_name)}</p>
                    </div>
                    ` : ''}
                </div>
            `;
        }

        function closeViewResignationModal() {
            document.getElementById('view-resignation-modal').classList.add('hidden');
            currentResignationId = null;
        }

        function editResignationFromView() {
            if (!currentResignationId) return;
            
            fetch(`api/employee_resignations.php?action=get&id=${currentResignationId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const resignation = data.resignation;
                        document.getElementById('resignation-modal-title').textContent = 'Edit Resignation';
                        document.getElementById('resignation-submit-text').textContent = 'Update';
                        document.getElementById('resignation-id').value = resignation.id;
                        document.getElementById('resignation-date').value = resignation.resignation_date;
                        document.getElementById('resignation-last-working-day').value = resignation.last_working_day;
                        document.getElementById('resignation-type').value = resignation.resignation_type;
                        document.getElementById('resignation-reason').value = resignation.reason || '';
                        document.getElementById('resignation-notice-period').value = resignation.notice_period_days || '';
                        document.getElementById('resignation-status').value = resignation.status;
                        document.getElementById('resignation-exit-interview').checked = resignation.exit_interview_completed == 1;
                        document.getElementById('resignation-exit-notes').value = resignation.exit_interview_notes || '';
                        document.getElementById('resignation-assets-returned').checked = resignation.assets_returned == 1;
                        document.getElementById('resignation-settlement').value = resignation.final_settlement_amount || '';
                        document.getElementById('resignation-clearance').checked = resignation.clearance_completed == 1;
                        
                        closeViewResignationModal();
                        document.getElementById('resignation-modal').classList.remove('hidden');
                    }
                });
        }

        function confirmDeleteResignation() {
            if (!currentResignationId) return;
            showConfirmModal(
                'Are you sure you want to delete this resignation record? This action cannot be undone.',
                () => {
                    deleteResignation(currentResignationId);
                },
                'Delete',
                'bg-red-600 hover:bg-red-700'
            );
        }

        function deleteResignation(resignationId) {
            if (!resignationId) return;
            
            fetch(`api/employee_resignations.php?id=${resignationId}`, {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess('Resignation deleted successfully');
                    closeViewResignationModal();
                    loadResignations();
                } else {
                    showError(data.message || 'Failed to delete resignation');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error deleting resignation');
            });
        }

        // Resignation Form Submission
        document.getElementById('resignationForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const resignationId = document.getElementById('resignation-id').value;
            const data = Object.fromEntries(formData.entries());
            
            const url = 'api/employee_resignations.php';
            const method = resignationId ? 'PUT' : 'POST';
            
            if (resignationId) {
                data.resignation_id = resignationId;
            }
            
            const fetchOptions = method === 'POST' 
                ? { method: 'POST', body: formData }
                : { 
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(data)
                };
            
            fetch(url, fetchOptions)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showSuccess(resignationId ? 'Resignation updated successfully' : 'Resignation recorded successfully');
                    closeResignationModal();
                    loadResignations();
                } else {
                    showError(data.message || 'Operation failed');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error saving resignation');
            });
        });

        
    </script>
</body>
</html>
