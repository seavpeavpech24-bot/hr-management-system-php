<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

$item = null;
$is_edit = false;
$auto_code = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = (int)$_GET['id'];
    $db->query("SELECT * FROM stock_items WHERE id = :id");
    $db->bind(':id', $id);
    $item = $db->single();
    
    if (!$item) {
        setFlashMessage('error', 'Stock item not found');
        header('Location: stock_items.php');
        exit();
    }
} else {
    // Generate code for new stock item
    $auto_code = generateStockItemCode($db);
}

// Get categories and vendors
$db->query("SELECT * FROM stock_categories WHERE is_active = 1 ORDER BY name");
$categories = $db->resultset();

$db->query("SELECT * FROM vendors WHERE is_active = 1 ORDER BY name");
$vendors = $db->resultset();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $item_code = sanitize($_POST['item_code']);
    $name = sanitize($_POST['name']);
    $category_id = $_POST['category_id'] ? (int)$_POST['category_id'] : null;
    $description = sanitize($_POST['description']);
    $unit_of_measure = sanitize($_POST['unit_of_measure']);
    $quantity = (int)$_POST['quantity'];
    $min_stock_level = (int)$_POST['min_stock_level'];
    $max_stock_level = $_POST['max_stock_level'] ? (int)$_POST['max_stock_level'] : null;
    $unit_price = $_POST['unit_price'] ? (float)$_POST['unit_price'] : null;
    $vendor_id = $_POST['vendor_id'] ? (int)$_POST['vendor_id'] : null;
    $location = sanitize($_POST['location']);
    $barcode = sanitize($_POST['barcode']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = validateRequired(['item_code' => $item_code, 'name' => $name]);
    
    if (empty($errors)) {
        try {
            if ($is_edit) {
                $db->query("UPDATE stock_items 
                           SET item_code = :item_code, name = :name, category_id = :category_id,
                               description = :description, unit_of_measure = :unit_of_measure,
                               quantity = :quantity, min_stock_level = :min_stock_level,
                               max_stock_level = :max_stock_level, unit_price = :unit_price,
                               vendor_id = :vendor_id, location = :location, barcode = :barcode,
                               is_active = :is_active
                           WHERE id = :id");
                $db->bind(':id', $id);
            } else {
                $db->query("INSERT INTO stock_items 
                           (item_code, name, category_id, description, unit_of_measure, quantity,
                            min_stock_level, max_stock_level, unit_price, vendor_id, location, barcode, is_active) 
                           VALUES (:item_code, :name, :category_id, :description, :unit_of_measure, :quantity,
                                   :min_stock_level, :max_stock_level, :unit_price, :vendor_id, :location, :barcode, :is_active)");
            }
            
            $db->bind(':item_code', $item_code);
            $db->bind(':name', $name);
            $db->bind(':category_id', $category_id);
            $db->bind(':description', $description);
            $db->bind(':unit_of_measure', $unit_of_measure);
            $db->bind(':quantity', $quantity);
            $db->bind(':min_stock_level', $min_stock_level);
            $db->bind(':max_stock_level', $max_stock_level);
            $db->bind(':unit_price', $unit_price);
            $db->bind(':vendor_id', $vendor_id);
            $db->bind(':location', $location);
            $db->bind(':barcode', $barcode);
            $db->bind(':is_active', $is_active);
            $db->execute();
            
            $action = $is_edit ? 'Update' : 'Create';
            $entity_id = $is_edit ? $id : $db->lastInsertId();
            
            // Prepare detailed audit data
            $audit_data = [
                'item_code' => $item_code,
                'name' => $name,
                'category_id' => $category_id,
                'unit_of_measure' => $unit_of_measure,
                'quantity' => $quantity,
                'min_stock_level' => $min_stock_level,
                'max_stock_level' => $max_stock_level,
                'unit_price' => $unit_price,
                'vendor_id' => $vendor_id,
                'location' => $location,
                'barcode' => $barcode,
                'is_active' => $is_active
            ];
            
            if ($is_edit) {
                $audit_data['old_values'] = $item;
            }
            
            logAudit($db, $current_user['id'], $action, 'Stock', "$action stock item: $name", $entity_id, $audit_data);
            
            setFlashMessage('success', 'Stock item saved successfully');
            header('Location: stock_items.php');
            exit();
        } catch (Exception $e) {
            $errors[] = 'Failed to save stock item: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Stock Item</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6 max-w-4xl">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <?php echo $is_edit ? 'Edit' : 'Add'; ?> Stock Item
            </h2>

            <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="bg-white shadow-md rounded-xl p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Item Code <span class="text-red-500">*</span>
                        </label>
                        <div class="flex gap-2">
                            <input type="text" name="item_code" id="item_code" value="<?php echo htmlspecialchars($item['item_code'] ?? $auto_code); ?>"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Auto-generated"
                                   required>
                            <?php if (!$is_edit): ?>
                            <button type="button" onclick="generateCode()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($item['name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="category_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($item['category_id'] ?? '') == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Unit of Measure</label>
                        <input type="text" name="unit_of_measure" value="<?php echo htmlspecialchars($item['unit_of_measure'] ?? ''); ?>"
                               placeholder="e.g., pcs, kg, box"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($item['description'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                        <input type="number" name="quantity" value="<?php echo $item['quantity'] ?? 0; ?>" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Min Stock Level</label>
                        <input type="number" name="min_stock_level" value="<?php echo $item['min_stock_level'] ?? 0; ?>" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Max Stock Level</label>
                        <input type="number" name="max_stock_level" value="<?php echo $item['max_stock_level'] ?? ''; ?>" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Unit Price</label>
                        <input type="number" name="unit_price" value="<?php echo $item['unit_price'] ?? ''; ?>" step="0.01" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Vendor</label>
                        <select name="vendor_id" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="">Select Vendor</option>
                            <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['id']; ?>" <?php echo ($item['vendor_id'] ?? '') == $vendor['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($vendor['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Location</label>
                        <input type="text" name="location" value="<?php echo htmlspecialchars($item['location'] ?? ''); ?>"
                               placeholder="e.g., Warehouse A, Shelf 3"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Barcode</label>
                        <input type="text" name="barcode" value="<?php echo htmlspecialchars($item['barcode'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo (!$is_edit || $item['is_active']) ? 'checked' : ''; ?>
                               class="mr-2">
                        <span class="text-sm text-gray-700">Active</span>
                    </label>
                </div>

                <div class="flex gap-2">
                    <a href="stock_items.php" 
                       class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 text-center">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Save Item
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        function generateCode() {
            // Regenerate code via AJAX
            fetch('ajax/generate_code.php?type=stock_item')
                .then(response => response.json())
                .then(data => {
                    if (data.code) {
                        document.getElementById('item_code').value = data.code;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
