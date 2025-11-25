<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
        
        switch ($_POST['action']) {
            case 'add_employee':
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $date_of_birth = $_POST['date_of_birth'] ?? null;
                $gender = $_POST['gender'] ?? null;
                $nationality = sanitize($_POST['nationality'] ?? '');
                $marital_status = $_POST['marital_status'] ?? null;
                $current_address = sanitize($_POST['current_address'] ?? '');
                $branch_id = (int)$_POST['branch_id'];
                $department_id = (int)$_POST['department_id'];
                $position_id = (int)$_POST['position_id'];
                $employment_type = $_POST['employment_type'];
                $hire_date = $_POST['hire_date'];
                $salary = !empty($_POST['salary']) ? (float)$_POST['salary'] : null;
                $status = $_POST['status'];
                $work_start_time = !empty($_POST['work_start_time']) ? $_POST['work_start_time'] : '09:00:00';
                $work_end_time = !empty($_POST['work_end_time']) ? $_POST['work_end_time'] : '17:00:00';
                
                // Generate employee code
                $emp_code = generateEmployeeCode($db);
                
                try {
                    $db->query("INSERT INTO employees (employee_code, first_name_en, last_name_en, email, phone, date_of_birth, gender, nationality, marital_status, current_address, permanent_address, branch_id, department_id, position_id, employment_type, hire_date, salary, status, work_start_time, work_end_time) 
                               VALUES (:code, :fname, :lname, :email, :phone, :dob, :gender, :nationality, :marital, :curr_addr, :perm_addr, :branch, :dept, :pos, :emp_type, :hire, :salary, :status, :work_start, :work_end)");
                    $db->bind(':code', $emp_code);
                    $db->bind(':fname', $first_name);
                    $db->bind(':lname', $last_name);
                    $db->bind(':email', $email);
                    $db->bind(':phone', $phone);
                    $db->bind(':dob', $date_of_birth);
                    $db->bind(':gender', $gender);
                    $db->bind(':nationality', $nationality);
                    $db->bind(':marital', $marital_status);
                    $db->bind(':curr_addr', $current_address);
                    $db->bind(':perm_addr', $current_address); // Same as current for now
                    $db->bind(':branch', $branch_id);
                    $db->bind(':dept', $department_id);
                    $db->bind(':pos', $position_id);
                    $db->bind(':emp_type', $employment_type);
                    $db->bind(':hire', $hire_date);
                    $db->bind(':salary', $salary);
                    $db->bind(':status', $status);
                    $db->bind(':work_start', $work_start_time);
                    $db->bind(':work_end', $work_end_time);
                    $db->execute();
                    
                    $employee_id = $db->lastInsertId();
                    
                    // Log activity
                    logActivity($db, $current_user['id'], 'Create', 'Employee', $employee_id, "Added employee: $first_name $last_name ($emp_code)", $ip_address, $user_agent);
                    
                    setFlashMessage('success', 'Employee added successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error adding employee: ' . $e->getMessage());
                }
                
                header('Location: employees.php');
                exit();
                break;

                
            case 'edit_employee':
                $emp_id = (int)$_POST['emp_id'];
                $first_name = sanitize($_POST['first_name']);
                $last_name = sanitize($_POST['last_name']);
                $email = sanitize($_POST['email']);
                $phone = sanitize($_POST['phone']);
                $date_of_birth = $_POST['date_of_birth'] ?? null;
                $gender = $_POST['gender'] ?? null;
                $nationality = sanitize($_POST['nationality'] ?? '');
                $marital_status = $_POST['marital_status'] ?? null;
                $current_address = sanitize($_POST['current_address'] ?? '');
                $branch_id = (int)$_POST['branch_id'];
                $department_id = (int)$_POST['department_id'];
                $position_id = (int)$_POST['position_id'];
                $employment_type = $_POST['employment_type'];
                $hire_date = $_POST['hire_date'];
                $salary = !empty($_POST['salary']) ? (float)$_POST['salary'] : null;
                $status = $_POST['status'];
                $work_start_time = !empty($_POST['work_start_time']) ? $_POST['work_start_time'] : '09:00:00';
                $work_end_time = !empty($_POST['work_end_time']) ? $_POST['work_end_time'] : '17:00:00';
                
                try {
                    $db->query("UPDATE employees SET first_name_en = :fname, last_name_en = :lname, email = :email, phone = :phone, date_of_birth = :dob, gender = :gender, nationality = :nationality, marital_status = :marital, current_address = :curr_addr, permanent_address = :perm_addr, branch_id = :branch, department_id = :dept, position_id = :pos, employment_type = :emp_type, hire_date = :hire, salary = :salary, status = :status, work_start_time = :work_start, work_end_time = :work_end WHERE id = :emp_id");
                    $db->bind(':fname', $first_name);
                    $db->bind(':lname', $last_name);
                    $db->bind(':email', $email);
                    $db->bind(':phone', $phone);
                    $db->bind(':dob', $date_of_birth);
                    $db->bind(':gender', $gender);
                    $db->bind(':nationality', $nationality);
                    $db->bind(':marital', $marital_status);
                    $db->bind(':curr_addr', $current_address);
                    $db->bind(':perm_addr', $current_address);
                    $db->bind(':branch', $branch_id);
                    $db->bind(':dept', $department_id);
                    $db->bind(':pos', $position_id);
                    $db->bind(':emp_type', $employment_type);
                    $db->bind(':hire', $hire_date);
                    $db->bind(':salary', $salary);
                    $db->bind(':status', $status);
                    $db->bind(':work_start', $work_start_time);
                    $db->bind(':work_end', $work_end_time);
                    $db->bind(':emp_id', $emp_id);
                    $db->execute();
                    
                    // Log activity
                    logActivity($db, $current_user['id'], 'Update', 'Employee', $emp_id, "Updated employee: $first_name $last_name (ID: $emp_id)", $ip_address, $user_agent);
                    
                    setFlashMessage('success', 'Employee updated successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error updating employee: ' . $e->getMessage());
                }
                
                header('Location: employees.php');
                exit();
                break;
                
            case 'delete_employee':
                $emp_id = (int)$_POST['emp_id'];
                
                try {
                    // Get employee name for logging
                    $db->query("SELECT employee_code, first_name_en, last_name_en FROM employees WHERE id = :emp_id");
                    $db->bind(':emp_id', $emp_id);
                    $employee = $db->single();
                    
                    if ($employee) {
                        // Check for dependencies before deletion
                        $dependencies = [];
                        
                        // Check asset assignments assigned BY this employee
                        $db->query("SELECT COUNT(*) as count FROM asset_assignments WHERE assigned_by = :emp_id");
                        $db->bind(':emp_id', $emp_id);
                        $assigned_by_count = $db->single()['count'];
                        if ($assigned_by_count > 0) {
                            $dependencies[] = "$assigned_by_count asset assignment(s) created by this employee";
                        }
                        
                        // Check asset assignments returned TO this employee
                        $db->query("SELECT COUNT(*) as count FROM asset_assignments WHERE returned_to = :emp_id");
                        $db->bind(':emp_id', $emp_id);
                        $returned_to_count = $db->single()['count'];
                        if ($returned_to_count > 0) {
                            $dependencies[] = "$returned_to_count asset return(s) to this employee";
                        }
                        
                        // Check if employee is a department manager
                        $db->query("SELECT COUNT(*) as count FROM departments WHERE manager_id = :emp_id");
                        $db->bind(':emp_id', $emp_id);
                        $manager_count = $db->single()['count'];
                        if ($manager_count > 0) {
                            $dependencies[] = "$manager_count department(s) managed by this employee";
                        }
                        
                        // Check employee movements approved by this employee
                        $db->query("SELECT COUNT(*) as count FROM employee_movements WHERE approved_by = :emp_id");
                        $db->bind(':emp_id', $emp_id);
                        $movements_count = $db->single()['count'];
                        if ($movements_count > 0) {
                            $dependencies[] = "$movements_count employee movement(s) approved by this employee";
                        }
                        
                        // Check resignations approved by this employee
                        $db->query("SELECT COUNT(*) as count FROM resignations WHERE approved_by = :emp_id");
                        $db->bind(':emp_id', $emp_id);
                        $resignations_count = $db->single()['count'];
                        if ($resignations_count > 0) {
                            $dependencies[] = "$resignations_count resignation(s) approved by this employee";
                        }
                        
                        // If there are dependencies, show error
                        if (!empty($dependencies)) {
                            $dep_list = implode(', ', $dependencies);
                            setFlashMessage('error', "Cannot delete employee. This employee has related records: $dep_list. Please reassign or remove these records first, or change employee status to 'Resigned' or 'Terminated' instead.");
                        } else {
                            // Safe to delete - no dependencies
                            $db->query("DELETE FROM employees WHERE id = :emp_id");
                            $db->bind(':emp_id', $emp_id);
                            $db->execute();
                            
                            // Log activity
                            logActivity($db, $current_user['id'], 'Delete', 'Employee', $emp_id, "Deleted employee: {$employee['first_name_en']} {$employee['last_name_en']} ({$employee['employee_code']})", $ip_address, $user_agent);
                            
                            setFlashMessage('success', 'Employee deleted successfully!');
                        }
                    } else {
                        setFlashMessage('error', 'Employee not found.');
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting employee: ' . $e->getMessage());
                }
                
                header('Location: employees.php');
                exit();
                break;
        }
    }
}

// Get departments for dropdown
$db->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");
$departments = $db->resultset();

// Get positions for dropdown
$db->query("SELECT p.*, d.name as department_name FROM positions p JOIN departments d ON p.department_id = d.id WHERE p.is_active = 1 ORDER BY d.name, p.name");
$positions = $db->resultset();

// Get branches for dropdown
$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employees - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6">
            <?php if (hasFlashMessage('success')): ?>
            <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i><?php echo getFlashMessage('success'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Employee Management</h2>
                    <a href="employee_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center justify-center space-x-2 text-sm sm:text-base">
                        <i class="fas fa-plus"></i>
                        <span>Add Employee</span>
                    </a>
                </div>
            </div>

            <!-- Search and Filter Bar -->
            <div class="bg-white shadow-md rounded-xl p-4 sm:p-6 mb-6">
                <div class="flex flex-col space-y-4">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="Search employees..." class="border border-gray-300 rounded-lg p-2 w-full text-sm focus:ring-2 focus:ring-blue-400 focus:border-transparent pr-10">
                        <div id="searchSpinner" class="absolute right-3 top-1/2 transform -translate-y-1/2 hidden">
                            <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <select id="departmentFilter" class="border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Departments</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select id="statusFilter" class="border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Status</option>
                            <option value="Active">Active</option>
                            <option value="Resigned">Resigned</option>
                            <option value="Terminated">Terminated</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Probation">Probation</option>
                        </select>
                        <button onclick="clearSearch()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg text-sm col-span-2 sm:col-span-1" title="Clear Search">
                            <i class="fas fa-times mr-2"></i>Clear
                        </button>
                    </div>
                </div>
            </div>

            <!-- View Toggle -->
            <div class="flex justify-end mb-4">
                <div class="inline-flex rounded-lg border border-gray-300 bg-white">
                    <button id="cardViewBtn" onclick="switchView('card')" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 rounded-l-lg border-r border-gray-300 bg-blue-50 text-blue-600">
                        <i class="fas fa-th-large mr-1 sm:mr-2"></i><span class="hidden sm:inline">Cards</span>
                    </button>
                    <button id="tableViewBtn" onclick="switchView('table')" class="px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-gray-700 hover:bg-gray-50 rounded-r-lg">
                        <i class="fas fa-table mr-1 sm:mr-2"></i><span class="hidden sm:inline">Table</span>
                    </button>
                </div>
            </div>

            <!-- Employee Cards View -->
            <div id="employeeCardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Populated by JavaScript -->
            </div>

            <!-- Employee Table View -->
            <div id="employeeTableView" class="bg-white shadow-md rounded-xl overflow-hidden hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-gray-700">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-3 text-left">Code</th>
                                <th class="px-6 py-3 text-left">Name</th>
                                <th class="px-6 py-3 text-left">Email</th>
                                <th class="px-6 py-3 text-left">Department</th>
                                <th class="px-6 py-3 text-left">Position</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="employeeTableBody" class="divide-y divide-gray-200">
                            <!-- Populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div id="paginationContainer" class="flex items-center justify-between mt-6 hidden">
                <div id="paginationInfo" class="text-sm text-gray-700"></div>
                <div id="paginationButtons" class="flex space-x-2"></div>
            </div>
        </main>
    </div>


    <?php include 'includes/employee_modals.php'; ?>

    <script>
        let currentEmployeeId = null;
        let currentView = 'card'; // Default view
        
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
            if (modalId === 'employee-modal') {
                document.querySelector('input[name="hire_date"]').value = new Date().toISOString().split('T')[0];
            }
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        function deleteEmployee(empId) {
            document.getElementById('delete-emp-id').value = empId;
            openModal('delete-modal');
        }

        function switchView(view) {
            currentView = view;
            const cardView = document.getElementById('employeeCardsView');
            const tableView = document.getElementById('employeeTableView');
            const cardBtn = document.getElementById('cardViewBtn');
            const tableBtn = document.getElementById('tableViewBtn');

            if (view === 'card') {
                cardView.classList.remove('hidden');
                tableView.classList.add('hidden');
                cardBtn.classList.add('bg-blue-50', 'text-blue-600');
                cardBtn.classList.remove('text-gray-700');
                tableBtn.classList.remove('bg-blue-50', 'text-blue-600');
                tableBtn.classList.add('text-gray-700');
            } else {
                cardView.classList.add('hidden');
                tableView.classList.remove('hidden');
                tableBtn.classList.add('bg-blue-50', 'text-blue-600');
                tableBtn.classList.remove('text-gray-700');
                cardBtn.classList.remove('bg-blue-50', 'text-blue-600');
                cardBtn.classList.add('text-gray-700');
            }
            
            // Save preference to localStorage
            localStorage.setItem('employeeViewPreference', view);
        }

        function viewEmployeeDetails(empId) {
            window.location.href = `employee_details.php?id=${empId}`;
        }

        function viewEmployee(empId) {
            fetch(`get_employee.php?id=${empId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const emp = data.employee;
                        currentEmployeeId = emp.id;
                        document.getElementById('employee-details').innerHTML = `
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                        <i class="fas fa-user mr-2 text-blue-600"></i>Personal Information
                                    </h4>
                                    <div class="space-y-2 text-sm">
                                        <div><span class="font-medium">Employee Code:</span> ${emp.employee_code}</div>
                                        <div><span class="font-medium">Name:</span> ${emp.first_name_en} ${emp.last_name_en}</div>
                                        <div><span class="font-medium">Email:</span> ${emp.email || 'N/A'}</div>
                                        <div><span class="font-medium">Phone:</span> ${emp.phone || 'N/A'}</div>
                                        <div><span class="font-medium">Date of Birth:</span> ${emp.date_of_birth || 'N/A'}</div>
                                        <div><span class="font-medium">Gender:</span> ${emp.gender || 'N/A'}</div>
                                        <div><span class="font-medium">Nationality:</span> ${emp.nationality || 'N/A'}</div>
                                        <div><span class="font-medium">Marital Status:</span> ${emp.marital_status || 'N/A'}</div>
                                    </div>
                                </div>
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <h4 class="font-semibold text-gray-800 mb-3 flex items-center">
                                        <i class="fas fa-briefcase mr-2 text-green-600"></i>Employment Information
                                    </h4>
                                    <div class="space-y-2 text-sm">
                                        <div><span class="font-medium">Branch:</span> ${emp.branch_name || 'N/A'}</div>
                                        <div><span class="font-medium">Department:</span> ${emp.department_name || 'N/A'}</div>
                                        <div><span class="font-medium">Position:</span> ${emp.position_name || 'N/A'}</div>
                                        <div><span class="font-medium">Employment Type:</span> ${emp.employment_type}</div>
                                        <div><span class="font-medium">Hire Date:</span> ${emp.hire_date}</div>
                                        <div><span class="font-medium">Salary:</span> ${emp.salary ? '$' + parseFloat(emp.salary).toFixed(2) : 'N/A'}</div>
                                        <div><span class="font-medium">Status:</span> ${getStatusBadgeHtml(emp.status)}</div>
                                    </div>
                                </div>
                            </div>
                            ${emp.current_address ? `
                            <div class="bg-gray-50 p-4 rounded-lg mt-4">
                                <h4 class="font-semibold text-gray-800 mb-2 flex items-center">
                                    <i class="fas fa-map-marker-alt mr-2 text-red-600"></i>Address
                                </h4>
                                <p class="text-sm text-gray-700">${emp.current_address}</p>
                            </div>
                            ` : ''}
                        `;
                        openModal('view-employee-modal');
                    } else {
                        alert('Error loading employee details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading employee details');
                });
        }

        function editEmployee(empId) {
            window.location.href = `employee_edit.php?id=${empId}`;
        }

        function editEmployeeFromView() {
            closeModal('view-employee-modal');
            if (currentEmployeeId) {
                editEmployee(currentEmployeeId);
            }
        }

        // Search functionality
        let searchTimeout;
        let currentPage = 1;

        document.addEventListener('DOMContentLoaded', function() {
            // Restore view preference
            const savedView = localStorage.getItem('employeeViewPreference') || 'card';
            switchView(savedView);
            
            performSearch();

            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentPage = 1;
                    performSearch();
                }, 300);
            });

            document.getElementById('departmentFilter').addEventListener('change', function() {
                currentPage = 1;
                performSearch();
            });

            document.getElementById('statusFilter').addEventListener('change', function() {
                currentPage = 1;
                performSearch();
            });

            // Department-Position filtering
            document.getElementById('add-department').addEventListener('change', function() {
                filterPositionsByDepartment(this.value, document.getElementById('add-position'));
            });

            document.getElementById('edit-department').addEventListener('change', function() {
                filterPositionsByDepartment(this.value, document.getElementById('edit-position'));
            });
        });

        function performSearch(page = 1) {
            const searchInput = document.getElementById('searchInput');
            const departmentFilter = document.getElementById('departmentFilter');
            const statusFilter = document.getElementById('statusFilter');
            const spinner = document.getElementById('searchSpinner');
            const tableBody = document.getElementById('employeeTableBody');

            spinner.classList.remove('hidden');
            
            const params = new URLSearchParams({
                search: searchInput.value,
                department: departmentFilter.value,
                status: statusFilter.value,
                page: page
            });

            fetch(`search_employees.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    spinner.classList.add('hidden');
                    
                    if (data.success) {
                        displayEmployees(data.employees);
                        displayPagination(data.pagination);
                        currentPage = data.pagination.current_page;
                    } else {
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-red-500">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    Error: ${data.error}
                                </td>
                            </tr>
                        `;
                    }
                })
                .catch(error => {
                    spinner.classList.add('hidden');
                    console.error('Search error:', error);
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-red-500">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Error loading employees. Please try again.
                            </td>
                        </tr>
                    `;
                });
        }

        function displayEmployees(employees) {
            const cardsView = document.getElementById('employeeCardsView');
            const tableBody = document.getElementById('employeeTableBody');
            
            if (employees.length === 0) {
                cardsView.innerHTML = `
                    <div class="col-span-full text-center py-12 text-gray-500">
                        <i class="fas fa-search text-4xl mb-4"></i>
                        <p class="text-lg">No employees found</p>
                    </div>
                `;
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <i class="fas fa-search mr-2"></i>
                            No employees found
                        </td>
                    </tr>
                `;
                return;
            }

            // Render Cards
            cardsView.innerHTML = employees.map(employee => `
                <div class="bg-white rounded-xl shadow-md hover:shadow-lg transition-shadow overflow-hidden">
                    <div class="p-6">
                        <div class="flex items-start justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                ${employee.photo_url ? `
                                    <img src="${escapeHtml(employee.photo_url)}" alt="Photo" class="w-12 h-12 rounded-full object-cover border-2 border-gray-200">
                                ` : `
                                    <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold text-lg">
                                        ${escapeHtml(employee.first_name_en.charAt(0))}${escapeHtml(employee.last_name_en.charAt(0))}
                                    </div>
                                `}
                                <div>
                                    <h3 class="font-semibold text-gray-800 text-lg">${escapeHtml(employee.first_name_en)} ${escapeHtml(employee.last_name_en)}</h3>
                                    <p class="text-sm text-gray-500">${escapeHtml(employee.employee_code)}</p>
                                </div>
                            </div>
                            ${getStatusBadgeHtml(employee.status)}
                        </div>
                        
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-envelope w-5 text-gray-400"></i>
                                <span class="ml-2 truncate">${escapeHtml(employee.email || 'N/A')}</span>
                            </div>
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-building w-5 text-gray-400"></i>
                                <span class="ml-2">${escapeHtml(employee.department_name)}</span>
                            </div>
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-briefcase w-5 text-gray-400"></i>
                                <span class="ml-2">${escapeHtml(employee.position_name)}</span>
                            </div>
                            ${employee.branch_name ? `
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-map-marker-alt w-5 text-gray-400"></i>
                                <span class="ml-2">${escapeHtml(employee.branch_name)}</span>
                            </div>
                            ` : ''}
                        </div>
                        
                        <div class="flex space-x-2 pt-4 border-t border-gray-200">
                            <button onclick="viewEmployeeDetails(${employee.id})" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg text-sm font-medium transition-colors">
                                <i class="fas fa-eye mr-1"></i>View Details
                            </button>
                            <button onclick="editEmployee(${employee.id})" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2 rounded-lg text-sm transition-colors" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteEmployee(${employee.id})" class="bg-gray-100 hover:bg-red-50 text-red-600 px-3 py-2 rounded-lg text-sm transition-colors" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `).join('');

            // Render Table
            tableBody.innerHTML = employees.map(employee => `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 font-medium">${escapeHtml(employee.employee_code)}</td>
                    <td class="px-6 py-4">${escapeHtml(employee.first_name_en)} ${escapeHtml(employee.last_name_en)}</td>
                    <td class="px-6 py-4 text-sm">${escapeHtml(employee.email || '')}</td>
                    <td class="px-6 py-4">${escapeHtml(employee.department_name)}</td>
                    <td class="px-6 py-4">${escapeHtml(employee.position_name)}</td>
                    <td class="px-6 py-4">${getStatusBadgeHtml(employee.status)}</td>
                    <td class="px-6 py-4">
                        <div class="flex space-x-2">
                            <button onclick="viewEmployeeDetails(${employee.id})" class="text-blue-600 hover:text-blue-800" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="editEmployee(${employee.id})" class="text-green-600 hover:text-green-800" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteEmployee(${employee.id})" class="text-red-600 hover:text-red-800" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        function displayPagination(pagination) {
            const container = document.getElementById('paginationContainer');
            const info = document.getElementById('paginationInfo');
            const buttons = document.getElementById('paginationButtons');

            if (pagination.total_pages <= 1) {
                container.classList.add('hidden');
                return;
            }

            container.classList.remove('hidden');
            
            const start = pagination.offset + 1;
            const end = Math.min(pagination.offset + pagination.records_per_page, pagination.total_records);
            info.textContent = `Showing ${start} to ${end} of ${pagination.total_records} results`;

            let buttonsHtml = '';
            
            if (pagination.current_page > 1) {
                buttonsHtml += `<button onclick="performSearch(${pagination.current_page - 1})" class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Previous</button>`;
            }

            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
            
            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === pagination.current_page;
                buttonsHtml += `<button onclick="performSearch(${i})" class="px-3 py-2 text-sm ${isActive ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50'} rounded-lg">${i}</button>`;
            }

            if (pagination.current_page < pagination.total_pages) {
                buttonsHtml += `<button onclick="performSearch(${pagination.current_page + 1})" class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Next</button>`;
            }

            buttons.innerHTML = buttonsHtml;
        }

        function getStatusBadgeHtml(status) {
            const badges = {
                'Active': 'bg-green-100 text-green-800',
                'Resigned': 'bg-red-100 text-red-800',
                'Terminated': 'bg-red-100 text-red-800',
                'On Leave': 'bg-blue-100 text-blue-800',
                'Probation': 'bg-yellow-100 text-yellow-800'
            };
            const badgeClass = badges[status] || 'bg-gray-100 text-gray-800';
            return `<span class="px-2 py-1 text-xs font-medium ${badgeClass} rounded-full">${status}</span>`;
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('departmentFilter').value = '';
            document.getElementById('statusFilter').value = '';
            currentPage = 1;
            performSearch();
        }

        function filterPositionsByDepartment(departmentId, positionSelect) {
            const allOptions = positionSelect.querySelectorAll('option');
            positionSelect.value = '';
            
            allOptions.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                    return;
                }
                
                const optionDepartmentId = option.getAttribute('data-department');
                if (departmentId === '' || optionDepartmentId === departmentId) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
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
