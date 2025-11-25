<?php
/**
 * Trace Assignment Bug
 * This will show EXACTLY what happens step by step
 */

require_once 'config/database.php';
require_once 'includes/session.php';
require_once 'includes/functions.php';

requireLogin();

$db = new Database();

// Get an asset with variants
$db->query("SELECT a.id, a.asset_code, a.name_en, a.total_quantity, a.available_quantity
            FROM assets a
            WHERE a.id IN (SELECT DISTINCT asset_id FROM asset_variants WHERE available_quantity > 2)
            LIMIT 1");
$asset = $db->single();

if (!$asset) {
    die("No suitable asset found for testing");
}

// Get a variant
$db->query("SELECT id, variant_code, total_quantity, available_quantity 
            FROM asset_variants 
            WHERE asset_id = :asset_id AND available_quantity > 2
            LIMIT 1");
$db->bind(':asset_id', $asset['id']);
$variant = $db->single();

$test_qty = 2;

echo "<!DOCTYPE html>
<html>
<head>
    <title>Trace Assignment Bug</title>
    <script src='https://cdn.tailwindcss.com'></script>
</head>
<body class='bg-gray-50 p-8'>
    <div class='max-w-4xl mx-auto bg-white rounded-lg shadow-lg p-6'>
        <h1 class='text-2xl font-bold mb-6'>Assignment Bug Trace</h1>
        
        <div class='mb-6 p-4 bg-blue-50 border border-blue-200 rounded'>
            <h2 class='font-semibold mb-2'>Test Scenario:</h2>
            <p>Asset: <strong>{$asset['asset_code']}</strong></p>
            <p>Variant: <strong>{$variant['variant_code']}</strong></p>
            <p>Assigning: <strong>{$test_qty}</strong> items</p>
        </div>
        
        <div class='space-y-4'>";

// STEP 1: Initial State
echo "<div class='p-4 border rounded bg-gray-50'>
        <h3 class='font-semibold mb-2'>STEP 1: Initial State (BEFORE Assignment)</h3>
        <table class='w-full text-sm'>
            <tr>
                <td class='py-1'>Asset total_quantity:</td>
                <td class='py-1 font-mono text-right'>{$asset['total_quantity']}</td>
            </tr>
            <tr>
                <td class='py-1'>Asset available_quantity:</td>
                <td class='py-1 font-mono text-right text-green-600'>{$asset['available_quantity']}</td>
            </tr>
            <tr class='bg-yellow-100'>
                <td class='py-1 font-semibold'>Asset IN USE (total - available):</td>
                <td class='py-1 font-mono text-right font-bold'>" . ($asset['total_quantity'] - $asset['available_quantity']) . "</td>
            </tr>
            <tr><td colspan='2' class='py-2'></td></tr>
            <tr>
                <td class='py-1'>Variant total_quantity:</td>
                <td class='py-1 font-mono text-right'>{$variant['total_quantity']}</td>
            </tr>
            <tr>
                <td class='py-1'>Variant available_quantity:</td>
                <td class='py-1 font-mono text-right text-green-600'>{$variant['available_quantity']}</td>
            </tr>
        </table>
      </div>";

// STEP 2: Simulate variant update
$new_variant_qty = $variant['available_quantity'] - $test_qty;

echo "<div class='p-4 border rounded'>
        <h3 class='font-semibold mb-2'>STEP 2: Update Variant</h3>
        <p class='text-sm mb-2'>UPDATE asset_variants SET available_quantity = {$new_variant_qty} WHERE id = {$variant['id']}</p>
        <table class='w-full text-sm'>
            <tr>
                <td class='py-1'>Variant available_quantity:</td>
                <td class='py-1 font-mono text-right'>{$variant['available_quantity']} → <span class='text-green-600 font-bold'>{$new_variant_qty}</span></td>
            </tr>
            <tr>
                <td class='py-1'>Change:</td>
                <td class='py-1 font-mono text-right text-red-600'>-{$test_qty}</td>
            </tr>
        </table>
      </div>";

// STEP 3: Get all variants and calculate SUM
$db->query("SELECT id, variant_code, available_quantity FROM asset_variants WHERE asset_id = :asset_id");
$db->bind(':asset_id', $asset['id']);
$all_variants = $db->resultset();

$simulated_sum = 0;
echo "<div class='p-4 border rounded'>
        <h3 class='font-semibold mb-2'>STEP 3: Recalculate Asset from ALL Variants</h3>
        <p class='text-sm mb-2'>SELECT SUM(available_quantity) FROM asset_variants WHERE asset_id = {$asset['id']}</p>
        <table class='w-full text-sm border'>
            <thead class='bg-gray-100'>
                <tr>
                    <th class='border px-2 py-1 text-left'>Variant</th>
                    <th class='border px-2 py-1 text-right'>Current</th>
                    <th class='border px-2 py-1 text-right'>After Update</th>
                </tr>
            </thead>
            <tbody>";

foreach ($all_variants as $v) {
    $sim_qty = ($v['id'] == $variant['id']) ? $new_variant_qty : $v['available_quantity'];
    $simulated_sum += $sim_qty;
    $highlight = ($v['id'] == $variant['id']) ? 'bg-yellow-50 font-semibold' : '';
    echo "<tr class='{$highlight}'>
            <td class='border px-2 py-1'>{$v['variant_code']}</td>
            <td class='border px-2 py-1 text-right'>{$v['available_quantity']}</td>
            <td class='border px-2 py-1 text-right'>{$sim_qty}</td>
          </tr>";
}

echo "      </tbody>
            <tfoot class='bg-blue-100 font-bold'>
                <tr>
                    <td class='border px-2 py-1'>SUM:</td>
                    <td class='border px-2 py-1 text-right'>" . array_sum(array_column($all_variants, 'available_quantity')) . "</td>
                    <td class='border px-2 py-1 text-right text-blue-600'>{$simulated_sum}</td>
                </tr>
            </tfoot>
        </table>
      </div>";

// STEP 4: Update asset
$expected_asset_qty = $simulated_sum;

echo "<div class='p-4 border rounded'>
        <h3 class='font-semibold mb-2'>STEP 4: Update Asset</h3>
        <p class='text-sm mb-2'>UPDATE assets SET available_quantity = {$expected_asset_qty} WHERE id = {$asset['id']}</p>
        <table class='w-full text-sm'>
            <tr>
                <td class='py-1'>Asset available_quantity:</td>
                <td class='py-1 font-mono text-right'>{$asset['available_quantity']} → <span class='text-green-600 font-bold'>{$expected_asset_qty}</span></td>
            </tr>
            <tr>
                <td class='py-1'>Change:</td>
                <td class='py-1 font-mono text-right text-red-600'>-" . ($asset['available_quantity'] - $expected_asset_qty) . "</td>
            </tr>
        </table>
      </div>";

// STEP 5: Calculate "IN USE"
$old_in_use = $asset['total_quantity'] - $asset['available_quantity'];
$new_in_use = $asset['total_quantity'] - $expected_asset_qty;
$in_use_change = $new_in_use - $old_in_use;

$is_correct = ($in_use_change == $test_qty);
$result_class = $is_correct ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200';

echo "<div class='p-4 border rounded {$result_class}'>
        <h3 class='font-semibold mb-2'>STEP 5: Calculate IN USE</h3>
        <table class='w-full text-sm'>
            <tr>
                <td class='py-1'>Formula:</td>
                <td class='py-1 font-mono text-right'>total_quantity - available_quantity</td>
            </tr>
            <tr>
                <td class='py-1'>Before:</td>
                <td class='py-1 font-mono text-right'>{$asset['total_quantity']} - {$asset['available_quantity']} = <strong>{$old_in_use}</strong></td>
            </tr>
            <tr>
                <td class='py-1'>After:</td>
                <td class='py-1 font-mono text-right'>{$asset['total_quantity']} - {$expected_asset_qty} = <strong class='text-blue-600'>{$new_in_use}</strong></td>
            </tr>
            <tr class='bg-yellow-100'>
                <td class='py-1 font-bold'>IN USE Change:</td>
                <td class='py-1 font-mono text-right font-bold'>{$old_in_use} → {$new_in_use} (+{$in_use_change})</td>
            </tr>
            <tr>
                <td class='py-1 font-bold'>Expected Change:</td>
                <td class='py-1 font-mono text-right font-bold'>+{$test_qty}</td>
            </tr>
            <tr>
                <td class='py-1 font-bold text-lg'>Result:</td>
                <td class='py-1 font-mono text-right font-bold text-lg'>" . ($is_correct ? "✓ CORRECT" : "✗ BUG: Shows +{$in_use_change} instead of +{$test_qty}") . "</td>
            </tr>
        </table>
      </div>";

if (!$is_correct) {
    echo "<div class='p-4 bg-red-100 border border-red-300 rounded mt-4'>
            <h3 class='font-semibold text-red-800 mb-2'>⚠️ BUG DETECTED!</h3>
            <p class='text-sm text-red-700'>The 'IN USE' is changing by {$in_use_change} instead of {$test_qty}.</p>
            <p class='text-sm text-red-700 mt-2'><strong>Possible causes:</strong></p>
            <ul class='list-disc ml-6 text-sm text-red-700 mt-2'>
                <li>Asset total_quantity is wrong (should be sum of variant totals)</li>
                <li>Asset available_quantity calculation is wrong</li>
                <li>Variant quantities are being updated incorrectly</li>
                <li>Database trigger is modifying quantities</li>
            </ul>
            <p class='text-sm text-red-700 mt-3'>Run <code>check_triggers.sql</code> and <code>diagnose_in_use.php?asset_id={$asset['id']}</code></p>
          </div>";
} else {
    echo "<div class='p-4 bg-green-100 border border-green-300 rounded mt-4'>
            <p class='text-green-800'><strong>✓ Logic is CORRECT!</strong></p>
            <p class='text-sm text-green-700 mt-2'>The calculation works as expected. If you're seeing double quantities, it might be:</p>
            <ul class='list-disc ml-6 text-sm text-green-700 mt-2'>
                <li>Double form submission (fixed with form token)</li>
                <li>Database trigger</li>
                <li>Incorrect initial data</li>
            </ul>
          </div>";
}

echo "    </div>
        
        <div class='mt-6 flex gap-3'>
            <a href='diagnose_in_use.php?asset_id={$asset['id']}' class='bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg'>
                Diagnose This Asset
            </a>
            <a href='check_triggers.sql' class='bg-yellow-600 hover:bg-yellow-700 text-white px-6 py-2 rounded-lg' download>
                Download Trigger Check SQL
            </a>
            <a href='inventory.php' class='bg-gray-300 hover:bg-gray-400 text-gray-700 px-6 py-2 rounded-lg'>
                Back to Inventory
            </a>
        </div>
    </div>
</body>
</html>";
 