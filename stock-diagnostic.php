<?php
// Diagnostic script to check stock issues
include('connection.php');

echo "<h1>Stock Diagnostic Report</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
    h1 { color: #333; }
    h2 { color: #666; margin-top: 30px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; background: white; margin: 20px 0; }
    th, td { padding: 12px; text-align: left; border: 1px solid #ddd; }
    th { background: #667eea; color: white; }
    tr:nth-child(even) { background: #f9f9f9; }
    .issue { background: #fee; color: #c00; font-weight: bold; }
    .success { background: #efe; color: #0a0; font-weight: bold; }
    .warning { background: #ffe; color: #a80; font-weight: bold; }
</style>";

// 1. Check product table structure
echo "<h2>1. Product Table Structure</h2>";
$columns = mysqli_query($condb, "SHOW COLUMNS FROM product");
echo "<table><tr><th>Column</th><th>Type</th><th>Key</th></tr>";
while ($col = mysqli_fetch_assoc($columns)) {
    echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td><td>{$col['Key']}</td></tr>";
}
echo "</table>";

// 2. Check if product_id and product_code both exist
echo "<h2>2. Product Identifiers Check</h2>";
$check = mysqli_query($condb, "SELECT product_id, product_code, product_name, quantity FROM product LIMIT 5");
echo "<table><tr><th>product_id</th><th>product_code</th><th>product_name</th><th>quantity</th></tr>";
while ($row = mysqli_fetch_assoc($check)) {
    $class = $row['quantity'] == 0 ? 'warning' : 'success';
    echo "<tr class='$class'><td>{$row['product_id']}</td><td>{$row['product_code']}</td><td>{$row['product_name']}</td><td>{$row['quantity']}</td></tr>";
}
echo "</table>";

// 3. Check production table
echo "<h2>3. Production Records</h2>";
$prod_check = mysqli_query($condb, "SELECT production_id, product_code, quantity_produced, production_date FROM production ORDER BY production_date DESC LIMIT 10");
if (mysqli_num_rows($prod_check) > 0) {
    echo "<table><tr><th>Production ID</th><th>Product Code</th><th>Quantity Produced</th><th>Date</th></tr>";
    while ($row = mysqli_fetch_assoc($prod_check)) {
        echo "<tr><td>{$row['production_id']}</td><td>{$row['product_code']}</td><td>{$row['quantity_produced']}</td><td>{$row['production_date']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p class='warning'>⚠️ No production records found!</p>";
}

// 4. Check if production updates product quantity
echo "<h2>4. Product vs Production Mismatch Analysis</h2>";
$analysis = mysqli_query($condb, "
    SELECT 
        p.product_id,
        p.product_code,
        p.product_name,
        p.quantity as current_stock,
        COALESCE(SUM(pr.quantity_produced), 0) as total_produced,
        CASE 
            WHEN p.quantity = 0 AND SUM(pr.quantity_produced) > 0 THEN 'ISSUE: Stock is 0 but has production'
            WHEN p.quantity = SUM(pr.quantity_produced) THEN 'OK: Stock matches production'
            WHEN p.quantity != SUM(pr.quantity_produced) THEN 'MISMATCH: Stock does not match'
            ELSE 'No production yet'
        END as status
    FROM product p
    LEFT JOIN production pr ON p.product_code = pr.product_code
    GROUP BY p.product_id, p.product_code, p.product_name, p.quantity
");

echo "<table><tr><th>Product ID</th><th>Product Code</th><th>Name</th><th>Current Stock</th><th>Total Produced</th><th>Status</th></tr>";
while ($row = mysqli_fetch_assoc($analysis)) {
    $class = strpos($row['status'], 'ISSUE') !== false ? 'issue' : 
             (strpos($row['status'], 'OK') !== false ? 'success' : 
             (strpos($row['status'], 'MISMATCH') !== false ? 'warning' : ''));
    echo "<tr class='$class'>";
    echo "<td>{$row['product_id']}</td>";
    echo "<td>{$row['product_code']}</td>";
    echo "<td>{$row['product_name']}</td>";
    echo "<td>{$row['current_stock']}</td>";
    echo "<td>{$row['total_produced']}</td>";
    echo "<td><strong>{$row['status']}</strong></td>";
    echo "</tr>";
}
echo "</table>";

// 5. Check production table structure
echo "<h2>5. Production Table Structure</h2>";
$prod_columns = mysqli_query($condb, "SHOW COLUMNS FROM production");
echo "<table><tr><th>Column</th><th>Type</th></tr>";
while ($col = mysqli_fetch_assoc($prod_columns)) {
    echo "<tr><td>{$col['Field']}</td><td>{$col['Type']}</td></tr>";
}
echo "</table>";

// 6. Check if product_produce.php is using correct field
echo "<h2>6. Diagnosis Summary</h2>";
echo "<div style='background: white; padding: 20px; border-radius: 10px;'>";

// Check for mismatches
$mismatch_query = mysqli_query($condb, "
    SELECT COUNT(*) as count 
    FROM product p
    INNER JOIN production pr ON p.product_code = pr.product_code
    WHERE p.quantity = 0
    GROUP BY p.product_code
");

if (mysqli_num_rows($mismatch_query) > 0) {
    echo "<p class='issue'>❌ ISSUE FOUND: Products with production records but 0 stock!</p>";
    echo "<p><strong>Problem:</strong> The production process is NOT updating product.quantity</p>";
    echo "<p><strong>Solution Needed:</strong> Check if product-produce.php UPDATE query is working correctly</p>";
    
    // Show the problematic query
    echo "<h3>Debug: Check this query in product-produce.php:</h3>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border-left: 4px solid #e74c3c;'>";
    echo "UPDATE product SET quantity = quantity + ? WHERE product_id = ?";
    echo "</pre>";
    echo "<p><strong>Possible causes:</strong></p>";
    echo "<ul>";
    echo "<li>Using product_id in WHERE clause but production table has product_code</li>";
    echo "<li>The UPDATE statement is not executing successfully</li>";
    echo "<li>Transaction is rolling back before commit</li>";
    echo "</ul>";
} else {
    echo "<p class='success'>✓ No major issues detected or no production records exist yet</p>";
}

echo "</div>";

// 7. Recommended fix
echo "<h2>7. Recommended Fix</h2>";
echo "<div style='background: #e7f3ff; padding: 20px; border-radius: 10px; border-left: 4px solid #3498db;'>";
echo "<p><strong>In product-produce.php, around line 108-111, change:</strong></p>";
echo "<pre style='background: #fee; padding: 10px; border-radius: 5px;'>";
echo "// CURRENT (possibly wrong):\n";
echo "UPDATE product SET quantity = quantity + ? WHERE product_id = ?";
echo "</pre>";
echo "<pre style='background: #efe; padding: 10px; border-radius: 5px; margin-top: 10px;'>";
echo "// SHOULD BE:\n";
echo "UPDATE product SET quantity = quantity + ? WHERE product_code = ?";
echo "</pre>";
echo "<p><strong>Reason:</strong> Production table uses product_code, not product_id</p>";
echo "</div>";

mysqli_close($condb);
?>