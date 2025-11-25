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
            case 'add_department':
                $name = sanitize($_POST['name']);
                $code = sanitize($_POST['code']);
                $description = sanitize($_POST['description']);
                $manager_id = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;
                $parent_department_id = !empty($_POST['parent_department_id']) ? (int)$_POST['parent_department_id'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $validation_errors = validateRequired(['name' => $name]);
                if (!empty($validation_errors)) {
                    setFlashMessage('error', implode(', ', $validation_errors));
                    break;
                }
                
                try {
                    $db->query("INSERT INTO departments (name, code, description, manager_id, parent_department_id, is_active) 
                               VALUES (:name, :code, :description, :manager_id, :parent_department_id, :is_active)");
                    $db->bind(':name', $name);
                    $db->bind(':code', $code);
                    $db->bind(':description', $description);
                    $db->bind(':manager_id', $manager_id);
                    $db->bind(':parent_department_id', $parent_department_id);
                    $db->bind(':is_active', $is_active);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Create', 'Department', "Added department: $name");
                    setFlashMessage('success', 'Department added successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error adding department: ' . $e->getMessage());
                }
                break;
                
            case 'add_position':
                $department_id = (int)$_POST['department_id'];
                $name = sanitize($_POST['name']);
                $code = sanitize($_POST['code']);
                $description = sanitize($_POST['description']);
                $level = sanitize($_POST['level']);
                $min_salary = !empty($_POST['min_salary']) ? (float)$_POST['min_salary'] : null;
                $max_salary = !empty($_POST['max_salary']) ? (float)$_POST['max_salary'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $validation_errors = validateRequired(['name' => $name]);
                if (!empty($validation_errors) || $department_id <= 0) {
                    setFlashMessage('error', 'Department and position name are required');
                    break;
                }
                
                try {
                    $db->query("INSERT INTO positions (department_id, name, code, description, level, min_salary, max_salary, is_active) 
                               VALUES (:dept_id, :name, :code, :description, :level, :min_salary, :max_salary, :is_active)");
                    $db->bind(':dept_id', $department_id);
                    $db->bind(':name', $name);
                    $db->bind(':code', $code);
                    $db->bind(':description', $description);
                    $db->bind(':level', $level);
                    $db->bind(':min_salary', $min_salary);
                    $db->bind(':max_salary', $max_salary);
                    $db->bind(':is_active', $is_active);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Create', 'Position', "Added position: $name");
                    setFlashMessage('success', 'Position added successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error adding position: ' . $e->getMessage());
                }
                break;
                
            case 'delete_department':
                $dept_id = (int)$_POST['dept_id'];
                
                try {
                    // Check if department has employees
                    $db->query("SELECT COUNT(*) as count FROM employees WHERE department_id = :dept_id");
                    $db->bind(':dept_id', $dept_id);
                    $emp_count = $db->single()['count'];
                    
                    if ($emp_count > 0) {
                        setFlashMessage('error', 'Cannot delete department with existing employees');
                        break;
                    }
                    
                    // Get department name for logging
                    $db->query("SELECT name FROM departments WHERE id = :dept_id");
                    $db->bind(':dept_id', $dept_id);
                    $dept = $db->single();
                    
                    if ($dept) {
                        $db->query("DELETE FROM departments WHERE id = :dept_id");
                        $db->bind(':dept_id', $dept_id);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Delete', 'Department', "Deleted department: {$dept['name']}");
                        setFlashMessage('success', 'Department deleted successfully!');
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting department: ' . $e->getMessage());
                }
                break;
                
            case 'delete_position':
                $pos_id = (int)$_POST['pos_id'];
                
                try {
                    // Check if position has employees
                    $db->query("SELECT COUNT(*) as count FROM employees WHERE position_id = :pos_id");
                    $db->bind(':pos_id', $pos_id);
                    $emp_count = $db->single()['count'];
                    
                    if ($emp_count > 0) {
                        setFlashMessage('error', 'Cannot delete position with existing employees');
                        break;
                    }
                    
                    // Get position name for logging
                    $db->query("SELECT name FROM positions WHERE id = :pos_id");
                    $db->bind(':pos_id', $pos_id);
                    $pos = $db->single();
                    
                    if ($pos) {
                        $db->query("DELETE FROM positions WHERE id = :pos_id");
                        $db->bind(':pos_id', $pos_id);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Delete', 'Position', "Deleted position: {$pos['name']}");
                        setFlashMessage('success', 'Position deleted successfully!');
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting position: ' . $e->getMessage());
                }
                break;
                
            case 'update_department':
                $dept_id = (int)$_POST['dept_id'];
                $name = sanitize($_POST['name']);
                $code = sanitize($_POST['code']);
                $description = sanitize($_POST['description']);
                $manager_id = !empty($_POST['manager_id']) ? (int)$_POST['manager_id'] : null;
                $parent_department_id = !empty($_POST['parent_department_id']) ? (int)$_POST['parent_department_id'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $validation_errors = validateRequired(['name' => $name]);
                if (!empty($validation_errors)) {
                    setFlashMessage('error', implode(', ', $validation_errors));
                    break;
                }
                
                try {
                    $db->query("UPDATE departments SET name = :name, code = :code, description = :description, 
                               manager_id = :manager_id, parent_department_id = :parent_department_id, is_active = :is_active 
                               WHERE id = :dept_id");
                    $db->bind(':name', $name);
                    $db->bind(':code', $code);
                    $db->bind(':description', $description);
                    $db->bind(':manager_id', $manager_id);
                    $db->bind(':parent_department_id', $parent_department_id);
                    $db->bind(':is_active', $is_active);
                    $db->bind(':dept_id', $dept_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Update', 'Department', "Updated department: $name");
                    setFlashMessage('success', 'Department updated successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error updating department: ' . $e->getMessage());
                }
                break;
                
            case 'update_position':
                $pos_id = (int)$_POST['pos_id'];
                $department_id = (int)$_POST['department_id'];
                $name = sanitize($_POST['name']);
                $code = sanitize($_POST['code']);
                $description = sanitize($_POST['description']);
                $level = sanitize($_POST['level']);
                $min_salary = !empty($_POST['min_salary']) ? (float)$_POST['min_salary'] : null;
                $max_salary = !empty($_POST['max_salary']) ? (float)$_POST['max_salary'] : null;
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                $validation_errors = validateRequired(['name' => $name]);
                if (!empty($validation_errors) || $department_id <= 0) {
                    setFlashMessage('error', 'Department and position name are required');
                    break;
                }
                
                try {
                    $db->query("UPDATE positions SET department_id = :dept_id, name = :name, code = :code, description = :description, 
                               level = :level, min_salary = :min_salary, max_salary = :max_salary, is_active = :is_active 
                               WHERE id = :pos_id");
                    $db->bind(':dept_id', $department_id);
                    $db->bind(':name', $name);
                    $db->bind(':code', $code);
                    $db->bind(':description', $description);
                    $db->bind(':level', $level);
                    $db->bind(':min_salary', $min_salary);
                    $db->bind(':max_salary', $max_salary);
                    $db->bind(':is_active', $is_active);
                    $db->bind(':pos_id', $pos_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Update', 'Position', "Updated position: $name");
                    setFlashMessage('success', 'Position updated successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error updating position: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: departments.php');
        exit();
    }
}

// Get all employees for manager selection
$db->query("SELECT id, CONCAT(first_name_en, ' ', last_name_en) as full_name FROM employees ORDER BY first_name_en, last_name_en");
$employees = $db->resultset();

// Get departments with position counts
$db->query("SELECT d.*, 
            CONCAT(e.first_name_en, ' ', e.last_name_en) as manager_name,
            pd.name as parent_department_name,
            COUNT(p.id) as position_count, 
            (SELECT COUNT(*) FROM employees WHERE department_id = d.id) as employee_count
            FROM departments d 
            LEFT JOIN employees e ON d.manager_id = e.id
            LEFT JOIN departments pd ON d.parent_department_id = pd.id
            LEFT JOIN positions p ON d.id = p.department_id 
            GROUP BY d.id 
            ORDER BY d.name");
$departments = $db->resultset();

// Get all positions with department names
$db->query("SELECT p.*, d.name as department_name,
            (SELECT COUNT(*) FROM employees WHERE position_id = p.id) as employee_count
            FROM positions p 
            JOIN departments d ON p.department_id = d.id 
            ORDER BY d.name, p.name");
$positions = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Departments & Positions - HR & Inventory Management System</title>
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
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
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

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Departments & Positions</h2>
                <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                    <button onclick="openModal('department-modal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center justify-center space-x-2 w-full sm:w-auto">
                        <i class="fas fa-plus"></i>
                        <span>Add Department</span>
                    </button>
                    <button onclick="openModal('position-modal')" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex items-center justify-center space-x-2 w-full sm:w-auto">
                        <i class="fas fa-plus"></i>
                        <span>Add Position</span>
                    </button>
                </div>
            </div>

            <!-- Departments Section -->
            <div class="bg-white shadow-md rounded-xl p-4 sm:p-6 mb-6">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Departments</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <?php foreach ($departments as $dept): ?>
                    <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:shadow-md transition-shadow <?php echo !$dept['is_active'] ? 'bg-gray-50 opacity-75' : ''; ?>">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex-1 min-w-0 pr-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="font-semibold text-gray-800 text-sm sm:text-base truncate"><?php echo htmlspecialchars($dept['name']); ?></h4>
                                    <?php if (!$dept['is_active']): ?>
                                    <span class="px-2 py-0.5 text-xs bg-gray-200 text-gray-600 rounded whitespace-nowrap">Inactive</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($dept['code']): ?>
                                <p class="text-xs text-gray-500 truncate">Code: <?php echo htmlspecialchars($dept['code']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="flex space-x-1 flex-shrink-0">
                                <button onclick='editDepartment(<?php echo json_encode($dept); ?>)' 
                                        class="p-1.5 sm:p-2 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded transition-colors" title="Edit Department">
                                    <i class="fas fa-edit text-xs sm:text-sm"></i>
                                </button>
                                <button onclick="deleteDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name']); ?>')" 
                                        class="p-1.5 sm:p-2 text-red-600 hover:text-red-800 hover:bg-red-50 rounded transition-colors" title="Delete Department">
                                    <i class="fas fa-trash text-xs sm:text-sm"></i>
                                </button>
                            </div>
                        </div>
                        <p class="text-gray-600 text-xs sm:text-sm mb-2 line-clamp-2"><?php echo htmlspecialchars($dept['description'] ?? 'No description'); ?></p>
                        <?php if ($dept['manager_name']): ?>
                        <p class="text-xs text-gray-500 mb-1 truncate"><i class="fas fa-user-tie mr-1"></i>Manager: <?php echo htmlspecialchars($dept['manager_name']); ?></p>
                        <?php endif; ?>
                        <?php if ($dept['parent_department_name']): ?>
                        <p class="text-xs text-gray-500 mb-2 truncate"><i class="fas fa-sitemap mr-1"></i>Parent: <?php echo htmlspecialchars($dept['parent_department_name']); ?></p>
                        <?php endif; ?>
                        <div class="flex justify-between text-xs text-gray-500 pt-2 border-t">
                            <span><i class="fas fa-briefcase mr-1"></i><?php echo $dept['position_count']; ?> positions</span>
                            <span><i class="fas fa-users mr-1"></i><?php echo $dept['employee_count']; ?> employees</span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Positions Section -->
            <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Positions</h3>
                
                <!-- Mobile Card View -->
                <div class="block lg:hidden space-y-3">
                    <?php if (empty($positions)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-briefcase text-3xl mb-2"></i>
                        <p>No positions found</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($positions as $pos): ?>
                    <div class="border border-gray-200 rounded-lg p-3 <?php echo !$pos['is_active'] ? 'bg-gray-50 opacity-75' : ''; ?>">
                        <div class="flex justify-between items-start mb-2">
                            <div class="flex-1 min-w-0 pr-2">
                                <h4 class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($pos['name']); ?></h4>
                                <?php if ($pos['code']): ?>
                                <p class="text-xs text-gray-500">Code: <?php echo htmlspecialchars($pos['code']); ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="flex space-x-1 flex-shrink-0">
                                <button onclick='editPosition(<?php echo json_encode($pos); ?>)' 
                                        class="p-1.5 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded transition-colors" title="Edit">
                                    <i class="fas fa-edit text-xs"></i>
                                </button>
                                <button onclick="deletePosition(<?php echo $pos['id']; ?>, '<?php echo htmlspecialchars($pos['name']); ?>')" 
                                        class="p-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded transition-colors" title="Delete">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            </div>
                        </div>
                        <div class="space-y-1 text-xs">
                            <p class="text-gray-600"><i class="fas fa-building w-4"></i> <?php echo htmlspecialchars($pos['department_name']); ?></p>
                            <p class="text-gray-600"><i class="fas fa-layer-group w-4"></i> <span class="px-2 py-0.5 bg-blue-100 text-blue-800 rounded"><?php echo htmlspecialchars($pos['level']); ?></span></p>
                            <?php if ($pos['min_salary'] || $pos['max_salary']): ?>
                            <p class="text-gray-600"><i class="fas fa-dollar-sign w-4"></i> 
                                <?php echo $pos['min_salary'] ? '$' . number_format($pos['min_salary'], 2) : '-'; ?> - 
                                <?php echo $pos['max_salary'] ? '$' . number_format($pos['max_salary'], 2) : '-'; ?>
                            </p>
                            <?php endif; ?>
                            <div class="flex justify-between items-center pt-2 border-t">
                                <span>
                                    <?php if ($pos['is_active']): ?>
                                    <span class="px-2 py-0.5 bg-green-100 text-green-800 rounded">Active</span>
                                    <?php else: ?>
                                    <span class="px-2 py-0.5 bg-gray-200 text-gray-600 rounded">Inactive</span>
                                    <?php endif; ?>
                                </span>
                                <span class="text-gray-500"><i class="fas fa-users mr-1"></i><?php echo $pos['employee_count']; ?> employees</span>
                            </div>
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
                                <th class="px-6 py-3 text-left">Position</th>
                                <th class="px-6 py-3 text-left">Department</th>
                                <th class="px-6 py-3 text-left">Level</th>
                                <th class="px-6 py-3 text-left">Salary Range</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Employees</th>
                                <th class="px-6 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php if (empty($positions)): ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    No positions found
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($positions as $pos): ?>
                            <tr class="hover:bg-gray-50 <?php echo !$pos['is_active'] ? 'bg-gray-50 opacity-75' : ''; ?>">
                                <td class="px-6 py-4">
                                    <div class="font-medium"><?php echo htmlspecialchars($pos['name']); ?></div>
                                    <?php if ($pos['code']): ?>
                                    <div class="text-xs text-gray-500">Code: <?php echo htmlspecialchars($pos['code']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4"><?php echo htmlspecialchars($pos['department_name']); ?></td>
                                <td class="px-6 py-4">
                                    <span class="px-2 py-1 text-xs bg-blue-100 text-blue-800 rounded"><?php echo htmlspecialchars($pos['level']); ?></span>
                                </td>
                                <td class="px-6 py-4 text-sm">
                                    <?php if ($pos['min_salary'] || $pos['max_salary']): ?>
                                        <?php echo $pos['min_salary'] ? '$' . number_format($pos['min_salary'], 2) : '-'; ?> - 
                                        <?php echo $pos['max_salary'] ? '$' . number_format($pos['max_salary'], 2) : '-'; ?>
                                    <?php else: ?>
                                        <span class="text-gray-400">Not set</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($pos['is_active']): ?>
                                    <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded">Active</span>
                                    <?php else: ?>
                                    <span class="px-2 py-1 text-xs bg-gray-200 text-gray-600 rounded">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4"><?php echo $pos['employee_count']; ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex space-x-1">
                                        <button onclick='editPosition(<?php echo json_encode($pos); ?>)' 
                                                class="p-2 text-blue-600 hover:text-blue-800 hover:bg-blue-50 rounded transition-colors" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="deletePosition(<?php echo $pos['id']; ?>, '<?php echo htmlspecialchars($pos['name']); ?>')" 
                                                class="p-2 text-red-600 hover:text-red-800 hover:bg-red-50 rounded transition-colors" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

    <!-- Add Department Modal -->
    <div id="department-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-2xl max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Add Department</h3>
                <button onclick="closeModal('department-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_department">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department Name *</label>
                        <input type="text" name="name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter department name" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department Code</label>
                        <input type="text" name="code" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="e.g., IT, HR, FIN">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter department description"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Manager</label>
                        <select name="manager_id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Manager</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Parent Department</label>
                        <select name="parent_department_id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">None (Top Level)</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="add-dept-active" class="mr-2" checked>
                    <label for="add-dept-active" class="text-sm text-gray-700">Active</label>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        Save Department
                    </button>
                    <button type="button" onclick="closeModal('department-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <div id="edit-department-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-2xl max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Edit Department</h3>
                <button onclick="closeModal('edit-department-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_department">
                <input type="hidden" name="dept_id" id="edit-dept-id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department Name *</label>
                        <input type="text" name="name" id="edit-dept-name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter department name" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department Code</label>
                        <input type="text" name="code" id="edit-dept-code" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="e.g., IT, HR, FIN">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="edit-dept-description" rows="3" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter department description"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Manager</label>
                        <select name="manager_id" id="edit-dept-manager" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Manager</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['full_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Parent Department</label>
                        <select name="parent_department_id" id="edit-dept-parent" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">None (Top Level)</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="edit-dept-active" class="mr-2">
                    <label for="edit-dept-active" class="text-sm text-gray-700">Active</label>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        Update Department
                    </button>
                    <button type="button" onclick="closeModal('edit-department-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add Position Modal -->
    <div id="position-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-2xl max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Add Position</h3>
                <button onclick="closeModal('position-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="add_position">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position Name *</label>
                        <input type="text" name="name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter position name" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position Code</label>
                        <input type="text" name="code" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="e.g., DEV-001">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                        <select name="department_id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Level</label>
                        <select name="level" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="Entry">Entry</option>
                            <option value="Junior">Junior</option>
                            <option value="Mid">Mid</option>
                            <option value="Senior">Senior</option>
                            <option value="Lead">Lead</option>
                            <option value="Manager">Manager</option>
                            <option value="Director">Director</option>
                            <option value="Executive">Executive</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter position description"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Minimum Salary</label>
                        <input type="number" name="min_salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Maximum Salary</label>
                        <input type="number" name="max_salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0.00">
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="add-pos-active" class="mr-2" checked>
                    <label for="add-pos-active" class="text-sm text-gray-700">Active</label>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex-1">
                        Save Position
                    </button>
                    <button type="button" onclick="closeModal('position-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Position Modal -->
    <div id="edit-position-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-2xl max-h-[95vh] sm:max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Edit Position</h3>
                <button onclick="closeModal('edit-position-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_position">
                <input type="hidden" name="pos_id" id="edit-pos-id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position Name *</label>
                        <input type="text" name="name" id="edit-pos-name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter position name" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position Code</label>
                        <input type="text" name="code" id="edit-pos-code" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="e.g., DEV-001">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                        <select name="department_id" id="edit-pos-department" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Level</label>
                        <select name="level" id="edit-pos-level" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="Entry">Entry</option>
                            <option value="Junior">Junior</option>
                            <option value="Mid">Mid</option>
                            <option value="Senior">Senior</option>
                            <option value="Lead">Lead</option>
                            <option value="Manager">Manager</option>
                            <option value="Director">Director</option>
                            <option value="Executive">Executive</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" id="edit-pos-description" rows="3" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter position description"></textarea>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Minimum Salary</label>
                        <input type="number" name="min_salary" id="edit-pos-min-salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Maximum Salary</label>
                        <input type="number" name="max_salary" id="edit-pos-max-salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0.00">
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="checkbox" name="is_active" id="edit-pos-active" class="mr-2">
                    <label for="edit-pos-active" class="text-sm text-gray-700">Active</label>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex-1">
                        Update Position
                    </button>
                    <button type="button" onclick="closeModal('edit-position-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modals -->
    <div id="delete-dept-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Confirm Delete</h3>
                <button onclick="closeModal('delete-dept-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <p class="text-sm sm:text-base text-gray-600 mb-6">Are you sure you want to delete this department? This action cannot be undone.</p>
            <form method="POST" class="flex space-x-2">
                <input type="hidden" name="action" value="delete_department">
                <input type="hidden" name="dept_id" id="delete-dept-id">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete
                </button>
                <button type="button" onclick="closeModal('delete-dept-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <div id="delete-pos-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-lg sm:rounded-xl p-4 sm:p-6 w-full max-w-md">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-base sm:text-lg font-semibold text-gray-800">Confirm Delete</h3>
                <button onclick="closeModal('delete-pos-modal')" class="text-gray-400 hover:text-gray-600 p-1">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>
            <p class="text-sm sm:text-base text-gray-600 mb-6">Are you sure you want to delete this position? This action cannot be undone.</p>
            <form method="POST" class="flex space-x-2">
                <input type="hidden" name="action" value="delete_position">
                <input type="hidden" name="pos_id" id="delete-pos-id">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete
                </button>
                <button type="button" onclick="closeModal('delete-pos-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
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
        }

        function deleteDepartment(deptId, deptName) {
            document.getElementById('delete-dept-id').value = deptId;
            openModal('delete-dept-modal');
        }

        function deletePosition(posId, posName) {
            document.getElementById('delete-pos-id').value = posId;
            openModal('delete-pos-modal');
        }

        function editDepartment(dept) {
            document.getElementById('edit-dept-id').value = dept.id;
            document.getElementById('edit-dept-name').value = dept.name;
            document.getElementById('edit-dept-code').value = dept.code || '';
            document.getElementById('edit-dept-description').value = dept.description || '';
            document.getElementById('edit-dept-manager').value = dept.manager_id || '';
            document.getElementById('edit-dept-parent').value = dept.parent_department_id || '';
            document.getElementById('edit-dept-active').checked = dept.is_active == 1;
            openModal('edit-department-modal');
        }

        function editPosition(pos) {
            document.getElementById('edit-pos-id').value = pos.id;
            document.getElementById('edit-pos-name').value = pos.name;
            document.getElementById('edit-pos-code').value = pos.code || '';
            document.getElementById('edit-pos-department').value = pos.department_id;
            document.getElementById('edit-pos-level').value = pos.level || 'Entry';
            document.getElementById('edit-pos-description').value = pos.description || '';
            document.getElementById('edit-pos-min-salary').value = pos.min_salary || '';
            document.getElementById('edit-pos-max-salary').value = pos.max_salary || '';
            document.getElementById('edit-pos-active').checked = pos.is_active == 1;
            openModal('edit-position-modal');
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