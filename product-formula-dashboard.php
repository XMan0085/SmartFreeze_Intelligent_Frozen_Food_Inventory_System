<?php
// Set page title
$page_title = "Product Formula Dashboard";

// Include header and database connection
include('header.php');
include('connection.php');

// Function to safely output data
function safe_output_dash($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Get all products with their formulas
$products_with_formulas = [];
$query = "SELECT DISTINCT p.product_id, p.product_code, p.product_name, p.quantity, p.price
          FROM product p
          LEFT JOIN product_raw pr ON p.product_code = pr.product_code
          ORDER BY p.product_name ASC";
$result = mysqli_query($condb, $query);

while ($product = mysqli_fetch_assoc($result)) {
    $product_code = $product['product_code'];
    
    // Get formula details with CALCULATED STOCK BALANCE
    $formula_query = "
        SELECT
            rm.raw_material_id,
            rm.raw_code,
            rm.name_raw,
            rm.unit,
            pr.quantity_needed,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = rm.raw_code), 0) AS total_supplied,
            COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = rm.raw_code
            ), 0) AS total_used,
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = rm.raw_code), 0)
            - COALESCE((
                SELECT SUM(prm.quantity_needed * prod.quantity_produced)
                FROM product_raw prm
                JOIN production prod ON prod.product_code = prm.product_code
                WHERE prm.raw_code = rm.raw_code
            ), 0) AS stock_balance
        FROM product_raw pr
        JOIN raw_material rm ON pr.raw_code = rm.raw_code
        WHERE pr.product_code = ?
        ORDER BY rm.name_raw
    ";
    
    $stmt = mysqli_prepare($condb, $formula_query);
    mysqli_stmt_bind_param($stmt, "s", $product_code);
    mysqli_stmt_execute($stmt);
    $formula_result = mysqli_stmt_get_result($stmt);
    
    $formulas = [];
    $max_producible = PHP_INT_MAX;
    
    while ($formula = mysqli_fetch_assoc($formula_result)) {
        $stock_balance = floatval($formula['stock_balance']);
        $needed = floatval($formula['quantity_needed']);
        
        // Calculate max units based on stock balance
        $max_units = ($needed > 0) ? floor($stock_balance / $needed) : 0;
        $max_producible = min($max_producible, $max_units);
        
        $formula['stock'] = $stock_balance; // For backward compatibility
        $formula['max_units'] = $max_units;
        $formulas[] = $formula;
    }
    mysqli_stmt_close($stmt);
    
    if ($max_producible === PHP_INT_MAX) {
        $max_producible = 0;
    }
    
    $product['formulas'] = $formulas;
    $product['max_producible'] = $max_producible;
    $products_with_formulas[] = $product;
}

// Statistics
$total_products = count($products_with_formulas);
$products_with_formula = 0;

foreach ($products_with_formulas as $product) {
    if (count($product['formulas']) > 0) {
        $products_with_formula++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 100px 20px 40px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-header {
            text-align: center;
            color: white;
            margin-bottom: 40px;
        }

        .page-header h2 {
            font-size: 2.5em;
            margin: 0 0 10px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .page-header p {
            font-size: 1.1em;
            opacity: 0.9;
            margin: 0;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .search-box {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }

        .products-container {
            display: grid;
            gap: 20px;
        }

        .product-item {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-item:hover {
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            transform: translateY(-2px);
        }

        .product-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: grid;
            grid-template-columns: 1fr auto auto auto;
            gap: 20px;
            align-items: center;
        }

        .product-info h3 {
            margin: 0 0 5px 0;
            font-size: 1.3em;
        }

        .product-code {
            color: rgba(255,255,255,0.8);
            font-size: 0.9em;
        }

        .header-stat {
            text-align: center;
            padding: 0 15px;
            border-right: 1px solid rgba(255,255,255,0.2);
        }

        .header-stat:last-child {
            border-right: none;
        }

        .header-stat-label {
            font-size: 0.8em;
            opacity: 0.9;
            text-transform: uppercase;
        }

        .header-stat-value {
            font-size: 1.5em;
            font-weight: bold;
            margin-top: 3px;
        }

        .product-content {
            padding: 20px;
        }

        .materials-section {
            margin-bottom: 20px;
        }

        .section-title {
            font-weight: 600;
            color: #667eea;
            margin: 0 0 15px 0;
            font-size: 0.95em;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .materials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 12px;
        }

        .material-card {
            background: #f8f9fa;
            padding: 12px;
            border-radius: 8px;
            border-left: 3px solid #667eea;
        }

        .material-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }

        .material-code {
            color: #6c757d;
            font-size: 0.8em;
            margin-bottom: 8px;
        }

        .material-details {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85em;
        }

        .needed {
            color: #667eea;
            font-weight: 600;
        }

        .stock-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 0.75em;
            font-weight: 600;
        }

        .stock-good { background: #d4edda; color: #155724; }
        .stock-low { background: #fff3cd; color: #856404; }
        .stock-out { background: #f8d7da; color: #721c24; }

        .no-formula {
            background: #fff3cd;
            padding: 15px;
            border-radius: 8px;
            color: #856404;
            text-align: center;
        }

        .production-capacity {
            background: linear-gradient(135deg, #e7f3ff, #d4e9ff);
            padding: 15px;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .capacity-label {
            font-weight: 600;
            color: #1e3a8a;
        }

        .capacity-value {
            font-size: 1.4em;
            font-weight: bold;
            color: #3498db;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 4em;
            color: rgba(255,255,255,0.3);
            margin-bottom: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .stat-number {
            font-size: 2.8em;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .stat-number.primary { color: #3498db; }
        .stat-number.success { color: #28a745; }
        .stat-number.warning { color: #ffc107; }

        .stat-label {
            color: #6c757d;
            font-size: 1em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        @media (max-width: 1024px) {
            .product-header {
                grid-template-columns: 1fr auto;
                gap: 15px;
            }

            .header-stat {
                padding: 0 10px;
                border-right: 1px solid rgba(255,255,255,0.2);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 90px 15px 20px;
            }

            .page-header h2 {
                font-size: 2em;
            }

            .product-header {
                grid-template-columns: 1fr;
                gap: 10px;
            }

            .header-stat {
                border-right: none;
                border-bottom: 1px solid rgba(255,255,255,0.2);
                padding: 10px 0;
            }

            .header-stat:last-child {
                border-bottom: none;
            }

            .materials-grid {
                grid-template-columns: 1fr;
            }

            .production-capacity {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <div class="page-header">
            <h2><i class="fas fa-flask"></i> Product Formula Dashboard</h2>
            <p>View all products and their raw material composition with real-time stock</p>
        </div>

        <div class="action-buttons">
            <a href="product-list.php" class="btn btn-primary">
                <i class="fas fa-arrow-left"></i> Back to Products
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Home
            </a>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number primary"><?= $total_products ?></div>
                <div class="stat-label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="stat-number success"><?= $products_with_formula ?></div>
                <div class="stat-label">With Formula</div>
            </div>
            <div class="stat-card">
                <div class="stat-number warning"><?= $total_products - $products_with_formula ?></div>
                <div class="stat-label">Without Formula</div>
            </div>
        </div>

        <!-- Search -->
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Search products by name or code..." onkeyup="filterProducts()">
        </div>

        <!-- Products List -->
        <div class="products-container" id="productsContainer">
            <?php if (empty($products_with_formulas)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>No products found</p>
                </div>
            <?php else: ?>
                <?php foreach ($products_with_formulas as $product): ?>
                    <div class="product-item" data-search="<?= strtolower($product['product_name'] . ' ' . $product['product_code']) ?>">
                        <div class="product-header">
                            <div class="product-info">
                                <h3><?= safe_output_dash($product['product_name']) ?></h3>
                                <div class="product-code"><i class="fas fa-barcode"></i> <?= safe_output_dash($product['product_code']) ?></div>
                            </div>
                            
                            <div class="header-stat">
                                <div class="header-stat-label">Stock</div>
                                <div class="header-stat-value"><?= number_format($product['quantity']) ?></div>
                            </div>
                            
                            <div class="header-stat">
                                <div class="header-stat-label">Price</div>
                                <div class="header-stat-value">RM <?= number_format($product['price'], 2) ?></div>
                            </div>

                            <div class="header-stat">
                                <div class="header-stat-label">Ingredients</div>
                                <div class="header-stat-value"><?= count($product['formulas']) ?></div>
                            </div>
                        </div>

                        <div class="product-content">
                            <?php if (count($product['formulas']) > 0): ?>
                                <div class="materials-section">
                                    <div class="section-title">
                                        <i class="fas fa-cube"></i> Raw Materials Used (Per Unit)
                                    </div>
                                    <div class="materials-grid">
                                        <?php foreach ($product['formulas'] as $formula): 
                                            $stock_balance = floatval($formula['stock']);
                                            
                                            if ($stock_balance <= 0) {
                                                $stock_class = 'stock-out';
                                            } elseif ($stock_balance <= 20) {
                                                $stock_class = 'stock-low';
                                            } else {
                                                $stock_class = 'stock-good';
                                            }
                                            
                                            // Convert quantity needed to grams for display if unit is kg
                                            $needed_display = $formula['quantity_needed'];
                                            $needed_unit = 'kg';
                                            if (strtolower($formula['unit']) === 'kg') {
                                                $needed_display = $formula['quantity_needed'] * 1000;
                                                $needed_unit = 'g';
                                            }
                                        ?>
                                            <div class="material-card">
                                                <div class="material-name"><?= safe_output_dash($formula['name_raw']) ?></div>
                                                <div class="material-code"><?= safe_output_dash($formula['raw_code']) ?></div>
                                                <div class="material-details">
                                                    <span class="needed">Need: <?= number_format($needed_display, 2) ?> <?= $needed_unit ?></span>
                                                    <span class="stock-badge <?= $stock_class ?>">
                                                        Stock: <?= number_format($stock_balance, 2) ?> <?= safe_output_dash($formula['unit']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="production-capacity">
                                    <span class="capacity-label"><i class="fas fa-industry"></i> Maximum Production Capacity</span>
                                    <span class="capacity-value"><?= number_format($product['max_producible']) ?> units</span>
                                </div>
                            <?php else: ?>
                                <div class="no-formula">
                                    <i class="fas fa-exclamation-triangle"></i> No Formula Defined for This Product
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function filterProducts() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const products = document.querySelectorAll('.product-item');
            let visibleCount = 0;

            products.forEach(product => {
                const searchData = product.getAttribute('data-search');
                if (searchData.includes(searchTerm)) {
                    product.style.display = '';
                    visibleCount++;
                } else {
                    product.style.display = 'none';
                }
            });

            if (visibleCount === 0 && searchTerm) {
                const container = document.getElementById('productsContainer');
                if (!document.getElementById('no-results')) {
                    const noResults = document.createElement('div');
                    noResults.id = 'no-results';
                    noResults.className = 'empty-state';
                    noResults.innerHTML = '<i class="fas fa-search"></i><p>No products found matching your search</p>';
                    container.appendChild(noResults);
                }
            } else {
                const noResults = document.getElementById('no-results');
                if (noResults) noResults.remove();
            }
        }
    </script>

</main>
</body>
</html>

<?php 
mysqli_close($condb);
?>