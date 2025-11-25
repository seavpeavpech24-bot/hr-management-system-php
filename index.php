<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR & Inventory Management System - Complete Business Solution</title>
    <meta name="description" content="Enterprise-grade HR and Inventory Management System with 50+ features including employee management, asset tracking, attendance monitoring, stock control, reporting, and advanced analytics for modern businesses.">
    <meta name="keywords" content="HR Management, Inventory Management, Asset Tracking, Employee Management, Stock Management, Attendance System, Payroll, Reports, Analytics, Business Management, Enterprise Software">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="favicon.ico">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Styles -->
    <style>
        .gradient-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .feature-card {
            transition: all 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .hero-animation {
            animation: float 6s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
        }
        
        .fade-in {
            animation: fadeIn 1s ease-in;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .stats-counter {
            font-size: 2.5rem;
            font-weight: bold;
            color: #667eea;
        }
        
        .nav-link {
            position: relative;
            overflow: hidden;
        }
        
        .nav-link::before {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background-color: #667eea;
            transition: width 0.3s ease;
        }
        
        .nav-link:hover::before {
            width: 100%;
        }
    </style>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#667eea',
                        secondary: '#764ba2'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg fixed w-full z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0 flex items-center">
                        <div class="w-10 h-10 bg-gradient-to-r from-primary to-secondary rounded-lg flex items-center justify-center">
                            <i class="fas fa-building text-white text-lg"></i>
                        </div>
                        <span class="ml-3 text-xl font-bold text-gray-800">HR & Inventory</span>
                    </div>
                </div>
                
                <div class="hidden md:flex items-center space-x-8">
                    <a href="#features" class="nav-link text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Features</a>
                    <!-- <a href="#about" class="nav-link text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">About</a>
                    <a href="#contact" class="nav-link text-gray-700 hover:text-primary px-3 py-2 text-sm font-medium transition-colors">Contact</a> -->
                    <a href="login.php" class="bg-primary hover:bg-secondary text-white px-6 py-2 rounded-lg font-medium transition-colors">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                </div>
                
                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button onclick="toggleMobileMenu()" class="text-gray-700 hover:text-primary">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile menu -->
        <div id="mobile-menu" class="md:hidden hidden bg-white border-t">
            <div class="px-2 pt-2 pb-3 space-y-1">
                <a href="#features" class="block px-3 py-2 text-gray-700 hover:text-primary">Features</a>
                <!-- <a href="#about" class="block px-3 py-2 text-gray-700 hover:text-primary">About</a>
                <a href="#contact" class="block px-3 py-2 text-gray-700 hover:text-primary">Contact</a> -->
                <a href="login.php" class="block px-3 py-2 bg-primary text-white rounded-lg mt-2">Login</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="gradient-bg pt-20 pb-16 px-4 sm:px-6 lg:px-8">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div class="fade-in">
                    <h1 class="text-4xl md:text-6xl font-bold text-white mb-6">
                        Enterprise HR & Inventory
                        <span class="text-yellow-300">Management System</span>
                    </h1>
                    <p class="text-xl text-blue-100 mb-8 leading-relaxed">
                        Complete business management solution with 60+ advanced features. Manage employees, track assets, 
                        monitor attendance, control inventory, generate reports, and gain powerful insights - all in one integrated platform.
                        Features QR code integration, maintenance scheduling, document management, and comprehensive audit trails.
                    </p>
                    <div class="flex flex-col sm:flex-row space-y-4 sm:space-y-0 sm:space-x-4">
                        <a href="login.php" class="bg-white text-primary px-8 py-4 rounded-lg font-semibold hover:bg-gray-100 transition-colors text-center">
                            <i class="fas fa-rocket mr-2"></i>Get Started
                        </a>
                        <a href="#features" class="border-2 border-white text-white px-8 py-4 rounded-lg font-semibold hover:bg-white hover:text-primary transition-colors text-center">
                            <i class="fas fa-info-circle mr-2"></i>Learn More
                        </a>
                    </div>
                </div>
                
                <div class="hero-animation">
                    <div class="bg-white bg-opacity-10 backdrop-blur-lg rounded-2xl p-8 border border-white border-opacity-20">
                        <div class="grid grid-cols-2 gap-6">
                            <div class="text-center">
                                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-users text-white text-2xl"></i>
                                </div>
                                <div class="text-2xl font-bold text-white">60+</div>
                                <div class="text-blue-100 text-sm">Features</div>
                            </div>
                            <div class="text-center">
                                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-shield-alt text-white text-2xl"></i>
                                </div>
                                <div class="text-2xl font-bold text-white">90%+</div>
                                <div class="text-blue-100 text-sm">Security Score</div>
                            </div>
                            <div class="text-center">
                                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-chart-line text-white text-2xl"></i>
                                </div>
                                <div class="text-2xl font-bold text-white">Real-time</div>
                                <div class="text-blue-100 text-sm">Analytics</div>
                            </div>
                            <div class="text-center">
                                <div class="w-16 h-16 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <i class="fas fa-mobile-alt text-white text-2xl"></i>
                                </div>
                                <div class="text-2xl font-bold text-white">100%</div>
                                <div class="text-blue-100 text-sm">Mobile Ready</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">60+ Enterprise Features</h2>
                <p class="text-xl text-gray-600 max-w-4xl mx-auto">
                    Complete business management solution with advanced HR, inventory, attendance, reporting, 
                    and analytics capabilities designed for modern enterprises. Fully integrated system with 
                    real-time tracking, comprehensive security, and mobile-responsive design.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- HR Management -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-users text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Complete HR Management</h3>
                    <p class="text-gray-600 mb-4">
                        Full employee lifecycle management with profiles, documents, movements, resignations, and organizational structure.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee profiles & documents</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Department & position management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee movements & transfers</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Resignation management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Branch & location tracking</li>
                    </ul>
                </div>
                
                <!-- Asset & Inventory -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-laptop text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Advanced Asset Management</h3>
                    <p class="text-gray-600 mb-4">
                        Complete asset lifecycle with variants, assignments, maintenance, QR codes, and detailed tracking.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset tracking & variants</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>QR code generation & scanning</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Assignment & return management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Maintenance scheduling</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Condition monitoring</li>
                    </ul>
                </div>
                
                <!-- Attendance & Time -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-clock text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Attendance & Roster System</h3>
                    <p class="text-gray-600 mb-4">
                        Comprehensive time tracking with attendance monitoring, roster management, and overtime calculations.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Daily attendance tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Roster & shift management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Overtime calculations</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Leave management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Work hours tracking</li>
                    </ul>
                </div>
                
                <!-- Stock & Inventory -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-boxes text-yellow-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Smart Stock Management</h3>
                    <p class="text-gray-600 mb-4">
                        Real-time inventory control with categories, vendors, transactions, and automated alerts.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time stock monitoring</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Low stock alerts</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Vendor management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Transaction tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Category organization</li>
                    </ul>
                </div>
                
                <!-- Reports & Analytics -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-chart-bar text-red-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Advanced Analytics & Reports</h3>
                    <p class="text-gray-600 mb-4">
                        Comprehensive reporting with interactive dashboards, charts, and export capabilities.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Interactive dashboards</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time analytics</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Custom report generation</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Excel & PDF exports</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Data visualization</li>
                    </ul>
                </div>
                
                <!-- Security & Administration -->
                <div class="feature-card bg-white p-8 rounded-xl shadow-lg border border-gray-100">
                    <div class="w-16 h-16 bg-indigo-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-shield-alt text-indigo-600 text-2xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Enterprise Security</h3>
                    <p class="text-gray-600 mb-4">
                        Bank-level security with role-based access, audit trails, and comprehensive user management.
                    </p>
                    <ul class="text-sm text-gray-500 space-y-2">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>90%+ security score</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Role-based access control</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Complete audit logging</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>User management system</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Session management</li>
                    </ul>
                </div>
            </div>
            
            <!-- Additional Features Section -->
            <div class="mt-16 bg-gradient-to-r from-blue-50 to-purple-50 rounded-2xl p-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 text-center">Advanced Enterprise Capabilities</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="text-center">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-search text-blue-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Advanced Search</h4>
                        <p class="text-sm text-gray-600">Real-time search across all modules with filters</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-qrcode text-green-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">QR Code System</h4>
                        <p class="text-sm text-gray-600">Complete QR code generation & scanning</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-mobile-alt text-purple-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Mobile First Design</h4>
                        <p class="text-sm text-gray-600">Fully responsive on all devices</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-print text-yellow-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Professional Printing</h4>
                        <p class="text-sm text-gray-600">Print-optimized reports & labels</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-file-export text-red-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Export Capabilities</h4>
                        <p class="text-sm text-gray-600">Excel, PDF, and CSV exports</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-chart-line text-indigo-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Real-time Analytics</h4>
                        <p class="text-sm text-gray-600">Live dashboards with Chart.js</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-teal-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-tools text-teal-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Maintenance System</h4>
                        <p class="text-sm text-gray-600">Preventive maintenance scheduling</p>
                    </div>
                    <div class="text-center">
                        <div class="w-12 h-12 bg-pink-100 rounded-full flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-history text-pink-600"></i>
                        </div>
                        <h4 class="font-semibold text-gray-800 mb-2">Complete Audit Trail</h4>
                        <p class="text-sm text-gray-600">Track all system activities</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Complete Features List -->
    <section class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Complete Feature List</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Over 60 powerful features designed for modern business management with enterprise-grade security and performance
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <!-- HR Management Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-blue-600 mb-4 flex items-center">
                        <i class="fas fa-users mr-2"></i>HR Management (18+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Profile Management with Photos</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Department & Position Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Multi-Branch & Location Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Document Management System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Movement & Transfer Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Resignation Management Workflow</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Emergency Contact Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Code Generation System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Salary & Employment Type Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Flexible Work Hours Configuration</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Status Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Probation Period Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Contract & Employment Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Advanced Employee Search & Filtering</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Bulk Employee Operations</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Performance Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Organizational Chart Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Employee Onboarding Process</li>
                    </ul>
                </div>

                <!-- Asset Management Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-green-600 mb-4 flex items-center">
                        <i class="fas fa-laptop mr-2"></i>Asset Management (15+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Complete Asset Lifecycle Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Categories & Smart Classification</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Variants (Size, Color, Material, Model)</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Assignment & Return Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>QR Code Generation & Scanning System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Preventive Maintenance Scheduling</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time Condition Monitoring</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Warranty & Service Contract Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Multi-Image Asset Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Complete Asset Transaction History</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Professional Asset Label Printing</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Depreciation Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Location & Movement Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Disposal & Write-off Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Asset Performance Analytics</li>
                    </ul>
                </div>

                <!-- Attendance & Time Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-purple-600 mb-4 flex items-center">
                        <i class="fas fa-clock mr-2"></i>Attendance & Time (10+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time Attendance Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Smart Check-in/Check-out System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Advanced Roster & Shift Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Automatic Overtime Calculations</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Flexible Work Hours Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Comprehensive Leave Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Holiday & Calendar Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Detailed Attendance Reports</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Late Arrival & Early Departure Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Attendance Analytics & Insights</li>
                    </ul>
                </div>

                <!-- Stock Management Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-yellow-600 mb-4 flex items-center">
                        <i class="fas fa-boxes mr-2"></i>Stock Management (12+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time Stock Item Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Smart Stock Categories & Organization</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Comprehensive Vendor Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Complete Stock Transaction Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time Inventory Level Monitoring</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Automated Low Stock Alerts</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Min/Max Stock Level Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Purchase & Issue Order Tracking</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Stock Adjustments & Corrections</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Multi-Location Stock Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Stock Valuation & Costing</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Stock Movement Analytics</li>
                    </ul>
                </div>

                <!-- Reports & Analytics Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-red-600 mb-4 flex items-center">
                        <i class="fas fa-chart-bar mr-2"></i>Reports & Analytics (8+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Interactive Dashboard</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Real-time Analytics</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Custom Report Generation</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Excel Export</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>PDF Export</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Chart Visualizations</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Data Filtering</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Print Reports</li>
                    </ul>
                </div>

                <!-- Security & System Features -->
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="text-lg font-bold text-indigo-600 mb-4 flex items-center">
                        <i class="fas fa-shield-alt mr-2"></i>Security & System (12+ Features)
                    </h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Advanced User Management System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>4-Level Role-based Access Control</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Comprehensive Activity Logging</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Secure Session Management</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Enterprise Password Security</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>CSRF Attack Protection</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>XSS Prevention & Sanitization</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>SQL Injection Protection</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Secure File Upload System</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>System Settings & Configuration</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Security Audit & Monitoring</li>
                        <li><i class="fas fa-check text-green-500 mr-2"></i>Data Backup & Recovery</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <!-- Technical Specifications -->
    <section class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Technical Specifications</h2>
                <p class="text-xl text-gray-600">Built with modern technologies for optimal performance</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center p-6 bg-gray-50 rounded-xl">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fab fa-php text-blue-600 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-2">Backend</h3>
                    <p class="text-gray-600">PHP 7.4+ with PDO</p>
                </div>
                
                <div class="text-center p-6 bg-gray-50 rounded-xl">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-database text-green-600 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-2">Database</h3>
                    <p class="text-gray-600">MySQL 5.7+ / MariaDB</p>
                </div>
                
                <div class="text-center p-6 bg-gray-50 rounded-xl">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fab fa-html5 text-purple-600 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-2">Frontend</h3>
                    <p class="text-gray-600">HTML5, CSS3, JavaScript</p>
                </div>
                
                <div class="text-center p-6 bg-gray-50 rounded-xl">
                    <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-mobile-alt text-yellow-600 text-2xl"></i>
                    </div>
                    <h3 class="font-bold text-gray-800 mb-2">Design</h3>
                    <p class="text-gray-600">Responsive, Mobile-First</p>
                </div>
            </div>
            
            <div class="mt-12 bg-gradient-to-r from-blue-50 to-purple-50 rounded-2xl p-8">
                <h3 class="text-2xl font-bold text-gray-800 mb-6 text-center">System Requirements</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3">Server Requirements</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• PHP 7.4 or higher</li>
                            <li>• MySQL 5.7+ or MariaDB 10.2+</li>
                            <li>• Apache/Nginx web server</li>
                            <li>• 512MB RAM minimum</li>
                            <li>• 100MB disk space</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3">Browser Support</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• Chrome 70+</li>
                            <li>• Firefox 65+</li>
                            <li>• Safari 12+</li>
                            <li>• Edge 79+</li>
                            <li>• Mobile browsers</li>
                        </ul>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-800 mb-3">Security Features</h4>
                        <ul class="text-sm text-gray-600 space-y-1">
                            <li>• 90%+ Security Score</li>
                            <li>• HTTPS Ready</li>
                            <li>• SQL Injection Protection</li>
                            <li>• XSS Prevention</li>
                            <li>• CSRF Protection</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <!-- <section id="about" class="py-20 bg-gray-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <h2 class="text-4xl font-bold text-gray-800 mb-6">About Our System</h2>
                    <p class="text-lg text-gray-600 mb-6">
                        Our HR & Inventory Management System is designed to streamline business operations 
                        and provide comprehensive management solutions for modern organizations.
                    </p>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="w-6 h-6 bg-primary rounded-full flex items-center justify-center mt-1 mr-4">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Modern Technology</h4>
                                <p class="text-gray-600">Built with modern web technologies for optimal performance and user experience.</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-6 h-6 bg-primary rounded-full flex items-center justify-center mt-1 mr-4">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">User-Friendly Interface</h4>
                                <p class="text-gray-600">Intuitive design that makes complex operations simple and efficient.</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="w-6 h-6 bg-primary rounded-full flex items-center justify-center mt-1 mr-4">
                                <i class="fas fa-check text-white text-xs"></i>
                            </div>
                            <div>
                                <h4 class="font-semibold text-gray-800">Scalable Solution</h4>
                                <p class="text-gray-600">Grows with your business needs and adapts to changing requirements.</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl shadow-xl p-8">
                    <h3 class="text-2xl font-bold text-gray-800 mb-6 text-center">System Statistics</h3>
                    <div class="grid grid-cols-2 gap-6">
                        <div class="text-center">
                            <div class="stats-counter">99.9%</div>
                            <div class="text-gray-600">Uptime</div>
                        </div>
                        <div class="text-center">
                            <div class="stats-counter">24/7</div>
                            <div class="text-gray-600">Support</div>
                        </div>
                        <div class="text-center">
                            <div class="stats-counter">100+</div>
                            <div class="text-gray-600">Features</div>
                        </div>
                        <div class="text-center">
                            <div class="stats-counter">∞</div>
                            <div class="text-gray-600">Scalability</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

    <!-- Contact Section -->
    <!-- <section id="contact" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Get Started Today</h2>
                <p class="text-xl text-gray-600 max-w-3xl mx-auto">
                    Ready to transform your business operations? Contact us or start your free trial today.
                </p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                <div class="text-center">
                    <div class="w-16 h-16 bg-primary bg-opacity-10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-envelope text-primary text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Email Support</h3>
                    <p class="text-gray-600">support@hrmanagement.com</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 bg-primary bg-opacity-10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-phone text-primary text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Phone Support</h3>
                    <p class="text-gray-600">+1 (555) 123-4567</p>
                </div>
                
                <div class="text-center">
                    <div class="w-16 h-16 bg-primary bg-opacity-10 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-clock text-primary text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-800 mb-2">Business Hours</h3>
                    <p class="text-gray-600">Mon-Fri: 9AM-6PM</p>
                </div>
            </div>
            
            <div class="text-center">
                <a href="login.php" class="bg-primary hover:bg-secondary text-white px-12 py-4 rounded-lg font-semibold text-lg transition-colors inline-flex items-center">
                    <i class="fas fa-rocket mr-3"></i>
                    Start Using the System
                </a>
            </div>
        </div>
    </section> -->

    <!-- Footer -->
    <footer class="bg-gray-800 text-white py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center mb-4">
                        <div class="w-10 h-10 bg-gradient-to-r from-primary to-secondary rounded-lg flex items-center justify-center">
                            <i class="fas fa-building text-white text-lg"></i>
                        </div>
                        <span class="ml-3 text-xl font-bold">HR & Inventory Management</span>
                    </div>
                    <p class="text-gray-300 mb-4 max-w-md">
                        Comprehensive management solution for modern businesses. 
                        Streamline operations, track assets, and manage your workforce efficiently.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-300 hover:text-white transition-colors">
                            <i class="fab fa-facebook text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white transition-colors">
                            <i class="fab fa-twitter text-xl"></i>
                        </a>
                        <a href="#" class="text-gray-300 hover:text-white transition-colors">
                            <i class="fab fa-linkedin text-xl"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h3 class="text-lg font-semibold mb-4">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="#features" class="text-gray-300 hover:text-white transition-colors">Features</a></li>
                        <!-- <li><a href="#about" class="text-gray-300 hover:text-white transition-colors">About</a></li>
                        <li><a href="#contact" class="text-gray-300 hover:text-white transition-colors">Contact</a></li> -->
                        <li><a href="login.php" class="text-gray-300 hover:text-white transition-colors">Login</a></li>
                    </ul>
                </div>
                
                <div>
                    <h3 class="text-lg font-semibold mb-4">System Modules</h3>
                    <ul class="space-y-2">
                        <li><span class="text-gray-300">Employee Management</span></li>
                        <li><span class="text-gray-300">Asset Tracking</span></li>
                        <li><span class="text-gray-300">Stock Management</span></li>
                        <li><span class="text-gray-300">Analytics & Reports</span></li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-700 mt-8 pt-8 text-center">
                <p class="text-gray-300">
                    © <?php echo date('Y'); ?> HR & Inventory Management System. All rights reserved.
                </p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script>
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('hidden');
        }

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Close mobile menu when clicking on links
        document.querySelectorAll('#mobile-menu a').forEach(link => {
            link.addEventListener('click', function() {
                document.getElementById('mobile-menu').classList.add('hidden');
            });
        });

        // Add scroll effect to navigation
        window.addEventListener('scroll', function() {
            const nav = document.querySelector('nav');
            if (window.scrollY > 100) {
                nav.classList.add('bg-white', 'shadow-lg');
            } else {
                nav.classList.remove('shadow-lg');
            }
        });
    </script>
</body>
</html>