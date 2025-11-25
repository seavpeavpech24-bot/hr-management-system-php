<!-- Top Navbar -->
<header class="bg-white shadow-sm border-b border-gray-200">
    <div class="flex items-center justify-between px-6 py-4">
        <div class="flex items-center">
            <button onclick="toggleSidebar()" class="lg:hidden text-gray-600 hover:text-gray-900">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <h2 class="ml-4 text-xl font-semibold text-gray-800">
                <?php 
                $page_titles = [
                    'dashboard.php' => 'Dashboard',
                    'employees.php' => 'Employee Management',
                    'departments.php' => 'Departments & Positions',
                    'inventory.php' => 'Inventory Management',
                    'stock.php' => 'Stock Management',
                    'assignments.php' => 'Asset Assignments',
                    'attendance.php' => 'Attendance Management',
                    'roster.php' => 'Roster Management',
                    'reports.php' => 'Reports',
                    'settings.php' => 'Settings'
                ];
                $current_page = basename($_SERVER['PHP_SELF']);
                echo $page_titles[$current_page] ?? 'HR & Inventory System';
                ?>
            </h2>
        </div>
        
        <div class="flex items-center space-x-4">
            <div class="relative">
                <button onclick="toggleUserMenu()" class="flex items-center space-x-2 text-gray-700 hover:text-gray-900">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-white text-sm font-medium">
                        <?php echo strtoupper(substr($current_user['username'], 0, 1)); ?>
                    </div>
                    <span class="hidden md:block"><?php echo ucfirst($current_user['username']); ?></span>
                    <i class="fas fa-chevron-down text-sm"></i>
                </button>
                
                <!-- User Dropdown -->
                <div id="user-menu" class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 hidden">
                    <div class="py-2">
                        <div class="px-4 py-2 text-sm text-gray-500 border-b">
                            Role: <?php echo ucfirst($current_user['role']); ?>
                        </div>
                        <a href="settings.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Settings</a>
                        <hr class="my-1">
                        <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Logout</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
function toggleUserMenu() {
    const userMenu = document.getElementById('user-menu');
    userMenu.classList.toggle('hidden');
}

// Close user menu when clicking outside
document.addEventListener('click', function(event) {
    const userMenu = document.getElementById('user-menu');
    const userButton = userMenu.previousElementSibling;
    if (!userButton.contains(event.target) && !userMenu.contains(event.target)) {
        userMenu.classList.add('hidden');
    }
});
</script>