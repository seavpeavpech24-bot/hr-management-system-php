<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle asset deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_asset'])) {
    $asset_id = (int)$_POST['asset_id'];
    
    try {
        // Get asset details before deletion
        $db->query("SELECT asset_code, name_en FROM assets WHERE id = :id");
        $db->bind(':id', $asset_id);
        $asset_to_delete = $db->single();
        
        if ($asset_to_delete) {
            // Check if asset has active assignments
            $db->query("SELECT COUNT(*) as count FROM asset_assignments WHERE asset_id = :id AND status = 'Assigned'");
            $db->bind(':id', $asset_id);
            $active_assignments = $db->single()['count'];
            
            if ($active_assignments > 0) {
                setFlashMessage('error', "Cannot delete asset. It has $active_assignments active assignment(s). Please return all assignments first.");
            } else {
                // Delete asset (variants, transactions, maintenance will be deleted by CASCADE)
                $db->query("DELETE FROM assets WHERE id = :id");
                $db->bind(':id', $asset_id);
                $db->execute();
                
                logAudit($db, $current_user['id'], 'Delete', 'Asset', "Deleted asset: {$asset_to_delete['name_en']} ({$asset_to_delete['asset_code']})");
                setFlashMessage('success', 'Asset deleted successfully!');
            }
        } else {
            setFlashMessage('error', 'Asset not found');
        }
    } catch (Exception $e) {
        setFlashMessage('error', 'Error deleting asset: ' . $e->getMessage());
    }
    
    header('Location: inventory.php');
    exit();
}

// Handle category management
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['category_action'])) {
    switch ($_POST['category_action']) {
        case 'add':
            $name = sanitize($_POST['category_name']);
            $code = sanitize($_POST['category_code']);
            $description = sanitize($_POST['category_description'] ?? '');
            $depreciation_rate = !empty($_POST['depreciation_rate']) ? (float)$_POST['depreciation_rate'] : null;
            
            try {
                $db->query("INSERT INTO asset_categories (name, code, description, depreciation_rate) 
                           VALUES (:name, :code, :description, :depreciation_rate)");
                $db->bind(':name', $name);
                $db->bind(':code', $code);
                $db->bind(':description', $description);
                $db->bind(':depreciation_rate', $depreciation_rate);
                $db->execute();
                
                logAudit($db, $current_user['id'], 'Create', 'Asset Category', "Added category: $name");
                setFlashMessage('success', 'Category added successfully!');
            } catch (Exception $e) {
                setFlashMessage('error', 'Error adding category: ' . $e->getMessage());
            }
            break;
            
        case 'edit':
            $id = (int)$_POST['category_id'];
            $name = sanitize($_POST['category_name']);
            $code = sanitize($_POST['category_code']);
            $description = sanitize($_POST['category_description'] ?? '');
            $depreciation_rate = !empty($_POST['depreciation_rate']) ? (float)$_POST['depreciation_rate'] : null;
            
            try {
                $db->query("UPDATE asset_categories SET name = :name, code = :code, description = :description, 
                           depreciation_rate = :depreciation_rate WHERE id = :id");
                $db->bind(':name', $name);
                $db->bind(':code', $code);
                $db->bind(':description', $description);
                $db->bind(':depreciation_rate', $depreciation_rate);
                $db->bind(':id', $id);
                $db->execute();
                
                logAudit($db, $current_user['id'], 'Update', 'Asset Category', "Updated category: $name");
                setFlashMessage('success', 'Category updated successfully!');
            } catch (Exception $e) {
                setFlashMessage('error', 'Error updating category: ' . $e->getMessage());
            }
            break;
            
        case 'delete':
            $id = (int)$_POST['category_id'];
            
            try {
                // Check if category has assets
                $db->query("SELECT COUNT(*) as count FROM assets WHERE category_id = :id");
                $db->bind(':id', $id);
                $count = $db->single()['count'];
                
                if ($count > 0) {
                    setFlashMessage('error', "Cannot delete category. It has $count assets assigned.");
                } else {
                    $db->query("DELETE FROM asset_categories WHERE id = :id");
                    $db->bind(':id', $id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'Delete', 'Asset Category', "Deleted category ID: $id");
                    setFlashMessage('success', 'Category deleted successfully!');
                }
            } catch (Exception $e) {
                setFlashMessage('error', 'Error deleting category: ' . $e->getMessage());
            }
            break;
    }
    
    header('Location: inventory.php');
    exit();
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 15;
// Get all assets (initial load - limit to 50 for performance)
$db->query("SELECT a.*, 
            ac.name as category_name,
            b.name as branch_name,
            (SELECT COUNT(*) FROM asset_assignments aa WHERE aa.asset_id = a.id AND aa.status = 'Assigned') as active_assignments
            FROM assets a
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN branches b ON a.branch_id = b.id
            ORDER BY a.id DESC
            LIMIT 50");
$assets = $db->resultset();

// Get categories
$db->query("SELECT * FROM asset_categories WHERE is_active = 1 ORDER BY name");
$categories = $db->resultset();

// Get branches
$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();

// Get statistics with detailed quantity breakdown
$db->query("SELECT 
            COUNT(*) as total_assets,
            SUM(total_quantity) as total_qty,
            SUM(available_quantity) as available_qty
            FROM assets WHERE 1=1");
$stats = $db->single();

// Get assigned quantity
$db->query("SELECT COALESCE(SUM(quantity), 0) as assigned_qty 
            FROM asset_assignments 
            WHERE status = 'Assigned'");
$assigned_stats = $db->single();
$stats['assigned_qty'] = $assigned_stats['assigned_qty'];

// Get maintenance quantity
$db->query("SELECT COALESCE(SUM(quantity), 0) as maintenance_qty 
            FROM asset_maintenance 
            WHERE status IN ('Ongoing', 'Pending')");
$maintenance_stats = $db->single();
$stats['maintenance_qty'] = $maintenance_stats['maintenance_qty'];

// Calculate other (lost, disposed, etc.)
$stats['other_qty'] = $stats['total_qty'] - $stats['available_qty'] - $stats['assigned_qty'] - $stats['maintenance_qty'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Inventory - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800">Asset Inventory</h2>
                    <p class="text-sm text-gray-600">Manage your company assets and equipment</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="asset_maintenance.php" class="bg-orange-600 hover:bg-orange-700 text-white px-3 sm:px-4 py-2 rounded-lg flex items-center space-x-2 text-sm">
                        <i class="fas fa-tools"></i>
                        <span class="hidden sm:inline">Maintenance</span>
                    </a>
                    <button onclick="openModal('category-modal')" class="bg-purple-600 hover:bg-purple-700 text-white px-3 sm:px-4 py-2 rounded-lg flex items-center space-x-2 text-sm">
                        <i class="fas fa-tags"></i>
                        <span class="hidden sm:inline">Categories</span>
                    </button>
                    <a href="asset_add.php" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg flex items-center space-x-2 text-sm">
                        <i class="fas fa-plus"></i>
                        <span>Add Asset</span>
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4 mb-6">
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-gray-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total_assets']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Total Assets</div>
                        </div>
                        <i class="fas fa-boxes text-gray-400 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-blue-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $stats['total_qty']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Total Units</div>
                        </div>
                        <i class="fas fa-layer-group text-blue-400 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-green-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-green-600"><?php echo $stats['available_qty']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Available</div>
                        </div>
                        <i class="fas fa-check-circle text-green-400 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-purple-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-purple-600"><?php echo $stats['assigned_qty']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Assigned</div>
                        </div>
                        <i class="fas fa-user-check text-purple-400 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-orange-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-orange-600"><?php echo $stats['maintenance_qty']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Maintenance</div>
                        </div>
                        <i class="fas fa-tools text-orange-400 text-2xl"></i>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm border-l-4 border-red-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <div class="text-xl sm:text-2xl font-bold text-red-600"><?php echo $stats['other_qty']; ?></div>
                            <div class="text-xs sm:text-sm text-gray-600">Lost/Disposed</div>
                        </div>
                        <i class="fas fa-exclamation-triangle text-red-400 text-2xl"></i>
                    </div>
                </div>
            </div>

            <!-- Search and Filter -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <div class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
                    <div class="flex-1">
                        <input type="text" id="searchInput" placeholder="Search by name, code, serial, model..." 
                               class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <select id="categoryFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="statusFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">All Status</option>
                        <option value="Available">Available</option>
                        <option value="Assigned">Assigned</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="Lost">Lost</option>
                        <option value="Disposed">Disposed</option>
                    </select>
                    <select id="conditionFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">All Conditions</option>
                        <option value="New">New</option>
                        <option value="Good">Good</option>
                        <option value="Fair">Fair</option>
                        <option value="Poor">Poor</option>
                        <option value="Damaged">Damaged</option>
                    </select>
                    <select id="branchFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">All Branches</option>
                        <?php foreach ($branches as $branch): ?>
                        <option value="<?php echo $branch['id']; ?>">
                            <?php echo htmlspecialchars($branch['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Assets Table - Desktop View -->
            <div class="hidden lg:block bg-white shadow-md rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-gray-700">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-4 py-3 text-left">Asset Code</th>
                                <th class="px-4 py-3 text-left">Name</th>
                                <th class="px-4 py-3 text-left">Category</th>
                                <th class="px-4 py-3 text-left">Serial Number</th>
                                <th class="px-4 py-3 text-left">Branch</th>
                                <th class="px-4 py-3 text-left">Quantity</th>
                                <th class="px-4 py-3 text-left">Condition</th>
                                <th class="px-4 py-3 text-left">Status</th>
                                <th class="px-4 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="assetsTableBody" class="divide-y divide-gray-200">
                            <?php if (empty($assets)): ?>
                            <tr>
                                <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                                    <i class="fas fa-box-open text-4xl mb-2"></i>
                                    <p>No assets found</p>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($assets as $asset): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3 font-medium"><?php echo htmlspecialchars($asset['asset_code']); ?></td>
                                <td class="px-4 py-3">
                                    <div class="font-medium"><?php echo htmlspecialchars($asset['name_en']); ?></div>
                                    <?php if ($asset['model']): ?>
                                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($asset['model']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($asset['category_name'] ?? '-'); ?></td>
                                <td class="px-4 py-3 text-xs"><?php echo htmlspecialchars($asset['serial_number'] ?? '-'); ?></td>
                                <td class="px-4 py-3"><?php echo htmlspecialchars($asset['branch_name'] ?? '-'); ?></td>
                                <td class="px-4 py-3">
                                    <span class="font-medium"><?php echo $asset['available_quantity']; ?></span>
                                    <span class="text-gray-500">/ <?php echo $asset['total_quantity']; ?></span>
                                </td>
                                <td class="px-4 py-3"><?php echo getStatusBadge($asset['condition_status'], 'condition'); ?></td>
                                <td class="px-4 py-3"><?php echo getStatusBadge($asset['status'], 'asset'); ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex space-x-2">
                                        <a href="asset_details.php?id=<?php echo $asset['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="asset_adjust_quantity.php?id=<?php echo $asset['id']; ?>" 
                                           class="text-orange-600 hover:text-orange-800" title="Adjust Quantity">
                                            <i class="fas fa-plus-minus"></i>
                                        </a>
                                        <a href="asset_edit.php?id=<?php echo $asset['id']; ?>" 
                                           class="text-green-600 hover:text-green-800" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="asset_assign.php?id=<?php echo $asset['id']; ?>" 
                                           class="text-purple-600 hover:text-purple-800" title="Assign">
                                            <i class="fas fa-user-plus"></i>
                                        </a>
                                        <button onclick="deleteAsset(<?php echo $asset['id']; ?>, '<?php echo htmlspecialchars($asset['name_en']); ?>', <?php echo $asset['active_assignments']; ?>)" 
                                                class="text-red-600 hover:text-red-800" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Assets Cards - Mobile View -->
            <div class="lg:hidden space-y-3">
                <?php if (empty($assets)): ?>
                <div class="bg-white rounded-lg p-8 text-center text-gray-500">
                    <i class="fas fa-box-open text-4xl mb-2"></i>
                    <p>No assets found</p>
                </div>
                <?php else: ?>
                <?php foreach ($assets as $asset): ?>
                <div class="bg-white rounded-lg shadow-md p-4">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1">
                            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($asset['name_en']); ?></div>
                            <div class="text-sm text-gray-600"><?php echo htmlspecialchars($asset['asset_code']); ?></div>
                        </div>
                        <div class="flex gap-1">
                            <?php echo getStatusBadge($asset['status'], 'asset'); ?>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-2 gap-2 text-sm mb-3">
                        <div>
                            <span class="text-gray-500">Category:</span>
                            <span class="font-medium"><?php echo htmlspecialchars($asset['category_name'] ?? '-'); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Branch:</span>
                            <span class="font-medium"><?php echo htmlspecialchars($asset['branch_name'] ?? '-'); ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Quantity:</span>
                            <span class="font-medium"><?php echo $asset['available_quantity']; ?> / <?php echo $asset['total_quantity']; ?></span>
                        </div>
                        <div>
                            <span class="text-gray-500">Condition:</span>
                            <?php echo getStatusBadge($asset['condition_status'], 'condition'); ?>
                        </div>
                    </div>
                    
                    <?php if ($asset['model'] || $asset['serial_number']): ?>
                    <div class="text-xs text-gray-500 mb-3">
                        <?php if ($asset['model']): ?>
                        <div><i class="fas fa-tag mr-1"></i><?php echo htmlspecialchars($asset['model']); ?></div>
                        <?php endif; ?>
                        <?php if ($asset['serial_number']): ?>
                        <div><i class="fas fa-barcode mr-1"></i><?php echo htmlspecialchars($asset['serial_number']); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <div class="grid grid-cols-2 gap-2 pt-3 border-t">
                        <a href="asset_details.php?id=<?php echo $asset['id']; ?>" 
                           class="text-center bg-blue-50 text-blue-600 hover:bg-blue-100 py-2 rounded text-sm">
                            <i class="fas fa-eye mr-1"></i>View
                        </a>
                        <a href="asset_adjust_quantity.php?id=<?php echo $asset['id']; ?>" 
                           class="text-center bg-orange-50 text-orange-600 hover:bg-orange-100 py-2 rounded text-sm">
                            <i class="fas fa-plus-minus mr-1"></i>Adjust
                        </a>
                        <a href="asset_edit.php?id=<?php echo $asset['id']; ?>" 
                           class="text-center bg-green-50 text-green-600 hover:bg-green-100 py-2 rounded text-sm">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <a href="asset_assign.php?id=<?php echo $asset['id']; ?>" 
                           class="text-center bg-purple-50 text-purple-600 hover:bg-purple-100 py-2 rounded text-sm">
                            <i class="fas fa-user-plus mr-1"></i>Assign
                        </a>
                        <button onclick="deleteAsset(<?php echo $asset['id']; ?>, '<?php echo htmlspecialchars($asset['name_en']); ?>', <?php echo $asset['active_assignments']; ?>)" 
                                class="text-center bg-red-50 text-red-600 hover:bg-red-100 py-2 rounded text-sm col-span-2">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Note: Showing first 50 results. Use search/filters to find specific items. -->
        </main>
    </div>

    <!-- Category Management Modal -->
    <div id="category-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
            <div class="flex justify-between items-center p-4 sm:p-6 border-b">
                <h3 class="text-lg sm:text-xl font-semibold text-gray-800">Category Management</h3>
                <button onclick="closeModal('category-modal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 sm:p-6">
                <!-- Add Category Form -->
                <div class="bg-gray-50 rounded-lg p-4 mb-6">
                    <h4 class="font-semibold text-gray-700 mb-3">Add New Category</h4>
                    <form method="POST" class="space-y-3">
                        <input type="hidden" name="category_action" value="add">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Category Name *</label>
                                <input type="text" name="category_name" required
                                       class="border border-gray-300 rounded-lg p-2 w-full text-sm focus:ring-2 focus:ring-blue-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Code *</label>
                                <input type="text" name="category_code" required
                                       class="border border-gray-300 rounded-lg p-2 w-full text-sm focus:ring-2 focus:ring-blue-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Depreciation Rate (%)</label>
                                <input type="number" name="depreciation_rate" step="0.01" min="0" max="100"
                                       class="border border-gray-300 rounded-lg p-2 w-full text-sm focus:ring-2 focus:ring-blue-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                                <input type="text" name="category_description"
                                       class="border border-gray-300 rounded-lg p-2 w-full text-sm focus:ring-2 focus:ring-blue-400">
                            </div>
                        </div>
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                            <i class="fas fa-plus mr-1"></i>Add Category
                        </button>
                    </form>
                </div>

                <!-- Categories List -->
                <div class="space-y-3">
                    <h4 class="font-semibold text-gray-700">Existing Categories</h4>
                    <?php
                    $db->query("SELECT ac.*, COUNT(a.id) as asset_count 
                               FROM asset_categories ac 
                               LEFT JOIN assets a ON ac.id = a.category_id 
                               GROUP BY ac.id 
                               ORDER BY ac.name");
                    $all_categories = $db->resultset();
                    ?>
                    
                    <?php if (empty($all_categories)): ?>
                    <p class="text-gray-500 text-center py-4">No categories found</p>
                    <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($all_categories as $cat): ?>
                        <div class="border border-gray-200 rounded-lg p-3 sm:p-4 hover:bg-gray-50">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h5 class="font-semibold text-gray-800"><?php echo htmlspecialchars($cat['name']); ?></h5>
                                        <span class="px-2 py-0.5 bg-gray-200 text-gray-700 rounded text-xs"><?php echo htmlspecialchars($cat['code']); ?></span>
                                        <?php if (!$cat['is_active']): ?>
                                        <span class="px-2 py-0.5 bg-red-100 text-red-700 rounded text-xs">Inactive</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($cat['description']): ?>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($cat['description']); ?></p>
                                    <?php endif; ?>
                                    <div class="flex flex-wrap gap-3 mt-2 text-xs text-gray-500">
                                        <span><i class="fas fa-box mr-1"></i><?php echo $cat['asset_count']; ?> assets</span>
                                        <?php if ($cat['depreciation_rate']): ?>
                                        <span><i class="fas fa-percentage mr-1"></i><?php echo $cat['depreciation_rate']; ?>% depreciation</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="flex gap-2">
                                    <button onclick='editCategory(<?php echo json_encode($cat); ?>)' 
                                            class="text-blue-600 hover:text-blue-800 px-3 py-1 border border-blue-600 rounded text-sm">
                                        <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                    <button onclick="deleteCategory(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars($cat['name']); ?>', <?php echo $cat['asset_count']; ?>)" 
                                            class="text-red-600 hover:text-red-800 px-3 py-1 border border-red-600 rounded text-sm">
                                        <i class="fas fa-trash mr-1"></i>Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div id="edit-category-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md">
            <div class="flex justify-between items-center p-4 sm:p-6 border-b">
                <h3 class="text-lg font-semibold text-gray-800">Edit Category</h3>
                <button onclick="closeModal('edit-category-modal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="p-4 sm:p-6 space-y-4">
                <input type="hidden" name="category_action" value="edit">
                <input type="hidden" name="category_id" id="edit-category-id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category Name *</label>
                    <input type="text" name="category_name" id="edit-category-name" required
                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Code *</label>
                    <input type="text" name="category_code" id="edit-category-code" required
                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Depreciation Rate (%)</label>
                    <input type="number" name="depreciation_rate" id="edit-depreciation-rate" step="0.01" min="0" max="100"
                           class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                    <textarea name="category_description" id="edit-category-description" rows="3"
                              class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
                <div class="flex gap-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        Update Category
                    </button>
                    <button type="button" onclick="closeModal('edit-category-modal')" 
                            class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Category Modal -->
    <div id="delete-category-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md p-4 sm:p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Confirm Delete</h3>
            <p class="text-gray-600 mb-6" id="delete-category-message"></p>
            <form method="POST" class="flex gap-2">
                <input type="hidden" name="category_action" value="delete">
                <input type="hidden" name="category_id" id="delete-category-id">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete
                </button>
                <button type="button" onclick="closeModal('delete-category-modal')" 
                        class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Delete Asset Modal -->
    <div id="delete-asset-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md p-4 sm:p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Confirm Delete</h3>
            <p class="text-gray-600 mb-6" id="delete-asset-message"></p>
            <form method="POST" class="flex gap-2">
                <input type="hidden" name="delete_asset" value="1">
                <input type="hidden" name="asset_id" id="delete-asset-id">
                <button type="submit" id="delete-asset-btn" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete Asset
                </button>
                <button type="button" onclick="closeModal('delete-asset-modal')" 
                        class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.remove('hidden');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        function deleteAsset(id, name, activeAssignments) {
            document.getElementById('delete-asset-id').value = id;
            
            if (activeAssignments > 0) {
                document.getElementById('delete-asset-message').textContent = 
                    `Cannot delete "${name}" because it has ${activeAssignments} active assignment(s). Please return all assignments first.`;
                document.getElementById('delete-asset-btn').disabled = true;
                document.getElementById('delete-asset-btn').classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                document.getElementById('delete-asset-message').textContent = 
                    `Are you sure you want to delete "${name}"? This will also delete all variants, transaction history, and maintenance records. This action cannot be undone.`;
                document.getElementById('delete-asset-btn').disabled = false;
                document.getElementById('delete-asset-btn').classList.remove('opacity-50', 'cursor-not-allowed');
            }
            
            openModal('delete-asset-modal');
        }

        function editCategory(category) {
            document.getElementById('edit-category-id').value = category.id;
            document.getElementById('edit-category-name').value = category.name;
            document.getElementById('edit-category-code').value = category.code;
            document.getElementById('edit-depreciation-rate').value = category.depreciation_rate || '';
            document.getElementById('edit-category-description').value = category.description || '';
            openModal('edit-category-modal');
        }

        function deleteCategory(id, name, assetCount) {
            document.getElementById('delete-category-id').value = id;
            const message = assetCount > 0 
                ? `Cannot delete category "${name}" because it has ${assetCount} asset(s) assigned. Please reassign or delete those assets first.`
                : `Are you sure you want to delete category "${name}"? This action cannot be undone.`;
            document.getElementById('delete-category-message').textContent = message;
            
            if (assetCount > 0) {
                document.querySelector('#delete-category-modal button[type="submit"]').disabled = true;
                document.querySelector('#delete-category-modal button[type="submit"]').classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                document.querySelector('#delete-category-modal button[type="submit"]').disabled = false;
                document.querySelector('#delete-category-modal button[type="submit"]').classList.remove('opacity-50', 'cursor-not-allowed');
            }
            
            openModal('delete-category-modal');
        }

        // Close modals when clicking outside
        document.addEventListener('click', function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                if (event.target === modal) {
                    modal.classList.add('hidden');
                }
            });
        });
        
        // Auto-submit form on input change
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        const statusFilter = document.getElementById('statusFilter');
        const conditionFilter = document.getElementById('conditionFilter');
        const branchFilter = document.getElementById('branchFilter');
        const tableBody = document.getElementById('assetsTableBody');
        
        let searchTimeout;
        
        function performSearch() {
            const search = searchInput.value;
            const category = categoryFilter.value;
            const status = statusFilter.value;
            const condition = conditionFilter.value;
            const branch = branchFilter.value;
            
            const params = new URLSearchParams({
                search: search,
                category: category,
                status: status,
                condition: condition,
                branch: branch
            });
            
            fetch(`ajax/search_assets.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateTable(data.assets);
                    }
                })
                .catch(error => console.error('Search error:', error));
        }
        
        function updateTable(assets) {
            if (assets.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="9" class="px-6 py-8 text-center text-gray-500"><i class="fas fa-box-open text-4xl mb-2"></i><p>No assets found</p></td></tr>';
                return;
            }
            
            tableBody.innerHTML = assets.map(asset => `
                <tr class="hover:bg-gray-50">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-medium text-gray-900">${asset.asset_code}</div>
                    </td>
                    <td class="px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">${asset.name_en}</div>
                        <div class="text-sm text-gray-500">${asset.category_name || '-'}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-gray-900">${asset.model || '-'}</div>
                        <div class="text-sm text-gray-500">${asset.serial_number || '-'}</div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${getStatusClass(asset.status)}">
                            ${asset.status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${getConditionClass(asset.condition_status)}">
                            ${asset.condition_status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        ${asset.branch_name || '-'}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        ${asset.total_quantity}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        ${asset.available_quantity}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <a href="asset_details.php?id=${asset.id}" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-eye"></i>
                        </a>
                        <a href="asset_form.php?id=${asset.id}" class="text-green-600 hover:text-green-900 mr-3">
                            <i class="fas fa-edit"></i>
                        </a>
                        ${asset.active_assignments == 0 ? `<button onclick="deleteAsset(${asset.id})" class="text-red-600 hover:text-red-900">
                            <i class="fas fa-trash"></i>
                        </button>` : ''}
                    </td>
                </tr>
            `).join('');
        }
        
        function getStatusClass(status) {
            const classes = {
                'Available': 'bg-green-100 text-green-800',
                'Assigned': 'bg-blue-100 text-blue-800',
                'Maintenance': 'bg-yellow-100 text-yellow-800',
                'Lost': 'bg-red-100 text-red-800',
                'Disposed': 'bg-gray-100 text-gray-800'
            };
            return classes[status] || 'bg-gray-100 text-gray-800';
        }
        
        function getConditionClass(condition) {
            const classes = {
                'New': 'bg-blue-100 text-blue-800',
                'Good': 'bg-green-100 text-green-800',
                'Fair': 'bg-yellow-100 text-yellow-800',
                'Poor': 'bg-orange-100 text-orange-800',
                'Damaged': 'bg-red-100 text-red-800'
            };
            return classes[condition] || 'bg-gray-100 text-gray-800';
        }
        
        // Search as you type with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 500);
        });
        
        // Instant filter on dropdown change
        categoryFilter.addEventListener('change', performSearch);
        statusFilter.addEventListener('change', performSearch);
        conditionFilter.addEventListener('change', performSearch);
        branchFilter.addEventListener('change', performSearch);
    </script>
</body>
</html>
