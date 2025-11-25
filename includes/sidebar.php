<!-- Sidebar -->
<div id="sidebar" class="fixed inset-y-0 left-0 z-50 w-64 bg-white shadow-lg transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out flex flex-col">
    <div class="flex items-center justify-center h-16 bg-blue-600 text-white flex-shrink-0">
        <h1 class="text-lg font-bold">HR & Inventory</h1>
    </div>
    
    <!-- Navigation Menu -->
    <nav class="flex-1 overflow-y-auto mt-8">
        <div class="px-4 space-y-1 pb-4">
            <!-- Main -->
            <a href="dashboard.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-home w-5 h-5 mr-3"></i>
                Dashboard
            </a>
            
            <!-- HR Department -->
            <div class="pt-4 pb-2">
                <h3 class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">HR Department</h3>
            </div>
            <a href="employees.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-users w-5 h-5 mr-3"></i>
                Employees
            </a>
            <a href="departments.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'departments.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-building w-5 h-5 mr-3"></i>
                Departments & Positions
            </a>
            <a href="branches.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'branches.php' || basename($_SERVER['PHP_SELF']) == 'branch_form.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-map-marker-alt w-5 h-5 mr-3"></i>
                Branches / Locations
            </a>
            <a href="attendance.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-clock w-5 h-5 mr-3"></i>
                Attendance
            </a>
            <a href="roster.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'roster.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-calendar w-5 h-5 mr-3"></i>
                Roster
            </a>
            <a href="employee_documents.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'employee_documents.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-file-alt w-5 h-5 mr-3"></i>
                Documents
            </a>
            <a href="employee_movements.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'employee_movements.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-exchange-alt w-5 h-5 mr-3"></i>
                Movements
            </a>
            <a href="resignations.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'resignations.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-sign-out-alt w-5 h-5 mr-3"></i>
                Resignations
            </a>
            
            <!-- Inventory Department -->
            <div class="pt-4 pb-2">
                <h3 class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">Inventory Department</h3>
            </div>
            <a href="inventory.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-laptop w-5 h-5 mr-3"></i>
                Assets
            </a>
            <a href="assignments.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'assignments.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-link w-5 h-5 mr-3"></i>
                Assignments
            </a>
            <a href="asset_maintenance.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'asset_maintenance.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-tools w-5 h-5 mr-3"></i>
                Maintenance
            </a>
            
            <!-- Stock Management -->
            <div class="pt-4 pb-2">
                <h3 class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">Stock Management</h3>
            </div>
            <a href="stock_items.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo in_array(basename($_SERVER['PHP_SELF']), ['stock_items.php', 'stock_item_form.php', 'stock_transaction_form.php']) ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-boxes w-5 h-5 mr-3"></i>
                Stock Items
            </a>
            <a href="stock_categories.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo in_array(basename($_SERVER['PHP_SELF']), ['stock_categories.php', 'stock_category_form.php']) ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-tags w-5 h-5 mr-3"></i>
                Categories
            </a>
            <a href="vendors.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo in_array(basename($_SERVER['PHP_SELF']), ['vendors.php', 'vendor_form.php']) ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-truck w-5 h-5 mr-3"></i>
                Vendors
            </a>
            
            <!-- Reports & Settings -->
            <div class="pt-4 pb-2">
                <h3 class="px-4 text-xs font-semibold text-gray-400 uppercase tracking-wider">System</h3>
            </div>
            <a href="reports.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-chart-bar w-5 h-5 mr-3"></i>
                Reports
            </a>
            <?php 
            // Get current user for role checking
            if (isset($_SESSION['user_id'])) {
                $current_user = getCurrentUser();
                if ($current_user['role'] === 'root'): 
            ?>
            <a href="user_management.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'user_management.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-users-cog w-5 h-5 mr-3"></i>
                User Management
            </a>
            <a href="activity_logs.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'activity_logs.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-history w-5 h-5 mr-3"></i>
                Activity Logs
            </a>
            <?php endif; } ?>
            <a href="settings.php" class="nav-link flex items-center px-4 py-3 text-gray-700 rounded-lg <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'bg-blue-50 text-blue-600' : 'hover:bg-blue-50 hover:text-blue-600'; ?> transition-colors">
                <i class="fas fa-cog w-5 h-5 mr-3"></i>
                Settings
            </a>
            <a href="logout.php" class="flex items-center px-4 py-3 text-red-600 rounded-lg hover:bg-red-50 transition-colors">
                <i class="fas fa-sign-out-alt w-5 h-5 mr-3"></i>
                Logout
            </a>
        </div>
    </nav>
</div>

<!-- Mobile sidebar overlay -->
<div id="sidebar-overlay" class="fixed inset-0 z-40 bg-black bg-opacity-50 lg:hidden hidden" onclick="toggleSidebar()"></div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
}

// Close sidebar on mobile when clicking overlay
document.getElementById('sidebar-overlay').addEventListener('click', function() {
    toggleSidebar();
});
</script>