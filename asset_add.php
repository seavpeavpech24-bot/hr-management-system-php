<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Asset code will be generated after getting the ID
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
        // Calculate total quantities from variants if applicable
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
        $image_url = null;
        if (isset($_FILES['asset_image']) && $_FILES['asset_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['asset_image'];
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB
            
            if (in_array($file['type'], $allowed_types) && $file['size'] <= $max_size) {
                $upload_dir = 'uploads/assets/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'asset_' . time() . '_' . uniqid() . '.' . $extension;
                $filepath = $upload_dir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    $image_url = $filepath;
                }
            }
        }
        
        // Insert main asset without asset_code first
        $db->query("INSERT INTO assets (name_en, name_kh, category_id, description, model, serial_number, 
                   manufacturer, purchase_date, purchase_price, current_value, warranty_end_date, condition_status, 
                   status, branch_id, total_quantity, available_quantity, image_url, notes) 
                   VALUES (:name_en, :name_kh, :category_id, :description, :model, :serial_number, 
                   :manufacturer, :purchase_date, :purchase_price, :current_value, :warranty_end_date, :condition_status, 
                   :status, :branch_id, :total_quantity, :available_quantity, :image_url, :notes)");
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
        $db->execute();
        
        $asset_id = $db->lastInsertId();
        
        // Generate asset code based on ID
        $asset_code = 'AST' . str_pad($asset_id, 5, '0', STR_PAD_LEFT);
        
        // Update asset with generated code
        $db->query("UPDATE assets SET asset_code = :asset_code WHERE id = :id");
        $db->bind(':asset_code', $asset_code);
        $db->bind(':id', $asset_id);
        $db->execute();
        
        // Insert variants if applicable
        if ($has_variants && isset($_POST['variants'])) {
            foreach ($_POST['variants'] as $index => $variant) {
                $variant_code = $asset_code . '-V' . str_pad($index + 1, 3, '0', STR_PAD_LEFT);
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
        }
        
        // Log transaction
        $db->query("INSERT INTO asset_transactions (asset_id, transaction_type, quantity, new_status, new_condition, performed_by, remarks) 
                   VALUES (:asset_id, 'Added', :quantity, :status, :condition, :performed_by, :remarks)");
        $db->bind(':asset_id', $asset_id);
        $db->bind(':quantity', $total_quantity);
        $db->bind(':status', $status);
        $db->bind(':condition', $condition_status);
        $db->bind(':performed_by', $current_user['id']);
        $db->bind(':remarks', "Asset added: $name_en" . ($has_variants ? " with variants" : ""));
        $db->execute();
        
        logAudit($db, $current_user['id'], 'Create', 'Asset', "Added asset: $name_en ($asset_code)");
        setFlashMessage('success', 'Asset added successfully' . ($has_variants ? ' with variants!' : '!'));
        header('Location: inventory.php');
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', 'Error adding asset: ' . $e->getMessage());
    }
}

// Get categories
$db->query("SELECT * FROM asset_categories WHERE is_active = 1 ORDER BY name");
$categories = $db->resultset();

// Get branches
$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();

// Asset code will be generated after insert using ID
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Asset - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6 max-w-6xl">
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Add New Asset</h2>
                <p class="text-gray-600">Fill in the details to add a new asset to inventory</p>
            </div>

            <form method="POST" enctype="multipart/form-data" class="bg-white shadow-md rounded-xl p-6">
                <!-- Basic Information Section -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                        Basic Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Code</label>
                            <input type="text" value="Auto-generated (AST00001, AST00002, ...)" disabled
                                   class="border border-gray-300 rounded-lg p-2 w-full bg-gray-100 text-gray-500">
                            <p class="text-xs text-gray-500 mt-1">Code will be generated automatically after saving</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Name (English) *</label>
                            <input type="text" name="name_en" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Name (Khmer)</label>
                            <input type="text" name="name_kh"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Category *</label>
                            <select name="category_id" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                            <select name="branch_id" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                                <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['id']; ?>"><?php echo htmlspecialchars($branch['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Model</label>
                            <input type="text" name="model"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Serial Number</label>
                            <input type="text" name="serial_number"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Manufacturer</label>
                            <input type="text" name="manufacturer"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                    </div>
                </div>

                <!-- Purchase Information Section -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-dollar-sign text-green-600 mr-2"></i>
                        Purchase Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Purchase Date</label>
                            <input type="date" name="purchase_date"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Purchase Price</label>
                            <input type="number" name="purchase_price" step="0.01" min="0"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Current Value</label>
                            <input type="number" name="current_value" step="0.01" min="0"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Warranty End Date</label>
                            <input type="date" name="warranty_end_date"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                    </div>
                </div>

                <!-- Variants Toggle -->
                <div class="mb-6">
                    <label class="flex items-center space-x-3 cursor-pointer">
                        <input type="checkbox" id="has_variants" name="has_variants" value="1" onchange="toggleVariants()"
                               class="w-5 h-5 text-blue-600 rounded focus:ring-2 focus:ring-blue-400">
                        <span class="text-sm font-medium text-gray-700">
                            <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                            This asset has variants (different sizes, colors, materials)
                        </span>
                    </label>
                    <p class="text-xs text-gray-500 ml-8 mt-1">Check this if you want to add multiple variants like different sizes or colors</p>
                </div>

                <!-- Simple Quantity (shown when no variants) -->
                <div id="simple-quantity" class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-boxes text-orange-600 mr-2"></i>
                        Quantity & Status
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Total Quantity *</label>
                            <input type="number" name="total_quantity" value="1" min="1" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Available Quantity *</label>
                            <input type="number" name="available_quantity" value="1" min="0" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Condition *</label>
                            <select name="condition_status" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                                <option value="New">New</option>
                                <option value="Good" selected>Good</option>
                                <option value="Fair">Fair</option>
                                <option value="Poor">Poor</option>
                                <option value="Damaged">Damaged</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                                <option value="Available" selected>Available</option>
                                <option value="Assigned">Assigned</option>
                                <option value="Maintenance">Maintenance</option>
                                <option value="Lost">Lost</option>
                                <option value="Disposed">Disposed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Variants Section (hidden by default) -->
                <div id="variants-section" class="mb-6 hidden">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center justify-between">
                        <span>
                            <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                            Asset Variants
                        </span>
                        <button type="button" onclick="addVariant()" class="bg-purple-600 hover:bg-purple-700 text-white px-3 py-1 rounded text-sm">
                            <i class="fas fa-plus mr-1"></i>Add Variant
                        </button>
                    </h3>
                    <div id="variants-container" class="space-y-4">
                        <!-- Variants will be added here dynamically -->
                    </div>
                </div>

                <!-- Description & Notes -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                        Additional Information
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Asset Image</label>
                            <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center">
                                <input type="file" name="asset_image" id="asset_image" accept="image/*" class="hidden" onchange="previewImage(this)">
                                <div id="image-preview" class="mb-3 hidden">
                                    <img id="preview-img" src="" alt="Preview" class="max-h-48 mx-auto rounded-lg">
                                </div>
                                <label for="asset_image" class="cursor-pointer">
                                    <i class="fas fa-cloud-upload-alt text-4xl text-gray-400 mb-2"></i>
                                    <p class="text-sm text-gray-600">Click to upload image</p>
                                    <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, WEBP (Max 5MB)</p>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="3"
                                      class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                            <textarea name="notes" rows="3"
                                      class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"></textarea>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex space-x-4 pt-4 border-t">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Save Asset
                    </button>
                    <a href="inventory.php" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg">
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

        let variantCount = 0;

        function toggleVariants() {
            const hasVariants = document.getElementById('has_variants').checked;
            const simpleQuantity = document.getElementById('simple-quantity');
            const variantsSection = document.getElementById('variants-section');
            
            if (hasVariants) {
                simpleQuantity.classList.add('hidden');
                variantsSection.classList.remove('hidden');
                // Disable simple quantity fields
                simpleQuantity.querySelectorAll('input, select').forEach(el => el.disabled = true);
                // Add first variant if none exist
                if (variantCount === 0) {
                    addVariant();
                }
            } else {
                simpleQuantity.classList.remove('hidden');
                variantsSection.classList.add('hidden');
                // Enable simple quantity fields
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
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Size</label>
                            <input type="text" name="variants[${variantCount}][size]" placeholder="e.g., S, M, L, XL"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Material</label>
                            <input type="text" name="variants[${variantCount}][material]" placeholder="e.g., Cotton, Polyester"
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                            <select name="variants[${variantCount}][gender]"
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                                <option value="">Not Specified</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Unisex">Unisex</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Total Quantity *</label>
                            <input type="number" name="variants[${variantCount}][total_quantity]" value="1" min="1" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Available Quantity *</label>
                            <input type="number" name="variants[${variantCount}][available_quantity]" value="1" min="0" required
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Condition *</label>
                            <select name="variants[${variantCount}][condition_status]" required
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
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
                                    class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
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
                                   class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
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