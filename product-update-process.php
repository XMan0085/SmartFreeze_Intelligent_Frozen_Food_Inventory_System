<?php
session_start();
include('connection.php');

// Function to validate and sanitize input
function validate_input($input, $type = 'string', $max_length = null, $min_value = null, $max_value = null) {
    $input = trim($input);
    
    switch ($type) {
        case 'string':
            if (empty($input)) return false;
            if ($max_length && strlen($input) > $max_length) return false;
            return $input;
            
        case 'number':
            if (!is_numeric($input)) return false;
            $value = (float)$input;
            if ($min_value !== null && $value < $min_value) return false;
            if ($max_value !== null && $value > $max_value) return false;
            return $value;
            
        case 'integer':
            if (!is_numeric($input) || $input != (int)$input) return false;
            $value = (int)$input;
            if ($min_value !== null && $value < $min_value) return false;
            if ($max_value !== null && $value > $max_value) return false;
            return $value;
            
        default:
            return false;
    }
}

// Function to validate product code format
function validate_product_code($code) {
    return preg_match('/^PRO\d{3}$/', $code);
}

// Function to check if product exists
function product_exists($condb, $product_code) {
    $stmt = mysqli_prepare($condb, "SELECT product_code FROM product WHERE product_code = ? LIMIT 1");
    if (!$stmt) return false;
    
    mysqli_stmt_bind_param($stmt, "s", $product_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);
    
    return $exists;
}

// Function to check if product name exists (excluding current product)
function product_name_exists_excluding($condb, $product_name, $exclude_code) {
    $stmt = mysqli_prepare($condb, "SELECT product_name FROM product WHERE LOWER(TRIM(product_name)) = LOWER(?) AND product_code != ? LIMIT 1");
    if (!$stmt) return false;
    
    mysqli_stmt_bind_param($stmt, "ss", $product_name, $exclude_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $exists = mysqli_num_rows($result) > 0;
    mysqli_stmt_close($stmt);
    
    return $exists;
}

// Function to get current product data
function get_product_data($condb, $product_code) {
    $stmt = mysqli_prepare($condb, "SELECT product_code, product_name, quantity, price FROM product WHERE product_code = ? LIMIT 1");
    if (!$stmt) return false;
    
    mysqli_stmt_bind_param($stmt, "s", $product_code);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    return $data;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    displayError('Invalid request method. Please use the form to submit data.', 'product-list.php');
}

// Check if form data exists
if (empty($_POST)) {
    displayError('No data received. Please fill out the form completely.', 'product-list.php');
}

// Check database connection
if (!isset($condb) || !$condb) {
    displayError('Database connection failed. Please try again later.', 'product-list.php');
}

// Initialize variables
$errors = [];
$form_data = $_POST;

try {
    // Validate old_id (original product code)
    $old_id = '';
    if (isset($_POST['old_id']) && !empty($_POST['old_id'])) {
        $old_id = trim($_POST['old_id']);
    } elseif (isset($_GET['old_id']) && !empty($_GET['old_id'])) {
        $old_id = trim($_GET['old_id']);
    } else {
        throw new Exception("Original product code is required");
    }

    if (!validate_product_code($old_id)) {
        throw new Exception("Invalid original product code format");
    }

    // Check if product exists
    if (!product_exists($condb, $old_id)) {
        throw new Exception("NOTFOUND:Product not found or already deleted");
    }

    // Get current product data for comparison
    $current_data = get_product_data($condb, $old_id);
    if (!$current_data) {
        throw new Exception("Failed to retrieve current product data");
    }

    // Validate Product Name
    if (empty($_POST['name_product'])) {
        $errors['name_product'] = 'Product Name is required.';
    } else {
        $product_name = validate_input($_POST['name_product'], 'string', 100);
        if (!$product_name) {
            $errors['name_product'] = 'Product Name is invalid or too long (max 100 characters).';
        } elseif (strlen($product_name) < 2) {
            $errors['name_product'] = 'Product Name must be at least 2 characters long.';
        } elseif (!preg_match('/^[a-zA-Z0-9\s\-_.,()]+$/', $product_name)) {
            $errors['name_product'] = 'Product Name contains invalid characters.';
        } elseif (product_name_exists_excluding($condb, $product_name, $old_id)) {
            $errors['name_product'] = 'A product with this name already exists.';
        }
    }

    // Validate Price
    if (!isset($_POST['price']) || $_POST['price'] === '') {
        $errors['price'] = 'Price is required.';
    } else {
        $price = validate_input($_POST['price'], 'number', null, 0.01, 999999.99);
        if ($price === false) {
            $errors['price'] = 'Price must be a valid number between 0.01 and 999,999.99.';
        }
        $price = round($price, 2);
    }

    // If there are validation errors
    if (!empty($errors)) {
        $error_list = implode(', ', $errors);
        displayError($error_list, 'product-update-form.php?id=' . urlencode($old_id));
    }

    // Check if any changes were made
    $changes_made = false;
    $changes = [];
    
    if ($current_data['product_name'] !== $product_name) {
        $changes_made = true;
        $changes[] = [
            'field' => 'Product Name',
            'old' => $current_data['product_name'],
            'new' => $product_name
        ];
    }
    
    if (abs((float)$current_data['price'] - $price) > 0.001) {
        $changes_made = true;
        $changes[] = [
            'field' => 'Price',
            'old' => 'RM ' . number_format($current_data['price'], 2),
            'new' => 'RM ' . number_format($price, 2)
        ];
    }

    if (!$changes_made) {
        displayInfo('No changes were made to the product.', 'product-list.php');
    }

    // Begin database transaction
    mysqli_begin_transaction($condb);

    // Prepare update statement
    $stmt = mysqli_prepare($condb, "UPDATE product SET product_name = ?, price = ? WHERE product_code = ?");
    
    if (!$stmt) {
        throw new Exception("Failed to prepare update statement: " . mysqli_error($condb));
    }

    mysqli_stmt_bind_param($stmt, "sds", $product_name, $price, $old_id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Failed to update product: " . mysqli_stmt_error($stmt));
    }

    $affected_rows = mysqli_stmt_affected_rows($stmt);
    if ($affected_rows === 0) {
        throw new Exception("NOTFOUND:No changes were made or product not found");
    }

    // Commit transaction
    mysqli_commit($condb);
    mysqli_stmt_close($stmt);

    // Log the update
    $user = $_SESSION['username'] ?? 'Public User';
    error_log("Product updated - Code: {$old_id}, Name: {$product_name}, Price: {$price}, User: {$user}");
    
    mysqli_close($condb);
    
    // Display success message
    displaySuccess($old_id, $product_name, $current_data['quantity'], $price, $changes);

} catch (Exception $e) {
    // Rollback transaction on error
    if (isset($condb)) {
        mysqli_rollback($condb);
    }
    
    if (isset($stmt) && $stmt) {
        mysqli_stmt_close($stmt);
    }
    
    // Log error
    $user = $_SESSION['username'] ?? 'Public User';
    error_log("Product update error: " . $e->getMessage() . " | User: {$user}");
    
    $error_message = $e->getMessage();
    
    if (strpos($error_message, 'NOTFOUND:') === 0) {
        $error_msg = "Product not found. It may have been deleted by another user.";
        $redirect = 'product-list.php';
    } elseif (strpos($error_message, 'Duplicate entry') !== false) {
        if (strpos($error_message, 'product_name') !== false) {
            $error_msg = "A product with this name already exists. Please choose a different name.";
        } else {
            $error_msg = "Duplicate entry detected. Please check your input and try again.";
        }
        $redirect = 'product-update-form.php?id=' . urlencode($old_id);
    } elseif (strpos($error_message, 'connection') !== false) {
        $error_msg = "Database connection error. Please try again later.";
        $redirect = 'product-list.php';
    } elseif (strpos($error_message, 'Invalid') !== false || strpos($error_message, 'required') !== false) {
        $error_msg = $error_message;
        $redirect = 'product-update-form.php?id=' . urlencode($old_id);
    } else {
        $error_msg = "Update failed due to a system error. Please try again.";
        $redirect = !empty($old_id) ? 'product-update-form.php?id=' . urlencode($old_id) : 'product-list.php';
    }
    
    if (isset($condb) && $condb) {
        mysqli_close($condb);
    }
    
    displayError($error_msg, $redirect);
}

// ==================== MODERN MESSAGE FUNCTIONS ====================

function displaySuccess($product_code, $product_name, $quantity, $price, $changes) {
    $changes_html = '';
    foreach ($changes as $change) {
        $changes_html .= "
        <div style='background: #f8f9fa; padding: 12px 15px; border-radius: 8px; margin-bottom: 8px;'>
            <div style='display: flex; justify-content: space-between; align-items: center;'>
                <span style='color: #64748b; font-size: 13px; font-weight: 600;'>{$change['field']}</span>
            </div>
            <div style='display: flex; align-items: center; gap: 10px; margin-top: 5px; font-size: 14px;'>
                <span style='color: #94a3b8;'>{$change['old']}</span>
                <span style='color: #cbd5e1;'>→</span>
                <span style='color: #22c55e; font-weight: 600;'>{$change['new']}</span>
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
        <title>Product Updated</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Product Updated',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <div style="padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #1e293b; margin-bottom: 8px;">
                                <?php echo htmlspecialchars($product_name, ENT_QUOTES); ?>
                            </div>
                            <div style="display: inline-block; background: #e0e7ff; color: #4f46e5; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                <?php echo htmlspecialchars($product_code, ENT_QUOTES); ?>
                            </div>
                        </div>

                        <div style="margin-bottom: 15px;">
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Changes Made</div>
                            <?php echo $changes_html; ?>
                        </div>

                        <div style="background: #ecfdf5; padding: 12px; border-radius: 8px; text-align: center; border: 1px solid #a7f3d0;">
                            <div style="color: #22c55e; font-size: 24px; font-weight: 700;"><?php echo $changes_count; ?></div>
                            <div style="color: #16a34a; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">Field<?php echo $changes_count > 1 ? 's' : ''; ?> Updated</div>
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
        <title>Update Failed</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Update Failed',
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
        <title>No Changes</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'info',
                title: 'No Changes',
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
                confirmButtonText: 'Back to Products',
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