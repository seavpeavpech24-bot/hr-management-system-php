<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_stock':
                $name = sanitize($_POST['name']);
                $category = sanitize($_POST['category']);
                $quantity = (int)$_POST['quantity'];
                $unit_price = (float)$_POST['unit_price'];
                $vendor = sanitize($_POST['vendor']);
                
                $validation_errors = validateRequired(['name' => $name, 'category' => $category]);
                if (!empty($validation_errors)) {
                    setFlashMessage('error', implode(', ', $validation_errors));
                    break;
                }
                
                try {
                    $db->query("INSERT INTO stock_items (name, category, quantity, unit_price, vendor) VALUES (:name, :category, :quantity, :unit_price, :vendor)");
                    $db->bind(':name', $name);
                    $db->bind(':category', $category);
                    $db->bind(':quantity', $quantity);
                    $db->bind(':unit_price', $unit_price);
                    $db->bind(':vendor', $vendor);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'CREATE', 'STOCK', "Added stock item: $name");
                    setFlashMessage('success', 'Stock item added successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error adding stock item: ' . $e->getMessage());
                }
                break;
                
            case 'edit_stock':
                $stock_id = (int)$_POST['stock_id'];
                $name = sanitize($_POST['name']);
                $category = sanitize($_POST['category']);
                $quantity = (int)$_POST['quantity'];
                $unit_price = (float)$_POST['unit_price'];
                $vendor = sanitize($_POST['vendor']);
                
                $validation_errors = validateRequired(['name' => $name, 'category' => $category]);
                if (!empty($validation_errors)) {
                    setFlashMessage('error', implode(', ', $validation_errors));
                    break;
                }
                
                try {
                    $db->query("UPDATE stock_items SET name = :name, category = :category, quantity = :quantity, unit_price = :unit_price, vendor = :vendor WHERE id = :id");
                    $db->bind(':name', $name);
                    $db->bind(':category', $category);
                    $db->bind(':quantity', $quantity);
                    $db->bind(':unit_price', $unit_price);
                    $db->bind(':vendor', $vendor);
                    $db->bind(':id', $stock_id);
                    $db->execute();
                    
                    logAudit($db, $current_user['id'], 'UPDATE', 'STOCK', "Updated stock item: $name (ID: $stock_id)");
                    setFlashMessage('success', 'Stock item updated successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error updating stock item: ' . $e->getMessage());
                }
                break;
                
            case 'adjust_stock':
                $stock_id = (int)$_POST['stock_id'];
                $adjustment = (int)$_POST['adjustment'];
                $reason = sanitize($_POST['reason']);
                
                if ($adjustment == 0) {
                    setFlashMessage('error', 'Adjustment amount cannot be zero');
                    break;
                }
                
                try {
                    // Get current stock
                    $db->query("SELECT name, quantity FROM stock_items WHERE id = :id");
                    $db->bind(':id', $stock_id);
                    $stock = $db->single();
                    
                    if (!$stock) {
                        setFlashMessage('error', 'Stock item not found');
                        break;
                    }
                    
                    $new_quantity = $stock['quantity'] + $adjustment;
                    if ($new_quantity < 0) {
                        setFlashMessage('error', 'Insufficient stock for this adjustment');
                        break;
                    }
                    
                    // Update stock quantity
                    $db->query("UPDATE stock_items SET quantity = :quantity WHERE id = :id");
                    $db->bind(':quantity', $new_quantity);
                    $db->bind(':id', $stock_id);
                    $db->execute();
                    
                    $adjustment_type = $adjustment > 0 ? 'increased' : 'decreased';
                    logAudit($db, $current_user['id'], 'UPDATE', 'STOCK', "Stock {$adjustment_type} for {$stock['name']}: {$adjustment} units. Reason: $reason");
                    setFlashMessage('success', 'Stock adjusted successfully!');
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error adjusting stock: ' . $e->getMessage());
                }
                break;
                
            case 'delete_stock':
                $stock_id = (int)$_POST['stock_id'];
                
                try {
                    $db->query("SELECT name FROM stock_items WHERE id = :id");
                    $db->bind(':id', $stock_id);
                    $stock = $db->single();
                    
                    if ($stock) {
                        $db->query("DELETE FROM stock_items WHERE id = :id");
                        $db->bind(':id', $stock_id);
                        $db->execute();
                        
                        logAudit($db, $current_user['id'], 'DELETE', 'STOCK', "Deleted stock item: {$stock['name']}");
                        setFlashMessage('success', 'Stock item deleted successfully!');
                    }
                } catch (Exception $e) {
                    setFlashMessage('error', 'Error deleting stock item: ' . $e->getMessage());
                }
                break;
        }
        
        header('Location: stock.php');
        exit();
    }
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Search and filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? sanitize($_GET['category']) : '';

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(name LIKE :search OR vendor LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($category_filter)) {
    $where_conditions[] = "category = :category";
    $params[':category'] = $category_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$db->query("SELECT COUNT(*) as count FROM stock_items $where_clause");
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$total_records = $db->single()['count'];
$pagination = paginate($total_records, $records_per_page, $page);

// Get stock items
$db->query("SELECT * FROM stock_items $where_clause ORDER BY name LIMIT :limit OFFSET :offset");
foreach ($params as $key => $value) {
    $db->bind($key, $value);
}
$db->bind(':limit', $records_per_page, PDO::PARAM_INT);
$db->bind(':offset', $offset, PDO::PARAM_INT);
$stock_items = $db->resultset();

// Get categories for filter
$db->query("SELECT DISTINCT category FROM stock_items WHERE category IS NOT NULL ORDER BY category");
$categories = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Management - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <!-- Page Content -->
        <main class="container mx-auto p-6">
            <!-- Flash Messages -->
            <?php if (hasFlashMessage('success')): ?>
            <div class="mb-6 p-4 bg-green-100 border border-green-400 text-green-700 rounded-lg">
                <i class="fas fa-check-circle mr-2"></i><?php echo getFlashMessage('success'); ?>
            </div>
            <?php endif; ?>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold text-gray-800">Stock Management</h2>
                <button onclick="openModal('stock-modal')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex items-center space-x-2">
                    <i class="fas fa-plus"></i>
                    <span>Add Stock Item</span>
                </button>
            </div>

            <!-- Search and Filter Bar -->
            <div class="bg-white shadow-md rounded-xl p-4 mb-6">
                <div class="flex flex-col md:flex-row md:items-center space-y-4 md:space-y-0 md:space-x-4">
                    <div class="flex-1 relative">
                        <input type="text" id="searchInput" placeholder="Search stock items..." class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent pr-10">
                        <div id="searchSpinner" class="absolute right-3 top-1/2 transform -translate-y-1/2 hidden">
                            <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600"></div>
                        </div>
                    </div>
                    <div class="flex space-x-2">
                        <select id="categoryFilter" class="border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>">
                                <?php echo htmlspecialchars($cat['category']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <button onclick="clearSearch()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg" title="Clear Search">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stock Table -->
            <div class="bg-white shadow-md rounded-xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-gray-700">
                        <thead class="bg-gray-50 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-3 text-left">Name</th>
                                <th class="px-6 py-3 text-left">Category</th>
                                <th class="px-6 py-3 text-left">Quantity</th>
                                <th class="px-6 py-3 text-left">Unit Price</th>
                                <th class="px-6 py-3 text-left">Total Value</th>
                                <th class="px-6 py-3 text-left">Vendor</th>
                                <th class="px-6 py-3 text-left">Status</th>
                                <th class="px-6 py-3 text-left">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="stockTableBody" class="divide-y divide-gray-200">
                            <!-- Stock rows will be populated by JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination -->
            <div id="paginationContainer" class="flex items-center justify-between mt-6 hidden">
                <div id="paginationInfo" class="text-sm text-gray-700">
                    <!-- Pagination info will be populated by JavaScript -->
                </div>
                <div id="paginationButtons" class="flex space-x-2">
                    <!-- Pagination buttons will be populated by JavaScript -->
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Stock Modal -->
    <div id="stock-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800" id="stock-modal-title">Add Stock Item</h3>
                <button onclick="closeModal('stock-modal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4" id="stock-form">
                <input type="hidden" name="action" value="add_stock" id="stock-action">
                <input type="hidden" name="stock_id" id="stock-id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Item Name</label>
                    <input type="text" name="name" id="stock-name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter item name" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <select name="category" id="stock-category" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                        <option value="">Select Category</option>
                        <option value="Office Supplies">Office Supplies</option>
                        <option value="Maintenance">Maintenance</option>
                        <option value="IT Supplies">IT Supplies</option>
                        <option value="Cleaning">Cleaning</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                    <input type="number" name="quantity" id="stock-quantity" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0" min="0" required>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Unit Price</label>
                    <input type="number" name="unit_price" id="stock-price" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="0.00" step="0.01" min="0">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Vendor</label>
                    <input type="text" name="vendor" id="stock-vendor" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter vendor name">
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        Save Item
                    </button>
                    <button type="button" onclick="closeModal('stock-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div id="adjust-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Adjust Stock</h3>
                <button onclick="closeModal('adjust-modal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="adjust_stock">
                <input type="hidden" name="stock_id" id="adjust-stock-id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Item</label>
                    <input type="text" id="adjust-stock-name" class="border border-gray-300 rounded-lg p-2 w-full bg-gray-100" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Quantity</label>
                    <input type="text" id="adjust-current-qty" class="border border-gray-300 rounded-lg p-2 w-full bg-gray-100" readonly>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Adjustment (+/-)</label>
                    <input type="number" name="adjustment" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter adjustment amount" required>
                    <p class="text-xs text-gray-500 mt-1">Use positive numbers to increase, negative to decrease</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Reason</label>
                    <textarea name="reason" rows="3" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400 focus:border-transparent" placeholder="Enter reason for adjustment" required></textarea>
                </div>
                <div class="flex space-x-2 pt-4">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg flex-1">
                        Adjust Stock
                    </button>
                    <button type="button" onclick="closeModal('adjust-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Confirm Delete</h3>
                <button onclick="closeModal('delete-modal')" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <p class="text-gray-600 mb-6">Are you sure you want to delete this stock item? This action cannot be undone.</p>
            <form method="POST" class="flex space-x-2">
                <input type="hidden" name="action" value="delete_stock">
                <input type="hidden" name="stock_id" id="delete-stock-id">
                <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                    Delete
                </button>
                <button type="button" onclick="closeModal('delete-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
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
            // Reset form when closing
            if (modalId === 'stock-modal') {
                resetStockForm();
            }
        }

        function resetStockForm() {
            document.getElementById('stock-form').reset();
            document.getElementById('stock-action').value = 'add_stock';
            document.getElementById('stock-modal-title').textContent = 'Add Stock Item';
            document.getElementById('stock-id').value = '';
        }

        function editStock(stockId) {
            // In a real implementation, you would fetch the stock data via AJAX
            // For now, we'll just change the modal title and action
            document.getElementById('stock-action').value = 'edit_stock';
            document.getElementById('stock-modal-title').textContent = 'Edit Stock Item';
            document.getElementById('stock-id').value = stockId;
            openModal('stock-modal');
        }

        function adjustStock(stockId, stockName, currentQty) {
            document.getElementById('adjust-stock-id').value = stockId;
            document.getElementById('adjust-stock-name').value = stockName;
            document.getElementById('adjust-current-qty').value = currentQty;
            openModal('adjust-modal');
        }

        function deleteStock(stockId, stockName) {
            document.getElementById('delete-stock-id').value = stockId;
            openModal('delete-modal');
        }

        // Search functionality
        let searchTimeout;
        let currentPage = 1;

        document.addEventListener('DOMContentLoaded', function() {
            // Initialize search functionality
            initializeSearch();
        });

        function initializeSearch() {
            // Load initial data
            performSearch();

            // Auto-search on input
            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentPage = 1;
                    performSearch();
                }, 300);
            });

            // Category filter change handler
            document.getElementById('categoryFilter').addEventListener('change', function() {
                currentPage = 1;
                performSearch();
            });
        }

        function performSearch(page = 1) {
            const searchInput = document.getElementById('searchInput');
            const categoryFilter = document.getElementById('categoryFilter');
            const spinner = document.getElementById('searchSpinner');
            const tableBody = document.getElementById('stockTableBody');

            // Show loading
            spinner.classList.remove('hidden');
            
            const params = new URLSearchParams({
                search: searchInput.value,
                category: categoryFilter.value,
                page: page
            });

            fetch(`search_stock.php?${params}`)
                .then(response => response.json())
                .then(data => {
                    spinner.classList.add('hidden');
                    
                    if (data.success) {
                        displayStockItems(data.items);
                        displayPagination(data.pagination);
                        currentPage = data.pagination.current_page;
                    } else {
                        tableBody.innerHTML = `
                            <tr>
                                <td colspan="8" class="px-6 py-8 text-center text-red-500">
                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                    Error: ${data.error}
                                </td>
                            </tr>
                        `;
                    }
                })
                .catch(error => {
                    spinner.classList.add('hidden');
                    console.error('Search error:', error);
                    tableBody.innerHTML = `
                        <tr>
                            <td colspan="8" class="px-6 py-8 text-center text-red-500">
                                <i class="fas fa-exclamation-triangle mr-2"></i>
                                Error loading stock items. Please try again.
                            </td>
                        </tr>
                    `;
                });
        }

        function displayStockItems(items) {
            const tableBody = document.getElementById('stockTableBody');
            
            if (items.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="8" class="px-6 py-8 text-center text-gray-500">
                            <i class="fas fa-search mr-2"></i>
                            No stock items found
                        </td>
                    </tr>
                `;
                return;
            }

            tableBody.innerHTML = items.map(item => {
                const totalValue = item.quantity * item.unit_price;
                const stockStatus = getStockStatus(item.quantity);
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-medium">${escapeHtml(item.name)}</td>
                        <td class="px-6 py-4">${escapeHtml(item.category || '')}</td>
                        <td class="px-6 py-4">${parseInt(item.quantity).toLocaleString()}</td>
                        <td class="px-6 py-4">$${parseFloat(item.unit_price || 0).toFixed(2)}</td>
                        <td class="px-6 py-4">$${totalValue.toFixed(2)}</td>
                        <td class="px-6 py-4">${escapeHtml(item.vendor || '-')}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs font-medium ${stockStatus.class} rounded-full">
                                ${stockStatus.text}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex space-x-2">
                                <button onclick="adjustStock(${item.id}, '${escapeHtml(item.name)}', ${item.quantity})" class="text-blue-600 hover:text-blue-800" title="Adjust Stock">
                                    <i class="fas fa-plus-minus"></i>
                                </button>
                                <button onclick="editStock(${item.id})" class="text-green-600 hover:text-green-800" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button onclick="deleteStock(${item.id}, '${escapeHtml(item.name)}')" class="text-red-600 hover:text-red-800" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function displayPagination(pagination) {
            const container = document.getElementById('paginationContainer');
            const info = document.getElementById('paginationInfo');
            const buttons = document.getElementById('paginationButtons');

            if (pagination.total_pages <= 1) {
                container.classList.add('hidden');
                return;
            }

            container.classList.remove('hidden');
            
            // Update info
            const start = pagination.offset + 1;
            const end = Math.min(pagination.offset + pagination.records_per_page, pagination.total_records);
            info.textContent = `Showing ${start} to ${end} of ${pagination.total_records} results`;

            // Update buttons
            let buttonsHtml = '';
            
            if (pagination.current_page > 1) {
                buttonsHtml += `<button onclick="performSearch(${pagination.current_page - 1})" class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Previous</button>`;
            }

            const startPage = Math.max(1, pagination.current_page - 2);
            const endPage = Math.min(pagination.total_pages, pagination.current_page + 2);
            
            for (let i = startPage; i <= endPage; i++) {
                const isActive = i === pagination.current_page;
                buttonsHtml += `<button onclick="performSearch(${i})" class="px-3 py-2 text-sm ${isActive ? 'bg-blue-600 text-white' : 'bg-white border border-gray-300 hover:bg-gray-50'} rounded-lg">${i}</button>`;
            }

            if (pagination.current_page < pagination.total_pages) {
                buttonsHtml += `<button onclick="performSearch(${pagination.current_page + 1})" class="px-3 py-2 text-sm bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Next</button>`;
            }

            buttons.innerHTML = buttonsHtml;
        }

        function getStockStatus(quantity) {
            if (quantity == 0) {
                return { class: 'bg-red-100 text-red-800', text: 'Out of Stock' };
            } else if (quantity <= 10) {
                return { class: 'bg-yellow-100 text-yellow-800', text: 'Low Stock' };
            } else {
                return { class: 'bg-green-100 text-green-800', text: 'In Stock' };
            }
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('categoryFilter').value = '';
            currentPage = 1;
            performSearch();
        }
    </script>
</body>
</html>