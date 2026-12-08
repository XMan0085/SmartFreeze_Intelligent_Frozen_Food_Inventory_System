<?php
// Set page title
$page_title = "Product Production Status";

// Include header and database connection
include('header.php');
include('connection.php');

// Function to safely output data
function safe_output_status($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Function to format date
function format_date($date) {
    if (!$date) return 'N/A';
    return date("d M Y, H:i", strtotime($date));
}

// Function to get stock status class and label
function get_stock_status($balance) {
    if ($balance <= 0) {
        return ['class' => 'stock-out', 'label' => 'Out of Stock', 'icon' => '⚠️'];
    } elseif ($balance <= 20) {
        return ['class' => 'stock-low', 'label' => 'Low Stock', 'icon' => '⚠️'];
    } elseif ($balance <= 50) {
        return ['class' => 'stock-medium', 'label' => 'Medium Stock', 'icon' => '📦'];
    } else {
        return ['class' => 'stock-good', 'label' => 'Good Stock', 'icon' => '✓'];
    }
}

// Pagination settings
$items_per_page = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Search functionality
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build WHERE clause for search
$where_conditions = [];
$params = [];
$param_types = '';

if (!empty($search)) {
    $where_conditions[] = "(p.product_name LIKE ? OR pr.production_id LIKE ? OR p.product_code LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $param_types .= 'sss';
}

if (!empty($date_from)) {
    $where_conditions[] = "DATE(pr.production_date) >= ?";
    $params[] = $date_from;
    $param_types .= 's';
}

if (!empty($date_to)) {
    $where_conditions[] = "DATE(pr.production_date) <= ?";
    $params[] = $date_to;
    $param_types .= 's';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count for pagination
$count_query = "SELECT COUNT(DISTINCT pr.production_id) as total
               FROM production pr
               JOIN product p ON pr.product_code = p.product_code
               $where_clause";

if (!empty($params)) {
    $count_stmt = mysqli_prepare($condb, $count_query);
    mysqli_stmt_bind_param($count_stmt, $param_types, ...$params);
    mysqli_stmt_execute($count_stmt);
    $count_result = mysqli_stmt_get_result($count_stmt);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
    mysqli_stmt_close($count_stmt);
} else {
    $count_result = mysqli_query($condb, $count_query);
    $total_records = mysqli_fetch_assoc($count_result)['total'];
}

$total_pages = ceil($total_records / $items_per_page);

// Get statistics
$stats_query = "SELECT 
    COUNT(DISTINCT pr.production_id) as total_productions,
    SUM(pr.quantity_produced) as total_units,
    COUNT(DISTINCT p.product_code) as unique_products
FROM production pr
JOIN product p ON pr.product_code = p.product_code";

$stats_result = mysqli_query($condb, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);

// Get production records
$main_query = "SELECT pr.production_id, pr.product_code, pr.quantity_produced, 
               pr.production_date, p.product_name, p.quantity as product_stock
               FROM production pr
               JOIN product p ON pr.product_code = p.product_code
               $where_clause
               ORDER BY pr.production_date DESC
               LIMIT ? OFFSET ?";

$paginated_params = $params;
$paginated_params[] = $items_per_page;
$paginated_params[] = $offset;
$paginated_types = $param_types . 'ii';

$stmt = mysqli_prepare($condb, $main_query);
mysqli_stmt_bind_param($stmt, $paginated_types, ...$paginated_params);
mysqli_stmt_execute($stmt);
$prod_result = mysqli_stmt_get_result($stmt);

$productions = [];
while ($row = mysqli_fetch_assoc($prod_result)) {
    $productions[] = $row;
}
mysqli_stmt_close($stmt);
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
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2.8em;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .stat-number.primary { color: #3498db; }
        .stat-number.success { color: #27ae60; }
        .stat-number.info { color: #9b59b6; }

        .stat-label {
            color: #6c757d;
            font-size: 1em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .controls-section {
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .controls-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            color: #374151;
            font-size: 0.9em;
        }

        .form-control {
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            padding: 12px 20px;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(149, 165, 166, 0.3);
        }

        .production-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .prod-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .prod-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .prod-id {
            font-weight: 700;
            font-size: 1em;
        }

        .prod-qty {
            background: rgba(255, 255, 255, 0.2);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: 600;
        }

        .card-body {
            padding: 20px;
        }

        .prod-name {
            margin: 0 0 12px 0;
            font-size: 1.2em;
            color: #1f2937;
            font-weight: 600;
        }

        .prod-meta {
            display: grid;
            gap: 8px;
            font-size: 0.9em;
            color: #6b7280;
            margin-bottom: 15px;
        }

        .prod-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .prod-meta-item i {
            width: 16px;
            text-align: center;
            color: #667eea;
        }

        .card-footer {
            background: #f9fafb;
            padding: 15px 20px;
            border-top: 1px solid #e5e7eb;
        }

        .raw-materials-section {
            font-size: 0.9em;
        }

        .raw-title {
            font-weight: 600;
            color: #374151;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .raw-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .raw-item:last-child {
            border-bottom: none;
        }

        .raw-name {
            color: #1f2937;
            font-weight: 500;
            flex: 1;
        }

        .raw-qty {
            color: #6b7280;
            margin: 0 12px;
        }

        .stock-badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85em;
            font-weight: 600;
        }

        .stock-out {
            background: #fee2e2;
            color: #dc2626;
        }

        .stock-low {
            background: #ffedd5;
            color: #ea580c;
        }

        .stock-medium {
            background: #fef3c7;
            color: #ca8a04;
        }

        .stock-good {
            background: #d1fae5;
            color: #16a34a;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 30px;
        }

        .page-btn {
            padding: 10px 16px;
            background: white;
            border: 2px solid #e1e5e9;
            color: #374151;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            min-width: 45px;
            text-align: center;
        }

        .page-btn:hover {
            background: #f3f4f6;
            border-color: #667eea;
        }

        .page-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }

        .page-info {
            color: white;
            font-weight: 600;
            padding: 0 15px;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            color: #6b7280;
        }

        .no-data i {
            font-size: 4em;
            opacity: 0.3;
            margin-bottom: 20px;
        }

        .no-data h3 {
            margin: 15px 0 10px;
            color: #374151;
        }

        @media (max-width: 1024px) {
            .controls-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                padding: 90px 15px 20px;
            }

            .page-header h2 {
                font-size: 2em;
            }

            .controls-grid {
                grid-template-columns: 1fr;
            }

            .production-grid {
                grid-template-columns: 1fr;
            }

            .pagination {
                flex-wrap: wrap;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="page-header">
            <h2><i class="fas fa-chart-line"></i> Production Status Dashboard</h2>
            <p>Track production history and raw material usage</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number primary"><?= number_format($stats['total_productions']) ?></div>
                <div class="stat-label">Total Productions</div>
            </div>
            <div class="stat-card">
                <div class="stat-number success"><?= number_format($stats['total_units']) ?></div>
                <div class="stat-label">Units Produced</div>
            </div>
            <div class="stat-card">
                <div class="stat-number info"><?= number_format($stats['unique_products']) ?></div>
                <div class="stat-label">Unique Products</div>
            </div>
        </div>

        <!-- Controls -->
        <div class="controls-section">
            <form method="GET" action="">
                <div class="controls-grid">
                    <div class="form-group">
                        <label><i class="fas fa-search"></i> Search</label>
                        <input type="text" name="search" class="form-control" 
                               value="<?= safe_output_status($search) ?>" 
                               placeholder="Search by product name, code, or production ID...">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-alt"></i> From Date</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="<?= safe_output_status($date_from) ?>">
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar-check"></i> To Date</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="<?= safe_output_status($date_to) ?>">
                    </div>

                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter
                            </button>
                            <a href="product-status.php" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Clear
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Production Cards -->
        <?php if (!empty($productions)): ?>
            <div class="production-grid">
                <?php foreach ($productions as $prod): ?>
                    <div class="prod-card">
                        <div class="card-header">
                            <div class="prod-id">#<?= safe_output_status($prod['production_id']) ?></div>
                            <div class="prod-qty"><?= number_format($prod['quantity_produced']) ?> units</div>
                        </div>

                        <div class="card-body">
                            <h3 class="prod-name"><?= safe_output_status($prod['product_name']) ?></h3>
                            
                            <div class="prod-meta">
                                <div class="prod-meta-item">
                                    <i class="fas fa-barcode"></i>
                                    <span><?= safe_output_status($prod['product_code']) ?></span>
                                </div>
                                <div class="prod-meta-item">
                                    <i class="fas fa-clock"></i>
                                    <span><?= format_date($prod['production_date']) ?></span>
                                </div>
                                <div class="prod-meta-item">
                                    <i class="fas fa-box"></i>
                                    <span>Current Stock: <?= number_format($prod['product_stock']) ?> units</span>
                                </div>
                            </div>
                        </div>

                        <div class="card-footer">
                            <div class="raw-materials-section">
                                <?php
                                // Get raw materials with CALCULATED STOCK BALANCE
                                $raw_query = "
                                    SELECT
                                        rm.name_raw,
                                        rm.raw_code,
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
                                    LIMIT 5
                                ";

                                $raw_stmt = mysqli_prepare($condb, $raw_query);
                                mysqli_stmt_bind_param($raw_stmt, "s", $prod['product_code']);
                                mysqli_stmt_execute($raw_stmt);
                                $raw_result = mysqli_stmt_get_result($raw_stmt);

                                if (mysqli_num_rows($raw_result) > 0):
                                ?>
                                    <div class="raw-title">
                                        <i class="fas fa-cubes"></i> Materials Used:
                                    </div>
                                    <?php while ($raw = mysqli_fetch_assoc($raw_result)): 
                                        $stock_balance = floatval($raw['stock_balance']);
                                        $stock_info = get_stock_status($stock_balance);
                                        
                                        // Convert to grams for display if unit is kg
                                        $qty_display = $raw['quantity_needed'];
                                        $qty_unit = 'kg';
                                        if (strtolower($raw['unit']) === 'kg') {
                                            $qty_display = $raw['quantity_needed'] * 1000;
                                            $qty_unit = 'g';
                                        }
                                    ?>
                                        <div class="raw-item">
                                            <span class="raw-name"><?= safe_output_status($raw['name_raw']) ?></span>
                                            <span class="raw-qty"><?= number_format($qty_display, 2) ?> <?= $qty_unit ?>/unit</span>
                                            <span class="stock-badge <?= $stock_info['class'] ?>">
                                                <?= $stock_info['icon'] ?> <?= number_format($stock_balance, 2) ?> <?= safe_output_status($raw['unit']) ?>
                                            </span>
                                        </div>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <div style="text-align: center; color: #9ca3af; padding: 10px;">
                                        <i class="fas fa-info-circle"></i> No raw materials defined
                                    </div>
                                <?php endif; ?>
                                <?php mysqli_stmt_close($raw_stmt); ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): 
                        $query_params = $_GET;
                        $query_params['page'] = $page - 1;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>" class="page-btn">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php
                    $start_page = max(1, $page - 2);
                    $end_page = min($total_pages, $page + 2);

                    for ($i = $start_page; $i <= $end_page; $i++):
                        $query_params = $_GET;
                        $query_params['page'] = $i;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>" 
                           class="page-btn <?= ($i == $page) ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <span class="page-info">
                        <?= (($page - 1) * $items_per_page + 1) ?> - <?= min($page * $items_per_page, $total_records) ?> of <?= number_format($total_records) ?>
                    </span>

                    <?php if ($page < $total_pages): 
                        $query_params = $_GET;
                        $query_params['page'] = $page + 1;
                    ?>
                        <a href="?<?= http_build_query($query_params) ?>" class="page-btn">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="no-data">
                <i class="fas fa-industry"></i>
                <h3>No Production Records Found</h3>
                <p><?= !empty($search) || !empty($date_from) || !empty($date_to) ? 
                    "No results match your filters. Try adjusting your search criteria." : 
                    "No production activities recorded yet." ?></p>
                <a href="<?= !empty($search) || !empty($date_from) || !empty($date_to) ? 
                    'product-status.php' : 'product-produce.php' ?>" 
                   class="btn btn-primary" style="margin-top: 20px;">
                    <i class="fas fa-<?= !empty($search) || !empty($date_from) || !empty($date_to) ? 
                        'list' : 'plus' ?>"></i>
                    <?= !empty($search) || !empty($date_from) || !empty($date_to) ? 
                        'View All Records' : 'Start Production' ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

</body>
</html>

<?php 
mysqli_close($condb);
?>