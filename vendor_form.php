<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();
$current_user = getCurrentUser();

$vendor = null;
$is_edit = false;
$auto_code = '';

if (isset($_GET['id'])) {
    $is_edit = true;
    $id = (int)$_GET['id'];
    $db->query("SELECT * FROM vendors WHERE id = :id");
    $db->bind(':id', $id);
    $vendor = $db->single();
    
    if (!$vendor) {
        setFlashMessage('error', 'Vendor not found');
        header('Location: vendors.php');
        exit();
    }
} else {
    // Generate code for new vendor
    $auto_code = generateVendorCode($db);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $code = sanitize($_POST['code']);
    $contact_person = sanitize($_POST['contact_person']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $city = sanitize($_POST['city']);
    $country = sanitize($_POST['country']);
    $payment_terms = sanitize($_POST['payment_terms']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $errors = validateRequired(['name' => $name]);
    
    if (!empty($email) && !validateEmail($email)) {
        $errors[] = 'Invalid email format';
    }
    
    if (empty($errors)) {
        try {
            if ($is_edit) {
                $db->query("UPDATE vendors 
                           SET name = :name, code = :code, contact_person = :contact_person,
                               email = :email, phone = :phone, address = :address,
                               city = :city, country = :country, payment_terms = :payment_terms,
                               is_active = :is_active
                           WHERE id = :id");
                $db->bind(':id', $id);
            } else {
                $db->query("INSERT INTO vendors 
                           (name, code, contact_person, email, phone, address, city, country, payment_terms, is_active) 
                           VALUES (:name, :code, :contact_person, :email, :phone, :address, :city, :country, :payment_terms, :is_active)");
            }
            
            $db->bind(':name', $name);
            $db->bind(':code', $code);
            $db->bind(':contact_person', $contact_person);
            $db->bind(':email', $email);
            $db->bind(':phone', $phone);
            $db->bind(':address', $address);
            $db->bind(':city', $city);
            $db->bind(':country', $country);
            $db->bind(':payment_terms', $payment_terms);
            $db->bind(':is_active', $is_active);
            $db->execute();
            
            $action = $is_edit ? 'Update' : 'Create';
            logAudit($db, $current_user['id'], $action, 'Vendor', "$action vendor: $name");
            
            setFlashMessage('success', 'Vendor saved successfully');
            header('Location: vendors.php');
            exit();
        } catch (Exception $e) {
            $errors[] = 'Failed to save vendor: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit' : 'Add'; ?> Vendor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/sidebar.php'; ?>

    <div class="lg:ml-64">
        <?php include 'includes/header.php'; ?>

        <main class="container mx-auto p-6 max-w-4xl">
            <h2 class="text-2xl font-bold text-gray-800 mb-6">
                <?php echo $is_edit ? 'Edit' : 'Add'; ?> Vendor
            </h2>

            <?php if (!empty($errors)): ?>
            <div class="mb-4 p-4 bg-red-100 border border-red-400 text-red-700 rounded-lg">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="bg-white shadow-md rounded-xl p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Name <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($vendor['name'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Code</label>
                        <div class="flex gap-2">
                            <input type="text" name="code" id="code" value="<?php echo htmlspecialchars($vendor['code'] ?? $auto_code); ?>"
                                   class="flex-1 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   placeholder="Auto-generated">
                            <?php if (!$is_edit): ?>
                            <button type="button" onclick="generateCode()" 
                                    class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Contact Person</label>
                        <input type="text" name="contact_person" value="<?php echo htmlspecialchars($vendor['contact_person'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" name="email" value="<?php echo htmlspecialchars($vendor['email'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Phone</label>
                        <input type="text" name="phone" value="<?php echo htmlspecialchars($vendor['phone'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">City</label>
                        <input type="text" name="city" value="<?php echo htmlspecialchars($vendor['city'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Address</label>
                    <textarea name="address" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($vendor['address'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Country</label>
                        <input type="text" name="country" value="<?php echo htmlspecialchars($vendor['country'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Payment Terms</label>
                        <input type="text" name="payment_terms" value="<?php echo htmlspecialchars($vendor['payment_terms'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                               placeholder="e.g., Net 30 days">
                    </div>
                </div>

                <div class="mb-6">
                    <label class="flex items-center">
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo (!$is_edit || $vendor['is_active']) ? 'checked' : ''; ?>
                               class="mr-2">
                        <span class="text-sm text-gray-700">Active</span>
                    </label>
                </div>

                <div class="flex gap-2">
                    <a href="vendors.php" 
                       class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 text-center">
                        Cancel
                    </a>
                    <button type="submit" 
                            class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Save Vendor
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        function generateCode() {
            // Regenerate code via AJAX
            fetch('ajax/generate_code.php?type=vendor')
                .then(response => response.json())
                .then(data => {
                    if (data.code) {
                        document.getElementById('code').value = data.code;
                    }
                })
                .catch(error => console.error('Error:', error));
        }
    </script>
</body>
</html>
