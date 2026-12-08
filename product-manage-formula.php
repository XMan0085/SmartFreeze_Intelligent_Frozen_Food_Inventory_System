<?php
// Set page title
$page_title = "Manage Product Formulas";

// Include header and database connection
include('header.php');
include('connection.php');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Function to safely output data
function safe_output($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Function to calculate dynamic stock for a raw material
function get_raw_material_stock($condb, $raw_code) {
    $supplied_stmt = mysqli_prepare($condb, "SELECT COALESCE(SUM(quantity), 0) FROM supplier_raw WHERE raw_code = ?");
    mysqli_stmt_bind_param($supplied_stmt, "s", $raw_code);
    mysqli_stmt_execute($supplied_stmt);
    $supplied_result = mysqli_stmt_get_result($supplied_stmt);
    $supplied_row = mysqli_fetch_row($supplied_result);
    mysqli_stmt_close($supplied_stmt);

    $used_stmt = mysqli_prepare($condb,
        "SELECT COALESCE(SUM(pr.quantity_needed * p.quantity_produced), 0)
         FROM product_raw pr
         JOIN production p ON p.product_code = pr.product_code
         WHERE pr.raw_code = ?");
    mysqli_stmt_bind_param($used_stmt, "s", $raw_code);
    mysqli_stmt_execute($used_stmt);
    $used_result = mysqli_stmt_get_result($used_stmt);
    $used_row = mysqli_fetch_row($used_result);
    mysqli_stmt_close($used_stmt);
    
    $stock_balance = floatval($supplied_row[0] ?? 0) - floatval($used_row[0] ?? 0);
    return max(0, $stock_balance);
}

// Handle form submission for adding/updating formula
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_message = "Security token mismatch. Please refresh the page and try again.";
    } else {
    if ($_POST['action'] === 'add_formula') {
        $product_code = trim($_POST['product_code'] ?? '');
        $raw_code = trim($_POST['raw_code'] ?? '');
        $quantity_needed = filter_var($_POST['quantity_needed'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($product_code === '' || $raw_code === '' || $quantity_needed === false || $quantity_needed <= 0) {
            $error_message = "Please provide valid product, material, and quantity values.";
        } else {
        
        // Check if combination already exists
        $check_stmt = mysqli_prepare($condb, "SELECT id FROM product_raw WHERE product_code = ? AND raw_code = ?");
        mysqli_stmt_bind_param($check_stmt, "ss", $product_code, $raw_code);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            // Update existing
            $stmt = mysqli_prepare($condb, "UPDATE product_raw SET quantity_needed = ? WHERE product_code = ? AND raw_code = ?");
            mysqli_stmt_bind_param($stmt, "dss", $quantity_needed, $product_code, $raw_code);
        } else {
            // Insert new
            $stmt = mysqli_prepare($condb, "INSERT INTO product_raw (product_code, raw_code, quantity_needed) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssd", $product_code, $raw_code, $quantity_needed);
        }
        
        if (mysqli_stmt_execute($stmt)) {
            $success_message = "Formula added/updated successfully!";
        } else {
            $error_message = "Error: " . mysqli_error($condb);
        }
        mysqli_stmt_close($check_stmt);
        mysqli_stmt_close($stmt);
        }
        
    } elseif ($_POST['action'] === 'delete_formula') {
        $formula_id = filter_var($_POST['formula_id'] ?? null, FILTER_VALIDATE_INT);
        if ($formula_id === false || $formula_id <= 0) {
            $error_message = "Invalid formula identifier.";
        } else {
        $stmt = mysqli_prepare($condb, "DELETE FROM product_raw WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $formula_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success_message = "Formula deleted successfully!";
        } else {
            $error_message = "Error: " . mysqli_error($condb);
        }
        mysqli_stmt_close($stmt);
        }
    }
    }
}

// Get all products
$products = [];
$product_result = mysqli_query($condb, "SELECT product_code, product_name FROM product ORDER BY product_name");
while ($row = mysqli_fetch_assoc($product_result)) {
    $products[] = $row;
}

// Get all raw materials with dynamic stock calculation
$raw_materials = [];
$material_query = "SELECT raw_code, name_raw, unit FROM raw_material ORDER BY name_raw";
$material_result = mysqli_query($condb, $material_query);
while ($row = mysqli_fetch_assoc($material_result)) {
    $row['stock'] = get_raw_material_stock($condb, $row['raw_code']);
    $raw_materials[] = $row;
}

// Get selected product's formula if product_code is provided
$selected_product_code = $_GET['product_code'] ?? '';
$selected_product_name = '';
$formulas = [];

if ($selected_product_code) {
    // Get product details
    $prod_stmt = mysqli_prepare($condb, "SELECT product_code, product_name FROM product WHERE product_code = ?");
    mysqli_stmt_bind_param($prod_stmt, "s", $selected_product_code);
    mysqli_stmt_execute($prod_stmt);
    $prod_result = mysqli_stmt_get_result($prod_stmt);
    if ($prod_row = mysqli_fetch_assoc($prod_result)) {
        $selected_product_code = $prod_row['product_code'];
        $selected_product_name = $prod_row['product_name'];
    }
    mysqli_stmt_close($prod_stmt);
    
    // Get formula details
    if ($selected_product_code) {
        $query = "SELECT pr.id as formula_id, pr.product_code, pr.raw_code,
                  rm.name_raw, pr.quantity_needed, rm.unit as stock_unit
                  FROM product_raw pr
                  JOIN raw_material rm ON pr.raw_code = rm.raw_code
                  WHERE pr.product_code = ?
                  ORDER BY rm.name_raw";
        $stmt = mysqli_prepare($condb, $query);
        mysqli_stmt_bind_param($stmt, "s", $selected_product_code);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            // Calculate dynamic stock for each raw material
            $row['stock_quantity'] = get_raw_material_stock($condb, $row['raw_code']);
            $formulas[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<style>
    :root {
        --primary-color: #4f46e5;
        --primary-dark: #4338ca;
        --success-color: #10b981;
        --danger-color: #ef4444;
        --warning-color: #f59e0b;
        --info-color: #3b82f6;
        --light-bg: #f8fafc;
        --card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        --card-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    .formula-container {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem;
        background: var(--light-bg);
        min-height: 100vh;
    }

    .page-header-modern {
        background: white;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
    }

    .page-header-modern h2 {
        color: #1e293b;
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .page-header-modern h2 i {
        color: var(--primary-color);
    }

    .page-header-modern p {
        color: #64748b;
        font-size: 1rem;
        margin: 0;
    }

    .alert-modern {
        border: none;
        border-radius: 10px;
        padding: 1rem 1.25rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--card-shadow);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        animation: slideDown 0.3s ease-out;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-modern.alert-success {
        background: #ecfdf5;
        color: #065f46;
        border-left: 4px solid var(--success-color);
    }

    .alert-modern.alert-danger {
        background: #fef2f2;
        color: #991b1b;
        border-left: 4px solid var(--danger-color);
    }

    .card-modern {
        background: white;
        border-radius: 12px;
        box-shadow: var(--card-shadow);
        margin-bottom: 2rem;
        overflow: hidden;
        transition: box-shadow 0.3s ease;
    }

    .card-modern:hover {
        box-shadow: var(--card-shadow-lg);
    }

    .card-header-modern {
        padding: 1.5rem;
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        color: white;
        border: none;
    }

    .card-header-modern.success {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }

    .card-header-modern.info {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
    }

    .card-header-modern h5 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .card-body-modern {
        padding: 1.5rem;
    }

    .form-control-modern {
        border: 2px solid #e2e8f0;
        border-radius: 8px;
        padding: 0.625rem 1rem;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        width: 100%;
    }

    .form-control-modern:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        outline: none;
    }

    .form-label-modern {
        font-weight: 600;
        color: #334155;
        margin-bottom: 0.5rem;
        display: block;
        font-size: 0.9rem;
    }

    .btn-modern {
        padding: 0.625rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        border: none;
        transition: all 0.2s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        cursor: pointer;
    }

    .btn-modern:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .btn-modern:active {
        transform: translateY(0);
    }

    .btn-primary-modern {
        background: linear-gradient(135deg, var(--primary-color) 0%, var(--primary-dark) 100%);
        color: white;
    }

    .btn-success-modern {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }

    .btn-danger-modern {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        color: white;
    }

    .table-modern {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
    }

    .table-modern thead th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.75rem;
        letter-spacing: 0.05em;
        padding: 1rem;
        border-bottom: 2px solid #e2e8f0;
    }

    .table-modern tbody tr {
        transition: background-color 0.2s ease;
    }

    .table-modern tbody tr:hover {
        background-color: #f8fafc;
    }

    .table-modern tbody td {
        padding: 1rem;
        border-bottom: 1px solid #e2e8f0;
        color: #334155;
    }

    .badge-modern {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .badge-success-modern {
        background: #d1fae5;
        color: #065f46;
    }

    .badge-danger-modern {
        background: #fee2e2;
        color: #991b1b;
    }

    .info-box {
        background: #eff6ff;
        border-left: 4px solid var(--info-color);
        padding: 1rem 1.25rem;
        border-radius: 8px;
        margin-top: 1.5rem;
    }

    .info-box i {
        color: var(--info-color);
    }

    .empty-state {
        text-align: center;
        padding: 3rem 1rem;
        color: #64748b;
    }

    .empty-state i {
        font-size: 3rem;
        color: var(--warning-color);
        margin-bottom: 1rem;
    }

    .production-cta {
        text-align: center;
        padding: 2rem 0;
    }

    .btn-lg-modern {
        padding: 1rem 2rem;
        font-size: 1.125rem;
    }

    .text-danger {
        color: var(--danger-color);
    }

    .form-row-modern {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1rem;
    }

    .form-row-modern.select-product {
        grid-template-columns: 2fr 1fr;
    }

    .form-row-modern.add-material {
        grid-template-columns: 2.5fr 1fr 1fr;
    }

    @media (max-width: 768px) {
        .formula-container {
            padding: 1rem;
        }

        .form-row-modern.select-product,
        .form-row-modern.add-material {
            grid-template-columns: 1fr;
        }

        .page-header-modern h2 {
            font-size: 1.5rem;
        }

        .table-modern {
            font-size: 0.875rem;
        }
    }

    .close {
        background: none;
        border: none;
        font-size: 1.5rem;
        cursor: pointer;
        opacity: 0.5;
        transition: opacity 0.2s;
        margin-left: auto;
    }

    .close:hover {
        opacity: 1;
    }
</style>

<div class="formula-container">
    <!-- Page Header -->
    <div class="page-header-modern">
        <h2><i class="fas fa-flask"></i> Product Formula Management</h2>
        <p>Define the raw materials and quantities needed to manufacture each product unit</p>
    </div>

    <!-- Success/Error Messages -->
    <?php if (isset($success_message)): ?>
        <div class="alert-modern alert-success">
            <i class="fas fa-check-circle"></i>
            <span><?= safe_output($success_message) ?></span>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    <?php if (isset($error_message)): ?>
        <div class="alert-modern alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= safe_output($error_message) ?></span>
            <button type="button" class="close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Product Selection Card -->
    <div class="card-modern">
        <div class="card-header-modern">
            <h5><i class="fas fa-box"></i> Select Product</h5>
        </div>
        <div class="card-body-modern">
            <form method="GET" action="">
                <div class="form-row-modern select-product">
                    <div>
                        <label class="form-label-modern">Choose a product to manage its formula</label>
                        <select name="product_code" class="form-control-modern" required onchange="this.form.submit()">
                            <option value="">-- Select a Product --</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= $product['product_code'] ?>" <?= ($selected_product_code == $product['product_code']) ? 'selected' : '' ?>>
                                    <?= safe_output($product['product_name']) ?> (<?= safe_output($product['product_code']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display: flex; align-items: flex-end;">
                        <button type="submit" class="btn-modern btn-primary-modern" style="width: 100%;">
                            <i class="fas fa-search"></i> View Formula
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selected_product_code): ?>
        <!-- Add Raw Material Card -->
        <div class="card-modern">
            <div class="card-header-modern success">
                <h5><i class="fas fa-plus-circle"></i> Add Raw Material to Formula</h5>
            </div>
            <div class="card-body-modern">
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_formula">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="product_code" value="<?= $selected_product_code ?>">
                    
                    <div class="form-row-modern add-material">
                        <div>
                            <label class="form-label-modern">Raw Material <span class="text-danger">*</span></label>
                            <select name="raw_code" class="form-control-modern" required>
                                <option value="">-- Select Raw Material --</option>
                                <?php foreach ($raw_materials as $material): ?>
                                    <option value="<?= safe_output($material['raw_code']) ?>">
                                        <?= safe_output($material['name_raw']) ?> 
                                        (Stock: <?= number_format($material['stock'], 2) ?> <?= safe_output($material['unit']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="form-label-modern">Quantity (grams) <span class="text-danger">*</span></label>
                            <input type="number" name="quantity_needed" class="form-control-modern" step="1" min="1" required placeholder="50">
                            <small style="color: #64748b; font-size: 0.8rem;">Grams needed per unit produced</small>
                        </div>
                        <div style="display: flex; align-items: flex-end;">
                            <button type="submit" class="btn-modern btn-success-modern" style="width: 100%;">
                                <i class="fas fa-plus"></i> Add to Formula
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Current Formula Card -->
        <div class="card-modern">
            <div class="card-header-modern info">
                <h5><i class="fas fa-list"></i> Formula: <?= safe_output($selected_product_name) ?></h5>
            </div>
            <div class="card-body-modern">
                <?php if (empty($formulas)): ?>
                    <div class="empty-state">
                        <i class="fas fa-flask"></i>
                        <h4>No Formula Defined</h4>
                        <p>Start by adding raw materials to create the formula for this product</p>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table class="table-modern">
                            <thead>
                                <tr>
                                    <th style="width: 5%; text-align: left;">#</th>
                                    <th style="width: 35%; text-align: center;">Raw Material</th>
                                    <th style="width: 20%; text-align: left;">Needed per Unit</th>
                                    <th style="width: 20%; text-align: left;">Current Stock</th>
                                    <th style="width: 15%; text-align: left;">Max Production</th>
                                    <th style="width: 5%; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $total_max_production = PHP_INT_MAX;
                                foreach ($formulas as $index => $formula): 
                                    $stock_kg = floatval($formula['stock_quantity']); // Stock in kg
                                    $stock_grams = $stock_kg * 1000; // Convert to grams
                                    
                                    // Check if quantity_needed is stored in kg (decimal < 1) or grams (whole number)
                                    $quantity_stored = floatval($formula['quantity_needed']);
                                    if ($quantity_stored < 1 && $quantity_stored > 0) {
                                        // Stored in kg, convert to grams
                                        $needed_grams = $quantity_stored * 1000;
                                    } else {
                                        // Already in grams
                                        $needed_grams = $quantity_stored;
                                    }
                                    
                                    // Calculate max units producible
                                    $max_production = ($needed_grams > 0) ? floor($stock_grams / $needed_grams) : 0;
                                    $total_max_production = min($total_max_production, $max_production);
                                ?>
                                    <tr>
                                        <td><strong><?= $index + 1 ?></strong></td>
                                        <td><strong><?= safe_output($formula['name_raw']) ?></strong></td>
                                        <td>
                                            <strong><?= number_format($needed_grams) ?></strong> g
                                        </td>
                                        <td>
                                            <?= number_format($formula['stock_quantity'], 2) ?> 
                                            <?= safe_output($formula['stock_unit']) ?>
                                        </td>
                                        <td>
                                            <span class="badge-modern <?= ($max_production > 0) ? 'badge-success-modern' : 'badge-danger-modern' ?>">
                                                <?= ($max_production > 0) ? '<i class="fas fa-check"></i>' : '<i class="fas fa-times"></i>' ?>
                                                <?= number_format($max_production) ?> units
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this material from the formula?');">
                                                <input type="hidden" name="action" value="delete_formula">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="formula_id" value="<?= $formula['formula_id'] ?>">
                                                <button type="submit" class="btn-modern btn-danger-modern" style="padding: 0.5rem 1rem;">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php 
                    if ($total_max_production === PHP_INT_MAX) {
                        $total_max_production = 0;
                    }
                    ?>
                    
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i> 
                        <strong>Production Capacity:</strong> Based on current inventory, you can produce up to 
                        <strong style="color: var(--primary-color); font-size: 1.2em;"><?= number_format($total_max_production) ?> units</strong> 
                        of <?= safe_output($selected_product_name) ?>.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($formulas)): ?>
            <div class="production-cta">
                <a href="product-produce.php?product_code=<?= urlencode($selected_product_code) ?>" class="btn-modern btn-primary-modern btn-lg-modern">
                    <i class="fas fa-industry"></i> Start Production Process
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

</main>
</body>
</html>

<?php 
mysqli_close($condb);
?>