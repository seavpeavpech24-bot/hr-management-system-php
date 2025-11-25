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

// Get variants if any
$db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id ORDER BY id");
$db->bind(':asset_id', $asset_id);
$variants = $db->resultset();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $adjustment_type = $_POST['adjustment_type']; // 'increase' or 'decrease'
    $adjustment_reason = sanitize($_POST['adjustment_reason']);
    $remarks = sanitize($_POST['remarks'] ?? '');
    $has_variants = !empty($variants);
    
    try {
        $db->beginTransaction();
        
        if ($has_variants && isset($_POST['variant_adjustments'])) {
            // Adjust variants
            $total_adjusted = 0;
            
            foreach ($_POST['variant_adjustments'] as $variant_id => $adjustment_qty) {
                $adjustment_qty = (int)$adjustment_qty;
                
                if ($adjustment_qty <= 0) continue;
                
                // Get current variant quantities
                $db->query("SELECT * FROM asset_variants WHERE id = :id AND asset_id = :asset_id");
                $db->bind(':id', $variant_id);
                $db->bind(':asset_id', $asset_id);
                $variant = $db->single();
                
                if (!$variant) continue;
                
                $new_total = $variant['total_quantity'];
                $new_available = $variant['available_quantity'];
                
                if ($adjustment_type === 'increase') {
                    $new_total += $adjustment_qty;
                    $new_available += $adjustment_qty;
                } else {
                    // Decrease
                    if ($adjustment_qty > $variant['available_quantity']) {
                        throw new Exception("Cannot decrease variant {$variant['variant_code']} by {$adjustment_qty}. Only {$variant['available_quantity']} available.");
                    }
                    $new_total -= $adjustment_qty;
                    $new_available -= $adjustment_qty;
                }
                
                // Update variant
                $db->query("UPDATE asset_variants SET total_quantity = :total, available_quantity = :available WHERE id = :id");
                $db->bind(':total', $new_total);
                $db->bind(':available', $new_available);
                $db->bind(':id', $variant_id);
                $db->execute();
                
                // Record transaction for variant
                $transaction_type = $adjustment_type === 'increase' ? 'Added' : 'Disposed';
                $db->query("INSERT INTO asset_transactions (asset_id, variant_id, transaction_type, quantity, 
                           new_status, new_condition, performed_by, remarks) 
                           VALUES (:asset_id, :variant_id, :transaction_type, :quantity, :status, :condition, :performed_by, :remarks)");
                $db->bind(':asset_id', $asset_id);
                $db->bind(':variant_id', $variant_id);
                $db->bind(':transaction_type', $transaction_type);
                $db->bind(':quantity', $adjustment_qty);
                $db->bind(':status', $variant['status']);
                $db->bind(':condition', $variant['condition_status']);
                $db->bind(':performed_by', $current_user['id']);
                $db->bind(':remarks', "Quantity adjustment ({$adjustment_reason}): " . ($adjustment_type === 'increase' ? '+' : '-') . $adjustment_qty . ". " . $remarks);
                $db->execute();
                
                $total_adjusted += $adjustment_qty;
            }
            
            // Recalculate asset totals from variants
            $db->query("SELECT SUM(total_quantity) as total, SUM(available_quantity) as available 
                       FROM asset_variants WHERE asset_id = :asset_id");
            $db->bind(':asset_id', $asset_id);
            $totals = $db->single();
            
            $db->query("UPDATE assets SET total_quantity = :total, available_quantity = :available WHERE id = :id");
            $db->bind(':total', $totals['total']);
            $db->bind(':available', $totals['available']);
            $db->bind(':id', $asset_id);
            $db->execute();
            
        } else {
            // Adjust main asset (no variants)
            $adjustment_qty = (int)$_POST['adjustment_quantity'];
            
            if ($adjustment_qty <= 0) {
                throw new Exception("Adjustment quantity must be greater than 0");
            }
            
            $new_total = $asset['total_quantity'];
            $new_available = $asset['available_quantity'];
            
            if ($adjustment_type === 'increase') {
                $new_total += $adjustment_qty;
                $new_available += $adjustment_qty;
            } else {
                // Decrease
                if ($adjustment_qty > $asset['available_quantity']) {
                    throw new Exception("Cannot decrease by {$adjustment_qty}. Only {$asset['available_quantity']} available.");
                }
                $new_total -= $adjustment_qty;
                $new_available -= $adjustment_qty;
            }
            
            // Update asset
            $db->query("UPDATE assets SET total_quantity = :total, available_quantity = :available WHERE id = :id");
            $db->bind(':total', $new_total);
            $db->bind(':available', $new_available);
            $db->bind(':id', $asset_id);
            $db->execute();
            
            // Record transaction
            $transaction_type = $adjustment_type === 'increase' ? 'Added' : 'Disposed';
            $db->query("INSERT INTO asset_transactions (asset_id, transaction_type, quantity, 
                       new_status, new_condition, performed_by, remarks) 
                       VALUES (:asset_id, :transaction_type, :quantity, :status, :condition, :performed_by, :remarks)");
            $db->bind(':asset_id', $asset_id);
            $db->bind(':transaction_type', $transaction_type);
            $db->bind(':quantity', $adjustment_qty);
            $db->bind(':status', $asset['status']);
            $db->bind(':condition', $asset['condition_status']);
            $db->bind(':performed_by', $current_user['id']);
            $db->bind(':remarks', "Quantity adjustment ({$adjustment_reason}): " . ($adjustment_type === 'increase' ? '+' : '-') . $adjustment_qty . ". " . $remarks);
            $db->execute();
        }
        
        $db->endTransaction();
        
        logAudit($db, $current_user['id'], 'Update', 'Asset', "Adjusted quantity for asset: {$asset['name_en']} ({$asset['asset_code']})");
        setFlashMessage('success', 'Asset quantity adjusted successfully!');
        header('Location: asset_details.php?id=' . $asset_id);
        exit();
        
    } catch (Exception $e) {
        $db->cancelTransaction();
        setFlashMessage('error', 'Error adjusting quantity: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Adjust Quantity - <?php echo htmlspecialchars($asset['asset_code']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6 max-w-4xl">
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2 text-sm text-gray-600 mb-4">
                <a href="inventory.php" class="hover:text-blue-600">Inventory</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <a href="asset_details.php?id=<?php echo $asset_id; ?>" class="hover:text-blue-600"><?php echo htmlspecialchars($asset['asset_code']); ?></a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span>Adjust Quantity</span>
            </div>

            <!-- Header -->
            <div class="mb-6">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Adjust Asset Quantity</h2>
                <p class="text-sm sm:text-base text-gray-600">Increase or decrease the quantity of this asset</p>
            </div>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <!-- Asset Info Card -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="flex items-start gap-4">
                    <?php if ($asset['image_url'] && file_exists($asset['image_url'])): ?>
                    <img src="<?php echo htmlspecialchars($asset['image_url']); ?>" 
                         alt="<?php echo htmlspecialchars($asset['name_en']); ?>"
                         class="w-20 h-20 object-cover rounded-lg border">
                    <?php else: ?>
                    <div class="w-20 h-20 bg-gray-200 rounded-lg flex items-center justify-center">
                        <i class="fas fa-box text-gray-400 text-2xl"></i>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($asset['name_en']); ?></h3>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
                        <div class="flex flex-wrap gap-4 mt-2 text-sm">
                            <div>
                                <span class="text-gray-500">Category:</span>
                                <span class="font-medium"><?php echo htmlspecialchars($asset['category_name']); ?></span>
                            </div>
                            <div>
                                <span class="text-gray-500">Branch:</span>
                                <span class="font-medium"><?php echo htmlspecialchars($asset['branch_name']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Quantities -->
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-4 pt-4 border-t">
                    <div class="bg-blue-50 rounded-lg p-3">
                        <div class="text-xs text-gray-600 mb-1">Total Quantity</div>
                        <div class="text-2xl font-bold text-blue-600"><?php echo $asset['total_quantity']; ?></div>
                    </div>
                    <div class="bg-green-50 rounded-lg p-3">
                        <div class="text-xs text-gray-600 mb-1">Available</div>
                        <div class="text-2xl font-bold text-green-600"><?php echo $asset['available_quantity']; ?></div>
                    </div>
                    <div class="bg-purple-50 rounded-lg p-3">
                        <div class="text-xs text-gray-600 mb-1">In Use</div>
                        <div class="text-2xl font-bold text-purple-600"><?php echo $asset['total_quantity'] - $asset['available_quantity']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Adjustment Form -->
            <form method="POST" class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                <!-- Adjustment Type -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-3">Adjustment Type *</label>
                    <div class="grid grid-cols-2 gap-4">
                        <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-green-500 has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                            <input type="radio" name="adjustment_type" value="increase" required class="mr-3" onchange="updateAdjustmentUI()">
                            <div>
                                <div class="flex items-center gap-2 font-medium text-gray-800">
                                    <i class="fas fa-plus-circle text-green-600"></i>
                                    Increase Quantity
                                </div>
                                <div class="text-xs text-gray-600 mt-1">Add more units to inventory</div>
                            </div>
                        </label>
                        
                        <label class="relative flex items-center p-4 border-2 border-gray-300 rounded-lg cursor-pointer hover:border-red-500 has-[:checked]:border-red-500 has-[:checked]:bg-red-50">
                            <input type="radio" name="adjustment_type" value="decrease" required class="mr-3" onchange="updateAdjustmentUI()">
                            <div>
                                <div class="flex items-center gap-2 font-medium text-gray-800">
                                    <i class="fas fa-minus-circle text-red-600"></i>
                                    Decrease Quantity
                                </div>
                                <div class="text-xs text-gray-600 mt-1">Remove units from inventory</div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Adjustment Reason -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason for Adjustment *</label>
                    <select name="adjustment_reason" required class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        <option value="">Select reason...</option>
                        <option value="New Purchase">New Purchase</option>
                        <option value="Stock Correction">Stock Correction</option>
                        <option value="Damaged">Damaged</option>
                        <option value="Lost">Lost</option>
                        <option value="Stolen">Stolen</option>
                        <option value="Donated">Donated</option>
                        <option value="Sold">Sold</option>
                        <option value="Expired">Expired</option>
                        <option value="Inventory Count">Inventory Count</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <?php if (!empty($variants)): ?>
                <!-- Variant Adjustments -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                        Adjust Variants
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($variants as $variant): ?>
                        <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <div class="font-medium text-sm"><?php echo htmlspecialchars($variant['variant_code']); ?></div>
                                    <div class="text-xs text-gray-600 mt-1">
                                        <?php if ($variant['color']): ?>
                                        <span class="mr-2"><i class="fas fa-palette mr-1"></i><?php echo htmlspecialchars($variant['color']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($variant['size']): ?>
                                        <span class="mr-2"><i class="fas fa-ruler mr-1"></i><?php echo htmlspecialchars($variant['size']); ?></span>
                                        <?php endif; ?>
                                        <?php if ($variant['material']): ?>
                                        <span><i class="fas fa-cube mr-1"></i><?php echo htmlspecialchars($variant['material']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-gray-600">Current</div>
                                    <div class="font-bold text-blue-600"><?php echo $variant['available_quantity']; ?> / <?php echo $variant['total_quantity']; ?></div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-700 mb-1">Adjustment Quantity</label>
                                <input type="number" name="variant_adjustments[<?php echo $variant['id']; ?>]" 
                                       min="0" value="0" 
                                       class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <!-- Simple Quantity Adjustment -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Adjustment Quantity *</label>
                    <input type="number" name="adjustment_quantity" min="1" value="1" required
                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    <p class="text-xs text-gray-500 mt-1">Enter the number of units to add or remove</p>
                </div>
                <?php endif; ?>

                <!-- Remarks -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Additional Notes</label>
                    <textarea name="remarks" rows="3" 
                              class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"
                              placeholder="Add any additional details about this adjustment..."></textarea>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg flex items-center justify-center">
                        <i class="fas fa-save mr-2"></i>Save Adjustment
                    </button>
                    <a href="asset_details.php?id=<?php echo $asset_id; ?>" 
                       class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg flex items-center justify-center">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                </div>
            </form>
        </main>
    </div>

    <script>
        function updateAdjustmentUI() {
            // You can add visual feedback here if needed
            const selectedType = document.querySelector('input[name="adjustment_type"]:checked');
            if (selectedType) {
                console.log('Adjustment type selected:', selectedType.value);
            }
        }
    </script>
</body>
</html>
