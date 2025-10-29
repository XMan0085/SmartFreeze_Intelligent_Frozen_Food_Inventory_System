<?php
session_start();
include('connection.php');

// Function to display alert and redirect
function show_alert($type, $title, $message, $redirect, $supply_data = null) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo htmlspecialchars($title); ?></title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            body { margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
            .animated-popup { border-radius: 16px !important; box-shadow: 0 10px 40px rgba(0,0,0,0.15) !important; }
            .pulse-button { animation: pulse 2s infinite; }
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(52, 152, 219, 0); }
                100% { box-shadow: 0 0 0 0 rgba(52, 152, 219, 0); }
            }
        </style>
    </head>
    <body>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($type === 'success' && $supply_data): ?>
                <?php if ($supply_data['is_update']): ?>
                    // Updated existing supply
                    Swal.fire({
                        icon: 'success',
                        title: '<strong style="color: #3498db;">Supply Updated!</strong>',
                        html: `
                            <div style="text-align: left; max-width: 600px; margin: 0 auto;">
                                <div style="background: linear-gradient(135deg, #d6eaf8 0%, #aed6f1 100%); padding: 25px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #3498db;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                        <div style="flex: 1;">
                                            <div style="font-size: 16px; font-weight: 700; color: #1b4f72; margin-bottom: 8px;">
                                                <i class="fas fa-industry"></i> Supplier
                                            </div>
                                            <div style="font-size: 18px; font-weight: 600; color: #21618c;">
                                                <?php echo htmlspecialchars($supply_data['supplier_name']); ?>
                                            </div>
                                            <div style="font-size: 13px; color: #5d6d7e; margin-top: 3px;">
                                                <?php echo htmlspecialchars($supply_data['supplier_code']); ?>
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <span style="background: #3498db; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);">
                                                <i class="fas fa-sync-alt"></i> Updated
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div style="background: white; padding: 18px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                                        <div style="font-size: 15px; font-weight: 700; color: #1b4f72; margin-bottom: 8px;">
                                            <i class="fas fa-box"></i> Material
                                        </div>
                                        <div style="font-size: 17px; font-weight: 600; color: #2c3e50; margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($supply_data['material_name']); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d;">
                                            <?php echo htmlspecialchars($supply_data['material_code']); ?>
                                        </div>
                                    </div>
                                </div>

                                <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); margin-bottom: 15px;">
                                    <div style="display: grid; gap: 12px;">
                                        <div style="padding: 12px; background: #fef9e7; border-radius: 8px; border-left: 4px solid #f39c12;">
                                            <div style="font-size: 12px; color: #7d6608; font-weight: 600; margin-bottom: 4px;">ADDITIONAL QUANTITY</div>
                                            <div style="font-size: 24px; font-weight: 700; color: #f39c12;">
                                                +<?php echo $supply_data['quantity_added']; ?>
                                            </div>
                                        </div>
                                        
                                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                            <div style="padding: 12px; background: #fdedec; border-radius: 8px; border-left: 4px solid #e74c3c;">
                                                <div style="font-size: 11px; color: #922b21; font-weight: 600; margin-bottom: 4px;">PREVIOUS SUPPLY</div>
                                                <div style="font-size: 18px; font-weight: 700; color: #e74c3c;">
                                                    <?php echo $supply_data['previous_quantity']; ?>
                                                </div>
                                            </div>
                                            
                                            <div style="padding: 12px; background: #d5f4e6; border-radius: 8px; border-left: 4px solid #27ae60;">
                                                <div style="font-size: 11px; color: #186a3b; font-weight: 600; margin-bottom: 4px;">NEW TOTAL</div>
                                                <div style="font-size: 18px; font-weight: 700; color: #27ae60;">
                                                    <?php echo $supply_data['new_total']; ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div style="padding: 15px; background: linear-gradient(135deg, #e8f8f5, #d1f2eb); border-radius: 8px; border: 2px solid #1abc9c;">
                                            <div style="font-size: 12px; color: #0e6655; font-weight: 600; margin-bottom: 6px;">
                                                <i class="fas fa-warehouse"></i> CURRENT STOCK
                                            </div>
                                            <div style="font-size: 26px; font-weight: 700; color: #1abc9c;">
                                                <?php echo $supply_data['current_stock']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div style="text-align: center; padding: 15px; background: #eaf2f8; border-radius: 10px;">
                                    <p style="margin: 0; color: #1b4f72; font-size: 14px; font-weight: 500;">
                                        <i class="fas fa-check-circle"></i> Supply record updated successfully
                                    </p>
                                </div>
                            </div>
                        `,
                        width: '700px',
                        confirmButtonText: '<i class="fas fa-check"></i> Got it!',
                        confirmButtonColor: '#3498db',
                        customClass: {
                            popup: 'animated-popup',
                            confirmButton: 'pulse-button'
                        },
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.href = '<?php echo $redirect; ?>';
                    });
                <?php else: ?>
                    // New supply created
                    Swal.fire({
                        icon: 'success',
                        title: '<strong style="color: #27ae60;">New Supply Created!</strong>',
                        html: `
                            <div style="text-align: left; max-width: 600px; margin: 0 auto;">
                                <div style="background: linear-gradient(135deg, #d5f4e6 0%, #a9dfbf 100%); padding: 25px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #27ae60;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                                        <div style="flex: 1;">
                                            <div style="font-size: 16px; font-weight: 700; color: #145a32; margin-bottom: 8px;">
                                                <i class="fas fa-industry"></i> Supplier
                                            </div>
                                            <div style="font-size: 18px; font-weight: 600; color: #186a3b;">
                                                <?php echo htmlspecialchars($supply_data['supplier_name']); ?>
                                            </div>
                                            <div style="font-size: 13px; color: #5d6d7e; margin-top: 3px;">
                                                <?php echo htmlspecialchars($supply_data['supplier_code']); ?>
                                            </div>
                                        </div>
                                        <div style="text-align: right;">
                                            <span style="background: #27ae60; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(39, 174, 96, 0.3);">
                                                <i class="fas fa-plus-circle"></i> New
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div style="background: white; padding: 18px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                                        <div style="font-size: 15px; font-weight: 700; color: #145a32; margin-bottom: 8px;">
                                            <i class="fas fa-box"></i> Material
                                        </div>
                                        <div style="font-size: 17px; font-weight: 600; color: #2c3e50; margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($supply_data['material_name']); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d;">
                                            <?php echo htmlspecialchars($supply_data['material_code']); ?>
                                        </div>
                                    </div>
                                </div>

                                <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 15px rgba(0,0,0,0.08); margin-bottom: 15px;">
                                    <div style="display: grid; gap: 12px;">
                                        <div style="padding: 15px; background: #fef9e7; border-radius: 8px; border-left: 4px solid #f39c12;">
                                            <div style="font-size: 12px; color: #7d6608; font-weight: 600; margin-bottom: 6px;">QUANTITY SUPPLIED</div>
                                            <div style="font-size: 28px; font-weight: 700; color: #f39c12;">
                                                <?php echo $supply_data['quantity_added']; ?>
                                            </div>
                                        </div>
                                        
                                        <div style="padding: 15px; background: linear-gradient(135deg, #e8f8f5, #d1f2eb); border-radius: 8px; border: 2px solid #1abc9c;">
                                            <div style="font-size: 12px; color: #0e6655; font-weight: 600; margin-bottom: 6px;">
                                                <i class="fas fa-warehouse"></i> CURRENT STOCK
                                            </div>
                                            <div style="font-size: 26px; font-weight: 700; color: #1abc9c;">
                                                <?php echo $supply_data['current_stock']; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div style="text-align: center; padding: 15px; background: #d5f4e6; border-radius: 10px;">
                                    <p style="margin: 0; color: #145a32; font-size: 14px; font-weight: 500;">
                                        <i class="fas fa-check-circle"></i> New supply record created successfully
                                    </p>
                                </div>
                            </div>
                        `,
                        width: '700px',
                        confirmButtonText: '<i class="fas fa-check"></i> Got it!',
                        confirmButtonColor: '#27ae60',
                        customClass: {
                            popup: 'animated-popup',
                            confirmButton: 'pulse-button'
                        },
                        allowOutsideClick: false
                    }).then(() => {
                        window.location.href = '<?php echo $redirect; ?>';
                    });
                <?php endif; ?>
            <?php else: ?>
                <?php
                $icon_map = [
                    'success' => ['icon' => 'success', 'color' => '#27ae60', 'bg' => '#d5f4e6'],
                    'error' => ['icon' => 'error', 'color' => '#dc3545', 'bg' => '#f8d7da'],
                    'warning' => ['icon' => 'warning', 'color' => '#ffc107', 'bg' => '#fff3cd'],
                    'info' => ['icon' => 'info', 'color' => '#17a2b8', 'bg' => '#d1ecf1']
                ];
                $config = $icon_map[$type] ?? $icon_map['info'];
                ?>
                Swal.fire({
                    icon: '<?php echo $config['icon']; ?>',
                    title: '<?php echo htmlspecialchars($title); ?>',
                    html: `
                        <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                            <div style="background: <?php echo $config['bg']; ?>; padding: 20px; border-radius: 10px; border-left: 5px solid <?php echo $config['color']; ?>;">
                                <p style="margin: 0; color: #212529; font-size: 15px; line-height: 1.6; font-weight: 500;">
                                    <?php echo htmlspecialchars($message); ?>
                                </p>
                            </div>
                        </div>
                    `,
                    width: '500px',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '<?php echo $config['color']; ?>',
                    customClass: {
                        popup: 'animated-popup'
                    },
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = '<?php echo $redirect; ?>';
                });
            <?php endif; ?>
        });
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Enhanced database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    show_alert('error', 'Connection Failed', 'System temporarily unavailable. Please try again later.', 'supply-form.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    show_alert('error', 'Database Error', 'Database connection error. Please try again later.', 'supply-form.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for supply process: " . $_SERVER['REQUEST_METHOD']);
    show_alert('error', 'Invalid Request', 'Invalid request method.', 'supply-form.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in supply process. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    show_alert('error', 'Security Error', 'Security token mismatch. Please refresh the page and try again.', 'supply-form.php');
}

// Validate POST data exists
if (empty($_POST)) {
    show_alert('warning', 'Missing Data', 'Please submit the form first.', 'supply-form.php');
}

// Validate all required fields are present
$required_fields = ['supplier_code', 'raw_code', 'quantity', 'supply_datetime'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        show_alert('warning', 'Missing Field', "$field_label is required.", 'supply-form.php');
    }
}

// Enhanced Input Validation and Sanitization
$supplier_code = trim($_POST['supplier_code']);
$raw_code = trim($_POST['raw_code']);
$quantity = trim($_POST['quantity']);
$datetime = trim($_POST['supply_datetime']);

// Validate Supplier Code format
if (!preg_match('/^SUP\d{3,}$/', $supplier_code)) {
    show_alert('error', 'Invalid Format', 'Invalid supplier code format.', 'supply-form.php');
}

// Validate Raw Material Code format
if (!preg_match('/^RAW\d{3,}$/', $raw_code)) {
    show_alert('error', 'Invalid Format', 'Invalid raw material code format.', 'supply-form.php');
}

// Enhanced Quantity Validation
if (!is_numeric($quantity)) {
    show_alert('error', 'Invalid Quantity', 'Quantity must be a valid number.', 'supply-form.php');
}

$quantity = floatval($quantity);

if ($quantity <= 0) {
    show_alert('error', 'Invalid Quantity', 'Quantity must be greater than 0.', 'supply-form.php');
}

if ($quantity > 999999) {
    show_alert('error', 'Invalid Quantity', 'Quantity cannot exceed 999,999.', 'supply-form.php');
}

// Validate DateTime format
if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $datetime)) {
    show_alert('error', 'Invalid DateTime', 'Invalid datetime format.', 'supply-form.php');
}

// Verify datetime is not in the future
$supply_time = strtotime($datetime);
$current_time = time();
if ($supply_time > $current_time) {
    show_alert('error', 'Invalid DateTime', 'Supply date cannot be in the future.', 'supply-form.php');
}

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // Check if supplier exists using prepared statement
    $supplier_check_sql = "SELECT supplier_code, name FROM supplier WHERE supplier_code = ? LIMIT 1";
    $supplier_stmt = mysqli_prepare($condb, $supplier_check_sql);
    
    if (!$supplier_stmt) {
        throw new Exception("Failed to prepare supplier check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($supplier_stmt, "s", $supplier_code);
    
    if (!mysqli_stmt_execute($supplier_stmt)) {
        mysqli_stmt_close($supplier_stmt);
        throw new Exception("Failed to execute supplier check: " . mysqli_error($condb));
    }
    
    $supplier_result = mysqli_stmt_get_result($supplier_stmt);
    
    if (!$supplier_result || mysqli_num_rows($supplier_result) == 0) {
        mysqli_stmt_close($supplier_stmt);
        throw new Exception("NOTFOUND:Supplier not found: $supplier_code");
    }
    
    $supplier_data = mysqli_fetch_assoc($supplier_result);
    mysqli_stmt_close($supplier_stmt);

    // Check if raw material exists using prepared statement
    $raw_check_sql = "SELECT raw_code, name_raw, stock FROM raw_material WHERE raw_code = ? LIMIT 1";
    $raw_stmt = mysqli_prepare($condb, $raw_check_sql);
    
    if (!$raw_stmt) {
        throw new Exception("Failed to prepare raw material check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($raw_stmt, "s", $raw_code);
    
    if (!mysqli_stmt_execute($raw_stmt)) {
        mysqli_stmt_close($raw_stmt);
        throw new Exception("Failed to execute raw material check: " . mysqli_error($condb));
    }
    
    $raw_result = mysqli_stmt_get_result($raw_stmt);
    
    if (!$raw_result || mysqli_num_rows($raw_result) == 0) {
        mysqli_stmt_close($raw_stmt);
        throw new Exception("NOTFOUND:Raw material not found: $raw_code");
    }
    
    $raw_data = mysqli_fetch_assoc($raw_result);
    mysqli_stmt_close($raw_stmt);

    // Check if supply relationship already exists
    $existing_check_sql = "SELECT quantity FROM supplier_raw WHERE supplier_code = ? AND raw_code = ? LIMIT 1";
    $existing_stmt = mysqli_prepare($condb, $existing_check_sql);
    
    if (!$existing_stmt) {
        throw new Exception("Failed to prepare existing supply check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($existing_stmt, "ss", $supplier_code, $raw_code);
    
    if (!mysqli_stmt_execute($existing_stmt)) {
        mysqli_stmt_close($existing_stmt);
        throw new Exception("Failed to check existing supply: " . mysqli_error($condb));
    }
    
    $existing_result = mysqli_stmt_get_result($existing_stmt);
    
    $supply_updated = false;
    $previous_quantity = 0;
    
    if ($existing_result && mysqli_num_rows($existing_result) > 0) {
        // Update existing supply record
        $existing_data = mysqli_fetch_assoc($existing_result);
        $previous_quantity = floatval($existing_data['quantity']);
        $new_quantity = $previous_quantity + $quantity;
        
        mysqli_stmt_close($existing_stmt);
        
        $update_supply_sql = "UPDATE supplier_raw SET quantity = ?, date_supplied = ? WHERE supplier_code = ? AND raw_code = ?";
        $update_supply_stmt = mysqli_prepare($condb, $update_supply_sql);
        
        if (!$update_supply_stmt) {
            throw new Exception("Failed to prepare supply update statement: " . mysqli_error($condb));
        }
        
        mysqli_stmt_bind_param($update_supply_stmt, "dsss", $new_quantity, $datetime, $supplier_code, $raw_code);
        
        if (!mysqli_stmt_execute($update_supply_stmt)) {
            $error = mysqli_stmt_error($update_supply_stmt);
            mysqli_stmt_close($update_supply_stmt);
            throw new Exception("Failed to update supply record: " . $error);
        }
        
        mysqli_stmt_close($update_supply_stmt);
        $supply_updated = true;
        
    } else {
        // Insert new supply record
        mysqli_stmt_close($existing_stmt);
        
        $insert_supply_sql = "INSERT INTO supplier_raw (supplier_code, raw_code, date_supplied, quantity) VALUES (?, ?, ?, ?)";
        $insert_supply_stmt = mysqli_prepare($condb, $insert_supply_sql);
        
        if (!$insert_supply_stmt) {
            throw new Exception("Failed to prepare supply insert statement: " . mysqli_error($condb));
        }
        
        mysqli_stmt_bind_param($insert_supply_stmt, "sssd", $supplier_code, $raw_code, $datetime, $quantity);
        
        if (!mysqli_stmt_execute($insert_supply_stmt)) {
            $error = mysqli_stmt_error($insert_supply_stmt);
            mysqli_stmt_close($insert_supply_stmt);
            throw new Exception("Failed to insert supply record: " . $error);
        }
        
        mysqli_stmt_close($insert_supply_stmt);
    }

    // Update stock in raw_material table
    $current_stock = floatval($raw_data['stock']);
    $new_stock = $current_stock + $quantity;
    
    $update_stock_sql = "UPDATE raw_material SET stock = ? WHERE raw_code = ?";
    $update_stock_stmt = mysqli_prepare($condb, $update_stock_sql);
    
    if (!$update_stock_stmt) {
        throw new Exception("Failed to prepare stock update statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($update_stock_stmt, "ds", $new_stock, $raw_code);
    
    if (!mysqli_stmt_execute($update_stock_stmt)) {
        $error = mysqli_stmt_error($update_stock_stmt);
        mysqli_stmt_close($update_stock_stmt);
        throw new Exception("Failed to update stock: " . $error);
    }
    
    mysqli_stmt_close($update_stock_stmt);

    // Commit the transaction
    if (!mysqli_commit($condb)) {
        throw new Exception("Failed to commit transaction: " . mysqli_error($condb));
    }
    
    // Regenerate CSRF token after successful operation
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    // Log successful operation for audit trail
    $username = $_SESSION['username'] ?? 'Public User';
    $operation = $supply_updated ? 'updated' : 'created';
    error_log("Supply record $operation successfully: Supplier=$supplier_code, Material=$raw_code, Quantity=$quantity, User=$username");
    
    // Prepare supply data for alert
    $supply_data = [
        'is_update' => $supply_updated,
        'supplier_code' => $supplier_code,
        'supplier_name' => $supplier_data['name'],
        'material_code' => $raw_code,
        'material_name' => $raw_data['name_raw'],
        'quantity_added' => number_format($quantity, 2),
        'previous_quantity' => number_format($previous_quantity, 2),
        'new_total' => number_format($previous_quantity + $quantity, 2),
        'current_stock' => number_format($new_stock, 2)
    ];
    
    mysqli_close($condb);
    
    show_alert('success', 'Supply Processed!', '', 'supplier-list.php', $supply_data);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supply process failed: " . $e->getMessage() . " | Supplier: $supplier_code, Material: $raw_code, Quantity: $quantity, User: $username");
    
    // Determine user-friendly error message based on the error
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'NOTFOUND:') === 0) {
        if (strpos($error_message, 'Supplier') !== false) {
            show_alert('error', 'Supplier Not Found', 'The selected supplier no longer exists. Please refresh the page and try again.', 'supply-form.php');
        } else {
            show_alert('error', 'Material Not Found', 'The selected raw material no longer exists. Please refresh the page and try again.', 'supply-form.php');
        }
    } elseif (strpos($error_message, 'Duplicate entry') !== false) {
        show_alert('error', 'Duplicate Entry', 'This supply record already exists with conflicting data. Please check and try again.', 'supply-form.php');
    } else {
        show_alert('error', 'Process Failed', 'Supply processing failed due to a system error. Please try again or contact support if the problem persists.', 'supply-form.php');
    }
    
    mysqli_close($condb);
}
?>