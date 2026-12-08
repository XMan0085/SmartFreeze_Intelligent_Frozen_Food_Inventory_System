<?php
include('connection.php');

$search_term = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$stock_filter = isset($_GET['stock_filter']) && is_string($_GET['stock_filter'])
    ? $_GET['stock_filter']
    : 'all';
$sort_by = isset($_GET['sort_by']) && is_string($_GET['sort_by']) ? $_GET['sort_by'] : 'name';
$sort_order = isset($_GET['sort_order']) && is_string($_GET['sort_order'])
    ? strtoupper($_GET['sort_order'])
    : 'ASC';

$allowed_sorts = [
    'name' => 'r.name_raw',
    'supplied' => 'total_supplied',
    'used' => 'total_used',
    'balance' => 'stock_balance'
];
$allowed_filters = ['all', 'low', 'out', 'normal'];

if (!isset($allowed_sorts[$sort_by])) {
    $sort_by = 'name';
}
if (!in_array($sort_order, ['ASC', 'DESC'], true)) {
    $sort_order = 'ASC';
}
if (!in_array($stock_filter, $allowed_filters, true)) {
    $stock_filter = 'all';
}

$query = "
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

$params = [];
$types = '';
if ($search_term !== '') {
    $query .= " WHERE r.name_raw LIKE ?";
    $params[] = '%' . $search_term . '%';
    $types = 's';
}
$query .= ' ORDER BY ' . $allowed_sorts[$sort_by] . ' ' . $sort_order;

$stmt = mysqli_prepare($condb, $query);
if (!$stmt) {
    error_log('Failed to prepare stock export query: ' . mysqli_error($condb));
    http_response_code(500);
    exit('Unable to generate stock report.');
}

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
if (!mysqli_stmt_execute($stmt)) {
    error_log('Failed to execute stock export query: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to generate stock report.');
}

$result = mysqli_stmt_get_result($stmt);
if (!$result) {
    error_log('Failed to retrieve stock export results: ' . mysqli_error($condb));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to generate stock report.');
}

function csv_safe_text($value) {
    $value = (string)($value ?? '');
    if (preg_match('/^[\t\r\n ]*[=+\-@]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="smartfreeze-stock-' . date('Y-m-d') . '.csv"');
header('X-Content-Type-Options: nosniff');

$output = fopen('php://output', 'w');
if ($output === false) {
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to generate stock report.');
}

fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Raw Code', 'Material Name', 'Unit', 'Total Supplied', 'Total Used', 'Current Balance', 'Stock Status'], ',', '"', '');

while ($row = mysqli_fetch_assoc($result)) {
    $balance = (float)$row['stock_balance'];
    if ($balance <= 0) {
        $status = 'Out of Stock';
    } elseif ($balance <= 20) {
        $status = 'Low Stock';
    } else {
        $status = 'Normal';
    }

    if ($stock_filter === 'out' && $balance > 0) {
        continue;
    }
    if ($stock_filter === 'low' && $balance > 20) {
        continue;
    }
    if ($stock_filter === 'normal' && $balance <= 20) {
        continue;
    }

    fputcsv($output, [
        csv_safe_text($row['raw_code']),
        csv_safe_text($row['name_raw']),
        csv_safe_text($row['unit']),
        (float)$row['total_supplied'],
        (float)$row['total_used'],
        $balance,
        $status
    ], ',', '"', '');
}

fclose($output);
mysqli_stmt_close($stmt);
mysqli_close($condb);
