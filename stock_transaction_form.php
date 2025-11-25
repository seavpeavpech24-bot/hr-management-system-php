<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Get stock items
$db->query("SELECT * FROM stock_items WHERE is_active = 1 ORDER BY name");
$stock_items = $db->resultset();

// Get employees
$db->query("SELECT id, employee_code, first_name_en, last_name_en FROM employees WHERE status = 'Active' ORDER BY first_name_en");
$employees = $db->resultset();

// Get vendors
$db->query("SELECT * FROM vendors WHERE is_active = 1 ORDER BY name");
$vendors = $db->resultset();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stock_item_id = (int)$_POST['stock_item_id'];
    $transaction_type = sanitize($_POST['transaction_type']);
    $quantity = (int)$_POST['quantity'];
    $unit_price = $_POST['unit_price'] ? (float)$_POST['unit_price'] : null;
    $transaction_date = sanitize($_POST['transaction_date']);
    $employee_id = $_POST['employee_id'] ? (int)$_POST['employee_id'] : null;
    $vendor_id = $_POST['vendor_id'] ? (int)$_POST['vendor_id'] : null;
    $reference_no = sanitize($_POST['reference_no']);
    $notes = sanitize($_POST['notes']);
    
    $errors = validateRequired([
        'stock_item_id' => $stock_item_id,
        'transaction_type' => $transaction_type,
        'quantity' => $quantity,
        'transaction_date' => $transaction_date
    ]);
    
    // Validate quantity (allow negative for Adjustment)
    if ($transaction_type === 'Adjustment') {
        if ($quantity == 0) {
            $errors[] = 'Adjustment quantity cannot be zero';
        }
    } else {
        if ($quantity <= 0) {
            $errors[] = 'Quantity must be greater than 0';
        }
    }
    
    // Validate sufficient stock for Issue/Transfer
    if (in_array($transaction_type, ['Issue', 'Transfer']) && empty($errors)) {
        $db->query("SELECT quantity FROM stock_items WHERE id = :id");
        $db->bind(':id', $stock_item_id);
        $current_item = $db->single();
        if ($current_item && $current_item['quantity'] < $quantity) {
            $errors[] = "Insufficient stock. Available: {$current_item['quantity']}";
        }
    }
    
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Calculate total amount
            $total_amount = $unit_price ? ($unit_price * $quantity) : null;
            
            // Insert transaction
            $db->query("INSERT INTO stock_transactions 
                       (stock_item_id, transaction_type, quantity, unit_price, total_amount,
                        reference_no, transaction_date, employee_id, vendor_id, notes, created_by)
                       VALUES (:stock_item_id, :transaction_type, :quantity, :unit_price, :total_amount,
                               :reference_no, :transaction_date, :employee_id, :vendor_id, :notes, :created_by)");
            $db->bind(':stock_item_id', $stock_item_id);
            $db->bind(':transaction_type', $transaction_type);
            $db->bind(':quantity', $quantity);
            $db->bind(':unit_price', $unit_price);
            $db->bind(':total_amount', $total_amount);
            $db->bind(':reference_no', $reference_no);
            $db->bind(':transaction_date', $transaction_date);
            $db->bind(':employee_id', $employee_id);
            $db->bind(':vendor_id', $vendor_id);
            $db->bind(':notes', $notes);
            $db->bind(':created_by', $current_user['id']);
            $db->execute();
            
            // Update stock quantity based on transaction type
            if (in_array($transaction_type, ['Purchase', 'Return'])) {
                $db->query("UPDATE stock_items SET quantity = quantity + :quantity WHERE id = :id");
                $db->bind(':quantity', $quantity);
            } elseif (in_array($transaction_type, ['Issue', 'Transfer'])) {
                $db->query("UPDATE stock_items SET quantity = quantity - :quantity WHERE id = :id");
                $db->bind(':quantity', $quantity);
            } elseif ($transaction_type === 'Adjustment') {
                // For adjustment, quantity can be positive or negative
                $db->query("UPDATE stock_items SET quantity = quantity + :quantity WHERE id = :id");
                $db->bind(':quantity', $quantity); // Can be negative
            }
            $db->bind(':id', $stock_item_id);
            $db->execute();
            
            // Get stock item name for logging
            $db->query("SELECT name FROM stock_items WHERE id = :id");
            $db->bind(':id', $stock_item_id);
            $item = $db->single();
            
            // Prepare detailed audit data
            $audit_data = [
                'transaction_type' => $transaction_type,
                'stock_item_id' => $stock_item_id,
                'stock_item_name' => $item['name'],
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'total_amount' => $total_amount,
                'old_quantity' => $current_item['quantity'],
                'new_quantity' => $current_item['quantity'] + ($transaction_type === 'Issue' || $transaction_type === 'Transfer' ? -$quantity : $quantity),
                'reference_no' => $reference_no,
                'transaction_date' => $transaction_date,
                'employee_id' => $employee_id,
                'vendor_id' => $vendor_id,
                'notes' => $notes
            ];
            
            logAudit($db, $current_user['id'], 'Create', 'Stock', 
                    "Stock transaction: $transaction_type - {$item['name']} (Qty: $quantity)", $stock_item_id, $audit_data);
            
            $db->endTransaction();
            
            setFlashMessage('success', 'Stock transaction recorded successfully');
            header('Location: stock_items.php');
            exit();
        } catch (Exception $e) {
            $db->cancelTransaction();
            $errors[] = 'Failed to record transaction: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Stock Transaction</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6 max-w-3xl">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">New Stock Transaction</h2>

            <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="bg-white shadow-md rounded-xl p-6">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Stock Item <span class="text-red-500">*</span>
                    </label>
                    <select name="stock_item_id" id="stock_item_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                            required>
                        <option value="">Select Stock Item</option>
                        <?php foreach ($stock_items as $item): ?>
                        <option value="<?php echo $item['id']; ?>" 
                                data-price="<?php echo $item['unit_price']; ?>"
                                data-qty="<?php echo $item['quantity']; ?>">
                            <?php echo htmlspecialchars($item['name']); ?> 
                            (Code: <?php echo htmlspecialchars($item['item_code']); ?>, 
                            Current Qty: <?php echo $item['quantity']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Transaction Type <span class="text-red-500">*</span>
                        </label>
                        <select name="transaction_type" id="transaction_type"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                required>
                            <option value="">Select Type</option>
                            <option value="Purchase">Purchase (Add Stock)</option>
                            <option value="Issue">Issue (Remove Stock)</option>
                            <option value="Return">Return (Add Stock)</option>
                            <option value="Adjustment">Adjustment</option>
                            <option value="Transfer">Transfer (Remove Stock)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Transaction Date <span class="text-red-500">*</span>
                        </label>
                        <input type="date" name="transaction_date" value="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Quantity <span class="text-red-500">*</span>
                        </label>
                        <input type="number" name="quantity" id="quantity" min="1"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required>
                        <p class="text-xs text-gray-500 mt-1" id="quantity-hint">For Adjustment: use positive to add, negative to subtract</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Unit Price</label>
                        <input type="number" name="unit_price" id="unit_price" step="0.01" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-4" id="employee_field" style="display:none;">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee (For Issue/Return)</label>
                    <select name="employee_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Employee</option>
                        <?php foreach ($employees as $emp): ?>
                        <option value="<?php echo $emp['id']; ?>">
                            <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4" id="vendor_field" style="display:none;">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Vendor (For Purchase)</label>
                    <select name="vendor_id" 
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Vendor</option>
                        <?php foreach ($vendors as $vendor): ?>
                        <option value="<?php echo $vendor['id']; ?>">
                            <?php echo htmlspecialchars($vendor['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reference Number</label>
                    <input type="text" name="reference_no" 
                           placeholder="e.g., PO-2024-001, INV-123"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <div class="flex gap-2">
                    <a href="stock_items.php" 
                       class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 text-center">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700">
                        Record Transaction
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        // Auto-fill unit price when stock item is selected
        document.getElementById('stock_item_id').addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            const price = selected.getAttribute('data-price');
            if (price) {
                document.getElementById('unit_price').value = price;
            }
        });

        // Show/hide fields based on transaction type
        document.getElementById('transaction_type').addEventListener('change', function() {
            const type = this.value;
            const employeeField = document.getElementById('employee_field');
            const vendorField = document.getElementById('vendor_field');
            const quantityInput = document.getElementById('quantity');
            const quantityHint = document.getElementById('quantity-hint');
            
            employeeField.style.display = 'none';
            vendorField.style.display = 'none';
            
            if (type === 'Issue' || type === 'Return') {
                employeeField.style.display = 'block';
            } else if (type === 'Purchase') {
                vendorField.style.display = 'block';
            }
            
            // Allow negative values for Adjustment
            if (type === 'Adjustment') {
                quantityInput.removeAttribute('min');
                quantityHint.style.display = 'block';
            } else {
                quantityInput.setAttribute('min', '1');
                quantityHint.style.display = 'none';
            }
        });
    </script>
</body>
</html>
