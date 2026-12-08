<?php
session_start();
include('connection.php');

// Deletion is a state-changing POST operation.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    displayError('Invalid request method.', 'product-list.php');
}

if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    displayError('Security token mismatch. Please refresh the page and try again.', 'product-list.php');
}

// Check database connection
if (!isset($condb) || !$condb) {
    displayError('Database connection failed. Please try again later.', 'product-list.php');
}

// Validate POST parameter
if (!isset($_POST['id']) || empty(trim($_POST['id']))) {
    displayError('No product selected for deletion.', 'product-list.php');
}

$product_code = trim($_POST['id']);

try {
    // Check if product exists
    $check_query = "SELECT product_code, product_name, quantity, price FROM product WHERE product_code = ?";
    $check_stmt = mysqli_prepare($condb, $check_query);
    
    if (!$check_stmt) {
        throw new Exception("Failed to prepare check query: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($check_stmt, "s", $product_code);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    $product_data = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);
    
    if (!$product_data) {
        displayInfo('Product not found or already deleted.', 'product-list.php');
    }
    
    $product_name = $product_data['product_name'];
    $product_qty = $product_data['quantity'];
    $product_price = $product_data['price'];
    
    // Check what tables exist and look for dependencies
    $dependencies = [];
    
    // Get list of all tables
    $tables_result = mysqli_query($condb, "SHOW TABLES");
    $existing_tables = [];
    while ($row = mysqli_fetch_array($tables_result)) {
        $existing_tables[] = $row[0];
    }
    
    // Check common dependency tables if they exist
    if (in_array('production', $existing_tables)) {
        $prod_check = mysqli_prepare($condb, "SELECT COUNT(*) as count FROM production WHERE product_code = ?");
        if ($prod_check) {
            mysqli_stmt_bind_param($prod_check, "s", $product_code);
            mysqli_stmt_execute($prod_check);
            $result = mysqli_stmt_get_result($prod_check);
            $row = mysqli_fetch_assoc($result);
            if ($row['count'] > 0) {
                $dependencies[] = [
                    'name' => 'Production Records',
                    'count' => $row['count'],
                    'icon' => '🏭'
                ];
            }
            mysqli_stmt_close($prod_check);
        }
    }
    
    if (in_array('sales', $existing_tables)) {
        $sales_check = mysqli_prepare($condb, "SELECT COUNT(*) as count FROM sales WHERE product_code = ?");
        if ($sales_check) {
            mysqli_stmt_bind_param($sales_check, "s", $product_code);
            mysqli_stmt_execute($sales_check);
            $result = mysqli_stmt_get_result($sales_check);
            $row = mysqli_fetch_assoc($result);
            if ($row['count'] > 0) {
                $dependencies[] = [
                    'name' => 'Sales Records',
                    'count' => $row['count'],
                    'icon' => '💰'
                ];
            }
            mysqli_stmt_close($sales_check);
        }
    }
    
    if (in_array('product_raw', $existing_tables)) {
        $raw_check = mysqli_prepare($condb, "SELECT COUNT(*) as count FROM product_raw WHERE product_code = ?");
        if ($raw_check) {
            mysqli_stmt_bind_param($raw_check, "s", $product_code);
            mysqli_stmt_execute($raw_check);
            $result = mysqli_stmt_get_result($raw_check);
            $row = mysqli_fetch_assoc($result);
            if ($row['count'] > 0) {
                $dependencies[] = [
                    'name' => 'Raw Material Links',
                    'count' => $row['count'],
                    'icon' => '📦'
                ];
            }
            mysqli_stmt_close($raw_check);
        }
    }
    
    if (in_array('production_log', $existing_tables)) {
        $log_check = mysqli_prepare($condb, "SELECT COUNT(*) as count FROM production_log WHERE product_code = ?");
        if ($log_check) {
            mysqli_stmt_bind_param($log_check, "s", $product_code);
            mysqli_stmt_execute($log_check);
            $result = mysqli_stmt_get_result($log_check);
            $row = mysqli_fetch_assoc($result);
            if ($row['count'] > 0) {
                $dependencies[] = [
                    'name' => 'Production Logs',
                    'count' => $row['count'],
                    'icon' => '📝'
                ];
            }
            mysqli_stmt_close($log_check);
        }
    }
    
    // If dependencies exist, show detailed error
    if (!empty($dependencies)) {
        displayDependencyError($product_name, $product_code, $dependencies);
    }
    
    // Begin transaction
    mysqli_begin_transaction($condb);
    
    // Delete the product
    $delete_stmt = mysqli_prepare($condb, "DELETE FROM product WHERE product_code = ?");
    
    if (!$delete_stmt) {
        throw new Exception("Failed to prepare delete statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($delete_stmt, "s", $product_code);
    
    if (!mysqli_stmt_execute($delete_stmt)) {
        throw new Exception("Failed to execute delete: " . mysqli_stmt_error($delete_stmt));
    }
    
    $affected_rows = mysqli_stmt_affected_rows($delete_stmt);
    mysqli_stmt_close($delete_stmt);
    
    if ($affected_rows === 0) {
        mysqli_rollback($condb);
        displayError('Product could not be deleted. It may have been removed by another user.', 'product-list.php');
    }
    
    // Commit the transaction
    mysqli_commit($condb);
    
    // Log the deletion
    $user = $_SESSION['username'] ?? 'Public User';
    error_log("Product deleted - Code: {$product_code}, Name: {$product_name}, User: {$user}");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess($product_code, $product_name, $product_qty, $product_price);

} catch (Exception $e) {
    // Rollback on error
    if (isset($condb)) {
        mysqli_rollback($condb);
    }
    
    error_log("Delete error for {$product_code}: " . $e->getMessage());
    
    $error_msg = $e->getMessage();
    
    // Check for foreign key constraint errors
    if (stripos($error_msg, 'foreign key') !== false || 
        stripos($error_msg, 'constraint') !== false ||
        stripos($error_msg, '1451') !== false ||
        stripos($error_msg, '1452') !== false) {
        
        displayError('Cannot delete this product - it is linked to other records. Please remove those associations first.', 'product-list.php');
    }
    
    if (isset($condb) && $condb) {
        mysqli_close($condb);
    }
    
    displayError('Delete failed due to a system error. Please try again.', 'product-list.php');
}

// ==================== MODERN & CLEAN MESSAGE FUNCTIONS ====================

function displaySuccess($product_code, $product_name, $quantity, $price) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Product Deleted</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Product Deleted',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Product Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($product_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: inline-block; background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                <?php echo htmlspecialchars($product_code, ENT_QUOTES); ?>
                            </div>
                        </div>

                        <!-- Deleted Info -->
                        <div style="display: grid; gap: 12px; margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <span style="color: #64748b; font-size: 13px;">Stock Removed</span>
                                <span style="color: #0f172a; font-size: 14px; font-weight: 600;"><?php echo number_format($quantity); ?> units</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px;">
                                <span style="color: #64748b; font-size: 13px;">Unit Price</span>
                                <span style="color: #0f172a; font-size: 14px; font-weight: 600;">RM <?php echo number_format($price, 2); ?></span>
                            </div>
                        </div>

                        <!-- Confirmation Message -->
                        <div style="padding: 16px; background: #dcfce7; border-left: 3px solid #22c55e; border-radius: 8px;">
                            <p style="color: #15803d; font-size: 14px; margin: 0; line-height: 1.5;">
                                This product has been permanently removed from your inventory.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to Products',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = 'product-list.php';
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

function displayDependencyError($product_name, $product_code, $dependencies) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Cannot Delete Product</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'warning',
                title: 'Cannot Delete Product',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Product Info -->
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($product_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: inline-block; background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                <?php echo htmlspecialchars($product_code, ENT_QUOTES); ?>
                            </div>
                        </div>

                        <!-- Warning Message -->
                        <div style="padding: 16px; background: #fef3c7; border-left: 3px solid #f59e0b; border-radius: 8px; margin-bottom: 20px;">
                            <p style="color: #92400e; font-size: 14px; margin: 0; line-height: 1.5; font-weight: 500;">
                                This product cannot be deleted because it has associated records:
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
                                Please remove or reassign these records before deleting this product.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                confirmButtonText: 'Back to Products',
                confirmButtonColor: '#4f46e5',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-btn',
                    popup: 'custom-popup'
                }
            }).then(() => {
                window.location.href = 'product-list.php';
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
        <title>Error</title>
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
                title: 'Information',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <div style="padding: 20px; background: #eff6ff; border-left: 3px solid #3b82f6; border-radius: 8px;">
                            <p style="color: #1e40af; font-size: 15px; line-height: 1.6; margin: 0;">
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