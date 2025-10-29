<?php
// Set page title
$page_title = "Update Product";

// Include header and database connection
include('header.php');
include('connection.php');

// Error reporting for development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to safely output data
function safe_output_update($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Function to validate product code format
function validate_product_code($code) {
    return preg_match('/^PRO\d{3}$/', $code);
}

// Initialize variables
$product_data = [];
$error_message = '';
$form_errors = [];
$form_data = [];

// Handle form submission errors if redirected back
if (isset($_SESSION['form_errors'])) {
    $form_errors = $_SESSION['form_errors'];
    unset($_SESSION['form_errors']);
}

if (isset($_SESSION['form_data'])) {
    $form_data = $_SESSION['form_data'];
    unset($_SESSION['form_data']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

try {
    // Check database connection
    if (!isset($condb) || !$condb) {
        throw new Exception("Database connection failed");
    }

    // Validate GET parameters exist
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        throw new Exception("Product ID is required");
    }

    $product_id = trim($_GET['id']);

    // Validate product code format
    if (!validate_product_code($product_id)) {
        throw new Exception("Invalid product code format");
    }

    // If form data exists in session (from validation errors), use that
    if (!empty($form_data)) {
        $product_data = $form_data;
    } else {
        // Fetch current product data from database using prepared statement
        $stmt = mysqli_prepare($condb, "SELECT product_code, product_name, quantity, price FROM product WHERE product_code = ?");
        
        if (!$stmt) {
            throw new Exception("Failed to prepare database query");
        }

        mysqli_stmt_bind_param($stmt, "s", $product_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (!$result) {
            throw new Exception("Failed to execute database query");
        }

        $product_data = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        if (!$product_data) {
            throw new Exception("Product not found");
        }
    }

} catch (Exception $e) {
    $error_message = $e->getMessage();
    
    // If product not found or invalid, redirect to product list
    if (strpos($e->getMessage(), 'not found') !== false || 
        strpos($e->getMessage(), 'Invalid product') !== false ||
        strpos($e->getMessage(), 'required') !== false) {
        echo "<script>
            alert('" . safe_output_update($error_message) . "');
            window.location.href='product-list.php';
        </script>";
        exit;
    }
}
?>

<style>
body {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    min-height: 100vh;
    padding: 20px;
}

.product-update-container {
    max-width: 700px;
    margin: 0 auto;
    padding: 0;
}

.page-header {
    text-align: center;
    color: white;
    margin-bottom: 30px;
    margin-top: 80px;
}

.page-title {
    font-size: 2.5em;
    font-weight: 700;
    margin: 0 0 10px 0;
    text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
}

.page-subtitle {
    font-size: 1.1em;
    opacity: 0.95;
    margin: 0;
}

.alert {
    padding: 16px 20px;
    border-radius: 12px;
    margin-bottom: 25px;
    display: flex;
    align-items: center;
    gap: 12px;
    animation: slideDown 0.4s ease;
}

.alert-danger {
    background: #fee8e8;
    border-left: 4px solid #e74c3c;
    color: #c0392b;
}

.alert-success {
    background: #e8f8f5;
    border-left: 4px solid #27ae60;
    color: #1e8449;
}

@keyframes slideDown {
    from {
        opacity: 0;
        transform: translateY(-15px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-container {
    background: white;
    border-radius: 16px;
    padding: 40px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.15);
    backdrop-filter: blur(10px);
}

.product-info-header {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    padding: 30px;
    border-radius: 12px;
    margin: -40px -40px 30px -40px;
    color: white;
}

.current-info h3 {
    margin: 0 0 20px 0;
    font-size: 1.4em;
    font-weight: 600;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
}

.info-item {
    background: rgba(255,255,255,0.15);
    padding: 15px;
    border-radius: 10px;
    backdrop-filter: blur(10px);
}

.info-item label {
    display: block;
    font-size: 0.85em;
    opacity: 0.9;
    margin-bottom: 8px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.product-code-display,
.stock-display {
    display: block;
    font-size: 1.5em;
    font-weight: 700;
    color: #fff;
}

.form-group {
    margin-bottom: 28px;
    animation: fadeInUp 0.6s ease forwards;
}

.form-group:nth-child(1) { animation-delay: 0.1s; }
.form-group:nth-child(2) { animation-delay: 0.2s; }
.form-group:nth-child(3) { animation-delay: 0.3s; }
.form-group:nth-child(4) { animation-delay: 0.4s; }

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.form-label {
    display: block;
    font-weight: 600;
    margin-bottom: 10px;
    color: #2c3e50;
    font-size: 1em;
    display: flex;
    align-items: center;
    gap: 8px;
}

.required {
    color: #e74c3c;
    font-weight: 700;
}

.form-control {
    width: 100%;
    padding: 14px 16px;
    border: 2px solid #ecf0f1;
    border-radius: 10px;
    font-size: 1em;
    font-family: inherit;
    transition: all 0.3s ease;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #667eea;
    box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    background: #f8faff;
}

.form-control:hover:not(:focus) {
    border-color: #bdc3c7;
}

.readonly-field {
    background: #f8f9fa;
    color: #7f8c8d;
    cursor: not-allowed;
}

.readonly-field:focus {
    border-color: #ecf0f1;
    box-shadow: none;
}

.input-container {
    position: relative;
}

.field-note {
    display: block;
    font-size: 0.85em;
    color: #7f8c8d;
    margin-top: 8px;
    font-style: italic;
}

.price-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}

.currency-symbol {
    position: absolute;
    left: 16px;
    font-weight: 700;
    color: #667eea;
    font-size: 1.1em;
}

.price-input {
    padding-left: 45px !important;
}

.error-message {
    color: #e74c3c;
    font-size: 0.85em;
    margin-top: 8px;
    padding: 8px 12px;
    background: #fee8e8;
    border-radius: 6px;
    border-left: 3px solid #e74c3c;
}

.form-actions {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr;
    gap: 12px;
    margin-top: 35px;
    padding-top: 35px;
    border-top: 2px solid #ecf0f1;
}

.btn {
    padding: 14px 24px;
    border: none;
    border-radius: 10px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-size: 1em;
}

.btn-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
}

.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
}

.btn-primary:active {
    transform: translateY(0);
}

.btn-secondary {
    background: #95a5a6;
    color: white;
    text-decoration: none;
}

.btn-secondary:hover {
    background: #7f8c8d;
    transform: translateY(-2px);
}

.btn-outline {
    background: white;
    color: #667eea;
    border: 2px solid #667eea;
}

.btn-outline:hover {
    background: #f8faff;
    transform: translateY(-2px);
}

.form-footer {
    margin-top: 25px;
    padding-top: 25px;
    border-top: 2px solid #ecf0f1;
    text-align: center;
    color: #7f8c8d;
    font-size: 0.85em;
}

.form-footer p {
    margin: 8px 0;
}

@media (max-width: 600px) {
    .form-container {
        padding: 25px;
    }

    .product-info-header {
        margin: -25px -25px 25px -25px;
        padding: 20px;
    }

    .page-title {
        font-size: 1.8em;
    }

    .form-actions {
        grid-template-columns: 1fr;
    }

    .info-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="product-update-container">
    <div class="page-header">
        <h2 class="page-title">
            <i class="fas fa-edit"></i>
            Update Product
        </h2>
        <p class="page-subtitle">Modify product information</p>
    </div>

    <!-- Display Messages -->
    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i>
            <span><?= safe_output_update($error_message) ?></span>
        </div>
    <?php endif; ?>

    <!-- Product Update Form -->
    <?php if (!empty($product_data)): ?>
        <div class="form-container">
            <div class="product-info-header">
                <div class="current-info">
                    <h3>Product Information</h3>
                    <div class="info-grid">
                        <div class="info-item">
                            <label>Product Code</label>
                            <span class="product-code-display"><?= safe_output_update($product_data['product_code']) ?></span>
                        </div>
                        <div class="info-item">
                            <label>Current Stock</label>
                            <span class="stock-display"><?= number_format($product_data['quantity']) ?> units</span>
                        </div>
                    </div>
                </div>
            </div>

            <form action="product-update-process.php" method="POST" class="product-form" id="updateForm">
                <input type="hidden" name="old_id" value="<?= safe_output_update($product_data['product_code']) ?>">

                <!-- Product Code Field (Read-only) -->
                <div class="form-group">
                    <label for="product_code" class="form-label">
                        <i class="fas fa-barcode"></i>
                        Product Code
                    </label>
                    <div class="input-container">
                        <input type="text" 
                               id="product_code" 
                               name="id" 
                               value="<?= safe_output_update($product_data['product_code']) ?>" 
                               readonly 
                               required
                               class="form-control readonly-field">
                        <small class="field-note">Cannot be changed</small>
                    </div>
                    <?php if (isset($form_errors['id'])): ?>
                        <div class="error-message"><?= safe_output_update($form_errors['id']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Product Name Field -->
                <div class="form-group">
                    <label for="product_name" class="form-label">
                        <i class="fas fa-tag"></i>
                        Product Name <span class="required">*</span>
                    </label>
                    <div class="input-container">
                        <input type="text" 
                               id="product_name"
                               name="name_product" 
                               value="<?= safe_output_update($product_data['product_name']) ?>"
                               required 
                               maxlength="100"
                               class="form-control"
                               placeholder="Enter product name">
                        <small class="field-note">Maximum 100 characters</small>
                    </div>
                    <?php if (isset($form_errors['name_product'])): ?>
                        <div class="error-message"><?= safe_output_update($form_errors['name_product']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Quantity Field (Read-only) -->
                <div class="form-group">
                    <label for="quantity" class="form-label">
                        <i class="fas fa-boxes"></i>
                        Current Stock
                    </label>
                    <div class="input-container">
                        <input type="number" 
                               id="quantity"
                               name="amount" 
                               value="<?= safe_output_update($product_data['quantity']) ?>"
                               readonly 
                               class="form-control readonly-field">
                        <small class="field-note">Managed through production and sales</small>
                    </div>
                </div>

                <!-- Price Field -->
                <div class="form-group">
                    <label for="price" class="form-label">
                        <i class="fas fa-money-bill-wave"></i>
                        Price <span class="required">*</span>
                    </label>
                    <div class="input-container">
                        <div class="price-input-wrapper">
                            <span class="currency-symbol">RM</span>
                            <input type="number" 
                                   id="price"
                                   name="price" 
                                   value="<?= safe_output_update($product_data['price']) ?>"
                                   step="0.01" 
                                   min="0.01"
                                   max="999999.99"
                                   required 
                                   class="form-control price-input"
                                   placeholder="0.00">
                        </div>
                        <small class="field-note">Price per unit in Malaysian Ringgit</small>
                    </div>
                    <?php if (isset($form_errors['price'])): ?>
                        <div class="error-message"><?= safe_output_update($form_errors['price']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Form Actions -->
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i>
                        Save Changes
                    </button>
                    <a href="product-list.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i>
                        Back
                    </a>
                    <button type="reset" class="btn btn-outline" id="resetBtn">
                        <i class="fas fa-redo"></i>
                        Reset
                    </button>
                </div>

                <!-- Form Footer Info -->
                <div class="form-footer">
                    <p><span class="required">*</span> Required fields</p>
                    <p><small>Last updated: <?= date('d-m-Y H:i:s') ?></small></p>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('updateForm');
    const submitBtn = document.getElementById('submitBtn');
    
    form.addEventListener('submit', function(e) {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
        submitBtn.disabled = true;
    });
    
    document.getElementById('resetBtn').addEventListener('click', function() {
        form.reset();
    });
});
</script>

</main>
</body>
</html>

<?php 
// Clean up database connection
if (isset($condb) && $condb) {
    mysqli_close($condb);
}
?>