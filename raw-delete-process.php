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

// CSRF Protection
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in raw material deletion. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please refresh the page and try again.', 'raw-material-list.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for raw material deletion: " . $_SERVER['REQUEST_METHOD']);
    displayError('Invalid request method.', 'raw-material-list.php');
}

// Validate raw material ID parameter exists and is not empty
if (empty($_POST['raw_id'])) {
    displayError('Raw material ID is required for deletion.', 'raw-material-list.php');
}

$raw_id = trim($_POST['raw_id']);

// Validate Raw Material Code format
if (!preg_match('/^RAW\d{3,}$/', $raw_id)) {
    displayError('Invalid raw material code format.', 'raw-material-list.php');
}

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // First, verify the raw material exists and get its information
    $verify_sql = "SELECT raw_code, name_raw, material_type, unit FROM raw_material WHERE raw_code = ? LIMIT 1";
    $verify_stmt = mysqli_prepare($condb, $verify_sql);
    
    if (!$verify_stmt) {
        throw new Exception("Failed to prepare raw material verification statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($verify_stmt, "s", $raw_id);
    
    if (!mysqli_stmt_execute($verify_stmt)) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("Failed to execute verification query: " . mysqli_error($condb));
    }
    
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if (!$verify_result || mysqli_num_rows($verify_result) == 0) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("NOTFOUND:Raw material not found or already deleted: $raw_id");
    }
    
    $material_data = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($verify_stmt);
    
    // Check for related supply records
    $supply_check_sql = "SELECT COUNT(*) as supply_count FROM supplier_raw WHERE raw_code = ?";
    $supply_stmt = mysqli_prepare($condb, $supply_check_sql);
    
    if (!$supply_stmt) {
        throw new Exception("Failed to prepare supply check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($supply_stmt, "s", $raw_id);
    
    if (!mysqli_stmt_execute($supply_stmt)) {
        mysqli_stmt_close($supply_stmt);
        throw new Exception("Failed to check supply records: " . mysqli_error($condb));
    }
    
    $supply_result = mysqli_stmt_get_result($supply_stmt);
    $supply_data = mysqli_fetch_assoc($supply_result);
    $supply_count = (int)$supply_data['supply_count'];
    mysqli_stmt_close($supply_stmt);
    
    // Check for related production records
    $production_check_sql = "SELECT COUNT(*) as production_count FROM product_raw WHERE raw_code = ?";
    $production_stmt = mysqli_prepare($condb, $production_check_sql);
    
    if (!$production_stmt) {
        throw new Exception("Failed to prepare production check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($production_stmt, "s", $raw_id);
    
    if (!mysqli_stmt_execute($production_stmt)) {
        mysqli_stmt_close($production_stmt);
        throw new Exception("Failed to check production records: " . mysqli_error($condb));
    }
    
    $production_result = mysqli_stmt_get_result($production_stmt);
    $production_data = mysqli_fetch_assoc($production_result);
    $production_count = (int)$production_data['production_count'];
    mysqli_stmt_close($production_stmt);
    
    // Handle related records based on user preference
    $delete_option = isset($_POST['delete_option']) ? trim($_POST['delete_option']) : 'check_only';
    $total_related = $supply_count + $production_count;
    
    // Validate delete_option
    if (!in_array($delete_option, ['check_only', 'force_delete'], true)) {
        throw new Exception("Invalid delete option specified");
    }
    
    if ($total_related > 0 && $delete_option === 'check_only') {
        // Material has related records - show dependency warning
        mysqli_rollback($condb);
        mysqli_close($condb);
        
        $dependencies = [];
        if ($supply_count > 0) {
            $dependencies[] = [
                'name' => 'Supply Records',
                'count' => $supply_count,
                'icon' => '📦'
            ];
        }
        if ($production_count > 0) {
            $dependencies[] = [
                'name' => 'Product Formulas',
                'count' => $production_count,
                'icon' => '🏭'
            ];
        }
        
        displayDependencyError(
            $material_data['name_raw'], 
            $material_data['raw_code'],
            $material_data['material_type'],
            $dependencies
        );
    }
    
    // If user chose to delete with related records, handle cleanup
    $deleted_supplies = 0;
    $deleted_production = 0;
    
    if ($total_related > 0 && $delete_option === 'force_delete') {
        // Log the related records before deletion for audit trail
        $username = $_SESSION['username'] ?? 'Unknown';
        error_log("Deleting raw material $raw_id with $total_related related records ($supply_count supply, $production_count production). User: $username");
        
        // Delete related supply records first
        if ($supply_count > 0) {
            $delete_supplies_sql = "DELETE FROM supplier_raw WHERE raw_code = ?";
            $delete_supplies_stmt = mysqli_prepare($condb, $delete_supplies_sql);
            
            if (!$delete_supplies_stmt) {
                throw new Exception("Failed to prepare supply records deletion statement: " . mysqli_error($condb));
            }
            
            mysqli_stmt_bind_param($delete_supplies_stmt, "s", $raw_id);
            
            if (!mysqli_stmt_execute($delete_supplies_stmt)) {
                $error = mysqli_stmt_error($delete_supplies_stmt);
                mysqli_stmt_close($delete_supplies_stmt);
                throw new Exception("Failed to delete related supply records: " . $error);
            }
            
            $deleted_supplies = mysqli_stmt_affected_rows($delete_supplies_stmt);
            mysqli_stmt_close($delete_supplies_stmt);
        }
        
        // Delete related production records
        if ($production_count > 0) {
            $delete_production_sql = "DELETE FROM product_raw WHERE raw_code = ?";
            $delete_production_stmt = mysqli_prepare($condb, $delete_production_sql);
            
            if (!$delete_production_stmt) {
                throw new Exception("Failed to prepare production records deletion statement: " . mysqli_error($condb));
            }
            
            mysqli_stmt_bind_param($delete_production_stmt, "s", $raw_id);
            
            if (!mysqli_stmt_execute($delete_production_stmt)) {
                $error = mysqli_stmt_error($delete_production_stmt);
                mysqli_stmt_close($delete_production_stmt);
                throw new Exception("Failed to delete related production records: " . $error);
            }
            
            $deleted_production = mysqli_stmt_affected_rows($delete_production_stmt);
            mysqli_stmt_close($delete_production_stmt);
        }
    }
    
    // Now delete the raw material using prepared statement
    $delete_material_sql = "DELETE FROM raw_material WHERE raw_code = ?";
    $delete_stmt = mysqli_prepare($condb, $delete_material_sql);
    
    if (!$delete_stmt) {
        throw new Exception("Failed to prepare raw material deletion statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($delete_stmt, "s", $raw_id);
    
    if (!mysqli_stmt_execute($delete_stmt)) {
        $error = mysqli_stmt_error($delete_stmt);
        mysqli_stmt_close($delete_stmt);
        throw new Exception("Failed to delete raw material: " . $error);
    }
    
    $affected_rows = mysqli_stmt_affected_rows($delete_stmt);
    mysqli_stmt_close($delete_stmt);
    
    if ($affected_rows === 0) {
        throw new Exception("NOTFOUND:No raw material was deleted - may have been removed by another user");
    }
    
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
    
    // Log successful deletion for audit trail
    $username = $_SESSION['username'] ?? 'Unknown';
    error_log("Raw material deleted successfully: $raw_id ({$material_data['name_raw']}) by user: $username");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess(
        $material_data['raw_code'],
        $material_data['name_raw'],
        $material_data['material_type'],
        $material_data['unit'],
        $deleted_supplies,
        $deleted_production
    );

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Unknown';
    error_log("Raw material deletion failed: " . $e->getMessage() . " | Material: $raw_id | User: $username");
    
    // Determine user-friendly error message based on the error
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'NOTFOUND:') === 0) {
        $error_msg = "The raw material no longer exists or has already been deleted.";
    } elseif (strpos($error_message, 'foreign key constraint') !== false) {
        $error_msg = "Cannot delete raw material due to database constraints. Please remove related records first.";
    } elseif (strpos($error_message, 'related') !== false) {
        $error_msg = "Cannot delete raw material due to existing supply or production records. Please handle related data first.";
    } else {
        $error_msg = "Deletion failed due to a system error. Please try again or contact support if the problem persists.";
    }
    
    mysqli_close($condb);
    displayError($error_msg, 'raw-material-list.php');
}

// ==================== MODERN & CLEAN MESSAGE FUNCTIONS ====================

function displaySuccess($raw_code, $material_name, $material_type, $unit, $deleted_supplies, $deleted_production) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Raw Material Deleted</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Raw Material Deleted',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Material Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($material_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($raw_code, ENT_QUOTES); ?>
                                </span>
                                <span style="background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($material_type, ENT_QUOTES); ?>
                                </span>
                            </div>
                        </div>

                        <?php if ($deleted_supplies > 0 || $deleted_production > 0): ?>
                            <!-- Related Records Deleted -->
                            <div style="margin-bottom: 20px;">
                                <div style="color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Also Removed</div>
                                
                                <?php if ($deleted_supplies > 0): ?>
                                    <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 8px;">
                                        <span style="color: #334155; font-size: 14px;">📦 Supply Records</span>
                                        <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                            <?php echo number_format($deleted_supplies); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <?php if ($deleted_production > 0): ?>
                                    <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                        <span style="color: #334155; font-size: 14px;">🏭 Product Formulas</span>
                                        <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                            <?php echo number_format($deleted_production); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <!-- Confirmation Message -->
                        <div style="padding: 16px; background: #dcfce7; border-left: 3px solid #22c55e; border-radius: 8px;">
                            <p style="color: #15803d; font-size: 14px; margin: 0; line-height: 1.5;">
                                This raw material has been permanently removed from your inventory.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to Materials',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = 'raw-material-list.php';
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

function displayDependencyError($material_name, $raw_code, $material_type, $dependencies) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cannot Delete Material</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Cannot Delete Material',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Material Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($material_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span style="background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($raw_code, ENT_QUOTES); ?>
                                </span>
                                <span style="background: #f3f4f6; color: #4b5563; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($material_type, ENT_QUOTES); ?>
                                </span>
                            </div>
                        </div>

                        <!-- Warning Message -->
                        <div style="padding: 16px; background: #fef3c7; border-left: 3px solid #f59e0b; border-radius: 8px; margin-bottom: 20px;">
                            <p style="color: #92400e; font-size: 14px; margin: 0; line-height: 1.5; font-weight: 500;">
                                This raw material cannot be deleted because it has associated records:
                            </p>
                        </div>

                        <!-- Dependencies List -->
                        <div style="display: grid; gap: 10px; margin-bottom: 20px;">
                            <?php foreach ($dependencies as $dep): ?>
                                <div style="display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <span style="font-size: 18px;"><?php echo $dep['icon']; ?></span>
                                        <span style="color: #334155; font-size: 14px; font-weight: 500;">
                                            <?php echo htmlspecialchars($dep['name'], ENT_QUOTES); ?>
                                        </span>
                                    </div>
                                    <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                        <?php echo number_format($dep['count']); ?> record<?php echo $dep['count'] > 1 ? 's' : ''; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Action Required -->
                        <div style="padding: 16px; background: #eff6ff; border-left: 3px solid #3b82f6; border-radius: 8px;">
                            <p style="color: #1e40af; font-size: 13px; margin: 0; line-height: 1.5;">
                                Please remove or reassign these records before deleting this raw material.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to Materials',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = 'raw-material-list.php';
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

function displayError($message, $redirect_url) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Delete Failed</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Delete Failed',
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