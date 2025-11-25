<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

if (!isset($_GET['id'])) {
    header('Location: assignments.php');
    exit();
}

$assignment_id = (int)$_GET['id'];

// Get assignment details
$db->query("SELECT aa.*, 
            e.first_name_en, e.last_name_en, e.employee_code, e.email, e.phone, e.date_of_birth, e.hire_date,
            d.name as department_name,
            p.name as position_name,
            a.asset_code, a.name_en as asset_name, a.name_kh as asset_name_kh, a.model, a.serial_number, 
            a.purchase_date, a.purchase_price, a.current_value, a.condition_status as asset_condition,
            a.warranty_end_date, a.image_url,
            ac.name as category_name,
            av.variant_code, av.color, av.size, av.material, av.gender,
            b.name as branch_name,
            assigner.first_name_en as assigned_by_first, assigner.last_name_en as assigned_by_last,
            returner.first_name_en as returned_to_first, returner.last_name_en as returned_to_last
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id 
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            JOIN assets a ON aa.asset_id = a.id
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            LEFT JOIN branches b ON a.branch_id = b.id
            LEFT JOIN employees assigner ON aa.assigned_by = assigner.id
            LEFT JOIN employees returner ON aa.returned_to = returner.id
            WHERE aa.id = :id");
$db->bind(':id', $assignment_id);
$assignment = $db->single();

if (!$assignment) {
    setFlashMessage('error', 'Assignment not found');
    header('Location: assignments.php');
    exit();
}

// Get transaction history for this assignment
$db->query("SELECT at.*, 
            e.first_name_en, e.last_name_en,
            performer.first_name_en as performed_by_first, performer.last_name_en as performed_by_last
            FROM asset_transactions at
            LEFT JOIN employees e ON at.employee_id = e.id
            LEFT JOIN employees performer ON at.performed_by = performer.id
            WHERE at.reference_id = :assignment_id AND at.transaction_type IN ('Assigned', 'Returned')
            ORDER BY at.created_at DESC");
$db->bind(':assignment_id', $assignment_id);
$transactions = $db->resultset();

// Get maintenance history if any
$db->query("SELECT am.*, 
            e.first_name_en, e.last_name_en
            FROM asset_maintenance am
            LEFT JOIN employees e ON am.performed_by = e.id
            WHERE am.asset_id = :asset_id 
            AND am.created_at BETWEEN :assignment_date AND COALESCE(:return_date, NOW())
            ORDER BY am.maintenance_start DESC");
$db->bind(':asset_id', $assignment['asset_id']);
$db->bind(':assignment_date', $assignment['assignment_date']);
$db->bind(':return_date', $assignment['actual_return_date']);
$maintenance_records = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Details - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6 max-w-7xl">
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2 text-sm text-gray-600 mb-4">
                <a href="assignments.php" class="hover:text-blue-600">Assignments</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span>Assignment #<?php echo $assignment_id; ?></span>
            </div>

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Assignment Details</h2>
                    <p class="text-sm sm:text-base text-gray-600">Assignment ID: #<?php echo $assignment_id; ?></p>
                </div>
                <div class="flex gap-2">
                    <?php echo getStatusBadge($assignment['status'], 'assignment'); ?>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                    <!-- Employee Information -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user text-blue-600 mr-2"></i>
                            Employee Information
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm text-gray-500">Name</label>
                                <p class="font-medium text-gray-800">
                                    <?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?>
                                </p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Employee Code</label>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($assignment['employee_code']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Department</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['department_name'] ?? '-'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Position</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['position_name'] ?? '-'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Email</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['email'] ?? '-'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Phone</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['phone'] ?? '-'); ?></p>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t">
                            <a href="employee_details.php?id=<?php echo $assignment['employee_id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-arrow-right mr-1"></i>View Employee Profile
                            </a>
                        </div>
                    </div>

                    <!-- Asset Information -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-box text-purple-600 mr-2"></i>
                            Asset Information
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm text-gray-500">Asset Code</label>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($assignment['asset_code']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Asset Name</label>
                                <p class="font-medium text-gray-800"><?php echo htmlspecialchars($assignment['asset_name']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Category</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['category_name'] ?? '-'); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Branch</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['branch_name'] ?? '-'); ?></p>
                            </div>
                            <?php if ($assignment['model']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Model</label>
                                <p class="text-gray-800"><?php echo htmlspecialchars($assignment['model']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($assignment['serial_number']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Serial Number</label>
                                <p class="text-gray-800 font-mono text-sm"><?php echo htmlspecialchars($assignment['serial_number']); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($assignment['variant_code']): ?>
                        <div class="mt-4 pt-4 border-t">
                            <label class="text-sm text-gray-500 block mb-2">Variant Details</label>
                            <div class="bg-gray-50 rounded-lg p-3">
                                <p class="font-mono text-sm font-medium"><?php echo htmlspecialchars($assignment['variant_code']); ?></p>
                                <div class="grid grid-cols-2 gap-2 mt-2 text-sm">
                                    <?php if ($assignment['color']): ?>
                                    <div><span class="text-gray-500">Color:</span> <?php echo htmlspecialchars($assignment['color']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($assignment['size']): ?>
                                    <div><span class="text-gray-500">Size:</span> <?php echo htmlspecialchars($assignment['size']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($assignment['material']): ?>
                                    <div><span class="text-gray-500">Material:</span> <?php echo htmlspecialchars($assignment['material']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($assignment['gender']): ?>
                                    <div><span class="text-gray-500">Gender:</span> <?php echo htmlspecialchars($assignment['gender']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mt-4 pt-4 border-t">
                            <a href="asset_details.php?id=<?php echo $assignment['asset_id']; ?>" 
                               class="text-blue-600 hover:text-blue-800 text-sm">
                                <i class="fas fa-arrow-right mr-1"></i>View Asset Details
                            </a>
                        </div>
                    </div>

                    <!-- Assignment Details -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-clipboard-list text-green-600 mr-2"></i>
                            Assignment Details
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-sm text-gray-500">Quantity</label>
                                <p class="font-medium text-gray-800 text-lg"><?php echo $assignment['quantity']; ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Status</label>
                                <div><?php echo getStatusBadge($assignment['status'], 'assignment'); ?></div>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Assignment Date</label>
                                <p class="text-gray-800"><?php echo formatDate($assignment['assignment_date']); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-500">Expected Return Date</label>
                                <p class="text-gray-800"><?php echo formatDate($assignment['expected_return_date']); ?></p>
                            </div>
                            <?php if ($assignment['actual_return_date']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Actual Return Date</label>
                                <p class="text-gray-800 font-medium"><?php echo formatDate($assignment['actual_return_date']); ?></p>
                            </div>
                            <?php endif; ?>
                            <div>
                                <label class="text-sm text-gray-500">Condition on Assignment</label>
                                <div><?php echo getStatusBadge($assignment['condition_on_assignment'], 'condition'); ?></div>
                            </div>
                            <?php if ($assignment['condition_on_return']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Condition on Return</label>
                                <div><?php echo getStatusBadge($assignment['condition_on_return'], 'condition'); ?></div>
                            </div>
                            <?php endif; ?>
                            <div>
                                <label class="text-sm text-gray-500">Assigned By</label>
                                <p class="text-gray-800">
                                    <?php echo htmlspecialchars($assignment['assigned_by_first'] . ' ' . $assignment['assigned_by_last']); ?>
                                </p>
                            </div>
                            <?php if ($assignment['returned_to_first']): ?>
                            <div>
                                <label class="text-sm text-gray-500">Returned To</label>
                                <p class="text-gray-800">
                                    <?php echo htmlspecialchars($assignment['returned_to_first'] . ' ' . $assignment['returned_to_last']); ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($assignment['notes']): ?>
                        <div class="mt-4 pt-4 border-t">
                            <label class="text-sm text-gray-500 block mb-2">Notes</label>
                            <div class="bg-gray-50 rounded-lg p-3 text-sm text-gray-700 whitespace-pre-wrap">
                                <?php echo htmlspecialchars($assignment['notes']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Transaction History -->
                    <?php if (!empty($transactions)): ?>
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-history text-orange-600 mr-2"></i>
                            Transaction History
                        </h3>
                        <div class="space-y-3">
                            <?php foreach ($transactions as $transaction): ?>
                            <div class="border-l-4 <?php echo $transaction['transaction_type'] === 'Assigned' ? 'border-blue-500' : 'border-green-500'; ?> pl-4 py-2">
                                <div class="flex justify-between items-start">
                                    <div>
                                        <p class="font-medium text-gray-800"><?php echo $transaction['transaction_type']; ?></p>
                                        <p class="text-sm text-gray-600">
                                            By: <?php echo htmlspecialchars($transaction['performed_by_first'] . ' ' . $transaction['performed_by_last']); ?>
                                        </p>
                                        <?php if ($transaction['remarks']): ?>
                                        <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($transaction['remarks']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm text-gray-500"><?php echo formatDate($transaction['created_at'], 'M d, Y'); ?></p>
                                        <p class="text-xs text-gray-400"><?php echo date('h:i A', strtotime($transaction['created_at'])); ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Maintenance Records -->
                    <?php if (!empty($maintenance_records)): ?>
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-tools text-yellow-600 mr-2"></i>
                            Maintenance During Assignment
                        </h3>
                        <div class="space-y-3">
                            <?php foreach ($maintenance_records as $maintenance): ?>
                            <div class="border border-gray-200 rounded-lg p-3">
                                <div class="flex justify-between items-start mb-2">
                                    <div>
                                        <p class="font-medium text-gray-800"><?php echo $maintenance['maintenance_type']; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($maintenance['issue_description']); ?></p>
                                    </div>
                                    <?php echo getStatusBadge($maintenance['status'], 'default'); ?>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-sm text-gray-600 mt-2">
                                    <div>Start: <?php echo formatDate($maintenance['maintenance_start']); ?></div>
                                    <?php if ($maintenance['maintenance_end']): ?>
                                    <div>End: <?php echo formatDate($maintenance['maintenance_end']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($maintenance['cost']): ?>
                                    <div>Cost: $<?php echo number_format($maintenance['cost'], 2); ?></div>
                                    <?php endif; ?>
                                    <?php if ($maintenance['service_provider']): ?>
                                    <div>Provider: <?php echo htmlspecialchars($maintenance['service_provider']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="space-y-4 sm:space-y-6">
                    <!-- Quick Actions -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Quick Actions</h3>
                        <div class="space-y-2">
                            <?php if ($assignment['status'] === 'Assigned'): ?>
                            <button onclick="openReturnModal()" 
                                    class="block w-full bg-orange-500 hover:bg-orange-600 text-white px-4 py-2 rounded-lg text-center text-sm font-medium">
                                <i class="fas fa-undo mr-2"></i>Return Asset
                            </button>
                            <?php endif; ?>
                            <a href="assignments.php" 
                               class="block w-full bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg text-center text-sm">
                                <i class="fas fa-arrow-left mr-2"></i>Back to Assignments
                            </a>
                            <button onclick="printAssignment()" 
                                    class="block w-full bg-green-50 hover:bg-green-100 text-green-700 px-4 py-2 rounded-lg text-center text-sm">
                                <i class="fas fa-print mr-2"></i>Print Assignment
                            </button>
                            <a href="employee_details.php?id=<?php echo $assignment['employee_id']; ?>" 
                               class="block w-full bg-blue-50 hover:bg-blue-100 text-blue-700 px-4 py-2 rounded-lg text-center text-sm">
                                <i class="fas fa-user mr-2"></i>View Employee
                            </a>
                            <a href="asset_details.php?id=<?php echo $assignment['asset_id']; ?>" 
                               class="block w-full bg-purple-50 hover:bg-purple-100 text-purple-700 px-4 py-2 rounded-lg text-center text-sm">
                                <i class="fas fa-box mr-2"></i>View Asset
                            </a>
                        </div>
                    </div>

                    <!-- Timeline Summary -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Timeline</h3>
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-plus text-blue-600 text-xs"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-800">Assigned</p>
                                    <p class="text-xs text-gray-500"><?php echo formatDate($assignment['assignment_date'], 'M d, Y'); ?></p>
                                </div>
                            </div>

                            <?php if ($assignment['expected_return_date']): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-clock text-yellow-600 text-xs"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-800">Expected Return</p>
                                    <p class="text-xs text-gray-500"><?php echo formatDate($assignment['expected_return_date'], 'M d, Y'); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($assignment['actual_return_date']): ?>
                            <div class="flex items-start">
                                <div class="flex-shrink-0 w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                                    <i class="fas fa-check text-green-600 text-xs"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm font-medium text-gray-800">Returned</p>
                                    <p class="text-xs text-gray-500"><?php echo formatDate($assignment['actual_return_date'], 'M d, Y'); ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Metadata -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4">Metadata</h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <label class="text-gray-500">Created</label>
                                <p class="text-gray-800"><?php echo formatDate($assignment['created_at'], 'M d, Y h:i A'); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Last Updated</label>
                                <p class="text-gray-800"><?php echo formatDate($assignment['updated_at'], 'M d, Y h:i A'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Return Asset Modal -->
    <div id="returnModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-xl bg-white">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-undo text-orange-600 mr-2"></i>Return Asset
                </h3>
                <button onclick="closeReturnModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <form action="return_asset.php" method="POST" id="returnForm">
                <input type="hidden" name="assignment_id" value="<?php echo $assignment_id; ?>">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Return Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" 
                           name="actual_return_date" 
                           value="<?php echo date('Y-m-d'); ?>"
                           max="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Condition on Return <span class="text-red-500">*</span>
                    </label>
                    <select name="condition_on_return" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select Condition</option>
                        <option value="New">New</option>
                        <option value="Good" selected>Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Poor">Poor</option>
                        <option value="Damaged">Damaged</option>
                    </select>
                </div>
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Return Notes
                    </label>
                    <textarea name="return_notes" 
                              rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Any notes about the return condition..."></textarea>
                </div>
                
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-3 mb-4">
                    <p class="text-sm text-yellow-800">
                        <i class="fas fa-info-circle mr-1"></i>
                        This will mark the asset as returned and update the inventory.
                    </p>
                </div>
                
                <div class="flex gap-2">
                    <button type="button" 
                            onclick="closeReturnModal()"
                            class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600">
                        <i class="fas fa-check mr-2"></i>Confirm Return
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function printAssignment() {
            window.open('print_assignment.php?id=<?php echo $assignment_id; ?>', '_blank');
        }
        
        function openReturnModal() {
            document.getElementById('returnModal').classList.remove('hidden');
        }
        
        function closeReturnModal() {
            document.getElementById('returnModal').classList.add('hidden');
        }
        
        // Close modal when clicking outside
        document.getElementById('returnModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeReturnModal();
            }
        });
        
        // Close modal on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeReturnModal();
            }
        });
    </script>
</body>
</html>
