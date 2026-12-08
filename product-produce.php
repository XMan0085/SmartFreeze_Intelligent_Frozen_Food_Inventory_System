<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Include database connection ONLY (no header yet)
include('connection.php');

// Function to safely output data
function safe_output($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle production submission BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'produce') {
    // CSRF Protection
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['error_type'] = 'security';
        $_SESSION['error_message'] = "Security token mismatch. Please try again.";
        header("Location: product-produce.php?product_id=" . ($_POST['product_id'] ?? ''));
        exit;
    }
    
    $product_id = $_POST['product_id'];
    $quantity_to_produce = filter_var($_POST['quantity_to_produce'], FILTER_VALIDATE_FLOAT);
    if ($quantity_to_produce === false || $quantity_to_produce <= 0) {
        $_SESSION['error_type'] = 'general';
        $_SESSION['error_message'] = 'Production quantity must be greater than zero.';
        header("Location: product-produce.php?product_id=" . urlencode((string)$product_id));
        exit;
    }
    $produced_by = trim($_POST['produced_by']) ?: 'System';
    $notes = trim($_POST['notes']) ?: '';
    
    mysqli_begin_transaction($condb);
    
    try {
        // Get product code first
        $prod_stmt = mysqli_prepare($condb, "SELECT product_code, product_name FROM product WHERE product_id = ?");
        mysqli_stmt_bind_param($prod_stmt, "i", $product_id);
        mysqli_stmt_execute($prod_stmt);
        $prod_result = mysqli_stmt_get_result($prod_stmt);
        $product_data = mysqli_fetch_assoc($prod_result);
        mysqli_stmt_close($prod_stmt);
        
        if (!$product_data) {
            throw new Exception("NOTFOUND:Product not found!");
        }
        
        $product_code = $product_data['product_code'];
        $product_name = $product_data['product_name'];
        
        // Get product formula with CALCULATED stock balance (same as stock-status.php)
        $formula_query = "
        SELECT
            pr.raw_code,
            pr.quantity_needed,
            rm.name_raw,
            rm.unit,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = pr.raw_code), 0) AS total_supplied,
            COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = pr.raw_code
            ), 0) AS total_used,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = pr.raw_code), 0)
            - COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = pr.raw_code
            ), 0) AS stock_balance
        FROM product_raw pr
        JOIN raw_material rm ON pr.raw_code = rm.raw_code
        WHERE pr.product_code = ?
        ";
        
        $stmt = mysqli_prepare($condb, $formula_query);
        mysqli_stmt_bind_param($stmt, "s", $product_code);
        mysqli_stmt_execute($stmt);
        $formula_result = mysqli_stmt_get_result($stmt);
        
        $formulas = [];
        $materials_details = [];
        
        while ($row = mysqli_fetch_assoc($formula_result)) {
            $formulas[] = $row;
        }
        mysqli_stmt_close($stmt);
        
        if (empty($formulas)) {
            throw new Exception("NOFORMULA:No formula defined for this product!");
        }
        
        // Check if enough raw materials using CALCULATED stock
        $insufficient = [];
        foreach ($formulas as $formula) {
            $needed = $formula['quantity_needed'] * $quantity_to_produce;
            $stock_balance = floatval($formula['stock_balance']);
            
            if ($stock_balance < $needed) {
                $insufficient[] = [
                    'name' => $formula['name_raw'],
                    'needed' => $needed,
                    'available' => $stock_balance,
                    'unit' => $formula['unit']
                ];
            }
            
            $materials_details[] = [
                'name' => $formula['name_raw'],
                'code' => $formula['raw_code'],
                'quantity_used' => $needed,
                'unit' => $formula['unit'],
                'previous_stock' => $stock_balance,
                'new_stock' => $stock_balance - $needed
            ];
        }
        
        if (!empty($insufficient)) {
            $_SESSION['error_type'] = 'insufficient';
            $_SESSION['error_materials'] = $insufficient;
            throw new Exception("INSUFFICIENT:Insufficient materials");
        }
        
        // Generate production_id
        $production_id = 'PROD' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Insert into production table
        $prod_insert = mysqli_prepare($condb, "INSERT INTO production (production_id, product_code, quantity_produced, production_date) VALUES (?, ?, ?, NOW())");
        mysqli_stmt_bind_param($prod_insert, "ssd", $production_id, $product_code, $quantity_to_produce);
        mysqli_stmt_execute($prod_insert);
        mysqli_stmt_close($prod_insert);
        
        // Log to production_materials (materials will be automatically deducted via calculation)
        foreach ($formulas as $formula) {
            $quantity_used = $formula['quantity_needed'] * $quantity_to_produce;
            
            $material_stmt = mysqli_prepare($condb, "INSERT INTO production_materials (production_id, raw_code, quantity_consumed) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($material_stmt, "ssd", $production_id, $formula['raw_code'], $quantity_used);
            mysqli_stmt_execute($material_stmt);
            mysqli_stmt_close($material_stmt);
        }
        
        // Add to product inventory
        $update_product = mysqli_prepare($condb, "UPDATE product SET quantity = quantity + ? WHERE product_code = ?");
        mysqli_stmt_bind_param($update_product, "ds", $quantity_to_produce, $product_code);
        mysqli_stmt_execute($update_product);
        mysqli_stmt_close($update_product);
        
        mysqli_commit($condb);
        
        // Store success details in session
        $_SESSION['success_message'] = true;
        $_SESSION['production_details'] = [
            'production_id' => $production_id,
            'product_name' => $product_name,
            'product_code' => $product_code,
            'quantity' => $quantity_to_produce,
            'produced_by' => $produced_by,
            'materials' => $materials_details,
            'date' => date('Y-m-d H:i:s')
        ];
        
        header("Location: product-produce.php?product_id=" . $product_id);
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($condb);
        
        if (strpos($e->getMessage(), 'INSUFFICIENT:') === 0) {
            // Already set in session above
        } elseif (strpos($e->getMessage(), 'NOFORMULA:') === 0) {
            $_SESSION['error_type'] = 'noformula';
            $_SESSION['error_message'] = "No formula defined for this product.";
        } elseif (strpos($e->getMessage(), 'NOTFOUND:') === 0) {
            $_SESSION['error_type'] = 'notfound';
            $_SESSION['error_message'] = "Product not found.";
        } else {
            $_SESSION['error_type'] = 'general';
            $_SESSION['error_message'] = $e->getMessage();
        }
        
        header("Location: product-produce.php?product_id=" . $product_id);
        exit;
    }
}

// NOW include the header (after all redirects are done)
$page_title = "Production Center";
include('header.php');

// Check for messages in session
$show_success = isset($_SESSION['success_message']);
$production_details = $_SESSION['production_details'] ?? null;
$error_type = $_SESSION['error_type'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
$error_materials = $_SESSION['error_materials'] ?? null;

// Clear session messages
unset($_SESSION['success_message']);
unset($_SESSION['production_details']);
unset($_SESSION['error_type']);
unset($_SESSION['error_message']);
unset($_SESSION['error_materials']);

// Get all products with formulas using product_raw
$products = [];
$product_query = "SELECT DISTINCT p.product_id, p.product_code, p.product_name, p.quantity as current_stock
                  FROM product p
                  INNER JOIN product_raw pr ON p.product_code = pr.product_code
                  ORDER BY p.product_name";
$product_result = mysqli_query($condb, $product_query);
while ($row = mysqli_fetch_assoc($product_result)) {
    $products[] = $row;
}

// Get selected product details
$selected_product_id = $_GET['product_id'] ?? '';
$product_details = null;
$formulas = [];
$max_producible = PHP_INT_MAX;

if ($selected_product_id) {
    $product_stmt = mysqli_prepare($condb, "SELECT product_id, product_code, product_name, quantity FROM product WHERE product_id = ?");
    mysqli_stmt_bind_param($product_stmt, "i", $selected_product_id);
    mysqli_stmt_execute($product_stmt);
    $product_details = mysqli_fetch_assoc(mysqli_stmt_get_result($product_stmt));
    mysqli_stmt_close($product_stmt);
    
    if ($product_details) {
        $product_code = $product_details['product_code'];
        
        // Get formula with CALCULATED stock (same as stock-status.php)
        $formula_query = "
        SELECT
            pr.raw_code,
            rm.name_raw,
            pr.quantity_needed,
            rm.unit,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = pr.raw_code), 0) AS total_supplied,
            COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = pr.raw_code
            ), 0) AS total_used,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = pr.raw_code), 0)
            - COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = pr.raw_code
            ), 0) AS stock_balance
        FROM product_raw pr
        JOIN raw_material rm ON pr.raw_code = rm.raw_code
        WHERE pr.product_code = ?
        ORDER BY rm.name_raw
        ";
        
        $stmt = mysqli_prepare($condb, $formula_query);
        mysqli_stmt_bind_param($stmt, "s", $product_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        while ($row = mysqli_fetch_assoc($result)) {
            $formulas[] = $row;
            if ($row['quantity_needed'] > 0) {
                $stock_balance = floatval($row['stock_balance']);
                $possible = floor($stock_balance / $row['quantity_needed']);
                $max_producible = min($max_producible, $possible);
            }
        }
        mysqli_stmt_close($stmt);
        
        if ($max_producible === PHP_INT_MAX) {
            $max_producible = 0;
        }
    }
}

// Get production history from production table
$production_history = [];
if ($selected_product_id && $product_details) {
    $product_code = $product_details['product_code'];
    $history_query = "SELECT production_id, quantity_produced, production_date
                      FROM production
                      WHERE product_code = ?
                      ORDER BY production_date DESC
                      LIMIT 10";
    $history_stmt = mysqli_prepare($condb, $history_query);
    mysqli_stmt_bind_param($history_stmt, "s", $product_code);
    mysqli_stmt_execute($history_stmt);
    $history_result = mysqli_stmt_get_result($history_stmt);
    while ($row = mysqli_fetch_assoc($history_result)) {
        $production_history[] = $row;
    }
    mysqli_stmt_close($history_stmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Production Center</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 100px 20px 40px;
}

.production-container {
    max-width: 1400px;
    margin: 0 auto;
}

.page-header {
    text-align: center;
    color: white;
    margin-bottom: 30px;
}

.page-header h2 {
    font-size: 2.5em;
    margin-bottom: 10px;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
}

.page-header p {
    font-size: 1.1em;
    opacity: 0.9;
}

.card {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    backdrop-filter: blur(10px);
    margin-bottom: 25px;
}

.card-header {
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: white;
    padding: 15px 20px;
    border-radius: 10px;
    margin-bottom: 20px;
}

.card-header h5 {
    margin: 0;
    font-size: 1.3em;
}

.form-control {
    padding: 12px 15px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 15px;
    width: 100%;
    box-sizing: border-box;
}

.form-control:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    outline: none;
}

.btn {
    padding: 12px 25px;
    border-radius: 8px;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.btn-primary {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
}

.btn-success {
    background: linear-gradient(135deg, #2ecc71, #27ae60);
    color: white;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.2);
}

.btn:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

.formula-table {
    width: 100%;
    margin-top: 15px;
    border-collapse: collapse;
}

.formula-table th,
.formula-table td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #e9ecef;
}

.formula-table th {
    background: #f8f9fa;
    font-weight: 600;
}

.badge {
    padding: 5px 12px;
    border-radius: 12px;
    font-size: 0.9em;
    font-weight: 600;
    display: inline-block;
}

.badge-success {
    background: #d4edda;
    color: #155724;
}

.badge-danger {
    background: #f8d7da;
    color: #721c24;
}

.badge-warning {
    background: #fff3cd;
    color: #856404;
}

.max-capacity {
    background: linear-gradient(135deg, #e8f5e8, #c3e6cb);
    padding: 15px;
    border-radius: 10px;
    margin-top: 15px;
    text-align: center;
}

.max-capacity-number {
    font-size: 2em;
    font-weight: bold;
    color: #2ecc71;
}

.calculation-preview {
    background: #f8f9fa;
    border: 2px solid #2ecc71;
    border-radius: 10px;
    padding: 20px;
    margin: 20px 0;
    display: none;
}

.grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 25px;
}

@media (max-width: 768px) {
    body {
        padding: 90px 10px 20px;
    }
    
    .page-header h2 {
        font-size: 2em;
    }
    
    .grid-2 {
        grid-template-columns: 1fr;
    }
}
    </style>
</head>
<body>

<div class="production-container">
    <div class="page-header">
        <h2><i class="fas fa-industry"></i> Production Center</h2>
        <p>Produce products with automatic raw material deduction</p>
    </div>

    <!-- Product Selection -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-box"></i> Select Product to Produce</h5>
        </div>
        <form method="GET" action="">
            <div style="display: flex; gap: 15px;">
                <select name="product_id" class="form-control" required style="flex: 1;" onchange="this.form.submit()">
                    <option value="">-- Select a Product --</option>
                    <?php foreach ($products as $product): ?>
                        <option value="<?= $product['product_id'] ?>" <?= ($selected_product_id == $product['product_id']) ? 'selected' : '' ?>>
                            <?= safe_output($product['product_name']) ?> (<?= safe_output($product['product_code']) ?>) - Stock: <?= number_format($product['current_stock']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i> Select
                </button>
            </div>
        </form>
    </div>

    <?php if ($selected_product_id && $product_details): ?>
        <div class="grid-2">
            <!-- Formula Details -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-flask"></i> Product Formula</h5>
                </div>
                
                <h4><?= safe_output($product_details['product_name']) ?></h4>
                <p><strong>Code:</strong> <?= safe_output($product_details['product_code']) ?></p>
                <p><strong>Current Stock:</strong> <?= number_format($product_details['quantity']) ?> units</p>
                
                <?php if (empty($formulas)): ?>
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; color: #856404;">
                        <i class="fas fa-exclamation-triangle"></i> No formula defined!
                        <a href="product-manage-formula.php?product_id=<?= $selected_product_id ?>">Define Formula</a>
                    </div>
                <?php else: ?>
                    <table class="formula-table">
                        <thead>
                            <tr>
                                <th>Raw Material</th>
                                <th>Needed per Unit</th>
                                <th>Stock Balance</th>
                                <th>Max Units</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($formulas as $formula): ?>
                                <?php 
                                    $stock_balance = floatval($formula['stock_balance']);
                                    $needed_per_unit = floatval($formula['quantity_needed']);
                                    
                                    // Convert to grams for display if unit is kg
                                    $unit = strtolower($formula['unit']);
                                    if ($unit === 'kg') {
                                        $needed_display = $needed_per_unit * 1000; // Convert kg to grams
                                        $needed_unit = 'g';
                                    } else {
                                        $needed_display = $needed_per_unit;
                                        $needed_unit = $formula['unit'];
                                    }
                                    
                                    $max_units = ($needed_per_unit > 0) ? 
                                        floor($stock_balance / $needed_per_unit) : 0;
                                    
                                    if ($stock_balance <= 0) {
                                        $stock_status = 'danger';
                                    } elseif ($stock_balance <= 20) {
                                        $stock_status = 'warning';
                                    } else {
                                        $stock_status = 'success';
                                    }
                                ?>
                                <tr>
                                    <td><strong><?= safe_output($formula['name_raw']) ?></strong></td>
                                    <td><?= number_format($needed_display, 2) ?> <?= safe_output($needed_unit) ?></td>
                                    <td>
                                        <span class="badge badge-<?= $stock_status ?>">
                                            <?= number_format($stock_balance, 2) ?> <?= safe_output($formula['unit']) ?>
                                        </span>
                                    </td>
                                    <td><?= number_format($max_units) ?> units</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="max-capacity">
                        <div>Maximum Production Capacity</div>
                        <div class="max-capacity-number"><?= number_format($max_producible) ?> units</div>
                        <small style="color: #666;">Based on current raw material stock balance</small>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Production Form -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-cogs"></i> Start Production</h5>
                </div>
                
                <?php if ($max_producible <= 0): ?>
                    <div style="background: #f8d7da; padding: 15px; border-radius: 8px; color: #721c24;">
                        <i class="fas fa-ban"></i> Cannot produce! Insufficient raw materials.
                    </div>
                <?php else: ?>
                    <form method="POST" action="" id="productionForm">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="produce">
                        <input type="hidden" name="product_id" value="<?= $selected_product_id ?>">
                        
                        <div style="margin-bottom: 20px;">
                            <label><strong>Quantity to Produce (units)</strong> <span style="color: red;">*</span></label>
                            <input type="number" name="quantity_to_produce" id="quantityInput" 
                                   class="form-control" 
                                   min="1" max="<?= $max_producible ?>" 
                                   step="1" required 
                                   placeholder="Max: <?= number_format($max_producible) ?>">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label><strong>Produced By</strong></label>
                            <input type="text" name="produced_by" class="form-control" 
                                   placeholder="Your name (optional)">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label><strong>Notes</strong></label>
                            <textarea name="notes" class="form-control" rows="3" 
                                      placeholder="Additional notes (optional)"></textarea>
                        </div>

                        <div id="calculationPreview" class="calculation-preview">
                            <h6><i class="fas fa-calculator"></i> Materials Required:</h6>
                            <div id="materialsNeeded"></div>
                        </div>

                        <button type="submit" class="btn btn-success" style="width: 100%;" id="produceBtn">
                            <i class="fas fa-play-circle"></i> Start Production
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <!-- Production History -->
        <?php if (!empty($production_history)): ?>
        <div class="card">
            <div class="card-header">
                <h5><i class="fas fa-history"></i> Recent Production History</h5>
            </div>
            <table class="formula-table">
                <thead>
                    <tr>
                        <th>Production ID</th>
                        <th>Date</th>
                        <th>Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($production_history as $history): ?>
                        <tr>
                            <td><strong><?= safe_output($history['production_id']) ?></strong></td>
                            <td><?= date('M j, Y g:i A', strtotime($history['production_date'])) ?></td>
                            <td><span class="badge badge-success"><?= number_format($history['quantity_produced']) ?> units</span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
// ==================== MODERN MESSAGE DISPLAYS ====================
<?php if ($show_success && $production_details): ?>
window.addEventListener('DOMContentLoaded', function() {
    const details = <?php echo json_encode($production_details); ?>;
    
    let materialsHtml = '';
    details.materials.forEach(mat => {
        const stockColor = mat.new_stock > 20 ? '#27ae60' : (mat.new_stock > 0 ? '#f39c12' : '#e74c3c');
        
        // Convert to grams for display if unit is kg
        const unit = mat.unit.toLowerCase();
        let usedDisplay, usedUnit;
        if (unit === 'kg') {
            usedDisplay = mat.quantity_used * 1000;
            usedUnit = 'g';
        } else {
            usedDisplay = mat.quantity_used;
            usedUnit = mat.unit;
        }
        
        materialsHtml += `
        <div style='background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 8px;'>
            <div style='display: flex; justify-content: space-between; margin-bottom: 5px;'>
                <strong style='color: #2c3e50;'>${mat.name}</strong>
                <span style='color: #e74c3c; font-weight: 600;'>-${usedDisplay.toFixed(2)} ${usedUnit}</span>
            </div>
            <div style='display: flex; align-items: center; gap: 8px; font-size: 13px; color: #7f8c8d;'>
                <span>${mat.previous_stock.toFixed(2)} ${mat.unit}</span>
                <span style='color: #bdc3c7;'>→</span>
                <span style='color: ${stockColor}; font-weight: 600;'>
                    ${mat.new_stock.toFixed(2)} ${mat.unit}
                </span>
            </div>
        </div>`;
    });
    
    Swal.fire({
        icon: 'success',
        title: '<span style="color: #27ae60;">Production Completed!</span>',
        html: `
            <div style="text-align: left; padding: 10px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                    <div style="font-size: 18px; font-weight: 600; margin-bottom: 5px;">${details.product_name}</div>
                    <div style="font-size: 13px; opacity: 0.9;">${details.product_code} • ${details.production_id}</div>
                </div>
                
                <div style="background: #e8f8f5; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center;">
                    <div style="color: #27ae60; font-size: 32px; font-weight: 700;">${details.quantity}</div>
                    <div style="color: #16a085; font-size: 14px; text-transform: uppercase; letter-spacing: 1px;">Units Produced</div>
                    <div style="color: #7f8c8d; font-size: 12px; margin-top: 5px;">By: ${details.produced_by}</div>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <div style="color: #7f8c8d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Materials Consumed</div>
                    ${materialsHtml}
                </div>
                
                <div style="text-align: center; color: #7f8c8d; font-size: 12px; margin-top: 15px;">
                    <i class="fas fa-clock"></i> ${new Date(details.date).toLocaleString()}
                </div</div>
        `,
        width: '600px',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-plus"></i> Produce More',
        cancelButtonText: '<i class="fas fa-list"></i> View Products',
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#3498db',
        allowOutsideClick: false,
        customClass: {
            popup: 'animated-popup'
        }
    }).then((result) => {
        if (result.isDismissed) {
            window.location.href = 'product-list.php';
        }
    });
});
<?php endif; ?>

<?php if ($error_type): ?>
window.addEventListener('DOMContentLoaded', function() {
    <?php if ($error_type === 'insufficient'): ?>
        let insufficientHtml = '';
        <?php foreach ($error_materials as $mat): ?>
            insufficientHtml += `
            <div style='background: #f8d7da; padding: 12px; border-radius: 8px; margin-bottom: 8px; border-left: 3px solid #e74c3c;'>
                <div style='font-weight: 600; color: #721c24; margin-bottom: 5px;'><?php echo htmlspecialchars($mat['name']); ?></div>
                <div style='display: flex; justify-content: space-between; font-size: 13px; color: #721c24;'>
                    <span>Need: <?php echo number_format($mat['needed'], 2); ?> <?php echo htmlspecialchars($mat['unit']); ?></span>
                    <span>Available: <?php echo number_format($mat['available'], 2); ?> <?php echo htmlspecialchars($mat['unit']); ?></span>
                    <span style='color: #e74c3c; font-weight: 600;'>Short: <?php echo number_format($mat['needed'] - $mat['available'], 2); ?> <?php echo htmlspecialchars($mat['unit']); ?></span>
                </div>
            </div>`;
        <?php endforeach; ?>
        
        Swal.fire({
            icon: 'error',
            title: '<span style="color: #e74c3c;">Insufficient Materials</span>',
            html: `
                <div style="padding: 10px;">
                    <p style="color: #2c3e50; margin-bottom: 15px;">Cannot proceed with production. The following materials are insufficient:</p>
                    ${insufficientHtml}
                    <div style="background: #fff3cd; padding: 12px; border-radius: 8px; margin-top: 15px; border-left: 3px solid #f39c12;">
                        <i class="fas fa-lightbulb" style="color: #f39c12;"></i>
                        <strong style="color: #856404;"> Tip:</strong>
                        <span style="color: #856404;"> Go to Supply Management to restock raw materials.</span>
                    </div>
                </div>
            `,
            width: '600px',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-truck"></i> Add Supply',
            cancelButtonText: '<i class="fas fa-arrow-left"></i> Go Back',
            confirmButtonColor: '#3498db',
            cancelButtonColor: '#95a5a6',
            allowOutsideClick: false,
            customClass: {
                popup: 'animated-popup-shake'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'supply-form.php';
            }
        });
    <?php elseif ($error_type === 'noformula'): ?>
        Swal.fire({
            icon: 'warning',
            title: '<span style="color: #f39c12;">No Formula Defined</span>',
            html: `
                <div style="padding: 10px;">
                    <p style="color: #2c3e50; font-size: 15px; line-height: 1.6;">
                        This product doesn't have a production formula yet. Please define the formula before attempting production.
                    </p>
                    <div style="background: #e3f2fd; padding: 12px; border-radius: 8px; margin-top: 15px; border-left: 3px solid #2196f3;">
                        <i class="fas fa-info-circle" style="color: #2196f3;"></i>
                        <span style="color: #1565c0;"> A formula specifies which raw materials and quantities are needed to produce this product.</span>
                    </div>
                </div>
            `,
            width: '550px',
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-flask"></i> Define Formula',
            cancelButtonText: '<i class="fas fa-times"></i> Cancel',
            confirmButtonColor: '#3498db',
            cancelButtonColor: '#95a5a6',
            allowOutsideClick: false,
            customClass: {
                popup: 'animated-popup'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'product-manage-formula.php?product_id=<?php echo $selected_product_id; ?>';
            }
        });
    <?php elseif ($error_type === 'security'): ?>
        Swal.fire({
            icon: 'error',
            title: '<span style="color: #e74c3c;">Security Error</span>',
            html: `
                <div style="padding: 10px;">
                    <p style="color: #2c3e50; font-size: 15px; line-height: 1.6;">
                        <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            `,
            confirmButtonText: '<i class="fas fa-redo"></i> Refresh Page',
            confirmButtonColor: '#3498db',
            allowOutsideClick: false,
            customClass: {
                popup: 'animated-popup-shake'
            }
        }).then(() => {
            window.location.reload();
        });
    <?php elseif ($error_type === 'notfound'): ?>
        Swal.fire({
            icon: 'error',
            title: '<span style="color: #e74c3c;">Product Not Found</span>',
            html: `
                <div style="padding: 10px;">
                    <p style="color: #2c3e50; font-size: 15px; line-height: 1.6;">
                        The selected product could not be found. It may have been deleted.
                    </p>
                </div>
            `,
            confirmButtonText: '<i class="fas fa-list"></i> View Products',
            confirmButtonColor: '#3498db',
            allowOutsideClick: false,
            customClass: {
                popup: 'animated-popup-shake'
            }
        }).then(() => {
            window.location.href = 'product-list.php';
        });
    <?php else: ?>
        Swal.fire({
            icon: 'error',
            title: '<span style="color: #e74c3c;">Production Failed</span>',
            html: `
                <div style="padding: 10px;">
                    <p style="color: #2c3e50; font-size: 15px; line-height: 1.6;">
                        <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                </div>
            `,
            confirmButtonText: '<i class="fas fa-arrow-left"></i> Go Back',
            confirmButtonColor: '#3498db',
            allowOutsideClick: false,
            customClass: {
                popup: 'animated-popup-shake'
            }
        });
    <?php endif; ?>
});
<?php endif; ?>

// ==================== PRODUCTION CALCULATOR ====================
<?php if (!empty($formulas)): ?>
const formulas = <?= json_encode($formulas) ?>;
const maxProducible = <?= $max_producible ?>;

document.getElementById('quantityInput')?.addEventListener('input', function() {
    const quantity = parseFloat(this.value) || 0;
    const preview = document.getElementById('calculationPreview');
    const materialsDiv = document.getElementById('materialsNeeded');
    const produceBtn = document.getElementById('produceBtn');
    
    if (quantity > 0 && quantity <= maxProducible) {
        let html = '<table class="formula-table"><thead><tr><th>Material</th><th>Current Stock</th><th>Will Use</th><th>Remaining</th></tr></thead><tbody>';
        
        let canProduce = true;
        
        formulas.forEach(formula => {
            const needed = formula.quantity_needed * quantity;
            const stock_balance = parseFloat(formula.stock_balance);
            const remaining = stock_balance - needed;
            const status = remaining >= 0 ? 'success' : 'danger';
            
            if (remaining < 0) canProduce = false;
            
            // Convert to grams for display if unit is kg
            const unit = formula.unit.toLowerCase();
            let neededDisplay, neededUnit;
            if (unit === 'kg') {
                neededDisplay = needed * 1000; // Convert to grams
                neededUnit = 'g';
            } else {
                neededDisplay = needed;
                neededUnit = formula.unit;
            }
            
            html += '<tr>';
            html += '<td><strong>' + formula.name_raw + '</strong></td>';
            html += '<td>' + stock_balance.toFixed(2) + ' ' + formula.unit + '</td>';
            html += '<td><span class="badge badge-warning">' + neededDisplay.toFixed(2) + ' ' + neededUnit + '</span></td>';
            html += '<td><span class="badge badge-' + status + '">' + remaining.toFixed(2) + ' ' + formula.unit + '</span></td>';
            html += '</tr>';
        });
        
        html += '</tbody></table>';
        materialsDiv.innerHTML = html;
        preview.style.display = 'block';
        
        produceBtn.disabled = !canProduce;
        if (canProduce) {
            produceBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Production';
            produceBtn.style.background = 'linear-gradient(135deg, #2ecc71, #27ae60)';
        } else {
            produceBtn.innerHTML = '<i class="fas fa-ban"></i> Insufficient Materials';
            produceBtn.style.background = '#e74c3c';
        }
    } else {
        preview.style.display = 'none';
        produceBtn.disabled = quantity > maxProducible || quantity <= 0;
        produceBtn.innerHTML = '<i class="fas fa-play-circle"></i> Start Production';
        produceBtn.style.background = 'linear-gradient(135deg, #2ecc71, #27ae60)';
    }
});

document.getElementById('productionForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const quantity = parseFloat(document.getElementById('quantityInput').value);
    
    Swal.fire({
        title: 'Confirm Production',
        html: `
            <div style="text-align: left; padding: 10px;">
                <div style="background: #e3f2fd; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                    <div style="font-size: 16px; font-weight: 600; color: #1565c0; margin-bottom: 5px;">
                        <i class="fas fa-box"></i> <?= safe_output($product_details['product_name'] ?? '') ?>
                    </div>
                    <div style="font-size: 24px; font-weight: 700; color: #2196f3;">
                        ${quantity} units
                    </div>
                </div>
                <div style="color: #666; font-size: 14px;">
                    <i class="fas fa-info-circle"></i> Raw materials will be automatically deducted from inventory.
                </div>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<i class="fas fa-check"></i> Yes, Start Production',
        cancelButtonText: '<i class="fas fa-times"></i> Cancel',
        confirmButtonColor: '#27ae60',
        cancelButtonColor: '#95a5a6',
        customClass: {
            popup: 'animated-popup'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            // Show loading
            Swal.fire({
                title: 'Processing Production...',
                html: '<div style="padding: 20px;"><i class="fas fa-cog fa-spin" style="font-size: 48px; color: #3498db;"></i></div>',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    this.submit();
                }
            });
        }
    });
});
<?php endif; ?>
</script>

<style>
@keyframes slideInDown {
    from {
        opacity: 0;
        transform: translate3d(0, -100%, 0);
    }
    to {
        opacity: 1;
        transform: translate3d(0, 0, 0);
    }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
    20%, 40%, 60%, 80% { transform: translateX(10px); }
}

.animated-popup {
    animation: slideInDown 0.3s ease-out;
}

.animated-popup-shake {
    animation: shake 0.5s ease-out;
}

.swal2-popup {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
}

.swal2-confirm, .swal2-cancel {
    padding: 12px 24px !important;
    font-weight: 600 !important;
    border-radius: 8px !important;
    font-size: 14px !important;
    transition: all 0.3s ease !important;
}

.swal2-confirm:hover, .swal2-cancel:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 5px 15px rgba(0,0,0,0.2) !important;
}
</style>

</body>
</html>

<?php 
mysqli_close($condb);
?>