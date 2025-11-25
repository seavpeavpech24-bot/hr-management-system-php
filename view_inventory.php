<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$db = new Database();

// Get asset code from URL
$asset_code = isset($_GET['code']) ? sanitize($_GET['code']) : '';

if (!$asset_code) {
    $error = 'Asset code not provided';
} else {
    // Get inventory item details with comprehensive assignment and employee info
    // Check if notes column exists first
    $db->query("SHOW COLUMNS FROM assignments LIKE 'notes'");
    $notes_exists = $db->single();
    
    $notes_field = $notes_exists ? 'a.notes as assignment_notes,' : "'' as assignment_notes,";
    
    $db->query("SELECT i.*, 
                       a.id as assignment_id, a.emp_id, a.issue_date, a.return_date, 
                       a.condition_on_issue, a.condition_on_return, {$notes_field} a.status as assignment_status,
                       e.name as assigned_to_name, e.emp_code as assigned_to_code, e.email as employee_email, e.phone as employee_phone,
                       d.name as department_name,
                       p.name as position_name
                FROM inventory_items i 
                LEFT JOIN assignments a ON i.id = a.asset_id AND a.status = 'assigned'
                LEFT JOIN employees e ON a.emp_id = e.emp_id
                LEFT JOIN departments d ON e.department_id = d.id
                LEFT JOIN positions p ON e.position_id = p.id
                WHERE i.asset_code = :asset_code");
    $db->bind(':asset_code', $asset_code);
    $item = $db->single();
    
    if (!$item) {
        $error = 'Asset not found';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($item) ? 'Asset: ' . htmlspecialchars($item['name']) : 'Asset Details'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .assignment-card {
            transition: all 0.3s ease;
        }
        .assignment-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        .info-grid {
            display: grid;
            gap: 0.75rem;
        }
        @media (min-width: 640px) {
            .info-grid-2 {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        .status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 80px;
        }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-6 px-4">
        <div class="max-w-lg mx-auto">
            <!-- Header -->
            <div class="text-center mb-6">
                <div class="bg-white rounded-full w-16 h-16 mx-auto mb-4 flex items-center justify-center shadow-lg">
                    <i class="fas fa-box text-2xl text-blue-600"></i>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Asset Details</h1>
                <p class="text-blue-100">HR & Inventory System</p>
            </div>

            <?php if (isset($error)): ?>
            <!-- Error Card -->
            <div class="bg-white rounded-xl shadow-lg p-6 text-center">
                <div class="text-red-500 mb-4">
                    <i class="fas fa-exclamation-triangle text-4xl"></i>
                </div>
                <h2 class="text-xl font-semibold text-gray-800 mb-2">Asset Not Found</h2>
                <p class="text-gray-600 mb-4"><?php echo htmlspecialchars($error); ?></p>
                
                <?php if ($asset_code): ?>
                <div class="bg-gray-50 rounded-lg p-3 mb-4">
                    <p class="text-sm text-gray-600">Searched for asset code:</p>
                    <p class="font-mono text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($asset_code); ?></p>
                </div>
                <?php endif; ?>
                
                <div class="text-sm text-gray-500">
                    <p>Please verify the QR code and try again, or contact your system administrator.</p>
                </div>
            </div>
            <?php else: ?>
            <!-- Asset Details Card -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <!-- Asset Header -->
                <div class="bg-gradient-to-r from-blue-500 to-purple-600 p-6 text-white text-center">
                    <h2 class="text-xl font-bold mb-2"><?php echo htmlspecialchars($item['name']); ?></h2>
                    <div class="bg-white bg-opacity-20 rounded-lg p-3 inline-block">
                        <span class="text-lg font-mono"><?php echo htmlspecialchars($item['asset_code']); ?></span>
                    </div>
                </div>

                <!-- Asset Information -->
                <div class="p-6 space-y-4">
                    <!-- Asset Details Header -->
                    <div class="border-b pb-4">
                        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                            <i class="fas fa-laptop text-green-600 mr-2"></i>
                            Asset Information
                        </h3>
                    </div>

                    <!-- Basic Asset Info Grid -->
                    <div class="grid grid-cols-1 gap-3">
                        <div class="bg-gradient-to-r from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
                            <div class="text-xs text-green-600 uppercase tracking-wide mb-1">Asset Name</div>
                            <div class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($item['name']); ?></div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Asset Code</div>
                                <div class="font-mono font-semibold text-gray-800"><?php echo htmlspecialchars($item['asset_code']); ?></div>
                            </div>
                            <div class="bg-gray-50 rounded-lg p-3">
                                <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Category</div>
                                <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['category'] ?: 'N/A'); ?></div>
                            </div>
                        </div>

                        <?php if ($item['model']): ?>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Model</div>
                            <div class="font-semibold text-gray-800"><?php echo htmlspecialchars($item['model']); ?></div>
                        </div>
                        <?php endif; ?>

                        <?php if ($item['serial_no']): ?>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Serial Number</div>
                            <div class="font-mono text-sm text-gray-800 bg-white px-2 py-1 rounded border"><?php echo htmlspecialchars($item['serial_no']); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Status and Condition -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-2">Status</div>
                            <div class="flex items-center">
                                <?php
                                $status_colors = [
                                    'available' => 'bg-green-100 text-green-800',
                                    'assigned' => 'bg-red-100 text-red-800',
                                    'maintenance' => 'bg-yellow-100 text-yellow-800',
                                    'disposed' => 'bg-gray-100 text-gray-800'
                                ];
                                $status_color = $status_colors[$item['status']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full font-medium <?php echo $status_color; ?>">
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                            </div>
                        </div>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-2">Condition</div>
                            <div class="flex items-center">
                                <?php
                                $condition_colors = [
                                    'new' => 'bg-blue-100 text-blue-800',
                                    'good' => 'bg-green-100 text-green-800',
                                    'fair' => 'bg-yellow-100 text-yellow-800',
                                    'damaged' => 'bg-red-100 text-red-800',
                                    'under_repair' => 'bg-orange-100 text-orange-800'
                                ];
                                $condition_color = $condition_colors[$item['condition']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full font-medium <?php echo $condition_color; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $item['condition'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Purchase & Financial Information -->
                    <div class="border-t pt-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3 flex items-center">
                            <i class="fas fa-dollar-sign text-yellow-600 mr-2"></i>
                            Purchase & Financial Details
                        </h3>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-gradient-to-br from-yellow-50 to-yellow-100 rounded-lg p-3 border border-yellow-200">
                                <div class="text-xs text-yellow-600 uppercase tracking-wide mb-1">Purchase Date</div>
                                <div class="font-semibold text-gray-800"><?php echo $item['purchase_date'] ? date('M d, Y', strtotime($item['purchase_date'])) : 'N/A'; ?></div>
                            </div>
                            <div class="bg-gradient-to-br from-green-50 to-green-100 rounded-lg p-3 border border-green-200">
                                <div class="text-xs text-green-600 uppercase tracking-wide mb-1">Cost</div>
                                <div class="font-bold text-lg text-gray-800">$<?php echo number_format($item['cost'] ?: 0, 2); ?></div>
                            </div>
                        </div>
                        
                        <!-- Asset Age Calculation -->
                        <?php if ($item['purchase_date']): ?>
                        <div class="mt-3 bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Asset Age</div>
                            <?php
                            $purchase_date = new DateTime($item['purchase_date']);
                            $current_date = new DateTime();
                            $age = $purchase_date->diff($current_date);
                            $age_text = '';
                            if ($age->y > 0) $age_text .= $age->y . ' year' . ($age->y > 1 ? 's' : '') . ' ';
                            if ($age->m > 0) $age_text .= $age->m . ' month' . ($age->m > 1 ? 's' : '') . ' ';
                            if ($age->d > 0 && $age->y == 0) $age_text .= $age->d . ' day' . ($age->d > 1 ? 's' : '');
                            $age_text = trim($age_text) ?: 'Less than a day';
                            ?>
                            <div class="font-semibold text-gray-800"><?php echo $age_text; ?></div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="mt-3 bg-gray-50 rounded-lg p-3">
                            <div class="text-xs text-gray-500 uppercase tracking-wide mb-1">Added to System</div>
                            <div class="font-semibold text-gray-800"><?php echo date('M d, Y g:i A', strtotime($item['created_at'])); ?></div>
                        </div>
                    </div>

                    <!-- Assignment Information -->
                    <?php if ($item['assigned_to_name']): ?>
                    <div class="border-t pt-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-4 flex items-center">
                            <i class="fas fa-link text-purple-600 mr-2"></i>
                            Assignment Details
                        </h3>
                        
                        <!-- Employee Information Card -->
                        <div class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-lg p-4 mb-4 border border-blue-200">
                            <h4 class="text-sm font-semibold text-blue-800 mb-3 flex items-center">
                                <i class="fas fa-user text-blue-600 mr-2"></i>
                                Employee Information
                            </h4>
                            <div class="grid grid-cols-1 gap-2 text-sm">
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Name:</span>
                                    <span class="text-gray-800 font-semibold"><?php echo htmlspecialchars($item['assigned_to_name']); ?></span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Employee Code:</span>
                                    <span class="text-gray-800"><?php echo htmlspecialchars($item['assigned_to_code']); ?></span>
                                </div>
                                <?php if ($item['department_name']): ?>
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Department:</span>
                                    <span class="text-gray-800"><?php echo htmlspecialchars($item['department_name']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($item['position_name']): ?>
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Position:</span>
                                    <span class="text-gray-800"><?php echo htmlspecialchars($item['position_name']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($item['employee_email']): ?>
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Email:</span>
                                    <span class="text-gray-800"><?php echo htmlspecialchars($item['employee_email']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if ($item['employee_phone']): ?>
                                <div class="flex justify-between">
                                    <span class="text-blue-700 font-medium">Phone:</span>
                                    <span class="text-gray-800"><?php echo htmlspecialchars($item['employee_phone']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Assignment Details Card -->
                        <div class="bg-gradient-to-br from-purple-50 to-purple-100 rounded-lg p-4 border border-purple-200">
                            <h4 class="text-sm font-semibold text-purple-800 mb-3 flex items-center">
                                <i class="fas fa-calendar-alt text-purple-600 mr-2"></i>
                                Assignment Details
                            </h4>
                            
                            <!-- Assignment Status Grid -->
                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-white rounded-lg p-3 text-center">
                                    <div class="text-xs text-purple-600 uppercase tracking-wide mb-1">Issue Date</div>
                                    <div class="font-semibold text-gray-800"><?php echo date('M d, Y', strtotime($item['issue_date'])); ?></div>
                                </div>
                                <div class="bg-white rounded-lg p-3 text-center">
                                    <div class="text-xs text-purple-600 uppercase tracking-wide mb-1">Return Date</div>
                                    <div class="font-semibold text-gray-800"><?php echo $item['return_date'] ? date('M d, Y', strtotime($item['return_date'])) : 'Not Returned'; ?></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 mb-4">
                                <div class="bg-white rounded-lg p-3 text-center">
                                    <div class="text-xs text-purple-600 uppercase tracking-wide mb-2">Issue Condition</div>
                                    <?php
                                    $condition_colors = [
                                        'new' => 'bg-blue-100 text-blue-800',
                                        'good' => 'bg-green-100 text-green-800',
                                        'fair' => 'bg-yellow-100 text-yellow-800',
                                        'damaged' => 'bg-red-100 text-red-800',
                                        'under_repair' => 'bg-orange-100 text-orange-800'
                                    ];
                                    $issue_condition_color = $condition_colors[$item['condition_on_issue']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs rounded-full font-medium <?php echo $issue_condition_color; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $item['condition_on_issue'])); ?>
                                    </span>
                                </div>
                                <div class="bg-white rounded-lg p-3 text-center">
                                    <div class="text-xs text-purple-600 uppercase tracking-wide mb-2">Status</div>
                                    <?php
                                    $status_colors = [
                                        'assigned' => 'bg-blue-100 text-blue-800',
                                        'returned' => 'bg-green-100 text-green-800',
                                        'lost' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_color = $status_colors[$item['assignment_status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs rounded-full font-medium <?php echo $status_color; ?>">
                                        <?php echo ucfirst($item['assignment_status']); ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Return Condition if returned -->
                            <?php if ($item['return_date'] && $item['condition_on_return']): ?>
                            <div class="bg-white rounded-lg p-3 text-center mb-4">
                                <div class="text-xs text-purple-600 uppercase tracking-wide mb-2">Return Condition</div>
                                <?php
                                $return_condition_color = $condition_colors[$item['condition_on_return']] ?? 'bg-gray-100 text-gray-800';
                                ?>
                                <span class="px-2 py-1 text-xs rounded-full font-medium <?php echo $return_condition_color; ?>">
                                    <?php echo ucfirst(str_replace('_', ' ', $item['condition_on_return'])); ?>
                                </span>
                            </div>
                            <?php endif; ?>

                            <!-- Days Used Calculation -->
                            <?php if ($item['issue_date']): ?>
                            <div class="bg-white rounded-lg p-3 text-center">
                                <div class="text-xs text-purple-600 uppercase tracking-wide mb-1">Days Used</div>
                                <?php
                                $issue_date = new DateTime($item['issue_date']);
                                $end_date = $item['return_date'] ? new DateTime($item['return_date']) : new DateTime();
                                $days_used = $issue_date->diff($end_date)->days;
                                ?>
                                <div class="font-semibold text-gray-800"><?php echo $days_used; ?> days</div>
                            </div>
                            <?php endif; ?>

                            <!-- Assignment Notes -->
                            <?php if (!empty($item['assignment_notes']) && trim($item['assignment_notes']) !== ''): ?>
                            <div class="mt-4 bg-white rounded-lg p-3">
                                <div class="text-xs text-purple-600 uppercase tracking-wide mb-2">Assignment Notes</div>
                                <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($item['assignment_notes'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <!-- Available Status -->
                    <div class="border-t pt-4">
                        <div class="bg-green-50 rounded-lg p-4 border border-green-200 text-center">
                            <div class="text-green-600 mb-2">
                                <i class="fas fa-check-circle text-2xl"></i>
                            </div>
                            <h3 class="text-lg font-semibold text-green-800 mb-1">Available</h3>
                            <p class="text-sm text-green-600">This asset is currently available for assignment</p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Additional Information -->
                    <?php if ($item['others']): ?>
                    <div class="border-t pt-4">
                        <h3 class="text-sm font-semibold text-gray-700 mb-3">Additional Information</h3>
                        <div class="bg-gray-50 rounded-lg p-3">
                            <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($item['others'])); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Timestamps -->
                    <div class="border-t pt-4">
                        <div class="text-xs text-gray-500 text-center">
                            <div>Added to System: <?php echo date('M d, Y g:i A', strtotime($item['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- QR Code Information -->
            <div class="bg-white rounded-xl shadow-lg p-4 mt-4">
                <div class="text-center">
                    <div class="bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-lg p-3 mb-3">
                        <i class="fas fa-qrcode text-2xl mb-2"></i>
                        <div class="text-sm font-medium">QR Code Access</div>
                    </div>
                    <p class="text-gray-600 text-sm mb-2">
                        This asset information was accessed via QR code scanning
                    </p>
                    <div class="bg-gray-50 rounded-lg p-2 inline-block">
                        <span class="text-xs text-gray-500">Asset Code: </span>
                        <span class="font-mono text-sm font-semibold text-gray-800"><?php echo htmlspecialchars($asset_code); ?></span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center mt-6">
                <div class="bg-white bg-opacity-20 rounded-lg p-3 inline-block">
                    <p class="text-blue-100 text-sm font-medium">
                        <i class="fas fa-building mr-2"></i>
                        HR & Inventory Management System
                    </p>
                    <p class="text-blue-200 text-xs mt-1">
                        Last updated: <?php echo date('M d, Y g:i A'); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>