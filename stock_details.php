<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Get stock item ID
$stock_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$stock_id) {
    header('Location: stock_items.php');
    exit();
}

// Get stock item details
$db->query("SELECT si.*, sc.name as category_name, v.name as vendor_name, v.contact_person, v.phone as vendor_phone,
          CASE 
              WHEN si.quantity = 0 THEN 'Out of Stock'
              WHEN si.quantity <= si.min_stock_level THEN 'Low Stock'
              WHEN si.max_stock_level IS NOT NULL AND si.quantity >= si.max_stock_level THEN 'Overstock'
              ELSE 'Normal'
          END as stock_status
          FROM stock_items si
          LEFT JOIN stock_categories sc ON si.category_id = sc.id
          LEFT JOIN vendors v ON si.vendor_id = v.id
          WHERE si.id = :id AND si.is_active = 1");
$db->bind(':id', $stock_id);
$item = $db->single();

if (!$item) {
    setFlashMessage('error', 'Stock item not found');
    header('Location: stock_items.php');
    exit();
}

// Get all transactions for this item
$db->query("SELECT st.*, 
          e.employee_code, CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
          v.name as vendor_name,
          u.username as created_by_name
          FROM stock_transactions st
          LEFT JOIN employees e ON st.employee_id = e.id
          LEFT JOIN vendors v ON st.vendor_id = v.id
          LEFT JOIN users u ON st.created_by = u.id
          WHERE st.stock_item_id = :stock_id
          ORDER BY st.transaction_date DESC, st.created_at DESC");
$db->bind(':stock_id', $stock_id);
$transactions = $db->resultset();

// Calculate statistics
$total_purchased = 0;
$total_issued = 0;
$total_returned = 0;
$total_adjusted = 0;

foreach ($transactions as $trans) {
    switch ($trans['transaction_type']) {
        case 'Purchase':
            $total_purchased += $trans['quantity'];
            break;
        case 'Issue':
            $total_issued += $trans['quantity'];
            break;
        case 'Return':
            $total_returned += $trans['quantity'];
            break;
        case 'Adjustment':
            $total_adjusted += $trans['quantity'];
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($item['name']); ?> - Stock Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6">
            <?php include 'includes/toast_modal.php'; ?>
            
            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <a href="stock_items.php" class="text-gray-600 hover:text-gray-900">
                            <i class="fas fa-arrow-left"></i>
                        </a>
                        <h2 class="text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($item['name']); ?></h2>
                    </div>
                    <p class="text-gray-600 text-sm">Item Code: <span class="font-mono font-semibold"><?php echo htmlspecialchars($item['item_code']); ?></span></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button onclick="openTransactionModal('Purchase')" 
                            class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-2"></i>Purchase
                    </button>
                    <button onclick="openTransactionModal('Issue')" 
                            class="bg-orange-600 hover:bg-orange-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-minus mr-2"></i>Issue
                    </button>
                    <button onclick="openTransactionModal('Return')" 
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-undo mr-2"></i>Return
                    </button>
                    <button onclick="openTransactionModal('Adjustment')" 
                            class="bg-purple-600 hover:bg-purple-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-sliders-h mr-2"></i>Adjust
                    </button>
                    <a href="stock_item_form.php?id=<?php echo $item['id']; ?>" 
                       class="bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-edit mr-2"></i>Edit
                    </a>
                </div>
            </div>

            <!-- Item Details Card -->
            <div class="bg-white shadow-md rounded-xl p-6 mb-6">
                <h3 class="text-lg font-semibold mb-4 text-gray-800">Item Information</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div>
                        <label class="text-sm text-gray-500">Category</label>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['category_name'] ?? '-'); ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Current Quantity</label>
                        <p class="font-medium text-2xl <?php echo $item['quantity'] <= $item['min_stock_level'] ? 'text-red-600' : 'text-gray-900'; ?>">
                            <?php echo $item['quantity']; ?> <span class="text-sm text-gray-500"><?php echo htmlspecialchars($item['unit_of_measure'] ?? 'units'); ?></span>
                        </p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Status</label>
                        <?php
                        $status_class = [
                            'Out of Stock' => 'bg-red-100 text-red-800',
                            'Low Stock' => 'bg-orange-100 text-orange-800',
                            'Overstock' => 'bg-purple-100 text-purple-800',
                            'Normal' => 'bg-green-100 text-green-800'
                        ];
                        $class = $status_class[$item['stock_status']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                        <p><span class="px-3 py-1 text-sm font-medium <?php echo $class; ?> rounded-full inline-block">
                            <?php echo $item['stock_status']; ?>
                        </span></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Unit Price</label>
                        <p class="font-medium text-gray-900">$<?php echo number_format($item['unit_price'] ?? 0, 2); ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Min Stock Level</label>
                        <p class="font-medium text-gray-900"><?php echo $item['min_stock_level']; ?></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Max Stock Level</label>
                        <p class="font-medium text-gray-900"><?php echo $item['max_stock_level'] ?? '-'; ?></p>
                    </div>
                    <?php if (!empty($item['vendor_name'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Vendor</label>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['vendor_name']); ?></p>
                        <?php if (!empty($item['contact_person'])): ?>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($item['contact_person']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($item['location'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Location</label>
                        <p class="font-medium text-gray-900"><?php echo htmlspecialchars($item['location']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($item['barcode'])): ?>
                    <div>
                        <label class="text-sm text-gray-500">Barcode</label>
                        <p class="font-medium text-gray-900 font-mono"><?php echo htmlspecialchars($item['barcode']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($item['description'])): ?>
                <div class="mt-4 pt-4 border-t">
                    <label class="text-sm text-gray-500">Description</label>
                    <p class="text-gray-900 mt-1"><?php echo nl2br(htmlspecialchars($item['description'])); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white shadow-md rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Purchased</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo $total_purchased; ?></p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-lg">
                            <i class="fas fa-plus text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white shadow-md rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Issued</p>
                            <p class="text-2xl font-bold text-orange-600"><?php echo $total_issued; ?></p>
                        </div>
                        <div class="bg-orange-100 p-3 rounded-lg">
                            <i class="fas fa-minus text-orange-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white shadow-md rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Total Returned</p>
                            <p class="text-2xl font-bold text-blue-600"><?php echo $total_returned; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-lg">
                            <i class="fas fa-undo text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white shadow-md rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Adjustments</p>
                            <p class="text-2xl font-bold text-purple-600"><?php echo abs($total_adjusted); ?></p>
                        </div>
                        <div class="bg-purple-100 p-3 rounded-lg">
                            <i class="fas fa-sliders-h text-purple-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Transaction History -->
            <div class="bg-white shadow-md rounded-xl overflow-hidden">
                <div class="p-6 border-b">
                    <h3 class="text-lg font-semibold text-gray-800">Transaction History</h3>
                    <p class="text-sm text-gray-600 mt-1"><?php echo count($transactions); ?> total transactions</p>
                </div>
                
                <?php if (empty($transactions)): ?>
                <div class="p-12 text-center text-gray-500">
                    <i class="fas fa-inbox text-4xl mb-3 block"></i>
                    <p>No transactions found for this item</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Unit Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Total</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Related To</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden xl:table-cell">Reference</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">By</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($transactions as $trans): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo date('M d, Y', strtotime($trans['transaction_date'])); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $type_class = [
                                        'Purchase' => 'bg-green-100 text-green-800',
                                        'Issue' => 'bg-orange-100 text-orange-800',
                                        'Return' => 'bg-blue-100 text-blue-800',
                                        'Adjustment' => 'bg-purple-100 text-purple-800',
                                        'Transfer' => 'bg-indigo-100 text-indigo-800'
                                    ];
                                    $class = $type_class[$trans['transaction_type']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs font-medium <?php echo $class; ?> rounded-full">
                                        <?php echo $trans['transaction_type']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <?php
                                    $sign = in_array($trans['transaction_type'], ['Purchase', 'Return']) ? '+' : '-';
                                    $color = in_array($trans['transaction_type'], ['Purchase', 'Return']) ? 'text-green-600' : 'text-orange-600';
                                    if ($trans['transaction_type'] === 'Adjustment') {
                                        $sign = $trans['quantity'] >= 0 ? '+' : '';
                                        $color = 'text-purple-600';
                                    }
                                    ?>
                                    <span class="font-medium <?php echo $color; ?>">
                                        <?php echo $sign . $trans['quantity']; ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden md:table-cell">
                                    <?php echo $trans['unit_price'] ? '$' . number_format($trans['unit_price'], 2) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden lg:table-cell">
                                    <?php echo $trans['total_amount'] ? '$' . number_format($trans['total_amount'], 2) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900 hidden lg:table-cell">
                                    <?php 
                                    if ($trans['employee_name']) {
                                        echo '<i class="fas fa-user text-gray-400 mr-1"></i>' . htmlspecialchars($trans['employee_name']);
                                    } elseif ($trans['vendor_name']) {
                                        echo '<i class="fas fa-building text-gray-400 mr-1"></i>' . htmlspecialchars($trans['vendor_name']);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-500 hidden xl:table-cell">
                                    <?php echo $trans['reference_no'] ? htmlspecialchars($trans['reference_no']) : '-'; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($trans['created_by_name'] ?? 'System'); ?>
                                </td>
                            </tr>
                            <?php if (!empty($trans['notes'])): ?>
                            <tr class="bg-gray-50">
                                <td colspan="8" class="px-6 py-2 text-sm text-gray-600">
                                    <i class="fas fa-comment text-gray-400 mr-2"></i>
                                    <?php echo htmlspecialchars($trans['notes']); ?>
                                </td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Transaction Modal -->
    <div id="transactionModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-xl p-6 max-w-md w-full max-h-[90vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold">
                    <span id="modalTitle">Stock Transaction</span>
                </h3>
                <button onclick="closeTransactionModal()" class="text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>

            <form id="transactionForm">
                <input type="hidden" id="stockItemId" value="<?php echo $item['id']; ?>">
                <input type="hidden" id="transactionType" name="transaction_type">

                <!-- Current Stock Info -->
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-3 mb-4">
                    <p class="text-sm text-blue-800">
                        <strong>Current Stock:</strong> <?php echo $item['quantity']; ?> <?php echo htmlspecialchars($item['unit_of_measure'] ?? 'units'); ?>
                    </p>
                </div>

                <!-- Quantity -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Quantity <span class="text-red-500">*</span>
                    </label>
                    <input type="number" id="quantity" name="quantity" required min="1"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-gray-500 mt-1" id="quantityHint"></p>
                </div>

                <!-- Unit Price -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit Price</label>
                    <input type="number" id="unitPrice" name="unit_price" step="0.01" min="0"
                           value="<?php echo $item['unit_price'] ?? ''; ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Employee (for Issue/Return) -->
                <div class="mb-4 hidden" id="employeeField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee</label>
                    <select id="employeeId" name="employee_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Employee</option>
                        <?php
                        $db->query("SELECT id, employee_code, first_name_en, last_name_en FROM employees WHERE status = 'Active' ORDER BY first_name_en");
                        $employees = $db->resultset();
                        foreach ($employees as $emp):
                        ?>
                        <option value="<?php echo $emp['id']; ?>">
                            <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Vendor (for Purchase) -->
                <div class="mb-4 hidden" id="vendorField">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Vendor</label>
                    <select id="vendorId" name="vendor_id"
                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Vendor</option>
                        <?php
                        $db->query("SELECT * FROM vendors WHERE is_active = 1 ORDER BY name");
                        $vendors = $db->resultset();
                        foreach ($vendors as $vendor):
                        ?>
                        <option value="<?php echo $vendor['id']; ?>">
                            <?php echo htmlspecialchars($vendor['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Reference Number -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reference Number</label>
                    <input type="text" id="referenceNo" name="reference_no"
                           placeholder="e.g., PO-2024-001, INV-123"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Date -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">
                        Transaction Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" id="transactionDate" name="transaction_date" required
                           value="<?php echo date('Y-m-d'); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Notes -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea id="notes" name="notes" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <!-- Buttons -->
                <div class="flex gap-2">
                    <button type="button" onclick="closeTransactionModal()"
                            class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                        Cancel
                    </button>
                    <button type="submit" id="submitBtn"
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <i class="fas fa-save mr-2"></i>Submit
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const currentStock = <?php echo $item['quantity']; ?>;
        
        function openTransactionModal(type) {
            const modal = document.getElementById('transactionModal');
            const modalTitle = document.getElementById('modalTitle');
            const transactionType = document.getElementById('transactionType');
            const quantityInput = document.getElementById('quantity');
            const quantityHint = document.getElementById('quantityHint');
            const employeeField = document.getElementById('employeeField');
            const vendorField = document.getElementById('vendorField');
            const submitBtn = document.getElementById('submitBtn');
            
            // Set transaction type
            transactionType.value = type;
            modalTitle.textContent = type + ' Stock';
            
            // Reset form
            document.getElementById('transactionForm').reset();
            quantityInput.value = '';
            quantityInput.setAttribute('min', '1');
            quantityHint.style.display = 'none';
            employeeField.classList.add('hidden');
            vendorField.classList.add('hidden');
            
            // Configure based on type
            switch(type) {
                case 'Purchase':
                    submitBtn.className = 'flex-1 px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700';
                    vendorField.classList.remove('hidden');
                    quantityHint.textContent = 'Enter quantity to add to stock';
                    quantityHint.style.display = 'block';
                    break;
                    
                case 'Issue':
                    submitBtn.className = 'flex-1 px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700';
                    employeeField.classList.remove('hidden');
                    quantityHint.textContent = `Maximum available: ${currentStock}`;
                    quantityHint.style.display = 'block';
                    quantityInput.setAttribute('max', currentStock);
                    break;
                    
                case 'Return':
                    submitBtn.className = 'flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700';
                    employeeField.classList.remove('hidden');
                    quantityHint.textContent = 'Enter quantity being returned';
                    quantityHint.style.display = 'block';
                    break;
                    
                case 'Adjustment':
                    submitBtn.className = 'flex-1 px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700';
                    quantityInput.removeAttribute('min');
                    quantityInput.removeAttribute('max');
                    quantityHint.textContent = 'Use positive (+) to add or negative (-) to subtract';
                    quantityHint.style.display = 'block';
                    break;
            }
            
            modal.classList.remove('hidden');
        }
        
        function closeTransactionModal() {
            document.getElementById('transactionModal').classList.add('hidden');
            document.getElementById('transactionForm').reset();
        }
        
        // Handle form submission
        document.getElementById('transactionForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('stock_item_id', document.getElementById('stockItemId').value);
            
            const submitBtn = document.getElementById('submitBtn');
            const originalText = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            
            fetch('api/stock_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showToast('Success!', `Stock updated from ${data.old_quantity} to ${data.new_quantity}`, 'success');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showToast('Error', data.message, 'error');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                showToast('Error', error.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            });
        });
        
        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeTransactionModal();
            }
        });
        
        // Close modal on background click
        document.getElementById('transactionModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeTransactionModal();
            }
        });
    </script>
</body>
</html>
