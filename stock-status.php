<?php
session_start();
include('header.php');
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    die('<div style="text-align:center; padding:50px; color:#e74c3c;"><h2>Database connection failed</h2><p>Please try again later.</p></div>');
}

if (mysqli_connect_errno()) {
    die('<div style="text-align:center; padding:50px; color:#e74c3c;"><h2>Database connection error</h2><p>Please try again later.</p></div>');
}

// Get filter parameters with proper sanitization
$search_term = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$stock_filter = isset($_GET['stock_filter']) && is_string($_GET['stock_filter'])
    ? trim($_GET['stock_filter'])
    : 'all';
$sort_by = isset($_GET['sort_by']) && is_string($_GET['sort_by']) ? trim($_GET['sort_by']) : 'name';
$sort_order = isset($_GET['sort_order']) && is_string($_GET['sort_order'])
    ? strtoupper(trim($_GET['sort_order']))
    : 'ASC';

// Validate sort parameters (whitelist)
$allowed_sorts = ['name', 'supplied', 'used', 'balance'];
$allowed_orders = ['ASC', 'DESC'];
$allowed_filters = ['all', 'low', 'out', 'normal'];

if (!in_array($sort_by, $allowed_sorts, true)) $sort_by = 'name';
if (!in_array($sort_order, $allowed_orders, true)) $sort_order = 'ASC';
if (!in_array($stock_filter, $allowed_filters, true)) $stock_filter = 'all';

// Build ORDER BY clause (safe since values are whitelisted)
$order_clause = '';
switch($sort_by) {
    case 'name': $order_clause = 'r.name_raw ' . $sort_order; break;
    case 'supplied': $order_clause = 'total_supplied ' . $sort_order; break;
    case 'used': $order_clause = 'total_used ' . $sort_order; break;
    case 'balance': $order_clause = 'stock_balance ' . $sort_order; break;
}

// Enhanced SQL query with proper joins
$stock_query = "
SELECT
    r.raw_code,
    r.name_raw,
    r.unit,
    COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = r.raw_code), 0) AS total_supplied,
    COALESCE((
        SELECT SUM(pr.quantity_needed * p.quantity_produced)
        FROM product_raw pr
        JOIN production p ON p.product_code = pr.product_code
        WHERE pr.raw_code = r.raw_code
    ), 0) AS total_used,
    COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = r.raw_code), 0)
        - COALESCE((
            SELECT SUM(pr.quantity_needed * p.quantity_produced)
            FROM product_raw pr
            JOIN production p ON p.product_code = pr.product_code
            WHERE pr.raw_code = r.raw_code
        ), 0) AS stock_balance
FROM raw_material r
";

// Add search filter if provided
$params = [];
$types = '';

if (!empty($search_term)) {
    $stock_query .= " WHERE r.name_raw LIKE ? ";
    $search_param = "%$search_term%";
    $params[] = $search_param;
    $types .= 's';
}

$stock_query .= " ORDER BY " . $order_clause;

// Prepare and execute query using prepared statement
$stmt = mysqli_prepare($condb, $stock_query);

if (!$stmt) {
    error_log("Failed to prepare stock query: " . mysqli_error($condb));
    mysqli_close($condb);
    die('<div style="text-align:center; padding:50px; color:#e74c3c;"><h2>System Error</h2><p>Unable to load stock data.</p></div>');
}

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

if (!mysqli_stmt_execute($stmt)) {
    error_log("Failed to execute stock query: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    mysqli_close($condb);
    die('<div style="text-align:center; padding:50px; color:#e74c3c;"><h2>Query Error</h2><p>Unable to retrieve stock data.</p></div>');
}

$execute = mysqli_stmt_get_result($stmt);

if (!$execute) {
    error_log("Failed to get stock query results: " . mysqli_error($condb));
    mysqli_stmt_close($stmt);
    mysqli_close($condb);
    die('<div style="text-align:center; padding:50px; color:#e74c3c;"><h2>Query Error</h2><p>Unable to retrieve stock data.</p></div>');
}

// Process results and calculate statistics
$stock_data = [];
$total_materials = 0;
$low_stock_count = 0;
$out_of_stock_count = 0;
$total_value_supplied = 0;
$total_value_used = 0;

while ($row = mysqli_fetch_assoc($execute)) {
    $stock_balance = floatval($row['stock_balance']);
    
    // Apply stock filter
    $include_row = true;
    if ($stock_filter === 'low' && $stock_balance > 20) $include_row = false;
    if ($stock_filter === 'out' && $stock_balance > 0) $include_row = false;
    if ($stock_filter === 'normal' && $stock_balance <= 20) $include_row = false;
    
    if ($include_row) {
        $stock_data[] = $row;
        $total_materials++;
        
        if ($stock_balance <= 0) $out_of_stock_count++;
        elseif ($stock_balance <= 20) $low_stock_count++;
        
        $total_value_supplied += floatval($row['total_supplied']);
        $total_value_used += floatval($row['total_used']);
    }
}

mysqli_stmt_close($stmt);
mysqli_close($condb);

// Safe output variables
$safe_search = htmlspecialchars($search_term, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Balance Dashboard</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 90px 20px 20px 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            text-align: center;
            margin-bottom: 20px;
        }

        .page-header h1 {
            margin: 0;
            font-size: 2.5em;
            color: #2c3e50;
            background: linear-gradient(45deg, #1abc9c, #3498db);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-header p {
            margin: 10px 0 0 0;
            color: #666;
            font-size: 1.1em;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            text-align: center;
            transition: transform 0.3s ease;
            opacity: 0;
            animation: fadeInUp 0.6s ease forwards;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .stat-label {
            color: #666;
            font-size: 1em;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }

        .controls-section {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            margin-bottom: 20px;
        }

        .export-form {
            margin-top: 12px;
            text-align: right;
        }

        .controls-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 20px;
            align-items: end;
        }

        .search-group {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .search-input {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            min-width: 200px;
        }

        .search-input:focus {
            outline: none;
            border-color: #1abc9c;
        }

        .filter-select, .sort-select {
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            background: white;
            cursor: pointer;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .table-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            overflow: hidden;
        }

        .table-wrapper {
            overflow-x: auto;
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }

        .stock-table {
            width: 100%;
            border-collapse: collapse;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: white;
        }

        .stock-table th,
        .stock-table td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .stock-table thead {
            background: linear-gradient(135deg, #1abc9c, #16a085);
            color: white;
        }

        .stock-table thead th {
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .stock-table tbody tr {
            transition: all 0.3s ease;
        }

        .stock-table tbody tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        .stock-table tbody tr:hover {
            background-color: #e3f2fd;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .text-right {
            text-align: right;
        }

        .stock-normal {
            color: #28a745;
            font-weight: 600;
        }

        .stock-low {
            color: #ffc107;
            font-weight: 600;
            background: rgba(255, 193, 7, 0.1);
            padding: 2px 8px;
            border-radius: 4px;
        }

        .stock-out {
            color: #dc3545;
            font-weight: 600;
            background: rgba(220, 53, 69, 0.1);
            padding: 2px 8px;
            border-radius: 4px;
        }

        .unit-text {
            font-size: 0.85em;
            color: #666;
            margin-left: 5px;
        }

        .material-code {
            font-size: 0.85em;
            color: #999;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #666;
            font-size: 1.1em;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #17a2b8;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 70px 15px 15px 15px;
            }

            .controls-grid {
                grid-template-columns: 1fr;
                gap: 15px;
            }

            .search-group {
                flex-direction: column;
            }

            .search-input {
                min-width: unset;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .stock-table th,
            .stock-table td {
                padding: 10px 8px;
                font-size: 14px;
            }
        }

        @media print {
            @page {
                margin: 0;
            }

            * {
                margin: 0 !important;
                padding: 0 !important;
                box-sizing: border-box !important;
            }

            body {
                background: white !important;
                font-size: 9pt !important;
                line-height: 1.2 !important;
                padding: 10mm !important;
            }

            .page-header, .btn, .controls-section, .stats-grid, .print-header, .print-stats, .alert {
                display: none !important;
            }

            .container {
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .table-container {
                background: white !important;
                border-radius: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                margin: 0 !important;
            }

            .table-wrapper {
                border: none !important;
                overflow: visible !important;
            }

            .stock-table {
                width: 100% !important;
                border-collapse: collapse !important;
                border: 1px solid #000 !important;
            }

            .stock-table thead {
                background: #1abc9c !important;
                color: white !important;
            }

            .stock-table th {
                padding: 8px !important;
                font-size: 9pt !important;
                font-weight: bold !important;
                border: 1px solid #000 !important;
                text-align: left !important;
            }

            .stock-table td {
                padding: 6px !important;
                border: 1px solid #ddd !important;
                font-size: 9pt !important;
            }

            .stock-table tbody tr:nth-child(even) {
                background: #f5f5f5 !important;
            }

            .stock-table tbody tr:hover {
                background: #f5f5f5 !important;
            }

            .stock-normal, .stock-low, .stock-out {
                background: none !important;
                padding: 0 !important;
                color: #000 !important;
            }

            .text-right {
                text-align: right !important;
            }

            .unit-text {
                margin-left: 2px !important;
                color: #666 !important;
            }

            .material-code {
                font-size: 8pt !important;
                color: #666 !important;
            }

            .print-footer {
                display: block !important;
                margin-top: 10mm !important;
                padding-top: 5mm !important;
                border-top: 2px solid #000 !important;
                font-size: 8pt !important;
            }

            .print-footer-grid {
                display: grid !important;
                grid-template-columns: repeat(3, 1fr) !important;
                gap: 5mm !important;
                margin-top: 5mm !important;
            }

            .print-footer-item {
                padding: 5mm !important;
                border: 1px solid #ddd !important;
                text-align: center !important;
            }

            .print-footer-label {
                font-weight: bold !important;
                font-size: 8pt !important;
            }

            .print-footer-value {
                font-size: 11pt !important;
                font-weight: bold !important;
                color: #1abc9c !important;
                margin-top: 2mm !important;
            }

            .no-data {
                padding: 20px !important;
                text-align: center !important;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h1>Stock Balance Dashboard</h1>
            <p>Monitor raw material stock levels, usage patterns, and inventory analytics</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card" style="animation-delay: 0s;">
                <div class="stat-number" style="color: #3498db;"><?php echo number_format($total_materials); ?></div>
                <div class="stat-label">Total Materials</div>
            </div>
            <div class="stat-card" style="animation-delay: 0.1s;">
                <div class="stat-number" style="color: #e74c3c;"><?php echo number_format($out_of_stock_count); ?></div>
                <div class="stat-label">Out of Stock</div>
            </div>
            <div class="stat-card" style="animation-delay: 0.2s;">
                <div class="stat-number" style="color: #f39c12;"><?php echo number_format($low_stock_count); ?></div>
                <div class="stat-label">Low Stock</div>
            </div>
            <div class="stat-card" style="animation-delay: 0.3s;">
                <div class="stat-number" style="color: #27ae60;"><?php echo number_format($total_materials - $low_stock_count - $out_of_stock_count); ?></div>
                <div class="stat-label">Normal Stock</div>
            </div>
        </div>

        <div class="controls-section">
            <form method="GET" action="">
                <div class="controls-grid">
                    <div class="search-group">
                        <input type="text" name="search" class="search-input" 
                               placeholder="Search materials..." 
                               value="<?php echo $safe_search; ?>">
                        
                        <select name="stock_filter" class="filter-select">
                            <option value="all" <?php echo $stock_filter === 'all' ? 'selected' : ''; ?>>All Stock Levels</option>
                            <option value="out" <?php echo $stock_filter === 'out' ? 'selected' : ''; ?>>Out of Stock</option>
                            <option value="low" <?php echo $stock_filter === 'low' ? 'selected' : ''; ?>>Low Stock</option>
                            <option value="normal" <?php echo $stock_filter === 'normal' ? 'selected' : ''; ?>>Normal Stock</option>
                        </select>
                        
                        <select name="sort_by" class="sort-select">
                            <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Sort by Name</option>
                            <option value="supplied" <?php echo $sort_by === 'supplied' ? 'selected' : ''; ?>>Sort by Supplied</option>
                            <option value="used" <?php echo $sort_by === 'used' ? 'selected' : ''; ?>>Sort by Used</option>
                            <option value="balance" <?php echo $sort_by === 'balance' ? 'selected' : ''; ?>>Sort by Balance</option>
                        </select>
                        
                        <select name="sort_order" class="sort-select">
                            <option value="ASC" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Ascending</option>
                            <option value="DESC" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Descending</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                </div>
            </form>
            <form method="GET" action="stock-export.php" class="export-form">
                <input type="hidden" name="search" value="<?php echo $safe_search; ?>">
                <input type="hidden" name="stock_filter" value="<?php echo htmlspecialchars($stock_filter, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="sort_by" value="<?php echo htmlspecialchars($sort_by, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="sort_order" value="<?php echo htmlspecialchars($sort_order, ENT_QUOTES, 'UTF-8'); ?>">
                <button type="submit" class="btn btn-primary">Export CSV</button>
            </form>
        </div>

        <div class="table-container">
            <div class="table-wrapper">
                <table class="stock-table">
                    <thead>
                        <tr>
                            <th>Material Name</th>
                            <th class="text-right">Supplied</th>
                            <th class="text-right">Used</th>
                            <th class="text-right">Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($stock_data)): ?>
                        <tr>
                            <td colspan="4" class="no-data">
                                No materials found matching your criteria.
                                <?php if (!empty($search_term) || $stock_filter !== 'all'): ?>
                                    <br><a href="?" style="color: #3498db;">Clear filters</a> to view all materials.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stock_data as $material): ?>
                            <?php
                            $stock_balance = floatval($material['stock_balance']);
                            $unit = htmlspecialchars($material['unit'] ?? 'units', ENT_QUOTES, 'UTF-8');
                            
                            $stock_class = 'stock-normal';
                            $stock_status = 'Normal';
                            
                            if ($stock_balance <= 0) {
                                $stock_class = 'stock-out';
                                $stock_status = 'Out of Stock';
                            } elseif ($stock_balance <= 20) {
                                $stock_class = 'stock-low';
                                $stock_status = 'Low Stock';
                            }
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($material['name_raw'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <br><span class="material-code"><?php echo htmlspecialchars($material['raw_code'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </td>
                                <td class="text-right">
                                    <?php echo number_format($material['total_supplied'], 2); ?>
                                    <span class="unit-text"><?php echo $unit; ?></span>
                                </td>
                                <td class="text-right">
                                    <?php echo number_format($material['total_used'], 2); ?>
                                    <span class="unit-text"><?php echo $unit; ?></span>
                                </td>
                                <td class="text-right">
                                    <span class="<?php echo $stock_class; ?>" title="<?php echo $stock_status; ?>">
                                        <?php echo number_format($stock_balance, 2); ?>
                                        <span class="unit-text"><?php echo $unit; ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (!empty($stock_data)): ?>
            <div class="print-footer" style="display: none;">
                <div class="print-footer-grid">
                    <div class="print-footer-item">
                        <div class="print-footer-label">Total Supplied</div>
                        <div class="print-footer-value"><?php echo number_format($total_value_supplied, 2); ?></div>
                    </div>
                    <div class="print-footer-item">
                        <div class="print-footer-label">Total Used</div>
                        <div class="print-footer-value"><?php echo number_format($total_value_used, 2); ?></div>
                    </div>
                    <div class="print-footer-item">
                        <div class="print-footer-label">Net Balance</div>
                        <div class="print-footer-value"><?php echo number_format($total_value_supplied - $total_value_used, 2); ?></div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const filterSelects = document.querySelectorAll('select[name="stock_filter"], select[name="sort_by"], select[name="sort_order"]');
            filterSelects.forEach(select => {
                select.addEventListener('change', function() {
                    this.form.submit();
                });
            });

            const searchInput = document.querySelector('input[name="search"]');
            let searchTimeout;
            
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    clearTimeout(searchTimeout);
                    searchTimeout = setTimeout(() => {
                        this.form.submit();
                    }, 500);
                });
            }
        });
    </script>

</body>
</html>