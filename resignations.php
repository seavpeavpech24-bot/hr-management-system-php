<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Get all resignations (no server-side filtering, we'll do it client-side)
$query = "SELECT r.*, 
                 CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name,
                 e.employee_code,
                 e.photo_url,
                 d.name as department_name,
                 p.name as position_name,
                 b.name as branch_name
          FROM resignations r
          LEFT JOIN employees e ON r.employee_id = e.id
          LEFT JOIN departments d ON e.department_id = d.id
          LEFT JOIN positions p ON e.position_id = p.id
          LEFT JOIN branches b ON e.branch_id = b.id
          ORDER BY r.created_at DESC";

$db->query($query);
$resignations = $db->resultset();

// Get statistics
$db->query("SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) as approved,
                SUM(CASE WHEN status = 'Completed' THEN 1 ELSE 0 END) as completed
            FROM resignations");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Resignations - HR Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 md:p-6">
            <!-- Page Header -->
            <div class="mb-6">
                <h1 class="text-2xl md:text-3xl font-bold text-gray-800 mb-2">Employee Resignations</h1>
                <p class="text-gray-600">Manage and track employee resignation records</p>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total']; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-sign-out-alt text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Pending</p>
                            <p class="text-2xl font-bold text-yellow-600"><?php echo $stats['pending']; ?></p>
                        </div>
                        <div class="bg-yellow-100 p-3 rounded-full">
                            <i class="fas fa-clock text-yellow-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Approved</p>
                            <p class="text-2xl font-bold text-blue-600"><?php echo $stats['approved']; ?></p>
                        </div>
                        <div class="bg-blue-100 p-3 rounded-full">
                            <i class="fas fa-check-circle text-blue-600 text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Completed</p>
                            <p class="text-2xl font-bold text-green-600"><?php echo $stats['completed']; ?></p>
                        </div>
                        <div class="bg-green-100 p-3 rounded-full">
                            <i class="fas fa-check-double text-green-600 text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and View Toggle -->
            <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <div class="relative">
                            <input type="text" id="searchInput" 
                                   placeholder="Employee name or code..." 
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-400">
                            <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select id="statusFilter" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">All Status</option>
                            <option value="Pending">Pending</option>
                            <option value="Approved">Approved</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                        <select id="typeFilter" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">All Types</option>
                            <option value="Voluntary">Voluntary</option>
                            <option value="Termination">Termination</option>
                            <option value="Retirement">Retirement</option>
                            <option value="Contract End">Contract End</option>
                            <option value="Mutual Agreement">Mutual Agreement</option>
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button id="resetBtn" class="w-full bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </button>
                    </div>
                </div>
                
                <!-- View Toggle -->
                <div class="flex justify-end border-t pt-4">
                    <div class="inline-flex rounded-lg border border-gray-300 bg-gray-50">
                        <button id="cardViewBtn" class="px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-l-lg hover:bg-blue-700 transition-colors">
                            <i class="fas fa-th-large mr-2"></i>Cards
                        </button>
                        <button id="listViewBtn" class="px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-r-lg transition-colors">
                            <i class="fas fa-list mr-2"></i>List
                        </button>
                    </div>
                </div>
            </div>

            <!-- Card View -->
            <div id="cardView" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php if (empty($resignations)): ?>
                <div class="col-span-full text-center py-12">
                    <i class="fas fa-sign-out-alt text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No resignation records found</p>
                </div>
                <?php else: ?>
                <?php foreach ($resignations as $resignation): 
                    $statusColors = [
                        'Pending' => 'bg-yellow-100 text-yellow-800',
                        'Approved' => 'bg-blue-100 text-blue-800',
                        'Completed' => 'bg-green-100 text-green-800',
                        'Cancelled' => 'bg-red-100 text-red-800'
                    ];
                    $statusColor = $statusColors[$resignation['status']] ?? 'bg-gray-100 text-gray-800';
                ?>
                <?php 
                    // Calculate days until last working day
                    $today = new DateTime();
                    $lastDay = new DateTime($resignation['last_working_day']);
                    $daysUntil = $today->diff($lastDay)->days;
                    $isPast = $today > $lastDay;
                    
                    // Determine color based on days remaining
                    if ($isPast) {
                        $daysColor = 'bg-gray-100 text-gray-600';
                        $daysText = 'Completed';
                    } elseif ($daysUntil <= 30) {
                        $daysColor = 'bg-red-100 text-red-700 border-red-300';
                        $daysText = $daysUntil . ' days left';
                    } elseif ($daysUntil <= 60) {
                        $daysColor = 'bg-yellow-100 text-yellow-700 border-yellow-300';
                        $daysText = $daysUntil . ' days left';
                    } else {
                        $daysColor = 'bg-green-100 text-green-700 border-green-300';
                        $daysText = $daysUntil . ' days left';
                    }
                ?>
                <div class="resignation-card bg-white border-2 <?php echo !$isPast && $daysUntil <= 30 ? 'border-red-300' : ($daysUntil <= 60 ? 'border-yellow-300' : 'border-gray-200'); ?> rounded-lg p-4 hover:shadow-lg transition-shadow cursor-pointer"
                     data-employee-name="<?php echo htmlspecialchars($resignation['employee_name']); ?>"
                     data-employee-code="<?php echo htmlspecialchars($resignation['employee_code']); ?>"
                     data-department="<?php echo htmlspecialchars($resignation['department_name'] ?? ''); ?>"
                     data-type="<?php echo htmlspecialchars($resignation['resignation_type']); ?>"
                     data-status="<?php echo htmlspecialchars($resignation['status']); ?>"
                     onclick='viewResignationDetails(<?php echo json_encode($resignation); ?>)'>
                    <div class="flex items-start space-x-3 mb-3">
                        <?php if ($resignation['photo_url'] && file_exists($resignation['photo_url'])): ?>
                            <img src="<?php echo htmlspecialchars($resignation['photo_url']); ?>" 
                                 alt="Photo" class="w-12 h-12 rounded-full object-cover">
                        <?php else: ?>
                            <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold">
                                <?php echo strtoupper(substr($resignation['employee_name'], 0, 2)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($resignation['employee_name']); ?></h3>
                            <p class="text-sm text-gray-500"><?php echo htmlspecialchars($resignation['employee_code']); ?></p>
                        </div>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $statusColor; ?>">
                            <?php echo htmlspecialchars($resignation['status']); ?>
                        </span>
                    </div>
                    
                    <!-- Days Until Badge -->
                    <div class="mb-3">
                        <div class="inline-flex items-center px-3 py-1.5 rounded-lg border <?php echo $daysColor; ?> font-semibold text-sm">
                            <i class="fas fa-clock mr-2"></i>
                            <?php echo $daysText; ?>
                        </div>
                    </div>
                    
                    <div class="space-y-2 text-sm">
                        <div class="flex items-center text-gray-600">
                            <i class="fas fa-building w-5 text-gray-400"></i>
                            <span class="ml-2"><?php echo htmlspecialchars($resignation['department_name'] ?? 'N/A'); ?></span>
                        </div>
                        <div class="flex items-center text-gray-600">
                            <i class="fas fa-tag w-5 text-gray-400"></i>
                            <span class="ml-2"><?php echo htmlspecialchars($resignation['resignation_type']); ?></span>
                        </div>
                        <div class="flex items-center text-gray-600">
                            <i class="fas fa-calendar w-5 text-gray-400"></i>
                            <span class="ml-2">Last Day: <?php echo formatDate($resignation['last_working_day']); ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- List View -->
            <div id="listView" class="bg-white rounded-lg shadow-md overflow-hidden hidden">
                <?php if (empty($resignations)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-sign-out-alt text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500 text-lg">No resignation records found</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 border-b border-gray-200">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Department</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Resignation Date</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Working Day</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Left</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($resignations as $resignation): 
                                // Calculate days until last working day
                                $today = new DateTime();
                                $lastDay = new DateTime($resignation['last_working_day']);
                                $daysUntil = $today->diff($lastDay)->days;
                                $isPast = $today > $lastDay;
                                
                                // Determine color based on days remaining
                                if ($isPast) {
                                    $daysColor = 'bg-gray-100 text-gray-600';
                                    $daysText = 'Completed';
                                    $rowBg = '';
                                } elseif ($daysUntil <= 30) {
                                    $daysColor = 'bg-red-100 text-red-700';
                                    $daysText = $daysUntil . ' days';
                                    $rowBg = 'bg-red-50';
                                } elseif ($daysUntil <= 60) {
                                    $daysColor = 'bg-yellow-100 text-yellow-700';
                                    $daysText = $daysUntil . ' days';
                                    $rowBg = 'bg-yellow-50';
                                } else {
                                    $daysColor = 'bg-green-100 text-green-700';
                                    $daysText = $daysUntil . ' days';
                                    $rowBg = '';
                                }
                            ?>
                            <tr class="resignation-row hover:bg-gray-50 <?php echo $rowBg; ?>"
                                data-employee-name="<?php echo htmlspecialchars($resignation['employee_name']); ?>"
                                data-employee-code="<?php echo htmlspecialchars($resignation['employee_code']); ?>"
                                data-department="<?php echo htmlspecialchars($resignation['department_name'] ?? ''); ?>"
                                data-type="<?php echo htmlspecialchars($resignation['resignation_type']); ?>"
                                data-status="<?php echo htmlspecialchars($resignation['status']); ?>">
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <?php if ($resignation['photo_url'] && file_exists($resignation['photo_url'])): ?>
                                            <img src="<?php echo htmlspecialchars($resignation['photo_url']); ?>" 
                                                 alt="Photo" class="w-10 h-10 rounded-full object-cover mr-3">
                                        <?php else: ?>
                                            <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold mr-3">
                                                <?php echo strtoupper(substr($resignation['employee_name'], 0, 2)); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?php echo htmlspecialchars($resignation['employee_name']); ?>
                                            </div>
                                            <div class="text-sm text-gray-500">
                                                <?php echo htmlspecialchars($resignation['employee_code']); ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap hidden md:table-cell">
                                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($resignation['department_name'] ?? 'N/A'); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars($resignation['position_name'] ?? 'N/A'); ?></div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-900"><?php echo htmlspecialchars($resignation['resignation_type']); ?></span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap hidden lg:table-cell">
                                    <span class="text-sm text-gray-900"><?php echo formatDate($resignation['resignation_date']); ?></span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="text-sm text-gray-900"><?php echo formatDate($resignation['last_working_day']); ?></span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $daysColor; ?>">
                                        <?php echo $daysText; ?>
                                    </span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <?php echo getStatusBadge($resignation['status'], 'resignation'); ?>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm font-medium">
                                    <button onclick='viewResignationDetails(<?php echo json_encode($resignation); ?>)' 
                                            class="text-blue-600 hover:text-blue-900 mr-3" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <a href="employee_details.php?id=<?php echo $resignation['employee_id']; ?>#resignation" 
                                       class="text-green-600 hover:text-green-900" title="View Employee">
                                        <i class="fas fa-user"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Resignation Details Modal -->
    <div id="resignationModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-lg max-w-2xl w-full max-h-[90vh] overflow-y-auto">
            <div class="sticky top-0 bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-bold text-gray-800">Resignation Details</h2>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div id="modalContent" class="p-6">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        // View switching
        const cardView = document.getElementById('cardView');
        const listView = document.getElementById('listView');
        const cardViewBtn = document.getElementById('cardViewBtn');
        const listViewBtn = document.getElementById('listViewBtn');

        cardViewBtn.addEventListener('click', function() {
            cardView.classList.remove('hidden');
            listView.classList.add('hidden');
            cardViewBtn.classList.add('bg-blue-600', 'text-white');
            cardViewBtn.classList.remove('text-gray-700');
            listViewBtn.classList.remove('bg-blue-600', 'text-white');
            listViewBtn.classList.add('text-gray-700');
        });

        listViewBtn.addEventListener('click', function() {
            listView.classList.remove('hidden');
            cardView.classList.add('hidden');
            listViewBtn.classList.add('bg-blue-600', 'text-white');
            listViewBtn.classList.remove('text-gray-700');
            cardViewBtn.classList.remove('bg-blue-600', 'text-white');
            cardViewBtn.classList.add('text-gray-700');
        });

        // Modal functions
        function viewResignationDetails(resignation) {
            const modal = document.getElementById('resignationModal');
            const modalContent = document.getElementById('modalContent');
            
            const statusColors = {
                'Pending': 'bg-yellow-100 text-yellow-800',
                'Approved': 'bg-blue-100 text-blue-800',
                'Completed': 'bg-green-100 text-green-800',
                'Cancelled': 'bg-red-100 text-red-800'
            };
            
            modalContent.innerHTML = `
                <div class="space-y-6">
                    <!-- Employee Info -->
                    <div class="flex items-center space-x-4 pb-4 border-b">
                        ${resignation.photo_url ? 
                            `<img src="${resignation.photo_url}" alt="Photo" class="w-16 h-16 rounded-full object-cover">` :
                            `<div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-full flex items-center justify-center text-white font-bold text-xl">
                                ${resignation.employee_name.substring(0, 2).toUpperCase()}
                            </div>`
                        }
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">${resignation.employee_name}</h3>
                            <p class="text-sm text-gray-500">${resignation.employee_code}</p>
                            <span class="inline-block mt-1 px-3 py-1 text-xs font-semibold rounded-full ${statusColors[resignation.status] || 'bg-gray-100 text-gray-800'}">
                                ${resignation.status}
                            </span>
                        </div>
                    </div>

                    <!-- Resignation Details -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="text-sm font-medium text-gray-500">Department</label>
                            <p class="text-gray-900">${resignation.department_name || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Position</label>
                            <p class="text-gray-900">${resignation.position_name || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Branch</label>
                            <p class="text-gray-900">${resignation.branch_name || 'N/A'}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Resignation Type</label>
                            <p class="text-gray-900">${resignation.resignation_type}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Resignation Date</label>
                            <p class="text-gray-900">${new Date(resignation.resignation_date).toLocaleDateString()}</p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">Last Working Day</label>
                            <p class="text-gray-900">${new Date(resignation.last_working_day).toLocaleDateString()}</p>
                        </div>
                        ${resignation.notice_period_days ? `
                        <div>
                            <label class="text-sm font-medium text-gray-500">Notice Period</label>
                            <p class="text-gray-900">${resignation.notice_period_days} days</p>
                        </div>
                        ` : ''}
                        ${resignation.final_settlement_amount ? `
                        <div>
                            <label class="text-sm font-medium text-gray-500">Final Settlement</label>
                            <p class="text-gray-900">$${parseFloat(resignation.final_settlement_amount).toFixed(2)}</p>
                        </div>
                        ` : ''}
                    </div>

                    ${resignation.reason ? `
                    <div class="pt-4 border-t">
                        <label class="text-sm font-medium text-gray-500">Reason</label>
                        <p class="text-gray-900 mt-1">${resignation.reason}</p>
                    </div>
                    ` : ''}

                    <!-- Exit Process -->
                    <div class="pt-4 border-t">
                        <h4 class="font-semibold text-gray-700 mb-3">Exit Process</h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div class="flex items-center">
                                <i class="fas ${resignation.exit_interview_completed == 1 ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300'} mr-2"></i>
                                <span class="text-sm">Exit Interview</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas ${resignation.assets_returned == 1 ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300'} mr-2"></i>
                                <span class="text-sm">Assets Returned</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas ${resignation.clearance_completed == 1 ? 'fa-check-circle text-green-500' : 'fa-times-circle text-gray-300'} mr-2"></i>
                                <span class="text-sm">Clearance</span>
                            </div>
                        </div>
                    </div>

                    ${resignation.exit_interview_notes ? `
                    <div class="pt-4 border-t">
                        <label class="text-sm font-medium text-gray-500">Exit Interview Notes</label>
                        <p class="text-gray-900 mt-1">${resignation.exit_interview_notes}</p>
                    </div>
                    ` : ''}

                    <!-- Actions -->
                    <div class="pt-4 border-t flex justify-end space-x-2">
                        <a href="employee_details.php?id=${resignation.employee_id}#resignation" 
                           class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors">
                            <i class="fas fa-user mr-2"></i>View Employee
                        </a>
                    </div>
                </div>
            `;
            
            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('resignationModal').classList.add('hidden');
        }

        // Close modal on outside click
        document.getElementById('resignationModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });

        // Client-side filtering
        const statusFilter = document.getElementById('statusFilter');
        const typeFilter = document.getElementById('typeFilter');
        const searchInput = document.getElementById('searchInput');
        const resetBtn = document.getElementById('resetBtn');

        function filterItems() {
            const searchTerm = searchInput.value.toLowerCase();
            const statusValue = statusFilter.value;
            const typeValue = typeFilter.value;
            
            // Filter cards
            const cards = document.querySelectorAll('.resignation-card');
            let visibleCards = 0;
            
            cards.forEach(card => {
                const employeeName = card.dataset.employeeName.toLowerCase();
                const employeeCode = card.dataset.employeeCode.toLowerCase();
                const department = card.dataset.department.toLowerCase();
                const type = card.dataset.type;
                const status = card.dataset.status;

                const matchesSearch = searchTerm === '' || 
                                     employeeName.includes(searchTerm) || 
                                     employeeCode.includes(searchTerm) ||
                                     department.includes(searchTerm);
                const matchesStatus = statusValue === '' || status === statusValue;
                const matchesType = typeValue === '' || type === typeValue;

                if (matchesSearch && matchesStatus && matchesType) {
                    card.style.display = '';
                    visibleCards++;
                } else {
                    card.style.display = 'none';
                }
            });

            // Filter table rows
            const rows = document.querySelectorAll('.resignation-row');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const employeeName = row.dataset.employeeName.toLowerCase();
                const employeeCode = row.dataset.employeeCode.toLowerCase();
                const department = row.dataset.department.toLowerCase();
                const type = row.dataset.type;
                const status = row.dataset.status;

                const matchesSearch = searchTerm === '' || 
                                     employeeName.includes(searchTerm) || 
                                     employeeCode.includes(searchTerm) ||
                                     department.includes(searchTerm);
                const matchesStatus = statusValue === '' || status === statusValue;
                const matchesType = typeValue === '' || type === typeValue;

                if (matchesSearch && matchesStatus && matchesType) {
                    row.style.display = '';
                    visibleRows++;
                } else {
                    row.style.display = 'none';
                }
            });
        }

        // Add event listeners
        searchInput.addEventListener('input', filterItems);
        statusFilter.addEventListener('change', filterItems);
        typeFilter.addEventListener('change', filterItems);

        resetBtn.addEventListener('click', function() {
            searchInput.value = '';
            statusFilter.value = '';
            typeFilter.value = '';
            filterItems();
        });
    </script>
</body>
</html>
