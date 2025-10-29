<?php
session_start();
include('connection.php');

// Function to display alert and redirect
function show_alert($type, $title, $message, $redirect, $supplier_data = null) {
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
                0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0); }
                100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
            }
        </style>
    </head>
    <body>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($type === 'success' && $supplier_data): ?>
                Swal.fire({
                    icon: 'success',
                    title: '<strong style="color: #28a745;">Registration Successful!</strong>',
                    html: `
                        <div style="text-align: left; max-width: 500px; margin: 0 auto;">
                            <div style="background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%); padding: 25px; border-radius: 12px; margin-bottom: 20px; border-left: 5px solid #28a745;">
                                <div style="font-size: 20px; font-weight: 700; color: #155724; margin-bottom: 12px; display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-check-circle" style="color: #28a745; font-size: 24px;"></i>
                                    <?php echo htmlspecialchars($supplier_data['name']); ?>
                                </div>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 15px;">
                                    <span style="background: #28a745; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);">
                                        <i class="fas fa-barcode"></i> <?php echo htmlspecialchars($supplier_data['code']); ?>
                                    </span>
                                    <span style="background: #007bff; color: white; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);">
                                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($supplier_data['type']); ?>
                                    </span>
                                </div>
                                <div style="background: white; padding: 15px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
                                    <div style="font-size: 14px; color: #495057; margin-bottom: 8px; display: flex; align-items: start; gap: 8px;">
                                        <i class="fas fa-phone" style="color: #28a745; margin-top: 2px;"></i>
                                        <span style="font-weight: 500;"><?php echo htmlspecialchars($supplier_data['phone']); ?></span>
                                    </div>
                                    <div style="font-size: 14px; color: #495057; display: flex; align-items: start; gap: 8px;">
                                        <i class="fas fa-map-marker-alt" style="color: #28a745; margin-top: 2px;"></i>
                                        <span style="font-weight: 500;"><?php echo htmlspecialchars($supplier_data['address']); ?></span>
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 10px;">
                                <p style="margin: 0; color: #6c757d; font-size: 14px; font-weight: 500;">
                                    <i class="fas fa-info-circle"></i> Supplier has been added to your system
                                </p>
                            </div>
                        </div>
                    `,
                    width: '600px',
                    confirmButtonText: '<i class="fas fa-check"></i> Got it!',
                    confirmButtonColor: '#28a745',
                    customClass: {
                        popup: 'animated-popup',
                        confirmButton: 'pulse-button'
                    },
                    allowOutsideClick: false
                }).then(() => {
                    window.location.href = '<?php echo $redirect; ?>';
                });
            <?php else: ?>
                <?php
                $icon_map = [
                    'success' => ['icon' => 'success', 'color' => '#28a745', 'bg' => '#d4edda'],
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
    show_alert('error', 'Connection Failed', 'System temporarily unavailable. Please try again later.', 'supplier-signup-form.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    show_alert('error', 'Database Error', 'Database connection error. Please try again later.', 'supplier-signup-form.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for supplier registration: " . $_SERVER['REQUEST_METHOD']);
    show_alert('error', 'Invalid Request', 'Invalid request method.', 'supplier-signup-form.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in supplier registration. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    show_alert('error', 'Security Error', 'Security token mismatch. Please refresh the page and try again.', 'supplier-signup-form.php');
}

// Validate POST data exists
if (empty($_POST)) {
    show_alert('warning', 'Missing Information', 'Please fill out all required information.', 'supplier-signup-form.php');
}

// Validate all required fields are present
$required_fields = ['id', 'name', 'address', 'phone', 'type'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        show_alert('warning', 'Missing Field', "$field_label is required.", 'supplier-signup-form.php');
    }
}

// Enhanced Input Validation and Sanitization
$id = trim($_POST['id']);
$name = trim($_POST['name']);
$address = trim($_POST['address']);
$phone = trim($_POST['phone']);
$type = trim($_POST['type']);

// Validate Supplier Code format
if (!preg_match('/^SUP\d{3,}$/', $id)) {
    show_alert('error', 'Invalid Format', 'Supplier Code must follow format SUP001, SUP002, etc.', 'supplier-signup-form.php');
}

// Enhanced Name validation
if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&()]{2,100}$/', $name)) {
    show_alert('error', 'Invalid Name', 'Supplier name can only contain letters, numbers, spaces, and basic punctuation (2-100 characters).', 'supplier-signup-form.php');
}

// Validate Supplier Type (whitelist approach)
$allowed_types = ['International', 'Regional', 'Local'];
if (!in_array($type, $allowed_types, true)) {
    show_alert('error', 'Invalid Type', 'Please select a valid supplier type.', 'supplier-signup-form.php');
}

// Validate Address
if (strlen($address) < 5 || strlen($address) > 255) {
    show_alert('error', 'Invalid Address', 'Address must be between 5 and 255 characters.', 'supplier-signup-form.php');
}

// Enhanced Phone Number validation
if (!preg_match('/^[\d\s\-+()]{8,20}$/', $phone)) {
    show_alert('error', 'Invalid Phone', 'Phone number format is invalid. Use numbers, spaces, hyphens, plus, or parentheses (8-20 characters).', 'supplier-signup-form.php');
}

// Check if created_at column exists
$check_column = mysqli_query($condb, "SHOW COLUMNS FROM supplier LIKE 'created_at'");
$has_created_at = mysqli_num_rows($check_column) > 0;

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // Check for duplicate supplier code using prepared statement
    $check_code_sql = "SELECT supplier_code FROM supplier WHERE supplier_code = ? LIMIT 1";
    $check_code_stmt = mysqli_prepare($condb, $check_code_sql);
    
    if (!$check_code_stmt) {
        throw new Exception("Failed to prepare duplicate code check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($check_code_stmt, "s", $id);
    
    if (!mysqli_stmt_execute($check_code_stmt)) {
        mysqli_stmt_close($check_code_stmt);
        throw new Exception("Failed to execute code check: " . mysqli_error($condb));
    }
    
    mysqli_stmt_store_result($check_code_stmt);
    
    if (mysqli_stmt_num_rows($check_code_stmt) > 0) {
        mysqli_stmt_close($check_code_stmt);
        throw new Exception("DUPLICATE_CODE:Supplier code already exists: $id");
    }
    mysqli_stmt_close($check_code_stmt);

    // Check for duplicate supplier name using prepared statement
    $check_name_sql = "SELECT name FROM supplier WHERE LOWER(name) = LOWER(?) LIMIT 1";
    $check_name_stmt = mysqli_prepare($condb, $check_name_sql);
    
    if (!$check_name_stmt) {
        throw new Exception("Failed to prepare duplicate name check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($check_name_stmt, "s", $name);
    
    if (!mysqli_stmt_execute($check_name_stmt)) {
        mysqli_stmt_close($check_name_stmt);
        throw new Exception("Failed to execute name check: " . mysqli_error($condb));
    }
    
    mysqli_stmt_store_result($check_name_stmt);
    
    if (mysqli_stmt_num_rows($check_name_stmt) > 0) {
        mysqli_stmt_close($check_name_stmt);
        throw new Exception("DUPLICATE_NAME:A supplier with this name already exists: $name");
    }
    mysqli_stmt_close($check_name_stmt);

    // Build INSERT query based on available columns
    if ($has_created_at) {
        $insert_sql = "INSERT INTO supplier (supplier_code, name, address, phone, supplier_type, created_at) 
                       VALUES (?, ?, ?, ?, ?, NOW())";
    } else {
        $insert_sql = "INSERT INTO supplier (supplier_code, name, address, phone, supplier_type) 
                       VALUES (?, ?, ?, ?, ?)";
    }
    
    $insert_stmt = mysqli_prepare($condb, $insert_sql);
    
    if (!$insert_stmt) {
        throw new Exception("Failed to prepare insert statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($insert_stmt, "sssss", $id, $name, $address, $phone, $type);
    
    if (!mysqli_stmt_execute($insert_stmt)) {
        $error = mysqli_stmt_error($insert_stmt);
        mysqli_stmt_close($insert_stmt);
        throw new Exception("Failed to execute insert: " . $error);
    }
    
    $affected_rows = mysqli_stmt_affected_rows($insert_stmt);
    mysqli_stmt_close($insert_stmt);
    
    if ($affected_rows !== 1) {
        throw new Exception("Unexpected number of rows affected: " . $affected_rows);
    }
    
    // Commit the transaction
    if (!mysqli_commit($condb)) {
        throw new Exception("Failed to commit transaction: " . mysqli_error($condb));
    }
    
    // Regenerate CSRF token after successful registration
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    // Log successful registration for audit trail
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supplier registered successfully: Code=$id, Name=$name, Type=$type, User=$username");
    
    // Show success alert with supplier details
    $supplier_data = [
        'code' => $id,
        'name' => $name,
        'type' => $type,
        'phone' => $phone,
        'address' => $address
    ];
    
    show_alert('success', 'Registration Successful!', '', 'supplier-list.php', $supplier_data);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    $full_error = $e->getMessage();
    error_log("Supplier registration failed: " . $full_error . " | Code: $id, Name: $name, User: $username");
    
    // Determine user-friendly error message based on the error
    if (strpos($full_error, 'DUPLICATE_CODE:') === 0) {
        show_alert('error', 'Duplicate Code', "Supplier code '$id' already exists. The page will refresh with a new code.", 'supplier-signup-form.php');
    } elseif (strpos($full_error, 'DUPLICATE_NAME:') === 0) {
        show_alert('error', 'Duplicate Name', "A supplier with the name '$name' already exists. Please choose a different name.", 'supplier-signup-form.php');
    } elseif (strpos($full_error, 'Duplicate entry') !== false) {
        show_alert('error', 'Duplicate Entry', "This supplier information conflicts with existing data. Please check your input and try again.", 'supplier-signup-form.php');
    } elseif (strpos($full_error, 'foreign key constraint') !== false) {
        show_alert('error', 'Database Constraint', "Database constraint violation. Please contact support.", 'supplier-signup-form.php');
    } elseif (strpos($full_error, "Unknown column 'created_at'") !== false) {
        show_alert('error', 'Database Error', "Database table structure issue. Please contact administrator.", 'supplier-signup-form.php');
    } else {
        show_alert('error', 'Registration Failed', "An error occurred during registration. Please try again.", 'supplier-signup-form.php');
    }
}
?>