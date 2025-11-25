<?php
require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

// Require login
requireLogin();

$db = new Database();
$current_user = getCurrentUser();

// Get inventory item ID from URL
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$item_id) {
    header('Location: inventory.php');
    exit();
}

// Get inventory item details with assignment info
$db->query("SELECT i.*, 
                   a.emp_id, a.issue_date, a.return_date, a.condition_on_issue,
                   e.name as assigned_to_name, e.emp_code as assigned_to_code
            FROM inventory_items i 
            LEFT JOIN assignments a ON i.id = a.asset_id AND a.status = 'assigned'
            LEFT JOIN employees e ON a.emp_id = e.emp_id
            WHERE i.id = :id");
$db->bind(':id', $item_id);
$item = $db->single();

if (!$item) {
    setFlashMessage('error', 'Inventory item not found');
    header('Location: inventory.php');
    exit();
}

// Generate QR code URL for viewing details
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']);
$qr_url = $base_url . '/view_inventory.php?code=' . urlencode($item['asset_code']);

// Log the print action
logAudit($db, $current_user['id'], 'PRINT', 'INVENTORY', "Printed label for asset: " . $item['name'] . " (" . $item['asset_code'] . ")");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Inventory Label - <?php echo htmlspecialchars($item['name']); ?></title>
    <style>
        /* 80mm thermal paper styles - Enhanced for more content */
        @page {
            size: 80mm auto;
            margin: 1mm;
        }
        
        @media print {
            body {
                margin: 0;
                padding: 0;
                font-family: 'Arial', sans-serif;
                font-size: 11px;
                line-height: 1.4;
                color: #000;
                background: #fff;
            }
            
            .no-print {
                display: none !important;
            }
            
            .print-container {
                width: 78mm;
                margin: 0 auto;
                padding: 2mm;
                border: none;
            }
        }
        
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background: #f5f5f5;
        }
        
        .print-container {
            width: 80mm;
            margin: 0 auto;
            background: white;
            padding: 3mm;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 2mm;
            margin-bottom: 2mm;
        }
        
        .company-name {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 1mm;
        }
        
        .label-title {
            font-size: 12px;
            margin-bottom: 1mm;
        }
        
        .qr-section {
            text-align: center;
            margin: 3mm 0;
        }
        
        .qr-code {
            margin: 2mm 0;
        }
        
        .asset-code {
            font-weight: bold;
            font-size: 13px;
            margin: 3mm 0;
            text-align: center;
            border: 2px solid #000;
            padding: 2mm;
            background: #f0f0f0;
        }
        
        .section-title {
            font-weight: bold;
            font-size: 11px;
            margin: 3mm 0 2mm 0;
            padding-bottom: 1mm;
            border-bottom: 1px solid #ccc;
            text-transform: uppercase;
        }
        
        .details {
            font-size: 10px;
            line-height: 1.3;
        }
        
        .detail-row {
            margin-bottom: 1mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        
        .detail-label {
            font-weight: bold;
            width: 40%;
            flex-shrink: 0;
        }
        
        .detail-value {
            width: 58%;
            word-wrap: break-word;
            text-align: right;
        }
        
        .assignment-section {
            background: #f8f8f8;
            padding: 2mm;
            margin: 2mm 0;
            border: 1px solid #ddd;
        }
        
        .footer {
            border-top: 1px solid #000;
            padding-top: 2mm;
            margin-top: 3mm;
            text-align: center;
            font-size: 9px;
        }
        
        .print-buttons {
            text-align: center;
            margin: 20px 0;
        }
        
        .btn {
            background: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            margin: 0 5px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            background: #0056b3;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        .preview-note {
            text-align: center;
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="no-print preview-note">
        <p><strong>Print Preview</strong> - This label is optimized for 80mm thermal paper</p>
    </div>
    
    <div class="no-print print-buttons">
        <button onclick="window.print()" class="btn">
            <i class="fas fa-print"></i> Print Label
        </button>
        <a href="inventory.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Inventory
        </a>
        <button onclick="printMultiple()" class="btn btn-secondary">
            <i class="fas fa-copy"></i> Print Multiple
        </button>
    </div>
    
    <div class="print-container">
        <!-- Header -->
        <div class="header">
            <div class="company-name">HR & INVENTORY SYSTEM</div>
            <div class="label-title">ASSET LABEL</div>
        </div>
        
        <!-- QR Code Section -->
        <div class="qr-section">
            <div class="qr-code">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&format=png&ecc=M&data=<?php echo urlencode($qr_url); ?>" 
                     alt="QR Code for <?php echo htmlspecialchars($item['asset_code']); ?>" 
                     style="width: 35mm; height: 35mm; image-rendering: pixelated;">
            </div>
            <div style="font-size: 9px; margin-top: 1mm; color: #666;">Scan for full details</div>
        </div>
        
        <!-- Asset Code -->
        <div class="asset-code">
            <?php echo htmlspecialchars($item['asset_code']); ?>
        </div>
        
        <!-- Asset Information Section -->
        <div class="section-title">Asset Information</div>
        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Asset Code:</span>
                <span class="detail-value"><?php echo htmlspecialchars($item['asset_code']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Name:</span>
                <span class="detail-value"><?php echo htmlspecialchars($item['name']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Category:</span>
                <span class="detail-value"><?php echo htmlspecialchars($item['category'] ?: 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Serial Number:</span>
                <span class="detail-value"><?php echo htmlspecialchars($item['serial_no'] ?: 'N/A'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Model:</span>
                <span class="detail-value"><?php echo htmlspecialchars($item['model'] ?: 'N/A'); ?></span>
            </div>
        </div>
        
        <!-- Purchase & Status Section -->
        <div class="section-title">Purchase & Status</div>
        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Purchase Date:</span>
                <span class="detail-value"><?php echo $item['purchase_date'] ? date('Y-m-d', strtotime($item['purchase_date'])) : 'N/A'; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Cost:</span>
                <span class="detail-value">$<?php echo number_format($item['cost'] ?: 0, 2); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Condition:</span>
                <span class="detail-value"><?php echo ucfirst(str_replace('_', ' ', $item['condition'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value"><?php echo ucfirst($item['status']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Created:</span>
                <span class="detail-value"><?php echo date('Y-m-d H:i:s', strtotime($item['created_at'])); ?></span>
            </div>
        </div>
        
        <!-- Assignment Information (if assigned) -->
        <?php if ($item['assigned_to_name']): ?>
        <div class="section-title">Assignment Information</div>
        <div class="assignment-section">
            <div class="details">
                <div class="detail-row">
                    <span class="detail-label">Assigned To:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($item['assigned_to_name']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Employee Code:</span>
                    <span class="detail-value"><?php echo htmlspecialchars($item['assigned_to_code']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Issue Date:</span>
                    <span class="detail-value"><?php echo date('Y-m-d', strtotime($item['issue_date'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Issue Condition:</span>
                    <span class="detail-value"><?php echo ucfirst($item['condition_on_issue']); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Additional Information -->
        <?php if ($item['others']): ?>
        <div class="section-title">Additional Information</div>
        <div class="details">
            <div style="font-size: 10px; line-height: 1.4; word-wrap: break-word;">
                <?php echo nl2br(htmlspecialchars($item['others'])); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Footer -->
        <div class="footer">
            <div>Printed: <?php echo date('d/m/Y H:i'); ?></div>
            <div>By: <?php echo htmlspecialchars($current_user['username']); ?></div>
        </div>
    </div>
    
    <!-- Multiple Print Modal -->
    <div id="multipleModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;" class="no-print">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 8px; min-width: 300px;">
            <h3>Print Multiple Labels</h3>
            <p>How many copies would you like to print?</p>
            <input type="number" id="copyCount" value="1" min="1" max="10" style="width: 60px; padding: 5px; margin: 10px 0;">
            <div style="margin-top: 15px;">
                <button onclick="printCopies()" class="btn">Print Copies</button>
                <button onclick="closeModal()" class="btn btn-secondary">Cancel</button>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
    <script>
        function printMultiple() {
            document.getElementById('multipleModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('multipleModal').style.display = 'none';
        }
        
        function printCopies() {
            const copies = parseInt(document.getElementById('copyCount').value);
            for (let i = 0; i < copies; i++) {
                setTimeout(() => {
                    window.print();
                }, i * 1000); // Delay between prints
            }
            closeModal();
        }
        
        // Auto-print if requested
        <?php if (isset($_GET['auto_print']) && $_GET['auto_print'] == '1'): ?>
        window.onload = function() {
            setTimeout(() => {
                window.print();
            }, 500);
        };
        <?php endif; ?>
    </script>
</body>
</html>