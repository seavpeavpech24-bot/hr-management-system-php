<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

if (!isset($_GET['id'])) {
    header('Location: employees.php');
    exit();
}

$emp_id = (int)$_GET['id'];

// Get employee details
$db->query("SELECT * FROM employees WHERE id = :emp_id");
$db->bind(':emp_id', $emp_id);
$employee = $db->single();

if (!$employee) {
    setFlashMessage('error', 'Employee not found');
    header('Location: employees.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    
    // Personal Information
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $date_of_birth = $_POST['date_of_birth'] ?? null;
    $gender = $_POST['gender'] ?? null;
    $nationality = sanitize($_POST['nationality'] ?? '');
    $marital_status = $_POST['marital_status'] ?? null;
    $current_address = sanitize($_POST['current_address'] ?? '');
    $permanent_address = sanitize($_POST['permanent_address'] ?? '');
    
    // Emergency Contact
    $emergency_contact_name = sanitize($_POST['emergency_contact_name'] ?? '');
    $emergency_contact_phone = sanitize($_POST['emergency_contact_phone'] ?? '');
    $emergency_contact_relationship = sanitize($_POST['emergency_contact_relationship'] ?? '');
    
    // Employment Details
    $branch_id = (int)$_POST['branch_id'];
    $department_id = (int)$_POST['department_id'];
    $position_id = (int)$_POST['position_id'];
    $employment_type = $_POST['employment_type'];
    $hire_date = $_POST['hire_date'];
    $probation_end_date = $_POST['probation_end_date'] ?? null;
    $contract_end_date = $_POST['contract_end_date'] ?? null;
    $salary = !empty($_POST['salary']) ? (float)$_POST['salary'] : null;
    $shift_type = $_POST['shift_type'] ?? 'Morning';
    $work_start_time = !empty($_POST['work_start_time']) ? $_POST['work_start_time'] : '09:00:00';
    $work_end_time = !empty($_POST['work_end_time']) ? $_POST['work_end_time'] : '17:00:00';
    $status = $_POST['status'];
    
    // Handle photo upload
    $photo_url = $employee['photo_url'];
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $upload_dir = 'uploads/employees/photos/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            // Delete old photo if exists
            if ($photo_url && file_exists($photo_url)) {
                unlink($photo_url);
            }
            
            $new_filename = $employee['employee_code'] . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                $photo_url = $upload_path;
            }
        }
    }
    
    try {
        // Update employee
        $db->query("UPDATE employees SET first_name_en = :fname, last_name_en = :lname, email = :email, phone = :phone, date_of_birth = :dob, gender = :gender, nationality = :nationality, marital_status = :marital, current_address = :curr_addr, permanent_address = :perm_addr, photo_url = :photo, branch_id = :branch, department_id = :dept, position_id = :pos, employment_type = :emp_type, hire_date = :hire, probation_end_date = :prob_end, contract_end_date = :contract_end, salary = :salary, shift_type = :shift_type, work_start_time = :work_start, work_end_time = :work_end, emergency_contact_name = :emerg_name, emergency_contact_phone = :emerg_phone, emergency_contact_relationship = :emerg_rel, status = :status WHERE id = :emp_id");
        
        $db->bind(':fname', $first_name);
        $db->bind(':lname', $last_name);
        $db->bind(':email', $email);
        $db->bind(':phone', $phone);
        $db->bind(':dob', $date_of_birth);
        $db->bind(':gender', $gender);
        $db->bind(':nationality', $nationality);
        $db->bind(':marital', $marital_status);
        $db->bind(':curr_addr', $current_address);
        $db->bind(':perm_addr', $permanent_address);
        $db->bind(':photo', $photo_url);
        $db->bind(':branch', $branch_id);
        $db->bind(':dept', $department_id);
        $db->bind(':pos', $position_id);
        $db->bind(':emp_type', $employment_type);
        $db->bind(':hire', $hire_date);
        $db->bind(':prob_end', $probation_end_date);
        $db->bind(':contract_end', $contract_end_date);
        $db->bind(':salary', $salary);
        $db->bind(':shift_type', $shift_type);
        $db->bind(':work_start', $work_start_time);
        $db->bind(':work_end', $work_end_time);
        $db->bind(':emerg_name', $emergency_contact_name);
        $db->bind(':emerg_phone', $emergency_contact_phone);
        $db->bind(':emerg_rel', $emergency_contact_relationship);
        $db->bind(':status', $status);
        $db->bind(':emp_id', $emp_id);
        $db->execute();
        
        // Log activity
        logActivity($db, $current_user['id'], 'Update', 'Employee', $emp_id, "Updated employee: $first_name $last_name (ID: $emp_id)", $ip_address, $user_agent);
        
        setFlashMessage('success', 'Employee updated successfully!');
        header('Location: employee_details.php?id=' . $emp_id);
        exit();
    } catch (Exception $e) {
        setFlashMessage('error', 'Error updating employee: ' . $e->getMessage());
    }
}

// Get departments
$db->query("SELECT * FROM departments WHERE is_active = 1 ORDER BY name");
$departments = $db->resultset();

// Get positions
$db->query("SELECT p.*, d.name as department_name FROM positions p JOIN departments d ON p.department_id = d.id WHERE p.is_active = 1 ORDER BY d.name, p.name");
$positions = $db->resultset();

// Get branches
$db->query("SELECT * FROM branches WHERE is_active = 1 ORDER BY name");
$branches = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Employee - <?php echo htmlspecialchars($employee['first_name_en'] . ' ' . $employee['last_name_en']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .photo-preview { width: 150px; height: 150px; border-radius: 50%; object-fit: cover; }
    </style>
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6">
            <div class="mb-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-800">Edit Employee</h1>
                        <p class="text-gray-600 mt-1"><?php echo htmlspecialchars($employee['employee_code']); ?> - <?php echo htmlspecialchars($employee['first_name_en'] . ' ' . $employee['last_name_en']); ?></p>
                    </div>
                    <a href="employee_details.php?id=<?php echo $emp_id; ?>" class="text-gray-600 hover:text-gray-800">
                        <i class="fas fa-times text-xl"></i>
                    </a>
                </div>
            </div>

            <?php if (hasFlashMessage('error')): ?>
            <div class="mb-6 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo getFlashMessage('error'); ?>
            </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Photo Upload Section -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-camera text-blue-600 mr-2"></i>
                        Employee Photo
                    </h3>
                    <div class="flex items-center space-x-6">
                        <div class="flex-shrink-0">
                            <?php if ($employee['photo_url'] && file_exists($employee['photo_url'])): ?>
                            <img id="photoPreview" src="<?php echo htmlspecialchars($employee['photo_url']); ?>" alt="Photo" class="photo-preview border-4 border-gray-200">
                            <?php else: ?>
                            <img id="photoPreview" src="https://via.placeholder.com/150?text=<?php echo urlencode(substr($employee['first_name_en'], 0, 1) . substr($employee['last_name_en'], 0, 1)); ?>" alt="Preview" class="photo-preview border-4 border-gray-200">
                            <?php endif; ?>
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Change Photo</label>
                            <input type="file" name="photo" id="photoInput" accept="image/*" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <p class="mt-2 text-xs text-gray-500">Leave empty to keep current photo</p>
                        </div>
                    </div>
                </div>

                <!-- Personal Information -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-user text-blue-600 mr-2"></i>
                        Personal Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">First Name *</label>
                            <input type="text" name="first_name" value="<?php echo htmlspecialchars($employee['first_name_en']); ?>" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Last Name *</label>
                            <input type="text" name="last_name" value="<?php echo htmlspecialchars($employee['last_name_en']); ?>" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Email *</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($employee['email']); ?>" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($employee['phone'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Date of Birth</label>
                            <input type="date" name="date_of_birth" value="<?php echo htmlspecialchars($employee['date_of_birth'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Gender</label>
                            <select name="gender" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Gender</option>
                                <option value="Male" <?php echo $employee['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo $employee['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo $employee['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Nationality</label>
                            <input type="text" name="nationality" value="<?php echo htmlspecialchars($employee['nationality'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Marital Status</label>
                            <select name="marital_status" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Status</option>
                                <option value="Single" <?php echo $employee['marital_status'] === 'Single' ? 'selected' : ''; ?>>Single</option>
                                <option value="Married" <?php echo $employee['marital_status'] === 'Married' ? 'selected' : ''; ?>>Married</option>
                                <option value="Divorced" <?php echo $employee['marital_status'] === 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                                <option value="Widowed" <?php echo $employee['marital_status'] === 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Current Address</label>
                        <textarea name="current_address" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"><?php echo htmlspecialchars($employee['current_address'] ?? ''); ?></textarea>
                    </div>
                    <div class="mt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Permanent Address</label>
                        <textarea name="permanent_address" rows="2" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400"><?php echo htmlspecialchars($employee['permanent_address'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Emergency Contact -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-phone-alt text-red-600 mr-2"></i>
                        Emergency Contact
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contact Name</label>
                            <input type="text" name="emergency_contact_name" value="<?php echo htmlspecialchars($employee['emergency_contact_name'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contact Phone</label>
                            <input type="tel" name="emergency_contact_phone" value="<?php echo htmlspecialchars($employee['emergency_contact_phone'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Relationship</label>
                            <input type="text" name="emergency_contact_relationship" value="<?php echo htmlspecialchars($employee['emergency_contact_relationship'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                    </div>
                </div>

                <!-- Employment Information -->
                <div class="bg-white rounded-xl shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                        <i class="fas fa-briefcase text-green-600 mr-2"></i>
                        Employment Information
                    </h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Branch *</label>
                            <select name="branch_id" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Branch</option>
                                <?php foreach ($branches as $branch): ?>
                                <option value="<?php echo $branch['id']; ?>" <?php echo $employee['branch_id'] == $branch['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($branch['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Department *</label>
                            <select name="department_id" id="department" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Department</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>" <?php echo $employee['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position *</label>
                            <select name="position_id" id="position" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="">Select Position</option>
                                <?php foreach ($positions as $pos): ?>
                                <option value="<?php echo $pos['id']; ?>" data-department="<?php echo $pos['department_id']; ?>" <?php echo $employee['position_id'] == $pos['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pos['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Employment Type *</label>
                            <select name="employment_type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="Full-time" <?php echo $employee['employment_type'] === 'Full-time' ? 'selected' : ''; ?>>Full-time</option>
                                <option value="Part-time" <?php echo $employee['employment_type'] === 'Part-time' ? 'selected' : ''; ?>>Part-time</option>
                                <option value="Contract" <?php echo $employee['employment_type'] === 'Contract' ? 'selected' : ''; ?>>Contract</option>
                                <option value="Intern" <?php echo $employee['employment_type'] === 'Intern' ? 'selected' : ''; ?>>Intern</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Hire Date *</label>
                            <input type="date" name="hire_date" value="<?php echo htmlspecialchars($employee['hire_date']); ?>" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Probation End Date</label>
                            <input type="date" name="probation_end_date" value="<?php echo htmlspecialchars($employee['probation_end_date'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Contract End Date</label>
                            <input type="date" name="contract_end_date" value="<?php echo htmlspecialchars($employee['contract_end_date'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Salary</label>
                            <input type="number" name="salary" step="0.01" value="<?php echo htmlspecialchars($employee['salary'] ?? ''); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Shift Type *</label>
                            <select name="shift_type" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="Morning" <?php echo ($employee['shift_type'] ?? 'Morning') === 'Morning' ? 'selected' : ''; ?>>Morning Shift</option>
                                <option value="Evening" <?php echo ($employee['shift_type'] ?? '') === 'Evening' ? 'selected' : ''; ?>>Evening Shift</option>
                                <option value="Night" <?php echo ($employee['shift_type'] ?? '') === 'Night' ? 'selected' : ''; ?>>Night Shift</option>
                                <option value="Flexible" <?php echo ($employee['shift_type'] ?? '') === 'Flexible' ? 'selected' : ''; ?>>Flexible Shift</option>
                                <option value="Split" <?php echo ($employee['shift_type'] ?? '') === 'Split' ? 'selected' : ''; ?>>Split Shift</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Work Start Time</label>
                            <input type="time" name="work_start_time" value="<?php echo htmlspecialchars($employee['work_start_time'] ?? '09:00:00'); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <p class="text-xs text-gray-500 mt-1">Default shift start time</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Work End Time</label>
                            <input type="time" name="work_end_time" value="<?php echo htmlspecialchars($employee['work_end_time'] ?? '17:00:00'); ?>" class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                            <p class="text-xs text-gray-500 mt-1">Default shift end time</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status *</label>
                            <select name="status" required class="w-full border border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-400">
                                <option value="Active" <?php echo $employee['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                <option value="Probation" <?php echo $employee['status'] === 'Probation' ? 'selected' : ''; ?>>Probation</option>
                                <option value="On Leave" <?php echo $employee['status'] === 'On Leave' ? 'selected' : ''; ?>>On Leave</option>
                                <option value="Resigned" <?php echo $employee['status'] === 'Resigned' ? 'selected' : ''; ?>>Resigned</option>
                                <option value="Terminated" <?php echo $employee['status'] === 'Terminated' ? 'selected' : ''; ?>>Terminated</option>
                            </select>
                        </div>
                    </div>
                </div>
                <!-- Action Buttons -->
                <div class="flex items-center justify-end space-x-4 bg-white rounded-xl shadow-md p-6">
                    <a href="employee_details.php?id=<?php echo $emp_id; ?>" class="px-6 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium">
                        <i class="fas fa-save mr-2"></i>Update Employee
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        document.getElementById('photoInput').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('photoPreview').src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        });

        document.getElementById('department').addEventListener('change', function() {
            const departmentId = this.value;
            const positionSelect = document.getElementById('position');
            const options = positionSelect.querySelectorAll('option');
            
            options.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                    return;
                }
                
                const optionDepartment = option.getAttribute('data-department');
                if (departmentId === '' || optionDepartment === departmentId) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
        });
    </script>
</body>
</html>
