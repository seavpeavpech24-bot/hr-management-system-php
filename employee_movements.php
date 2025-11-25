<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Get all employees for dropdown
$db->query("SELECT id, employee_code, first_name_en, last_name_en, department_id 
            FROM employees 
            WHERE status = 'Active' 
            ORDER BY first_name_en, last_name_en");
$employees = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Movements - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6">
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Employee Movements</h1>
                        <p class="text-sm sm:text-base text-gray-600">Track transfers, promotions, and position changes</p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="openTypeSummaryModal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 sm:px-4 py-2 rounded-lg text-sm sm:text-base border border-gray-300" title="View Movement Types Guide">
                            <i class="fas fa-info-circle mr-1 sm:mr-2"></i><span class="hidden sm:inline">Types</span>
                        </button>
                        <div class="flex bg-gray-200 rounded-lg p-1">
                            <button onclick="switchView('list')" id="view-list-btn" class="px-3 py-1 rounded text-gray-600">
                                <i class="fas fa-list"></i>
                            </button>
                            <button onclick="switchView('card')" id="view-card-btn" class="px-3 py-1 rounded bg-white shadow text-blue-600">
                                <i class="fas fa-th-large"></i>
                            </button>
                        </div>
                        <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base">
                            <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Add </span>Movement
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employee</label>
                        <select id="employee-filter" onchange="loadMovements()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Employees</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Movement Type</label>
                        <select id="type-filter" onchange="loadMovements()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Types</option>
                            <option value="Promotion">Promotion</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Salary Change">Salary Change</option>
                            <option value="Position Change">Position Change</option>
                            <option value="Department Change">Department Change</option>
                            <option value="Branch Transfer">Branch Transfer</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <input type="text" id="search-input" onkeyup="loadMovements()" placeholder="Search..." class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div id="list-view" class="hidden bg-white rounded-xl shadow-md overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-gray-200">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800">Movement History</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">From</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">To</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="movements-table-body" class="bg-white divide-y divide-gray-200">
                            <tr>
                                <td colspan="6" class="px-3 sm:px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                                    <p>Loading movements...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card View -->
            <div id="card-view">
                <div id="movements-card-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <!-- Cards will be loaded here -->
                </div>
            </div>
        </main>
    </div>

    <!-- Add Movement Modal -->
    <div id="add-movement-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Add Employee Movement</h3>
                <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="add-movement-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employee *</label>
                        <select name="employee_id" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Movement Type *</label>
                        <select name="movement_type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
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
                        <input type="date" name="effective_date" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Approved By</label>
                        <select name="approved_by" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Approver</option>
                            <option value="<?php echo $current_user['id']; ?>"><?php echo htmlspecialchars($current_user['username']); ?></option>
                        </select>
                    </div>
                </div>

                <div class="border-t pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">From (Current)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="from_department_id" id="from-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Department</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                            <select name="from_position_id" id="from-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Position</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                            <select name="from_branch_id" id="from-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                            <input type="number" name="from_salary" id="add-from-salary" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type</label>
                            <select name="from_employment_type" id="add-from-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Type</option>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Intern">Intern</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="border-t pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">To (New)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="to_department_id" id="to-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Department</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                            <select name="to_position_id" id="to-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Position</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                            <select name="to_branch_id" id="to-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                            <input type="number" name="to_salary" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type</label>
                            <select name="to_employment_type" id="add-to-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Type</option>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Intern">Intern</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason *</label>
                    <textarea name="reason" required rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeAddModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Save Movement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Movement Modal (Unified with Add) -->
    <div id="edit-movement-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-3xl mx-4 max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 id="edit-modal-title" class="text-lg font-semibold text-gray-800">Edit Employee Movement</h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="edit-movement-form" class="space-y-4">
                <input type="hidden" name="movement_id" id="edit-movement-id">
                <input type="hidden" name="employee_id" id="edit-employee-id">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employee</label>
                        <input type="text" id="edit-employee-name" readonly class="w-full border border-gray-300 rounded-lg p-2 bg-gray-50 text-gray-600">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Movement Type *</label>
                        <select name="movement_type" id="edit-movement-type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Promotion">Promotion</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Salary Change">Salary Change</option>
                            <option value="Position Change">Position Change</option>
                            <option value="Department Change">Department Change</option>
                            <option value="Branch Transfer">Branch Transfer</option>
                            <option value="Demotion">Demotion</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Effective Date *</label>
                        <input type="date" name="effective_date" id="edit-effective-date" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Approved By</label>
                        <select name="approved_by" id="edit-approved-by" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Approver</option>
                        </select>
                    </div>
                </div>

                <div class="border-t pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">From (Current)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                            <select name="from_branch_id" id="edit-from-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="from_department_id" id="edit-from-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Department</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                            <select name="from_position_id" id="edit-from-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Position</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                            <input type="number" name="from_salary" id="edit-from-salary" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type</label>
                            <select name="from_employment_type" id="edit-from-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Type</option>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Intern">Intern</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="border-t pt-4">
                    <h4 class="font-semibold text-gray-700 mb-3">To (New)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch</label>
                            <select name="to_branch_id" id="edit-to-branch" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department</label>
                            <select name="to_department_id" id="edit-to-department" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Department</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position</label>
                            <select name="to_position_id" id="edit-to-position" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Position</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                            <input type="number" name="to_salary" id="edit-to-salary" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type</label>
                            <select name="to_employment_type" id="edit-to-employment-type" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Type</option>
                                <option value="Full-time">Full-time</option>
                                <option value="Part-time">Part-time</option>
                                <option value="Contract">Contract</option>
                                <option value="Intern">Intern</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                    <textarea name="reason" id="edit-reason" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" id="edit-notes" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>

                <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i><span id="edit-submit-text">Update</span> Movement
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Movement Modal -->
    <div id="view-movement-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-2xl mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Movement Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="movementDetails" class="space-y-4">
                <!-- Movement details will be loaded here -->
            </div>
            <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200 mt-4">
                <button onclick="closeViewModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Movement Type Summary Modal -->
    <div id="type-summary-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-xl p-4 sm:p-6 w-full max-w-4xl mx-auto max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-start mb-4 sm:mb-6">
                <div class="flex-1">
                    <h3 class="text-lg sm:text-xl font-semibold text-gray-800">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>Movement Types Guide
                    </h3>
                    <p class="text-xs sm:text-sm text-gray-600 mt-1 hidden sm:block">Understanding different types of employee movements</p>
                </div>
                <button onclick="closeTypeSummaryModal()" class="text-gray-400 hover:text-gray-600 ml-2 flex-shrink-0">
                    <i class="fas fa-times text-lg sm:text-xl"></i>
                </button>
            </div>
            
            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse min-w-[700px]">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border border-gray-300 px-3 py-2 text-left text-xs font-semibold text-gray-700">Type</th>
                            <th class="border border-gray-300 px-2 py-2 text-center text-xs font-semibold text-gray-700">Position</th>
                            <th class="border border-gray-300 px-2 py-2 text-center text-xs font-semibold text-gray-700">Department</th>
                            <th class="border border-gray-300 px-2 py-2 text-center text-xs font-semibold text-gray-700">Branch</th>
                            <th class="border border-gray-300 px-2 py-2 text-center text-xs font-semibold text-gray-700">Salary</th>
                            <th class="border border-gray-300 px-3 py-2 text-left text-xs font-semibold text-gray-700">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800 whitespace-nowrap">
                                    <i class="fas fa-arrow-up mr-1"></i>Promotion
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Higher role and pay</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 whitespace-nowrap">
                                    <i class="fas fa-exchange-alt mr-1"></i>Transfer
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <span class="text-xs text-gray-600">✅/❌</span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <span class="text-xs text-gray-600">✅/❌</span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Same level, new place/unit</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800 whitespace-nowrap">
                                    <i class="fas fa-dollar-sign mr-1"></i>Salary Change
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Pay adjustment only</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800 whitespace-nowrap">
                                    <i class="fas fa-user-tag mr-1"></i>Position Change
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <span class="text-xs text-gray-600">✅/❌</span>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Same level or lateral move</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-cyan-100 text-cyan-800 whitespace-nowrap">
                                    <i class="fas fa-building mr-1"></i>Department Change
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Change of department only</td>
                        </tr>
                        <tr class="hover:bg-gray-50">
                            <td class="border border-gray-300 px-3 py-2">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-teal-100 text-teal-800 whitespace-nowrap">
                                    <i class="fas fa-map-marker-alt mr-1"></i>Branch Transfer
                                </span>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-check-circle text-green-600"></i>
                            </td>
                            <td class="border border-gray-300 px-2 py-2 text-center">
                                <i class="fas fa-times-circle text-gray-400"></i>
                            </td>
                            <td class="border border-gray-300 px-3 py-2 text-xs text-gray-700">Move to another branch</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile Card View -->
            <div class="md:hidden space-y-3">
                <div class="bg-white border-2 border-green-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                            <i class="fas fa-arrow-up mr-1"></i>Promotion
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                        <div><span class="text-gray-500">Department:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Branch:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Salary:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Higher role and pay</p>
                </div>

                <div class="bg-white border-2 border-blue-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">
                            <i class="fas fa-exchange-alt mr-1"></i>Transfer
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Department:</span> <span class="text-xs">✅/❌</span></div>
                        <div><span class="text-gray-500">Branch:</span> <span class="text-xs">✅/❌</span></div>
                        <div><span class="text-gray-500">Salary:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Same level, new place/unit</p>
                </div>

                <div class="bg-white border-2 border-purple-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-purple-100 text-purple-800">
                            <i class="fas fa-dollar-sign mr-1"></i>Salary Change
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Department:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Branch:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Salary:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Pay adjustment only</p>
                </div>

                <div class="bg-white border-2 border-indigo-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 text-indigo-800">
                            <i class="fas fa-user-tag mr-1"></i>Position Change
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                        <div><span class="text-gray-500">Department:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Branch:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Salary:</span> <span class="text-xs">✅/❌</span></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Same level or lateral move</p>
                </div>

                <div class="bg-white border-2 border-cyan-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-cyan-100 text-cyan-800">
                            <i class="fas fa-building mr-1"></i>Department Change
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Department:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                        <div><span class="text-gray-500">Branch:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Salary:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Change of department only</p>
                </div>

                <div class="bg-white border-2 border-teal-200 rounded-lg p-3">
                    <div class="flex items-center justify-between mb-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-teal-100 text-teal-800">
                            <i class="fas fa-map-marker-alt mr-1"></i>Branch Transfer
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                        <div><span class="text-gray-500">Position:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Department:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                        <div><span class="text-gray-500">Branch:</span> <i class="fas fa-check-circle text-green-600"></i></div>
                        <div><span class="text-gray-500">Salary:</span> <i class="fas fa-times-circle text-gray-400"></i></div>
                    </div>
                    <p class="text-xs text-gray-600 italic">Move to another branch</p>
                </div>
            </div>
            
            <div class="mt-4 sm:mt-6 p-3 sm:p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-start">
                    <i class="fas fa-lightbulb text-blue-600 text-base sm:text-lg mr-2 sm:mr-3 mt-1 flex-shrink-0"></i>
                    <div class="text-xs sm:text-sm text-gray-700">
                        <p class="font-semibold text-blue-900 mb-1 sm:mb-2">Legend:</p>
                        <ul class="space-y-0.5 sm:space-y-1">
                            <li><i class="fas fa-check-circle text-green-600 mr-1 sm:mr-2"></i>Always applies</li>
                            <li><i class="fas fa-times-circle text-gray-400 mr-1 sm:mr-2"></i>Does not apply</li>
                            <li><span class="text-xs mr-1 sm:mr-2">✅/❌</span>May or may not apply</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="flex justify-end mt-4 sm:mt-6">
                <button onclick="closeTypeSummaryModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base">
                    <i class="fas fa-check mr-2"></i>Got it
                </button>
            </div>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div id="confirm-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-full bg-yellow-100 flex items-center justify-center mr-4">
                    <i class="fas fa-exclamation-triangle text-yellow-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">Confirm Action</h3>
                </div>
            </div>
            <p id="confirm-message" class="text-gray-600 mb-6">Are you sure you want to proceed?</p>
            <div class="flex justify-end space-x-2">
                <button onclick="closeConfirmModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
                <button id="confirm-action-btn" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">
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
        let dropdownOptions = {};
        let allMovements = [];
        let currentView = 'card';

        // Load dropdown options and movements on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadDropdownOptions();
            loadMovements();
        });

        function loadDropdownOptions() {
            return fetch('api/employee_movements.php?action=options')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        dropdownOptions = data;
                        populateDropdowns();
                    }
                    return data;
                })
                .catch(error => {
                    console.error('Error loading options:', error);
                    throw error;
                });
        }

        function switchView(view) {
            currentView = view;
            if (view === 'list') {
                document.getElementById('list-view').classList.remove('hidden');
                document.getElementById('card-view').classList.add('hidden');
                document.getElementById('view-list-btn').classList.add('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-list-btn').classList.remove('text-gray-600');
                document.getElementById('view-card-btn').classList.remove('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-card-btn').classList.add('text-gray-600');
            } else {
                document.getElementById('list-view').classList.add('hidden');
                document.getElementById('card-view').classList.remove('hidden');
                document.getElementById('view-card-btn').classList.add('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-card-btn').classList.remove('text-gray-600');
                document.getElementById('view-list-btn').classList.remove('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-list-btn').classList.add('text-gray-600');
            }
            displayMovements(allMovements);
        }

        function populateDropdowns() {
            // Populate branches
            const branchSelects = ['from-branch', 'to-branch', 'edit-from-branch', 'edit-to-branch'];
            branchSelects.forEach(id => {
                const select = document.getElementById(id);
                if (select) {
                    select.innerHTML = '<option value="">Select Branch</option>';
                    dropdownOptions.branches.forEach(branch => {
                        select.innerHTML += `<option value="${branch.id}">${escapeHtml(branch.name)}</option>`;
                    });
                }
            });

            // Populate departments
            const deptSelects = ['from-department', 'to-department', 'edit-from-department', 'edit-to-department'];
            deptSelects.forEach(id => {
                const select = document.getElementById(id);
                if (select) {
                    select.innerHTML = '<option value="">Select Department</option>';
                    dropdownOptions.departments.forEach(dept => {
                        select.innerHTML += `<option value="${dept.id}">${escapeHtml(dept.name)}</option>`;
                    });
                }
            });

            // Populate positions
            const posSelects = ['from-position', 'to-position', 'edit-from-position', 'edit-to-position'];
            posSelects.forEach(id => {
                const select = document.getElementById(id);
                if (select) {
                    select.innerHTML = '<option value="">Select Position</option>';
                    dropdownOptions.positions.forEach(pos => {
                        select.innerHTML += `<option value="${pos.id}">${escapeHtml(pos.name)}</option>`;
                    });
                }
            });
            
            // Populate approvers
            const approverSelects = ['edit-approved-by'];
            approverSelects.forEach(id => {
                const select = document.getElementById(id);
                if (select) {
                    select.innerHTML = '<option value="">Select Approver</option>';
                    dropdownOptions.employees.forEach(emp => {
                        select.innerHTML += `<option value="${emp.id}">${escapeHtml(emp.name)}</option>`;
                    });
                }
            });
        }

        function openAddModal() {
            document.getElementById('add-movement-modal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('add-movement-modal').classList.add('hidden');
            document.getElementById('add-movement-form').reset();
        }
        
        // Auto-populate "From" fields when employee is selected
        document.querySelector('#add-movement-form select[name="employee_id"]').addEventListener('change', function() {
            const employeeId = this.value;
            if (!employeeId) {
                // Clear from fields if no employee selected
                document.getElementById('from-branch').value = '';
                document.getElementById('from-department').value = '';
                document.getElementById('from-position').value = '';
                document.getElementById('add-from-salary').value = '';
                document.getElementById('add-from-employment-type').value = '';
                return;
            }
            
            fetch(`api/employee_movements.php?action=employee_current&employee_id=${employeeId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.employee) {
                        const emp = data.employee;
                        if (emp.branch_id) document.getElementById('from-branch').value = emp.branch_id;
                        if (emp.department_id) document.getElementById('from-department').value = emp.department_id;
                        if (emp.position_id) document.getElementById('from-position').value = emp.position_id;
                        if (emp.salary) document.getElementById('add-from-salary').value = emp.salary;
                        if (emp.employment_type) document.getElementById('add-from-employment-type').value = emp.employment_type;
                    }
                })
                .catch(error => console.error('Error loading employee data:', error));
        });

        function loadMovements() {
            const employeeId = document.getElementById('employee-filter').value;
            const movementType = document.getElementById('type-filter').value;
            const searchText = document.getElementById('search-input').value.toLowerCase();
            
            let url = 'api/employee_movements.php?action=list';
            if (employeeId) {
                url += `&employee_id=${employeeId}`;
            }
            
            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(text => {
                    console.log('API Response:', text);
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            let movements = data.movements;
                            
                            // Filter by type if selected
                            if (movementType) {
                                movements = movements.filter(mov => mov.movement_type === movementType);
                            }
                            
                            // Filter by search text
                            if (searchText) {
                                movements = movements.filter(mov => {
                                    const searchFields = [
                                        mov.employee_name,
                                        mov.employee_code,
                                        mov.movement_type,
                                        mov.reason,
                                        mov.from_department_name,
                                        mov.to_department_name,
                                        mov.from_position_name,
                                        mov.to_position_name
                                    ].filter(f => f).join(' ').toLowerCase();
                                    return searchFields.includes(searchText);
                                });
                            }
                            
                            allMovements = movements;
                            displayMovements(movements);
                        } else {
                            showError('Failed to load movements: ' + (data.message || 'Unknown error'));
                        }
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        console.error('Response text:', text);
                        showError('Invalid response from server');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading movements: ' + error.message);
                });
        }

        function displayMovements(movements) {
            if (currentView === 'list') {
                displayListView(movements);
            } else {
                displayCardView(movements);
            }
        }

        function displayListView(movements) {
            const tbody = document.getElementById('movements-table-body');
            
            if (movements.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-exchange-alt text-4xl mb-4"></i>
                            <p>No movements found</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = movements.map(mov => {
                const effectiveDate = new Date(mov.effective_date).toLocaleDateString();
                const typeColor = getTypeColor(mov.movement_type);
                
                let fromInfo = [];
                if (mov.from_department_name) fromInfo.push(mov.from_department_name);
                if (mov.from_position_name) fromInfo.push(mov.from_position_name);
                if (mov.from_branch_name) fromInfo.push(mov.from_branch_name);
                
                let toInfo = [];
                if (mov.to_department_name) toInfo.push(mov.to_department_name);
                if (mov.to_position_name) toInfo.push(mov.to_position_name);
                if (mov.to_branch_name) toInfo.push(mov.to_branch_name);
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">${escapeHtml(mov.employee_code || 'N/A')}</div>
                            <div class="text-sm text-gray-500">${escapeHtml(mov.employee_name || 'N/A')}</div>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                            ${effectiveDate}
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ${typeColor}">
                                ${escapeHtml(mov.movement_type)}
                            </span>
                        </td>
                        <td class="px-3 sm:px-6 py-4 text-sm text-gray-500">
                            ${fromInfo.length > 0 ? escapeHtml(fromInfo.join(' - ')) : 'N/A'}
                        </td>
                        <td class="px-3 sm:px-6 py-4 text-sm text-gray-500">
                            ${toInfo.length > 0 ? escapeHtml(toInfo.join(' - ')) : 'N/A'}
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button onclick="viewMovement(${mov.id})" class="text-blue-600 hover:text-blue-900 mr-2" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="openEditModal(${mov.id})" class="text-green-600 hover:text-green-900 mr-2" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteMovement(${mov.id})" class="text-red-600 hover:text-red-900" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function displayCardView(movements) {
            const container = document.getElementById('movements-card-container');
            
            if (movements.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-12 text-gray-500">
                        <i class="fas fa-exchange-alt text-4xl mb-4"></i>
                        <p>No movements found</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = movements.map(mov => {
                const effectiveDate = new Date(mov.effective_date).toLocaleDateString();
                const typeColor = getTypeColor(mov.movement_type);
                
                let fromInfo = [];
                if (mov.from_department_name) fromInfo.push(mov.from_department_name);
                if (mov.from_position_name) fromInfo.push(mov.from_position_name);
                
                let toInfo = [];
                if (mov.to_department_name) toInfo.push(mov.to_department_name);
                if (mov.to_position_name) toInfo.push(mov.to_position_name);
                
                return `
                    <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                        <div class="flex justify-between items-start mb-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800">${escapeHtml(mov.employee_name || 'N/A')}</h3>
                                <p class="text-sm text-gray-500">${escapeHtml(mov.employee_code || 'N/A')}</p>
                            </div>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${typeColor}">
                                ${escapeHtml(mov.movement_type)}
                            </span>
                        </div>
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center text-sm text-gray-600">
                                <i class="fas fa-calendar w-5 mr-2"></i>
                                <span>${effectiveDate}</span>
                            </div>
                            ${fromInfo.length > 0 ? `
                            <div class="flex items-start text-sm text-gray-600">
                                <i class="fas fa-arrow-right w-5 mr-2 mt-1"></i>
                                <div>
                                    <div class="text-xs text-gray-400">From:</div>
                                    <div>${escapeHtml(fromInfo.join(' - '))}</div>
                                </div>
                            </div>
                            ` : ''}
                            ${toInfo.length > 0 ? `
                            <div class="flex items-start text-sm text-gray-600">
                                <i class="fas fa-arrow-right w-5 mr-2 mt-1"></i>
                                <div>
                                    <div class="text-xs text-gray-400">To:</div>
                                    <div>${escapeHtml(toInfo.join(' - '))}</div>
                                </div>
                            </div>
                            ` : ''}
                            ${mov.reason ? `
                            <div class="text-sm text-gray-600">
                                <div class="text-xs text-gray-400">Reason:</div>
                                <div class="line-clamp-2">${escapeHtml(mov.reason)}</div>
                            </div>
                            ` : ''}
                        </div>
                        <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200">
                            <button onclick="viewMovement(${mov.id})" class="text-blue-600 hover:text-blue-900 px-3 py-1 rounded" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="openEditModal(${mov.id})" class="text-green-600 hover:text-green-900 px-3 py-1 rounded" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteMovement(${mov.id})" class="text-red-600 hover:text-red-900 px-3 py-1 rounded" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function getTypeColor(type) {
            const colors = {
                'Promotion': 'bg-green-100 text-green-800',
                'Transfer': 'bg-blue-100 text-blue-800',
                'Salary Change': 'bg-purple-100 text-purple-800',
                'Position Change': 'bg-indigo-100 text-indigo-800',
                'Department Change': 'bg-cyan-100 text-cyan-800',
                'Branch Transfer': 'bg-teal-100 text-teal-800'
            };
            return colors[type] || 'bg-gray-100 text-gray-800';
        }

        function viewMovement(movementId) {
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

        // Replacement for displayMovementDetails function
        function displayMovementDetails(mov) {
            const effectiveDate = new Date(mov.effective_date).toLocaleDateString();
            const typeColor = getTypeColor(mov.movement_type);
            
            // Build changes array - only show fields that have "to" values
            let changes = [];
            
            if (mov.to_branch_name) {
                changes.push({
                    label: 'Branch',
                    from: mov.from_branch_name || 'N/A',
                    to: mov.to_branch_name
                });
            }
            
            if (mov.to_department_name) {
                changes.push({
                    label: 'Department',
                    from: mov.from_department_name || 'N/A',
                    to: mov.to_department_name
                });
            }
            
            if (mov.to_position_name) {
                changes.push({
                    label: 'Position',
                    from: mov.from_position_name || 'N/A',
                    to: mov.to_position_name
                });
            }
            
            if (mov.to_salary) {
                changes.push({
                    label: 'Salary',
                    from: mov.from_salary ? parseFloat(mov.from_salary).toFixed(2) : 'N/A',
                    to: parseFloat(mov.to_salary).toFixed(2)
                });
            }
            
            if (mov.to_employment_type) {
                changes.push({
                    label: 'Employment Type',
                    from: mov.from_employment_type || 'N/A',
                    to: mov.to_employment_type
                });
            }
            
            let changesHtml = '';
            if (changes.length > 0) {
                changesHtml = `
                    <div class="border-t pt-4">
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
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-gray-500">Movement Type</label>
                        <p class="mt-1">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full ${typeColor}">
                                ${escapeHtml(mov.movement_type)}
                            </span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Effective Date</label>
                        <p class="text-gray-800 mt-1">${effectiveDate}</p>
                    </div>
                </div>

                ${changesHtml}

                ${mov.reason ? `
                <div class="border-t pt-4">
                    <label class="text-sm text-gray-500">Reason</label>
                    <p class="text-gray-800 mt-1">${escapeHtml(mov.reason)}</p>
                </div>
                ` : ''}

                ${mov.notes ? `
                <div class="border-t pt-4">
                    <label class="text-sm text-gray-500">Notes</label>
                    <p class="text-gray-800 mt-1">${escapeHtml(mov.notes)}</p>
                </div>
                ` : ''}

                ${mov.approved_by_first_name ? `
                <div class="border-t pt-4">
                    <label class="text-sm text-gray-500">Approved By</label>
                    <p class="text-gray-800 mt-1">${escapeHtml(mov.approved_by_first_name + ' ' + mov.approved_by_last_name)}</p>
                </div>
                ` : ''}
            `;
        }


        function closeViewModal() {
            document.getElementById('view-movement-modal').classList.add('hidden');
        }

        function openEditModal(movementId) {
            loadDropdownOptions().then(() => {
                fetch(`api/employee_movements.php?action=get&id=${movementId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const mov = data.movement;
                            document.getElementById('edit-movement-id').value = mov.id;
                            document.getElementById('edit-employee-id').value = mov.employee_id;
                            document.getElementById('edit-employee-name').value = mov.employee_name || 'N/A';
                            document.getElementById('edit-movement-type').value = mov.movement_type;
                            document.getElementById('edit-effective-date').value = mov.effective_date;
                            document.getElementById('edit-from-branch').value = mov.from_branch_id || '';
                            document.getElementById('edit-from-department').value = mov.from_department_id || '';
                            document.getElementById('edit-from-position').value = mov.from_position_id || '';
                            document.getElementById('edit-from-salary').value = mov.from_salary || '';
                            document.getElementById('edit-from-employment-type').value = mov.from_employment_type || '';
                            document.getElementById('edit-to-branch').value = mov.to_branch_id || '';
                            document.getElementById('edit-to-department').value = mov.to_department_id || '';
                            document.getElementById('edit-to-position').value = mov.to_position_id || '';
                            document.getElementById('edit-to-salary').value = mov.to_salary || '';
                            document.getElementById('edit-to-employment-type').value = mov.to_employment_type || '';
                            document.getElementById('edit-approved-by').value = mov.approved_by || '';
                            document.getElementById('edit-reason').value = mov.reason || '';
                            document.getElementById('edit-notes').value = mov.notes || '';
                            
                            document.getElementById('edit-movement-modal').classList.remove('hidden');
                        } else {
                            showError('Failed to load movement details');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showError('Error loading movement');
                    });
            });
        }

        function closeEditModal() {
            document.getElementById('edit-movement-modal').classList.add('hidden');
            document.getElementById('edit-movement-form').reset();
        }

        // Handle edit form submission
        document.getElementById('edit-movement-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const data = {};
            formData.forEach((value, key) => {
                data[key] = value;
            });
            
            fetch('api/employee_movements.php', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(data)
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Movement updated successfully');
                        closeEditModal();
                        loadMovements();
                    } else {
                        showError(data.message || 'Failed to update movement');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error updating movement');
                });
        });

        function deleteMovement(movementId) {
            showConfirmModal(
                'Are you sure you want to delete this movement record? The employee data will be restored to the previous state.',
                () => {
                    fetch(`api/employee_movements.php?action=delete&id=${movementId}`, {
                        method: 'DELETE'
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                showSuccess('Movement deleted successfully');
                                loadMovements();
                            } else {
                                showError(data.message || 'Failed to delete movement');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            showError('Error deleting movement');
                        });
                },
                'Delete',
                'bg-red-600 hover:bg-red-700'
            );
        }

        // Handle form submission
        document.getElementById('add-movement-form').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('api/employee_movements.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Movement added successfully');
                        closeAddModal();
                        loadMovements();
                    } else {
                        showError(data.message || 'Failed to add movement');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error adding movement');
                });
        });

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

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

        // Movement Type Summary Modal
        function openTypeSummaryModal() {
            document.getElementById('type-summary-modal').classList.remove('hidden');
        }

        function closeTypeSummaryModal() {
            document.getElementById('type-summary-modal').classList.add('hidden');
        }
    </script>
</body>
</html>
