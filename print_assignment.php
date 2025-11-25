<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();

if (!isset($_GET['id'])) {
    header('Location: assignments.php');
    exit();
}

$assignment_id = (int)$_GET['id'];

// Get assignment details
$db->query("SELECT aa.*, 
            e.first_name_en, e.last_name_en, e.employee_code, e.phone,
            d.name as department_name,
            p.name as position_name,
            a.asset_code, a.name_en as asset_name, a.model, a.serial_number,
            ac.name as category_name,
            av.variant_code, av.color, av.size, av.material,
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
    echo "Assignment not found";
    exit();
}

// Generate QR code URL for public view
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$public_url = $protocol . '://' . $host . dirname($_SERVER['PHP_SELF']) . '/view_assignment.php?id=' . $assignment_id;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Assignment #<?php echo $assignment_id; ?></title>
    <style>
        @page {
            size: 80mm auto;
            margin: 0;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 14px;
            /* font-weight: bold; */
            line-height: 1.5;
            background: white;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            width: 80mm;
            padding: 5mm;
            background: white;
        }
        
        .header {
            text-align: center;
            border-bottom: 2px dashed #000;
            padding-bottom: 5px;
            margin-bottom: 8px;
        }
        
        .company-name {
            font-size: 18px;
            /* font-weight: bold; */
            margin-bottom: 3px;
        }
        
        .title {
            font-size: 16px;
            /* font-weight: bold; */
            margin: 5px 0;
        }
        
        .qr-section {
            text-align: center;
            margin: 8px 0;
            padding: 5px 0;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
        }
        
        .qr-code {
            margin: 5px auto;
        }
        
        .section {
            margin: 8px 0;
        }
        
        .section-title {
            font-weight: bold;
            font-size: 15px;
            margin-bottom: 4px;
            text-decoration: underline;
        }
        
        .row {
            display: flex;
            justify-content: space-between;
            margin: 2px 0;
        }
        
        .label {
            /* font-weight: bold; */
            font-size: 14px;
        }
        
        .value {
            text-align: right;
            /* font-weight: bold; */
            font-size: 14px;
        }
        
        .full-width {
            margin: 2px 0;
        }
        
        .status-badge {
            display: inline-block;
            padding: 2px 6px;
            border: 2px solid #000;
            font-size: 14px;
            /* font-weight: bold; */
        }
        
        .footer {
            margin-top: 10px;
            padding-top: 5px;
            border-top: 2px dashed #000;
            text-align: center;
            font-size: 12px;
            /* font-weight: bold; */
        }
        
        .signature-section {
            margin-top: 10px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            width: 45%;
            text-align: center;
        }
        
        .signature-line {
            border-top: 2px solid #000;
            margin-top: 25px;
            padding-top: 3px;
            font-size: 12px;
            /* font-weight: bold; */
        }
        
        @media print {
            body {
                padding: 0;
                display: block;
            }
            
            .container {
                width: 80mm;
                padding: 5mm;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="no-print" style="text-align: center; margin-bottom: 10px; padding: 10px; background: #f0f0f0;">
            <button onclick="window.print()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; background: #4CAF50; color: white; border: none; border-radius: 4px;">
                <i class="fas fa-print"></i> Print
            </button>
            <button onclick="window.close()" style="padding: 8px 20px; font-size: 14px; cursor: pointer; background: #f44336; color: white; border: none; border-radius: 4px; margin-left: 10px;">
                Close
            </button>
        </div>

        <div class="header">
        <div class="company-name">HR & INVENTORY SYSTEM</div>
        <div>Asset Assignment Receipt</div>
        <div style="font-size: 14px;">ID: #<?php echo $assignment_id; ?></div>
        <div style="font-size: 12px;"><?php echo date('M d, Y h:i A'); ?></div>
    </div>

    <div class="qr-section">
        <div style="font-size: 13px; font-weight: bold; margin-bottom: 3px;">Scan for Details</div>
        <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=<?php echo urlencode($public_url); ?>" 
             alt="QR Code" class="qr-code" width="120" height="120">
        <div style="font-size: 10px; font-weight: bold; margin-top: 3px; word-break: break-all;"><?php echo $public_url; ?></div>
    </div>

    <div class="section">
        <div class="section-title">EMPLOYEE INFORMATION</div>
        <div class="full-width">
            <span class="label">Name:</span> <?php echo htmlspecialchars($assignment['first_name_en'] . ' ' . $assignment['last_name_en']); ?>
        </div>
        <div class="row">
            <span class="label">Code:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['employee_code']); ?></span>
        </div>
        <div class="row">
            <span class="label">Dept:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['department_name'] ?? '-'); ?></span>
        </div>
        <div class="row">
            <span class="label">Position:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['position_name'] ?? '-'); ?></span>
        </div>
        <?php if ($assignment['phone']): ?>
        <div class="row">
            <span class="label">Phone:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['phone']); ?></span>
        </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <div class="section-title">ASSET INFORMATION</div>
        <div class="full-width">
            <span class="label">Name:</span> <?php echo htmlspecialchars($assignment['asset_name']); ?>
        </div>
        <div class="row">
            <span class="label">Code:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['asset_code']); ?></span>
        </div>
        <div class="row">
            <span class="label">Category:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['category_name'] ?? '-'); ?></span>
        </div>
        <?php if ($assignment['model']): ?>
        <div class="row">
            <span class="label">Model:</span>
            <span class="value"><?php echo htmlspecialchars($assignment['model']); ?></span>
        </div>
        <?php endif; ?>
        <?php if ($assignment['serial_number']): ?>
        <div class="full-width" style="font-size: 12px; font-weight: bold;">
            <span class="label">S/N:</span> <?php echo htmlspecialchars($assignment['serial_number']); ?>
        </div>
        <?php endif; ?>
        <?php if ($assignment['variant_code']): ?>
        <div class="full-width" style="font-size: 13px; margin-top: 3px; padding-top: 3px; border-top: 1px dotted #000;">
            <span class="label">Variant:</span> <?php echo htmlspecialchars($assignment['variant_code']); ?>
            <?php if ($assignment['color'] || $assignment['size']): ?>
            <br><span style="margin-left: 10px; font-weight: bold;">
                <?php 
                $variant_details = [];
                if ($assignment['color']) $variant_details[] = $assignment['color'];
                if ($assignment['size']) $variant_details[] = 'Size: ' . $assignment['size'];
                if ($assignment['material']) $variant_details[] = $assignment['material'];
                echo htmlspecialchars(implode(', ', $variant_details));
                ?>
            </span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="section">
        <div class="section-title">ASSIGNMENT DETAILS</div>
        <div class="row">
            <span class="label">Quantity:</span>
            <span class="value" style="font-weight: bold; font-size: 16px;"><?php echo $assignment['quantity']; ?></span>
        </div>
        <div class="row">
            <span class="label">Status:</span>
            <span class="value status-badge"><?php echo strtoupper($assignment['status']); ?></span>
        </div>
        <div class="row">
            <span class="label">Assigned:</span>
            <span class="value"><?php echo date('M d, Y', strtotime($assignment['assignment_date'])); ?></span>
        </div>
        <?php if ($assignment['expected_return_date']): ?>
        <div class="row">
            <span class="label">Expected Return:</span>
            <span class="value"><?php echo date('M d, Y', strtotime($assignment['expected_return_date'])); ?></span>
        </div>
        <?php endif; ?>
        <?php if ($assignment['actual_return_date']): ?>
        <div class="row">
            <span class="label">Returned:</span>
            <span class="value"><?php echo date('M d, Y', strtotime($assignment['actual_return_date'])); ?></span>
        </div>
        <?php endif; ?>
        <div class="row">
            <span class="label">Condition:</span>
            <span class="value"><?php echo $assignment['condition_on_assignment']; ?></span>
        </div>
        <?php if ($assignment['condition_on_return']): ?>
        <div class="row">
            <span class="label">Return Condition:</span>
            <span class="value"><?php echo $assignment['condition_on_return']; ?></span>
        </div>
        <?php endif; ?>
        <div class="full-width" style="font-size: 12px; font-weight: bold; margin-top: 3px;">
            <span class="label">Assigned By:</span> <?php echo htmlspecialchars($assignment['assigned_by_first'] . ' ' . $assignment['assigned_by_last']); ?>
        </div>
    </div>

    <?php if ($assignment['notes']): ?>
    <div class="section">
        <div class="section-title">NOTES</div>
        <div style="font-size: 12px; font-weight: bold; white-space: pre-wrap;"><?php echo htmlspecialchars($assignment['notes']); ?></div>
    </div>
    <?php endif; ?>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">Employee Signature</div>
        </div>
        <div class="signature-box">
            <div class="signature-line">Authorized By</div>
        </div>
    </div>

    <div class="footer">
        <div>This is a computer-generated document.</div>
        <div>Please keep this receipt for your records.</div>
        <div style="margin-top: 3px;">Printed: <?php echo date('M d, Y h:i A'); ?></div>
    </div>
    </div>

    <script>
        // Auto-print when page loads
        window.onload = function() {
            // Small delay to ensure QR code loads
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
