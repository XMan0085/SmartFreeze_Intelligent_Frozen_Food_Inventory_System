<?php
session_start();
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    displayError('System temporarily unavailable. Please try again later.', 'raw-material-list.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    displayError('Database connection error. Please try again later.', 'raw-material-list.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for raw material update: " . $_SERVER['REQUEST_METHOD']);
    displayError('Invalid request method.', 'raw-material-list.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in raw material update. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please try again.', 'raw-material-list.php');
}

// Validate POST data exists
if (empty($_POST)) {
    displayError('Please complete the form data.', 'raw-material-list.php');
}

// Validate all required fields are present
$required_fields = ['old_id', 'name', 'type_raw', 'description', 'unit'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        displayError("$field_label is required.", 'raw-material-list.php');
    }
}

// Enhanced Input Validation and Sanitization
$old_id = trim($_POST['old_id']);
$name = trim($_POST['name']);
$type_raw = trim($_POST['type_raw']);
$description = trim($_POST['description']);
$unit = trim($_POST['unit']);

// Validate Raw Code format
if (!preg_match('/^[A-Z0-9\-_]{3,20}$/i', $old_id)) {
    displayError('Invalid Raw Code format.', 'raw-material-list.php');
}

// Enhanced Material Name validation
if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&()]{2,100}$/', $name)) {
    displayError('Invalid material name. Only letters, numbers, spaces, and basic punctuation allowed (2-100 characters).', 'raw-update-form.php?id=' . urlencode($old_id));
}

// Validate Material Type (whitelist approach)
$allowed_types = ['Powder', 'Liquid', 'Solid', 'Chemical', 'Organic', 'Synthetic', 'Natural', 'Other'];
if (!in_array($type_raw, $allowed_types, true)) {
    displayError('Invalid material type selected.', 'raw-update-form.php?id=' . urlencode($old_id));
}

// FIXED: More lenient description validation
$description_length = mb_strlen($description, 'UTF-8');
if ($description_length < 5 || $description_length > 1000) {
    displayError('Description must be between 5 and 1000 characters.', 'raw-update-form.php?id=' . urlencode($old_id));
}

// Remove potentially problematic characters from description
$description = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $description);

// Validate Unit
$allowed_units = ['kg', 'g', 'liters', 'ml', 'pieces', 'units', 'box', 'bag'];
if (!in_array($unit, $allowed_units, true)) {
    displayError('Invalid unit of measurement selected.', 'raw-update-form.php?id=' . urlencode($old_id));
}

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // First, verify the raw material exists
    $verify_sql = "SELECT raw_code, name_raw, material_type, description, unit FROM raw_material WHERE raw_code = ? LIMIT 1";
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
        throw new Exception("NOTFOUND:Raw material not found or already deleted: $old_id");
    }
    
    $old_material = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($verify_stmt);
    
    // Check if any changes were actually made
    $has_changes = (
        trim($old_material['name_raw']) !== $name ||
        trim($old_material['material_type']) !== $type_raw ||
        trim($old_material['description']) !== $description ||
        trim($old_material['unit']) !== $unit
    );
    
    if (!$has_changes) {
        mysqli_rollback($condb);
        mysqli_close($condb);
        
        displayInfo("No changes were made to the material.", 'raw-material-list.php');
    }
    
    // Check for duplicate material name (excluding current material)
    $check_name_sql = "SELECT raw_code FROM raw_material WHERE LOWER(TRIM(name_raw)) = LOWER(?) AND raw_code != ? LIMIT 1";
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
        throw new Exception("DUPLICATE_NAME:A raw material with the name '$name' already exists.");
    }
    mysqli_stmt_close($check_name_stmt);
    
    // Check if updated_at column exists
    $columns_sql = "SHOW COLUMNS FROM raw_material LIKE 'updated_at'";
    $columns_result = mysqli_query($condb, $columns_sql);
    $has_updated_at = mysqli_num_rows($columns_result) > 0;
    
    // Update raw material using prepared statement (WITHOUT STOCK)
    if ($has_updated_at) {
        $update_sql = "UPDATE raw_material 
                       SET name_raw = ?, material_type = ?, description = ?, unit = ?, updated_at = NOW() 
                       WHERE raw_code = ?";
    } else {
        $update_sql = "UPDATE raw_material 
                       SET name_raw = ?, material_type = ?, description = ?, unit = ? 
                       WHERE raw_code = ?";
    }
    
    $update_stmt = mysqli_prepare($condb, $update_sql);
    
    if (!$update_stmt) {
        throw new Exception("Failed to prepare update statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($update_stmt, "sssss", $name, $type_raw, $description, $unit, $old_id);
    
    if (!mysqli_stmt_execute($update_stmt)) {
        $error = mysqli_stmt_error($update_stmt);
        mysqli_stmt_close($update_stmt);
        throw new Exception("Failed to execute update: " . $error);
    }
    
    $affected_rows = mysqli_stmt_affected_rows($update_stmt);
    mysqli_stmt_close($update_stmt);
    
    if ($affected_rows === 0) {
        // Log warning but don't fail - data might be identical
        error_log("Warning: Update executed but no rows affected for raw_code: $old_id");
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
    error_log("Raw material updated successfully: Code=$old_id, Name=$name, Type=$type_raw, Unit=$unit, User=$username");
    
    // Build change summary
    $changes = [];
    if (trim($old_material['name_raw']) !== $name) {
        $changes[] = [
            'field' => 'Name',
            'old' => $old_material['name_raw'],
            'new' => $name
        ];
    }
    if (trim($old_material['material_type']) !== $type_raw) {
        $changes[] = [
            'field' => 'Type',
            'old' => $old_material['material_type'],
            'new' => $type_raw
        ];
    }
    if (trim($old_material['unit']) !== $unit) {
        $changes[] = [
            'field' => 'Unit',
            'old' => $old_material['unit'],
            'new' => $unit
        ];
    }
    if (trim($old_material['description']) !== $description) {
        $changes[] = [
            'field' => 'Description',
            'old' => mb_substr($old_material['description'], 0, 50, 'UTF-8') . (mb_strlen($old_material['description'], 'UTF-8') > 50 ? '...' : ''),
            'new' => mb_substr($description, 0, 50, 'UTF-8') . (mb_strlen($description, 'UTF-8') > 50 ? '...' : '')
        ];
    }
    
    mysqli_close($condb);
    
    // Display modern success message
    displayUpdateSuccess($old_id, $name, $type_raw, $changes);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Raw material update failed: " . $e->getMessage() . " | Code: $old_id, Name: $name, User: $username");
    
    // Determine user-friendly error message based on the error
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'NOTFOUND:') === 0) {
        $error_msg = "The raw material no longer exists or has already been deleted.";
        $redirect = 'raw-material-list.php';
    } elseif (strpos($error_message, 'DUPLICATE_NAME:') === 0) {
        $error_msg = "A raw material with the name '$name' already exists. Please choose a different name.";
        $redirect = 'raw-update-form.php?id=' . urlencode($old_id);
    } elseif (strpos($error_message, 'Duplicate entry') !== false) {
        $error_msg = "This raw material information conflicts with existing data. Please check your input and try again.";
        $redirect = 'raw-update-form.php?id=' . urlencode($old_id);
    } elseif (strpos($error_message, 'foreign key constraint') !== false) {
        $error_msg = "Database constraint violation. Please contact support.";
        $redirect = 'raw-material-list.php';
    } else {
        // Show detailed error for debugging (remove in production)
        $error_msg = "Update failed: " . htmlspecialchars($error_message);
        $redirect = 'raw-update-form.php?id=' . urlencode($old_id);
    }
    
    mysqli_close($condb);
    
    displayError($error_msg, $redirect);
}

// ==================== MODERN MESSAGE FUNCTIONS ====================

function displayUpdateSuccess($material_code, $material_name, $material_type, $changes) {
    // Build changes HTML
    $changes_html = '';
    foreach ($changes as $change) {
        $changes_html .= "
        <div style='background: #f8f9fa; padding: 12px 15px; border-radius: 8px; margin-bottom: 8px;'>
            <div style='display: flex; justify-content: space-between; align-items: center;'>
                <span style='color: #7f8c8d; font-size: 13px; font-weight: 600;'>{$change['field']}</span>
            </div>
            <div style='display: flex; align-items: center; gap: 10px; margin-top: 5px; font-size: 14px;'>
                <span style='color: #95a5a6;'>{$change['old']}</span>
                <span style='color: #bdc3c7;'>→</span>
                <span style='color: #27ae60; font-weight: 600;'>{$change['new']}</span>
            </div>
        </div>";
    }
    
    $changes_count = count($changes);
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Update Success</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: '<span style="color: #27ae60;">Material Updated Successfully!</span>',
                html: `
                    <div style="text-align: left; padding: 10px;">
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                            <div style="font-size: 18px; font-weight: 600; margin-bottom: 5px;"><?php echo htmlspecialchars($material_name, ENT_QUOTES); ?></div>
                            <div style="font-size: 13px; opacity: 0.9;"><?php echo htmlspecialchars($material_code, ENT_QUOTES); ?> • <?php echo htmlspecialchars($material_type, ENT_QUOTES); ?></div>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <div style="color: #7f8c8d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Changes Made</div>
                            <?php echo $changes_html; ?>
                        </div>
                        
                        <div style="background: #e8f8f5; padding: 12px; border-radius: 8px; text-align: center;">
                            <div style="color: #27ae60; font-size: 24px; font-weight: 700;"><?php echo $changes_count; ?></div>
                            <div style="color: #16a085; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">Field<?php echo $changes_count > 1 ? 's' : ''; ?> Updated</div>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to List',
                confirmButtonColor: '#3498db',
                allowOutsideClick: false,
                customClass: {
                    popup: 'animated-popup',
                    confirmButton: 'modern-button'
                }
            }).then(() => {
                window.location.href = 'raw-material-list.php';
            });
        </script>
        <style>
            @keyframes slideInDown {
                from {
                    opacity: 0;
                    transform: translate3d(0, -100%, 0);
                }
                to {
                    opacity: 1;
                    transform: translate3d(0, 0, 0);
                }
            }
            
            .animated-popup {
                animation: slideInDown 0.3s ease-out;
            }
            
            .modern-button {
                padding: 12px 24px !important;
                font-weight: 600 !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                transition: all 0.3s ease !important;
            }
            
            .modern-button:hover {
                transform: translateY(-2px) !important;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2) !important;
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
        <title>Error</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'error',
                title: '<span style="color: #e74c3c;">Oops...</span>',
                html: `
                    <div style="padding: 10px;">
                        <p style="color: #2c3e50; font-size: 15px; line-height: 1.6; margin: 0;">
                            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                `,
                confirmButtonText: 'Go Back',
                confirmButtonColor: '#3498db',
                allowOutsideClick: false,
                customClass: {
                    popup: 'animated-popup',
                    confirmButton: 'modern-button'
                }
            }).then(() => {
                window.location.href = '<?php echo $redirect_url; ?>';
            });
        </script>
        <style>
            @keyframes shake {
                0%, 100% { transform: translateX(0); }
                10%, 30%, 50%, 70%, 90% { transform: translateX(-10px); }
                20%, 40%, 60%, 80% { transform: translateX(10px); }
            }
            
            .animated-popup {
                animation: shake 0.5s ease-out;
            }
            
            .modern-button {
                padding: 12px 24px !important;
                font-weight: 600 !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                transition: all 0.3s ease !important;
            }
            
            .modern-button:hover {
                transform: translateY(-2px) !important;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2) !important;
            }
        </style>
    </body>
    </html>
    <?php
    exit;
}

function displayInfo($message, $redirect_url) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Information</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'info',
                title: '<span style="color: #3498db;">No Changes</span>',
                html: `
                    <div style="padding: 10px;">
                        <p style="color: #2c3e50; font-size: 15px; line-height: 1.6; margin: 0;">
                            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                    </div>
                `,
                confirmButtonText: 'Back to List',
                confirmButtonColor: '#3498db',
                allowOutsideClick: false,
                customClass: {
                    popup: 'animated-popup',
                    confirmButton: 'modern-button'
                }
            }).then(() => {
                window.location.href = '<?php echo $redirect_url; ?>';
            });
        </script>
        <style>
            @keyframes fadeIn {
                from { opacity: 0; transform: scale(0.9); }
                to { opacity: 1; transform: scale(1); }
            }
            
            .animated-popup {
                animation: fadeIn 0.3s ease-out;
            }
            
            .modern-button {
                padding: 12px 24px !important;
                font-weight: 600 !important;
                border-radius: 8px !important;
                font-size: 14px !important;
                transition: all 0.3s ease !important;
            }
            
            .modern-button:hover {
                transform: translateY(-2px) !important;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2) !important;
            }
        </style>
    </body>
    </html>
    <?php
    exit;
}
?>