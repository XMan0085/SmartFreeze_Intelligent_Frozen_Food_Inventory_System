<?php
session_start();
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    displayError('System temporarily unavailable. Please try again later.', 'raw-signup-form.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    displayError('Database connection error. Please try again later.', 'raw-signup-form.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for raw material registration: " . $_SERVER['REQUEST_METHOD']);
    displayError('Invalid request method.', 'raw-signup-form.php');
}

// CSRF Protection
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in raw material registration. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please refresh the page and try again.', 'raw-signup-form.php');
}

// Validate POST data exists
if (empty($_POST)) {
    displayError('Please fill out all required information.', 'raw-signup-form.php');
}

// Validate all required fields are present
$required_fields = ['id', 'name', 'type_raw', 'unit', 'description'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        displayError("$field_label is required.", 'raw-signup-form.php');
    }
}

// Enhanced Input Validation and Sanitization
$id = trim($_POST['id']);
$name = trim($_POST['name']);
$type_raw = trim($_POST['type_raw']);
$unit = trim($_POST['unit']);
$description = trim($_POST['description']);

// Stock is always 0 for new materials
$stock_value = 0.00;

// Validate Raw Code format
if (!preg_match('/^RAW\d{3,}$/', $id)) {
    displayError('Invalid Raw Code format. Must be like RAW001, RAW002, etc.', 'raw-signup-form.php');
}

// Enhanced Material Name validation
if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&()]{2,100}$/', $name)) {
    displayError('Invalid material name. Only letters, numbers, spaces, and basic punctuation allowed (2-100 characters).', 'raw-signup-form.php');
}

// Validate Material Type (whitelist approach)
$allowed_types = ['Powder', 'Liquid', 'Solid', 'Chemical', 'Organic', 'Synthetic', 'Natural', 'Other'];
if (!in_array($type_raw, $allowed_types, true)) {
    displayError('Invalid material type selected.', 'raw-signup-form.php');
}

// Validate Unit (whitelist approach)
$allowed_units = ['kg', 'g', 'liters', 'ml', 'pieces', 'box', 'bag', 'units'];
if (!in_array($unit, $allowed_units, true)) {
    displayError('Invalid unit of measurement selected.', 'raw-signup-form.php');
}

// Validate Description
$description_length = mb_strlen($description, 'UTF-8');
if ($description_length < 10 || $description_length > 500) {
    displayError('Description must be between 10 and 500 characters.', 'raw-signup-form.php');
}

// Remove potentially problematic characters
$description = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $description);

// Check if stock column exists
$check_stock = mysqli_query($condb, "SHOW COLUMNS FROM raw_material LIKE 'stock'");
$has_stock = mysqli_num_rows($check_stock) > 0;

$check_unit = mysqli_query($condb, "SHOW COLUMNS FROM raw_material LIKE 'unit'");
$has_unit = mysqli_num_rows($check_unit) > 0;

$check_created = mysqli_query($condb, "SHOW COLUMNS FROM raw_material LIKE 'created_at'");
$has_created_at = mysqli_num_rows($check_created) > 0;

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // Check for duplicate raw code
    $check_code_sql = "SELECT raw_code FROM raw_material WHERE raw_code = ? LIMIT 1";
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
        throw new Exception("DUPLICATE_CODE:Raw material code '$id' already exists.");
    }
    mysqli_stmt_close($check_code_stmt);

    // Check for duplicate material name
    $check_name_sql = "SELECT name_raw FROM raw_material WHERE LOWER(TRIM(name_raw)) = LOWER(?) LIMIT 1";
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
        throw new Exception("DUPLICATE_NAME:A raw material with the name '$name' already exists.");
    }
    mysqli_stmt_close($check_name_stmt);

    // Build INSERT query based on available columns
    $columns = "raw_code, name_raw, material_type, description";
    $placeholders = "?, ?, ?, ?";
    $types = "ssss";
    $values = [$id, $name, $type_raw, $description];
    
    // Add unit column if it exists
    if ($has_unit) {
        $columns .= ", unit";
        $placeholders .= ", ?";
        $types .= "s";
        $values[] = $unit;
    }
    
    // Always set stock to 0 if column exists
    if ($has_stock) {
        $columns .= ", stock";
        $placeholders .= ", ?";
        $types .= "d";
        $values[] = $stock_value; // 0.00
    }
    
    if ($has_created_at) {
        $columns .= ", created_at";
        $placeholders .= ", NOW()";
    }
    
    $insert_sql = "INSERT INTO raw_material ($columns) VALUES ($placeholders)";
    $insert_stmt = mysqli_prepare($condb, $insert_sql);
    
    if (!$insert_stmt) {
        throw new Exception("Failed to prepare insert statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($insert_stmt, $types, ...$values);
    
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
    error_log("Raw material registered: Code=$id, Name=$name, Type=$type_raw, Unit=$unit, User=$username");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess($id, $name, $type_raw, $unit, $description);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    $full_error = $e->getMessage();
    error_log("Raw material registration failed: " . $full_error . " | Code: $id, Name: $name, User: $username");
    
    // Determine user-friendly error message based on the error
    if (strpos($full_error, 'DUPLICATE_CODE:') === 0) {
        $error_msg = str_replace('DUPLICATE_CODE:', '', $full_error);
    } elseif (strpos($full_error, 'DUPLICATE_NAME:') === 0) {
        $error_msg = str_replace('DUPLICATE_NAME:', '', $full_error);
    } elseif (strpos($full_error, 'Duplicate entry') !== false) {
        $error_msg = "This raw material information conflicts with existing data. Please check your input.";
    } else {
        $error_msg = "Registration failed due to a system error. Please try again.";
    }
    
    mysqli_close($condb);
    displayError($error_msg, 'raw-signup-form.php');
}

// ==================== MODERN & CLEAN MESSAGE FUNCTIONS ====================

function displaySuccess($raw_code, $material_name, $material_type, $unit, $description) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Material Added Successfully</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Raw Material Added!',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Material Header -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 18px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($material_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span style="background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($raw_code, ENT_QUOTES); ?>
                                </span>
                                <span style="background: #dbeafe; color: #1e40af; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($material_type, ENT_QUOTES); ?>
                                </span>
                            </div>
                        </div>

                        <!-- Details Grid -->
                        <div style="display: grid; gap: 12px; margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <span style="color: #64748b; font-size: 13px;">Unit</span>
                                <span style="color: #0f172a; font-size: 14px; font-weight: 600;"><?php echo htmlspecialchars($unit, ENT_QUOTES); ?></span>
                            </div>
                            
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <span style="color: #64748b; font-size: 13px;">Initial Stock</span>
                                <span style="color: #0f172a; font-size: 14px; font-weight: 600;">0.00 <?php echo htmlspecialchars($unit, ENT_QUOTES); ?></span>
                            </div>

                            <div style="padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <div style="color: #64748b; font-size: 12px; margin-bottom: 6px; font-weight: 600;">Description</div>
                                <div style="color: #475569; font-size: 13px; line-height: 1.5;">
                                    <?php echo htmlspecialchars(substr($description, 0, 100), ENT_QUOTES) . (strlen($description) > 100 ? '...' : ''); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Next Steps -->
                        <div style="padding: 16px; background: #eff6ff; border-left: 3px solid #3b82f6; border-radius: 8px;">
                            <p style="color: #1e40af; font-size: 13px; margin: 0; line-height: 1.5; font-weight: 500;">
                                <i class="fas fa-info-circle"></i> Material added successfully! Use Supply Management to add stock.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                showDenyButton: true,
                confirmButtonText: 'View All Materials',
                denyButtonText: 'Add Another',
                confirmButtonColor: '#4f46e5',
                denyButtonColor: '#64748b',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    denyButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'raw-material-list.php';
                } else if (result.isDenied) {
                    window.location.href = 'raw-signup-form.php';
                }
            });
        </script>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

            .custom-popup {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                border-radius: 16px;
                padding: 20px;
            }

            .custom-btn {
                font-family: 'Inter', sans-serif;
                padding: 12px 28px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 10px;
                border: none;
                cursor: pointer;
                transition: all 0.2s;
                margin: 0 6px;
            }

            .swal2-confirm.custom-btn {
                background: #4f46e5;
                color: white;
            }

            .swal2-confirm.custom-btn:hover {
                background: #4338ca;
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            }

            .swal2-deny.custom-btn {
                background: #f1f5f9;
                color: #475569;
            }

            .swal2-deny.custom-btn:hover {
                background: #e2e8f0;
                transform: translateY(-1px);
            }

            .swal2-title {
                font-family: 'Inter', sans-serif;
                font-size: 24px;
                font-weight: 600;
                color: #0f172a;
            }
        </style>
    </body>
    </html>
    <?php
    exit;
}

function displayError($message, $redirect_url) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Registration Failed</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Registration Failed',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <div style="padding: 20px; background: #fef2f2; border-left: 3px solid #ef4444; border-radius: 8px;">
                            <p style="color: #991b1b; font-size: 15px; line-height: 1.6; margin: 0;">
                                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Go Back',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = '<?php echo $redirect_url; ?>';
            });
        </script>
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

            .custom-popup {
                font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
                border-radius: 16px;
                padding: 20px;
            }

            .custom-btn {
                font-family: 'Inter', sans-serif;
                padding: 12px 28px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 10px;
                border: none;
                cursor: pointer;
                transition: all 0.2s;
                background: #4f46e5;
                color: white;
            }

            .custom-btn:hover {
                background: #4338ca;
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            }

            .swal2-title {
                font-family: 'Inter', sans-serif;
                font-size: 24px;
                font-weight: 600;
                color: #0f172a;
            }
        </style>
    </body>
    </html>
    <?php
    exit;
}
?>