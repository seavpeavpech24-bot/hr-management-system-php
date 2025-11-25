<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Only root users can view activity logs
if ($current_user['role'] !== 'root') {
    header('Location: dashboard.php');
    exit();
}

// Get all activity logs
$query = "SELECT al.*, 
                 u.username
          FROM activity_logs al
          LEFT JOIN users u ON al.user_id = u.id
          ORDER BY al.created_at DESC
          LIMIT 1000";

$db->query($query);
$logs = $db->resultset();

// Get statistics
$db->query("SELECT 
                COUNT(*) as total,
                COUNT(DISTINCT user_id) as unique_users,
                COUNT(DISTINCT DATE(created_at)) as active_days
            FROM activity_logs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Logs - HR Management System</title>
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
            <!-- Page Header -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-gray-800 mb-1">Activity Logs</h1>
                    <p class="text-sm text-gray-600">Monitor all system activities and user actions</p>
                </div>
                <div class="flex bg-gray-200 rounded-lg p-1">
                    <button onclick="switchView('list')" id="listViewBtn" class="px-3 py-1 rounded text-sm transition-all">
                        <i class="fas fa-list mr-1"></i><span class="hidden sm:inline">List</span>
                    </button>
                    <button onclick="switchView('cards')" id="cardsViewBtn" class="px-3 py-1 rounded text-sm transition-all bg-white shadow">
                        <i class="fas fa-th-large mr-1"></i><span class="hidden sm:inline">Cards</span>
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 mb-6">
                <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Total (30 days)</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo number_format($stats['total']); ?></p>
                        </div>
                        <div class="bg-blue-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-history text-blue-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Active Users</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['unique_users']; ?></p>
                        </div>
                        <div class="bg-green-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-users text-green-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white rounded-lg shadow p-3 sm:p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Active Days</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['active_days']; ?></p>
                        </div>
                        <div class="bg-purple-100 p-2 sm:p-3 rounded-full">
                            <i class="fas fa-calendar-check text-purple-600 text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="bg-white rounded-lg shadow-md p-4 mb-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <div class="relative">
                            <input type="text" id="searchInput" 
                                   placeholder="Search..." 
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 pr-10 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                            <i class="fas fa-search absolute right-3 top-3 text-gray-400"></i>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Action</label>
                        <select id="actionFilter" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                            <option value="">All Actions</option>
                            <option value="Create">Create</option>
                            <option value="Update">Update</option>
                            <option value="Delete">Delete</option>
                            <option value="Login">Login</option>
                            <option value="Logout">Logout</option>
                            <option value="Assign">Assign</option>
                            <option value="Return">Return</option>
                            <option value="Generate">Generate</option>
                            <option value="Export">Export</option>
                            <option value="View">View</option>
                            <option value="Approve">Approve</option>
                            <option value="Reject">Reject</option>
                            <option value="Transfer">Transfer</option>
                            <option value="Restore">Restore</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Entity Type</label>
                        <select id="entityFilter" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-400 focus:outline-none">
                            <option value="">All Types</option>
                            <option value="Employee">Employee</option>
                            <option value="Asset">Asset</option>
                            <option value="Assignment">Assignment</option>
                            <option value="User">User</option>
                            <option value="System">System</option>
                            <option value="Report">Report</option>
                            <option value="Resignation">Resignation</option>
                            <option value="Movement">Movement</option>
                            <option value="Department">Department</option>
                            <option value="Position">Position</option>
                            <option value="Stock">Stock</option>
                            <option value="Vendor">Vendor</option>
                            <option value="Attendance">Attendance</option>
                            <option value="Leave">Leave</option>
                            <option value="Document">Document</option>
                            <option value="Maintenance">Maintenance</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php foreach ($logs as $log): 
                    $actionColors = [
                        'Create' => 'bg-green-100 text-green-800',
                        'Update' => 'bg-blue-100 text-blue-800',
                        'Delete' => 'bg-red-100 text-red-800',
                        'View' => 'bg-gray-100 text-gray-800',
                        'Login' => 'bg-purple-100 text-purple-800',
                        'Logout' => 'bg-yellow-100 text-yellow-800',
                        'Assign' => 'bg-indigo-100 text-indigo-800',
                        'Return' => 'bg-teal-100 text-teal-800',
                        'Generate' => 'bg-cyan-100 text-cyan-800',
                        'Export' => 'bg-orange-100 text-orange-800',
                        'Approve' => 'bg-green-100 text-green-800',
                        'Reject' => 'bg-red-100 text-red-800',
                        'Transfer' => 'bg-blue-100 text-blue-800',
                        'Restore' => 'bg-purple-100 text-purple-800'
                    ];
                    $actionColor = $actionColors[$log['action']] ?? 'bg-gray-100 text-gray-800';
                ?>
                <div class="log-card bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow"
                     data-user="<?php echo htmlspecialchars($log['username'] ?? ''); ?>"
                     data-action="<?php echo htmlspecialchars($log['action']); ?>"
                     data-entity="<?php echo htmlspecialchars($log['entity_type']); ?>"
                     data-description="<?php echo htmlspecialchars($log['description']); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1 min-w-0">
                            <div class="text-xs text-gray-500"><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></div>
                            <div class="text-sm font-semibold text-gray-900 truncate"><?php echo htmlspecialchars($log['username'] ?? 'System'); ?></div>
                        </div>
                        <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $actionColor; ?> whitespace-nowrap ml-2">
                            <?php echo $log['action']; ?>
                        </span>
                    </div>
                    
                    <div class="space-y-2 mb-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Entity:</span>
                            <span class="text-gray-800 font-medium">
                                <?php echo htmlspecialchars($log['entity_type']); ?>
                                <?php if ($log['entity_id']): ?>
                                    <span class="text-gray-500">#<?php echo $log['entity_id']; ?></span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="text-sm">
                            <span class="text-gray-500">Description:</span>
                            <p class="text-gray-800 mt-1 text-xs"><?php echo htmlspecialchars($log['description']); ?></p>
                        </div>
                        <?php if ($log['ip_address']): ?>
                        <div class="flex justify-between text-xs">
                            <span class="text-gray-500">IP:</span>
                            <span class="text-gray-600 font-mono"><?php echo htmlspecialchars($log['ip_address']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- List View (Table) -->
            <div id="listView" class="bg-white rounded-lg shadow-md overflow-hidden hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Time</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">User</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Entity</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">IP</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($logs as $log): 
                                $actionColors = [
                                    'Create' => 'bg-green-100 text-green-800',
                                    'Update' => 'bg-blue-100 text-blue-800',
                                    'Delete' => 'bg-red-100 text-red-800',
                                    'View' => 'bg-gray-100 text-gray-800',
                                    'Login' => 'bg-purple-100 text-purple-800',
                                    'Logout' => 'bg-yellow-100 text-yellow-800',
                                    'Assign' => 'bg-indigo-100 text-indigo-800',
                                    'Return' => 'bg-teal-100 text-teal-800',
                                    'Generate' => 'bg-cyan-100 text-cyan-800',
                                    'Export' => 'bg-orange-100 text-orange-800',
                                    'Approve' => 'bg-green-100 text-green-800',
                                    'Reject' => 'bg-red-100 text-red-800',
                                    'Transfer' => 'bg-blue-100 text-blue-800',
                                    'Restore' => 'bg-purple-100 text-purple-800'
                                ];
                                $actionColor = $actionColors[$log['action']] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <tr class="log-row hover:bg-gray-50"
                                data-user="<?php echo htmlspecialchars($log['username'] ?? ''); ?>"
                                data-action="<?php echo htmlspecialchars($log['action']); ?>"
                                data-entity="<?php echo htmlspecialchars($log['entity_type']); ?>"
                                data-description="<?php echo htmlspecialchars($log['description']); ?>">
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div><?php echo date('M d, Y', strtotime($log['created_at'])); ?></div>
                                    <div class="text-xs text-gray-500"><?php echo date('H:i:s', strtotime($log['created_at'])); ?></div>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($log['username'] ?? 'System'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $actionColor; ?>">
                                        <?php echo $log['action']; ?>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden md:table-cell">
                                    <?php echo htmlspecialchars($log['entity_type']); ?>
                                    <?php if ($log['entity_id']): ?>
                                        <span class="text-gray-500 text-xs">#<?php echo $log['entity_id']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-900 max-w-md truncate">
                                    <?php echo htmlspecialchars($log['description']); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-xs text-gray-500 font-mono hidden lg:table-cell">
                                    <?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Client-side filtering
        const searchInput = document.getElementById('searchInput');
        const actionFilter = document.getElementById('actionFilter');
        const entityFilter = document.getElementById('entityFilter');

        function filterLogs() {
            const searchTerm = searchInput.value.toLowerCase();
            const actionValue = actionFilter.value;
            const entityValue = entityFilter.value;
            
            // Filter cards
            const cards = document.querySelectorAll('.log-card');
            let visibleCards = 0;
            
            cards.forEach(card => {
                const user = card.dataset.user.toLowerCase();
                const action = card.dataset.action;
                const entity = card.dataset.entity;
                const description = card.dataset.description.toLowerCase();

                const matchesSearch = searchTerm === '' || 
                                     user.includes(searchTerm) || 
                                     description.includes(searchTerm);
                const matchesAction = actionValue === '' || action === actionValue;
                const matchesEntity = entityValue === '' || entity === entityValue;

                if (matchesSearch && matchesAction && matchesEntity) {
                    card.classList.remove('hidden');
                    visibleCards++;
                } else {
                    card.classList.add('hidden');
                }
            });
            
            // Filter table rows
            const rows = document.querySelectorAll('.log-row');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const user = row.dataset.user.toLowerCase();
                const action = row.dataset.action;
                const entity = row.dataset.entity;
                const description = row.dataset.description.toLowerCase();

                const matchesSearch = searchTerm === '' || 
                                     user.includes(searchTerm) || 
                                     description.includes(searchTerm);
                const matchesAction = actionValue === '' || action === actionValue;
                const matchesEntity = entityValue === '' || entity === entityValue;

                if (matchesSearch && matchesAction && matchesEntity) {
                    row.classList.remove('hidden');
                    visibleRows++;
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        searchInput.addEventListener('input', filterLogs);
        actionFilter.addEventListener('change', filterLogs);
        entityFilter.addEventListener('change', filterLogs);

        // View Switching
        function switchView(view) {
            const cardsView = document.getElementById('cardsView');
            const listView = document.getElementById('listView');
            const cardsBtn = document.getElementById('cardsViewBtn');
            const listBtn = document.getElementById('listViewBtn');
            
            if (view === 'cards') {
                cardsView.classList.remove('hidden');
                listView.classList.add('hidden');
                cardsBtn.classList.add('bg-white', 'shadow');
                listBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('activityLogViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('activityLogViewPreference', 'list');
            }
        }

        // Initialize view based on screen size and saved preference
        function initializeView() {
            const savedView = localStorage.getItem('activityLogViewPreference');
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
        document.addEventListener('DOMContentLoaded', initializeView);

        // Re-initialize on window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('activityLogViewPreference');
                
                // On mobile, always show cards unless user explicitly changed it
                if (isMobile && !currentView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>
