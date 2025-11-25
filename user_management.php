<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login and root access
requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Only root users can access this page
if ($current_user['role'] !== 'root') {
    header('Location: dashboard.php');
    exit();
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_user':
                $username = sanitize($_POST['username']);
                $password = $_POST['password'];
                $confirm_password = $_POST['confirm_password'];
                $role = sanitize($_POST['role']);
                
                if (empty($username) || empty($password) || empty($confirm_password)) {
                    setFlashMessage('error', 'All fields are required');
                    break;
                }
                
                if ($password !== $confirm_password) {
                    setFlashMessage('error', 'Passwords do not match');
                    break;
                }
                
                if (strlen($password) < 6) {
                    setFlashMessage('error', 'Password must be at least 6 characters long');
                    break;
                }
                
                if (!in_array($role, ['root', 'admin', 'manager', 'user'])) {
                    setFlashMessage('error', 'Invalid role selected');
                    break;
                }
                
                try {
                    // Check if username already exists
                    $db->query("SELECT id FROM users WHERE username = :username");
                    $db->bind(':username', $username);
                    $existing_user = $db->single();
                    
                    if ($existing_user) {
                        setFlashMessage('error', 'Username already exists');
                        break;
                    }
                    
                    // Create new user
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $db->query("INSERT INTO users (username, password, role, is_active) VALUES (:username, :password, :role, 1)");
                    $db->bind(':username', $username);
                    $db->bind(':password', $hashed_password);
                    $db->bind(':role', $role);
                    $db->execute();
                    
                    $new_user_id = $db->lastInsertId();
                    logAudit($db, $current_user['id'], 'Create', 'User', "Created user: $username with role: $role", $new_user_id);
                    setFlashMessage('success', 'User created successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error creating user: ' . $e->getMessage());
                }
                break;
                
            case 'update_user':
                $user_id = (int)$_POST['user_id'];
                $username = sanitize($_POST['username']);
                $role = sanitize($_POST['role']);
                $is_active = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
                
                if (empty($username) || !in_array($role, ['root', 'admin', 'manager', 'user'])) {
                    setFlashMessage('error', 'Invalid input data');
                    break;
                }
                
                // Prevent user from deactivating themselves
                if ($user_id == $current_user['id'] && $is_active === 0) {
                    setFlashMessage('error', 'You cannot deactivate your own account');
                    break;
                }
                
                try {
                    // Check if username already exists for other users
                    $db->query("SELECT id FROM users WHERE username = :username AND id != :user_id");
                    $db->bind(':username', $username);
                    $db->bind(':user_id', $user_id);
                    $existing_user = $db->single();
                    
                    if ($existing_user) {
                        setFlashMessage('error', 'Username already exists');
                        break;
                    }
                    
                    // Update user
                    $db->query("UPDATE users SET username = :username, role = :role, is_active = :is_active WHERE id = :user_id");
                    $db->bind(':username', $username);
                    $db->bind(':role', $role);
                    $db->bind(':is_active', $is_active);
                    $db->bind(':user_id', $user_id);
                    $db->execute();
                    
                    $status_text = $is_active ? 'Active' : 'Inactive';
                    logAudit($db, $current_user['id'], 'Update', 'User', "Updated user ID: $user_id - Username: $username, Role: $role, Status: $status_text", $user_id);
                    setFlashMessage('success', 'User updated successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error updating user: ' . $e->getMessage());
                }
                break;
                
            case 'reset_user_password':
                $user_id = (int)$_POST['user_id'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                
                if (empty($new_password) || empty($confirm_password)) {
                    setFlashMessage('error', 'Password fields are required');
                    break;
                }
                
                if ($new_password !== $confirm_password) {
                    setFlashMessage('error', 'Passwords do not match');
                    break;
                }
                
                if (strlen($new_password) < 6) {
                    setFlashMessage('error', 'Password must be at least 6 characters long');
                    break;
                }
                
                try {
                    // Get username for logging
                    $db->query("SELECT username FROM users WHERE id = :user_id");
                    $db->bind(':user_id', $user_id);
                    $user = $db->single();
                    
                    if (!$user) {
                        setFlashMessage('error', 'User not found');
                        break;
                    }
                    
                    // Update password
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    $db->query("UPDATE users SET password = :password WHERE id = :user_id");
                    $db->bind(':password', $hashed_password);
                    $db->bind(':user_id', $user_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Update', 'User', "Reset password for user: " . $user['username'], $user_id);
                    setFlashMessage('success', 'Password reset successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error resetting password: ' . $e->getMessage());
                }
                break;
                
            case 'delete_user':
                $user_id = (int)$_POST['user_id'];
                
                // Prevent user from deleting themselves
                if ($user_id == $current_user['id']) {
                    setFlashMessage('error', 'You cannot delete your own account');
                    break;
                }
                
                try {
                    // Get username for logging
                    $db->query("SELECT username FROM users WHERE id = :user_id");
                    $db->bind(':user_id', $user_id);
                    $user = $db->single();
                    
                    if (!$user) {
                        setFlashMessage('error', 'User not found');
                        break;
                    }
                    
                    // Delete user
                    $db->query("DELETE FROM users WHERE id = :user_id");
                    $db->bind(':user_id', $user_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Delete', 'User', "Deleted user: " . $user['username'], $user_id);
                    setFlashMessage('success', 'User deleted successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting user: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: user_management.php');
        exit();
    }
}

// Get all users
$db->query("SELECT id, username, role, is_active, last_login, created_at FROM users ORDER BY created_at DESC");
$all_users = $db->resultset();

// Get user statistics
$db->query("SELECT 
    COUNT(*) as total_users,
    SUM(CASE WHEN role = 'root' THEN 1 ELSE 0 END) as root_users,
    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admin_users,
    SUM(CASE WHEN role = 'manager' THEN 1 ELSE 0 END) as manager_users,
    SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users
FROM users");
$user_stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - HR & Inventory Management System</title>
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

    <!-- Main Content -->
    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <!-- Page Content -->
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
                    <i class="fas fa-users-cog mr-2"></i>User Management
                </h2>
                <div class="flex flex-wrap gap-2">
                    <!-- View Toggle -->
                    <div class="flex bg-gray-200 rounded-lg p-1">
                        <button onclick="switchView('list')" id="listViewBtn" class="px-3 py-1 rounded text-sm transition-all">
                            <i class="fas fa-list mr-1"></i><span class="hidden sm:inline">List</span>
                        </button>
                        <button onclick="switchView('cards')" id="cardsViewBtn" class="px-3 py-1 rounded text-sm transition-all bg-white shadow">
                            <i class="fas fa-th-large mr-1"></i><span class="hidden sm:inline">Cards</span>
                        </button>
                    </div>
                    <button onclick="showCreateUserModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Create New User</span>
                    </button>
                </div>
            </div>

            <!-- User Statistics -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 mb-6">
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-users text-blue-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Total</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['total_users']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-red-100 rounded-lg">
                            <i class="fas fa-crown text-red-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Root</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['root_users']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-100 rounded-lg">
                            <i class="fas fa-user-tie text-purple-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Admin</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['admin_users']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-100 rounded-lg">
                            <i class="fas fa-user-cog text-blue-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Manager</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['manager_users']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-100 rounded-lg">
                            <i class="fas fa-check-circle text-green-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Active</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['active_users']; ?></p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center">
                        <div class="p-2 bg-gray-100 rounded-lg">
                            <i class="fas fa-times-circle text-gray-600 text-sm sm:text-base"></i>
                        </div>
                        <div class="ml-2 sm:ml-3">
                            <p class="text-xs sm:text-sm font-medium text-gray-600">Inactive</p>
                            <p class="text-base sm:text-lg font-semibold text-gray-900"><?php echo $user_stats['inactive_users']; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($all_users)): ?>
            <div class="bg-white shadow-md rounded-xl p-8 text-center">
                <i class="fas fa-users text-gray-400 text-5xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-800 mb-2">No Users Found</h3>
                <p class="text-gray-600">Create your first user to get started.</p>
            </div>
            <?php else: ?>
            
            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php foreach ($all_users as $user): 
                    $role_colors = [
                        'root' => 'red',
                        'admin' => 'purple',
                        'manager' => 'blue',
                        'user' => 'gray'
                    ];
                    $role_icons = [
                        'root' => 'crown',
                        'admin' => 'user-tie',
                        'manager' => 'user-cog',
                        'user' => 'user'
                    ];
                    $color = $role_colors[$user['role']] ?? 'gray';
                    $icon = $role_icons[$user['role']] ?? 'user';
                ?>
                <div class="bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow">
                    <div class="flex items-center mb-3">
                        <div class="w-12 h-12 bg-<?php echo $color; ?>-600 rounded-full flex items-center justify-center text-white text-lg font-medium">
                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                        </div>
                        <div class="ml-3 flex-1 min-w-0">
                            <div class="text-sm font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($user['username']); ?></div>
                            <?php if ($user['id'] == $current_user['id']): ?>
                            <div class="text-xs text-blue-600">(You)</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="space-y-2 mb-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Role:</span>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-800">
                                <i class="fas fa-<?php echo $icon; ?> mr-1"></i>
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Status:</span>
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                <i class="fas fa-<?php echo $user['is_active'] ? 'check-circle' : 'times-circle'; ?> mr-1"></i>
                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Created:</span>
                            <span class="text-gray-800"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></span>
                        </div>
                        <?php if ($user['last_login']): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Last Login:</span>
                            <span class="text-gray-800 text-xs"><?php echo date('M d, H:i', strtotime($user['last_login'])); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex gap-2 pt-3 border-t">
                        <button onclick="showEditUserModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo $user['role']; ?>', <?php echo $user['is_active'] ? '1' : '0'; ?>)" class="flex-1 text-center bg-blue-50 hover:bg-blue-100 text-blue-700 px-2 py-2 rounded-lg text-xs transition-colors">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </button>
                        <button onclick="showResetPasswordModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="flex-1 text-center bg-yellow-50 hover:bg-yellow-100 text-yellow-700 px-2 py-2 rounded-lg text-xs transition-colors">
                            <i class="fas fa-key mr-1"></i>Reset
                        </button>
                        <?php if ($user['id'] != $current_user['id']): ?>
                        <button onclick="confirmDeleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="flex-1 text-center bg-red-50 hover:bg-red-100 text-red-700 px-2 py-2 rounded-lg text-xs transition-colors">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- List View (Table) -->
            <div id="listView" class="bg-white shadow-md rounded-xl overflow-hidden hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Role</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Created</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($all_users as $user): 
                                $role_colors = [
                                    'root' => 'red',
                                    'admin' => 'purple',
                                    'manager' => 'blue',
                                    'user' => 'gray'
                                ];
                                $role_icons = [
                                    'root' => 'crown',
                                    'admin' => 'user-tie',
                                    'manager' => 'user-cog',
                                    'user' => 'user'
                                ];
                                $color = $role_colors[$user['role']] ?? 'gray';
                                $icon = $role_icons[$user['role']] ?? 'user';
                            ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-<?php echo $color; ?>-600 rounded-full flex items-center justify-center text-white text-sm font-medium">
                                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                        </div>
                                        <div class="ml-3">
                                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['username']); ?></div>
                                            <?php if ($user['id'] == $current_user['id']): ?>
                                            <div class="text-xs text-blue-600">(You)</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-<?php echo $color; ?>-100 text-<?php echo $color; ?>-800">
                                        <i class="fas fa-<?php echo $icon; ?> mr-1"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full <?php echo $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                        <i class="fas fa-<?php echo $user['is_active'] ? 'check-circle' : 'times-circle'; ?> mr-1"></i>
                                        <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                                    <div>
                                        <div><?php echo date('M d, Y', strtotime($user['created_at'])); ?></div>
                                        <div class="text-xs text-gray-400"><?php echo date('H:i', strtotime($user['created_at'])); ?></div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <div class="flex flex-col sm:flex-row gap-1 sm:gap-2">
                                        <button onclick="showEditUserModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>', '<?php echo $user['role']; ?>', <?php echo $user['is_active'] ? '1' : '0'; ?>)" class="text-blue-600 hover:text-blue-900 px-2 py-1 rounded hover:bg-blue-50 text-xs">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </button>
                                        <button onclick="showResetPasswordModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="text-yellow-600 hover:text-yellow-900 px-2 py-1 rounded hover:bg-yellow-50 text-xs">
                                            <i class="fas fa-key mr-1"></i>Reset
                                        </button>
                                        <?php if ($user['id'] != $current_user['id']): ?>
                                        <button onclick="confirmDeleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username']); ?>')" class="text-red-600 hover:text-red-900 px-2 py-1 rounded hover:bg-red-50 text-xs">
                                            <i class="fas fa-trash mr-1"></i>Delete
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Information Panel -->
            <div class="mt-6 bg-indigo-50 border border-indigo-200 rounded-lg p-4">
                <h4 class="text-sm font-medium text-indigo-800 mb-2">
                    <i class="fas fa-info-circle mr-1"></i>User Management Information
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-indigo-700">
                    <ul class="space-y-1">
                        <li>• <strong>Root users</strong> have full system access including user management and backups</li>
                        <li>• <strong>Admin users</strong> can manage employees, inventory, and generate reports</li>
                        <li>• You cannot delete or deactivate your own account</li>
                    </ul>
                    <ul class="space-y-1">
                        <li>• All user management actions are logged in the audit trail</li>
                        <li>• Inactive users cannot log into the system</li>
                        <li>• Passwords must be at least 6 characters long</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <!-- Include modals from settings.php -->
    <?php include 'includes/user_modals.php'; ?>

    <script>
        function showCreateUserModal() {
            document.getElementById('create-user-modal').classList.remove('hidden');
        }

        function showEditUserModal(userId, username, role, isActive) {
            document.getElementById('edit-user-id').value = userId;
            document.getElementById('edit-username').value = username;
            document.getElementById('edit-role').value = role;
            document.getElementById('edit-is-active').value = isActive;
            document.getElementById('edit-user-modal').classList.remove('hidden');
        }

        function showResetPasswordModal(userId, username) {
            document.getElementById('reset-user-id').value = userId;
            document.getElementById('reset-username').textContent = username;
            document.getElementById('reset-password-modal').classList.remove('hidden');
        }

        function confirmDeleteUser(userId, username) {
            document.getElementById('delete-user-id').value = userId;
            document.getElementById('delete-username').textContent = username;
            document.getElementById('delete-user-modal').classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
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
                localStorage.setItem('userViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('userViewPreference', 'list');
            }
        }

        // Initialize view based on screen size and saved preference
        function initializeView() {
            const savedView = localStorage.getItem('userViewPreference');
            const isMobile = window.innerWidth < 640;
            
            // Default to cards on mobile, or use saved preference on desktop
            if (isMobile) {
                switchView('cards');
            } else if (savedView) {
                switchView(savedView);
            } else {
                switchView('cards'); // Default to cards
            }
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            const cardsView = document.getElementById('cardsView');
            if (cardsView) {
                initializeView();
            }
        });

        // Re-initialize on window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('userViewPreference');
                const cardsView = document.getElementById('cardsView');
                
                // On mobile, always show cards unless user explicitly changed it
                if (isMobile && !currentView && cardsView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>