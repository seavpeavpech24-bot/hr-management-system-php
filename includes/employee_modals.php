<!-- Add Employee Modal -->
<div id="employee-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
    <div class="bg-white rounded-xl p-6 w-full max-w-4xl mx-4 max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Add Employee</h3>
            <button onclick="closeModal('employee-modal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="add_employee">
            
            <!-- Personal Information -->
            <div class="border-b pb-4">
                <h4 class="font-semibold text-gray-700 mb-3">Personal Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                        <input type="text" name="first_name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                        <input type="text" name="last_name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                        <input type="email" name="email" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="tel" name="phone" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <select name="gender" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nationality</label>
                        <input type="text" name="nationality" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Marital Status</label>
                        <select name="marital_status" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Divorced">Divorced</option>
                            <option value="Widowed">Widowed</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Address</label>
                    <textarea name="current_address" rows="2" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
            </div>
            
            <!-- Employment Information -->
            <div class="border-b pb-4">
                <h4 class="font-semibold text-gray-700 mb-3">Employment Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                        <select name="branch_id" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Branch</option>
                            <?php foreach ($branches as $branch): ?>
                            <option value="<?php echo $branch['id']; ?>"><?php echo htmlspecialchars($branch['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                        <select name="department_id" id="add-department" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position *</label>
                        <select name="position_id" id="add-position" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Position</option>
                            <?php foreach ($positions as $pos): ?>
                            <option value="<?php echo $pos['id']; ?>" data-department="<?php echo $pos['department_id']; ?>">
                                <?php echo htmlspecialchars($pos['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type *</label>
                        <select name="employment_type" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Contract">Contract</option>
                            <option value="Intern">Intern</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Hire Date *</label>
                        <input type="date" name="hire_date" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                        <input type="number" name="salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" placeholder="0.00">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="Active">Active</option>
                            <option value="Probation">Probation</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Resigned">Resigned</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-2 pt-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg flex-1">
                    <i class="fas fa-save mr-2"></i>Save Employee
                </button>
                <button type="button" onclick="closeModal('employee-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg">
                    Cancel
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Employee Modal -->
<div id="edit-employee-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
    <div class="bg-white rounded-xl p-6 w-full max-w-4xl mx-4 max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Edit Employee</h3>
            <button onclick="closeModal('edit-employee-modal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="edit_employee">
            <input type="hidden" name="emp_id" id="edit-emp-id">
            
            <!-- Personal Information -->
            <div class="border-b pb-4">
                <h4 class="font-semibold text-gray-700 mb-3">Personal Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                        <input type="text" name="first_name" id="edit-first-name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                        <input type="text" name="last_name" id="edit-last-name" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                        <input type="email" name="email" id="edit-email" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="tel" name="phone" id="edit-phone" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth</label>
                        <input type="date" name="date_of_birth" id="edit-dob" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                        <select name="gender" id="edit-gender" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Nationality</label>
                        <input type="text" name="nationality" id="edit-nationality" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Marital Status</label>
                        <select name="marital_status" id="edit-marital" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                            <option value="">Select Status</option>
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Divorced">Divorced</option>
                            <option value="Widowed">Widowed</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Current Address</label>
                    <textarea name="current_address" id="edit-address" rows="2" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400"></textarea>
                </div>
            </div>
            
            <!-- Employment Information -->
            <div class="border-b pb-4">
                <h4 class="font-semibold text-gray-700 mb-3">Employment Information</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                        <select name="branch_id" id="edit-branch" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Branch</option>
                            <?php foreach ($branches as $branch): ?>
                            <option value="<?php echo $branch['id']; ?>"><?php echo htmlspecialchars($branch['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                        <select name="department_id" id="edit-department" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Department</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?php echo $dept['id']; ?>"><?php echo htmlspecialchars($dept['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Position *</label>
                        <select name="position_id" id="edit-position" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="">Select Position</option>
                            <?php foreach ($positions as $pos): ?>
                            <option value="<?php echo $pos['id']; ?>" data-department="<?php echo $pos['department_id']; ?>">
                                <?php echo htmlspecialchars($pos['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type *</label>
                        <select name="employment_type" id="edit-emp-type" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="Full-time">Full-time</option>
                            <option value="Part-time">Part-time</option>
                            <option value="Contract">Contract</option>
                            <option value="Intern">Intern</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Hire Date *</label>
                        <input type="date" name="hire_date" id="edit-hire-date" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                        <input type="number" name="salary" id="edit-salary" step="0.01" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                        <select name="status" id="edit-status" class="border border-gray-300 rounded-lg p-2 w-full focus:ring-2 focus:ring-blue-400" required>
                            <option value="Active">Active</option>
                            <option value="Probation">Probation</option>
                            <option value="On Leave">On Leave</option>
                            <option value="Resigned">Resigned</option>
                            <option value="Terminated">Terminated</option>
                        </select>
                    </div>
                </div>
            </div>
            
            <div class="flex space-x-2 pt-4">
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg flex-1">
                    <i class="fas fa-save mr-2"></i>Update Employee
                </button>
                <button type="button" onclick="closeModal('edit-employee-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg">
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
        <p class="text-gray-600 mb-6">Are you sure you want to delete this employee? This action cannot be undone.</p>
        <form method="POST" class="flex space-x-2">
            <input type="hidden" name="action" value="delete_employee">
            <input type="hidden" name="emp_id" id="delete-emp-id">
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg flex-1">
                <i class="fas fa-trash mr-2"></i>Delete
            </button>
            <button type="button" onclick="closeModal('delete-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Cancel
            </button>
        </form>
    </div>
</div>

<!-- View Employee Modal -->
<div id="view-employee-modal" class="modal fixed inset-0 flex items-center justify-center bg-black bg-opacity-40 hidden z-50">
    <div class="bg-white rounded-xl p-6 w-full max-w-4xl mx-4 max-h-screen overflow-y-auto">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Employee Details</h3>
            <button onclick="closeModal('view-employee-modal')" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div id="employee-details" class="space-y-4">
            <!-- Employee details will be loaded here -->
        </div>
        <div class="flex justify-end pt-4 space-x-2">
            <button onclick="editEmployeeFromView()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
                <i class="fas fa-edit mr-2"></i>Edit
            </button>
            <button onclick="closeModal('view-employee-modal')" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded-lg">
                Close
            </button>
        </div>
    </div>
</div>
