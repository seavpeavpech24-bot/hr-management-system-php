<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Get all employees for dropdown
$db->query("SELECT id, employee_code, first_name_en, last_name_en, department_id 
            FROM employees 
            WHERE status = 'Active' 
            ORDER BY first_name_en, last_name_en");
$employees = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Documents - HR & Inventory System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6">
            <div class="mb-6">
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-gray-800">Employee Documents</h1>
                        <p class="text-sm sm:text-base text-gray-600">Manage and view all employee documents</p>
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
                        <button onclick="openUploadModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 sm:px-6 py-2 rounded-lg text-sm sm:text-base">
                            <i class="fas fa-upload mr-1 sm:mr-2"></i><span class="hidden sm:inline">Upload </span>Doc
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="bg-white rounded-xl shadow-md p-4 sm:p-6 mb-6">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employee</label>
                        <select id="employee-filter" onchange="loadDocuments()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Employees</option>
                            <?php foreach ($employees as $emp): ?>
                            <option value="<?php echo $emp['id']; ?>">
                                <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Document Type</label>
                        <select id="type-filter" onchange="loadDocuments()" class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                            <option value="">All Types</option>
                            <option value="Resume">Resume/CV</option>
                            <option value="ID Card">ID Card</option>
                            <option value="Passport">Passport</option>
                            <option value="Certificate">Certificate</option>
                            <option value="Contract">Contract</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Search</label>
                        <input type="text" id="search-input" onkeyup="loadDocuments()" placeholder="Search..." class="w-full border border-gray-300 rounded-lg p-2 text-sm focus:ring-2 focus:ring-blue-400">
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div id="list-view" class="hidden bg-white rounded-xl shadow-md overflow-hidden">
                <div class="p-4 sm:p-6 border-b border-gray-200">
                    <h2 class="text-base sm:text-lg font-semibold text-gray-800">Documents List</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px]">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Employee</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Document Name</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Size</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Upload Date</th>
                                <th class="px-3 sm:px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="documents-table-body" class="bg-white divide-y divide-gray-200">
                            <tr>
                                <td colspan="6" class="px-3 sm:px-6 py-12 text-center text-gray-500">
                                    <i class="fas fa-spinner fa-spin text-4xl mb-4"></i>
                                    <p>Loading documents...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Card View -->
            <div id="card-view">
                <div id="documents-card-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                    <!-- Cards will be loaded here -->
                </div>
            </div>
        </main>
    </div>

    <!-- Upload Document Modal -->
    <div id="upload-document-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">
                    <i class="fas fa-upload mr-2"></i>Upload Document
                </h3>
                <button onclick="closeUploadModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form id="uploadForm" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Employee *</label>
                    <select name="employee_id" id="upload-employee-id" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">Select Employee</option>
                        <?php foreach ($employees as $emp): ?>
                        <option value="<?php echo $emp['id']; ?>">
                            <?php echo htmlspecialchars($emp['employee_code'] . ' - ' . $emp['first_name_en'] . ' ' . $emp['last_name_en']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Document Type *</label>
                    <select name="document_type" id="upload-document-type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        <option value="">Select Type</option>
                        <option value="Resume">Resume/CV</option>
                        <option value="ID Card">ID Card</option>
                        <option value="Passport">Passport</option>
                        <option value="Certificate">Certificate</option>
                        <option value="Contract">Contract</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Document File *</label>
                    <input type="file" name="document_file" id="upload-file" required accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                    <p class="text-xs text-gray-500 mt-1">Allowed: PDF, DOC, DOCX, JPG, PNG, GIF (Max 5MB)</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Notes</label>
                    <textarea name="notes" id="upload-notes" rows="3" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400" placeholder="Optional notes about this document"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200">
                    <button type="button" onclick="closeUploadModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                        Cancel
                    </button>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg">
                        <i class="fas fa-upload mr-2"></i>Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Document Modal -->
    <div id="view-document-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-2xl mx-4">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Document Details</h3>
                <button onclick="closeViewModal()" class="text-gray-400 hover:text-gray-600">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="documentDetails" class="space-y-4">
                <!-- Document details will be loaded here -->
            </div>
            <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200 mt-4">
                <button onclick="closeViewModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                    Close
                </button>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="delete-confirm-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
        <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
            <div class="flex items-center mb-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mr-4">
                    <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-800">Delete Document</h3>
                    <p class="text-sm text-gray-600">This action cannot be undone</p>
                </div>
            </div>
            <div class="mb-6">
                <p class="text-gray-700">Are you sure you want to delete this document? The file will be permanently removed from the system.</p>
            </div>
            <div class="flex justify-end space-x-2">
                <button onclick="closeDeleteModal()" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg transition-colors">
                    Cancel
                </button>
                <button onclick="confirmDelete()" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition-colors">
                    <i class="fas fa-trash mr-2"></i>Delete
                </button>
            </div>
        </div>
    </div>

    <script>
        let allDocuments = [];
        let currentView = 'card';

        // Load documents on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadDocuments();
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
            displayDocuments(allDocuments);
        }

        function loadDocuments() {
            const employeeId = document.getElementById('employee-filter').value;
            const docType = document.getElementById('type-filter').value;
            const searchText = document.getElementById('search-input').value.toLowerCase();
            
            let url = 'api/employee_documents.php?action=list';
            if (employeeId) {
                url += `&employee_id=${employeeId}`;
            }
            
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
                            let documents = data.documents;
                            
                            // Filter by type if selected
                            if (docType) {
                                documents = documents.filter(doc => doc.document_type === docType);
                            }
                            
                            // Filter by search text
                            if (searchText) {
                                documents = documents.filter(doc => {
                                    const searchFields = [
                                        doc.employee_name,
                                        doc.employee_code,
                                        doc.document_name,
                                        doc.document_type,
                                        doc.notes
                                    ].filter(f => f).join(' ').toLowerCase();
                                    return searchFields.includes(searchText);
                                });
                            }
                            
                            allDocuments = documents;
                            displayDocuments(documents);
                        } else {
                            showError('Failed to load documents: ' + (data.message || 'Unknown error'));
                        }
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        console.error('Response text:', text);
                        showError('Invalid response from server');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading documents: ' + error.message);
                });
        }

        function displayDocuments(documents) {
            if (currentView === 'list') {
                displayListView(documents);
            } else {
                displayCardView(documents);
            }
        }

        function displayListView(documents) {
            const tbody = document.getElementById('documents-table-body');
            
            if (documents.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-folder-open text-4xl mb-4"></i>
                            <p>No documents found</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = documents.map(doc => {
                const fileSize = formatFileSize(doc.file_size);
                const uploadDate = new Date(doc.created_at).toLocaleDateString();
                
                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">${escapeHtml(doc.employee_code || 'N/A')}</div>
                            <div class="text-sm text-gray-500">${escapeHtml(doc.employee_name || 'N/A')}</div>
                        </td>
                        <td class="px-3 sm:px-6 py-4">
                            <div class="text-sm text-gray-900">${escapeHtml(doc.document_name)}</div>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                ${escapeHtml(doc.document_type)}
                            </span>
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            ${fileSize}
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            ${uploadDate}
                        </td>
                        <td class="px-3 sm:px-6 py-4 whitespace-nowrap text-sm font-medium">
                            <button onclick="viewDocument(${doc.id})" class="text-blue-600 hover:text-blue-900 mr-2" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="${doc.file_path}" target="_blank" class="text-green-600 hover:text-green-900 mr-2" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                            <button onclick="deleteDocument(${doc.id})" class="text-red-600 hover:text-red-900" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        function displayCardView(documents) {
            const container = document.getElementById('documents-card-container');
            
            if (documents.length === 0) {
                container.innerHTML = `
                    <div class="col-span-full text-center py-12 text-gray-500">
                        <i class="fas fa-folder-open text-4xl mb-4"></i>
                        <p>No documents found</p>
                    </div>
                `;
                return;
            }

            container.innerHTML = documents.map(doc => {
                const fileSize = formatFileSize(doc.file_size);
                const uploadDate = new Date(doc.created_at).toLocaleDateString();
                const fileIcon = getFileIcon(doc.file_path);
                
                return `
                    <div class="bg-white rounded-xl shadow-md p-6 hover:shadow-lg transition-shadow">
                        <div class="flex items-center space-x-4 mb-4">
                            <div class="text-4xl ${fileIcon.color}">
                                <i class="${fileIcon.icon}"></i>
                            </div>
                            <div class="flex-1">
                                <h3 class="text-sm font-semibold text-gray-800 line-clamp-1">${escapeHtml(doc.document_name)}</h3>
                                <p class="text-xs text-gray-500">${escapeHtml(doc.employee_name || 'N/A')}</p>
                            </div>
                        </div>
                        <div class="space-y-2 mb-4">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Type:</span>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                    ${escapeHtml(doc.document_type)}
                                </span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Size:</span>
                                <span class="text-gray-800">${fileSize}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Uploaded:</span>
                                <span class="text-gray-800">${uploadDate}</span>
                            </div>
                        </div>
                        <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200">
                            <button onclick="viewDocument(${doc.id})" class="text-blue-600 hover:text-blue-900 px-3 py-1 rounded" title="View Details">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="${doc.file_path}" target="_blank" class="text-green-600 hover:text-green-900 px-3 py-1 rounded" title="Download">
                                <i class="fas fa-download"></i>
                            </a>
                            <button onclick="deleteDocument(${doc.id})" class="text-red-600 hover:text-red-900 px-3 py-1 rounded" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function viewDocument(docId) {
            fetch(`api/employee_documents.php?action=get&id=${docId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayDocumentDetails(data.document);
                        document.getElementById('view-document-modal').classList.remove('hidden');
                    } else {
                        showError('Failed to load document details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading document');
                });
        }

        function displayDocumentDetails(doc) {
            const fileIcon = getFileIcon(doc.file_path);
            const fileSize = formatFileSize(doc.file_size);
            const uploadDate = new Date(doc.created_at).toLocaleDateString();
            
            document.getElementById('documentDetails').innerHTML = `
                <div class="flex items-center space-x-4 mb-4">
                    <div class="text-5xl ${fileIcon.color}">
                        <i class="${fileIcon.icon}"></i>
                    </div>
                    <div>
                        <h4 class="text-lg font-semibold text-gray-800">${escapeHtml(doc.document_name)}</h4>
                        <p class="text-sm text-gray-500">${escapeHtml(doc.document_type)}</p>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-4 text-sm">
                    <div>
                        <label class="text-gray-500">File Size</label>
                        <p class="text-gray-800">${fileSize}</p>
                    </div>
                    <div>
                        <label class="text-gray-500">Upload Date</label>
                        <p class="text-gray-800">${uploadDate}</p>
                    </div>
                    ${doc.uploaded_by_username ? `
                    <div>
                        <label class="text-gray-500">Uploaded By</label>
                        <p class="text-gray-800">${escapeHtml(doc.uploaded_by_username)}</p>
                    </div>
                    ` : ''}
                    ${doc.notes ? `
                    <div class="col-span-2">
                        <label class="text-gray-500">Notes</label>
                        <p class="text-gray-800">${escapeHtml(doc.notes)}</p>
                    </div>
                    ` : ''}
                </div>
                <div class="mt-4">
                    <a href="${doc.file_path}" target="_blank" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                        <i class="fas fa-external-link-alt mr-2"></i>
                        Open Document
                    </a>
                </div>
            `;
        }

        function closeViewModal() {
            document.getElementById('view-document-modal').classList.add('hidden');
        }

        function getFileIcon(filePath) {
            const ext = filePath.split('.').pop().toLowerCase();
            const icons = {
                'pdf': { icon: 'fas fa-file-pdf', color: 'text-red-500' },
                'doc': { icon: 'fas fa-file-word', color: 'text-blue-500' },
                'docx': { icon: 'fas fa-file-word', color: 'text-blue-500' },
                'jpg': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'jpeg': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'png': { icon: 'fas fa-file-image', color: 'text-green-500' },
                'gif': { icon: 'fas fa-file-image', color: 'text-green-500' }
            };
            return icons[ext] || { icon: 'fas fa-file', color: 'text-gray-500' };
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        let documentToDelete = null;

        function deleteDocument(docId) {
            documentToDelete = docId;
            document.getElementById('delete-confirm-modal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('delete-confirm-modal').classList.add('hidden');
            documentToDelete = null;
        }

        function confirmDelete() {
            if (!documentToDelete) return;
            
            const modal = document.getElementById('delete-confirm-modal');
            const deleteBtn = modal.querySelector('button[onclick="confirmDelete()"]');
            const originalText = deleteBtn.innerHTML;
            
            // Show loading state
            deleteBtn.disabled = true;
            deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Deleting...';
            
            fetch(`api/employee_documents.php?action=delete&id=${documentToDelete}`, {
                method: 'DELETE'
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Document deleted successfully!');
                        closeDeleteModal();
                        loadDocuments();
                    } else {
                        showError('Failed to delete document: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error deleting document: ' + error.message);
                })
                .finally(() => {
                    deleteBtn.disabled = false;
                    deleteBtn.innerHTML = originalText;
                });
        }

        function openUploadModal() {
            document.getElementById('upload-document-modal').classList.remove('hidden');
            document.getElementById('uploadForm').reset();
        }

        function closeUploadModal() {
            document.getElementById('upload-document-modal').classList.add('hidden');
            document.getElementById('uploadForm').reset();
        }

        // Handle upload form submission
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('uploadForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.innerHTML;
                
                // Disable submit button and show loading
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Uploading...';
                
                fetch('api/employee_documents.php?action=upload', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showSuccess('Document uploaded successfully!');
                        closeUploadModal();
                        loadDocuments();
                    } else {
                        showError('Upload failed: ' + (data.message || 'Unknown error'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error uploading document: ' + error.message);
                })
                .finally(() => {
                    // Re-enable submit button
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalText;
                });
            });
        });

        function showSuccess(message) {
            // Create a temporary success message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'fixed top-4 right-4 bg-green-100 border border-green-400 text-green-700 px-6 py-4 rounded-lg shadow-lg z-50';
            alertDiv.innerHTML = `<i class="fas fa-check-circle mr-2"></i>${message}`;
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 3000);
        }

        function showError(message) {
            // Create a temporary error message
            const alertDiv = document.createElement('div');
            alertDiv.className = 'fixed top-4 right-4 bg-red-100 border border-red-400 text-red-700 px-6 py-4 rounded-lg shadow-lg z-50';
            alertDiv.innerHTML = `<i class="fas fa-exclamation-circle mr-2"></i>${message}`;
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }
    </script>
</body>
</html>
