<?php
session_start();
include('connection.php');

// Function to display alert and redirect
function show_alert($type, $title, $message, $redirect, $update_data = null) {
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
                0% { box-shadow: 0 0 0 0 rgba(26, 188, 156, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(26, 188, 156, 0); }
                100% { box-shadow: 0 0 0 0 rgba(26, 188, 156, 0); }
            }
        </style>
    </head>
    <body>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($type === 'success' && $update_data): ?>
                Swal.fire({
                    icon: 'success',
                    title: '<strong style="color: #1abc9c;">Update Successful!</strong>',
                    html: `
                        <div style="text-align: left; max-width: 550px; margin: 0 auto;">
                            <div style="background: linear-gradient(135deg, #d1f2eb 0%, #a8e6cf 100%); padding: 25px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #1abc9c;">
                                <div style="font-size: 20px; font-weight: 700; color: #0e6655; margin-bottom: 12px; display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-check-circle" style="color: #1abc9c; font-size: 24px;"></i>
                                    <?php echo htmlspecialchars($update_data['name']); ?>
                                </div>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 15px;">
                                    <span style="background: #1abc9c; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(26, 188, 156, 0.3);">
                                        <i class="fas fa-barcode"></i> <?php echo htmlspecialchars($update_data['code']); ?>
                                    </span>
                                    <span style="background: #3498db; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(52, 152, 219, 0.3);">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($update_data['type']); ?>
                                    </span>
                                </div>
                            </div>

                            <?php if (!empty($update_data['changes'])): ?>
                            <div style="background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 15px;">
                                <div style="font-size: 15px; font-weight: 600; color: #2c3e50; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-list-ul" style="color: #1abc9c;"></i>
                                    Changes Made:
                                </div>
                                <?php foreach ($update_data['changes'] as $change): ?>
                                <div style="padding: 10px 15px; background: #f8f9fa; border-radius: 6px; margin-bottom: 8px; border-left: 3px solid #1abc9c;">
                                    <div style="font-size: 13px; color: #495057; line-height: 1.5;">
                                        <?php echo $change; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>

                            <div style="text-align: center; padding: 15px; background: #e8f8f5; border-radius: 10px;">
                                <p style="margin: 0; color: #0e6655; font-size: 14px; font-weight: 500;">
                                    <i class="fas fa-info-circle"></i> Supplier information has been updated successfully
                                </p>
                            </div>
                        </div>
                    `,
                    width: '650px',
                    confirmButtonText: '<i class="fas fa-check"></i> Got it!',
                    confirmButtonColor: '#1abc9c',
                    customClass: {
                        popup: 'animated-popup',
                        confirmButton: 'pulse-button'
                    },
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = '<?php echo $redirect; ?>';
                });
            <?php elseif ($type === 'info'): ?>
                Swal.fire({
                    icon: 'info',
                    title: '<?php echo htmlspecialchars($title); ?>',
                    html: `
                        <div style="text-align: center; max-width: 400px; margin: 0 auto;">
                            <div style="background: #d1ecf1; padding: 20px; border-radius: 10px; border-left: 5px solid #17a2b8;">
                                <p style="margin: 0; color: #0c5460; font-size: 15px; line-height: 1.6; font-weight: 500;">
                                    <?php echo htmlspecialchars($message); ?>
                                </p>
                            </div>
                        </div>
                    `,
                    width: '500px',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#17a2b8',
                    customClass: {
                        popup: 'animated-popup'
                    },
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = '<?php echo $redirect; ?>';
                });
            <?php else: ?>
                <?php
                $icon_map = [
                    'success' => ['icon' => 'success', 'color' => '#1abc9c', 'bg' => '#d1f2eb'],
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
    show_alert('error', 'Connection Failed', 'System temporarily unavailable. Please try again later.', 'supplier-list.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    show_alert('error', 'Database Error', 'Database connection error. Please try again later.', 'supplier-list.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for supplier update: " . $_SERVER['REQUEST_METHOD']);
    show_alert('error', 'Invalid Request', 'Invalid request method.', 'supplier-list.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in supplier update. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    show_alert('error', 'Security Error', 'Security token mismatch. Please refresh the page and try again.', 'supplier-list.php');
}

// Validate POST data exists
if (empty($_POST)) {
    show_alert('warning', 'Missing Data', 'Please complete the form data.', 'supplier-list.php');
}

// Validate all required fields are present
$required_fields = ['old_id', 'name', 'address', 'phone', 'type'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        show_alert('warning', 'Missing Field', "$field_label is required.", 'supplier-list.php');
    }
}

// Enhanced Input Validation and Sanitization
$old_id = trim($_POST['old_id']);
$name = trim($_POST['name']);
$address = trim($_POST['address']);
$phone = trim($_POST['phone']);
$type = trim($_POST['type']);

// Validate Supplier Code format
if (!preg_match('/^SUP\d{3,}$/', $old_id)) {
    show_alert('error', 'Invalid Format', 'Supplier Code format is invalid.', 'supplier-list.php');
}

// Enhanced Name validation
if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&()]{2,100}$/', $name)) {
    show_alert('error', 'Invalid Name', 'Supplier name can only contain letters, numbers, spaces, and basic punctuation (2-100 characters).', 'supplier-update-form.php?id=' . urlencode($old_id));
}

// Validate Supplier Type (whitelist approach)
$allowed_types = ['International', 'Regional', 'Local'];
if (!in_array($type, $allowed_types, true)) {
    show_alert('error', 'Invalid Type', 'Please select a valid supplier type.', 'supplier-update-form.php?id=' . urlencode($old_id));
}

// Validate Address
if (strlen($address) < 5 || strlen($address) > 255) {
    show_alert('error', 'Invalid Address', 'Address must be between 5 and 255 characters.', 'supplier-update-form.php?id=' . urlencode($old_id));
}

// Enhanced Phone Number validation
if (!preg_match('/^[\d\s\-+()]{8,20}$/', $phone)) {
    show_alert('error', 'Invalid Phone', 'Phone number format is invalid. Use numbers, spaces, hyphens, plus, or parentheses (8-20 characters).', 'supplier-update-form.php?id=' . urlencode($old_id));
}

// Check if updated_at column exists
$check_column = mysqli_query($condb, "SHOW COLUMNS FROM supplier LIKE 'updated_at'");
$has_updated_at = mysqli_num_rows($check_column) > 0;

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // First, verify the supplier exists
    $verify_sql = "SELECT supplier_code, name, address, phone, supplier_type FROM supplier WHERE supplier_code = ? LIMIT 1";
    $verify_stmt = mysqli_prepare($condb, $verify_sql);
    
    if (!$verify_stmt) {
        throw new Exception("Failed to prepare verification statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($verify_stmt, "s", $old_id);
    
    if (!mysqli_stmt_execute($verify_stmt)) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("Failed to execute verification: " . mysqli_error($condb));
    }
    
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if (!$verify_result || mysqli_num_rows($verify_result) == 0) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("NOTFOUND:Supplier not found or already deleted: $old_id");
    }
    
    $old_supplier = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($verify_stmt);
    
    // Check if any changes were actually made
    $has_changes = (
        $old_supplier['name'] !== $name ||
        $old_supplier['address'] !== $address ||
        $old_supplier['phone'] !== $phone ||
        $old_supplier['supplier_type'] !== $type
    );
    
    if (!$has_changes) {
        mysqli_rollback($condb);
        show_alert('info', 'No Changes', 'No changes were made to the supplier information.', 'supplier-list.php');
    }
    
    // Check for duplicate supplier name (excluding current supplier)
    $check_name_sql = "SELECT supplier_code FROM supplier WHERE LOWER(name) = LOWER(?) AND supplier_code != ? LIMIT 1";
    $check_name_stmt = mysqli_prepare($condb, $check_name_sql);
    
    if (!$check_name_stmt) {
        throw new Exception("Failed to prepare duplicate name check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($check_name_stmt, "ss", $name, $old_id);
    
    if (!mysqli_stmt_execute($check_name_stmt)) {
        mysqli_stmt_close($check_name_stmt);
        throw new Exception("Failed to execute name check: " . mysqli_error($condb));
    }
    
    mysqli_stmt_store_result($check_name_stmt);
    
    if (mysqli_stmt_num_rows($check_name_stmt) > 0) {
        mysqli_stmt_close($check_name_stmt);
        throw new Exception("DUPLICATE_NAME:A supplier with the name '$name' already exists.");
    }
    mysqli_stmt_close($check_name_stmt);
    
    // Build UPDATE query based on available columns
    if ($has_updated_at) {
        $update_sql = "UPDATE supplier 
                       SET name = ?, address = ?, phone = ?, supplier_type = ?, updated_at = NOW() 
                       WHERE supplier_code = ?";
    } else {
        $update_sql = "UPDATE supplier 
                       SET name = ?, address = ?, phone = ?, supplier_type = ? 
                       WHERE supplier_code = ?";
    }
    
    $update_stmt = mysqli_prepare($condb, $update_sql);
    
    if (!$update_stmt) {
        throw new Exception("Failed to prepare update statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($update_stmt, "sssss", $name, $address, $phone, $type, $old_id);
    
    if (!mysqli_stmt_execute($update_stmt)) {
        $error = mysqli_stmt_error($update_stmt);
        mysqli_stmt_close($update_stmt);
        throw new Exception("Failed to execute update: " . $error);
    }
    
    $affected_rows = mysqli_stmt_affected_rows($update_stmt);
    mysqli_stmt_close($update_stmt);
    
    if ($affected_rows === 0) {
        throw new Exception("NOTFOUND:No supplier was updated - may have been removed by another user");
    }
    
    // Commit the transaction
    if (!mysqli_commit($condb)) {
        throw new Exception("Failed to commit transaction: " . mysqli_error($condb));
    }
    
    // Regenerate CSRF token after successful update
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    // Log successful update for audit trail
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supplier updated successfully: Code=$old_id, Name=$name, Type=$type, User=$username");
    
    // Build change summary with improved formatting
    $changes = [];
    if ($old_supplier['name'] !== $name) {
        $changes[] = '<div style="display: flex; gap: 10px; align-items: center;">
                        <i class="fas fa-user-tag" style="color: #1abc9c; width: 20px;"></i>
                        <div>
                            <strong>Name:</strong><br>
                            <span style="color: #dc3545; text-decoration: line-through;">' . htmlspecialchars($old_supplier['name']) . '</span>
                            <i class="fas fa-arrow-right" style="color: #1abc9c; margin: 0 5px;"></i>
                            <span style="color: #1abc9c; font-weight: 600;">' . htmlspecialchars($name) . '</span>
                        </div>
                    </div>';
    }
    if ($old_supplier['address'] !== $address) {
        $changes[] = '<div style="display: flex; gap: 10px; align-items: center;">
                        <i class="fas fa-map-marker-alt" style="color: #1abc9c; width: 20px;"></i>
                        <div>
                            <strong>Address:</strong><br>
                            <span style="color: #dc3545; text-decoration: line-through;">' . htmlspecialchars($old_supplier['address']) . '</span>
                            <i class="fas fa-arrow-right" style="color: #1abc9c; margin: 0 5px;"></i>
                            <span style="color: #1abc9c; font-weight: 600;">' . htmlspecialchars($address) . '</span>
                        </div>
                    </div>';
    }
    if ($old_supplier['phone'] !== $phone) {
        $changes[] = '<div style="display: flex; gap: 10px; align-items: center;">
                        <i class="fas fa-phone" style="color: #1abc9c; width: 20px;"></i>
                        <div>
                            <strong>Phone:</strong><br>
                            <span style="color: #dc3545; text-decoration: line-through;">' . htmlspecialchars($old_supplier['phone']) . '</span>
                            <i class="fas fa-arrow-right" style="color: #1abc9c; margin: 0 5px;"></i>
                            <span style="color: #1abc9c; font-weight: 600;">' . htmlspecialchars($phone) . '</span>
                        </div>
                    </div>';
    }
    if ($old_supplier['supplier_type'] !== $type) {
        $changes[] = '<div style="display: flex; gap: 10px; align-items: center;">
                        <i class="fas fa-tag" style="color: #1abc9c; width: 20px;"></i>
                        <div>
                            <strong>Type:</strong><br>
                            <span style="color: #dc3545; text-decoration: line-through;">' . htmlspecialchars($old_supplier['supplier_type']) . '</span>
                            <i class="fas fa-arrow-right" style="color: #1abc9c; margin: 0 5px;"></i>
                            <span style="color: #1abc9c; font-weight: 600;">' . htmlspecialchars($type) . '</span>
                        </div>
                    </div>';
    }
    
    // Show success alert with update details
    $update_data = [
        'code' => $old_id,
        'name' => $name,
        'type' => $type,
        'changes' => $changes
    ];
    
    show_alert('success', 'Update Successful!', '', 'supplier-list.php', $update_data);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    $full_error = $e->getMessage();
    error_log("Supplier update failed: " . $full_error . " | Code: $old_id, Name: $name, User: $username");
    
    // Determine user-friendly error message and redirect
    if (strpos($full_error, 'NOTFOUND:') === 0) {
        show_alert('error', 'Supplier Not Found', 'The supplier no longer exists or has already been deleted.', 'supplier-list.php');
    } elseif (strpos($full_error, 'DUPLICATE_NAME:') === 0) {
        show_alert('error', 'Duplicate Name', "A supplier with the name '$name' already exists. Please choose a different name.", 'supplier-update-form.php?id=' . urlencode($old_id));
    } elseif (strpos($full_error, 'Duplicate entry') !== false) {
        show_alert('error', 'Duplicate Entry', 'This supplier information conflicts with existing data. Please check your input and try again.', 'supplier-update-form.php?id=' . urlencode($old_id));
    } elseif (strpos($full_error, 'foreign key constraint') !== false) {
        show_alert('error', 'Database Constraint', 'Database constraint violation. Please contact support.', 'supplier-list.php');
    } elseif (strpos($full_error, "Unknown column 'updated_at'") !== false) {
        show_alert('error', 'Database Error', 'Database table structure issue. Please contact administrator.', 'supplier-list.php');
    } else {
        show_alert('error', 'Update Failed', 'An error occurred during the update. Please try again.', 'supplier-update-form.php?id=' . urlencode($old_id));
    }
}
?>