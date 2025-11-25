<?php
// Public view - no login required
require_once 'config/database.php';
require_once 'includes/functions.php';

// Start session for flash messages only
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$db = new Database();

if (!isset($_GET['id'])) {
    header('Location: login.php');
    exit();
}

$assignment_id = (int)$_GET['id'];

// Get assignment details
$db->query("SELECT aa.*, 
            e.first_name_en, e.last_name_en, e.employee_code,
            d.name as department_name,
            p.name as position_name,
            a.asset_code, a.name_en as asset_name, a.name_kh as asset_name_kh, a.model, a.serial_number,
            a.image_url,
            ac.name as category_name,
            av.variant_code, av.color, av.size, av.material, av.gender,
            b.name as branch_name,
            assigner.first_name_en as assigned_by_first, assigner.last_name_en as assigned_by_last
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id 
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            JOIN assets a ON aa.asset_id = a.id
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            LEFT JOIN branches b ON a.branch_id = b.id
            LEFT JOIN employees assigner ON aa.assigned_by = assigner.id
            WHERE aa.id = :id");
$db->bind(':id', $assignment_id);
$assignment = $db->single();

if (!$assignment) {
    $error_message = "Assignment not found";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Details - #<?php echo $assignment_id; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
        }
        .status-assigned { background-color: #DBEAFE; color: #1E40AF; }
        .status-returned { background-color: #D1FAE5; color: #065F46; }
        .status-overdue { background-color: #FED7AA; color: #9A3412; }
        .status-lost { background-color: #FEE2E2; color: #991B1B; }
        .condition-new { background-color: #DBEAFE; color: #1E40AF; }
        .condition-good { background-color: #D1FAE5; color: #065F46; }
        .condition-fair { background-color: #FEF3C7; color: #92400E; }
        .condition-poor { background-color: #FED7AA; color: #9A3412; }
        .condition-damaged { background-color: #FEE2E2; color: #991B1B; }
        
        /* Mobile optimizations */
        @media (max-width: 640px) {
            .status-badge {
                font-size: 0.7rem;
                padding: 0.2rem 0.6rem;
            }
        }
        
        /* Smooth scrolling */
        html {
            scroll-behavior: smooth;
        }
        
        /* Touch-friendly buttons */
        button, a {
            -webkit-tap-highlight-color: transparent;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-blue-50 to-indigo-100 min-h-screen">
    <div class="container mx-auto px-3 sm:px-4 py-4 sm:py-8 max-w-4xl">
        <?php if (isset($error_message)): ?>
        <!-- Error State -->
        <div class="bg-white rounded-2xl shadow-xl p-8 text-center">
            <div class="text-red-500 text-6xl mb-4">
                <i class="fas fa-exclamation-circle"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800 mb-2">Assignment Not Found</h1>
            <p class="text-gray-600 mb-6"><?php echo $error_message; ?></p>
            <a href="login.php" class="inline-block bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg">
                Go to Login
            </a>
        </div>
        <?php else: ?>
        
        <!-- Header Card -->
        <div class="bg-white rounded-xl sm:rounded-2xl shadow-xl overflow-hidden mb-4 sm:mb-6">
            <div class="bg-gradient-to-r from-blue-600 to-indigo-600 text-white p-4 sm:p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex-1">
                        <h1 class="text-xl sm:text-2xl md:text-3xl font-bold mb-1 sm:mb-2">Asset Assignment</h1>
                        <p class="text-sm sm:text-base text-blue-100">Assignment ID: #<?php echo $assignment_id; ?></p>
                    </div>
                    <div class="flex items-center">
                        <span class="status-badge <?php echo 'status-' . strtolower($assignment['status']); ?>">
                            <?php echo $assignment['status']; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <!-- Quick Info Bar -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4 p-4 sm:p-6 bg-gray-50 border-b">
                <div class="text-center p-2">
                    <div class="text-xl sm:text-2xl font-bold text-blue-600"><?php echo $assignment['quantity']; ?></div>
                    <div class="text-xs sm:text-sm text-gray-600 mt-1">Quantity</div>
                </div>
                <div class="text-center p-2">
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 break-words"><?php echo date('M d, Y', strtotime($assignment['assignment_date'])); ?></div>
                    <div class="text-xs sm:text-sm text-gray-600 mt-1">Assigned</div>
                </div>
                <?php if ($assignment['expected_return_date']): ?>
                <div class="text-center p-2">
                    <div class="text-xs sm:text-sm font-semibold text-gray-800 break-words"><?php echo date('M d, Y', strtotime($assignment['expected_return_date'])); ?></div>
                    <div class="text-xs sm:text-sm text-gray-600 mt-1">Expected Return</div>
                </div>
                <?php endif; ?>
                <div class="text-center p-2">
                    <span class="status-badge <?php echo 'condition-' . strtolower($assignment['condition_on_assignment']); ?>">
                        <?php echo $assignment['condition_on_assignment']; ?>
                    </span>
                    <div class="text-xs sm:text-sm text-gray-600 mt-1">Condition</div>
                </div>
            </div>
        </div>

        <!-- Asset Image -->
        <?php if ($assignment['image_url'] && file_exists($assignment['image_url'])): ?>
        <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mb-4 sm:mb-6">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-purple-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                    <i class="fas fa-image text-purple-600 text-sm sm:text-base"></i>
                </div>
                <span class="text-base sm:text-xl">Asset Image</span>
            </h2>
            <div class="relative group">
                <img src="<?php echo htmlspecialchars($assignment['image_url']); ?>" 
                     alt="<?php echo htmlspecialchars($assignment['asset_name']); ?>" 
                     class="w-full rounded-lg border cursor-pointer hover:opacity-90 transition active:opacity-75"
                     onclick="openImageModal(this.src)">
                <div class="absolute top-2 right-2 sm:opacity-0 sm:group-hover:opacity-100 transition">
                    <button onclick="openImageModal('<?php echo htmlspecialchars($assignment['image_url']); ?>')" 
                            class="bg-white rounded-full p-2 sm:p-2.5 shadow-lg hover:bg-gray-100 active:bg-gray-200">
                        <i class="fas fa-expand text-gray-700 text-sm"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <!-- Employee Information -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                    <div class="w-8 h-8 sm:w-10 sm:h-10 bg-blue-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                        <i class="fas fa-user text-blue-600 text-sm sm:text-base"></i>
                    </div>
                    <span class="text-base sm:text-xl">Employee</span>
                </h2>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Name</label>
                        <p class="font-semibold text-gray-800 text-base sm:text-lg break-words">
                            <?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?>
                        </p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="text-xs sm:text-sm text-gray-500 block mb-1">Employee Code</label>
                            <p class="font-medium text-gray-800 text-sm sm:text-base"><?php echo htmlspecialchars($assignment['employee_code']); ?></p>
                        </div>
                        <div>
                            <label class="text-xs sm:text-sm text-gray-500 block mb-1">Department</label>
                            <p class="font-medium text-gray-800 text-sm sm:text-base break-words"><?php echo htmlspecialchars($assignment['department_name'] ?? '-'); ?></p>
                        </div>
                    </div>
                    <?php if ($assignment['position_name']): ?>
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Position</label>
                        <p class="font-medium text-gray-800 text-sm sm:text-base break-words"><?php echo htmlspecialchars($assignment['position_name']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Asset Information -->
            <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6">
                <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                    <div class="w-8 h-8 sm:w-10 sm:h-10 bg-purple-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                        <i class="fas fa-box text-purple-600 text-sm sm:text-base"></i>
                    </div>
                    <span class="text-base sm:text-xl">Asset</span>
                </h2>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Asset Name</label>
                        <p class="font-semibold text-gray-800 text-base sm:text-lg break-words"><?php echo htmlspecialchars($assignment['asset_name']); ?></p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="text-xs sm:text-sm text-gray-500 block mb-1">Asset Code</label>
                            <p class="font-medium text-gray-800 text-sm sm:text-base"><?php echo htmlspecialchars($assignment['asset_code']); ?></p>
                        </div>
                        <div>
                            <label class="text-xs sm:text-sm text-gray-500 block mb-1">Category</label>
                            <p class="font-medium text-gray-800 text-sm sm:text-base break-words"><?php echo htmlspecialchars($assignment['category_name'] ?? '-'); ?></p>
                        </div>
                    </div>
                    <?php if ($assignment['model']): ?>
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Model</label>
                        <p class="font-medium text-gray-800 text-sm sm:text-base break-words"><?php echo htmlspecialchars($assignment['model']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($assignment['serial_number']): ?>
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Serial Number</label>
                        <p class="font-mono text-xs sm:text-sm text-gray-800 break-all"><?php echo htmlspecialchars($assignment['serial_number']); ?></p>
                    </div>
                    <?php endif; ?>
                    <?php if ($assignment['branch_name']): ?>
                    <div>
                        <label class="text-xs sm:text-sm text-gray-500 block mb-1">Branch</label>
                        <p class="font-medium text-gray-800 text-sm sm:text-base break-words"><?php echo htmlspecialchars($assignment['branch_name']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Variant Details -->
        <?php if ($assignment['variant_code']): ?>
        <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mt-4 sm:mt-6">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-indigo-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                    <i class="fas fa-layer-group text-indigo-600 text-sm sm:text-base"></i>
                </div>
                <span class="text-base sm:text-xl">Variant Details</span>
            </h2>
            <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg p-3 sm:p-4">
                <p class="font-mono font-semibold text-gray-800 mb-3 text-sm sm:text-base break-all"><?php echo htmlspecialchars($assignment['variant_code']); ?></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3 text-xs sm:text-sm">
                    <?php if ($assignment['color']): ?>
                    <div class="bg-white bg-opacity-50 rounded p-2">
                        <span class="text-gray-500 block sm:inline">Color:</span>
                        <span class="font-medium text-gray-800 sm:ml-1 block sm:inline break-words"><?php echo htmlspecialchars($assignment['color']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($assignment['size']): ?>
                    <div class="bg-white bg-opacity-50 rounded p-2">
                        <span class="text-gray-500 block sm:inline">Size:</span>
                        <span class="font-medium text-gray-800 sm:ml-1 block sm:inline break-words"><?php echo htmlspecialchars($assignment['size']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($assignment['material']): ?>
                    <div class="bg-white bg-opacity-50 rounded p-2">
                        <span class="text-gray-500 block sm:inline">Material:</span>
                        <span class="font-medium text-gray-800 sm:ml-1 block sm:inline break-words"><?php echo htmlspecialchars($assignment['material']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($assignment['gender']): ?>
                    <div class="bg-white bg-opacity-50 rounded p-2">
                        <span class="text-gray-500 block sm:inline">Gender:</span>
                        <span class="font-medium text-gray-800 sm:ml-1 block sm:inline break-words"><?php echo htmlspecialchars($assignment['gender']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Assignment Timeline -->
        <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mt-4 sm:mt-6">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-green-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                    <i class="fas fa-clock text-green-600 text-sm sm:text-base"></i>
                </div>
                <span class="text-base sm:text-xl">Timeline</span>
            </h2>
            <div class="space-y-3 sm:space-y-4">
                <!-- Assigned -->
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-10 h-10 sm:w-12 sm:h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-plus text-blue-600 text-sm sm:text-base"></i>
                    </div>
                    <div class="ml-3 sm:ml-4 flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm sm:text-base">Asset Assigned</p>
                        <p class="text-xs sm:text-sm text-gray-600 break-words"><?php echo date('F d, Y', strtotime($assignment['assignment_date'])); ?></p>
                        <p class="text-xs text-gray-500 mt-1 break-words">
                            Assigned by: <?php echo htmlspecialchars($assignment['assigned_by_first'] . ' ' . $assignment['assigned_by_last']); ?>
                        </p>
                    </div>
                </div>

                <?php if ($assignment['expected_return_date']): ?>
                <!-- Expected Return -->
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-10 h-10 sm:w-12 sm:h-12 bg-yellow-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-calendar-alt text-yellow-600 text-sm sm:text-base"></i>
                    </div>
                    <div class="ml-3 sm:ml-4 flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm sm:text-base">Expected Return Date</p>
                        <p class="text-xs sm:text-sm text-gray-600 break-words"><?php echo date('F d, Y', strtotime($assignment['expected_return_date'])); ?></p>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($assignment['actual_return_date']): ?>
                <!-- Returned -->
                <div class="flex items-start">
                    <div class="flex-shrink-0 w-10 h-10 sm:w-12 sm:h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-check text-green-600 text-sm sm:text-base"></i>
                    </div>
                    <div class="ml-3 sm:ml-4 flex-1 min-w-0">
                        <p class="font-semibold text-gray-800 text-sm sm:text-base">Asset Returned</p>
                        <p class="text-xs sm:text-sm text-gray-600 break-words"><?php echo date('F d, Y', strtotime($assignment['actual_return_date'])); ?></p>
                        <?php if ($assignment['condition_on_return']): ?>
                        <p class="text-xs text-gray-500 mt-1">
                            Return Condition: 
                            <span class="status-badge <?php echo 'condition-' . strtolower($assignment['condition_on_return']); ?>">
                                <?php echo $assignment['condition_on_return']; ?>
                            </span>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notes -->
        <?php if ($assignment['notes']): ?>
        <div class="bg-white rounded-xl shadow-lg p-4 sm:p-6 mt-4 sm:mt-6">
            <h2 class="text-lg sm:text-xl font-bold text-gray-800 mb-3 sm:mb-4 flex items-center">
                <div class="w-8 h-8 sm:w-10 sm:h-10 bg-yellow-100 rounded-full flex items-center justify-center mr-2 sm:mr-3 flex-shrink-0">
                    <i class="fas fa-sticky-note text-yellow-600 text-sm sm:text-base"></i>
                </div>
                <span class="text-base sm:text-xl">Notes</span>
            </h2>
            <div class="bg-gray-50 rounded-lg p-3 sm:p-4 text-gray-700 text-sm sm:text-base whitespace-pre-wrap break-words">
                <?php echo htmlspecialchars($assignment['notes']); ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="text-center mt-6 sm:mt-8 text-gray-600 text-xs sm:text-sm px-4">
            <p>This is a public view of assignment details.</p>
            <p class="mt-2 break-words">Last updated: <?php echo date('F d, Y h:i A', strtotime($assignment['updated_at'])); ?></p>
            <div class="mt-4">
                <a href="login.php" class="inline-block text-blue-600 hover:text-blue-800 active:text-blue-900 font-medium py-2 px-4 rounded-lg hover:bg-blue-50 active:bg-blue-100 transition">
                    <i class="fas fa-sign-in-alt mr-1"></i>Login to System
                </a>
            </div>
        </div>

        <?php endif; ?>
    </div>

    <!-- Image Modal -->
    <div id="image-modal" class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-90 hidden z-50 p-2 sm:p-4" onclick="closeImageModal()">
        <div class="relative w-full h-full flex items-center justify-center">
            <button onclick="closeImageModal()" class="absolute top-2 right-2 sm:top-4 sm:right-4 bg-white rounded-full p-2 sm:p-3 shadow-lg hover:bg-gray-100 active:bg-gray-200 z-10">
                <i class="fas fa-times text-gray-700 text-sm sm:text-base"></i>
            </button>
            <img id="modal-image" src="" alt="Asset Image" class="max-w-full max-h-full object-contain rounded-lg" onclick="event.stopPropagation()">
        </div>
    </div>

    <script>
        function openImageModal(src) {
            const modal = document.getElementById('image-modal');
            const img = document.getElementById('modal-image');
            img.src = src;
            modal.classList.remove('hidden');
            // Prevent body scroll when modal is open
            document.body.style.overflow = 'hidden';
        }

        function closeImageModal() {
            const modal = document.getElementById('image-modal');
            modal.classList.add('hidden');
            // Restore body scroll
            document.body.style.overflow = '';
        }

        // Close modal on escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeImageModal();
            }
        });

        // Prevent zoom on double tap for iOS
        let lastTouchEnd = 0;
        document.addEventListener('touchend', function(event) {
            const now = Date.now();
            if (now - lastTouchEnd <= 300) {
                event.preventDefault();
            }
            lastTouchEnd = now;
        }, false);
    </script>
</body>
</html>
