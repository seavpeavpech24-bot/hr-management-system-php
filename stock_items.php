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
        // Get item details before deactivating
        $db->query("SELECT * FROM stock_items WHERE id = :id");
        $db->bind(':id', $id);
        $item_data = $db->single();
        
        $db->query("UPDATE stock_items SET is_active = 0 WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        
        // Prepare audit data
        $audit_data = [
            'item_code' => $item_data['item_code'],
            'name' => $item_data['name'],
            'quantity' => $item_data['quantity'],
            'category_id' => $item_data['category_id'],
            'deactivated_at' => date('Y-m-d H:i:s')
        ];
        
        logAudit($db, $current_user['id'], 'Delete', 'Stock', "Deactivated stock item: {$item_data['name']}", $id, $audit_data);
        setFlashMessage('success', 'Stock item deactivated successfully');
    } catch (Exception $e) {
        setFlashMessage('error', 'Failed to deactivate stock item');
    }
    header('Location: stock_items.php');
    exit();
}

// Get all stock items (initial load)
$db->query("SELECT si.*, sc.name as category_name, v.name as vendor_name,
          CASE 
              WHEN si.quantity = 0 THEN 'Out of Stock'
              WHEN si.quantity <= si.min_stock_level THEN 'Low Stock'
              WHEN si.max_stock_level IS NOT NULL AND si.quantity >= si.max_stock_level THEN 'Overstock'
              ELSE 'Normal'
          END as stock_status
          FROM stock_items si
          LEFT JOIN stock_categories sc ON si.category_id = sc.id
          LEFT JOIN vendors v ON si.vendor_id = v.id
          WHERE si.is_active = 1
          ORDER BY si.id DESC
          LIMIT 50");
$items = $db->resultset();

// Get categories for filter
$db->query("SELECT * FROM stock_categories WHERE is_active = 1 ORDER BY name");
$categories = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Items - HR & Inventory System</title>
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

        <main class="container mx-auto p-6">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
                <h2 class="text-2xl font-bold text-gray-800">Stock Items</h2>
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
                    <a href="stock_transaction_form.php" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-exchange-alt mr-1 sm:mr-2"></i><span class="hidden sm:inline">New Transaction</span>
                    </a>
                    <a href="stock_item_form.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Add Item</span>
                    </a>
                </div>
            </div>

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

            <!-- Filters -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <input type="text" id="searchInput" placeholder="Search by name or code..."
                           class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    
                    <select id="categoryFilter" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="statusFilter" class="px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">All Status</option>
                        <option value="out">Out of Stock</option>
                        <option value="low">Low Stock</option>
                    </select>
                </div>
            </div>

            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php foreach ($items as $item): ?>
                <div class="stock-card bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow" 
                     data-name="<?php echo htmlspecialchars($item['name']); ?>"
                     data-code="<?php echo htmlspecialchars($item['item_code']); ?>"
                     data-category="<?php echo $item['category_id'] ?? ''; ?>"
                     data-status="<?php echo strtolower(str_replace(' ', '', $item['stock_status'])); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-800 text-sm truncate"><?php echo htmlspecialchars($item['name']); ?></h3>
                            <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($item['item_code']); ?></p>
                        </div>
                        <?php
                        $status_class = [
                            'Out of Stock' => 'bg-red-100 text-red-800',
                            'Low Stock' => 'bg-orange-100 text-orange-800',
                            'Overstock' => 'bg-purple-100 text-purple-800',
                            'Normal' => 'bg-green-100 text-green-800'
                        ];
                        $class = $status_class[$item['stock_status']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                        <span class="px-2 py-1 text-xs font-medium <?php echo $class; ?> rounded-full whitespace-nowrap ml-2">
                            <?php echo $item['stock_status']; ?>
                        </span>
                    </div>
                    
                    <div class="space-y-2 mb-3">
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Category:</span>
                            <span class="text-gray-800 truncate ml-2"><?php echo htmlspecialchars($item['category_name'] ?? '-'); ?></span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Quantity:</span>
                            <span class="font-medium <?php echo $item['quantity'] <= $item['min_stock_level'] ? 'text-red-600' : 'text-gray-900'; ?>">
                                <?php echo $item['quantity']; ?> / <?php echo $item['min_stock_level']; ?> min
                            </span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Unit Price:</span>
                            <span class="text-gray-800 font-medium">$<?php echo number_format($item['unit_price'] ?? 0, 2); ?></span>
                        </div>
                        <?php if (!empty($item['vendor_name'])): ?>
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-500">Vendor:</span>
                            <span class="text-gray-800 truncate ml-2"><?php echo htmlspecialchars($item['vendor_name']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex gap-2">
                        <a href="stock_details.php?id=<?php echo $item['id']; ?>" 
                           class="flex-1 text-center bg-green-50 hover:bg-green-100 text-green-700 px-3 py-2 rounded-lg text-sm transition-colors">
                            <i class="fas fa-eye mr-1"></i>View
                        </a>
                        <a href="stock_item_form.php?id=<?php echo $item['id']; ?>" 
                           class="flex-1 text-center bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-sm transition-colors">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <?php if ($item['is_active']): ?>
                        <button onclick="confirmDelete(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['name']); ?>')"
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
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Category</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Quantity</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden lg:table-cell">Unit Price</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="stockTableBody" class="bg-white divide-y divide-gray-200">
                            <?php foreach ($items as $item): ?>
                            <tr class="stock-row hover:bg-gray-50"
                                data-name="<?php echo htmlspecialchars($item['name']); ?>"
                                data-code="<?php echo htmlspecialchars($item['item_code']); ?>"
                                data-category="<?php echo $item['category_id'] ?? ''; ?>"
                                data-status="<?php echo strtolower(str_replace(' ', '', $item['stock_status'])); ?>">
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($item['item_code']); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-900">
                                    <?php echo htmlspecialchars($item['name']); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">
                                    <?php echo htmlspecialchars($item['category_name'] ?? '-'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="font-medium <?php echo $item['quantity'] <= $item['min_stock_level'] ? 'text-red-600' : 'text-gray-900'; ?>">
                                        <?php echo $item['quantity']; ?>
                                    </span>
                                    <span class="text-gray-400 text-xs">/ <?php echo $item['min_stock_level']; ?></span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900 hidden lg:table-cell">
                                    $<?php echo number_format($item['unit_price'] ?? 0, 2); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_class = [
                                        'Out of Stock' => 'bg-red-100 text-red-800',
                                        'Low Stock' => 'bg-orange-100 text-orange-800',
                                        'Overstock' => 'bg-purple-100 text-purple-800',
                                        'Normal' => 'bg-green-100 text-green-800'
                                    ];
                                    $class = $status_class[$item['stock_status']] ?? 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="px-2 py-1 text-xs font-medium <?php echo $class; ?> rounded-full">
                                        <?php echo $item['stock_status']; ?>
                                    </span>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                    <div class="flex gap-3">
                                        <a href="stock_details.php?id=<?php echo $item['id']; ?>" 
                                           class="text-green-600 hover:text-green-900" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="stock_item_form.php?id=<?php echo $item['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900" title="Edit Item">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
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
        // AJAX Live Search
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');
        const statusFilter = document.getElementById('statusFilter');
        const tableBody = document.getElementById('stockTableBody');
        
        let searchTimeout;
        
        function performSearch() {
            const search = searchInput.value;
            const category = categoryFilter.value;
            const status = statusFilter.value;
            
            const params = new URLSearchParams({
                search: search,
                category: category,
                status: status
            });
            
            fetch(`ajax/search_stock_items.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        updateTable(data.items);
                    }
                })
                .catch(error => console.error('Search error:', error));
        }
        
        function updateTable(items) {
            if (items.length === 0) {
                tableBody.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No items found</td></tr>';
                return;
            }
            
            const statusClasses = {
                'Out of Stock': 'bg-red-100 text-red-800',
                'Low Stock': 'bg-orange-100 text-orange-800',
                'Overstock': 'bg-purple-100 text-purple-800',
                'Normal': 'bg-green-100 text-green-800'
            };
            
            tableBody.innerHTML = items.map(item => `
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${item.item_code}</td>
                    <td class="px-6 py-4 text-sm text-gray-900">${item.name}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.category_name || '-'}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <span class="font-medium ${item.quantity <= item.min_stock_level ? 'text-red-600' : 'text-gray-900'}">
                            ${item.quantity}
                        </span>
                        <span class="text-gray-400 text-xs">/ ${item.min_stock_level} min</span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">$${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 py-1 text-xs font-medium ${statusClasses[item.stock_status] || 'bg-gray-100 text-gray-800'} rounded-full">
                            ${item.stock_status}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                        <a href="stock_item_form.php?id=${item.id}" class="text-blue-600 hover:text-blue-900 mr-3">
                            <i class="fas fa-edit"></i>
                        </a>
                        ${item.is_active ? `<button onclick="confirmDelete(${item.id}, '${item.name}')" class="text-red-600 hover:text-red-900">
                            <i class="fas fa-trash"></i>
                        </button>` : ''}
                    </td>
                </tr>
            `).join('');
        }
        
        // Search as you type with debounce
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(performSearch, 500);
        });
        
        // Instant filter on dropdown change
        categoryFilter.addEventListener('change', performSearch);
        statusFilter.addEventListener('change', performSearch);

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
                localStorage.setItem('stockViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('stockViewPreference', 'list');
            }
        }

        // Initialize view based on screen size and saved preference
        function initializeView() {
            const savedView = localStorage.getItem('stockViewPreference');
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

        // Client-side filtering
        function filterItems() {
            const searchTerm = searchInput.value.toLowerCase();
            const categoryId = categoryFilter.value;
            const statusValue = statusFilter.value;
            
            // Filter cards
            const cards = document.querySelectorAll('.stock-card');
            let visibleCards = 0;
            
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const code = card.dataset.code.toLowerCase();
                const category = card.dataset.category;
                const status = card.dataset.status;
                
                const matchesSearch = !searchTerm || name.includes(searchTerm) || code.includes(searchTerm);
                const matchesCategory = !categoryId || category === categoryId;
                const matchesStatus = !statusValue || 
                    (statusValue === 'out' && status === 'outofstock') ||
                    (statusValue === 'low' && status === 'lowstock');
                
                if (matchesSearch && matchesCategory && matchesStatus) {
                    card.classList.remove('hidden');
                    visibleCards++;
                } else {
                    card.classList.add('hidden');
                }
            });
            
            // Filter table rows
            const rows = document.querySelectorAll('.stock-row');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const name = row.dataset.name.toLowerCase();
                const code = row.dataset.code.toLowerCase();
                const category = row.dataset.category;
                const status = row.dataset.status;
                
                const matchesSearch = !searchTerm || name.includes(searchTerm) || code.includes(searchTerm);
                const matchesCategory = !categoryId || category === categoryId;
                const matchesStatus = !statusValue || 
                    (statusValue === 'out' && status === 'outofstock') ||
                    (statusValue === 'low' && status === 'lowstock');
                
                if (matchesSearch && matchesCategory && matchesStatus) {
                    row.classList.remove('hidden');
                    visibleRows++;
                } else {
                    row.classList.add('hidden');
                }
            });
            
            // Show "no results" message if needed
            updateNoResultsMessage(visibleCards, visibleRows);
        }

        function updateNoResultsMessage(visibleCards, visibleRows) {
            // Remove existing messages
            document.querySelectorAll('.no-results-message').forEach(el => el.remove());
            
            const cardsView = document.getElementById('cardsView');
            const listView = document.getElementById('listView');
            
            if (visibleCards === 0 && !cardsView.classList.contains('hidden')) {
                const message = document.createElement('div');
                message.className = 'no-results-message col-span-full text-center py-12 text-gray-500';
                message.innerHTML = '<i class="fas fa-inbox text-4xl mb-3 block"></i><p>No items found</p>';
                cardsView.appendChild(message);
            }
            
            if (visibleRows === 0 && !listView.classList.contains('hidden')) {
                const tbody = document.getElementById('stockTableBody');
                const message = document.createElement('tr');
                message.className = 'no-results-message';
                message.innerHTML = '<td colspan="7" class="px-6 py-12 text-center text-gray-500"><i class="fas fa-inbox text-4xl mb-3 block"></i><p>No items found</p></td>';
                tbody.appendChild(message);
            }
        }

        // Event listeners for filtering
        searchInput.addEventListener('input', filterItems);
        categoryFilter.addEventListener('change', filterItems);
        statusFilter.addEventListener('change', filterItems);

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', initializeView);
        
        // Confirm delete function
        function confirmDelete(id, name) {
            showConfirmModal(
                'Deactivate Stock Item',
                `Are you sure you want to deactivate "${name}"? This action can be reversed later.`,
                function() {
                    window.location.href = '?delete=' + id;
                },
                'Deactivate',
                'bg-red-600 hover:bg-red-700'
            );
        }
        
        // Re-initialize on window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('stockViewPreference');
                
                // On mobile, always show cards unless user explicitly changed it
                if (isMobile && !currentView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>
