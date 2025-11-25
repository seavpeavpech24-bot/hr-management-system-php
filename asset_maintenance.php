<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Get all assets for dropdown (including those with variants)
$db->query("SELECT id, asset_code, name_en, available_quantity FROM assets WHERE available_quantity > 0 OR id IN (SELECT DISTINCT asset_id FROM asset_variants WHERE available_quantity > 0) ORDER BY name_en");
$assets = $db->resultset();

// Get all employees for dropdown
$db->query("SELECT id, CONCAT(first_name_en, ' ', last_name_en) as name FROM employees WHERE status = 'Active' ORDER BY first_name_en");
$employees = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asset Maintenance - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-4 sm:p-6">
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Asset Maintenance</h1>
                        <p class="text-sm sm:text-base text-gray-600">Track repairs, inspections, and servicing</p>
                    </div>
                    <div class="flex gap-2">
                        <div class="flex bg-gray-200 rounded-lg p-1">
                            <button onclick="switchView('list')" id="view-list-btn" class="px-3 py-1 rounded text-gray-600">
                                <i class="fas fa-list"></i>
                            </button>
                            <button onclick="switchView('card')" id="view-card-btn" class="px-3 py-1 rounded bg-white shadow text-blue-600">
                                <i class="fas fa-th-large"></i>
                            </button>
                        </div>
                        <button onclick="openAddModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base">
                            <i class="fas fa-plus mr-1 sm:mr-2"></i><span class="hidden sm:inline">Add </span>Maintenance
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Asset</label>
                        <select id="asset-filter" onchange="loadMaintenance()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Assets</option>
                            <?php foreach ($assets as $asset): ?>
                            <option value="<?php echo $asset['id']; ?>">
                                <?php echo htmlspecialchars($asset['asset_code'] . ' - ' . $asset['name_en']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Type</label>
                        <select id="type-filter" onchange="loadMaintenance()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Types</option>
                            <option value="Repair">Repair</option>
                            <option value="Inspection">Inspection</option>
                            <option value="Upgrade">Upgrade</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Service">Service</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select id="status-filter" onchange="loadMaintenance()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Status</option>
                            <option value="Pending">Pending</option>
                            <option value="Ongoing">Ongoing</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <input type="text" id="search-input" onkeyup="loadMaintenance()" placeholder="Search..." class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div id="list-view" class="hidden bg-white rounded-xl shadow-md overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asset</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Type</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Start Date</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cost</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="maintenance-table-body" class="bg-white divide-y divide-gray-200">
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                                    <p>Loading maintenance records...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card View -->
            <div id="card-view">
                <div id="maintenance-card-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <!-- Cards will be loaded here -->
                </div>
            </div>
        </main>
    </div>

    <!-- Add Maintenance Modal -->
    <div id="add-maintenance-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-xl p-4 sm:p-6 w-full max-w-3xl mx-auto max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-tools mr-2"></i>Add Maintenance Record
                </h3>
                <button onclick="closeAddModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="add-maintenance-form" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Asset *</label>
                        <select name="asset_id" id="add-asset-id" required onchange="loadAssetVariants(this.value, 'add')" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Asset</option>
                            <?php foreach ($assets as $asset): ?>
                            <option value="<?php echo $asset['id']; ?>">
                                <?php echo htmlspecialchars($asset['asset_code'] . ' - ' . $asset['name_en'] . ' (Available: ' . $asset['available_quantity'] . ')'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Variant (Optional)</label>
                        <select name="variant_id" id="add-variant-id" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Variant</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Quantity *</label>
                        <input type="number" name="quantity" id="add-quantity" min="1" value="1" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <p class="text-xs text-gray-500 mt-1">Number of units for maintenance</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Maintenance Type *</label>
                        <select name="maintenance_type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Type</option>
                            <option value="Repair">Repair</option>
                            <option value="Inspection">Inspection</option>
                            <option value="Upgrade">Upgrade</option>
                            <option value="Cleaning">Cleaning</option>
                            <option value="Service">Service</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="Pending">Pending</option>
                            <option value="Ongoing" selected>Ongoing</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Start Date *</label>
                        <input type="date" name="maintenance_start" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" name="maintenance_end" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Provider</label>
                        <input type="text" name="service_provider" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cost</label>
                        <input type="number" name="cost" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Performed By</label>
                        <select name="performed_by" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Employee</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>"><?php echo htmlspecialchars($emp['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Next Maintenance Date</label>
                        <input type="date" name="next_maintenance_date" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Issue Description *</label>
                    <textarea name="issue_description" required rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Remarks</label>
                    <textarea name="remarks" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-4 border-t">
                    <button type="button" onclick="closeAddModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Save
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Details Modal -->
    <div id="view-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-xl p-4 sm:p-6 w-full max-w-2xl mx-auto max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Maintenance Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="maintenanceDetails" class="space-y-4">
                <!-- Details will be loaded here -->
            </div>
            <div class="flex justify-end mt-6">
                <button onclick="closeViewModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Edit Maintenance Modal -->
    <div id="edit-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50 p-2 sm:p-4">
        <div class="bg-white rounded-xl p-4 sm:p-6 w-full max-w-2xl mx-auto max-h-[95vh] overflow-y-auto">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-edit mr-2"></i>Edit Maintenance Status
                </h3>
                <button onclick="closeEditModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="edit-maintenance-form" class="space-y-4">
                <input type="hidden" id="edit-id" name="id">
                <input type="hidden" id="edit-asset-id" name="asset_id">
                <input type="hidden" id="edit-variant-id" name="variant_id">
                <input type="hidden" id="edit-quantity" name="quantity">
                <input type="hidden" id="edit-issue" name="issue_description">
                <input type="hidden" id="edit-type" name="maintenance_type">
                <input type="hidden" id="edit-start" name="maintenance_start">
                <input type="hidden" id="edit-performed" name="performed_by">
                
                <div id="status-info-box" class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-600 text-lg mr-3 mt-1"></i>
                        <div class="text-sm text-gray-700">
                            <p class="font-semibold text-blue-900 mb-1">Status Change Effects:</p>
                            <div id="status-effect-message" class="text-xs">
                                <p>Select a status to see how it affects inventory quantities.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" id="edit-status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <option value="Pending">Pending</option>
                            <option value="Ongoing">Ongoing</option>
                            <option value="Completed">Completed</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">End Date</label>
                        <input type="date" name="maintenance_end" id="edit-end" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Service Provider</label>
                        <input type="text" name="service_provider" id="edit-provider" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Cost</label>
                        <input type="number" name="cost" id="edit-cost" step="0.01" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Next Maintenance Date</label>
                        <input type="date" name="next_maintenance_date" id="edit-next" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Remarks</label>
                    <textarea name="remarks" id="edit-remarks" rows="3" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-4 border-t">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg">
                        <i class="fas fa-save mr-2"></i>Update
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mr-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">Delete Maintenance Record</h3>
                    <p class="text-sm text-gray-600">This action cannot be undone</p>
                </div>
            </div>
            <p class="text-gray-700 mb-6">Are you sure you want to delete this maintenance record? The asset quantity will be restored if it was in maintenance.</p>
            <div class="flex justify-end space-x-2">
                <button onclick="closeDeleteModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Cancel
                </button>
                <button onclick="confirmDelete()" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Toast Container -->
    <div id="toast-container" class="fixed top-4 right-4 z-50 space-y-2"></div>

    <script>
        let allMaintenance = [];
        let currentView = 'card';
        let deleteId = null;

        document.addEventListener('DOMContentLoaded', function() {
            loadMaintenance();
            
            // Handle add form submission
            document.getElementById('add-maintenance-form').addEventListener('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Saving...';
                
                fetch('api/asset_maintenance.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Maintenance record created successfully!');
                        closeAddModal();
                        loadMaintenance();
                    } else {
                        showError(data.message || 'Failed to create record');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error creating record');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });

        function switchView(view) {
            currentView = view;
            if (view === 'list') {
                document.getElementById('list-view').classList.remove('hidden');
                document.getElementById('card-view').classList.add('hidden');
                document.getElementById('view-list-btn').classList.add('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-list-btn').classList.remove('text-gray-600');
                document.getElementById('view-card-btn').classList.remove('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-card-btn').classList.add('text-gray-600');
            } else {
                document.getElementById('list-view').classList.add('hidden');
                document.getElementById('card-view').classList.remove('hidden');
                document.getElementById('view-card-btn').classList.add('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-card-btn').classList.remove('text-gray-600');
                document.getElementById('view-list-btn').classList.remove('bg-white', 'shadow', 'text-blue-600');
                document.getElementById('view-list-btn').classList.add('text-gray-600');
            }
            displayMaintenance(allMaintenance);
        }

        function loadAssetVariants(assetId, prefix) {
            const variantSelect = document.getElementById(prefix + '-variant-id');
            variantSelect.innerHTML = '<option value="">Loading...</option>';
            
            if (!assetId) {
                variantSelect.innerHTML = '<option value="">Select Variant</option>';
                return;
            }
            
            fetch(`api/asset_maintenance.php?action=variants&asset_id=${assetId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        variantSelect.innerHTML = '<option value="">No Variant (Use Main Asset)</option>';
                        data.variants.forEach(variant => {
                            const variantName = variant.variant_name || 'Variant #' + variant.id;
                            variantSelect.innerHTML += `<option value="${variant.id}">${escapeHtml(variantName)} (Available: ${variant.available_quantity})</option>`;
                        });
                    }
                })
                .catch(error => console.error('Error loading variants:', error));
        }

        function loadMaintenance() {
            const assetId = document.getElementById('asset-filter').value;
            const type = document.getElementById('type-filter').value;
            const status = document.getElementById('status-filter').value;
            const searchText = document.getElementById('search-input').value.toLowerCase();
            
            let url = 'api/asset_maintenance.php?action=list';
            if (assetId) url += `&asset_id=${assetId}`;
            
            fetch(url)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.text();
                })
                .then(text => {
                    console.log('API Response:', text);
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            let maintenance = data.maintenance;
                            
                            if (type) {
                                maintenance = maintenance.filter(m => m.maintenance_type === type);
                            }
                            if (status) {
                                maintenance = maintenance.filter(m => m.status === status);
                            }
                            if (searchText) {
                                maintenance = maintenance.filter(m => {
                                    const searchFields = [
                                        m.asset_name, m.asset_code, m.variant_name,
                                        m.issue_description, m.service_provider, m.remarks
                                    ].filter(f => f).join(' ').toLowerCase();
                                    return searchFields.includes(searchText);
                                });
                            }
                            
                            allMaintenance = maintenance;
                            displayMaintenance(maintenance);
                        } else {
                            showError('Failed to load maintenance records: ' + (data.message || 'Unknown error'));
                        }
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        console.error('Response text:', text);
                        showError('Invalid response from server');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading maintenance records: ' + error.message);
                });
        }

        function displayMaintenance(maintenance) {
            if (currentView === 'list') {
                displayListView(maintenance);
            } else {
                displayCardView(maintenance);
            }
        }

        function displayListView(maintenance) {
            const tbody = document.getElementById('maintenance-table-body');
            
            if (maintenance.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-tools text-4xl mb-4"></i>
                            <p>No maintenance records found</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = maintenance.map(m => {
                const statusColor = getStatusColor(m.status);
                const typeColor = getTypeColor(m.maintenance_type);
                const startDate = new Date(m.maintenance_start).toLocaleDateString();
                const cost = m.cost ? parseFloat(m.cost).toFixed(2) : 'N/A';
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 sm:px-6 py-4">
                            <div class="text-sm font-medium text-gray-900">${escapeHtml(m.asset_code)}</div>
                            <div class="text-sm text-gray-500">${escapeHtml(m.name_en)}</div>
                            ${m.variant_name ? `<div class="text-xs text-gray-400">${escapeHtml(m.variant_name)}</div>` : ''}
                        </td>
                        <td class="px-3 sm:px-6 py-4">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${typeColor}">
                                ${escapeHtml(m.maintenance_type)}
                            </span>
                        </td>
                        <td class="px-3 sm:px-6 py-4">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${statusColor}">
                                ${escapeHtml(m.status)}
                            </span>
                        </td>
                        <td class="px-3 sm:px-6 py-4 text-sm text-gray-900">${startDate}</td>
                        <td class="px-3 sm:px-6 py-4 text-sm text-gray-900">$${cost}</td>
                        <td class="px-3 sm:px-6 py-4 text-sm font-medium">
                            <button onclick="viewMaintenance(${m.id})" class="text-blue-600 hover:text-blue-900 mr-2" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="openEditModal(${m.id})" class="text-green-600 hover:text-green-900 mr-2" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteMaintenance(${m.id})" class="text-red-600 hover:text-red-900" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function displayCardView(maintenance) {
            const container = document.getElementById('maintenance-card-container');
            
            if (maintenance.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-12 text-gray-500">
                        <i class="fas fa-tools text-4xl mb-4"></i>
                        <p>No maintenance records found</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = maintenance.map(m => {
                const statusColor = getStatusColor(m.status);
                const typeColor = getTypeColor(m.maintenance_type);
                const startDate = new Date(m.maintenance_start).toLocaleDateString();
                const cost = m.cost ? '$' + parseFloat(m.cost).toFixed(2) : 'N/A';
                
                return `
                    <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 hover:shadow-lg transition-shadow">
                        <div class="flex justify-between items-start mb-3">
                            <div class="flex-1">
                                <h3 class="text-sm font-semibold text-gray-800">${escapeHtml(m.name_en)}</h3>
                                <p class="text-xs text-gray-500">${escapeHtml(m.asset_code)}</p>
                                ${m.variant_name ? `<p class="text-xs text-gray-400">${escapeHtml(m.variant_name)}</p>` : ''}
                            </div>
                            <span class="px-2 py-1 text-xs font-semibold rounded-full ${statusColor}">
                                ${escapeHtml(m.status)}
                            </span>
                        </div>
                        <div class="space-y-2 mb-4">
                            <div class="flex items-center justify-between text-sm">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full ${typeColor}">
                                    ${escapeHtml(m.maintenance_type)}
                                </span>
                                <span class="text-xs font-semibold text-blue-600">Qty: ${m.quantity || 1}</span>
                            </div>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-calendar w-5 mr-2"></i>${startDate}
                            </div>
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-dollar-sign w-5 mr-2"></i>${cost}
                            </div>
                            ${m.service_provider ? `
                            <div class="text-sm text-gray-600">
                                <i class="fas fa-user-tie w-5 mr-2"></i>${escapeHtml(m.service_provider)}
                            </div>
                            ` : ''}
                            <div class="text-xs text-gray-500 line-clamp-2">
                                ${escapeHtml(m.issue_description)}
                            </div>
                        </div>
                        <div class="flex justify-end space-x-2 pt-4 border-t">
                            <button onclick="viewMaintenance(${m.id})" class="text-blue-600 hover:text-blue-900 px-3 py-1" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button onclick="openEditModal(${m.id})" class="text-green-600 hover:text-green-900 px-3 py-1" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button onclick="deleteMaintenance(${m.id})" class="text-red-600 hover:text-red-900 px-3 py-1" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function getStatusColor(status) {
            const colors = {
                'Pending': 'bg-yellow-100 text-yellow-800',
                'Ongoing': 'bg-blue-100 text-blue-800',
                'Completed': 'bg-green-100 text-green-800',
                'Cancelled': 'bg-red-100 text-red-800'
            };
            return colors[status] || 'bg-gray-100 text-gray-800';
        }

        function getTypeColor(type) {
            const colors = {
                'Repair': 'bg-red-100 text-red-800',
                'Inspection': 'bg-blue-100 text-blue-800',
                'Upgrade': 'bg-purple-100 text-purple-800',
                'Cleaning': 'bg-green-100 text-green-800',
                'Service': 'bg-orange-100 text-orange-800'
            };
            return colors[type] || 'bg-gray-100 text-gray-800';
        }

        function viewMaintenance(id) {
            fetch(`api/asset_maintenance.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayMaintenanceDetails(data.maintenance);
                        document.getElementById('view-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading details');
                });
        }

        function displayMaintenanceDetails(m) {
            const statusColor = getStatusColor(m.status);
            const typeColor = getTypeColor(m.maintenance_type);
            const startDate = new Date(m.maintenance_start).toLocaleDateString();
            const endDate = m.maintenance_end ? new Date(m.maintenance_end).toLocaleDateString() : 'N/A';
            const nextDate = m.next_maintenance_date ? new Date(m.next_maintenance_date).toLocaleDateString() : 'N/A';
            const cost = m.cost ? '$' + parseFloat(m.cost).toFixed(2) : 'N/A';
            
            document.getElementById('maintenanceDetails').innerHTML = `
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-sm text-gray-500">Asset</label>
                        <p class="text-gray-800 font-medium">${escapeHtml(m.name_en)}</p>
                        <p class="text-sm text-gray-600">${escapeHtml(m.asset_code)}</p>
                    </div>
                    ${m.variant_name ? `
                    <div>
                        <label class="text-sm text-gray-500">Variant</label>
                        <p class="text-gray-800">${escapeHtml(m.variant_name)}</p>
                    </div>
                    ` : ''}
                    <div>
                        <label class="text-sm text-gray-500">Quantity</label>
                        <p class="text-gray-800 font-semibold text-blue-600">${m.quantity || 1} units</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Type</label>
                        <p><span class="px-2 py-1 text-xs font-semibold rounded-full ${typeColor}">${escapeHtml(m.maintenance_type)}</span></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Status</label>
                        <p><span class="px-2 py-1 text-xs font-semibold rounded-full ${statusColor}">${escapeHtml(m.status)}</span></p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Start Date</label>
                        <p class="text-gray-800">${startDate}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">End Date</label>
                        <p class="text-gray-800">${endDate}</p>
                    </div>
                    <div>
                        <label class="text-sm text-gray-500">Cost</label>
                        <p class="text-gray-800 font-medium">${cost}</p>
                    </div>
                    ${m.service_provider ? `
                    <div>
                        <label class="text-sm text-gray-500">Service Provider</label>
                        <p class="text-gray-800">${escapeHtml(m.service_provider)}</p>
                    </div>
                    ` : ''}
                    ${m.performed_by_name ? `
                    <div>
                        <label class="text-sm text-gray-500">Performed By</label>
                        <p class="text-gray-800">${escapeHtml(m.performed_by_name)}</p>
                    </div>
                    ` : ''}
                    <div>
                        <label class="text-sm text-gray-500">Next Maintenance</label>
                        <p class="text-gray-800">${nextDate}</p>
                    </div>
                </div>
                <div class="border-t pt-4">
                    <label class="text-sm text-gray-500">Issue Description</label>
                    <p class="text-gray-800 mt-1">${escapeHtml(m.issue_description)}</p>
                </div>
                ${m.remarks ? `
                <div class="border-t pt-4">
                    <label class="text-sm text-gray-500">Remarks</label>
                    <p class="text-gray-800 mt-1">${escapeHtml(m.remarks)}</p>
                </div>
                ` : ''}
            `;
        }

        function deleteMaintenance(id) {
            deleteId = id;
            document.getElementById('delete-modal').classList.remove('hidden');
        }

        function confirmDelete() {
            if (!deleteId) return;
            
            const modal = document.getElementById('delete-modal');
            const deleteBtn = modal.querySelector('button[onclick="confirmDelete()"]');
            const originalText = deleteBtn.innerHTML;
            
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';
            
            fetch(`api/asset_maintenance.php?action=delete&id=${deleteId}`, {
                method: 'DELETE'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Maintenance record deleted successfully!');
                        closeDeleteModal();
                        loadMaintenance();
                    } else {
                        showError(data.message || 'Failed to delete record');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error deleting record');
                })
                .finally(() => {
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = originalText;
                });
        }

        function openAddModal() {
            document.getElementById('add-maintenance-modal').classList.remove('hidden');
        }

        function closeAddModal() {
            document.getElementById('add-maintenance-modal').classList.add('hidden');
            document.getElementById('add-maintenance-form').reset();
        }

        function closeViewModal() {
            document.getElementById('view-modal').classList.add('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('delete-modal').classList.add('hidden');
            deleteId = null;
        }

        let currentMaintenanceData = null;

        function openEditModal(id) {
            fetch(`api/asset_maintenance.php?action=get&id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const m = data.maintenance;
                        currentMaintenanceData = m;
                        
                        document.getElementById('edit-id').value = m.id;
                        document.getElementById('edit-asset-id').value = m.asset_id;
                        document.getElementById('edit-variant-id').value = m.variant_id || '';
                        document.getElementById('edit-quantity').value = m.quantity || 1;
                        document.getElementById('edit-issue').value = m.issue_description;
                        document.getElementById('edit-type').value = m.maintenance_type;
                        document.getElementById('edit-start').value = m.maintenance_start;
                        document.getElementById('edit-performed').value = m.performed_by || '';
                        document.getElementById('edit-status').value = m.status;
                        document.getElementById('edit-end').value = m.maintenance_end || '';
                        document.getElementById('edit-provider').value = m.service_provider || '';
                        document.getElementById('edit-cost').value = m.cost || '';
                        document.getElementById('edit-next').value = m.next_maintenance_date || '';
                        document.getElementById('edit-remarks').value = m.remarks || '';
                        
                        updateStatusMessage(m.status);
                        document.getElementById('edit-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load maintenance details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading maintenance details');
                });
        }

        function updateStatusMessage(newStatus) {
            if (!currentMaintenanceData) return;
            
            const oldStatus = currentMaintenanceData.status;
            const quantity = currentMaintenanceData.quantity || 1;
            const assetName = currentMaintenanceData.asset_name || 'asset';
            const messageDiv = document.getElementById('status-effect-message');
            const infoBox = document.getElementById('status-info-box');
            
            const oldInMaintenance = (oldStatus === 'Ongoing' || oldStatus === 'Pending');
            const newInMaintenance = (newStatus === 'Ongoing' || newStatus === 'Pending');
            
            if (oldStatus === newStatus) {
                messageDiv.innerHTML = `<p class="text-gray-600">No status change - inventory remains the same.</p>`;
                infoBox.className = 'bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4';
            } else if (oldInMaintenance && !newInMaintenance) {
                messageDiv.innerHTML = `
                    <p class="text-green-700 font-semibold">✓ Will RETURN ${quantity} unit(s) to available inventory</p>
                    <p class="text-xs text-gray-600 mt-1">Changing from "${oldStatus}" to "${newStatus}" will make these units available for assignment again.</p>
                `;
                infoBox.className = 'bg-green-50 border border-green-200 rounded-lg p-4 mb-4';
            } else if (!oldInMaintenance && newInMaintenance) {
                messageDiv.innerHTML = `
                    <p class="text-orange-700 font-semibold">⚠ Will REMOVE ${quantity} unit(s) from available inventory</p>
                    <p class="text-xs text-gray-600 mt-1">Changing from "${oldStatus}" to "${newStatus}" will put these units back into maintenance.</p>
                `;
                infoBox.className = 'bg-orange-50 border border-orange-200 rounded-lg p-4 mb-4';
            } else {
                messageDiv.innerHTML = `<p class="text-gray-600">Status change from "${oldStatus}" to "${newStatus}" - no inventory impact.</p>`;
                infoBox.className = 'bg-gray-50 border border-gray-200 rounded-lg p-4 mb-4';
            }
        }

        // Add event listener for status change
        document.addEventListener('DOMContentLoaded', function() {
            const statusSelect = document.getElementById('edit-status');
            if (statusSelect) {
                statusSelect.addEventListener('change', function() {
                    updateStatusMessage(this.value);
                });
            }
        });

        function closeEditModal() {
            document.getElementById('edit-modal').classList.add('hidden');
            document.getElementById('edit-maintenance-form').reset();
        }

        // Handle edit form submission
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('edit-maintenance-form').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const data = {};
                formData.forEach((value, key) => {
                    data[key] = value;
                });
                
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
                
                fetch('api/asset_maintenance.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: new URLSearchParams(data)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Maintenance record updated successfully!');
                        closeEditModal();
                        loadMaintenance();
                    } else {
                        showError(data.message || 'Failed to update record');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error updating record');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });

        function showSuccess(message) {
            showToast(message, 'success');
        }

        function showError(message) {
            showToast(message, 'error');
        }

        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            toast.className = `${bgColor} text-white px-6 py-4 rounded-lg shadow-lg flex items-center space-x-3`;
            toast.innerHTML = `
                <i class="fas ${icon} text-xl"></i>
                <span>${escapeHtml(message)}</span>
            `;
            
            const container = document.getElementById('toast-container');
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.remove();
            }, 3000);
        }

        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
