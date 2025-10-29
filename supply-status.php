<?php
session_start();
include('header.php');
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    die("<script>alert('System temporarily unavailable. Please try again later.'); window.location.href='index.php';</script>");
}

if (mysqli_connect_errno()) {
    die("<script>alert('Database connection error. Please try again later.'); window.location.href='index.php';</script>");
}

// Get date filter parameters
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$supplier_filter = $_GET['supplier'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supply Status Dashboard</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        h2 {
            text-align: center;
            color: white;
            font-size: 2.5em;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .filter-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            margin-bottom: 20px;
        }

        .filter-card h3 {
            margin: 0 0 20px 0;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            color: #555;
            margin-bottom: 5px;
            font-size: 0.9em;
        }

        .filter-input {
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .filter-input:focus {
            outline: none;
            border-color: #667eea;
            background: #f8faff;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 3em;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .stat-label {
            font-size: 1.1em;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .supplies-table-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            padding: 10px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 25px;
            font-size: 14px;
            width: 300px;
            transition: all 0.3s ease;
        }

        .search-box:focus {
            outline: none;
            border-color: #667eea;
            background: #f8faff;
        }

        .supply-group {
            background: #f8fafc;
            border-radius: 12px;
            margin-bottom: 20px;
            overflow: hidden;
            border-left: 4px solid #667eea;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .group-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            user-select: none;
            transition: background 0.3s ease;
        }

        .group-header:hover {
            background: linear-gradient(135deg, #5568d3 0%, #6a3a92 100%);
        }

        .group-header-left {
            display: flex;
            align-items: center;
            gap: 15px;
            flex: 1;
        }

        .group-info {
            flex: 1;
        }

        .group-date {
            font-size: 1.2em;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .group-supplier {
            font-size: 0.95em;
            opacity: 0.95;
        }

        .group-count {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
            white-space: nowrap;
        }

        .toggle-icon {
            margin-left: 10px;
            transition: transform 0.3s ease;
            font-size: 1.2em;
        }

        .toggle-icon.collapsed {
            transform: rotate(-90deg);
        }

        .group-materials {
            max-height: 500px;
            overflow-y: auto;
            background: white;
            padding: 15px;
        }

        .group-materials.collapsed {
            display: none;
        }

        .delivery-section {
            background: #f0f4f8;
            padding: 12px;
            margin-bottom: 12px;
            border-radius: 8px;
            border-left: 3px solid #667eea;
        }

        .delivery-time {
            font-weight: 600;
            color: #667eea;
            font-size: 0.95em;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .material-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
            align-items: center;
        }

        .material-item:last-child {
            border-bottom: none;
        }

        .material-label {
            font-size: 0.8em;
            color: #7f8c8d;
            text-transform: uppercase;
            font-weight: 600;
            display: none;
        }

        .material-name {
            font-weight: 600;
            color: #333;
        }

        .material-code {
            font-size: 0.85em;
            color: #95a5a6;
        }

        .material-quantity {
            text-align: right;
            font-weight: 600;
            color: #2ecc71;
        }

        .material-unit {
            text-align: right;
            color: #7f8c8d;
            font-size: 0.9em;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            font-size: 0.95em;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .btn-success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(243, 156, 18, 0.3);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-recent {
            background: #e8f5e8;
            color: #2ecc71;
        }

        .status-old {
            background: #fff3cd;
            color: #856404;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 3em;
            margin-bottom: 10px;
            display: block;
            color: #ccc;
        }

        .empty-state a {
            color: #2ecc71;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 768px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            
            .search-box {
                width: 100%;
            }
            
            .table-header {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-grid {
                grid-template-columns: 1fr;
            }

            .material-item {
                grid-template-columns: 1fr;
                gap: 8px;
            }

            .material-label {
                display: block;
            }

            .group-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .group-count {
                margin-top: 10px;
                align-self: flex-start;
            }

            .btn-group {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                justify-content: center;
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .stat-card,
        .supplies-table-container,
        .filter-card {
            animation: fadeInUp 0.6s ease forwards;
            opacity: 1;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Supply Status Dashboard</h2>

        <!-- Date Range Filter Card -->
        <div class="filter-card">
            <h3>
                <i class="fas fa-filter"></i> Filter Supply Records
            </h3>
            <form method="GET" action="">
                <div class="filter-grid">
                    <div class="filter-group">
                        <label for="date_from">From Date</label>
                        <input type="date" id="date_from" name="date_from" class="filter-input" 
                               value="<?= htmlspecialchars($date_from) ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="filter-group">
                        <label for="date_to">To Date</label>
                        <input type="date" id="date_to" name="date_to" class="filter-input" 
                               value="<?= htmlspecialchars($date_to) ?>" max="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="filter-group">
                        <label for="supplier">Supplier (Optional)</label>
                        <select id="supplier" name="supplier" class="filter-input">
                            <option value="">All Suppliers</option>
                            <?php
                            $sup_query = mysqli_query($condb, "SELECT DISTINCT s.supplier_code, s.name FROM supplier s INNER JOIN supplier_raw sr ON s.supplier_code = sr.supplier_code ORDER BY s.name");
                            while ($sup = mysqli_fetch_assoc($sup_query)) {
                                $selected = ($supplier_filter == $sup['supplier_code']) ? 'selected' : '';
                                echo "<option value='{$sup['supplier_code']}' {$selected}>" . htmlspecialchars($sup['name']) . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Apply Filter
                        </button>
                    </div>
                    <div class="filter-group">
                        <a href="supply-status.php" class="btn btn-warning">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <?php
        // Build WHERE clause for filtered query
        $where_clause = "1=1";
        if (!empty($date_from) && !empty($date_to)) {
            $where_clause .= " AND sr.date_supplied BETWEEN '" . mysqli_real_escape_string($condb, $date_from . " 00:00:00") . "' 
                              AND '" . mysqli_real_escape_string($condb, $date_to . " 23:59:59") . "'";
        }
        if (!empty($supplier_filter)) {
            $where_clause .= " AND sr.supplier_code = '" . mysqli_real_escape_string($condb, $supplier_filter) . "'";
        }

        // Get statistics
        $total_supplies = 0;
        $result = mysqli_query($condb, "SELECT COUNT(*) as total FROM supplier_raw sr WHERE {$where_clause}");
        if ($row = mysqli_fetch_assoc($result)) {
            $total_supplies = $row['total'];
        }

        $recent_supplies = 0;
        $result = mysqli_query($condb, "SELECT COUNT(*) as recent FROM supplier_raw sr WHERE {$where_clause} AND date_supplied >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
        if ($row = mysqli_fetch_assoc($result)) {
            $recent_supplies = $row['recent'];
        }

        $total_suppliers = 0;
        $result = mysqli_query($condb, "SELECT COUNT(DISTINCT supplier_code) as suppliers FROM supplier_raw sr WHERE {$where_clause}");
        if ($row = mysqli_fetch_assoc($result)) {
            $total_suppliers = $row['suppliers'];
        }

        $total_materials = 0;
        $result = mysqli_query($condb, "SELECT COUNT(DISTINCT raw_code) as materials FROM supplier_raw sr WHERE {$where_clause}");
        if ($row = mysqli_fetch_assoc($result)) {
            $total_materials = $row['materials'];
        }
        ?>

        <!-- Dashboard Stats -->
        <div class="dashboard-grid">
            <div class="stat-card">
                <div class="stat-number" style="color: #3498db;"><?= number_format($total_supplies) ?></div>
                <div class="stat-label">Total Supplies</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number" style="color: #2ecc71;"><?= number_format($recent_supplies) ?></div>
                <div class="stat-label">Recent (7 days)</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number" style="color: #e74c3c;"><?= number_format($total_suppliers) ?></div>
                <div class="stat-label">Active Suppliers</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number" style="color: #f39c12;"><?= number_format($total_materials) ?></div>
                <div class="stat-label">Materials Supplied</div>
            </div>
        </div>

        <!-- Supply Records - Grouped by Supplier & Date -->
        <div class="supplies-table-container">
            <div class="btn-group">
                <a href="supply-form.php" class="btn btn-success">
                    <i class="fas fa-plus"></i> New Supply
                </a>
                <a href="supplier-list.php" class="btn btn-primary">
                    <i class="fas fa-users"></i> Manage Suppliers
                </a>
            </div>

            <div class="table-header">
                <h3 style="margin: 0;">Supply Records (Grouped by Supplier & Date)</h3>
                <input type="text" class="search-box" id="searchBox" placeholder="Search supplies..." onkeyup="filterGroups()">
            </div>

            <div id="suppliesContainer">
                <?php
                // Fetch supply records grouped by supplier and date
                $supplies_sql = "SELECT DATE(sr.date_supplied) as supply_date, 
                                       TIME(sr.date_supplied) as supply_time,
                                       sr.date_supplied,
                                       sr.supplier_code,
                                       s.name as supplier_name,
                                       rm.name_raw,
                                       rm.raw_code,
                                       rm.unit,
                                       sr.quantity
                                FROM supplier_raw sr
                                JOIN supplier s ON sr.supplier_code = s.supplier_code
                                JOIN raw_material rm ON sr.raw_code = rm.raw_code
                                WHERE {$where_clause}
                                ORDER BY sr.date_supplied DESC, s.name ASC, rm.name_raw ASC";
                
                $result = mysqli_query($condb, $supplies_sql);
                
                if ($result && mysqli_num_rows($result) > 0) {
                    // Group data by supplier and date (not time)
                    $grouped = [];
                    while ($row = mysqli_fetch_assoc($result)) {
                        $key = $row['supply_date'] . '|' . $row['supplier_code'];
                        if (!isset($grouped[$key])) {
                            $grouped[$key] = [
                                'date' => $row['supply_date'],
                                'timestamp' => $row['date_supplied'],
                                'supplier_code' => $row['supplier_code'],
                                'supplier_name' => $row['supplier_name'],
                                'deliveries' => []
                            ];
                        }
                        
                        // Group materials by time within the same day/supplier
                        $time_key = $row['supply_time'];
                        if (!isset($grouped[$key]['deliveries'][$time_key])) {
                            $grouped[$key]['deliveries'][$time_key] = [
                                'time' => $row['supply_time'],
                                'materials' => []
                            ];
                        }
                        
                        $grouped[$key]['deliveries'][$time_key]['materials'][] = [
                            'name' => $row['name_raw'],
                            'code' => $row['raw_code'],
                            'quantity' => $row['quantity'],
                            'unit' => $row['unit']
                        ];
                    }

                    // Display grouped data
                    foreach ($grouped as $group) {
                        $days_ago = floor((time() - strtotime($group['timestamp'])) / (60 * 60 * 24));
                        $status = $days_ago <= 7 ? 'recent' : 'old';
                        $status_text = $days_ago <= 7 ? 'Recent' : $days_ago . ' days ago';
                        
                        echo '<div class="supply-group" data-search="' . strtolower($group['supplier_name']) . '">';
                        echo '<div class="group-header" onclick="toggleGroup(this)">';
                        echo '<div class="group-header-left">';
                        echo '<i class="fas fa-truck" style="font-size: 1.5em; color: #fff;"></i>';
                        echo '<div class="group-info">';
                        echo '<div class="group-date">' . date('M d, Y', strtotime($group['date'])) . '</div>';
                        echo '<div class="group-supplier">' . htmlspecialchars($group['supplier_name']) . ' <small>(' . htmlspecialchars($group['supplier_code']) . ')</small></div>';
                        echo '</div>';
                        echo '</div>';
                        
                        // Count total materials across all times
                        $total_materials_group = 0;
                        foreach ($group['deliveries'] as $delivery) {
                            $total_materials_group += count($delivery['materials']);
                        }
                        
                        echo '<div style="display: flex; align-items: center; gap: 15px;">';
                        echo '<span class="status-badge status-' . $status . '">' . $status_text . '</span>';
                        echo '<div class="group-count">' . count($group['deliveries']) . ' delivery(' . (count($group['deliveries']) > 1 ? 's' : '') . ') - ' . $total_materials_group . ' material' . ($total_materials_group > 1 ? 's' : '') . '</div>';
                        echo '<i class="fas fa-chevron-down toggle-icon"></i>';
                        echo '</div>';
                        echo '</div>';
                        
                        echo '<div class="group-materials">';
                        
                        // Display deliveries grouped by time
                        foreach ($group['deliveries'] as $delivery) {
                            $time_formatted = date('H:i', strtotime($delivery['time']));
                            echo '<div class="delivery-section">';
                            echo '<div class="delivery-time"><i class="fas fa-clock"></i> Delivery at ' . $time_formatted . '</div>';
                            
                            foreach ($delivery['materials'] as $material) {
                                echo '<div class="material-item">';
                                echo '<div><span class="material-label">Material</span><div class="material-name">' . htmlspecialchars($material['name']) . '</div><div class="material-code">(' . htmlspecialchars($material['code']) . ')</div></div>';
                                echo '<div><span class="material-label">Quantity</span><div class="material-quantity">' . number_format($material['quantity'], 2) . '</div></div>';
                                echo '<div><span class="material-label">Unit</span><div class="material-unit">' . htmlspecialchars($material['unit']) . '</div></div>';
                                echo '</div>';
                            }
                            
                            echo '</div>';
                        }
                        
                        echo '</div>';
                        echo '</div>';
                    }
                } else {
                    echo '<div class="empty-state">';
                    echo '<i class="fas fa-inbox"></i>';
                    echo '<p>No supply records found for the selected criteria.</p>';
                    echo '<a href="supply-form.php">Add a supply record</a>';
                    echo '</div>';
                }
                
                mysqli_close($condb);
                ?>
            </div>
        </div>
    </div>

    <script>
        function toggleGroup(header) {
            header.classList.toggle('collapsed');
            const materials = header.parentElement.nextElementSibling;
            materials.classList.toggle('collapsed');
        }

        function filterGroups() {
            const searchTerm = document.getElementById('searchBox').value.toLowerCase();
            const groups = document.querySelectorAll('.supply-group');
            
            groups.forEach(group => {
                const text = group.textContent.toLowerCase();
                group.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        window.addEventListener('DOMContentLoaded', function() {
            const dateFrom = document.getElementById('date_from');
            const dateTo = document.getElementById('date_to');
            
            if (!dateFrom.value) {
                const thirtyDaysAgo = new Date();
                thirtyDaysAgo.setDate(thirtyDaysAgo.getDate() - 30);
                dateFrom.value = thirtyDaysAgo.toISOString().split('T')[0];
            }
            
            if (!dateTo.value) {
                dateTo.value = new Date().toISOString().split('T')[0];
            }
        });
    </script>

</body>
</html>