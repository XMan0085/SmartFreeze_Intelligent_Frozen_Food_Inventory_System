<?php
// Set page title
$page_title = "Product Management";

// Include header and database connection
include('header.php');
include('connection.php');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Error reporting for development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to safely output data
function safe_output_product($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Function to format currency
function format_currency($amount) {
    return 'RM ' . number_format((float)$amount, 2);
}

// Handle search
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
?>

<!-- Add SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="product-management-container">
    <h2 class="page-title">Product Management</h2>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="product-add.php" class="btn btn-success">
            <i class="fas fa-plus-circle"></i> Add New Product
        </a>
        <a href="product-formula-dashboard.php" class="btn btn-info">
            <i class="fas fa-chart-pie"></i> Formula Dashboard
        </a>
        <a href="product-status.php" class="btn btn-warning">
            <i class="fas fa-chart-line"></i> Product Status
        </a>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-home"></i> Back to Home
        </a>
    </div>

    <!-- Search Bar -->
    <div class="search-container">
        <form method="GET" action="" class="search-form">
            <div class="search-input-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" 
                       name="search" 
                       class="search-input" 
                       placeholder="Search products by name or code..." 
                       value="<?php echo safe_output_product($search_query); ?>">
                <?php if ($search_query): ?>
                    <a href="product-list.php" class="clear-search" title="Clear search">
                        <i class="fas fa-times"></i>
                    </a>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-primary search-btn">
                <i class="fas fa-search"></i> Search
            </button>
        </form>
    </div>

    <?php
    // Enhanced database query with error handling
    try {
        // Check if connection exists
        if (!$condb) {
            throw new Exception("Database connection failed");
        }

        // Build query with search
        if ($search_query) {
            $show_command = "SELECT product_code, product_name, quantity, price 
                           FROM product 
                           WHERE product_name LIKE ? OR product_code LIKE ?
                           ORDER BY product_name ASC";
            $stmt = mysqli_prepare($condb, $show_command);
            $search_param = "%{$search_query}%";
            mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
            mysqli_stmt_execute($stmt);
            $execute = mysqli_stmt_get_result($stmt);
        } else {
            $show_command = "SELECT product_code, product_name, quantity, price FROM product ORDER BY product_name ASC";
            $execute = mysqli_query($condb, $show_command);
        }
        
        if (!$execute) {
            throw new Exception("Query failed: " . mysqli_error($condb));
        }

        $product_count = mysqli_num_rows($execute);
        
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Error loading products: " . safe_output_product($e->getMessage()) . "</div>";
        $execute = false;
        $product_count = 0;
    }
    ?>

    <!-- Products Count -->
    <div class="products-summary">
        <?php if ($search_query): ?>
            <p><strong>Search Results:</strong> <?php echo $product_count; ?> product(s) found for "<?php echo safe_output_product($search_query); ?>"</p>
        <?php else: ?>
            <p><strong>Total Products:</strong> <?php echo $product_count; ?></p>
        <?php endif; ?>
    </div>

    <!-- Modern Table -->
    <div class="table-container">
        <?php if ($execute && $product_count > 0): ?>
            <table class="products-table">
                <thead>
                    <tr>
                        <th class="col-code">Product Code</th>
                        <th class="col-name">Product Name</th>
                        <th class="col-quantity">Quantity</th>
                        <th class="col-price">Price</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($product = mysqli_fetch_assoc($execute)): ?>
                    <?php
                    // Validate and sanitize data
                    $product_code = safe_output_product($product['product_code']);
                    $product_name = safe_output_product($product['product_name']);
                    $quantity = (int)($product['quantity'] ?? 0);
                    $price = (float)($product['price'] ?? 0);
                    
                    // Build data array for update link
                    $update_data = [
                        'id' => $product['product_code'],
                        'name_product' => $product['product_name'],
                        'amount' => $product['quantity'],
                        'price' => $product['price']
                    ];
                    
                    // Determine quantity status
                    $quantity_class = '';
                    if ($quantity <= 0) {
                        $quantity_class = 'out-of-stock';
                    } elseif ($quantity <= 10) {
                        $quantity_class = 'low-stock';
                    }
                    ?>
                    <tr class="product-row">
                        <td class="col-code"><?php echo $product_code; ?></td>
                        <td class="col-name"><?php echo $product_name; ?></td>
                        <td class="col-quantity <?php echo $quantity_class; ?>">
                            <div class="quantity-wrapper">
                                <span class="quantity-value"><?php echo number_format($quantity); ?></span>
                                <?php if ($quantity <= 0): ?>
                                    <span class="badge badge-danger">Out of Stock</span>
                                <?php elseif ($quantity <= 10): ?>
                                    <span class="badge badge-warning">Low Stock</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="col-price"><?php echo format_currency($price); ?></td>
                        <td class="col-actions">
                            <a href="product-update-form.php?<?php echo http_build_query($update_data); ?>" 
                               class="btn btn-sm btn-warning" 
                               title="Update Product">
                                <i class="fas fa-edit"></i> Update
                            </a>
                            <button 
                               class="btn btn-sm btn-danger delete-btn" 
                               data-product-code="<?php echo $product_code; ?>"
                               data-product-name="<?php echo $product_name; ?>"
                               data-product-qty="<?php echo $quantity; ?>"
                               data-product-price="<?php echo $price; ?>"
                               title="Delete Product">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="no-products">
                <div class="no-products-icon">
                    <i class="fas fa-box-open fa-3x"></i>
                </div>
                <?php if ($search_query): ?>
                    <h3>No Products Found</h3>
                    <p>No products match your search "<?php echo safe_output_product($search_query); ?>"</p>
                    <a href="product-list.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> View All Products
                    </a>
                <?php else: ?>
                    <h3>No Products Found</h3>
                    <p>Get started by adding your first product.</p>
                    <a href="product-add.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add First Product
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <!-- Footer Info -->
    <div class="footer-info">
        <p>&copy; <?= date('Y') ?> FF Enterprise. All rights reserved.</p>
        <p class="tagline">Frozen Food Management System - Streamlining Operations</p>
    </div>
</div>

<style>
.product-management-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 20px;
}

.page-title {
    text-align: center;
    margin-bottom: 30px;
    color: #1e3a8a;
    font-size: 2.2em;
    font-weight: 600;
}

.action-buttons {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
    margin-bottom: 25px;
}

.btn {
    padding: 12px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    cursor: pointer;
}

.btn-success {
    background: #28a745;
    color: white;
}

.btn-primary {
    background: #007bff;
    color: white;
}

.btn-info {
    background: #17a2b8;
    color: white;
}

.btn-warning {
    background: #ffc107;
    color: #000;
}

.btn-danger {
    background: #dc3545;
    color: white;
}

.btn-secondary {
    background: #6c757d;
    color: white;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.btn-sm {
    padding: 6px 12px;
    font-size: 0.875em;
}

/* Search Container Styles */
.search-container {
    margin-bottom: 25px;
}

.search-form {
    display: flex;
    gap: 10px;
    max-width: 600px;
    margin: 0 auto;
}

.search-input-wrapper {
    position: relative;
    flex: 1;
}

.search-icon {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    pointer-events: none;
}

.search-input {
    width: 100%;
    padding: 12px 45px 12px 45px;
    border: 2px solid #e1e5e9;
    border-radius: 8px;
    font-size: 15px;
    transition: all 0.3s ease;
}

.search-input:focus {
    outline: none;
    border-color: #007bff;
    box-shadow: 0 0 0 3px rgba(0, 123, 255, 0.1);
}

.clear-search {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
    text-decoration: none;
    padding: 5px;
    transition: color 0.3s ease;
}

.clear-search:hover {
    color: #dc3545;
}

.search-btn {
    white-space: nowrap;
}

.products-summary {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
    border-left: 4px solid #007bff;
}

.table-container {
    overflow-x: auto;
    box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    border-radius: 12px;
    background: white;
}

.products-table {
    width: 100%;
    border-collapse: collapse;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    table-layout: fixed;
}

.products-table thead {
    background: linear-gradient(135deg, #1e3a8a, #3b82f6);
    color: white;
}

.products-table th,
.products-table td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
}

/* Column-specific styles */
.col-code {
    width: 15%;
    text-align: left;
}

.col-name {
    width: 35%;
    text-align: left;
}

.col-quantity {
    width: 15%;
    text-align: right;
}

.col-price {
    width: 15%;
    text-align: center;
}

.col-actions {
    width: 20%;
    text-align: left;
}

.products-table th {
    font-weight: 600;
    letter-spacing: 0.5px;
}

.product-row:hover {
    background-color: #f8fafc !important;
    transform: scale(1.001);
    transition: all 0.2s ease;
}

/* Quantity wrapper for badges */
.quantity-wrapper {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 8px;
}

.quantity-value {
    display: inline-block;
}

.col-quantity.out-of-stock .quantity-value {
    color: #dc3545;
    font-weight: bold;
}

.col-quantity.low-stock .quantity-value {
    color: #ffc107;
    font-weight: bold;
}

.badge {
    padding: 3px 8px;
    border-radius: 12px;
    font-size: 0.75em;
    font-weight: bold;
    white-space: nowrap;
    flex-shrink: 0;
}

.badge-danger {
    background: #dc3545;
    color: white;
}

.badge-warning {
    background: #ffc107;
    color: #000;
}

.col-actions {
    white-space: nowrap;
}

.col-actions .btn {
    margin: 0 2px;
}

.no-products {
    text-align: center;
    padding: 60px 20px;
    color: #6c757d;
}

.no-products-icon {
    margin-bottom: 20px;
    opacity: 0.5;
}

.no-products h3 {
    margin-bottom: 10px;
    color: #495057;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.alert-danger {
    background: #f8d7da;
    border: 1px solid #f5c6cb;
    color: #721c24;
}

/* Footer Info */
.footer-info {
    text-align: center;
    padding: 30px;
    background: #f8f9fa;
    border-radius: 10px;
    margin-top: 40px;
}

.footer-info p {
    margin: 5px 0;
    color: #6c757d;
}

.footer-info .tagline {
    font-style: italic;
    font-weight: 500;
    color: #495057;
}

/* Responsive Design */
@media (max-width: 768px) {
    .action-buttons {
        flex-direction: column;
        align-items: center;
    }
    
    .btn {
        width: 100%;
        max-width: 300px;
        justify-content: center;
    }
    
    .search-form {
        flex-direction: column;
    }
    
    .search-btn {
        width: 100%;
    }
    
    .products-table {
        table-layout: auto;
    }
    
    .products-table th,
    .products-table td {
        padding: 10px 8px;
    }
    
    .col-actions .btn {
        padding: 4px 8px;
        font-size: 0.8em;
    }
    
    .quantity-wrapper {
        flex-direction: column;
        align-items: flex-end;
        gap: 4px;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle delete button clicks
    const deleteButtons = document.querySelectorAll('.delete-btn');
    
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const productCode = this.dataset.productCode;
            const productName = this.dataset.productName;
            const productQty = this.dataset.productQty;
            const productPrice = this.dataset.productPrice;
            
            Swal.fire({
                icon: 'warning',
                title: 'Delete Product?',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <div style="padding: 20px; background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #212529; margin-bottom: 8px;">
                                ${productName}
                            </div>
                            <div style="display: inline-block; background: #dc3545; color: white; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                ${productCode}
                            </div>
                        </div>

                        <div style="display: grid; gap: 10px; margin-bottom: 20px;">
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px;">
                                <span style="color: #6c757d; font-size: 13px;">Current Stock</span>
                                <span style="color: #212529; font-size: 14px; font-weight: 600;">${parseFloat(productQty).toLocaleString()} units</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 12px 16px; background: #ffffff; border: 1px solid #dee2e6; border-radius: 8px;">
                                <span style="color: #6c757d; font-size: 13px;">Price</span>
                                <span style="color: #212529; font-size: 14px; font-weight: 600;">RM ${parseFloat(productPrice).toFixed(2)}</span>
                            </div>
                        </div>

                        <div style="padding: 16px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 8px;">
                            <p style="color: #856404; font-size: 14px; margin: 0; line-height: 1.5; font-weight: 500;">
                                <i class="fas fa-exclamation-triangle"></i> This action cannot be undone. The product will be permanently removed from your inventory.
                            </p>
                        </div>
                    </div>
                `,
                width: '550px',
                showCancelButton: true,
                confirmButtonText: 'Yes, Delete It',
                cancelButtonText: 'Cancel',
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading
                    Swal.fire({
                        title: 'Deleting...',
                        html: 'Please wait while we process your request.',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                    
                    // Submit deletion securely via POST
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'product-delete-process.php';
                    const csrf = document.createElement('input');
                    csrf.type = 'hidden';
                    csrf.name = 'csrf_token';
                    csrf.value = <?= json_encode($_SESSION['csrf_token']) ?>;
                    const id = document.createElement('input');
                    id.type = 'hidden';
                    id.name = 'id';
                    id.value = productCode;
                    form.appendChild(csrf);
                    form.appendChild(id);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
    
    // Focus search input if there's a search query
    const searchInput = document.querySelector('.search-input');
    if (searchInput && searchInput.value) {
        searchInput.select();
    }
});
</script>

</main> <!-- Close main tag from header -->
</body>
</html>

<?php 
// Close the database connection if it exists
if (isset($condb) && $condb) {
    mysqli_close($condb);
}
?>