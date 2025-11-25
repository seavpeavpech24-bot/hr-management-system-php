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

// Get existing variants
$db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id ORDER BY id");
$db->bind(':asset_id', $asset_id);
$existing_variants = $db->resultset();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name_en = sanitize($_POST['name_en']);
    $name_kh = sanitize($_POST['name_kh'] ?? '');
    $category_id = (int)$_POST['category_id'];
    $description = sanitize($_POST['description'] ?? '');
    $model = sanitize($_POST['model'] ?? '');
    $serial_number = sanitize($_POST['serial_number'] ?? '');
    $manufacturer = sanitize($_POST['manufacturer'] ?? '');
    $purchase_date = $_POST['purchase_date'] ?? null;
    $purchase_price = !empty($_POST['purchase_price']) ? (float)$_POST['purchase_price'] : null;
    $current_value = !empty($_POST['current_value']) ? (float)$_POST['current_value'] : $purchase_price;
    $warranty_end_date = $_POST['warranty_end_date'] ?? null;
    $condition_status = $_POST['condition_status'];
    $status = $_POST['status'];
    $branch_id = (int)$_POST['branch_id'];
    $notes = sanitize($_POST['notes'] ?? '');
    $has_variants = isset($_POST['has_variants']) && $_POST['has_variants'] == '1';
    
    try {
        // Calculate total quantities
        $total_quantity = 0;
        $available_quantity = 0;
        
        if ($has_variants && isset($_POST['variants'])) {
            foreach ($_POST['variants'] as $variant) {
                $total_quantity += (int)$variant['total_quantity'];
                $available_quantity += (int)$variant['available_quantity'];
            }
        } else {
            $total_quantity = (int)$_POST['total_quantity'];
            $available_quantity = (int)$_POST['available_quantity'];
        }
        
        // Handle image upload
        $image_url = $asset['image_url'];
        if (isset($_FILES['asset_image']) && $_FILES['asset_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['asset_image'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
                $upload_dir = 'uploads/assets/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                // Delete old image
                if ($image_url && file_exists($image_url)) {
                    unlink($image_url);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'asset_' . $asset_id . '_' . time() . '.' . $extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $image_url = $filepath;
                }
            }
        }
        
        // Update main asset
        $db->query("UPDATE assets SET name_en = :name_en, name_kh = :name_kh, category_id = :category_id, 
                   description = :description, model = :model, serial_number = :serial_number, 
                   manufacturer = :manufacturer, purchase_date = :purchase_date, purchase_price = :purchase_price, 
                   current_value = :current_value, warranty_end_date = :warranty_end_date, 
                   condition_status = :condition_status, status = :status, branch_id = :branch_id, 
                   total_quantity = :total_quantity, available_quantity = :available_quantity, image_url = :image_url, notes = :notes 
                   WHERE id = :id");
        
        $db->bind(':name_en', $name_en);
        $db->bind(':name_kh', $name_kh);
        $db->bind(':category_id', $category_id);
        $db->bind(':description', $description);
        $db->bind(':model', $model);
        $db->bind(':serial_number', $serial_number);
        $db->bind(':manufacturer', $manufacturer);
        $db->bind(':purchase_date', $purchase_date);
        $db->bind(':purchase_price', $purchase_price);
        $db->bind(':current_value', $current_value);
        $db->bind(':warranty_end_date', $warranty_end_date);
        $db->bind(':condition_status', $condition_status);
        $db->bind(':status', $status);
        $db->bind(':branch_id', $branch_id);
        $db->bind(':total_quantity', $total_quantity);
        $db->bind(':available_quantity', $available_quantity);
        $db->bind(':image_url', $image_url);
        $db->bind(':notes', $notes);
        $db->bind(':id', $asset_id);
        $db->execute();
        
        // Handle variants
        if ($has_variants && isset($_POST['variants'])) {
            // Delete old variants
            $db->query("DELETE FROM asset_variants WHERE asset_id = :asset_id");
            $db->bind(':asset_id', $asset_id);
            $db->execute();
            
            // Insert new variants
            foreach ($_POST['variants'] as $index => $variant) {
                $variant_code = $asset['asset_code'] . '-V' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
                $color = sanitize($variant['color'] ?? '');
                $size = sanitize($variant['size'] ?? '');
                $material = sanitize($variant['material'] ?? '');
                $gender = $variant['gender'] ?? null;
                $variant_total_qty = (int)$variant['total_quantity'];
                $variant_available_qty = (int)$variant['available_quantity'];
                $variant_condition = $variant['condition_status'] ?? $condition_status;
                $variant_status = $variant['status'] ?? $status;
                $variant_notes = sanitize($variant['notes'] ?? '');
                
                $db->query("INSERT INTO asset_variants (asset_id, variant_code, color, size, material, gender, 
                           total_quantity, available_quantity, condition_status, status, notes) 
                           VALUES (:asset_id, :variant_code, :color, :size, :material, :gender, 
                           :total_quantity, :available_quantity, :condition_status, :status, :notes)");
                
                $db->bind(':asset_id', $asset_id);
                $db->bind(':variant_code', $variant_code);
                $db->bind(':color', $color);
                $db->bind(':size', $size);
                $db->bind(':material', $material);
                $db->bind(':gender', $gender);
                $db->bind(':total_quantity', $variant_total_qty);
                $db->bind(':available_quantity', $variant_available_qty);
                $db->bind(':condition_status', $variant_condition);
                $db->bind(':status', $variant_status);
                $db->bind(':notes', $variant_notes);
                $db->execute();
            }
        } else {
            // Delete all variants if switching to simple mode
            $db->query("DELETE FROM asset_variants WHERE asset_id = :asset_id");
            $db->bind(':asset_id', $asset_id);
            $db->execute();
        }
        
        // Log transaction
        $db->query("INSERT INTO asset_transactions (asset_id, transaction_type, quantity, new_status, new_condition, performed_by, remarks) 
                   VALUES (:asset_id, 'Updated', :quantity, :status, :condition, :performed_by, :remarks)");
        $db->bind(':asset_id', $asset_id);
        $db->bind(':quantity', $total_quantity);
        $db->bind(':status', $status);
        $db->bind(':condition', $condition_status);
        $db->bind(':performed_by', $current_user['id']);
        $db->bind(':remarks', "Asset updated: $name_en");
        $db->execute();
        
        logAudit($db, $current_user['id'], 'Update', 'Asset', "Updated asset: $name_en ({$asset['asset_code']})");
        setFlashMessage('success', 'Asset updated successfully!');
        header('Location: asset_details.php?id=' . $asset_id);
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', 'Error updating asset: ' . $e->getMessage());
    }
}

// Get categories
$db->query("SELECT * FROM asset_categories WHERE is_active = 1 ORDER BY name");
$categories = $db->resultset();

// Get branches
$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Asset - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6 max-w-6xl">
            <div class="mb-6">
                <div class="flex items-center gap-2 text-sm text-gray-600 mb-2">
                    <a href="inventory.php" class="hover:text-blue-600">Inventory</a>
                    <i class="fas fa-chevron-right text-xs"></i>
                    <a href="asset_details.php?id=<?php echo $asset_id; ?>" class="hover:text-blue-600"><?php echo htmlspecialchars($asset['asset_code']); ?></a>
                    <i class="fas fa-chevron-right text-xs"></i>
                    <span>Edit</span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Edit Asset</h2>
                <p class="text-sm sm:text-base text-gray-600">Update asset information</p>
            </div>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                <!-- Basic Information -->
                <div class="mb-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        Basic Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Code</label>
                            <input type="text" value="<?php echo htmlspecialchars($asset['asset_code']); ?>" disabled
                                   class="border border-gray-300 rounded-lg p-2 w-full bg-gray-100 text-gray-500 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Name (English) *</label>
                            <input type="text" name="name_en" value="<?php echo htmlspecialchars($asset['name_en']); ?>" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Name (Khmer)</label>
                            <input type="text" name="name_kh" value="<?php echo htmlspecialchars($asset['name_kh'] ?? ''); ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                            <select name="category_id" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $asset['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                            <select name="branch_id" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['id']; ?>" <?php echo $asset['branch_id'] == $branch['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branch['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Model</label>
                            <input type="text" name="model" value="<?php echo htmlspecialchars($asset['model'] ?? ''); ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Serial Number</label>
                            <input type="text" name="serial_number" value="<?php echo htmlspecialchars($asset['serial_number'] ?? ''); ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Manufacturer</label>
                            <input type="text" name="manufacturer" value="<?php echo htmlspecialchars($asset['manufacturer'] ?? ''); ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>
                    </div>
                </div>

                <!-- Purchase Information -->
                <div class="mb-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-dollar-sign text-green-600 mr-2"></i>
                        Purchase Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Purchase Date</label>
                            <input type="date" name="purchase_date" value="<?php echo $asset['purchase_date']; ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Purchase Price</label>
                            <input type="number" name="purchase_price" step="0.01" min="0" value="<?php echo $asset['purchase_price']; ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Current Value</label>
                            <input type="number" name="current_value" step="0.01" min="0" value="<?php echo $asset['current_value']; ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Warranty End Date</label>
                            <input type="date" name="warranty_end_date" value="<?php echo $asset['warranty_end_date']; ?>"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>
                    </div>
                </div>

                <!-- Variants Toggle -->
                <div class="mb-6">
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="has_variants" name="has_variants" value="1" 
                               <?php echo !empty($existing_variants) ? 'checked' : ''; ?> onchange="toggleVariants()"
                               class="w-5 h-5 text-blue-600 rounded focus:ring-2 focus:ring-blue-400">
                        <span class="text-sm font-medium text-gray-700">
                            <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                            This asset has variants (different sizes, colors, materials)
                        </span>
                    </label>
                </div>

                <!-- Simple Quantity -->
                <div id="simple-quantity" class="mb-6 <?php echo !empty($existing_variants) ? 'hidden' : ''; ?>">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-boxes text-orange-600 mr-2"></i>
                        Quantity & Status
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Total Quantity *</label>
                            <input type="number" name="total_quantity" value="<?php echo $asset['total_quantity']; ?>" min="1" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Available Quantity *</label>
                            <input type="number" name="available_quantity" value="<?php echo $asset['available_quantity']; ?>" min="0" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Condition *</label>
                            <select name="condition_status" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                <option value="New" <?php echo $asset['condition_status'] === 'New' ? 'selected' : ''; ?>>New</option>
                                <option value="Good" <?php echo $asset['condition_status'] === 'Good' ? 'selected' : ''; ?>>Good</option>
                                <option value="Fair" <?php echo $asset['condition_status'] === 'Fair' ? 'selected' : ''; ?>>Fair</option>
                                <option value="Poor" <?php echo $asset['condition_status'] === 'Poor' ? 'selected' : ''; ?>>Poor</option>
                                <option value="Damaged" <?php echo $asset['condition_status'] === 'Damaged' ? 'selected' : ''; ?>>Damaged</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base">
                                <option value="Available" <?php echo $asset['status'] === 'Available' ? 'selected' : ''; ?>>Available</option>
                                <option value="Assigned" <?php echo $asset['status'] === 'Assigned' ? 'selected' : ''; ?>>Assigned</option>
                                <option value="Maintenance" <?php echo $asset['status'] === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                <option value="Lost" <?php echo $asset['status'] === 'Lost' ? 'selected' : ''; ?>>Lost</option>
                                <option value="Disposed" <?php echo $asset['status'] === 'Disposed' ? 'selected' : ''; ?>>Disposed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Variants Section -->
                <div id="variants-section" class="mb-6 <?php echo empty($existing_variants) ? 'hidden' : ''; ?>">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center justify-between">
                        <span>
                            <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                            Asset Variants
                        </span>
                        <button type="button" onclick="addVariant()" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-plus mr-1"></i>Add Variant
                        </button>
                    </h3>
                    <div id="variants-container" class="space-y-4">
                        <?php foreach ($existing_variants as $index => $variant): ?>
                        <div class="variant-item border border-gray-300 rounded-lg p-4 bg-gray-50" id="variant-<?php echo $index + 1; ?>">
                            <div class="flex justify-between items-center mb-3">
                                <h4 class="font-semibold text-gray-700">Variant #<?php echo $index + 1; ?></h4>
                                <button type="button" onclick="removeVariant(<?php echo $index + 1; ?>)" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Color</label>
                                    <input type="text" name="variants[<?php echo $index + 1; ?>][color]" value="<?php echo htmlspecialchars($variant['color'] ?? ''); ?>"
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Size</label>
                                    <input type="text" name="variants[<?php echo $index + 1; ?>][size]" value="<?php echo htmlspecialchars($variant['size'] ?? ''); ?>"
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Material</label>
                                    <input type="text" name="variants[<?php echo $index + 1; ?>][material]" value="<?php echo htmlspecialchars($variant['material'] ?? ''); ?>"
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                                    <select name="variants[<?php echo $index + 1; ?>][gender]"
                                            class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                        <option value="">Not Specified</option>
                                        <option value="Male" <?php echo $variant['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                        <option value="Female" <?php echo $variant['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                        <option value="Unisex" <?php echo $variant['gender'] === 'Unisex' ? 'selected' : ''; ?>>Unisex</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Total Quantity *</label>
                                    <input type="number" name="variants[<?php echo $index + 1; ?>][total_quantity]" value="<?php echo $variant['total_quantity']; ?>" min="1" required
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Available Quantity *</label>
                                    <input type="number" name="variants[<?php echo $index + 1; ?>][available_quantity]" value="<?php echo $variant['available_quantity']; ?>" min="0" required
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Condition *</label>
                                    <select name="variants[<?php echo $index + 1; ?>][condition_status]" required
                                            class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                        <option value="New" <?php echo $variant['condition_status'] === 'New' ? 'selected' : ''; ?>>New</option>
                                        <option value="Good" <?php echo $variant['condition_status'] === 'Good' ? 'selected' : ''; ?>>Good</option>
                                        <option value="Fair" <?php echo $variant['condition_status'] === 'Fair' ? 'selected' : ''; ?>>Fair</option>
                                        <option value="Poor" <?php echo $variant['condition_status'] === 'Poor' ? 'selected' : ''; ?>>Poor</option>
                                        <option value="Damaged" <?php echo $variant['condition_status'] === 'Damaged' ? 'selected' : ''; ?>>Damaged</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                                    <select name="variants[<?php echo $index + 1; ?>][status]" required
                                            class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                        <option value="Available" <?php echo $variant['status'] === 'Available' ? 'selected' : ''; ?>>Available</option>
                                        <option value="Assigned" <?php echo $variant['status'] === 'Assigned' ? 'selected' : ''; ?>>Assigned</option>
                                        <option value="Maintenance" <?php echo $variant['status'] === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                        <option value="Lost" <?php echo $variant['status'] === 'Lost' ? 'selected' : ''; ?>>Lost</option>
                                        <option value="Disposed" <?php echo $variant['status'] === 'Disposed' ? 'selected' : ''; ?>>Disposed</option>
                                    </select>
                                </div>
                                <div class="md:col-span-3">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                                    <input type="text" name="variants[<?php echo $index + 1; ?>][notes]" value="<?php echo htmlspecialchars($variant['notes'] ?? ''); ?>"
                                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Description & Notes -->
                <div class="mb-6">
                    <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                        Additional Information
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Image</label>
                            <?php if ($asset['image_url'] && file_exists($asset['image_url'])): ?>
                            <div class="mb-3">
                                <img src="<?php echo htmlspecialchars($asset['image_url']); ?>" alt="Asset Image" class="max-h-48 rounded-lg border">
                                <button type="button" onclick="deleteImage()" class="mt-2 text-red-600 hover:text-red-800 text-sm">
                                    <i class="fas fa-trash mr-1"></i>Delete Image
                                </button>
                            </div>
                            <?php endif; ?>
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                                <input type="file" name="asset_image" id="asset_image" accept="image/*" class="hidden" onchange="previewImage(this)">
                                <div id="image-preview" class="mb-3 hidden">
                                    <img id="preview-img" src="" alt="Preview" class="max-h-48 mx-auto rounded-lg">
                                </div>
                                <label for="asset_image" class="cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                                    <p class="text-sm text-gray-600"><?php echo $asset['image_url'] ? 'Click to replace image' : 'Click to upload image'; ?></p>
                                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, WEBP (Max 5MB)</p>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="3"
                                      class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base"><?php echo htmlspecialchars($asset['description'] ?? ''); ?></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                            <textarea name="notes" rows="3"
                                      class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm sm:text-base"><?php echo htmlspecialchars($asset['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Update Asset
                    </button>
                    <a href="asset_details.php?id=<?php echo $asset_id; ?>" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg text-center">
                        <i class="fas fa-times mr-2"></i>Cancel
                    </a>
                </div>
            </form>
        </main>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('image-preview');
            const previewImg = document.getElementById('preview-img');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    preview.classList.remove('hidden');
                };
                reader.readAsDataURL(input.files[0]);
            }
        }

        function deleteImage() {
            if (!confirm('Are you sure you want to delete this image?')) return;
            
            fetch('asset_image_delete.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'asset_id=<?php echo $asset_id; ?>'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => alert('Error deleting image'));
        }

        let variantCount = <?php echo count($existing_variants); ?>;

        function toggleVariants() {
            const hasVariants = document.getElementById('has_variants').checked;
            const simpleQuantity = document.getElementById('simple-quantity');
            const variantsSection = document.getElementById('variants-section');
            
            if (hasVariants) {
                simpleQuantity.classList.add('hidden');
                variantsSection.classList.remove('hidden');
                simpleQuantity.querySelectorAll('input, select').forEach(el => el.disabled = true);
                if (variantCount === 0) {
                    addVariant();
                }
            } else {
                simpleQuantity.classList.remove('hidden');
                variantsSection.classList.add('hidden');
                simpleQuantity.querySelectorAll('input, select').forEach(el => el.disabled = false);
            }
        }

        function addVariant() {
            variantCount++;
            const container = document.getElementById('variants-container');
            const variantHtml = `
                <div class="variant-item border border-gray-300 rounded-lg p-4 bg-gray-50" id="variant-${variantCount}">
                    <div class="flex justify-between items-center mb-3">
                        <h4 class="font-semibold text-gray-700">Variant #${variantCount}</h4>
                        <button type="button" onclick="removeVariant(${variantCount})" class="text-red-600 hover:text-red-800">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Color</label>
                            <input type="text" name="variants[${variantCount}][color]" placeholder="e.g., Red, Blue"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Size</label>
                            <input type="text" name="variants[${variantCount}][size]" placeholder="e.g., S, M, L, XL"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Material</label>
                            <input type="text" name="variants[${variantCount}][material]" placeholder="e.g., Cotton, Polyester"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                            <select name="variants[${variantCount}][gender]"
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                <option value="">Not Specified</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Unisex">Unisex</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Total Quantity *</label>
                            <input type="number" name="variants[${variantCount}][total_quantity]" value="1" min="1" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Available Quantity *</label>
                            <input type="number" name="variants[${variantCount}][available_quantity]" value="1" min="0" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Condition *</label>
                            <select name="variants[${variantCount}][condition_status]" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                <option value="New">New</option>
                                <option value="Good" selected>Good</option>
                                <option value="Fair">Fair</option>
                                <option value="Poor">Poor</option>
                                <option value="Damaged">Damaged</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="variants[${variantCount}][status]" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                                <option value="Available" selected>Available</option>
                                <option value="Assigned">Assigned</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Lost">Lost</option>
                                <option value="Disposed">Disposed</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                            <input type="text" name="variants[${variantCount}][notes]" placeholder="Additional notes for this variant"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 text-sm">
                        </div>
                    </div>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', variantHtml);
        }

        function removeVariant(id) {
            const variant = document.getElementById(`variant-${id}`);
            if (variant) {
                variant.remove();
            }
        }
    </script>
</body>
</html>
