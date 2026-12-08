<?php
// ==================================================
// secure-supply-process.php
// Form submission handler for adding supply records with multiple materials
// ==================================================

session_start();
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    error_log("Database connection failed: " . mysqli_connect_error());
    displayError('System temporarily unavailable. Please try again later.', 'supply-form.php');
}

if (mysqli_connect_errno()) {
    error_log("Database connection error: " . mysqli_connect_error());
    displayError('Database connection error. Please try again later.', 'supply-form.php');
}

// Validate that this is a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method for supply process: " . $_SERVER['REQUEST_METHOD']);
    displayError('Invalid request method.', 'supply-form.php');
}

// CSRF Protection with timing-safe comparison
if (empty($_POST['csrf_token']) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF token mismatch in supply process. IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    displayError('Security token mismatch. Please try again.', 'supply-form.php');
}

// Validate POST data exists
if (empty($_POST)) {
    displayError('Please submit the form first.', 'supply-form.php');
}

// Validate required fields
if (empty($_POST['supplier_code'])) {
    displayError('Supplier code is required.', 'supply-form.php');
}

if (empty($_POST['materials']) || !is_array($_POST['materials'])) {
    displayError('Please add at least one raw material.', 'supply-form.php');
}

// Enhanced Input Validation and Sanitization
$supplier_code = trim($_POST['supplier_code']);

// Validate Supplier Code format (more flexible to match various formats)
if (!preg_match('/^[A-Z0-9\-_]{3,20}$/i', $supplier_code)) {
    displayError('Invalid supplier code format.', 'supply-form.php');
}

// Validate materials array
$materials = [];
$material_count = 0;
$seen_codes = [];

foreach ($_POST['materials'] as $index => $material) {
    $raw_code = trim($material['raw_code'] ?? '');
    $quantity = trim($material['quantity'] ?? '');
    
    // Skip empty entries
    if (empty($raw_code) || empty($quantity)) {
        continue;
    }
    
    // Validate Raw Material Code format (more flexible)
    if (!preg_match('/^[A-Z0-9\-_]{3,20}$/i', $raw_code)) {
        displayError('Invalid raw material code format at item ' . ($index + 1) . '.', 'supply-form.php');
    }
    
    // Check for duplicate materials in submission
    if (in_array($raw_code, $seen_codes)) {
        displayError('Duplicate material detected: ' . htmlspecialchars($raw_code) . '. Each material can only be added once.', 'supply-form.php');
    }
    $seen_codes[] = $raw_code;
    
    // Enhanced Quantity Validation
    if (!is_numeric($quantity)) {
        displayError('Quantity must be a valid number at item ' . ($index + 1) . '.', 'supply-form.php');
    }
    
    $quantity = floatval($quantity);
    
    if ($quantity <= 0) {
        displayError('Quantity must be greater than 0 at item ' . ($index + 1) . '.', 'supply-form.php');
    }
    
    if ($quantity > 999999) {
        displayError('Quantity cannot exceed 999,999 at item ' . ($index + 1) . '.', 'supply-form.php');
    }
    
    $materials[] = [
        'raw_code' => $raw_code,
        'quantity' => $quantity
    ];
    $material_count++;
}

// Ensure at least one material is provided
if ($material_count === 0) {
    displayError('Please add at least one raw material with a valid quantity.', 'supply-form.php');
}

// Get current datetime
$datetime = date('Y-m-d H:i:s');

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
        throw new Exception("SUPPLIER_NOT_FOUND:Supplier not found: $supplier_code");
    }
    
    $supplier_data = mysqli_fetch_assoc($supplier_result);
    mysqli_stmt_close($supplier_stmt);

    $supplier_name = htmlspecialchars($supplier_data['name'], ENT_QUOTES, 'UTF-8');
    $success_details = [];
    
    // Process each material
    foreach ($materials as $material_info) {
        $raw_code = $material_info['raw_code'];
        $quantity = $material_info['quantity'];
        
        // Check if raw material exists using prepared statement
        $raw_check_sql = "SELECT raw_code, name_raw, unit FROM raw_material WHERE raw_code = ? LIMIT 1";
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
            throw new Exception("MATERIAL_NOT_FOUND:Raw material not found: $raw_code");
        }
        
        $raw_data = mysqli_fetch_assoc($raw_result);
        mysqli_stmt_close($raw_stmt);

        // Calculate current stock balance (same as stock-status.php)
        $stock_calc_sql = "
        SELECT
            COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = r.raw_code), 0) AS total_supplied,
            COALESCE((
                SELECT SUM(pr.quantity_needed * prod.quantity_produced)
                FROM product_raw pr
                JOIN production prod ON prod.product_code = pr.product_code
                WHERE pr.raw_code = r.raw_code
            ), 0) AS total_used
        FROM raw_material r
        WHERE r.raw_code = ?
        ";
        
        $stock_calc_stmt = mysqli_prepare($condb, $stock_calc_sql);
        if (!$stock_calc_stmt) {
            throw new Exception("Failed to prepare stock calculation: " . mysqli_error($condb));
        }
        
        mysqli_stmt_bind_param($stock_calc_stmt, "s", $raw_code);
        
        if (!mysqli_stmt_execute($stock_calc_stmt)) {
            mysqli_stmt_close($stock_calc_stmt);
            throw new Exception("Failed to calculate stock: " . mysqli_error($condb));
        }
        
        $stock_calc_result = mysqli_stmt_get_result($stock_calc_stmt);
        $stock_data = mysqli_fetch_assoc($stock_calc_result);
        mysqli_stmt_close($stock_calc_stmt);
        
        $previous_stock = ($stock_data['total_supplied'] ?? 0) - ($stock_data['total_used'] ?? 0);
        $new_stock = $previous_stock + $quantity;

        // Insert new supply record using prepared statement
        $insert_supply_sql = "INSERT INTO supplier_raw (supplier_code, raw_code, quantity, date_supplied) VALUES (?, ?, ?, ?)";
        $insert_supply_stmt = mysqli_prepare($condb, $insert_supply_sql);
        
        if (!$insert_supply_stmt) {
            throw new Exception("Failed to prepare supply insert statement: " . mysqli_error($condb));
        }
        
        mysqli_stmt_bind_param($insert_supply_stmt, "ssds", $supplier_code, $raw_code, $quantity, $datetime);
        
        if (!mysqli_stmt_execute($insert_supply_stmt)) {
            $error = mysqli_stmt_error($insert_supply_stmt);
            mysqli_stmt_close($insert_supply_stmt);
            throw new Exception("Failed to insert supply record: " . $error);
        }
        
        mysqli_stmt_close($insert_supply_stmt);
        
        // NO STOCK FIELD UPDATE - Stock is calculated dynamically
        
        // Add to success message
        $material_name = htmlspecialchars($raw_data['name_raw'], ENT_QUOTES, 'UTF-8');
        $unit = htmlspecialchars($raw_data['unit'] ?? 'units', ENT_QUOTES, 'UTF-8');
        
        $success_details[] = [
            'name' => $material_name,
            'code' => $raw_code,
            'quantity' => $quantity,
            'unit' => $unit,
            'previous_stock' => $previous_stock,
            'new_stock' => $new_stock
        ];
    }

    // Commit the transaction
    if (!mysqli_commit($condb)) {
        throw new Exception("Failed to commit transaction: " . mysqli_error($condb));
    }
    
    // Regenerate CSRF token after successful operation
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
    }
    
    // Log successful operation for audit trail
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supply records created successfully: Supplier=$supplier_code, Materials=$material_count, User=$username, IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    
    mysqli_close($condb);
    
    // Display modern success message
    displaySuccess($supplier_name, $supplier_code, $datetime, $success_details, $material_count);

} catch (Exception $e) {
    // Rollback the transaction on error
    mysqli_rollback($condb);
    
    // Log the detailed error for debugging
    $username = $_SESSION['username'] ?? 'Public User';
    error_log("Supply process failed: " . $e->getMessage() . " | Supplier: $supplier_code, Materials: $material_count, User: $username, IP=" . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'));
    
    // Determine user-friendly error message
    $error_msg = "An error occurred while processing the supply record.";
    
    if (strpos($e->getMessage(), 'SUPPLIER_NOT_FOUND') !== false) {
        $error_msg = "The selected supplier no longer exists. Please refresh the page and try again.";
    } elseif (strpos($e->getMessage(), 'MATERIAL_NOT_FOUND') !== false) {
        $error_msg = "One of the selected raw materials no longer exists. Please refresh the page and try again.";
    } elseif (strpos($e->getMessage(), 'Duplicate entry') !== false) {
        $error_msg = "This supply record conflicts with existing data. Please check and try again.";
    } else {
        $error_msg = "Supply processing failed. Please try again or contact support.";
    }
    
    mysqli_close($condb);
    
    displayError($error_msg, 'supply-form.php');
}

// ==================== MODERN MESSAGE FUNCTIONS ====================

function displaySuccess($supplier_name, $supplier_code, $datetime, $success_details, $material_count) {
    // Build materials HTML
    $materials_html = '';
    foreach ($success_details as $detail) {
        $formatted_qty = number_format($detail['quantity'], 2);
        $formatted_prev = number_format($detail['previous_stock'], 2);
        $formatted_new = number_format($detail['new_stock'], 2);
        
        $stock_color = $detail['new_stock'] > 20 ? '#27ae60' : ($detail['new_stock'] > 0 ? '#f39c12' : '#e74c3c');
        
        $materials_html .= "
        <div style='background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 10px; text-align: left;'>
            <div style='display: flex; justify-content: space-between; align-items: start; margin-bottom: 8px;'>
                <div>
                    <strong style='color: #2c3e50; font-size: 15px;'>{$detail['name']}</strong>
                    <div style='color: #7f8c8d; font-size: 12px; margin-top: 2px;'>{$detail['code']}</div>
                </div>
                <div style='text-align: right;'>
                    <div style='color: #3498db; font-weight: 600; font-size: 16px;'>+{$formatted_qty} {$detail['unit']}</div>
                </div>
            </div>
            <div style='display: flex; align-items: center; gap: 10px; font-size: 13px; color: #7f8c8d;'>
                <span>Stock Balance:</span>
                <span style='color: #95a5a6;'>{$formatted_prev}</span>
                <span style='color: #bdc3c7;'>→</span>
                <span style='color: {$stock_color}; font-weight: 600;'>{$formatted_new} {$detail['unit']}</span>
            </div>
        </div>";
    }
    
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Success</title>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .swal2-popup {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            }
        </style>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: '<span style="color: #27ae60;">Supply Added Successfully!</span>',
                html: `
                    <div style="text-align: left; padding: 10px;">
                        <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; border-radius: 10px; margin-bottom: 20px;">
                            <div style="font-size: 18px; font-weight: 600; margin-bottom: 5px;"><?php echo $supplier_name; ?></div>
                            <div style="font-size: 13px; opacity: 0.9;"><?php echo $supplier_code; ?> • <?php echo date('M d, Y • h:i A', strtotime($datetime)); ?></div>
                        </div>
                        
                        <div style="margin-bottom: 15px;">
                            <div style="color: #7f8c8d; font-size: 12px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 10px; font-weight: 600;">Materials Added</div>
                            <?php echo $materials_html; ?>
                        </div>
                        
                        <div style="background: #e8f8f5; padding: 12px; border-radius: 8px; text-align: center; margin-top: 15px;">
                            <div style="color: #27ae60; font-size: 24px; font-weight: 700;"><?php echo $material_count; ?></div>
                            <div style="color: #16a085; font-size: 12px; text-transform: uppercase; letter-spacing: 1px;">Total Materials</div>
                        </div>
                    </div>
                `,
                width: '600px',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-list"></i> View Supply Status',
                cancelButtonText: '<i class="fas fa-plus"></i> Add Another',
                confirmButtonColor: '#3498db',
                cancelButtonColor: '#95a5a6',
                allowOutsideClick: false,
                customClass: {
                    popup: 'animated-popup',
                    confirmButton: 'modern-button',
                    cancelButton: 'modern-button'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'supply-status.php';
                } else {
                    window.location.href = 'supply-form.php';
                }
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
        <style>
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }
            .swal2-popup {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
            }
        </style>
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
                confirmButtonText: '<i class="fas fa-arrow-left"></i> Go Back',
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
?>
```

---

## **Features of the Modern Message System:**

### ✅ **Success Message:**
- **Beautiful gradient header** with supplier info
- **Material cards** showing quantity added and stock changes
- **Color-coded stock levels** (green/yellow/red)
- **Two action buttons**: "View Supply Status" or "Add Another"
- **Slide-in animation** from top
- **Hover effects** on buttons

### ✅ **Error Message:**
- **Shake animation** to draw attention
- **Clean, readable text**
- **Single action button** to go back
- **Professional error icon**
- **Smooth transitions**

### ✅ **Modern Design Elements:**
- Uses **SweetAlert2** (beautiful alert library)
- **Responsive design** (works on mobile)
- **Professional color scheme**
- **Icon support** (Font Awesome icons in buttons)
- **Animated transitions**
- **No page reload needed**

---

## **Preview:**

### **Success Message Will Show:**
```
┌────────────────────────────────────────┐
│   ✓  Supply Added Successfully!        │
├────────────────────────────────────────┤
│  ╔══════════════════════════════════╗  │
│  ║  ABC Suppliers                   ║  │
│  ║  SUP001 • Oct 25, 2025 • 2:30 PM║  │
│  ╚══════════════════════════════════╝  │
│                                        │
│  MATERIALS ADDED                       │
│  ┌──────────────────────────────────┐  │
│  │ ● Steel Bars (RAW001)      +50kg │  │
│  │   Stock: 100 → 150 kg           │  │
│  └──────────────────────────────────┘  │
│  ┌──────────────────────────────────┐  │
│  │ ● Cement (RAW002)       +100 kg  │  │
│  │   Stock: 50 → 150 kg            │  │
│  └──────────────────────────────────┘  │
│                                        │
│           2 Total Materials            │
│                                        │
│  [View Supply Status] [Add Another]   │
└────────────────────────────────────────┘