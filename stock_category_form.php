<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

$category = null;
$is_edit = false;
$auto_code = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = (int)$_GET['id'];
    $db->query("SELECT * FROM stock_categories WHERE id = :id");
    $db->bind(':id', $id);
    $category = $db->single();
    
    if (!$category) {
        setFlashMessage('error', 'Category not found');
        header('Location: stock_categories.php');
        exit();
    }
} else {
    // Generate code for new category
    $auto_code = generateStockCategoryCode($db);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $code = sanitize($_POST['code']);
    $description = sanitize($_POST['description']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = validateRequired(['name' => $name]);
    
    if (empty($errors)) {
        try {
            if ($is_edit) {
                $db->query("UPDATE stock_categories 
                           SET name = :name, code = :code, description = :description, is_active = :is_active
                           WHERE id = :id");
                $db->bind(':id', $id);
            } else {
                $db->query("INSERT INTO stock_categories (name, code, description, is_active) 
                           VALUES (:name, :code, :description, :is_active)");
            }
            
            $db->bind(':name', $name);
            $db->bind(':code', $code);
            $db->bind(':description', $description);
            $db->bind(':is_active', $is_active);
            $db->execute();
            
            $action = $is_edit ? 'Update' : 'Create';
            logAudit($db, $current_user['id'], $action, 'Stock Category', "$action stock category: $name");
            
            setFlashMessage('success', 'Stock category saved successfully');
            header('Location: stock_categories.php');
            exit();
        } catch (Exception $e) {
            $errors[] = 'Failed to save category: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Stock Category</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6 max-w-2xl">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <?php echo $is_edit ? 'Edit' : 'Add'; ?> Stock Category
            </h2>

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
                        Name <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($category['name'] ?? ''); ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                           required>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Code</label>
                    <div class="flex gap-2">
                        <input type="text" name="code" id="code" value="<?php echo htmlspecialchars($category['code'] ?? $auto_code); ?>"
                               class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="Auto-generated">
                        <?php if (!$is_edit): ?>
                        <button type="button" onclick="generateCode()" 
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                            <i class="fas fa-sync-alt"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($category['description'] ?? ''); ?></textarea>
                </div>

                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo (!$is_edit || $category['is_active']) ? 'checked' : ''; ?>
                               class="mr-2">
                        <span class="text-sm text-gray-700">Active</span>
                    </label>
                </div>

                <div class="flex gap-2">
                    <a href="stock_categories.php" 
                       class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 text-center">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Save Category
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        function generateCode() {
            // Regenerate code via AJAX
            fetch('ajax/generate_code.php?type=stock_category')
                .then(response => response.json())
                .then(data => {
                    if (data.code) {
                        document.getElementById('code').value = data.code;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
