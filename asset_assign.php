<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

if (!isset($_GET['id'])) {
    header('Location: inventory.php');
    exit();
}

// Generate form token to prevent double submission
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    $_SESSION['assign_form_token'] = bin2hex(random_bytes(32));
}

$asset_id = (int)$_GET['id'];

// Get asset details
$db->query("SELECT a.*, ac.name as category_name, b.name as branch_name
            FROM assets a
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN branches b ON a.branch_id = b.id
            WHERE a.id = :id");
$db->bind(':id', $asset_id);
$asset = $db->single();

if (!$asset) {
    setFlashMessage('error', 'Asset not found');
    header('Location: inventory.php');
    exit();
}

// Get variants if available
$db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id AND available_quantity > 0 ORDER BY id");
$db->bind(':asset_id', $asset_id);
$available_variants = $db->resultset();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate form token to prevent double submission
    if (!isset($_POST['form_token']) || !isset($_SESSION['assign_form_token']) || $_POST['form_token'] !== $_SESSION['assign_form_token']) {
        setFlashMessage('error', 'Invalid form submission. Please try again.');
        header('Location: asset_assign.php?id=' . $asset_id);
        exit();
    }
    
    // Clear the token so it can't be reused
    unset($_SESSION['assign_form_token']);
    
    $employee_id = (int)$_POST['employee_id'];
    $variant_id = !empty($_POST['variant_id']) ? (int)$_POST['variant_id'] : null;
    $quantity = (int)$_POST['quantity'];
    $assignment_date = $_POST['assignment_date'];
    $expected_return_date = !empty($_POST['expected_return_date']) ? $_POST['expected_return_date'] : null;
    $condition_on_assignment = $_POST['condition_on_assignment'];
    $notes = sanitize($_POST['notes'] ?? '');
    
    try {
        // Check available quantity
        if ($variant_id) {
            $db->query("SELECT available_quantity FROM asset_variants WHERE id = :id");
            $db->bind(':id', $variant_id);
            $variant = $db->single();
            $available = $variant['available_quantity'];
        } else {
            $available = $asset['available_quantity'];
        }
        
        if ($quantity > $available) {
            throw new Exception("Cannot assign $quantity items. Only $available available.");
        }
        
        // Create assignment
        $db->query("INSERT INTO asset_assignments (employee_id, asset_id, variant_id, quantity, assignment_date, 
                   expected_return_date, condition_on_assignment, status, notes, assigned_by) 
                   VALUES (:employee_id, :asset_id, :variant_id, :quantity, :assignment_date, 
                   :expected_return_date, :condition, 'Assigned', :notes, :assigned_by)");
        
        $db->bind(':employee_id', $employee_id);
        $db->bind(':asset_id', $asset_id);
        $db->bind(':variant_id', $variant_id);
        $db->bind(':quantity', $quantity);
        $db->bind(':assignment_date', $assignment_date);
        $db->bind(':expected_return_date', $expected_return_date);
        $db->bind(':condition', $condition_on_assignment);
        $db->bind(':notes', $notes);
        $db->bind(':assigned_by', $current_user['id']);
        $db->execute();
        
        $assignment_id = $db->lastInsertId();
        
        // Update quantities
        if ($variant_id) {
            // Get current variant quantity BEFORE update
            $db->query("SELECT available_quantity FROM asset_variants WHERE id = :id");
            $db->bind(':id', $variant_id);
            $current_variant = $db->single();
            $old_variant_qty = $current_variant['available_quantity'];
            $new_variant_qty = $old_variant_qty - $quantity;
            $new_variant_status = $new_variant_qty <= 0 ? 'Assigned' : 'Available';
            
            // Debug logging (remove after testing)
            error_log("ASSIGNMENT DEBUG: Variant ID={$variant_id}, Old Qty={$old_variant_qty}, Assigning={$quantity}, New Qty={$new_variant_qty}");
            
            // Update variant quantity and status
            $db->query("UPDATE asset_variants 
                       SET available_quantity = :new_qty,
                           status = :new_status
                       WHERE id = :id");
            $db->bind(':new_qty', $new_variant_qty);
            $db->bind(':new_status', $new_variant_status);
            $db->bind(':id', $variant_id);
            $db->execute();
            
            // Get asset quantity BEFORE recalculation
            $old_asset_qty = $asset['available_quantity'];
            
            // Recalculate main asset available quantity from all variants AFTER variant update
            $db->query("SELECT SUM(available_quantity) as total_available FROM asset_variants WHERE asset_id = :asset_id");
            $db->bind(':asset_id', $asset_id);
            $variant_sum = $db->single();
            $new_available = $variant_sum['total_available'] ?? 0;
            
            // Debug logging (remove after testing)
            error_log("ASSIGNMENT DEBUG: Asset ID={$asset_id}, Old Asset Qty={$old_asset_qty}, New Asset Qty={$new_available}, Difference=" . ($old_asset_qty - $new_available));
        } else {
            // No variants, update main asset quantity directly
            $new_available = $asset['available_quantity'] - $quantity;
        }
        
        // Update main asset quantity and status
        // Determine new status based on availability
        if ($new_available <= 0) {
            $new_status = 'Assigned';
        } elseif ($asset['status'] == 'Assigned' && $new_available > 0) {
            $new_status = 'Available';
        } else {
            $new_status = $asset['status'];
        }
        
        // Update the main asset
        $db->query("UPDATE assets SET available_quantity = :new_available, status = :new_status WHERE id = :id");
        $db->bind(':new_available', $new_available);
        $db->bind(':new_status', $new_status);
        $db->bind(':id', $asset_id);
        $update_result = $db->execute();
        
        // Verify the update happened (for debugging)
        if (!$update_result) {
            throw new Exception("Failed to update main asset quantity");
        }
        
        // Log transaction
        $db->query("INSERT INTO asset_transactions (asset_id, variant_id, employee_id, transaction_type, 
                   quantity, reference_id, new_status, performed_by, remarks) 
                   VALUES (:asset_id, :variant_id, :employee_id, 'Assigned', :quantity, :reference_id, 
                   'Assigned', :performed_by, :remarks)");
        
        $db->bind(':asset_id', $asset_id);
        $db->bind(':variant_id', $variant_id);
        $db->bind(':employee_id', $employee_id);
        $db->bind(':quantity', $quantity);
        $db->bind(':reference_id', $assignment_id);
        $db->bind(':performed_by', $current_user['id']);
        $db->bind(':remarks', "Assigned $quantity item(s) to employee");
        $db->execute();
        
        // Get employee name for audit
        $db->query("SELECT CONCAT(first_name_en, ' ', last_name_en) as name FROM employees WHERE id = :id");
        $db->bind(':id', $employee_id);
        $emp = $db->single();
        
        logAudit($db, $current_user['id'], 'Assign', 'Asset', "Assigned {$asset['asset_code']} to {$emp['name']}");
        setFlashMessage('success', 'Asset assigned successfully!');
        header('Location: asset_details.php?id=' . $asset_id);
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', 'Error assigning asset: ' . $e->getMessage());
    }
}

// Get active employees
$db->query("SELECT e.id, e.employee_code, CONCAT(e.first_name_en, ' ', e.last_name_en) as name, 
            d.name as department_name, p.name as position_name
            FROM employees e
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            WHERE e.status = 'Active'
            ORDER BY e.first_name_en, e.last_name_en");
$employees = $db->resultset();

// Get current assignments
$db->query("SELECT aa.*, e.first_name_en, e.last_name_en, e.employee_code, d.name as department_name,
            av.variant_code, av.color, av.size
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            WHERE aa.asset_id = :asset_id AND aa.status = 'Assigned'
            ORDER BY aa.assignment_date DESC");
$db->bind(':asset_id', $asset_id);
$current_assignments = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Asset - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6 max-w-6xl">
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2 text-sm text-gray-600 mb-4">
                <a href="inventory.php" class="hover:text-blue-600">Inventory</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="asset_details.php?id=<?php echo $asset_id; ?>" class="hover:text-blue-600"><?php echo htmlspecialchars($asset['asset_code']); ?></a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span>Assign</span>
            </div>

            <!-- Header -->
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Assign Asset</h2>
                <p class="text-sm sm:text-base text-gray-600">Assign <?php echo htmlspecialchars($asset['name_en']); ?> to an employee</p>
            </div>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Assignment Form -->
                <div class="lg:col-span-2">
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-user-plus text-blue-600 mr-2"></i>
                            New Assignment
                        </h3>

                        <?php if ($asset['available_quantity'] <= 0): ?>
                        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-4">
                            <p class="text-yellow-800">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                No items available for assignment. All items are currently assigned.
                            </p>
                        </div>
                        <?php else: ?>
                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="form_token" value="<?php echo $_SESSION['assign_form_token'] ?? ''; ?>">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Employee *</label>
                                <select name="employee_id" required
                                        class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                    <option value="">Select Employee</option>
                                    <?php foreach ($employees as $emp): ?>
                                    <option value="<?php echo $emp['id']; ?>">
                                        <?php echo htmlspecialchars($emp['name']); ?> 
                                        (<?php echo htmlspecialchars($emp['employee_code']); ?>) - 
                                        <?php echo htmlspecialchars($emp['department_name'] ?? 'No Dept'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <?php if (!empty($available_variants)): ?>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Variant</label>
                                <select name="variant_id" id="variant-select" onchange="updateAvailableQty()"
                                        class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                    <option value="">Select Variant (Optional)</option>
                                    <?php foreach ($available_variants as $variant): ?>
                                    <option value="<?php echo $variant['id']; ?>" data-available="<?php echo $variant['available_quantity']; ?>">
                                        <?php 
                                        $variant_desc = [];
                                        if ($variant['color']) $variant_desc[] = $variant['color'];
                                        if ($variant['size']) $variant_desc[] = 'Size: ' . $variant['size'];
                                        if ($variant['material']) $variant_desc[] = $variant['material'];
                                        echo htmlspecialchars(implode(' - ', $variant_desc)); 
                                        ?> 
                                        (Available: <?php echo $variant['available_quantity']; ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php endif; ?>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantity *</label>
                                    <input type="number" name="quantity" id="quantity-input" value="1" min="1" 
                                           max="<?php echo $asset['available_quantity']; ?>" required
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                    <p class="text-xs text-gray-500 mt-1">Available: <span id="available-qty"><?php echo $asset['available_quantity']; ?></span></p>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Condition on Assignment *</label>
                                    <select name="condition_on_assignment" required
                                            class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                        <option value="New">New</option>
                                        <option value="Good" selected>Good</option>
                                        <option value="Fair">Fair</option>
                                        <option value="Poor">Poor</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Assignment Date *</label>
                                    <input type="date" name="assignment_date" value="<?php echo date('Y-m-d'); ?>" required
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Expected Return Date</label>
                                    <input type="date" name="expected_return_date"
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                                <textarea name="notes" rows="3"
                                          class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base"
                                          placeholder="Any additional notes about this assignment"></textarea>
                            </div>

                            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t">
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                                    <i class="fas fa-check mr-2"></i>Assign Asset
                                </button>
                                <a href="asset_details.php?id=<?php echo $asset_id; ?>" 
                                   class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg text-center">
                                    <i class="fas fa-times mr-2"></i>Cancel
                                </a>
                            </div>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Asset Info & Current Assignments -->
                <div class="space-y-4 sm:space-y-6">
                    <!-- Asset Info -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-box text-purple-600 mr-2"></i>
                            Asset Info
                        </h3>
                        <div class="space-y-3 text-sm">
                            <div>
                                <label class="text-gray-500">Code</label>
                                <p class="font-medium"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Name</label>
                                <p class="font-medium"><?php echo htmlspecialchars($asset['name_en']); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Category</label>
                                <p><?php echo htmlspecialchars($asset['category_name']); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Branch</label>
                                <p><?php echo htmlspecialchars($asset['branch_name']); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Quantity</label>
                                <p class="font-medium">
                                    <span class="text-green-600"><?php echo $asset['available_quantity']; ?></span> 
                                    / <?php echo $asset['total_quantity']; ?>
                                </p>
                            </div>
                            <div>
                                <label class="text-gray-500">Status</label>
                                <div><?php echo getStatusBadge($asset['status'], 'asset'); ?></div>
                            </div>
                            <div>
                                <label class="text-gray-500">Condition</label>
                                <div><?php echo getStatusBadge($asset['condition_status'], 'condition'); ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Assignments -->
                    <?php if (!empty($current_assignments)): ?>
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-users text-green-600 mr-2"></i>
                            Current Assignments (<?php echo count($current_assignments); ?>)
                        </h3>
                        <div class="space-y-3">
                            <?php foreach ($current_assignments as $assignment): ?>
                            <div class="border border-gray-200 rounded-lg p-3 text-sm">
                                <div class="font-medium text-gray-800">
                                    <?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?>
                                </div>
                                <div class="text-xs text-gray-600">
                                    <?php echo htmlspecialchars($assignment['employee_code']); ?> • 
                                    <?php echo htmlspecialchars($assignment['department_name']); ?>
                                </div>
                                <?php if ($assignment['variant_code']): ?>
                                <div class="text-xs text-gray-500 mt-1">
                                    Variant: <?php echo htmlspecialchars($assignment['variant_code']); ?>
                                    <?php if ($assignment['color'] || $assignment['size']): ?>
                                    (<?php echo htmlspecialchars(($assignment['color'] ?? '') . ' ' . ($assignment['size'] ?? '')); ?>)
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <div class="flex justify-between items-center mt-2 pt-2 border-t">
                                    <span class="text-xs text-gray-500">
                                        <i class="fas fa-calendar mr-1"></i><?php echo formatDate($assignment['assignment_date']); ?>
                                    </span>
                                    <span class="px-2 py-0.5 bg-green-100 text-green-800 rounded text-xs">
                                        Qty: <?php echo $assignment['quantity']; ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        function updateAvailableQty() {
            const variantSelect = document.getElementById('variant-select');
            const quantityInput = document.getElementById('quantity-input');
            const availableQtySpan = document.getElementById('available-qty');
            
            if (variantSelect.value) {
                const selectedOption = variantSelect.options[variantSelect.selectedIndex];
                const available = parseInt(selectedOption.getAttribute('data-available'));
                availableQtySpan.textContent = available;
                quantityInput.max = available;
                if (parseInt(quantityInput.value) > available) {
                    quantityInput.value = available;
                }
            } else {
                availableQtySpan.textContent = <?php echo $asset['available_quantity']; ?>;
                quantityInput.max = <?php echo $asset['available_quantity']; ?>;
            }
        }
    </script>
</body>
</html>
