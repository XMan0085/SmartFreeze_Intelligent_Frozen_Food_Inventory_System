<?php
session_start();
include('connection.php');

// Database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    displayError('System temporarily unavailable. Please try again later.', 'product-add.php');
}

// Validate POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    displayError('Invalid request method.', 'product-add.php');
}

// CSRF Protection
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please refresh the page and try again.', 'product-add.php');
}

// Validate required fields
$required_fields = ['id', 'name_product', 'amount', 'price'];
foreach ($required_fields as $field) {
    if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
        $field_label = ucwords(str_replace('_', ' ', $field));
        displayError("$field_label is required.", 'product-add.php');
    }
}

// Sanitize and validate inputs
$id = trim($_POST['id']);
$name_product = trim($_POST['name_product']);
$amount = trim($_POST['amount']);
$price = trim($_POST['price']);

// Validate Product Code format
if (!preg_match('/^PRO\d{3}$/', $id)) {
    displayError('Invalid product code format. Must be PRO followed by 3 digits (e.g., PRO001).', 'product-add.php');
}

// Validate Product Name
if (!preg_match('/^[a-zA-Z0-9\s\-\'\.&()]{2,100}$/', $name_product)) {
    displayError('Invalid product name. Use 2-100 characters (letters, numbers, spaces, basic punctuation).', 'product-add.php');
}

// Validate Quantity
if (!is_numeric($amount) || floatval($amount) < 0) {
    displayError('Quantity must be 0 or greater.', 'product-add.php');
}

$quantity = floatval($amount);

if ($quantity > 99999) {
    displayError('Quantity cannot exceed 99,999.', 'product-add.php');
}

// Validate Price
if (!is_numeric($price) || floatval($price) <= 0) {
    displayError('Price must be greater than 0.', 'product-add.php');
}

$price_value = floatval($price);

if ($price_value > 999999.99) {
    displayError('Price cannot exceed RM 999,999.99.', 'product-add.php');
}

// Check if created_at column exists
$check_created = mysqli_query($condb, "SHOW COLUMNS FROM product LIKE 'created_at'");
$has_created_at = mysqli_num_rows($check_created) > 0;

// Begin transaction
mysqli_begin_transaction($condb);

try {
    // Check for duplicate product code
    $check_code_sql = "SELECT product_code FROM product WHERE product_code = ?";
    $check_stmt = mysqli_prepare($condb, $check_code_sql);
    mysqli_stmt_bind_param($check_stmt, "s", $id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    
    if (mysqli_stmt_num_rows($check_stmt) > 0) {
        mysqli_stmt_close($check_stmt);
        throw new Exception("DUPLICATE_CODE:Product code '$id' already exists. Please use a different code.");
    }
    mysqli_stmt_close($check_stmt);

    // Check for duplicate product name
    $check_name_sql = "SELECT product_name FROM product WHERE LOWER(TRIM(product_name)) = LOWER(?)";
    $check_name_stmt = mysqli_prepare($condb, $check_name_sql);
    mysqli_stmt_bind_param($check_name_stmt, "s", $name_product);
    mysqli_stmt_execute($check_name_stmt);
    mysqli_stmt_store_result($check_name_stmt);
    
    if (mysqli_stmt_num_rows($check_name_stmt) > 0) {
        mysqli_stmt_close($check_name_stmt);
        throw new Exception("DUPLICATE_NAME:A product with the name '$name_product' already exists.");
    }
    mysqli_stmt_close($check_name_stmt);

    // Build INSERT query based on available columns
    if ($has_created_at) {
        $insert_sql = "INSERT INTO product (product_code, product_name, quantity, price, created_at) VALUES (?, ?, ?, ?, NOW())";
    } else {
        $insert_sql = "INSERT INTO product (product_code, product_name, quantity, price) VALUES (?, ?, ?, ?)";
    }
    
    $insert_stmt = mysqli_prepare($condb, $insert_sql);
    
    if (!$insert_stmt) {
        throw new Exception("Failed to prepare insert statement: " . mysqli_error($condb));
    }
    
    mysqli_stmt_bind_param($insert_stmt, "ssdd", $id, $name_product, $quantity, $price_value);
    
    if (!mysqli_stmt_execute($insert_stmt)) {
        $error = mysqli_stmt_error($insert_stmt);
        mysqli_stmt_close($insert_stmt);
        throw new Exception("Failed to add product: " . $error);
    }
    
    mysqli_stmt_close($insert_stmt);
    
    // Commit transaction
    mysqli_commit($condb);
    
    // Regenerate CSRF token
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
    
    // Log success
    $user = $_SESSION['username'] ?? 'Public User';
    error_log("Product added: Code=$id, Name=$name_product, Qty=$quantity, Price=$price_value, User=$user");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess($id, $name_product, $quantity, $price_value);
    
} catch (Exception $e) {
    mysqli_rollback($condb);
    
    $user = $_SESSION['username'] ?? 'Public User';
    error_log("Product add failed: " . $e->getMessage() . " | User: $user");
    
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'DUPLICATE_CODE:') === 0) {
        $error_msg = str_replace('DUPLICATE_CODE:', '', $error_message);
    } elseif (strpos($error_message, 'DUPLICATE_NAME:') === 0) {
        $error_msg = str_replace('DUPLICATE_NAME:', '', $error_message);
    } elseif (strpos($error_message, 'Duplicate entry') !== false) {
        $error_msg = "This product information conflicts with existing data. Please check your input.";
    } else {
        $error_msg = "Failed to add product due to a system error. Please try again.";
    }
    
    mysqli_close($condb);
    displayError($error_msg, 'product-add.php');
}

// ==================== MODERN & CLEAN MESSAGE FUNCTIONS ====================

function displaySuccess($product_code, $product_name, $quantity, $price) {
    $total_value = $quantity * $price;
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Success</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Product Added',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <!-- Product Header -->
                        <div style="padding: 24px; background: #f8fafc; border-radius: 12px; margin-bottom: 24px;">
                            <div style="font-size: 18px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($product_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: inline-block; background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                <?php echo htmlspecialchars($product_code, ENT_QUOTES); ?>
                            </div>
                        </div>

                        <!-- Details Grid -->
                        <div style="display: grid; gap: 16px; margin-bottom: 24px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <span style="color: #64748b; font-size: 14px;">Initial Stock</span>
                                <span style="color: #0f172a; font-size: 16px; font-weight: 600;"><?php echo number_format($quantity); ?> units</span>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <span style="color: #64748b; font-size: 14px;">Price</span>
                                <span style="color: #0f172a; font-size: 16px; font-weight: 600;">RM <?php echo number_format($price, 2); ?></span>
                            </div>

                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 16px; background: #f0fdf4; border: 1px solid #86efac; border-radius: 10px;">
                                <span style="color: #15803d; font-size: 14px; font-weight: 500;">Total Value</span>
                                <span style="color: #15803d; font-size: 18px; font-weight: 700;">RM <?php echo number_format($total_value, 2); ?></span>
                            </div>
                        </div>
                    </div>
                `,
                width: '550px',
                showDenyButton: true,
                confirmButtonText: 'View Products',
                denyButtonText: 'Add Another',
                confirmButtonColor: '#4f46e5',
                denyButtonColor: '#64748b',
                buttonsStyling: false,
                customClass: {
                    confirmButton: 'custom-confirm-btn',
                    denyButton: 'custom-deny-btn',
                    popup: 'custom-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'product-list.php';
                } else if (result.isDenied) {
                    window.location.href = 'product-add.php';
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

            .custom-confirm-btn,
            .custom-deny-btn {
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

            .custom-confirm-btn {
                background: #4f46e5;
                color: white;
            }

            .custom-confirm-btn:hover {
                background: #4338ca;
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
            }

            .custom-deny-btn {
                background: #f1f5f9;
                color: #475569;
            }

            .custom-deny-btn:hover {
                background: #e2e8f0;
                transform: translateY(-1px);
            }

            .swal2-title {
                font-family: 'Inter', sans-serif;
                font-size: 24px;
                font-weight: 600;
                color: #0f172a;
            }

            .swal2-icon.swal2-success {
                border-color: #22c55e;
            }

            .swal2-icon.swal2-success [class^='swal2-success-line'] {
                background-color: #22c55e;
            }

            .swal2-icon.swal2-success .swal2-success-ring {
                border-color: rgba(34, 197, 94, 0.3);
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
                title: 'Unable to Add Product',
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
                    confirmButton: 'custom-error-btn',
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

            .custom-error-btn {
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

            .custom-error-btn:hover {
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

            .swal2-icon.swal2-error {
                border-color: #ef4444;
            }

            .swal2-icon.swal2-error [class^='swal2-x-mark-line'] {
                background-color: #ef4444;
            }
        </style>
    </body>
    </html>
    <?php
    exit;
}
?>