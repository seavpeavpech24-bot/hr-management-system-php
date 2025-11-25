<?php
// ============================================
// HR & INVENTORY MANAGEMENT SYSTEM - SETUP
// ============================================
// SECURITY: Delete this file after initial setup!

if (file_exists('setup_completed.lock')) {
    die('
    <!DOCTYPE html>
    <html><head><title>Setup Completed</title>
    <style>body{font-family:Arial;max-width:800px;margin:50px auto;padding:20px;background:#f5f5f5;}
    .box{background:white;padding:30px;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
    h2{color:#dc2626;}</style></head><body><div class="box">
    <h2>⚠️ Setup Already Completed!</h2>
    <p>For security reasons, setup has been disabled.</p>
    <p>To re-run setup, delete the <code>setup_completed.lock</code> file.</p>
    <p><a href="login.php" style="background:#2563eb;color:white;padding:10px 20px;text-decoration:none;border-radius:5px;display:inline-block;margin-top:10px;">Go to Login</a></p>
    </div></body></html>');
}

require_once 'config/database.php';

// HTML Header
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Setup - HR & Inventory Management</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; background: white; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); overflow: hidden; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
        .header h1 { margin: 0; font-size: 28px; }
        .content { padding: 30px; }
        .step { margin: 20px 0; padding: 15px; border-left: 4px solid #667eea; background: #f8f9fa; border-radius: 5px; }
        .success { border-left-color: #10b981; background: #d1fae5; color: #065f46; }
        .warning { border-left-color: #f59e0b; background: #fef3c7; color: #92400e; }
        .error { border-left-color: #ef4444; background: #fee2e2; color: #991b1b; }
        .info { border-left-color: #3b82f6; background: #dbeafe; color: #1e40af; }
        .progress { background: #e5e7eb; height: 30px; border-radius: 15px; overflow: hidden; margin: 20px 0; }
        .progress-bar { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); height: 100%; transition: width 0.3s; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; }
        .credentials { background: #1f2937; color: white; padding: 20px; border-radius: 10px; margin: 20px 0; }
        .credentials h3 { margin-top: 0; color: #60a5fa; }
        .credentials code { background: #374151; padding: 5px 10px; border-radius: 5px; color: #fbbf24; }
        .btn { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; margin: 10px 5px; transition: all 0.3s; }
        .btn:hover { background: #764ba2; transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .footer { text-align: center; padding: 20px; background: #f9fafb; color: #6b7280; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🚀 HR & Inventory Management System</h1>
            <p>Initial Setup & Sample Data Installation</p>
        </div>
        <div class="content">

<?php
$totalSteps = 15;
$currentStep = 0;

function updateProgress($step, $total) {
    $percentage = ($step / $total) * 100;
    echo "<script>document.getElementById('progress-bar').style.width = '{$percentage}%'; document.getElementById('progress-bar').innerText = '{$step}/{$total}';</script>";
    flush();
    ob_flush();
}

try {
    $db = new Database();
    
    echo '<div class="progress"><div id="progress-bar" class="progress-bar" style="width:0%">0/' . $totalSteps . '</div></div>';
    
    // Step 1: Create Users
    echo '<div class="step info"><strong>Step 1:</strong> Creating system users...</div>';
    $db->query("SELECT COUNT(*) as count FROM users");
    $userCount = $db->single()['count'];
    
    if ($userCount == 0) {
        $users = [
            ['root', 'admin123', 'root'],
            ['admin', 'admin123', 'admin'],
            ['manager', 'manager123', 'manager'],
            ['user', 'user123', 'user'],
            ['hr_manager', 'hr123', 'manager'],
            ['it_admin', 'it123', 'admin'],
            ['finance_user', 'finance123', 'user'],
            ['operations', 'ops123', 'user']
        ];
        
        foreach ($users as $user) {
            $db->query("INSERT INTO users (username, password, role, is_active) VALUES (:username, :password, :role, 1)");
            $db->bind(':username', $user[0]);
            $db->bind(':password', password_hash($user[1], PASSWORD_DEFAULT));
            $db->bind(':role', $user[2]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 8 system users (root, admin, manager, user, hr_manager, it_admin, finance_user, operations)</div>';
    } else {
        echo '<div class="step warning">⚠ Users already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 2: Create Branches
    echo '<div class="step info"><strong>Step 2:</strong> Creating branches...</div>';
    $db->query("SELECT COUNT(*) as count FROM branches");
    $branchCount = $db->single()['count'];
    
    if ($branchCount == 0) {
        $branches = [
            ['Head Office', 'HQ', '123 Main Street, Downtown', 'New York', 'NY', 'USA', '10001', '+1-555-0100', 'hq@company.com'],
            ['Branch A', 'BRA', '456 Oak Avenue', 'Los Angeles', 'CA', 'USA', '90001', '+1-555-0101', 'brancha@company.com'],
            ['Branch B', 'BRB', '789 Pine Road', 'Chicago', 'IL', 'USA', '60601', '+1-555-0102', 'branchb@company.com']
        ];
        
        foreach ($branches as $branch) {
            $db->query("INSERT INTO branches (name, code, address, city, state, country, postal_code, phone, email, is_active) 
                       VALUES (:name, :code, :address, :city, :state, :country, :postal, :phone, :email, 1)");
            $db->bind(':name', $branch[0]);
            $db->bind(':code', $branch[1]);
            $db->bind(':address', $branch[2]);
            $db->bind(':city', $branch[3]);
            $db->bind(':state', $branch[4]);
            $db->bind(':country', $branch[5]);
            $db->bind(':postal', $branch[6]);
            $db->bind(':phone', $branch[7]);
            $db->bind(':email', $branch[8]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 3 branches</div>';
    } else {
        echo '<div class="step warning">⚠ Branches already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 3: Create Departments
    echo '<div class="step info"><strong>Step 3:</strong> Creating departments...</div>';
    $db->query("SELECT COUNT(*) as count FROM departments");
    $deptCount = $db->single()['count'];
    
    if ($deptCount == 0) {
        $departments = [
            ['Information Technology', 'IT', 'Manages IT infrastructure and software development'],
            ['Human Resources', 'HR', 'Handles employee relations and recruitment'],
            ['Finance', 'FIN', 'Manages financial operations and accounting'],
            ['Marketing', 'MKT', 'Handles marketing and promotional activities'],
            ['Operations', 'OPS', 'Manages day-to-day business operations'],
            ['Sales', 'SAL', 'Handles sales and customer relations']
        ];
        
        foreach ($departments as $dept) {
            $db->query("INSERT INTO departments (name, code, description, is_active) VALUES (:name, :code, :desc, 1)");
            $db->bind(':name', $dept[0]);
            $db->bind(':code', $dept[1]);
            $db->bind(':desc', $dept[2]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 6 departments</div>';
    } else {
        echo '<div class="step warning">⚠ Departments already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 4: Create Positions
    echo '<div class="step info"><strong>Step 4:</strong> Creating positions...</div>';
    $db->query("SELECT COUNT(*) as count FROM positions");
    $posCount = $db->single()['count'];
    
    if ($posCount == 0) {
        $positions = [
            [1, 'Software Developer', 'SD', 'Mid', 50000, 80000],
            [1, 'System Administrator', 'SA', 'Senior', 60000, 90000],
            [1, 'IT Manager', 'ITM', 'Manager', 80000, 120000],
            [2, 'HR Manager', 'HRM', 'Manager', 70000, 100000],
            [2, 'HR Assistant', 'HRA', 'Junior', 35000, 50000],
            [2, 'Recruiter', 'REC', 'Mid', 45000, 65000],
            [3, 'Accountant', 'ACC', 'Mid', 50000, 75000],
            [3, 'Finance Manager', 'FM', 'Manager', 80000, 120000],
            [4, 'Marketing Manager', 'MM', 'Manager', 75000, 110000],
            [4, 'Marketing Specialist', 'MS', 'Mid', 45000, 70000],
            [5, 'Operations Manager', 'OM', 'Manager', 75000, 110000],
            [5, 'Operations Coordinator', 'OC', 'Junior', 40000, 60000],
            [6, 'Sales Manager', 'SM', 'Manager', 70000, 110000],
            [6, 'Sales Representative', 'SR', 'Entry', 35000, 55000]
        ];
        
        foreach ($positions as $pos) {
            $db->query("INSERT INTO positions (department_id, name, code, level, min_salary, max_salary, is_active) 
                       VALUES (:dept_id, :name, :code, :level, :min_sal, :max_sal, 1)");
            $db->bind(':dept_id', $pos[0]);
            $db->bind(':name', $pos[1]);
            $db->bind(':code', $pos[2]);
            $db->bind(':level', $pos[3]);
            $db->bind(':min_sal', $pos[4]);
            $db->bind(':max_sal', $pos[5]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 14 positions across all departments</div>';
    } else {
        echo '<div class="step warning">⚠ Positions already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 5: Create Employees
    echo '<div class="step info"><strong>Step 5:</strong> Creating employees...</div>';
    $db->query("SELECT COUNT(*) as count FROM employees");
    $empCount = $db->single()['count'];
    
    if ($empCount == 0) {
        $employees = [
            ['EMP001', 'John', 'Doe', 'john.doe@company.com', '+1-555-1001', '1990-05-15', 'Male', 'American', 'Married', '123 Elm St', '123 Elm St', 1, 1, 1, 'Full-time', '2022-01-15', '2022-04-15', NULL, 75000, 'Active'],
            ['EMP002', 'Jane', 'Smith', 'jane.smith@company.com', '+1-555-1002', '1988-08-22', 'Female', 'American', 'Single', '456 Oak Ave', '456 Oak Ave', 1, 2, 4, 'Full-time', '2021-06-01', '2021-09-01', NULL, 85000, 'Active'],
            ['EMP003', 'Mike', 'Johnson', 'mike.johnson@company.com', '+1-555-1003', '1992-03-10', 'Male', 'American', 'Single', '789 Pine Rd', '789 Pine Rd', 1, 1, 2, 'Full-time', '2022-03-20', '2022-06-20', NULL, 70000, 'Active'],
            ['EMP004', 'Sarah', 'Williams', 'sarah.williams@company.com', '+1-555-1004', '1995-11-30', 'Female', 'American', 'Married', '321 Maple Dr', '321 Maple Dr', 2, 3, 7, 'Full-time', '2023-01-10', '2023-04-10', NULL, 65000, 'Active'],
            ['EMP005', 'David', 'Brown', 'david.brown@company.com', '+1-555-1005', '1987-07-18', 'Male', 'American', 'Married', '654 Cedar Ln', '654 Cedar Ln', 1, 4, 9, 'Full-time', '2020-09-15', '2020-12-15', NULL, 90000, 'Active'],
            ['EMP006', 'Emily', 'Davis', 'emily.davis@company.com', '+1-555-1006', '1993-02-25', 'Female', 'American', 'Single', '987 Birch Way', '987 Birch Way', 2, 5, 11, 'Full-time', '2022-05-01', '2022-08-01', NULL, 80000, 'Active'],
            ['EMP007', 'Robert', 'Miller', 'robert.miller@company.com', '+1-555-1007', '1991-09-12', 'Male', 'American', 'Married', '147 Spruce St', '147 Spruce St', 3, 6, 13, 'Full-time', '2021-11-20', '2022-02-20', NULL, 75000, 'Active'],
            ['EMP008', 'Lisa', 'Wilson', 'lisa.wilson@company.com', '+1-555-1008', '1994-04-08', 'Female', 'American', 'Single', '258 Willow Ave', '258 Willow Ave', 1, 2, 5, 'Part-time', '2023-02-15', '2023-05-15', NULL, 42000, 'Active'],
            ['EMP009', 'James', 'Anderson', 'james.anderson@company.com', '+1-555-1009', '1989-12-03', 'Male', 'American', 'Married', '369 Cedar Rd', '369 Cedar Rd', 2, 1, 3, 'Full-time', '2021-08-10', '2021-11-10', NULL, 95000, 'Active'],
            ['EMP010', 'Maria', 'Garcia', 'maria.garcia@company.com', '+1-555-1010', '1996-07-20', 'Female', 'Hispanic', 'Single', '741 Pine Ave', '741 Pine Ave', 3, 4, 10, 'Full-time', '2023-03-01', '2023-06-01', NULL, 72000, 'Active']
        ];
        
        foreach ($employees as $emp) {
            $db->query("INSERT INTO employees (employee_code, first_name_en, last_name_en, email, phone, date_of_birth, gender, nationality, marital_status, current_address, permanent_address, branch_id, department_id, position_id, employment_type, hire_date, probation_end_date, contract_end_date, salary, status) 
                       VALUES (:code, :fname, :lname, :email, :phone, :dob, :gender, :nationality, :marital, :curr_addr, :perm_addr, :branch, :dept, :pos, :emp_type, :hire, :prob_end, :contract_end, :salary, :status)");
            $db->bind(':code', $emp[0]);
            $db->bind(':fname', $emp[1]);
            $db->bind(':lname', $emp[2]);
            $db->bind(':email', $emp[3]);
            $db->bind(':phone', $emp[4]);
            $db->bind(':dob', $emp[5]);
            $db->bind(':gender', $emp[6]);
            $db->bind(':nationality', $emp[7]);
            $db->bind(':marital', $emp[8]);
            $db->bind(':curr_addr', $emp[9]);
            $db->bind(':perm_addr', $emp[10]);
            $db->bind(':branch', $emp[11]);
            $db->bind(':dept', $emp[12]);
            $db->bind(':pos', $emp[13]);
            $db->bind(':emp_type', $emp[14]);
            $db->bind(':hire', $emp[15]);
            $db->bind(':prob_end', $emp[16]);
            $db->bind(':contract_end', $emp[17]);
            $db->bind(':salary', $emp[18]);
            $db->bind(':status', $emp[19]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 10 sample employees</div>';
    } else {
        echo '<div class="step warning">⚠ Employees already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 6: Create Asset Categories
    echo '<div class="step info"><strong>Step 6:</strong> Creating asset categories...</div>';
    $db->query("SELECT COUNT(*) as count FROM asset_categories");
    $catCount = $db->single()['count'];
    
    if ($catCount == 0) {
        $categories = [
            ['Computers & Laptops', 'COMP', 'Desktop computers and laptops', 20],
            ['Mobile Devices', 'MOB', 'Smartphones and tablets', 25],
            ['Office Equipment', 'OFF', 'Printers, scanners, and office machines', 15],
            ['Furniture', 'FURN', 'Office furniture and fixtures', 10],
            ['Vehicles', 'VEH', 'Company vehicles', 20],
            ['Uniforms', 'UNI', 'Employee uniforms and workwear', 30]
        ];
        
        foreach ($categories as $cat) {
            $db->query("INSERT INTO asset_categories (name, code, description, depreciation_rate, is_active) 
                       VALUES (:name, :code, :desc, :rate, 1)");
            $db->bind(':name', $cat[0]);
            $db->bind(':code', $cat[1]);
            $db->bind(':desc', $cat[2]);
            $db->bind(':rate', $cat[3]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 6 asset categories</div>';
    } else {
        echo '<div class="step warning">⚠ Asset categories already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 7: Create Assets
    echo '<div class="step info"><strong>Step 7:</strong> Creating assets...</div>';
    $db->query("SELECT COUNT(*) as count FROM assets");
    $assetCount = $db->single()['count'];
    
    if ($assetCount == 0) {
        $assets = [
            ['AST001', 'Dell Latitude 5520', 'Dell Latitude 5520 Laptop', 1, 'Dell', 'DL5520-001', '15.6" Business Laptop', '2023-01-15', 1299.99, 1039.99, '2025-01-15', 'Good', 'Available', 1, 5, 5],
            ['AST002', 'HP EliteDesk 800', 'HP EliteDesk 800 Desktop', 1, 'HP', 'HP800-002', 'Desktop Computer', '2023-02-20', 899.99, 719.99, '2025-02-20', 'Good', 'Available', 1, 3, 3],
            ['AST003', 'iPhone 13 Pro', 'iPhone 13 Pro 256GB', 2, 'Apple', 'IP13P-003', 'Smartphone', '2023-03-10', 1099.99, 824.99, '2024-03-10', 'Good', 'Available', 1, 10, 10],
            ['AST004', 'Samsung Galaxy Tab', 'Samsung Galaxy Tab S8', 2, 'Samsung', 'SGT-S8-004', 'Tablet', '2023-04-05', 699.99, 559.99, '2024-04-05', 'Good', 'Available', 2, 5, 5],
            ['AST005', 'HP LaserJet Pro', 'HP LaserJet Pro M404dn', 3, 'HP', 'HPLJ-005', 'Laser Printer', '2023-05-15', 399.99, 339.99, '2024-05-15', 'Good', 'Available', 1, 2, 2],
            ['AST006', 'Office Desk', 'Executive Office Desk', 4, 'IKEA', 'DESK-006', 'L-Shaped Desk', '2023-01-10', 599.99, 539.99, NULL, 'Good', 'Available', 1, 10, 10],
            ['AST007', 'Office Chair', 'Ergonomic Office Chair', 4, 'Herman Miller', 'CHAIR-007', 'Adjustable Chair', '2023-01-10', 899.99, 809.99, NULL, 'Good', 'Available', 1, 15, 15],
            ['AST008', 'Company Uniform', 'Employee Uniform Set', 6, 'UniformCo', 'UNI-008', 'Standard uniform', '2023-06-01', 89.99, 62.99, NULL, 'New', 'Available', 1, 50, 50]
        ];
        
        foreach ($assets as $asset) {
            $db->query("INSERT INTO assets (asset_code, name_en, description, category_id, manufacturer, serial_number, model, purchase_date, purchase_price, current_value, warranty_end_date, condition_status, status, branch_id, total_quantity, available_quantity) 
                       VALUES (:code, :name, :desc, :cat, :mfr, :serial, :model, :pdate, :pprice, :cvalue, :warranty, :condition, :status, :branch, :total, :available)");
            $db->bind(':code', $asset[0]);
            $db->bind(':name', $asset[1]);
            $db->bind(':desc', $asset[2]);
            $db->bind(':cat', $asset[3]);
            $db->bind(':mfr', $asset[4]);
            $db->bind(':serial', $asset[5]);
            $db->bind(':model', $asset[6]);
            $db->bind(':pdate', $asset[7]);
            $db->bind(':pprice', $asset[8]);
            $db->bind(':cvalue', $asset[9]);
            $db->bind(':warranty', $asset[10]);
            $db->bind(':condition', $asset[11]);
            $db->bind(':status', $asset[12]);
            $db->bind(':branch', $asset[13]);
            $db->bind(':total', $asset[14]);
            $db->bind(':available', $asset[15]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 8 sample assets</div>';
    } else {
        echo '<div class="step warning">⚠ Assets already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 8: Create Asset Variants
    echo '<div class="step info"><strong>Step 8:</strong> Creating asset variants...</div>';
    $db->query("SELECT COUNT(*) as count FROM asset_variants");
    $variantCount = $db->single()['count'];
    
    if ($variantCount == 0) {
        $variants = [
            [8, 'UNI-008-M-BLU', 'Blue', 'M', 'Cotton', 'Male', 10, 10, 'New', 'Available'],
            [8, 'UNI-008-L-BLU', 'Blue', 'L', 'Cotton', 'Male', 15, 15, 'New', 'Available'],
            [8, 'UNI-008-M-BLU-F', 'Blue', 'M', 'Cotton', 'Female', 10, 10, 'New', 'Available'],
            [8, 'UNI-008-L-BLU-F', 'Blue', 'L', 'Cotton', 'Female', 15, 15, 'New', 'Available']
        ];
        
        foreach ($variants as $variant) {
            $db->query("INSERT INTO asset_variants (asset_id, variant_code, color, size, material, gender, total_quantity, available_quantity, condition_status, status) 
                       VALUES (:asset_id, :code, :color, :size, :material, :gender, :total, :available, :condition, :status)");
            $db->bind(':asset_id', $variant[0]);
            $db->bind(':code', $variant[1]);
            $db->bind(':color', $variant[2]);
            $db->bind(':size', $variant[3]);
            $db->bind(':material', $variant[4]);
            $db->bind(':gender', $variant[5]);
            $db->bind(':total', $variant[6]);
            $db->bind(':available', $variant[7]);
            $db->bind(':condition', $variant[8]);
            $db->bind(':status', $variant[9]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 4 asset variants (uniform sizes)</div>';
    } else {
        echo '<div class="step warning">⚠ Asset variants already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 9: Create Stock Categories
    echo '<div class="step info"><strong>Step 9:</strong> Creating stock categories...</div>';
    $db->query("SELECT COUNT(*) as count FROM stock_categories");
    $stockCatCount = $db->single()['count'];
    
    if ($stockCatCount == 0) {
        $stockCategories = [
            ['Office Supplies', 'OFF-SUP', 'General office supplies'],
            ['Cleaning Supplies', 'CLN-SUP', 'Cleaning and maintenance supplies'],
            ['IT Accessories', 'IT-ACC', 'Computer and IT accessories'],
            ['Pantry Items', 'PANTRY', 'Kitchen and pantry supplies']
        ];
        
        foreach ($stockCategories as $cat) {
            $db->query("INSERT INTO stock_categories (name, code, description, is_active) VALUES (:name, :code, :desc, 1)");
            $db->bind(':name', $cat[0]);
            $db->bind(':code', $cat[1]);
            $db->bind(':desc', $cat[2]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 4 stock categories</div>';
    } else {
        echo '<div class="step warning">⚠ Stock categories already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 10: Create Vendors
    echo '<div class="step info"><strong>Step 10:</strong> Creating vendors...</div>';
    $db->query("SELECT COUNT(*) as count FROM vendors");
    $vendorCount = $db->single()['count'];
    
    if ($vendorCount == 0) {
        $vendors = [
            ['Office Depot', 'VEN-001', 'John Smith', 'sales@officedepot.com', '+1-555-2001', '100 Supply St', 'New York', 'USA', 'Net 30'],
            ['Staples Inc', 'VEN-002', 'Mary Johnson', 'orders@staples.com', '+1-555-2002', '200 Office Blvd', 'Chicago', 'USA', 'Net 30'],
            ['Tech Supplies Co', 'VEN-003', 'Bob Wilson', 'info@techsupplies.com', '+1-555-2003', '300 Tech Ave', 'San Francisco', 'USA', 'Net 45'],
            ['CleanPro Services', 'VEN-004', 'Lisa Davis', 'contact@cleanpro.com', '+1-555-2004', '400 Clean St', 'Boston', 'USA', 'Net 15']
        ];
        
        foreach ($vendors as $vendor) {
            $db->query("INSERT INTO vendors (name, code, contact_person, email, phone, address, city, country, payment_terms, is_active) 
                       VALUES (:name, :code, :contact, :email, :phone, :address, :city, :country, :terms, 1)");
            $db->bind(':name', $vendor[0]);
            $db->bind(':code', $vendor[1]);
            $db->bind(':contact', $vendor[2]);
            $db->bind(':email', $vendor[3]);
            $db->bind(':phone', $vendor[4]);
            $db->bind(':address', $vendor[5]);
            $db->bind(':city', $vendor[6]);
            $db->bind(':country', $vendor[7]);
            $db->bind(':terms', $vendor[8]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 4 vendors</div>';
    } else {
        echo '<div class="step warning">⚠ Vendors already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 11: Create Stock Items
    echo '<div class="step info"><strong>Step 11:</strong> Creating stock items...</div>';
    $db->query("SELECT COUNT(*) as count FROM stock_items");
    $stockItemCount = $db->single()['count'];
    
    if ($stockItemCount == 0) {
        $stockItems = [
            ['STK-001', 'A4 Paper (Ream)', 1, 'White A4 paper, 500 sheets', 'Ream', 250, 20, 500, 5.99, 1, 'Warehouse A'],
            ['STK-002', 'Ballpoint Pens (Box)', 1, 'Blue ballpoint pens, 50 pack', 'Box', 100, 10, 200, 12.99, 1, 'Warehouse A'],
            ['STK-003', 'Printer Toner HP', 3, 'HP LaserJet toner cartridge', 'Unit', 15, 5, 30, 89.99, 3, 'IT Storage'],
            ['STK-004', 'USB Flash Drive 32GB', 3, '32GB USB 3.0 flash drive', 'Unit', 50, 10, 100, 15.99, 3, 'IT Storage'],
            ['STK-005', 'Cleaning Spray', 2, 'Multi-purpose cleaning spray', 'Bottle', 30, 10, 60, 8.99, 4, 'Cleaning Room'],
            ['STK-006', 'Paper Towels', 2, 'Paper towel rolls, 12 pack', 'Pack', 40, 15, 80, 18.99, 4, 'Cleaning Room'],
            ['STK-007', 'Coffee Beans', 4, 'Premium coffee beans, 1kg', 'Kg', 20, 5, 40, 24.99, 1, 'Pantry'],
            ['STK-008', 'Bottled Water (24pk)', 4, 'Bottled water 24 pack', 'Pack', 60, 20, 120, 6.99, 1, 'Pantry']
        ];
        
        foreach ($stockItems as $item) {
            $db->query("INSERT INTO stock_items (item_code, name, category_id, description, unit_of_measure, quantity, min_stock_level, max_stock_level, unit_price, vendor_id, location, is_active) 
                       VALUES (:code, :name, :cat, :desc, :unit, :qty, :min, :max, :price, :vendor, :location, 1)");
            $db->bind(':code', $item[0]);
            $db->bind(':name', $item[1]);
            $db->bind(':cat', $item[2]);
            $db->bind(':desc', $item[3]);
            $db->bind(':unit', $item[4]);
            $db->bind(':qty', $item[5]);
            $db->bind(':min', $item[6]);
            $db->bind(':max', $item[7]);
            $db->bind(':price', $item[8]);
            $db->bind(':vendor', $item[9]);
            $db->bind(':location', $item[10]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 8 stock items</div>';
    } else {
        echo '<div class="step warning">⚠ Stock items already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 12: Create Sample Asset Assignments
    echo '<div class="step info"><strong>Step 12:</strong> Creating sample asset assignments...</div>';
    $db->query("SELECT COUNT(*) as count FROM asset_assignments");
    $assignCount = $db->single()['count'];
    
    if ($assignCount == 0) {
        $assignments = [
            [1, 1, NULL, 1, '2023-06-01', NULL, NULL, 'Good', NULL, 'Assigned', 'Laptop for development work', 1, NULL],
            [2, 2, NULL, 1, '2023-06-15', NULL, NULL, 'Good', NULL, 'Assigned', 'Desktop for HR office', 2, NULL],
            [3, 3, NULL, 1, '2023-07-01', NULL, NULL, 'Good', NULL, 'Assigned', 'Company phone', 1, NULL]
        ];
        
        foreach ($assignments as $assign) {
            $db->query("INSERT INTO asset_assignments (employee_id, asset_id, variant_id, quantity, assignment_date, expected_return_date, actual_return_date, condition_on_assignment, condition_on_return, status, notes, assigned_by, returned_to) 
                       VALUES (:emp, :asset, :variant, :qty, :assign_date, :exp_return, :act_return, :cond_assign, :cond_return, :status, :notes, :assigned_by, :returned_to)");
            $db->bind(':emp', $assign[0]);
            $db->bind(':asset', $assign[1]);
            $db->bind(':variant', $assign[2]);
            $db->bind(':qty', $assign[3]);
            $db->bind(':assign_date', $assign[4]);
            $db->bind(':exp_return', $assign[5]);
            $db->bind(':act_return', $assign[6]);
            $db->bind(':cond_assign', $assign[7]);
            $db->bind(':cond_return', $assign[8]);
            $db->bind(':status', $assign[9]);
            $db->bind(':notes', $assign[10]);
            $db->bind(':assigned_by', $assign[11]);
            $db->bind(':returned_to', $assign[12]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 3 sample asset assignments</div>';
    } else {
        echo '<div class="step warning">⚠ Asset assignments already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 13: Create Sample Attendance Records
    echo '<div class="step info"><strong>Step 13:</strong> Creating sample attendance records...</div>';
    $db->query("SELECT COUNT(*) as count FROM attendance");
    $attendanceCount = $db->single()['count'];
    
    if ($attendanceCount == 0) {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        $attendanceRecords = [
            [1, $today, '08:00:00', '17:00:00', 'Present', 8.0, 0],
            [2, $today, '08:15:00', '17:15:00', 'Present', 8.0, 0],
            [3, $today, '09:00:00', '18:00:00', 'Late', 8.0, 0],
            [4, $today, '08:00:00', '17:00:00', 'Present', 8.0, 0],
            [1, $yesterday, '08:00:00', '17:30:00', 'Present', 8.5, 0.5],
            [2, $yesterday, '08:00:00', '17:00:00', 'Present', 8.0, 0]
        ];
        
        foreach ($attendanceRecords as $att) {
            $db->query("INSERT INTO attendance (employee_id, date, check_in, check_out, status, work_hours, overtime_hours) 
                       VALUES (:emp, :date, :in, :out, :status, :hours, :ot)");
            $db->bind(':emp', $att[0]);
            $db->bind(':date', $att[1]);
            $db->bind(':in', $att[2]);
            $db->bind(':out', $att[3]);
            $db->bind(':status', $att[4]);
            $db->bind(':hours', $att[5]);
            $db->bind(':ot', $att[6]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 6 sample attendance records</div>';
    } else {
        echo '<div class="step warning">⚠ Attendance records already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);

    // Step 14: Create Activity Logs
    echo '<div class="step info"><strong>Step 14:</strong> Creating sample activity logs...</div>';
    $db->query("SELECT COUNT(*) as count FROM activity_logs");
    $logCount = $db->single()['count'];
    
    if ($logCount == 0) {
        $logs = [
            [1, 'Login', 'System', NULL, 'Root user logged in', '127.0.0.1', 'Mozilla/5.0'],
            [2, 'Login', 'System', NULL, 'Admin user logged in', '127.0.0.1', 'Mozilla/5.0'],
            [1, 'Create', 'Employee', 1, 'Created employee: John Doe', '127.0.0.1', 'Mozilla/5.0'],
            [1, 'Create', 'Asset', 1, 'Created asset: Dell Latitude 5520', '127.0.0.1', 'Mozilla/5.0'],
            [2, 'Assign', 'Assignment', 1, 'Assigned laptop to John Doe', '127.0.0.1', 'Mozilla/5.0']
        ];
        
        foreach ($logs as $log) {
            $db->query("INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address, user_agent) 
                       VALUES (:user, :action, :entity, :entity_id, :desc, :ip, :agent)");
            $db->bind(':user', $log[0]);
            $db->bind(':action', $log[1]);
            $db->bind(':entity', $log[2]);
            $db->bind(':entity_id', $log[3]);
            $db->bind(':desc', $log[4]);
            $db->bind(':ip', $log[5]);
            $db->bind(':agent', $log[6]);
            $db->execute();
        }
        echo '<div class="step success">✓ Created 5 sample activity logs</div>';
    } else {
        echo '<div class="step warning">⚠ Activity logs already exist, skipping...</div>';
    }
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Step 15: Finalize Setup
    echo '<div class="step info"><strong>Step 15:</strong> Finalizing setup...</div>';
    
    // Create lock file
    file_put_contents('setup_completed.lock', date('Y-m-d H:i:s'));
    
    echo '<div class="step success">✓ Setup completed successfully!</div>';
    $currentStep++; updateProgress($currentStep, $totalSteps);
    
    // Display credentials
    echo '
    <div class="credentials">
        <h3>🔐 Login Credentials</h3>
        <table style="width:100%; color:white;">
            <tr><td><strong>Root Admin:</strong></td><td>Username: <code>root</code></td><td>Password: <code>admin123</code></td></tr>
            <tr><td><strong>Admin User:</strong></td><td>Username: <code>admin</code></td><td>Password: <code>admin123</code></td></tr>
            <tr><td><strong>Manager:</strong></td><td>Username: <code>manager</code></td><td>Password: <code>manager123</code></td></tr>
            <tr><td><strong>Regular User:</strong></td><td>Username: <code>user</code></td><td>Password: <code>user123</code></td></tr>
            <tr><td><strong>HR Manager:</strong></td><td>Username: <code>hr_manager</code></td><td>Password: <code>hr123</code></td></tr>
            <tr><td><strong>IT Admin:</strong></td><td>Username: <code>it_admin</code></td><td>Password: <code>it123</code></td></tr>
            <tr><td><strong>Finance User:</strong></td><td>Username: <code>finance_user</code></td><td>Password: <code>finance123</code></td></tr>
            <tr><td><strong>Operations:</strong></td><td>Username: <code>operations</code></td><td>Password: <code>ops123</code></td></tr>
        </table>
    </div>
    
    <div class="step error">
        <strong>⚠️ SECURITY WARNING:</strong> Please delete or rename <code>setup.php</code> after initial setup for security!
    </div>
    
    <div style="text-align:center; margin-top:30px;">
        <a href="login.php" class="btn">Go to Login Page</a>
        <a href="dashboard.php" class="btn" style="background:#10b981;">Go to Dashboard</a>
    </div>
    ';
    
} catch (Exception $e) {
    echo '<div class="step error"><strong>❌ Error:</strong> ' . htmlspecialchars($e->getMessage()) . '</div>';
    echo '<div class="step info">
        <strong>Troubleshooting:</strong>
        <ul>
            <li>Ensure XAMPP is running</li>
            <li>Verify MySQL service is started</li>
            <li>Check if database "hr_inventory_system" exists</li>
            <li>Run the database_schema.sql file first</li>
            <li>Verify database credentials in config/database.php</li>
        </ul>
    </div>';
}
?>
        </div>
        <div class="footer">
            <p><strong>HR & Inventory Management System</strong> v2.0 - Complete Edition</p>
            <p>Setup completed on <?php echo date('F d, Y \a\t H:i:s'); ?></p>
        </div>
    </div>
</body>
</html>