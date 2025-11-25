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

// Get asset details with related info
$db->query("SELECT a.*, 
            ac.name as category_name, ac.code as category_code,
            b.name as branch_name, b.code as branch_code,
            (SELECT COUNT(*) FROM asset_assignments aa WHERE aa.asset_id = a.id AND aa.status = 'Assigned') as active_assignments,
            (SELECT COUNT(*) FROM asset_variants av WHERE av.asset_id = a.id) as variant_count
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

// Get variants
$db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id ORDER BY id");
$db->bind(':asset_id', $asset_id);
$variants = $db->resultset();

// Get all variant assignments (for print report)
$variant_assignments_map = [];
if (!empty($variants)) {
    $variant_ids = array_column($variants, 'id');
    if (!empty($variant_ids)) {
        $placeholders = implode(',', array_fill(0, count($variant_ids), '?'));
        $db->query("SELECT aa.*, e.first_name_en, e.last_name_en, e.employee_code, aa.variant_id
                   FROM asset_assignments aa
                   JOIN employees e ON aa.employee_id = e.id
                   WHERE aa.variant_id IN ($placeholders) AND aa.status = 'Assigned'
                   ORDER BY aa.variant_id, e.first_name_en");
        $db->execute($variant_ids);
        $all_variant_assignments = $db->resultset();
        
        // Group by variant_id
        foreach ($all_variant_assignments as $va) {
            if (!isset($variant_assignments_map[$va['variant_id']])) {
                $variant_assignments_map[$va['variant_id']] = [];
            }
            $variant_assignments_map[$va['variant_id']][] = $va;
        }
    }
}

// Calculate variant statistics
$variant_stats = [
    'conditions' => [],
    'statuses' => []
];

if (!empty($variants)) {
    foreach ($variants as $variant) {
        // Count conditions
        $condition = $variant['condition_status'];
        if (!isset($variant_stats['conditions'][$condition])) {
            $variant_stats['conditions'][$condition] = 0;
        }
        $variant_stats['conditions'][$condition]++;
        
        // Count statuses
        $status = $variant['status'];
        if (!isset($variant_stats['statuses'][$status])) {
            $variant_stats['statuses'][$status] = 0;
        }
        $variant_stats['statuses'][$status]++;
    }
}

// Get recent transactions
$db->query("SELECT at.*, u.username, e.first_name_en, e.last_name_en, e.employee_code
            FROM asset_transactions at
            LEFT JOIN users u ON at.performed_by = u.id
            LEFT JOIN employees e ON at.employee_id = e.id
            WHERE at.asset_id = :asset_id
            ORDER BY at.created_at DESC
            LIMIT 10");
$db->bind(':asset_id', $asset_id);
$transactions = $db->resultset();

// Get current assignments
$db->query("SELECT aa.*, e.first_name_en, e.last_name_en, e.employee_code, d.name as department_name,
            av.variant_code, av.color, av.size, av.material, av.gender
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            WHERE aa.asset_id = :asset_id AND aa.status = 'Assigned'
            ORDER BY aa.assignment_date DESC");
$db->bind(':asset_id', $asset_id);
$assignments = $db->resultset();

// Get maintenance history
$db->query("SELECT am.*, e.first_name_en, e.last_name_en
            FROM asset_maintenance am
            LEFT JOIN employees e ON am.performed_by = e.id
            WHERE am.asset_id = :asset_id
            ORDER BY am.maintenance_start DESC
            LIMIT 5");
$db->bind(':asset_id', $asset_id);
$maintenance_records = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($asset['asset_code']); ?> - Asset Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-3 sm:p-4 md:p-6">

            
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2 text-sm text-gray-600 mb-4">
                <a href="inventory.php" class="hover:text-blue-600">Inventory</a>
                <i class="fas fa-chevron-right text-xs"></i>
                <span><?php echo htmlspecialchars($asset['asset_code']); ?></span>
            </div>

            <!-- Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 mb-6">
                <div>
                    <h2 class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo htmlspecialchars($asset['name_en']); ?></h2>
                    <p class="text-sm sm:text-base text-gray-600"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="print_asset.php?id=<?php echo $asset_id; ?>" target="_blank" class="bg-gray-600 hover:bg-gray-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-print mr-1"></i><span class="hidden sm:inline">Print Info</span>
                    </a>
                    <a href="asset_adjust_quantity.php?id=<?php echo $asset_id; ?>" class="bg-green-600 hover:bg-green-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus-minus mr-1"></i><span class="hidden sm:inline">Adjust Qty</span>
                    </a>
                    <a href="asset_edit.php?id=<?php echo $asset_id; ?>" class="bg-blue-600 hover:bg-blue-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-edit mr-1"></i>Edit
                    </a>
                    <a href="asset_assign.php?id=<?php echo $asset_id; ?>" class="bg-purple-600 hover:bg-purple-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-user-plus mr-1"></i>Assign
                    </a>
                    <button onclick="confirmDelete()" class="bg-red-600 hover:bg-red-700 text-white px-3 sm:px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-trash mr-1"></i>Delete
                    </button>
                </div>
            </div>

            <!-- Status Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
                <!-- Status Card -->
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xs sm:text-sm text-gray-600 mb-2">Status</div>
                    <?php if (!empty($variants) && count($variant_stats['statuses']) > 1): ?>
                        <!-- Multiple statuses from variants -->
                        <div class="space-y-1">
                            <?php foreach ($variant_stats['statuses'] as $status => $count): ?>
                            <div class="flex items-center justify-between">
                                <?php echo getStatusBadge($status, 'asset'); ?>
                                <span class="text-xs text-gray-600 ml-2"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Single status -->
                        <div><?php echo getStatusBadge($asset['status'], 'asset'); ?></div>
                    <?php endif; ?>
                </div>

                <!-- Condition Card -->
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xs sm:text-sm text-gray-600 mb-2">Condition</div>
                    <?php if (!empty($variants) && count($variant_stats['conditions']) > 1): ?>
                        <!-- Multiple conditions from variants -->
                        <div class="space-y-1">
                            <?php foreach ($variant_stats['conditions'] as $condition => $count): ?>
                            <div class="flex items-center justify-between">
                                <?php echo getStatusBadge($condition, 'condition'); ?>
                                <span class="text-xs text-gray-600 ml-2"><?php echo $count; ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <!-- Single condition -->
                        <div><?php echo getStatusBadge($asset['condition_status'], 'condition'); ?></div>
                    <?php endif; ?>
                </div>

                <!-- Quantity Card -->
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xs sm:text-sm text-gray-600 mb-1">Quantity</div>
                    <div class="text-lg sm:text-xl font-bold text-gray-800">
                        <?php echo $asset['available_quantity']; ?> / <?php echo $asset['total_quantity']; ?>
                    </div>
                    <?php if (!empty($variants)): ?>
                    <div class="text-xs text-gray-500 mt-1"><?php echo count($variants); ?> variants</div>
                    <?php endif; ?>
                </div>

                <!-- Assigned Card -->
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm">
                    <div class="text-xs sm:text-sm text-gray-600 mb-1">Assigned</div>
                    <div class="text-lg sm:text-xl font-bold text-gray-800"><?php echo $asset['active_assignments']; ?></div>
                    <div class="text-xs text-gray-500 mt-1">
                        <?php echo ($asset['total_quantity'] - $asset['available_quantity']); ?> in use
                    </div>
                </div>
            </div>



            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 sm:gap-6">
                <!-- Left Column -->
                <div class="lg:col-span-2 space-y-4 sm:space-y-6">
                    <!-- Basic Information -->
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-info-circle text-blue-600 mr-2"></i>
                            Basic Information
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Asset Code</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['asset_code']); ?></p>
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Category</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['category_name']); ?></p>
                            </div>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Branch</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['branch_name']); ?></p>
                            </div>
                            <?php if ($asset['model']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Model</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['model']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['serial_number']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Serial Number</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['serial_number']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['manufacturer']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Manufacturer</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($asset['manufacturer']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['description']): ?>
                            <div class="sm:col-span-2">
                                <label class="text-xs sm:text-sm text-gray-500">Description</label>
                                <p class="text-sm sm:text-base"><?php echo nl2br(htmlspecialchars($asset['description'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Variants -->
                    <?php if (!empty($variants)): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center justify-between">
                            <span>
                                <i class="fas fa-layer-group text-purple-600 mr-2"></i>
                                Variants (<?php echo count($variants); ?>)
                            </span>
                            <span class="text-xs sm:text-sm font-normal text-gray-600">
                                Total: <?php echo $asset['total_quantity']; ?> | Available: <?php echo $asset['available_quantity']; ?>
                            </span>
                        </h3>

                        <!-- Variant Statistics Summary -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4 p-3 bg-gray-50 rounded-lg">
                            <div>
                                <div class="text-xs font-medium text-gray-600 mb-2">Status Breakdown</div>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($variant_stats['statuses'] as $status => $count): ?>
                                    <div class="flex items-center gap-1">
                                        <?php echo getStatusBadge($status, 'asset'); ?>
                                        <span class="text-xs text-gray-600">×<?php echo $count; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div>
                                <div class="text-xs font-medium text-gray-600 mb-2">Condition Breakdown</div>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($variant_stats['conditions'] as $condition => $count): ?>
                                    <div class="flex items-center gap-1">
                                        <?php echo getStatusBadge($condition, 'condition'); ?>
                                        <span class="text-xs text-gray-600">×<?php echo $count; ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Desktop Table View -->
                        <div class="hidden lg:block overflow-x-auto">
                            <table class="w-full text-xs sm:text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left">Code</th>
                                        <th class="px-3 py-2 text-left">Color</th>
                                        <th class="px-3 py-2 text-left">Size</th>
                                        <th class="px-3 py-2 text-left">Material</th>
                                        <th class="px-3 py-2 text-left">Gender</th>
                                        <th class="px-3 py-2 text-left">Quantity</th>
                                        <th class="px-3 py-2 text-left">Condition</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y">
                                    <?php foreach ($variants as $variant): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-3 py-2 font-mono text-xs"><?php echo htmlspecialchars($variant['variant_code']); ?></td>
                                        <td class="px-3 py-2"><?php echo htmlspecialchars($variant['color'] ?? '-'); ?></td>
                                        <td class="px-3 py-2"><?php echo htmlspecialchars($variant['size'] ?? '-'); ?></td>
                                        <td class="px-3 py-2"><?php echo htmlspecialchars($variant['material'] ?? '-'); ?></td>
                                        <td class="px-3 py-2"><?php echo htmlspecialchars($variant['gender'] ?? '-'); ?></td>
                                        <td class="px-3 py-2">
                                            <span class="font-medium"><?php echo $variant['available_quantity']; ?></span>
                                            <span class="text-gray-500">/ <?php echo $variant['total_quantity']; ?></span>
                                        </td>
                                        <td class="px-3 py-2"><?php echo getStatusBadge($variant['condition_status'], 'condition'); ?></td>
                                        <td class="px-3 py-2"><?php echo getStatusBadge($variant['status'], 'asset'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Card View -->
                        <div class="lg:hidden space-y-3">
                            <?php foreach ($variants as $variant): ?>
                            <div class="border border-gray-200 rounded-lg p-3 bg-gray-50">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="font-mono text-xs text-gray-600"><?php echo htmlspecialchars($variant['variant_code']); ?></div>
                                    <div class="flex gap-1">
                                        <?php echo getStatusBadge($variant['status'], 'asset'); ?>
                                    </div>
                                </div>
                                <div class="grid grid-cols-2 gap-2 text-xs mb-2">
                                    <?php if ($variant['color']): ?>
                                    <div>
                                        <span class="text-gray-500">Color:</span>
                                        <span class="font-medium"><?php echo htmlspecialchars($variant['color']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($variant['size']): ?>
                                    <div>
                                        <span class="text-gray-500">Size:</span>
                                        <span class="font-medium"><?php echo htmlspecialchars($variant['size']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($variant['material']): ?>
                                    <div>
                                        <span class="text-gray-500">Material:</span>
                                        <span class="font-medium"><?php echo htmlspecialchars($variant['material']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if ($variant['gender']): ?>
                                    <div>
                                        <span class="text-gray-500">Gender:</span>
                                        <span class="font-medium"><?php echo htmlspecialchars($variant['gender']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex justify-between items-center text-xs">
                                    <div>
                                        <span class="text-gray-500">Qty:</span>
                                        <span class="font-medium"><?php echo $variant['available_quantity']; ?> / <?php echo $variant['total_quantity']; ?></span>
                                    </div>
                                    <div><?php echo getStatusBadge($variant['condition_status'], 'condition'); ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>





                    <!-- Current Assignments -->
                    <?php if (!empty($assignments)): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-users text-green-600 mr-2"></i>
                            Current Assignments
                        </h3>
                        <div class="space-y-3">
                            <?php foreach ($assignments as $assignment): ?>
                            <div class="border border-gray-200 rounded-lg p-3 hover:bg-gray-50">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="font-medium text-sm sm:text-base"><?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?></div>
                                        <div class="text-xs sm:text-sm text-gray-600"><?php echo htmlspecialchars($assignment['employee_code']); ?> • <?php echo htmlspecialchars($assignment['department_name']); ?></div>
                                        
                                        <?php if ($asset['variant_count'] > 0): ?>
                                            <?php if ($assignment['variant_code']): ?>
                                            <div class="text-xs text-gray-600 mt-2 flex flex-wrap gap-2">
                                                <span class="inline-flex items-center px-2 py-0.5 bg-purple-50 text-purple-700 rounded">
                                                    <i class="fas fa-tag mr-1"></i><?php echo htmlspecialchars($assignment['variant_code']); ?>
                                                </span>
                                                <?php if ($assignment['color']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 bg-blue-50 text-blue-700 rounded">
                                                    <i class="fas fa-palette mr-1"></i><?php echo htmlspecialchars($assignment['color']); ?>
                                                </span>
                                                <?php endif; ?>
                                                <?php if ($assignment['size']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 bg-green-50 text-green-700 rounded">
                                                    <i class="fas fa-ruler mr-1"></i><?php echo htmlspecialchars($assignment['size']); ?>
                                                </span>
                                                <?php endif; ?>
                                                <?php if ($assignment['material']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 bg-orange-50 text-orange-700 rounded">
                                                    <i class="fas fa-cube mr-1"></i><?php echo htmlspecialchars($assignment['material']); ?>
                                                </span>
                                                <?php endif; ?>
                                                <?php if ($assignment['gender']): ?>
                                                <span class="inline-flex items-center px-2 py-0.5 bg-pink-50 text-pink-700 rounded">
                                                    <i class="fas fa-venus-mars mr-1"></i><?php echo htmlspecialchars($assignment['gender']); ?>
                                                </span>
                                                <?php endif; ?>
                                            </div>
                                            <?php else: ?>
                                            <div class="text-xs text-gray-500 mt-2 italic">
                                                <i class="fas fa-info-circle mr-1"></i>No specific variant assigned
                                            </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <div class="text-xs text-gray-500 mt-1">
                                            <i class="fas fa-calendar mr-1"></i>Assigned: <?php echo formatDate($assignment['assignment_date']); ?>
                                        </div>
                                    </div>
                                    <div class="flex flex-col items-end gap-2">
                                        <span class="px-2 py-1 bg-green-100 text-green-800 rounded text-xs">Qty: <?php echo $assignment['quantity']; ?></span>
                                        <a href="assignment_details.php?id=<?php echo $assignment['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-800 text-xs">
                                            <i class="fas fa-eye mr-1"></i>View
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Transaction History -->
                    <?php if (!empty($transactions)): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-history text-orange-600 mr-2"></i>
                            Recent Transactions
                        </h3>
                        <div class="space-y-2">
                            <?php foreach ($transactions as $trans): ?>
                            <div class="flex items-start gap-3 p-2 hover:bg-gray-50 rounded">
                                <div class="flex-shrink-0 w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                    <i class="fas fa-exchange-alt text-blue-600 text-xs"></i>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-xs sm:text-sm font-medium">
                                        <?php echo htmlspecialchars($trans['transaction_type']); ?>
                                        <?php if ($trans['first_name_en'] && $trans['last_name_en']): ?>
                                        <span class="text-gray-600 font-normal">
                                            to <?php echo htmlspecialchars($trans['first_name_en'] . ' ' . $trans['last_name_en']); ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-xs text-gray-600"><?php echo htmlspecialchars($trans['remarks'] ?? ''); ?></div>
                                    <?php if ($trans['username']): ?>
                                    <div class="text-xs text-gray-500">
                                        <i class="fas fa-user-circle text-gray-400 mr-1"></i>
                                        By: <?php echo htmlspecialchars($trans['username']); ?>
                                    </div>
                                    <?php endif; ?>
                                    <div class="text-xs text-gray-500">
                                        <i class="fas fa-clock text-gray-400 mr-1"></i>
                                        <?php echo formatDate($trans['created_at'], 'M d, Y h:i A'); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Right Column -->
                <div class="space-y-4 sm:space-y-6 print-section">
                    <!-- Asset Image -->
                    <?php if ($asset['image_url'] && file_exists($asset['image_url'])): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-image text-purple-600 mr-2"></i>
                            Asset Image
                        </h3>
                        <div class="relative group">
                            <img src="<?php echo htmlspecialchars($asset['image_url']); ?>" 
                                 alt="<?php echo htmlspecialchars($asset['name_en']); ?>" 
                                 class="w-full rounded-lg border cursor-pointer hover:opacity-90 transition"
                                 onclick="openImageModal(this.src)">
                            <div class="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition">
                                <button onclick="openImageModal('<?php echo htmlspecialchars($asset['image_url']); ?>')" 
                                        class="bg-white rounded-full p-2 shadow-lg hover:bg-gray-100">
                                    <i class="fas fa-expand text-gray-700"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Purchase Information -->
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-dollar-sign text-green-600 mr-2"></i>
                            Purchase Info
                        </h3>
                        <div class="space-y-3">
                            <?php if ($asset['purchase_date']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Purchase Date</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo formatDate($asset['purchase_date']); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['purchase_price']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Purchase Price</label>
                                <p class="font-medium text-sm sm:text-base">$<?php echo number_format($asset['purchase_price'], 2); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['current_value']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Current Value</label>
                                <p class="font-medium text-sm sm:text-base">$<?php echo number_format($asset['current_value'], 2); ?></p>
                            </div>
                            <?php endif; ?>
                            <?php if ($asset['warranty_end_date']): ?>
                            <div>
                                <label class="text-xs sm:text-sm text-gray-500">Warranty End</label>
                                <p class="font-medium text-sm sm:text-base"><?php echo formatDate($asset['warranty_end_date']); ?></p>
                                <?php
                                $warranty_status = strtotime($asset['warranty_end_date']) < time() ? 'Expired' : 'Active';
                                $warranty_color = $warranty_status === 'Expired' ? 'text-red-600' : 'text-green-600';
                                ?>
                                <span class="text-xs <?php echo $warranty_color; ?>"><?php echo $warranty_status; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Maintenance History -->
                    <?php if (!empty($maintenance_records)): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-wrench text-yellow-600 mr-2"></i>
                            Maintenance
                        </h3>
                        <div class="space-y-3">
                            <?php foreach ($maintenance_records as $maint): ?>
                            <div class="border-l-4 border-yellow-500 pl-3">
                                <div class="text-xs sm:text-sm font-medium"><?php echo htmlspecialchars($maint['maintenance_type']); ?></div>
                                <div class="text-xs text-gray-600"><?php echo htmlspecialchars($maint['issue_description']); ?></div>
                                <div class="text-xs text-gray-500 mt-1"><?php echo formatDate($maint['maintenance_start']); ?></div>
                                <?php echo getStatusBadge($maint['status'], 'maintenance'); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Notes -->
                    <?php if ($asset['notes']): ?>
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                            Notes
                        </h3>
                        <p class="text-xs sm:text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($asset['notes'])); ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Timestamps -->
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6">
                        <h3 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-clock text-gray-600 mr-2"></i>
                            Timestamps
                        </h3>
                        <div class="space-y-2 text-xs sm:text-sm">
                            <div>
                                <label class="text-gray-500">Created</label>
                                <p><?php echo formatDate($asset['created_at'], 'M d, Y h:i A'); ?></p>
                            </div>
                            <div>
                                <label class="text-gray-500">Last Updated</label>
                                <p><?php echo formatDate($asset['updated_at'], 'M d, Y h:i A'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-4">
        <div class="bg-white rounded-xl w-full max-w-md p-4 sm:p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Confirm Delete</h3>
            <div id="delete-message" class="text-gray-600 mb-6"></div>
            <form method="POST" action="inventory.php" class="flex gap-2">
                <input type="hidden" name="delete_asset" value="1">
                <input type="hidden" name="asset_id" value="<?php echo $asset_id; ?>">
                <button type="submit" id="delete-btn" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete Asset
                </button>
                <button type="button" onclick="closeModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
            </form>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="image-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-80 hidden z-50 p-4" onclick="closeImageModal()">
        <div class="relative max-w-4xl max-h-screen">
            <button onclick="closeImageModal()" class="absolute top-4 right-4 bg-white rounded-full p-2 shadow-lg hover:bg-gray-100">
                <i class="fas fa-times text-gray-700"></i>
            </button>
            <img id="modal-image" src="" alt="Asset Image" class="max-w-full max-h-screen rounded-lg">
        </div>
    </div>

    <script>
        function openImageModal(src) {
            document.getElementById('modal-image').src = src;
            document.getElementById('image-modal').classList.remove('hidden');
        }

        function closeImageModal() {
            document.getElementById('image-modal').classList.add('hidden');
        }

        function confirmDelete() {
            const activeAssignments = <?php echo $asset['active_assignments']; ?>;
            const assetName = '<?php echo htmlspecialchars($asset['name_en']); ?>';
            const modal = document.getElementById('delete-modal');
            const message = document.getElementById('delete-message');
            const deleteBtn = document.getElementById('delete-btn');
            
            if (activeAssignments > 0) {
                message.textContent = `Cannot delete "${assetName}" because it has ${activeAssignments} active assignment(s). Please return all assignments first.`;
                deleteBtn.disabled = true;
                deleteBtn.classList.add('opacity-50', 'cursor-not-allowed');
            } else {
                message.textContent = `Are you sure you want to delete "${assetName}"? This will also delete all variants, transaction history, and maintenance records. This action cannot be undone.`;
                deleteBtn.disabled = false;
                deleteBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            }
            
            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('delete-modal').classList.add('hidden');
        }

        // Close modal when clicking outside
        document.addEventListener('click', function(event) {
            const modal = document.getElementById('delete-modal');
            if (event.target === modal) {
                closeModal();
            }
        });
    </script>
</body>
</html>
