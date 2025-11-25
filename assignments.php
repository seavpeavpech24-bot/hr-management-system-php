<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Generate form token for return form
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    $_SESSION['return_form_token'] = bin2hex(random_bytes(32));
}

// Handle return asset
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['return_asset'])) {
    // Validate form token
    if (!isset($_POST['return_token']) || !isset($_SESSION['return_form_token']) || $_POST['return_token'] !== $_SESSION['return_form_token']) {
        setFlashMessage('error', 'Invalid form submission. Please try again.');
        header('Location: assignments.php');
        exit();
    }
    
    // Clear the token
    unset($_SESSION['return_form_token']);
    $assignment_id = (int)$_POST['assignment_id'];
    $actual_return_date = $_POST['actual_return_date'];
    $condition_on_return = $_POST['condition_on_return'];
    $return_notes = sanitize($_POST['return_notes'] ?? '');
    
    try {
        // Get assignment details
        $db->query("SELECT * FROM asset_assignments WHERE id = :id");
        $db->bind(':id', $assignment_id);
        $assignment = $db->single();
        
        if ($assignment) {
            // Update assignment
            $db->query("UPDATE asset_assignments SET status = 'Returned', actual_return_date = :return_date, 
                       condition_on_return = :condition, notes = CONCAT(notes, '\n', :return_notes), returned_to = :returned_to 
                       WHERE id = :id");
            $db->bind(':return_date', $actual_return_date);
            $db->bind(':condition', $condition_on_return);
            $db->bind(':return_notes', "Returned: $return_notes");
            $db->bind(':returned_to', $current_user['id']);
            $db->bind(':id', $assignment_id);
            $db->execute();
            
            // Update quantities
            if ($assignment['variant_id']) {
                // Get current variant quantity BEFORE update
                $db->query("SELECT available_quantity FROM asset_variants WHERE id = :id");
                $db->bind(':id', $assignment['variant_id']);
                $current_variant = $db->single();
                $old_variant_qty = $current_variant['available_quantity'];
                $new_variant_qty = $old_variant_qty + $assignment['quantity'];
                $new_variant_status = $new_variant_qty > 0 ? 'Available' : 'Assigned';
                
                // Debug logging
                error_log("RETURN DEBUG: Variant ID={$assignment['variant_id']}, Old Qty={$old_variant_qty}, Returning={$assignment['quantity']}, New Qty={$new_variant_qty}");
                
                // Update variant quantity and status
                $db->query("UPDATE asset_variants 
                           SET available_quantity = :new_qty,
                               status = :new_status
                           WHERE id = :id");
                $db->bind(':new_qty', $new_variant_qty);
                $db->bind(':new_status', $new_variant_status);
                $db->bind(':id', $assignment['variant_id']);
                $db->execute();
                
                // Get asset quantity BEFORE recalculation
                $db->query("SELECT available_quantity FROM assets WHERE id = :id");
                $db->bind(':id', $assignment['asset_id']);
                $old_asset = $db->single();
                $old_asset_qty = $old_asset['available_quantity'];
                
                // Recalculate main asset available quantity from all variants AFTER variant update
                $db->query("SELECT SUM(available_quantity) as total_available FROM asset_variants WHERE asset_id = :asset_id");
                $db->bind(':asset_id', $assignment['asset_id']);
                $variant_sum = $db->single();
                $new_available = $variant_sum['total_available'] ?? 0;
                
                // Debug logging
                error_log("RETURN DEBUG: Asset ID={$assignment['asset_id']}, Old Asset Qty={$old_asset_qty}, New Asset Qty={$new_available}, Difference=" . ($new_available - $old_asset_qty));
                
                // Update main asset quantity and status
                $new_status = $new_available > 0 ? 'Available' : 'Assigned';
                $db->query("UPDATE assets SET available_quantity = :new_available, status = :new_status WHERE id = :id");
                $db->bind(':new_available', $new_available);
                $db->bind(':new_status', $new_status);
                $db->bind(':id', $assignment['asset_id']);
                $db->execute();
            } else {
                // Get current asset quantity
                $db->query("SELECT available_quantity FROM assets WHERE id = :id");
                $db->bind(':id', $assignment['asset_id']);
                $current_asset = $db->single();
                $new_asset_qty = $current_asset['available_quantity'] + $assignment['quantity'];
                $new_asset_status = $new_asset_qty > 0 ? 'Available' : 'Assigned';
                
                // No variants, update main asset quantity and status directly
                $db->query("UPDATE assets 
                           SET available_quantity = :new_qty,
                               status = :new_status
                           WHERE id = :id");
                $db->bind(':new_qty', $new_asset_qty);
                $db->bind(':new_status', $new_asset_status);
                $db->bind(':id', $assignment['asset_id']);
                $db->execute();
            }
            
            // Log transaction
            $db->query("INSERT INTO asset_transactions (asset_id, variant_id, employee_id, transaction_type, 
                       quantity, reference_id, new_status, performed_by, remarks) 
                       VALUES (:asset_id, :variant_id, :employee_id, 'Returned', :quantity, :reference_id, 
                       'Available', :performed_by, :remarks)");
            
            $db->bind(':asset_id', $assignment['asset_id']);
            $db->bind(':variant_id', $assignment['variant_id']);
            $db->bind(':employee_id', $assignment['employee_id']);
            $db->bind(':quantity', $assignment['quantity']);
            $db->bind(':reference_id', $assignment_id);
            $db->bind(':performed_by', $current_user['id']);
            $db->bind(':remarks', "Returned $assignment[quantity] item(s) from employee");
            $db->execute();
            
            logAudit($db, $current_user['id'], 'Return', 'Asset Assignment', "Returned assignment ID: $assignment_id");
            setFlashMessage('success', 'Asset returned successfully!');
        }
    } catch (Exception $e) {
        setFlashMessage('error', 'Error returning asset: ' . $e->getMessage());
    }
    
    header('Location: assignments.php');
    exit();
}

// Get all assignments (initial load - limit to 50 for performance)
$db->query("SELECT aa.*, 
            e.first_name_en, e.last_name_en, e.employee_code, d.name as department_name,
            a.asset_code, a.name_en as asset_name, ac.name as category_name,
            av.variant_code, av.color, av.size, av.material,
            assigner.first_name_en as assigned_by_first, assigner.last_name_en as assigned_by_last
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            JOIN assets a ON aa.asset_id = a.id
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            LEFT JOIN employees assigner ON aa.assigned_by = assigner.id
            ORDER BY aa.created_at DESC, aa.id DESC
            LIMIT 50");
$assignments = $db->resultset();

// Get statistics
$db->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'Assigned' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'Returned' THEN 1 ELSE 0 END) as returned,
            SUM(CASE WHEN status = 'Overdue' THEN 1 ELSE 0 END) as overdue,
            SUM(CASE WHEN status = 'Lost' THEN 1 ELSE 0 END) as lost
            FROM asset_assignments");
$stats = $db->single();

// Get departments for filter
$db->query("SELECT DISTINCT d.id, d.name 
            FROM departments d 
            JOIN employees e ON d.id = e.department_id
            JOIN asset_assignments aa ON e.id = aa.employee_id 
            ORDER BY d.name");
$departments_list = $db->resultset();

// Get assets for filter
$db->query("SELECT DISTINCT a.id, a.asset_code, a.name_en 
            FROM assets a 
            JOIN asset_assignments aa ON a.id = aa.asset_id 
            ORDER BY a.name_en");
$assets_list = $db->resultset();

// Get asset variants for filter
$db->query("SELECT DISTINCT av.id, av.variant_code, av.color, av.size, a.name_en as asset_name 
            FROM asset_variants av 
            JOIN asset_assignments aa ON av.id = aa.variant_id 
            JOIN assets a ON av.asset_id = a.id
            ORDER BY a.name_en, av.variant_code");
$variants_list = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Assignments - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6">
            <!-- Flash Messages -->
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

            <!-- Header -->
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Asset Assignments</h2>
                <p class="text-sm sm:text-base text-gray-600">Track and manage asset assignments to employees</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-4 mb-6">
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Total</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $stats['active']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Active</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $stats['returned']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Returned</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-red-600"><?php echo $stats['overdue']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Overdue</div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xl sm:text-2xl font-bold text-orange-600"><?php echo $stats['lost']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600">Lost</div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div class="lg:col-span-3">
                        <input type="text" id="searchInput" placeholder="Search by employee, asset code, or name..." 
                               class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                    </div>
                    <select id="statusFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        <option value="">All Status</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Returned">Returned</option>
                        <option value="Overdue">Overdue</option>
                        <option value="Lost">Lost</option>
                    </select>
                    <select id="departmentFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        <option value="">All Departments</option>
                        <?php foreach ($departments_list as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="assetFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        <option value="">All Assets</option>
                        <?php foreach ($assets_list as $asset): ?>
                        <option value="<?php echo $asset['id']; ?>">
                            <?php echo htmlspecialchars($asset['asset_code'] . ' - ' . $asset['name_en']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="variantFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400 text-sm sm:text-base md:col-span-2">
                        <option value="">All Variants</option>
                        <?php foreach ($variants_list as $variant): ?>
                        <option value="<?php echo $variant['id']; ?>">
                            <?php 
                            $variant_label = htmlspecialchars($variant['asset_name'] . ' - ' . $variant['variant_code']);
                            if ($variant['color'] || $variant['size']) {
                                $variant_label .= ' (' . htmlspecialchars(trim(($variant['color'] ?? '') . ' ' . ($variant['size'] ?? ''))) . ')';
                            }
                            echo $variant_label;
                            ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Desktop Table View -->
            <div class="hidden lg:block bg-white shadow-md rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-gray-700">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Employee</th>
                                <th class="px-4 py-3 text-left">Asset</th>
                                <th class="px-4 py-3 text-left">Variant</th>
                                <th class="px-4 py-3 text-left">Qty</th>
                                <th class="px-4 py-3 text-left">Assignment Date</th>
                                <th class="px-4 py-3 text-left">Return Date</th>
                                <th class="px-4 py-3 text-left">Condition</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="assignmentsTableBody" class="divide-y divide-gray-200">
                            <?php if (empty($assignments)): ?>
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-clipboard-list text-4xl mb-2"></i>
                                    <p>No assignments found</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($assignments as $assignment): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">
                                    <div class="font-medium"><?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($assignment['employee_code']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($assignment['department_name'] ?? '-'); ?></div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium"><?php echo htmlspecialchars($assignment['asset_name']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($assignment['asset_code']); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($assignment['category_name'] ?? '-'); ?></div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <?php if ($assignment['variant_code']): ?>
                                    <div class="font-mono"><?php echo htmlspecialchars($assignment['variant_code']); ?></div>
                                    <?php if ($assignment['color'] || $assignment['size']): ?>
                                    <div class="text-gray-500">
                                        <?php echo htmlspecialchars(trim(($assignment['color'] ?? '') . ' ' . ($assignment['size'] ?? ''))); ?>
                                    </div>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3 font-medium"><?php echo $assignment['quantity']; ?></td>
                                <td class="px-4 py-3 text-xs"><?php echo formatDate($assignment['assignment_date']); ?></td>
                                <td class="px-4 py-3 text-xs">
                                    <?php if ($assignment['actual_return_date']): ?>
                                    <span class="text-green-600"><?php echo formatDate($assignment['actual_return_date']); ?></span>
                                    <?php elseif ($assignment['expected_return_date']): ?>
                                    <span class="text-gray-600"><?php echo formatDate($assignment['expected_return_date']); ?></span>
                                    <?php else: ?>
                                    <span class="text-gray-400">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-xs">
                                        <div>On: <?php echo getStatusBadge($assignment['condition_on_assignment'], 'condition'); ?></div>
                                        <?php if ($assignment['condition_on_return']): ?>
                                        <div class="mt-1">Return: <?php echo getStatusBadge($assignment['condition_on_return'], 'condition'); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3"><?php echo getStatusBadge($assignment['status'], 'assignment'); ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <a href="assignment_details.php?id=<?php echo $assignment['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <button onclick="printAssignment(<?php echo $assignment['id']; ?>)" 
                                                class="text-purple-600 hover:text-purple-800" title="Print">
                                            <i class="fas fa-print"></i>
                                        </button>
                                        <?php if ($assignment['status'] === 'Assigned'): ?>
                                        <button onclick='returnAsset(<?php echo json_encode($assignment); ?>)' 
                                                class="text-green-600 hover:text-green-800" title="Return Asset">
                                            <i class="fas fa-undo"></i>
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

            <!-- Mobile Card View -->
            <div class="lg:hidden space-y-3">
                <?php if (empty($assignments)): ?>
                <div class="bg-white rounded-lg p-8 text-center text-gray-500">
                    <i class="fas fa-clipboard-list text-4xl mb-2"></i>
                    <p>No assignments found</p>
                </div>
                <?php else: ?>
                <?php foreach ($assignments as $assignment): ?>
                <div class="bg-white rounded-lg shadow-md p-4">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?></div>
                            <div class="text-xs text-gray-600"><?php echo htmlspecialchars($assignment['employee_code']); ?></div>
                        </div>
                        <?php echo getStatusBadge($assignment['status'], 'assignment'); ?>
                    </div>
                    
                    <div class="border-t border-b border-gray-200 py-3 my-3">
                        <div class="font-medium text-sm"><?php echo htmlspecialchars($assignment['asset_name']); ?></div>
                        <div class="text-xs text-gray-600"><?php echo htmlspecialchars($assignment['asset_code']); ?></div>
                        <?php if ($assignment['variant_code']): ?>
                        <div class="text-xs text-gray-500 mt-1">
                            Variant: <?php echo htmlspecialchars($assignment['variant_code']); ?>
                            <?php if ($assignment['color'] || $assignment['size']): ?>
                            (<?php echo htmlspecialchars(trim(($assignment['color'] ?? '') . ' ' . ($assignment['size'] ?? ''))); ?>)
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2 text-xs mb-3">
                        <div>
                            <span class="text-gray-500">Quantity:</span>
                            <span class="font-medium"><?php echo $assignment['quantity']; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Assigned:</span>
                            <span class="font-medium"><?php echo formatDate($assignment['assignment_date'], 'M d, Y'); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Condition:</span>
                            <?php echo getStatusBadge($assignment['condition_on_assignment'], 'condition'); ?>
                        </div>
                        <?php if ($assignment['expected_return_date']): ?>
                        <div>
                            <span class="text-gray-500">Expected Return:</span>
                            <span class="font-medium"><?php echo formatDate($assignment['expected_return_date'], 'M d, Y'); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex gap-2">
                        <a href="assignment_details.php?id=<?php echo $assignment['id']; ?>" 
                           class="flex-1 bg-blue-50 text-blue-600 hover:bg-blue-100 py-2 rounded text-sm text-center">
                            <i class="fas fa-eye mr-1"></i>View
                        </a>
                        <button onclick="printAssignment(<?php echo $assignment['id']; ?>)" 
                                class="flex-1 bg-purple-50 text-purple-600 hover:bg-purple-100 py-2 rounded text-sm">
                            <i class="fas fa-print mr-1"></i>Print
                        </button>
                        <?php if ($assignment['status'] === 'Assigned'): ?>
                        <button onclick='returnAsset(<?php echo json_encode($assignment); ?>)' 
                                class="flex-1 bg-green-50 text-green-600 hover:bg-green-100 py-2 rounded text-sm">
                            <i class="fas fa-undo mr-1"></i>Return
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Note: Showing first 50 results. Use search/filters to find specific assignments. -->
        </main>
    </div>

    <!-- Return Asset Modal -->
    <div id="return-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md">
            <div class="flex justify-between items-center p-4 sm:p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">Return Asset</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-4 sm:p-6 space-y-4">
                <input type="hidden" name="return_asset" value="1">
                <input type="hidden" name="return_token" value="<?php echo $_SESSION['return_form_token'] ?? ''; ?>">
                <input type="hidden" name="assignment_id" id="return-assignment-id">
                
                <div id="return-asset-info" class="bg-gray-50 rounded-lg p-3 text-sm">
                    <!-- Asset info will be populated by JavaScript -->
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Actual Return Date *</label>
                    <input type="date" name="actual_return_date" value="<?php echo date('Y-m-d'); ?>" required
                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Condition on Return *</label>
                    <select name="condition_on_return" required
                            class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        <option value="New">New</option>
                        <option value="Good" selected>Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Poor">Poor</option>
                        <option value="Damaged">Damaged</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Return Notes</label>
                    <textarea name="return_notes" rows="3"
                              class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base"
                              placeholder="Any notes about the return condition or issues"></textarea>
                </div>
                
                <div class="flex gap-2 pt-4 border-t">
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg flex-1">
                        <i class="fas fa-check mr-2"></i>Confirm Return
                    </button>
                    <button type="button" onclick="closeModal()" 
                            class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function printAssignment(assignmentId) {
            window.open('print_assignment.php?id=' + assignmentId, '_blank');
        }

        function returnAsset(assignment) {
            document.getElementById('return-assignment-id').value = assignment.id;
            
            let variantInfo = '';
            if (assignment.variant_code) {
                variantInfo = `<div class="text-xs text-gray-600 mt-1">Variant: ${assignment.variant_code}`;
                if (assignment.color || assignment.size) {
                    variantInfo += ` (${(assignment.color || '') + ' ' + (assignment.size || '')}`.trim() + ')';
                }
                variantInfo += '</div>';
            }
            
            document.getElementById('return-asset-info').innerHTML = `
                <div class="font-medium">${assignment.first_name_en} ${assignment.last_name_en}</div>
                <div class="text-xs text-gray-600">${assignment.employee_code}</div>
                <div class="mt-2 pt-2 border-t border-gray-200">
                    <div class="font-medium">${assignment.asset_name}</div>
                    <div class="text-xs text-gray-600">${assignment.asset_code}</div>
                    ${variantInfo}
                </div>
                <div class="mt-2 pt-2 border-t border-gray-200 flex justify-between">
                    <span class="text-xs text-gray-600">Quantity: <span class="font-medium">${assignment.quantity}</span></span>
                    <span class="text-xs text-gray-600">Assigned: ${new Date(assignment.assignment_date).toLocaleDateString()}</span>
                </div>
            `;
            
            document.getElementById('return-modal').classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('return-modal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('return-modal');
            if (event.target === modal) {
                closeModal();
            }
        });
        
        // AJAX Live Search for Assignments
        const searchInput = document.getElementById('searchInput');
        const statusFilter = document.getElementById('statusFilter');
        const departmentFilter = document.getElementById('departmentFilter');
        const assetFilter = document.getElementById('assetFilter');
        const variantFilter = document.getElementById('variantFilter');
        const tableBody = document.getElementById('assignmentsTableBody');
        
        let searchTimeout;
        
        function performSearch() {
            const search = searchInput.value;
            const status = statusFilter.value;
            const department = departmentFilter.value;
            const asset = assetFilter.value;
            const variant = variantFilter.value;
            
            const params = new URLSearchParams({
                search: search,
                status: status,
                department: department,
                asset: asset,
                variant: variant
            });
            
            fetch(`ajax/search_assignments.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateTable(data.assignments);
                    }
                })
                .catch(error => console.error('Search error:', error));
        }
        
        function updateTable(assignments) {
            if (assignments.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No assignments found</td></tr>';
                return;
            }
            
            tableBody.innerHTML = assignments.map(assignment => {
                const statusClass = getStatusClass(assignment.status);
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <div class="font-medium">${assignment.first_name_en} ${assignment.last_name_en}</div>
                            <div class="text-xs text-gray-500">${assignment.employee_code}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="font-medium">${assignment.asset_name}</div>
                            <div class="text-xs text-gray-500">${assignment.asset_code}</div>
                            <div class="text-xs text-gray-500">${assignment.category_name || '-'}</div>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            ${assignment.variant_code ? `<div class="font-mono">${assignment.variant_code}</div>` : '<span class="text-gray-400">-</span>'}
                        </td>
                        <td class="px-4 py-3 font-medium">${assignment.quantity}</td>
                        <td class="px-4 py-3 text-xs">${formatDate(assignment.assignment_date)}</td>
                        <td class="px-4 py-3 text-xs">
                            ${assignment.actual_return_date ? `<span class="text-green-600">${formatDate(assignment.actual_return_date)}</span>` : 
                              (assignment.expected_return_date ? `<span class="text-gray-600">${formatDate(assignment.expected_return_date)}</span>` : '-')}
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${statusClass}">
                                ${assignment.status}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs">${assignment.condition_on_assignment}</td>
                        <td class="px-4 py-3 text-xs">
                            <a href="assignment_details.php?id=${assignment.id}" class="text-blue-600 hover:text-blue-900">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');
        }
        
        function getStatusClass(status) {
            const classes = {
                'Assigned': 'bg-blue-100 text-blue-800',
                'Returned': 'bg-green-100 text-green-800',
                'Overdue': 'bg-orange-100 text-orange-800',
                'Lost': 'bg-red-100 text-red-800'
            };
            return classes[status] || 'bg-gray-100 text-gray-800';
        }
        
        function formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
        }
        
        // Search as you type with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 500);
        });
        
        // Instant filter on dropdown change
        statusFilter.addEventListener('change', performSearch);
        departmentFilter.addEventListener('change', performSearch);
        assetFilter.addEventListener('change', performSearch);
        variantFilter.addEventListener('change', performSearch);
    </script>
</body>
</html>
