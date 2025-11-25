<?php
/**
 * Diagnose "In Use" Calculation
 * Shows exactly how the "in use" quantity is calculated
 */

require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();

$asset_id = isset($_GET['asset_id']) ? (int)$_GET['asset_id'] : null;

echo "<!DOCTYPE html>
<html>
<head>
    <title>Diagnose In Use Calculation</title>
    <script src='https://cdn.tailwindcss.com'></script>
</head>
<body class='bg-gray-50 p-8'>
    <div class='max-w-6xl mx-auto bg-white rounded-lg shadow-lg p-6'>
        <h1 class='text-2xl font-bold mb-6'>In Use Calculation Diagnosis</h1>";

if ($asset_id) {
    // Get asset details
    $db->query("SELECT * FROM assets WHERE id = :id");
    $db->bind(':id', $asset_id);
    $asset = $db->single();
    
    if (!$asset) {
        echo "<p class='text-red-600'>Asset not found</p>";
    } else {
        echo "<h2 class='text-xl font-semibold mb-4'>Asset: {$asset['asset_code']} - {$asset['name_en']}</h2>";
        
        // Get variants
        $db->query("SELECT * FROM asset_variants WHERE asset_id = :asset_id ORDER BY id");
        $db->bind(':asset_id', $asset_id);
        $variants = $db->resultset();
        
        // Get assignments
        $db->query("SELECT aa.*, av.variant_code, 
                    CONCAT(e.first_name_en, ' ', e.last_name_en) as employee_name
                    FROM asset_assignments aa
                    LEFT JOIN asset_variants av ON aa.variant_id = av.id
                    JOIN employees e ON aa.employee_id = e.id
                    WHERE aa.asset_id = :asset_id AND aa.status = 'Assigned'
                    ORDER BY aa.created_at DESC");
        $db->bind(':asset_id', $asset_id);
        $assignments = $db->resultset();
        
        // Calculate totals
        $variant_total_qty = 0;
        $variant_available_qty = 0;
        $variant_in_use = 0;
        
        foreach ($variants as $v) {
            $variant_total_qty += $v['total_quantity'];
            $variant_available_qty += $v['available_quantity'];
            $variant_in_use += ($v['total_quantity'] - $v['available_quantity']);
        }
        
        $assignment_total_qty = 0;
        foreach ($assignments as $a) {
            $assignment_total_qty += $a['quantity'];
        }
        
        // Asset calculation
        $asset_in_use = $asset['total_quantity'] - $asset['available_quantity'];
        
        echo "<div class='grid grid-cols-1 md:grid-cols-2 gap-6 mb-6'>";
        
        // Asset Card
        echo "<div class='border rounded-lg p-4'>
                <h3 class='font-semibold mb-3 text-lg'>Main Asset</h3>
                <table class='w-full text-sm'>
                    <tr class='border-b'>
                        <td class='py-2 text-gray-600'>Total Quantity:</td>
                        <td class='py-2 font-mono font-semibold text-right'>{$asset['total_quantity']}</td>
                    </tr>
                    <tr class='border-b'>
                        <td class='py-2 text-gray-600'>Available Quantity:</td>
                        <td class='py-2 font-mono font-semibold text-right text-green-600'>{$asset['available_quantity']}</td>
                    </tr>
                    <tr class='bg-yellow-50'>
                        <td class='py-2 font-semibold'>In Use (total - available):</td>
                        <td class='py-2 font-mono font-bold text-right text-blue-600'>{$asset_in_use}</td>
                    </tr>
                </table>
              </div>";
        
        // Variants Summary Card
        if (!empty($variants)) {
            echo "<div class='border rounded-lg p-4'>
                    <h3 class='font-semibold mb-3 text-lg'>Variants Summary</h3>
                    <table class='w-full text-sm'>
                        <tr class='border-b'>
                            <td class='py-2 text-gray-600'>Total Quantity (sum):</td>
                            <td class='py-2 font-mono font-semibold text-right'>{$variant_total_qty}</td>
                        </tr>
                        <tr class='border-b'>
                            <td class='py-2 text-gray-600'>Available Quantity (sum):</td>
                            <td class='py-2 font-mono font-semibold text-right text-green-600'>{$variant_available_qty}</td>
                        </tr>
                        <tr class='bg-yellow-50'>
                            <td class='py-2 font-semibold'>In Use (sum of variant in-use):</td>
                            <td class='py-2 font-mono font-bold text-right text-blue-600'>{$variant_in_use}</td>
                        </tr>
                    </table>
                  </div>";
        }
        
        echo "</div>";
        
        // Verification
        $match_total = ($asset['total_quantity'] == $variant_total_qty);
        $match_available = ($asset['available_quantity'] == $variant_available_qty);
        $match_in_use = ($asset_in_use == $variant_in_use);
        $match_assignments = ($asset_in_use == $assignment_total_qty);
        
        $all_match = $match_total && $match_available && $match_in_use && $match_assignments;
        
        echo "<div class='mb-6 p-4 border rounded-lg " . ($all_match ? "bg-green-50 border-green-200" : "bg-red-50 border-red-200") . "'>
                <h3 class='font-semibold mb-3'>Verification:</h3>
                <table class='w-full text-sm'>
                    <tr>
                        <td class='py-1'>Asset total = Variants total:</td>
                        <td class='py-1 text-right'>{$asset['total_quantity']} = {$variant_total_qty}</td>
                        <td class='py-1 text-right font-bold'>" . ($match_total ? "✓" : "✗") . "</td>
                    </tr>
                    <tr>
                        <td class='py-1'>Asset available = Variants available:</td>
                        <td class='py-1 text-right'>{$asset['available_quantity']} = {$variant_available_qty}</td>
                        <td class='py-1 text-right font-bold'>" . ($match_available ? "✓" : "✗") . "</td>
                    </tr>
                    <tr>
                        <td class='py-1'>Asset in-use = Variants in-use:</td>
                        <td class='py-1 text-right'>{$asset_in_use} = {$variant_in_use}</td>
                        <td class='py-1 text-right font-bold'>" . ($match_in_use ? "✓" : "✗") . "</td>
                    </tr>
                    <tr>
                        <td class='py-1'>Asset in-use = Assignment quantities:</td>
                        <td class='py-1 text-right'>{$asset_in_use} = {$assignment_total_qty}</td>
                        <td class='py-1 text-right font-bold'>" . ($match_assignments ? "✓" : "✗") . "</td>
                    </tr>
                </table>
              </div>";
        
        // Detailed Variants Table
        if (!empty($variants)) {
            echo "<div class='mb-6'>
                    <h3 class='font-semibold mb-3 text-lg'>Variant Details:</h3>
                    <div class='overflow-x-auto'>
                        <table class='w-full border text-sm'>
                            <thead class='bg-gray-100'>
                                <tr>
                                    <th class='border px-3 py-2 text-left'>Code</th>
                                    <th class='border px-3 py-2 text-left'>Color</th>
                                    <th class='border px-3 py-2 text-left'>Size</th>
                                    <th class='border px-3 py-2 text-right'>Total</th>
                                    <th class='border px-3 py-2 text-right'>Available</th>
                                    <th class='border px-3 py-2 text-right'>In Use</th>
                                </tr>
                            </thead>
                            <tbody>";
            
            foreach ($variants as $v) {
                $v_in_use = $v['total_quantity'] - $v['available_quantity'];
                echo "<tr>
                        <td class='border px-3 py-2 font-mono text-xs'>{$v['variant_code']}</td>
                        <td class='border px-3 py-2'>{$v['color']}</td>
                        <td class='border px-3 py-2'>{$v['size']}</td>
                        <td class='border px-3 py-2 text-right font-mono'>{$v['total_quantity']}</td>
                        <td class='border px-3 py-2 text-right font-mono text-green-600'>{$v['available_quantity']}</td>
                        <td class='border px-3 py-2 text-right font-mono text-blue-600'>{$v_in_use}</td>
                      </tr>";
            }
            
            echo "      </tbody>
                        <tfoot class='bg-gray-100 font-semibold'>
                            <tr>
                                <td class='border px-3 py-2' colspan='3'>TOTAL:</td>
                                <td class='border px-3 py-2 text-right font-mono'>{$variant_total_qty}</td>
                                <td class='border px-3 py-2 text-right font-mono text-green-600'>{$variant_available_qty}</td>
                                <td class='border px-3 py-2 text-right font-mono text-blue-600'>{$variant_in_use}</td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                  </div>";
        }
        
        // Assignments Table
        if (!empty($assignments)) {
            echo "<div class='mb-6'>
                    <h3 class='font-semibold mb-3 text-lg'>Active Assignments:</h3>
                    <div class='overflow-x-auto'>
                        <table class='w-full border text-sm'>
                            <thead class='bg-gray-100'>
                                <tr>
                                    <th class='border px-3 py-2 text-left'>ID</th>
                                    <th class='border px-3 py-2 text-left'>Employee</th>
                                    <th class='border px-3 py-2 text-left'>Variant</th>
                                    <th class='border px-3 py-2 text-right'>Quantity</th>
                                    <th class='border px-3 py-2 text-left'>Date</th>
                                </tr>
                            </thead>
                            <tbody>";
            
            foreach ($assignments as $a) {
                echo "<tr>
                        <td class='border px-3 py-2'>#{$a['id']}</td>
                        <td class='border px-3 py-2'>{$a['employee_name']}</td>
                        <td class='border px-3 py-2 font-mono text-xs'>" . ($a['variant_code'] ?? '-') . "</td>
                        <td class='border px-3 py-2 text-right font-mono font-semibold'>{$a['quantity']}</td>
                        <td class='border px-3 py-2 text-xs'>{$a['assignment_date']}</td>
                      </tr>";
            }
            
            echo "      </tbody>
                        <tfoot class='bg-gray-100 font-semibold'>
                            <tr>
                                <td class='border px-3 py-2' colspan='3'>TOTAL ASSIGNED:</td>
                                <td class='border px-3 py-2 text-right font-mono'>{$assignment_total_qty}</td>
                                <td class='border px-3 py-2'></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                  </div>";
        }
        
        // Diagnosis
        if (!$all_match) {
            echo "<div class='p-4 bg-red-100 border border-red-300 rounded'>
                    <h3 class='font-semibold text-red-800 mb-2'>⚠️ Issues Detected:</h3>
                    <ul class='list-disc ml-6 text-sm text-red-700'>";
            
            if (!$match_total) {
                echo "<li>Asset total quantity ({$asset['total_quantity']}) doesn't match sum of variant totals ({$variant_total_qty})</li>";
            }
            if (!$match_available) {
                echo "<li>Asset available quantity ({$asset['available_quantity']}) doesn't match sum of variant available ({$variant_available_qty})</li>";
            }
            if (!$match_in_use) {
                echo "<li>Asset in-use ({$asset_in_use}) doesn't match sum of variant in-use ({$variant_in_use})</li>";
            }
            if (!$match_assignments) {
                echo "<li>Asset in-use ({$asset_in_use}) doesn't match total assigned quantity ({$assignment_total_qty})</li>";
            }
            
            echo "  </ul>
                    <p class='mt-3 text-sm text-red-700'>Run <a href='fix_quantities.php' class='underline'>fix_quantities.php</a> to correct these issues.</p>
                  </div>";
        } else {
            echo "<div class='p-4 bg-green-100 border border-green-300 rounded'>
                    <p class='text-green-800'><strong>✓ All calculations are correct!</strong></p>
                    <p class='text-sm text-green-700 mt-2'>The 'in use' quantity is calculated correctly as: total_quantity - available_quantity</p>
                  </div>";
        }
    }
} else {
    // Show list of assets
    echo "<p class='mb-4'>Select an asset to diagnose:</p>";
    
    $db->query("SELECT a.id, a.asset_code, a.name_en, a.total_quantity, a.available_quantity,
                (a.total_quantity - a.available_quantity) as in_use,
                COUNT(av.id) as variant_count
                FROM assets a
                LEFT JOIN asset_variants av ON a.id = av.asset_id
                GROUP BY a.id
                HAVING variant_count > 0
                ORDER BY a.asset_code");
    $assets = $db->resultset();
    
    echo "<table class='w-full border'>
            <thead class='bg-gray-100'>
                <tr>
                    <th class='border px-3 py-2 text-left'>Code</th>
                    <th class='border px-3 py-2 text-left'>Name</th>
                    <th class='border px-3 py-2 text-right'>Total</th>
                    <th class='border px-3 py-2 text-right'>Available</th>
                    <th class='border px-3 py-2 text-right'>In Use</th>
                    <th class='border px-3 py-2 text-center'>Variants</th>
                    <th class='border px-3 py-2 text-center'>Action</th>
                </tr>
            </thead>
            <tbody>";
    
    foreach ($assets as $a) {
        echo "<tr>
                <td class='border px-3 py-2 font-mono text-sm'>{$a['asset_code']}</td>
                <td class='border px-3 py-2'>{$a['name_en']}</td>
                <td class='border px-3 py-2 text-right font-mono'>{$a['total_quantity']}</td>
                <td class='border px-3 py-2 text-right font-mono text-green-600'>{$a['available_quantity']}</td>
                <td class='border px-3 py-2 text-right font-mono text-blue-600 font-semibold'>{$a['in_use']}</td>
                <td class='border px-3 py-2 text-center'>{$a['variant_count']}</td>
                <td class='border px-3 py-2 text-center'>
                    <a href='?asset_id={$a['id']}' class='text-blue-600 hover:underline'>Diagnose</a>
                </td>
              </tr>";
    }
    
    echo "</tbody></table>";
}

echo "      <div class='mt-6 flex gap-3'>
                <a href='inventory.php' class='bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg'>
                    Back to Inventory
                </a>
                <a href='fix_quantities.php' class='bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg'>
                    Fix Quantities
                </a>
            </div>
        </div>
    </body>
    </html>";
