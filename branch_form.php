<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

$branch_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$is_edit = $branch_id > 0;

// Get branch data if editing
$branch = null;
if ($is_edit) {
    $db->query("SELECT * FROM branches WHERE id = :id");
    $db->bind(':id', $branch_id);
    $branch = $db->single();
    
    if (!$branch) {
        setFlashMessage('error', 'Branch not found');
        header('Location: branches.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $code = sanitize($_POST['code']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $state = sanitize($_POST['state']);
    $country = sanitize($_POST['country']);
    $postal_code = sanitize($_POST['postal_code']);
    $phone = sanitize($_POST['phone']);
    $email = sanitize($_POST['email']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Validation
    if (empty($name)) {
        setFlashMessage('error', 'Branch name is required');
    } else {
        try {
            if ($is_edit) {
                // Update existing branch
                $db->query("UPDATE branches SET 
                           name = :name, 
                           code = :code, 
                           address = :address, 
                           city = :city, 
                           state = :state, 
                           country = :country, 
                           postal_code = :postal_code, 
                           phone = :phone, 
                           email = :email, 
                           is_active = :is_active 
                           WHERE id = :id");
                $db->bind(':id', $branch_id);
                $db->bind(':name', $name);
                $db->bind(':code', $code);
                $db->bind(':address', $address);
                $db->bind(':city', $city);
                $db->bind(':state', $state);
                $db->bind(':country', $country);
                $db->bind(':postal_code', $postal_code);
                $db->bind(':phone', $phone);
                $db->bind(':email', $email);
                $db->bind(':is_active', $is_active);
                $db->execute();
                
                logAudit($db, $current_user['id'], 'Update', 'Department', "Updated branch: $name", $branch_id);
                setFlashMessage('success', 'Branch updated successfully');
            } else {
                // Create new branch
                $db->query("INSERT INTO branches (name, code, address, city, state, country, postal_code, phone, email, is_active) 
                           VALUES (:name, :code, :address, :city, :state, :country, :postal_code, :phone, :email, :is_active)");
                $db->bind(':name', $name);
                $db->bind(':code', $code);
                $db->bind(':address', $address);
                $db->bind(':city', $city);
                $db->bind(':state', $state);
                $db->bind(':country', $country);
                $db->bind(':postal_code', $postal_code);
                $db->bind(':phone', $phone);
                $db->bind(':email', $email);
                $db->bind(':is_active', $is_active);
                $db->execute();
                
                $new_id = $db->lastInsertId();
                logAudit($db, $current_user['id'], 'Create', 'Department', "Created branch: $name", $new_id);
                setFlashMessage('success', 'Branch created successfully');
            }
            
            header('Location: branches.php');
            exit();
        } catch (Exception $e) {
            setFlashMessage('error', 'Error saving branch: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Branch - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 sm:p-6">
            <!-- Flash Messages -->
            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <div class="flex items-center mb-6">
                <a href="branches.php" class="text-blue-600 hover:text-blue-800 mr-4">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-building mr-2"></i><?php echo $is_edit ? 'Edit' : 'Add'; ?> Branch
                </h2>
            </div>

            <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                <form method="POST" class="space-y-6">
                    <!-- Basic Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Basic Information</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Branch Name *</label>
                                <input type="text" name="name" value="<?php echo htmlspecialchars($branch['name'] ?? ''); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Branch Code</label>
                                <input type="text" name="code" value="<?php echo htmlspecialchars($branch['code'] ?? ''); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <!-- Address Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Address Information</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                                <textarea name="address" rows="2" 
                                          class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($branch['address'] ?? ''); ?></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                                    <input type="text" name="city" value="<?php echo htmlspecialchars($branch['city'] ?? ''); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">State/Province</label>
                                    <input type="text" name="state" value="<?php echo htmlspecialchars($branch['state'] ?? ''); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                                    <input type="text" name="country" value="<?php echo htmlspecialchars($branch['country'] ?? ''); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Postal Code</label>
                                    <input type="text" name="postal_code" value="<?php echo htmlspecialchars($branch['postal_code'] ?? ''); ?>" 
                                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contact Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Contact Information</h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                                <input type="tel" name="phone" value="<?php echo htmlspecialchars($branch['phone'] ?? ''); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($branch['email'] ?? ''); ?>" 
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" <?php echo (!$is_edit || $branch['is_active']) ? 'checked' : ''; ?> 
                                   class="mr-2">
                            <span class="text-sm font-medium text-gray-700">Active</span>
                        </label>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition-colors">
                            <i class="fas fa-save mr-2"></i><?php echo $is_edit ? 'Update' : 'Create'; ?> Branch
                        </button>
                        <a href="branches.php" class="text-center bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg transition-colors">
                            <i class="fas fa-times mr-2"></i>Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
