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
        $db->query("UPDATE stock_categories SET is_active = 0 WHERE id = :id");
        $db->bind(':id', $id);
        $db->execute();
        
        logAudit($db, $current_user['id'], 'Delete', 'Stock Category', "Deactivated stock category ID: $id", $id);
        setFlashMessage('success', 'Stock category deactivated successfully');
    } catch (Exception $e) {
        setFlashMessage('error', 'Failed to deactivate category: ' . $e->getMessage());
    }
    header('Location: stock_categories.php');
    exit();
}

// Get all active categories
$db->query("SELECT * FROM stock_categories WHERE is_active = 1 ORDER BY name ASC");
$categories = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Categories - HR & Inventory System</title>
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
                <h2 class="text-2xl font-bold text-gray-800">Stock Categories</h2>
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
                    <a href="stock_category_form.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm">
                        <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Add Category</span>
                    </a>
                </div>
            </div>

            <?php if (hasFlashMessage('success')): ?>
            <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <?php echo getFlashMessage('success'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <!-- Search Filter -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <input type="text" id="searchInput" placeholder="Search by name or code..."
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <!-- Card View (Default on Mobile) -->
            <div id="cardsView" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                <?php foreach ($categories as $category): ?>
                <div class="category-card bg-white shadow-md rounded-xl p-4 hover:shadow-lg transition-shadow" 
                     data-name="<?php echo htmlspecialchars($category['name']); ?>"
                     data-code="<?php echo htmlspecialchars($category['code'] ?? ''); ?>">
                    <div class="flex justify-between items-start mb-3">
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-gray-800 text-lg truncate"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <?php if (!empty($category['code'])): ?>
                            <p class="text-xs text-gray-500 font-mono"><?php echo htmlspecialchars($category['code']); ?></p>
                            <?php endif; ?>
                        </div>
                        <?php echo $category['is_active'] ? 
                            '<span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full whitespace-nowrap ml-2">Active</span>' : 
                            '<span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full whitespace-nowrap ml-2">Inactive</span>'; ?>
                    </div>
                    
                    <?php if (!empty($category['description'])): ?>
                    <div class="mb-4">
                        <p class="text-sm text-gray-600 line-clamp-3">
                            <?php echo htmlspecialchars($category['description']); ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <div class="flex gap-2 pt-3 border-t">
                        <a href="stock_category_form.php?id=<?php echo $category['id']; ?>" 
                           class="flex-1 text-center bg-blue-50 hover:bg-blue-100 text-blue-700 px-3 py-2 rounded-lg text-sm transition-colors">
                            <i class="fas fa-edit mr-1"></i>Edit
                        </a>
                        <?php if ($category['is_active']): ?>
                        <a href="?delete=<?php echo $category['id']; ?>" 
                           onclick="return confirm('Deactivate this category?')"
                           class="flex-1 text-center bg-red-50 hover:bg-red-100 text-red-700 px-3 py-2 rounded-lg text-sm transition-colors">
                            <i class="fas fa-trash mr-1"></i>Delete
                        </a>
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
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Description</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-4 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($categories as $category): ?>
                            <tr class="category-row hover:bg-gray-50"
                                data-name="<?php echo htmlspecialchars($category['name']); ?>"
                                data-code="<?php echo htmlspecialchars($category['code'] ?? ''); ?>">
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($category['code'] ?? '-'); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 text-sm text-gray-500 hidden md:table-cell">
                                    <?php echo htmlspecialchars(substr($category['description'] ?? '', 0, 50)); ?>
                                    <?php echo strlen($category['description'] ?? '') > 50 ? '...' : ''; ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap">
                                    <?php echo $category['is_active'] ? 
                                        '<span class="px-2 py-1 text-xs font-medium bg-green-100 text-green-800 rounded-full">Active</span>' : 
                                        '<span class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-800 rounded-full">Inactive</span>'; ?>
                                </td>
                                <td class="px-4 sm:px-6 py-4 whitespace-nowrap text-sm">
                                    <a href="stock_category_form.php?id=<?php echo $category['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-900 mr-3">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($category['is_active']): ?>
                                    <a href="?delete=<?php echo $category['id']; ?>" 
                                       onclick="return confirm('Deactivate this category?')"
                                       class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </a>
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
                localStorage.setItem('categoryViewPreference', 'cards');
            } else {
                cardsView.classList.add('hidden');
                listView.classList.remove('hidden');
                listBtn.classList.add('bg-white', 'shadow');
                cardsBtn.classList.remove('bg-white', 'shadow');
                localStorage.setItem('categoryViewPreference', 'list');
            }
        }

        // Initialize view based on screen size and saved preference
        function initializeView() {
            const savedView = localStorage.getItem('categoryViewPreference');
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
        function filterCategories() {
            const searchTerm = searchInput.value.toLowerCase();
            
            // Filter cards
            const cards = document.querySelectorAll('.category-card');
            let visibleCards = 0;
            
            cards.forEach(card => {
                const name = card.dataset.name.toLowerCase();
                const code = card.dataset.code.toLowerCase();
                
                const matchesSearch = !searchTerm || name.includes(searchTerm) || code.includes(searchTerm);
                
                if (matchesSearch) {
                    card.classList.remove('hidden');
                    visibleCards++;
                } else {
                    card.classList.add('hidden');
                }
            });
            
            // Filter table rows
            const rows = document.querySelectorAll('.category-row');
            let visibleRows = 0;
            
            rows.forEach(row => {
                const name = row.dataset.name.toLowerCase();
                const code = row.dataset.code.toLowerCase();
                
                const matchesSearch = !searchTerm || name.includes(searchTerm) || code.includes(searchTerm);
                
                if (matchesSearch) {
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
                message.innerHTML = '<i class="fas fa-inbox text-4xl mb-3 block"></i><p>No categories found</p>';
                cardsView.appendChild(message);
            }
            
            if (visibleRows === 0 && !listView.classList.contains('hidden')) {
                const tbody = listView.querySelector('tbody');
                const message = document.createElement('tr');
                message.className = 'no-results-message';
                message.innerHTML = '<td colspan="5" class="px-6 py-12 text-center text-gray-500"><i class="fas fa-inbox text-4xl mb-3 block"></i><p>No categories found</p></td>';
                tbody.appendChild(message);
            }
        }

        // Event listener for filtering
        searchInput.addEventListener('input', filterCategories);

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', initializeView);
        
        // Re-initialize on window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(function() {
                const isMobile = window.innerWidth < 640;
                const currentView = localStorage.getItem('categoryViewPreference');
                
                // On mobile, always show cards unless user explicitly changed it
                if (isMobile && !currentView) {
                    switchView('cards');
                }
            }, 250);
        });
    </script>
</body>
</html>
