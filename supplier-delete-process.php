<?php
session_start();
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    displayError('System temporarily unavailable. Please try again later.', 'supplier-list.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    displayError('Database connection error. Please try again later.', 'supplier-list.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in supplier deletion. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please refresh the page and try again.', 'supplier-list.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for supplier deletion: " . $_SERVER['REQUEST_METHOD']);
    displayError('Invalid request method.', 'supplier-list.php');
}

// Validate supplier ID parameter exists and is not empty
if (empty($_POST['supplier_id'])) {
    displayError('Supplier ID is required for deletion.', 'supplier-list.php');
}

$supplier_id = trim($_POST['supplier_id']);

// Validate Supplier Code format
if (!preg_match('/^SUP\d{3,}$/', $supplier_id)) {
    displayError('Invalid supplier code format.', 'supplier-list.php');
}

// Begin transaction for data consistency
mysqli_begin_transaction($condb, MYSQLI_TRANS_START_READ_WRITE);

try {
    // First, verify the supplier exists and get their information
    $verify_sql = "SELECT supplier_code, name, phone FROM supplier WHERE supplier_code = ? LIMIT 1";
    $verify_stmt = mysqli_prepare($condb, $verify_sql);
    
    if (!$verify_stmt) {
        throw new Exception("Failed to prepare supplier verification statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($verify_stmt, "s", $supplier_id);
    
    if (!mysqli_stmt_execute($verify_stmt)) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("Failed to execute verification query: " . mysqli_error($condb));
    }
    
    $verify_result = mysqli_stmt_get_result($verify_stmt);
    
    if (!$verify_result || mysqli_num_rows($verify_result) == 0) {
        mysqli_stmt_close($verify_stmt);
        throw new Exception("NOTFOUND:Supplier not found or already deleted: $supplier_id");
    }
    
    $supplier_data = mysqli_fetch_assoc($verify_result);
    mysqli_stmt_close($verify_stmt);
    
    // Check for related supply records
    $supply_check_sql = "SELECT COUNT(*) as supply_count FROM supplier_raw WHERE supplier_code = ?";
    $supply_stmt = mysqli_prepare($condb, $supply_check_sql);
    
    if (!$supply_stmt) {
        throw new Exception("Failed to prepare supply check statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($supply_stmt, "s", $supplier_id);
    
    if (!mysqli_stmt_execute($supply_stmt)) {
        mysqli_stmt_close($supply_stmt);
        throw new Exception("Failed to check supply records: " . mysqli_error($condb));
    }
    
    $supply_result = mysqli_stmt_get_result($supply_stmt);
    $supply_data = mysqli_fetch_assoc($supply_result);
    $supply_count = (int)$supply_data['supply_count'];
    mysqli_stmt_close($supply_stmt);
    
    // Handle related records based on user preference
    $delete_option = isset($_POST['delete_option']) ? trim($_POST['delete_option']) : 'check_only';
    
    // Validate delete_option
    if (!in_array($delete_option, ['check_only', 'force_delete'], true)) {
        throw new Exception("Invalid delete option specified");
    }
    
    if ($supply_count > 0 && $delete_option === 'check_only') {
        // Supplier has related records - show dependency warning with delete option
        mysqli_rollback($condb);
        mysqli_close($condb);
        
        $dependencies = [[
            'name' => 'Supply Records',
            'count' => $supply_count,
            'icon' => '📦'
        ]];
        
        displayDependencyError(
            $supplier_data['name'],
            $supplier_data['supplier_code'],
            $supplier_data['phone'] ?? '',
            $dependencies
        );
    }
    
    // If user chose to delete with related records, handle cleanup
    $deleted_supplies = 0;
    
    if ($supply_count > 0 && $delete_option === 'force_delete') {
        // Log the related records before deletion for audit trail
        $username = $_SESSION['username'] ?? 'Public User';
        error_log("Deleting supplier $supplier_id with $supply_count related supply records. User: $username");
        
        // Delete related supply records first
        $delete_supplies_sql = "DELETE FROM supplier_raw WHERE supplier_code = ?";
        $delete_supplies_stmt = mysqli_prepare($condb, $delete_supplies_sql);
        
        if (!$delete_supplies_stmt) {
            throw new Exception("Failed to prepare supply records deletion statement: " . mysqli_error($condb));
        }
        
        mysqli_stmt_bind_param($delete_supplies_stmt, "s", $supplier_id);
        
        if (!mysqli_stmt_execute($delete_supplies_stmt)) {
            $error = mysqli_stmt_error($delete_supplies_stmt);
            mysqli_stmt_close($delete_supplies_stmt);
            throw new Exception("Failed to delete related supply records: " . $error);
        }
        
        $deleted_supplies = mysqli_stmt_affected_rows($delete_supplies_stmt);
        mysqli_stmt_close($delete_supplies_stmt);
    }
    
    // Now delete the supplier using prepared statement
    $delete_supplier_sql = "DELETE FROM supplier WHERE supplier_code = ?";
    $delete_stmt = mysqli_prepare($condb, $delete_supplier_sql);
    
    if (!$delete_stmt) {
        throw new Exception("Failed to prepare supplier deletion statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($delete_stmt, "s", $supplier_id);
    
    if (!mysqli_stmt_execute($delete_stmt)) {
        $error = mysqli_stmt_error($delete_stmt);
        mysqli_stmt_close($delete_stmt);
        throw new Exception("Failed to delete supplier: " . $error);
    }
    
    $affected_rows = mysqli_stmt_affected_rows($delete_stmt);
    mysqli_stmt_close($delete_stmt);
    
    if ($affected_rows === 0) {
        throw new Exception("NOTFOUND:No supplier was deleted - may have been removed by another user");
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
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supplier deleted: $supplier_id ({$supplier_data['name']}) by user: $username");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess(
        $supplier_data['supplier_code'],
        $supplier_data['name'],
        $supplier_data['phone'] ?? '',
        $deleted_supplies
    );

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supplier deletion failed: " . $e->getMessage() . " | Supplier: $supplier_id | User: $username");
    
    // Determine user-friendly error message based on the error
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'NOTFOUND:') === 0) {
        $error_msg = "The supplier no longer exists or has already been deleted.";
    } elseif (strpos($error_message, 'foreign key constraint') !== false) {
        $error_msg = "Cannot delete supplier due to database constraints. Please remove related records first.";
    } elseif (strpos($error_message, 'related') !== false) {
        $error_msg = "Cannot delete supplier due to existing supply records. Please handle related data first.";
    } else {
        $error_msg = "Deletion failed due to a system error. Please try again or contact support.";
    }
    
    mysqli_close($condb);
    displayError($error_msg, 'supplier-list.php');
}

// ==================== MODERN & CLEAN MESSAGE FUNCTIONS ====================

function displaySuccess($supplier_code, $supplier_name, $phone, $deleted_supplies) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Supplier Deleted</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Supplier Deleted',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Supplier Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($supplier_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: inline-block; background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($supplier_code, ENT_QUOTES); ?>
                            </div>
                            <?php if ($phone): ?>
                                <div style="font-size: 13px; color: #64748b; margin-top: 8px;">
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($phone, ENT_QUOTES); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($deleted_supplies > 0): ?>
                            <!-- Related Records Deleted -->
                            <div style="margin-bottom: 20px;">
                                <div style="color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Also Removed</div>
                                
                                <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                    <span style="color: #334155; font-size: 14px;">📦 Supply Records</span>
                                    <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                        <?php echo number_format($deleted_supplies); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Confirmation Message -->
                        <div style="padding: 16px; background: #dcfce7; border-left: 3px solid #22c55e; border-radius: 8px;">
                            <p style="color: #15803d; font-size: 14px; margin: 0; line-height: 1.5;">
                                This supplier has been permanently removed from your system.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to Suppliers',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = 'supplier-list.php';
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

function displayDependencyError($supplier_name, $supplier_code, $phone, $dependencies) {
    // Generate new CSRF token for the force delete form
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['csrf_token'];
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cannot Delete Supplier</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Supplier Has Dependencies',
                html: `
                    <div style="text-align: left; max-width: 500px; margin: 0 auto;">
                        <!-- Supplier Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($supplier_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                <span style="background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    <?php echo htmlspecialchars($supplier_code, ENT_QUOTES); ?>
                                </span>
                            </div>
                            <?php if ($phone): ?>
                                <div style="font-size: 13px; color: #64748b; margin-top: 8px;">
                                    <i class="fas fa-phone"></i> <?php echo htmlspecialchars($phone, ENT_QUOTES); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Warning Message -->
                        <div style="padding: 16px; background: #fef3c7; border-left: 3px solid #f59e0b; border-radius: 8px; margin-bottom: 20px;">
                            <p style="color: #92400e; font-size: 14px; margin: 0; line-height: 1.5; font-weight: 500;">
                                This supplier has associated records that will also be deleted:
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

                        <!-- Confirmation Message -->
                        <div style="padding: 16px; background: #fee2e2; border-left: 3px solid #dc2626; border-radius: 8px;">
                            <p style="color: #991b1b; font-size: 13px; margin: 0; line-height: 1.5; font-weight: 500;">
                                <i class="fas fa-exclamation-triangle"></i> This action cannot be undone. All supply records from this supplier will be permanently deleted.
                            </p>
                        </div>
                    </div>
                `,
                width: '600px',
                showDenyButton: true,
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-trash"></i> Delete Everything',
                denyButtonText: '<i class="fas fa-arrow-left"></i> Cancel',
                confirmButtonColor: '#dc2626',
                denyButtonColor: '#6c757d',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn-danger',
                    denyButton: 'custom-btn-secondary',
                    popup: 'custom-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // User confirmed to delete with dependencies
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'supplier-delete-process.php';
                    
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = '<?php echo $csrf_token; ?>';
                    form.appendChild(csrfInput);
                    
                    const supplierIdInput = document.createElement('input');
                    supplierIdInput.type = 'hidden';
                    supplierIdInput.name = 'supplier_id';
                    supplierIdInput.value = '<?php echo $supplier_code; ?>';
                    form.appendChild(supplierIdInput);
                    
                    const deleteOptionInput = document.createElement('input');
                    deleteOptionInput.type = 'hidden';
                    deleteOptionInput.name = 'delete_option';
                    deleteOptionInput.value = 'force_delete';
                    form.appendChild(deleteOptionInput);
                    
                    document.body.appendChild(form);
                    
                    // Show loading
                    Swal.fire({
                        title: 'Deleting...',
                        html: 'Please wait while we remove the supplier and all related records.',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                            form.submit();
                        }
                    });
                } else {
                    // User cancelled
                    window.location.href = 'supplier-list.php';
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

            .custom-btn-danger, .custom-btn-secondary {
                font-family: 'Inter', sans-serif;
                padding: 12px 24px;
                font-size: 14px;
                font-weight: 600;
                border-radius: 10px;
                border: none;
                cursor: pointer;
                transition: all 0.2s;
                margin: 0 5px;
            }

            .custom-btn-danger {
                background: #dc2626;
                color: white;
            }

            .custom-btn-danger:hover {
                background: #b91c1c;
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
            }

            .custom-btn-secondary {
                background: #6c757d;
                color: white;
            }

            .custom-btn-secondary:hover {
                background: #5a6268;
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