<?php
require_once 'config/database.php';
require_once 'includes/session_guard.php';
require_once 'includes/functions.php';

$db = new Database();
$current_user = getCurrentUser();

// Get dashboard statistics
$stats = getDashboardStats($db);

// Get recent activities
$recent_activities = getRecentActivities($db, 5);

// Get chart data
$chart_data = getChartData($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - HR & Inventory Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#2563eb',
                        secondary: '#64748b'
                    }
                }
            }
        }
    </script>
    <style>
        .stock-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            align-items: center;
        }
        
        @media (max-width: 768px) {
            .stock-legend {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .stock-legend > div {
                font-size: 0.75rem;
            }
        }
        
        .chart-container {
            position: relative;
            height: 320px;
            width: 100%;
        }
        
        @media (max-width: 640px) {
            .chart-container {
                height: 280px;
            }
        }
    </style>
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

            <!-- Summary Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white shadow-md rounded-xl p-5 flex items-center justify-between hover:shadow-lg transition-shadow">
                    <div>
                        <p class="text-sm text-gray-600">Total Employees</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_employees']; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-blue-600 text-xl"></i>
                    </div>
                </div>
                
                <div class="bg-white shadow-md rounded-xl p-5 flex items-center justify-between hover:shadow-lg transition-shadow">
                    <div>
                        <p class="text-sm text-gray-600">Total Assets</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_assets']; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-laptop text-green-600 text-xl"></i>
                    </div>
                </div>
                
                <div class="bg-white shadow-md rounded-xl p-5 flex items-center justify-between hover:shadow-lg transition-shadow">
                    <div>
                        <p class="text-sm text-gray-600">Assigned Assets</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['assigned_assets']; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-link text-yellow-600 text-xl"></i>
                    </div>
                </div>
                
                <div class="bg-white shadow-md rounded-xl p-5 flex items-center justify-between hover:shadow-lg transition-shadow">
                    <div>
                        <p class="text-sm text-gray-600">Departments</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $stats['total_departments']; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-building text-purple-600 text-xl"></i>
                    </div>
                </div>
            </div>

            <!-- Charts and Recent Activities -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
                <!-- Asset Status Chart -->
                <div class="bg-white shadow-md rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Asset Status Distribution</h3>
                    <div class="h-64">
                        <canvas id="assetStatusChart"></canvas>
                    </div>
                </div>
                
                <!-- Department Employee Chart -->
                <div class="bg-white shadow-md rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Employees by Department</h3>
                    <div class="h-64">
                        <canvas id="departmentChart"></canvas>
                    </div>
                </div>
            </div>
            
            <!-- Additional Charts Row -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Monthly Attendance Trend -->
                <div class="bg-white shadow-md rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Monthly Attendance Trend</h3>
                    <div class="h-64">
                        <canvas id="attendanceChart"></canvas>
                    </div>
                </div>
                
                <!-- Recent Activities -->
                <div class="bg-white shadow-md rounded-xl p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Activities</h3>
                    <div class="space-y-3">
                        <?php if (empty($recent_activities)): ?>
                        <p class="text-gray-500 text-center py-4">No recent activities</p>
                        <?php else: ?>
                        <?php foreach ($recent_activities as $activity): ?>
                        <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
                            <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                                <i class="fas fa-<?php echo $activity['action'] === 'LOGIN' ? 'sign-in-alt' : ($activity['action'] === 'CREATE' ? 'plus' : 'edit'); ?> text-blue-600 text-sm"></i>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($activity['description']); ?></p>
                                <p class="text-xs text-gray-500">by <?php echo htmlspecialchars($activity['username']); ?></p>
                            </div>
                            <span class="text-xs text-gray-400"><?php echo formatDate($activity['created_at'], 'M d, H:i'); ?></span>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Full Width Stock Tracking Chart -->
            <div class="bg-white shadow-md rounded-xl p-4 md:p-6 mt-6">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between mb-6 space-y-4 lg:space-y-0">
                    <div>
                        <div class="flex items-center space-x-3">
                            <h3 class="text-lg md:text-xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-chart-bar text-blue-600 mr-2"></i>
                                Stock Level Tracking
                            </h3>
                            <a href="stock.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium flex items-center transition-colors">
                                <span>View All</span>
                                <i class="fas fa-arrow-right ml-1 text-xs"></i>
                            </a>
                        </div>
                        <p class="text-xs md:text-sm text-gray-600 mt-1">Monitor inventory levels across all stock items</p>
                    </div>
                    <div class="stock-legend">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-red-500 rounded-full mr-2 flex-shrink-0"></div>
                            <span class="text-gray-600 text-xs">Out of Stock</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-orange-500 rounded-full mr-2 flex-shrink-0"></div>
                            <span class="text-gray-600 text-xs">Low Stock (≤ Min)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-yellow-500 rounded-full mr-2 flex-shrink-0"></div>
                            <span class="text-gray-600 text-xs">Medium Stock</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-2 flex-shrink-0"></div>
                            <span class="text-gray-600 text-xs">High Stock</span>
                        </div>
                    </div>
                </div>
                
                <!-- Chart Container -->
                <div class="chart-container">
                    <canvas id="stockLevelsChart"></canvas>
                </div>
                
                <!-- Quick Stats -->
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 pt-4 border-t border-gray-200">
                    <div class="text-center">
                        <div class="text-lg md:text-xl font-bold text-red-600" id="outOfStockCount">0</div>
                        <div class="text-xs text-gray-500">Out of Stock</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg md:text-xl font-bold text-orange-600" id="lowStockCount">0</div>
                        <div class="text-xs text-gray-500">Low Stock</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg md:text-xl font-bold text-yellow-600" id="mediumStockCount">0</div>
                        <div class="text-xs text-gray-500">Medium Stock</div>
                    </div>
                    <div class="text-center">
                        <div class="text-lg md:text-xl font-bold text-green-600" id="highStockCount">0</div>
                        <div class="text-xs text-gray-500">High Stock</div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Dashboard-specific JavaScript

        // Initialize Charts
        document.addEventListener('DOMContentLoaded', function() {
            initializeCharts();
        });

        function initializeCharts() {
            try {
                // Asset Status Chart (Doughnut)
                const assetCtx = document.getElementById('assetStatusChart').getContext('2d');
            new Chart(assetCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_keys($chart_data['asset_status'])); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_values($chart_data['asset_status'])); ?>,
                        backgroundColor: [
                            '#10B981', // Available - Green
                            '#8B5CF6', // Assigned - Purple
                            '#F59E0B', // Maintenance - Orange
                            '#EF4444'  // Lost/Disposed - Red
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 20,
                                usePointStyle: true
                            }
                        }
                    }
                }
            });

            // Department Chart (Bar)
            const deptCtx = document.getElementById('departmentChart').getContext('2d');
            new Chart(deptCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_keys($chart_data['departments'])); ?>,
                    datasets: [{
                        label: 'Employees',
                        data: <?php echo json_encode(array_values($chart_data['departments'])); ?>,
                        backgroundColor: '#3B82F6',
                        borderColor: '#2563EB',
                        borderWidth: 1,
                        borderRadius: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Attendance Trend Chart (Line)
            const attendanceCtx = document.getElementById('attendanceChart').getContext('2d');
            new Chart(attendanceCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_keys($chart_data['attendance_trend'])); ?>,
                    datasets: [{
                        label: 'Present',
                        data: <?php echo json_encode(array_column($chart_data['attendance_trend'], 'present')); ?>,
                        borderColor: '#10B981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true
                    }, {
                        label: 'Absent',
                        data: <?php echo json_encode(array_column($chart_data['attendance_trend'], 'absent')); ?>,
                        borderColor: '#EF4444',
                        backgroundColor: 'rgba(239, 68, 68, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Stock Levels Chart (Bar)
            const stockCtx = document.getElementById('stockLevelsChart').getContext('2d');
            const stockData = <?php echo json_encode($chart_data['stock_levels']); ?>;
            
            // Calculate stock level counts
            const stockCounts = {
                out: 0,
                low: 0,
                medium: 0,
                high: 0
            };
            
            stockData.forEach(item => {
                stockCounts[item.status]++;
            });
            
            // Update quick stats
            document.getElementById('outOfStockCount').textContent = stockCounts.out;
            document.getElementById('lowStockCount').textContent = stockCounts.low;
            document.getElementById('mediumStockCount').textContent = stockCounts.medium;
            document.getElementById('highStockCount').textContent = stockCounts.high;
            
            // Prepare data for the chart
            const stockLabels = stockData.map(item => item.name);
            const stockQuantities = stockData.map(item => item.quantity);
            const stockColors = stockData.map(item => {
                switch(item.status) {
                    case 'out': return '#EF4444'; // Red for out of stock
                    case 'low': return '#F97316'; // Orange for low stock
                    case 'medium': return '#EAB308'; // Yellow for medium stock
                    case 'high': return '#22C55E'; // Green for high stock
                    default: return '#6B7280'; // Gray for unknown
                }
            });
            
            new Chart(stockCtx, {
                type: 'bar',
                data: {
                    labels: stockLabels,
                    datasets: [{
                        label: 'Stock Quantity',
                        data: stockQuantities,
                        backgroundColor: stockColors,
                        borderColor: stockColors.map(color => color + '80'), // Add transparency
                        borderWidth: 2,
                        borderRadius: 6,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false // Hide legend since we have custom legend
                        },
                        tooltip: {
                            callbacks: {
                                title: function(context) {
                                    return stockData[context[0].dataIndex].name;
                                },
                                label: function(context) {
                                    const item = stockData[context.dataIndex];
                                    const statusText = {
                                        'out': 'Out of Stock',
                                        'low': 'Low Stock',
                                        'medium': 'Medium Stock',
                                        'high': 'High Stock'
                                    };
                                    
                                    const labels = [
                                        `Current Quantity: ${item.quantity}`,
                                        `Min Level: ${item.min_level || 'Not set'}`,
                                        `Max Level: ${item.max_level || 'Not set'}`,
                                        `Category: ${item.category}`,
                                        `Status: ${statusText[item.status] || 'Unknown'}`
                                    ];
                                    
                                    return labels;
                                }
                            },
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: '#374151',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: {
                                maxRotation: 45,
                                minRotation: 0,
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0, 0, 0, 0.1)'
                            },
                            ticks: {
                                stepSize: 1,
                                font: {
                                    size: 11
                                }
                            }
                        }
                    },
                    interaction: {
                        intersect: false,
                        mode: 'index'
                    },
                    animation: {
                        duration: 1000,
                        easing: 'easeInOutQuart'
                    }
                }
            });
            
            } catch (error) {
                console.error('Error initializing charts:', error);
            }
        }
    </script>
</body>
</html>