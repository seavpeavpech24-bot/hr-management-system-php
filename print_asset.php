<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();

if (!isset($_GET['id'])) {
    header('Location: inventory.php');
    exit();
}

$asset_id = (int)$_GET['id'];

// Get asset details
$db->query("SELECT a.*, 
            ac.name as category_name, ac.code as category_code,
            b.name as branch_name, b.code as branch_code,
            (SELECT COUNT(*) FROM asset_assignments aa WHERE aa.asset_id = a.id AND aa.status = 'Assigned') as active_assignments
            FROM assets a
            LEFT JOIN asset_categories ac ON a.category_id = ac.id
            LEFT JOIN branches b ON a.branch_id = b.id
            WHERE a.id = :id");
$db->bind(':id', $asset_id);
$asset = $db->single();

if (!$asset) {
    echo "Asset not found";
    exit();
}

// Get variants - using same pattern as asset_details.php
$db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id ORDER BY id");
$db->bind(':asset_id', $asset_id);
$variants = $db->resultset();

// Ensure $variants is always an array (in case resultset() returns null)
if (!is_array($variants)) {
    $variants = [];
}

// Get all assignments with employee details
$db->query("SELECT aa.*, 
            e.first_name_en, e.last_name_en, e.employee_code, e.phone,
            d.name as department_name,
            p.name as position_name,
            av.variant_code, av.color, av.size, av.material, av.gender
            FROM asset_assignments aa
            JOIN employees e ON aa.employee_id = e.id
            LEFT JOIN departments d ON e.department_id = d.id
            LEFT JOIN positions p ON e.position_id = p.id
            LEFT JOIN asset_variants av ON aa.variant_id = av.id
            WHERE aa.asset_id = :asset_id AND aa.status = 'Assigned'
            ORDER BY e.first_name_en, e.last_name_en");
$db->bind(':asset_id', $asset_id);
$assignments = $db->resultset();

// Calculate statistics
$total_assigned = $asset['total_quantity'] - $asset['available_quantity'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Asset Info - <?php echo htmlspecialchars($asset['asset_code']); ?></title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            font-size: 11pt;
            line-height: 1.4;
            color: #000;
            background: white;
        }
        
        .container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 10mm;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #000;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        
        .company-name {
            font-size: 20pt;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .report-title {
            font-size: 16pt;
            font-weight: bold;
            margin: 5px 0;
        }
        
        .report-date {
            font-size: 10pt;
            color: #666;
        }
        
        .section {
            margin: 15px 0;
            page-break-inside: avoid;
        }
        
        .section-title {
            font-size: 13pt;
            font-weight: bold;
            background: #f0f0f0;
            padding: 8px 10px;
            border-left: 4px solid #333;
            margin-bottom: 10px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px 20px;
            margin-bottom: 10px;
        }
        
        .info-item {
            display: flex;
            padding: 5px 0;
        }
        
        .info-label {
            font-weight: bold;
            min-width: 140px;
            color: #333;
        }
        
        .info-value {
            color: #000;
        }
        
        .stats-box {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 15px 0;
        }
        
        .stat-card {
            border: 2px solid #333;
            padding: 15px;
            text-align: center;
        }
        
        .stat-label {
            font-size: 10pt;
            color: #666;
            margin-bottom: 5px;
        }
        
        .stat-value {
            font-size: 24pt;
            font-weight: bold;
            color: #000;
        }
        
        .stat-sublabel {
            font-size: 9pt;
            color: #666;
            margin-top: 3px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }
        
        th {
            background: #333;
            color: white;
            padding: 8px;
            text-align: left;
            font-size: 10pt;
            font-weight: bold;
        }
        
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #ddd;
            font-size: 10pt;
        }
        
        tr:nth-child(even) {
            background: #f9f9f9;
        }
        
        .variant-badge {
            display: inline-block;
            padding: 2px 6px;
            background: #e0e0e0;
            border-radius: 3px;
            font-size: 9pt;
            margin: 2px;
        }
        
        .no-data {
            text-align: center;
            padding: 20px;
            color: #999;
            font-style: italic;
        }
        
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 2px solid #000;
            text-align: center;
            font-size: 9pt;
            color: #666;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #45a049;
        }
        
        .close-button {
            position: fixed;
            top: 20px;
            right: 140px;
            padding: 12px 24px;
            background: #f44336;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        
        .close-button:hover {
            background: #da190b;
        }
        
        @media print {
            .print-button,
            .close-button {
                display: none;
            }
            
            body {
                background: white;
            }
            
            .container {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">
        🖨️ Print Report
    </button>
    <button class="close-button" onclick="window.close()">
        ✕ Close
    </button>

    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="company-name">HR & INVENTORY SYSTEM</div>
            <div class="report-title">Asset Information Report</div>
            <div class="report-date">Generated: <?php echo date('F d, Y h:i A'); ?></div>
        </div>

        <!-- Asset Basic Information -->
        <div class="section">
            <div class="section-title">ASSET DETAILS</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Asset Code:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['asset_code']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Asset Name:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['name_en']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Category:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['category_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Branch:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['branch_name']); ?></span>
                </div>
                <?php if ($asset['model']): ?>
                <div class="info-item">
                    <span class="info-label">Model:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['model']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($asset['serial_number']): ?>
                <div class="info-item">
                    <span class="info-label">Serial Number:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['serial_number']); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($asset['manufacturer']): ?>
                <div class="info-item">
                    <span class="info-label">Manufacturer:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['manufacturer']); ?></span>
                </div>
                <?php endif; ?>
                <div class="info-item">
                    <span class="info-label">Status:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['status']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Condition:</span>
                    <span class="info-value"><?php echo htmlspecialchars($asset['condition_status']); ?></span>
                </div>
            </div>
            <?php if ($asset['description']): ?>
            <div class="info-item" style="margin-top: 10px;">
                <span class="info-label">Description:</span>
                <span class="info-value"><?php echo nl2br(htmlspecialchars($asset['description'])); ?></span>
            </div>
            <?php endif; ?>
        </div>

        <!-- Quantity Statistics -->
        <div class="section">
            <div class="section-title">QUANTITY OVERVIEW</div>
            <div class="stats-box">
                <div class="stat-card">
                    <div class="stat-label">Total Quantity</div>
                    <div class="stat-value"><?php echo $asset['total_quantity']; ?></div>
                    <div class="stat-sublabel">All Units</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Assigned</div>
                    <div class="stat-value"><?php echo $total_assigned; ?></div>
                    <div class="stat-sublabel"><?php echo $asset['active_assignments']; ?> Assignment(s)</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Available</div>
                    <div class="stat-value"><?php echo $asset['available_quantity']; ?></div>
                    <div class="stat-sublabel">Ready to Assign</div>
                </div>
            </div>
        </div>

        <!-- Variants Section -->
        <?php if (!empty($variants)): ?>
        <div class="section">
            <div class="section-title">ASSET VARIANTS (<?php echo count($variants); ?> Variants)</div>
            <table>
                <thead>
                    <tr>
                        <th>Variant Code</th>
                        <th>Color</th>
                        <th>Size</th>
                        <th>Material</th>
                        <th>Gender</th>
                        <th>Total Qty</th>
                        <th>Available</th>
                        <th>Status</th>
                        <th>Condition</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($variants as $variant): ?>
                    <tr>
                        <td style="font-family: monospace; font-weight: bold;"><?php echo htmlspecialchars($variant['variant_code']); ?></td>
                        <td><?php echo htmlspecialchars($variant['color'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($variant['size'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($variant['material'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($variant['gender'] ?? '-'); ?></td>
                        <td><strong><?php echo $variant['total_quantity']; ?></strong></td>
                        <td><strong><?php echo $variant['available_quantity']; ?></strong></td>
                        <td><?php echo htmlspecialchars($variant['status']); ?></td>
                        <td><?php echo htmlspecialchars($variant['condition_status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Assigned Employees Section -->
        <div class="section">
            <div class="section-title">ASSIGNED TO EMPLOYEES (<?php echo count($assignments); ?> Assignment(s))</div>
            <?php if (!empty($assignments)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Employee</th>
                        <th>Code</th>
                        <th>Department</th>
                        <th>Position</th>
                        <th>Variant Details</th>
                        <th>Qty</th>
                        <th>Assigned Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?></strong></td>
                        <td style="font-family: monospace;"><?php echo htmlspecialchars($assignment['employee_code']); ?></td>
                        <td><?php echo htmlspecialchars($assignment['department_name'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($assignment['position_name'] ?? '-'); ?></td>
                        <td>
                            <?php if ($assignment['variant_code']): ?>
                                <div style="font-family: monospace; font-weight: bold; margin-bottom: 3px;">
                                    <?php echo htmlspecialchars($assignment['variant_code']); ?>
                                </div>
                                <?php if ($assignment['color']): ?>
                                    <span class="variant-badge">🎨 <?php echo htmlspecialchars($assignment['color']); ?></span>
                                <?php endif; ?>
                                <?php if ($assignment['size']): ?>
                                    <span class="variant-badge">📏 <?php echo htmlspecialchars($assignment['size']); ?></span>
                                <?php endif; ?>
                                <?php if ($assignment['material']): ?>
                                    <span class="variant-badge">🧵 <?php echo htmlspecialchars($assignment['material']); ?></span>
                                <?php endif; ?>
                                <?php if ($assignment['gender']): ?>
                                    <span class="variant-badge">👤 <?php echo htmlspecialchars($assignment['gender']); ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span style="color: #999; font-style: italic;">No variant specified</span>
                            <?php endif; ?>
                        </td>
                        <td><strong><?php echo $assignment['quantity']; ?></strong></td>
                        <td><?php echo date('M d, Y', strtotime($assignment['assignment_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="no-data">
                No active assignments for this asset
            </div>
            <?php endif; ?>
        </div>

        <!-- Summary Section -->
        <div class="section">
            <div class="section-title">SUMMARY</div>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Total Variants:</span>
                    <span class="info-value"><?php echo count($variants); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Total Assignments:</span>
                    <span class="info-value"><?php echo count($assignments); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Utilization Rate:</span>
                    <span class="info-value">
                        <?php 
                        $utilization = $asset['total_quantity'] > 0 
                            ? round(($total_assigned / $asset['total_quantity']) * 100, 1) 
                            : 0;
                        echo $utilization . '%';
                        ?>
                    </span>
                </div>
                <div class="info-item">
                    <span class="info-label">Report Generated By:</span>
                    <span class="info-value"><?php echo htmlspecialchars(getCurrentUser()['username']); ?></span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div><strong>HR & Inventory Management System</strong></div>
            <div>This is a computer-generated report</div>
            <div>Printed: <?php echo date('F d, Y h:i A'); ?></div>
        </div>
    </div>

    <script>
        // Auto-print when page loads (optional)
        // window.onload = function() {
        //     setTimeout(function() {
        //         window.print();
        //     }, 500);
        // };
    </script>
</body>
</html>
