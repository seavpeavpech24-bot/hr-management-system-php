<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'change_password':
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                    setFlashMessage('error', 'All password fields are required');
                    break;
                }
                
                if ($new_password !== $confirm_password) {
                    setFlashMessage('error', 'New passwords do not match');
                    break;
                }
                
                if (strlen($new_password) < 6) {
                    setFlashMessage('error', 'New password must be at least 6 characters long');
                    break;
                }
                
                try {
                    $db->query("SELECT password FROM users WHERE id = :user_id");
                    $db->bind(':user_id', $current_user['id']);
                    $user = $db->single();
                    
                    if (!password_verify($current_password, $user['password'])) {
                        setFlashMessage('error', 'Current password is incorrect');
                        break;
                    }
                    
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $db->query("UPDATE users SET password = :password WHERE id = :user_id");
                    $db->bind(':password', $hashed_password);
                    $db->bind(':user_id', $current_user['id']);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Update', 'User', 'Changed own password', $current_user['id']);
                    setFlashMessage('success', 'Password changed successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error changing password: ' . $e->getMessage());
                }
                break;
                
            case 'update_setting':
                if ($current_user['role'] !== 'root') {
                    setFlashMessage('error', 'Insufficient permissions');
                    break;
                }
                
                $setting_id = isset($_POST['setting_id']) ? (int)$_POST['setting_id'] : null;
                $setting_key = sanitize($_POST['setting_key']);
                $setting_value = sanitize($_POST['setting_value']);
                $setting_type = sanitize($_POST['setting_type']);
                $description = sanitize($_POST['description']);
                $is_public = isset($_POST['is_public']) ? 1 : 0;
                
                try {
                    if ($setting_id) {
                        // Update existing setting
                        $db->query("UPDATE system_settings 
                                   SET setting_key = :key, 
                                       setting_value = :value, 
                                       setting_type = :type, 
                                       description = :desc, 
                                       is_public = :public 
                                   WHERE id = :id");
                        $db->bind(':id', $setting_id);
                        $db->bind(':key', $setting_key);
                        $db->bind(':value', $setting_value);
                        $db->bind(':type', $setting_type);
                        $db->bind(':desc', $description);
                        $db->bind(':public', $is_public);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Update', 'System', "Updated setting: $setting_key", $setting_id);
                        setFlashMessage('success', 'Setting updated successfully!');
                    } else {
                        // Insert new setting
                        $db->query("INSERT INTO system_settings (setting_key, setting_value, setting_type, description, is_public) 
                                   VALUES (:key, :value, :type, :desc, :public)");
                        $db->bind(':key', $setting_key);
                        $db->bind(':value', $setting_value);
                        $db->bind(':type', $setting_type);
                        $db->bind(':desc', $description);
                        $db->bind(':public', $is_public);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'Create', 'System', "Created setting: $setting_key", null);
                        setFlashMessage('success', 'Setting created successfully!');
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error saving setting: ' . $e->getMessage());
                }
                break;
                
            case 'delete_setting':
                if ($current_user['role'] !== 'root') {
                    setFlashMessage('error', 'Insufficient permissions');
                    break;
                }
                
                $setting_id = (int)$_POST['setting_id'];
                
                try {
                    $db->query("DELETE FROM system_settings WHERE id = :id");
                    $db->bind(':id', $setting_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Delete', 'System', "Deleted setting ID: $setting_id", $setting_id);
                    setFlashMessage('success', 'Setting deleted successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting setting: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: settings.php');
        exit();
    }
}

// Get all system settings
$db->query("SELECT * FROM system_settings ORDER BY setting_key ASC");
$all_settings = $db->resultset();

// Get statistics
$db->query("SELECT 
    COUNT(*) as total_settings,
    SUM(CASE WHEN is_public = 1 THEN 1 ELSE 0 END) as public_settings,
    SUM(CASE WHEN is_public = 0 THEN 1 ELSE 0 END) as private_settings
FROM system_settings");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media (max-width: 640px) {
            .mobile-card-default #cardsView { display: grid !important; }
            .mobile-card-default #listView { display: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 sm:p-6">
            <!-- Flash Messages -->
            <?php if (hasFlashMessage('success')): ?>
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i><?php echo getFlashMessage('success'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-cog mr-2"></i>Settings
                </h2>
                <?php if ($current_user['role'] === 'root' && !empty($all_settings)): ?>
                <div class="flex bg-gray-200 rounded-lg p-1">
                    <button onclick="switchView('list')" id="listViewBtn" class="px-3 py-1 rounded text-sm transition-all">
                        <i class="fas fa-list mr-1"></i><span class="hidden sm:inline">List</span>
                    </button>
                    <button onclick="switchView('cards')" id="cardsViewBtn" class="px-3 py-1 rounded text-sm transition-all bg-white shadow">
                        <i class="fas fa-th-large mr-1"></i><span class="hidden sm:inline">Cards</span>
                    </button>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- User Settings -->
                <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">
                        <i class="fas fa-user mr-2"></i>User Settings
                    </h3>
                    
                    <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                        <div class="flex items-center space-x-3">
                            <div class="w-12 h-12 bg-blue-600 rounded-full flex items-center justify-center text-white text-lg font-medium">
                                <?php echo strtoupper(substr($current_user['username'], 0, 1)); ?>
                            </div>
                            <div>
                                <div class="font-medium text-gray-800"><?php echo htmlspecialchars($current_user['username']); ?></div>
                                <div class="text-sm text-gray-600">Role: <?php echo ucfirst($current_user['role']); ?></div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="change_password">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Current Password</label>
                            <input type="password" name="current_password" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                            <input type="password" name="new_password" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" minlength="6" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" minlength="6" required>
                        </div>
                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-key mr-2"></i>Change Password
                        </button>
                    </form>
                </div>

                <!-- System Settings (Root Only) -->
                <?php if ($current_user['role'] === 'root'): ?>
                <div class="lg:col-span-2 space-y-6">
                    <!-- Statistics -->
                    <div class="grid grid-cols-3 gap-3 sm:gap-4">
                        <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs sm:text-sm text-gray-600">Total</p>
                                    <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total_settings']; ?></p>
                                </div>
                                <div class="bg-blue-100 p-2 rounded-full">
                                    <i class="fas fa-cog text-blue-600"></i>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs sm:text-sm text-gray-600">Public</p>
                                    <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['public_settings']; ?></p>
                                </div>
                                <div class="bg-green-100 p-2 rounded-full">
                                    <i class="fas fa-globe text-green-600"></i>
                                </div>
                            </div>
                        </div>
                        <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs sm:text-sm text-gray-600">Private</p>
                                    <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['private_settings']; ?></p>
                                </div>
                                <div class="bg-gray-100 p-2 rounded-full">
                                    <i class="fas fa-lock text-gray-600"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add/Edit Setting Form -->
                    <div class="bg-white shadow-md rounded-xl p-4 sm:p-6">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">
                            <i class="fas fa-plus-circle mr-2"></i><span id="formTitle">Add New Setting</span>
                        </h3>
                        <form method="POST" id="settingForm" class="space-y-4">
                            <input type="hidden" name="action" value="update_setting">
                            <input type="hidden" name="setting_id" id="setting_id" value="">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Setting Key *</label>
                                    <input type="text" name="setting_key" id="setting_key" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Type *</label>
                                    <select name="setting_type" id="setting_type" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" required>
                                        <option value="string">String</option>
                                        <option value="number">Number</option>
                                        <option value="boolean">Boolean</option>
                                        <option value="json">JSON</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Value *</label>
                                <textarea name="setting_value" id="setting_value" rows="2" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none" required></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                <input type="text" name="description" id="description" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:outline-none">
                            </div>
                            <div class="flex items-center">
                                <input type="checkbox" name="is_public" id="is_public" class="mr-2">
                                <label for="is_public" class="text-sm text-gray-700">Public Setting</label>
                            </div>
                            <div class="flex gap-2">
                                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition-colors">
                                    <i class="fas fa-save mr-2"></i>Save Setting
                                </button>
                                <button type="button" onclick="resetForm()" id="cancelBtn" class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg transition-colors hidden">
                                    <i class="fas fa-times mr-2"></i>Cancel
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Settings List -->
                    <?php if (!empty($all_settings)): ?>
                    
                    <!-- Card View -->
                    <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <?php foreach ($all_settings as $setting): ?>
                        <div class="bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow">
                            <div class="flex justify-between items-start mb-3">
                                <div class="flex-1 min-w-0">
                                    <h4 class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($setting['setting_key']); ?></h4>
                                    <span class="inline-block px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 mt-1">
                                        <?php echo $setting['setting_type']; ?>
                                    </span>
                                </div>
                                <?php if ($setting['is_public']): ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800 whitespace-nowrap ml-2">
                                    <i class="fas fa-globe mr-1"></i>Public
                                </span>
                                <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 whitespace-nowrap ml-2">
                                    <i class="fas fa-lock mr-1"></i>Private
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="space-y-2 mb-3">
                                <div class="text-sm">
                                    <span class="text-gray-500">Value:</span>
                                    <p class="text-gray-800 font-mono text-xs mt-1 break-all"><?php echo htmlspecialchars($setting['setting_value']); ?></p>
                                </div>
                                <?php if ($setting['description']): ?>
                                <div class="text-sm">
                                    <span class="text-gray-500">Description:</span>
                                    <p class="text-gray-600 text-xs mt-1"><?php echo htmlspecialchars($setting['description']); ?></p>
                                </div>
                                <?php endif; ?>
                                <div class="text-xs text-gray-500">
                                    Updated: <?php echo date('M d, Y H:i', strtotime($setting['updated_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="pt-3 border-t flex gap-2">
                                <button type="button" onclick='editSetting(<?php echo json_encode($setting); ?>)' class="flex-1 text-center bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-sm transition-colors">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                <form method="POST" class="flex-1" onsubmit="return confirm('Delete this setting?')">
                                    <input type="hidden" name="action" value="delete_setting">
                                    <input type="hidden" name="setting_id" value="<?php echo $setting['id']; ?>">
                                    <button type="submit" class="w-full text-center bg-red-50 hover:bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm transition-colors">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- List View -->
                    <div id="listView" class="bg-white shadow-md rounded-xl overflow-hidden hidden">
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Key</th>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Type</th>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Value</th>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Description</th>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Visibility</th>
                                        <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($all_settings as $setting): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 sm:px-6 py-4 text-sm font-medium text-gray-900">
                                            <?php echo htmlspecialchars($setting['setting_key']); ?>
                                        </td>
                                        <td class="px-4 sm:px-6 py-4 whitespace-nowrap hidden md:table-cell">
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                <?php echo $setting['setting_type']; ?>
                                            </span>
                                        </td>
                                        <td class="px-4 sm:px-6 py-4 text-sm text-gray-900 font-mono max-w-xs truncate">
                                            <?php echo htmlspecialchars($setting['setting_value']); ?>
                                        </td>
                                        <td class="px-4 sm:px-6 py-4 text-sm text-gray-600 max-w-md truncate hidden lg:table-cell">
                                            <?php echo htmlspecialchars($setting['description'] ?? '-'); ?>
                                        </td>
                                        <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                            <?php if ($setting['is_public']): ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                                <i class="fas fa-globe mr-1"></i>Public
                                            </span>
                                            <?php else: ?>
                                            <span class="px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">
                                                <i class="fas fa-lock mr-1"></i>Private
                                            </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                            <button type="button" onclick='editSetting(<?php echo json_encode($setting); ?>)' class="text-blue-600 hover:text-blue-900 mr-3">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                            <form method="POST" class="inline" onsubmit="return confirm('Delete this setting?')">
                                                <input type="hidden" name="action" value="delete_setting">
                                                <input type="hidden" name="setting_id" value="<?php echo $setting['id']; ?>">
                                                <button type="submit" class="text-red-600 hover:text-red-900">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <?php else: ?>
                    <div class="bg-white shadow-md rounded-xl p-8 text-center">
                        <i class="fas fa-cog text-gray-400 text-5xl mb-4"></i>
                        <h3 class="text-lg font-medium text-gray-800 mb-2">No Settings Found</h3>
                        <p class="text-gray-600">Add your first system setting above.</p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Edit Setting
        function editSetting(setting) {
            document.getElementById('setting_id').value = setting.id;
            document.getElementById('setting_key').value = setting.setting_key;
            document.getElementById('setting_value').value = setting.setting_value;
            document.getElementById('setting_type').value = setting.setting_type;
            document.getElementById('description').value = setting.description || '';
            document.getElementById('is_public').checked = setting.is_public == 1;
            document.getElementById('formTitle').textContent = 'Edit Setting';
            document.getElementById('cancelBtn').classList.remove('hidden');
            
            // Scroll to form
            document.getElementById('settingForm').scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        // Reset Form
        function resetForm() {
            document.getElementById('settingForm').reset();
            document.getElementById('setting_id').value = '';
            document.getElementById('formTitle').textContent = 'Add New Setting';
            document.getElementById('cancelBtn').classList.add('hidden');
        }

        // View Switching
        function switchView(view) {
            const cardsView = document.getElementById('cardsView');
            const listView = document.getElementById('listView');
            const cardsBtn = document.getElementById('cardsViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            
            if (!cardsView || !listView) return;
            
            if (view === 'cards') {
                cardsView.classList.remove('hidden');
                listView.classList.add('hidden');
                cardsBtn.classList.add('bg-white', 'shadow');
                listBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('settingsViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('settingsViewPreference', 'list');
            }
        }

        // Initialize view
        function initializeView() {
            const savedView = localStorage.getItem('settingsViewPreference');
            const isMobile = window.innerWidth < 640;
            
            if (isMobile) {
                switchView('cards');
            } else if (savedView) {
                switchView(savedView);
            } else {
                switchView('cards');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const cardsView = document.getElementById('cardsView');
            if (cardsView) {
                initializeView();
            }
        });

        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('settingsViewPreference');
                const cardsView = document.getElementById('cardsView');
                
                if (isMobile && !currentView && cardsView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>
