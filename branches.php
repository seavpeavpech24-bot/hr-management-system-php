<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $db->query("UPDATE branches SET is_active = 0 WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        
        logAudit($db, $current_user['id'], 'Delete', 'Department', "Deactivated branch ID: $id", $id);
        setFlashMessage('success', 'Branch deactivated successfully');
    } catch (Exception $e) {
        setFlashMessage('error', 'Failed to deactivate branch: ' . $e->getMessage());
    }
    header('Location: branches.php');
    exit();
}

// Get all active branches with employee count
$db->query("SELECT b.*, 
           COUNT(e.id) as employee_count
           FROM branches b
           LEFT JOIN employees e ON b.id = e.branch_id AND e.status = 'Active'
           WHERE b.is_active = 1
           GROUP BY b.id
           ORDER BY b.name ASC");
$branches = $db->resultset();

// Get statistics
$db->query("SELECT 
    COUNT(DISTINCT b.id) as total_branches,
    SUM(CASE WHEN b.is_active = 1 THEN 1 ELSE 0 END) as active_branches,
    SUM(CASE WHEN b.is_active = 0 THEN 1 ELSE 0 END) as inactive_branches,
    COUNT(DISTINCT CASE WHEN b.is_active = 1 THEN e.id END) as total_employees
FROM branches b
LEFT JOIN employees e ON b.id = e.branch_id AND e.status = 'Active'");
$stats = $db->single();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Branches - HR & Inventory System</title>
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
            <?php include 'includes/toast_modal.php'; ?>
            
            <?php if (hasFlashMessage('success')): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast('Success', '<?php echo addslashes(getFlashMessage('success')); ?>', 'success');
                });
            </script>
            <?php endif; ?>
            
            <?php if (hasFlashMessage('error')): ?>
            <script>
                document.addEventListener('DOMContentLoaded', function() {
                    showToast('Error', '<?php echo addslashes(getFlashMessage('error')); ?>', 'error');
                });
            </script>
            <?php endif; ?>

            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-2xl font-bold text-gray-800">
                    <i class="fas fa-building mr-2"></i>Branches / Locations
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
                    <a href="branch_form.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Add Branch</span>
                    </a>
                </div>
            </div>

            <!-- Statistics -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 mb-6">
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Total Branches</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total_branches']; ?></p>
                        </div>
                        <div class="bg-blue-100 p-2 rounded-full">
                            <i class="fas fa-building text-blue-600"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Active</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['active_branches']; ?></p>
                        </div>
                        <div class="bg-green-100 p-2 rounded-full">
                            <i class="fas fa-check-circle text-green-600"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Total Employees</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['total_employees']; ?></p>
                        </div>
                        <div class="bg-purple-100 p-2 rounded-full">
                            <i class="fas fa-users text-purple-600"></i>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-3 sm:p-4 rounded-lg shadow">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-xs sm:text-sm text-gray-600">Inactive</p>
                            <p class="text-xl sm:text-2xl font-bold text-gray-800"><?php echo $stats['inactive_branches']; ?></p>
                        </div>
                        <div class="bg-gray-100 p-2 rounded-full">
                            <i class="fas fa-times-circle text-gray-600"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Search Filter -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <input type="text" id="searchInput" placeholder="Search by name, code, city, or country..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php foreach ($branches as $branch): ?>
                <div class="branch-card bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow" 
                     data-name="<?php echo htmlspecialchars($branch['name']); ?>"
                     data-code="<?php echo htmlspecialchars($branch['code'] ?? ''); ?>"
                     data-city="<?php echo htmlspecialchars($branch['city'] ?? ''); ?>"
                     data-country="<?php echo htmlspecialchars($branch['country'] ?? ''); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-800 text-lg truncate"><?php echo htmlspecialchars($branch['name']); ?></h3>
                            <?php if (!empty($branch['code'])): ?>
                            <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($branch['code']); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full whitespace-nowrap ml-2">
                            <i class="fas fa-check-circle mr-1"></i>Active
                        </span>
                    </div>
                    
                    <div class="space-y-2 mb-3">
                        <!-- Employee Count -->
                        <div class="flex items-center text-sm bg-blue-50 rounded-lg p-2">
                            <i class="fas fa-users text-blue-600 w-5"></i>
                            <span class="text-blue-900 font-semibold ml-2">
                                <?php echo $branch['employee_count']; ?> 
                                <?php echo $branch['employee_count'] == 1 ? 'Employee' : 'Employees'; ?>
                            </span>
                        </div>
                        
                        <?php if (!empty($branch['address'])): ?>
                        <div class="flex items-start text-sm">
                            <i class="fas fa-map-marker-alt text-gray-400 w-5 mt-0.5"></i>
                            <span class="text-gray-700 text-xs ml-2"><?php echo htmlspecialchars($branch['address']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($branch['city']) || !empty($branch['state'])): ?>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-city text-gray-400 w-5"></i>
                            <span class="text-gray-700 ml-2">
                                <?php echo htmlspecialchars($branch['city'] ?? ''); ?>
                                <?php if ($branch['state']): ?>, <?php echo htmlspecialchars($branch['state']); ?><?php endif; ?>
                                <?php if ($branch['postal_code']): ?> <?php echo htmlspecialchars($branch['postal_code']); ?><?php endif; ?>
                            </span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($branch['country'])): ?>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-globe text-gray-400 w-5"></i>
                            <span class="text-gray-700 ml-2"><?php echo htmlspecialchars($branch['country']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($branch['phone'])): ?>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-phone text-gray-400 w-5"></i>
                            <a href="tel:<?php echo htmlspecialchars($branch['phone']); ?>" 
                               class="text-blue-600 hover:text-blue-800 ml-2">
                                <?php echo htmlspecialchars($branch['phone']); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($branch['email'])): ?>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-envelope text-gray-400 w-5"></i>
                            <a href="mailto:<?php echo htmlspecialchars($branch['email']); ?>" 
                               class="text-blue-600 hover:text-blue-800 truncate ml-2">
                                <?php echo htmlspecialchars($branch['email']); ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex gap-2 pt-3 border-t">
                        <a href="branch_form.php?id=<?php echo $branch['id']; ?>" 
                           class="flex-1 text-center bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-sm transition-colors">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <?php if ($branch['is_active']): ?>
                        <button onclick="confirmDelete(<?php echo $branch['id']; ?>, '<?php echo htmlspecialchars($branch['name']); ?>')"
                           class="flex-1 text-center bg-red-50 hover:bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm transition-colors">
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
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Code</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Employees</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">City</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Country</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden xl:table-cell">Contact</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($branches as $branch): ?>
                            <tr class="branch-row hover:bg-gray-50"
                                data-name="<?php echo htmlspecialchars($branch['name']); ?>"
                                data-code="<?php echo htmlspecialchars($branch['code'] ?? ''); ?>"
                                data-city="<?php echo htmlspecialchars($branch['city'] ?? ''); ?>"
                                data-country="<?php echo htmlspecialchars($branch['country'] ?? ''); ?>">
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($branch['code'] ?? '-'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-900">
                                    <?php echo htmlspecialchars($branch['name']); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        <i class="fas fa-users mr-1"></i>
                                        <?php echo $branch['employee_count']; ?>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                                    <?php echo htmlspecialchars($branch['city'] ?? '-'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">
                                    <?php echo htmlspecialchars($branch['country'] ?? '-'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-500 hidden xl:table-cell">
                                    <?php if ($branch['phone']): ?>
                                        <div><?php echo htmlspecialchars($branch['phone']); ?></div>
                                    <?php endif; ?>
                                    <?php if ($branch['email']): ?>
                                        <div class="text-xs"><?php echo htmlspecialchars($branch['email']); ?></div>
                                    <?php endif; ?>
                                    <?php if (!$branch['phone'] && !$branch['email']): ?>-<?php endif; ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">
                                        <i class="fas fa-check-circle mr-1"></i>Active
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="branch_form.php?id=<?php echo $branch['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($branch['is_active']): ?>
                                    <button onclick="confirmDelete(<?php echo $branch['id']; ?>, '<?php echo htmlspecialchars($branch['name']); ?>')"
                                       class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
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
        const searchInput = document.getElementById('searchInput');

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
                localStorage.setItem('branchViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('branchViewPreference', 'list');
            }
        }

        // Initialize view
        function initializeView() {
            const savedView = localStorage.getItem('branchViewPreference');
            const isMobile = window.innerWidth < 640;
            
            if (isMobile) {
                switchView('cards');
            } else if (savedView) {
                switchView(savedView);
            } else {
                switchView('cards');
            }
        }

        // Client-side filtering
        function filterBranches() {
            const searchTerm = searchInput.value.toLowerCase();
            
            // Filter cards
            const cards = document.querySelectorAll('.branch-card');
            let visibleCards = 0;
            
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const code = card.dataset.code.toLowerCase();
                const city = card.dataset.city.toLowerCase();
                const country = card.dataset.country.toLowerCase();
                
                const matchesSearch = !searchTerm || 
                    name.includes(searchTerm) || 
                    code.includes(searchTerm) || 
                    city.includes(searchTerm) || 
                    country.includes(searchTerm);
                
                if (matchesSearch) {
                    card.classList.remove('hidden');
                    visibleCards++;
                } else {
                    card.classList.add('hidden');
                }
            });
            
            // Filter table rows
            const rows = document.querySelectorAll('.branch-row');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const name = row.dataset.name.toLowerCase();
                const code = row.dataset.code.toLowerCase();
                const city = row.dataset.city.toLowerCase();
                const country = row.dataset.country.toLowerCase();
                
                const matchesSearch = !searchTerm || 
                    name.includes(searchTerm) || 
                    code.includes(searchTerm) || 
                    city.includes(searchTerm) || 
                    country.includes(searchTerm);
                
                if (matchesSearch) {
                    row.classList.remove('hidden');
                    visibleRows++;
                } else {
                    row.classList.add('hidden');
                }
            });
        }

        searchInput.addEventListener('input', filterBranches);

        document.addEventListener('DOMContentLoaded', initializeView);

        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('branchViewPreference');
                
                if (isMobile && !currentView) {
                    switchView('cards');
                }
            }, 250);
        });
        
        // Confirm delete function
        function confirmDelete(id, name) {
            showConfirmModal(
                'Deactivate Branch',
                `Are you sure you want to deactivate "${name}"? This action can be reversed later.`,
                function() {
                    window.location.href = '?delete=' + id;
                },
                'Deactivate',
                'bg-red-600 hover:bg-red-700'
            );
        }
    </script>
</body>
</html>
