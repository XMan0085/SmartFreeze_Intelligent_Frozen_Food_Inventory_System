<?php
// Set page title
$page_title = "Supplier Management";

// Include header and database connection
include('header.php');
include('connection.php');

// Error reporting for development (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to safely output data
function safe_output_supplier($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// Get search query from GET parameter
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
?>

<!-- Add SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="product-management-container">
    <h2 class="page-title">Supplier Management</h2>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <a href="supplier-signup-form.php" class="btn btn-success">
            <i class="fas fa-plus-circle"></i> Add New Supplier
        </a>
        <a href="supply-form.php" class="btn btn-primary">
            <i class="fas fa-truck"></i> New Supply
        </a>
        <a href="supply-status.php" class="btn btn-warning">
            <i class="fas fa-chart-line"></i> Supply Status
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
                       placeholder="Search by supplier name, code, or phone..." 
                       value="<?php echo safe_output_supplier($search_query); ?>">
                <?php if ($search_query): ?>
                    <a href="supplier-list.php" class="clear-search" title="Clear search">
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
    // Enhanced database query with search and error handling
    try {
        // Check if connection exists
        if (!$condb) {
            throw new Exception("Database connection failed");
        }

        // Build query with search (removed email column)
        if ($search_query) {
            $show_command = "SELECT supplier_code, name, address, phone, supplier_type FROM supplier 
                           WHERE name LIKE ? OR supplier_code LIKE ? OR phone LIKE ?
                           ORDER BY name ASC";
            $stmt = mysqli_prepare($condb, $show_command);
            $search_param = "%{$search_query}%";
            mysqli_stmt_bind_param($stmt, "sss", $search_param, $search_param, $search_param);
            mysqli_stmt_execute($stmt);
            $execute = mysqli_stmt_get_result($stmt);
        } else {
            $show_command = "SELECT supplier_code, name, address, phone, supplier_type FROM supplier ORDER BY name ASC";
            $execute = mysqli_query($condb, $show_command);
        }
        
        if (!$execute) {
            throw new Exception("Query failed: " . mysqli_error($condb));
        }

        $supplier_count = mysqli_num_rows($execute);
        
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Error loading suppliers: " . safe_output_supplier($e->getMessage()) . "</div>";
        $execute = false;
        $supplier_count = 0;
    }
    ?>

    <!-- Suppliers Count -->
    <div class="products-summary">
        <?php if ($search_query): ?>
            <p><strong>Search Results:</strong> <?php echo $supplier_count; ?> supplier(s) found for "<?php echo safe_output_supplier($search_query); ?>"</p>
        <?php else: ?>
            <p><strong>Total Suppliers:</strong> <?php echo $supplier_count; ?></p>
        <?php endif; ?>
    </div>

    <!-- Modern Table -->
    <div class="table-container">
        <?php if ($execute && $supplier_count > 0): ?>
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Supplier Code</th>
                        <th>Supplier Name</th>
                        <th>Address</th>
                        <th>Phone Number</th>
                        <th>Supplier Type</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($supplier = mysqli_fetch_assoc($execute)): ?>
                    <?php
                    // Validate and sanitize data
                    $supplier_code = safe_output_supplier($supplier['supplier_code']);
                    $name = safe_output_supplier($supplier['name']);
                    $address = safe_output_supplier($supplier['address']);
                    $phone = safe_output_supplier($supplier['phone']);
                    $supplier_type = safe_output_supplier($supplier['supplier_type']);
                    $email = ''; // Email column doesn't exist in database
                    ?>
                    <tr class="product-row">
                        <td class="product-code"><?php echo $supplier_code; ?></td>
                        <td class="product-name"><?php echo $name; ?></td>
                        <td class="address-cell"><?php echo $address ?: '<em style="color: #999;">No address</em>'; ?></td>
                        <td class="phone-cell"><?php echo $phone ?: '<em style="color: #999;">No phone</em>'; ?></td>
                        <td>
                            <span class="type-badge"><?php echo $supplier_type ?: 'General'; ?></span>
                        </td>
                        <td class="text-center actions">
                            <a href="supplier-update-form.php?id=<?php echo urlencode($supplier['supplier_code']); ?>" 
                               class="btn btn-sm btn-warning" 
                               title="Update Supplier">
                                <i class="fas fa-edit"></i> Update
                            </a>
                            <button 
                               class="btn btn-sm btn-danger delete-btn" 
                               data-supplier-code="<?php echo $supplier_code; ?>"
                               data-supplier-name="<?php echo $name; ?>"
                               data-supplier-phone="<?php echo $phone; ?>"
                               data-supplier-email="<?php echo $email; ?>"
                               data-supplier-type="<?php echo $supplier_type; ?>"
                               data-csrf-token="<?php echo safe_output_supplier($_SESSION['csrf_token']); ?>"
                               title="Delete Supplier">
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
                    <h3>No Suppliers Found</h3>
                    <p>No suppliers match your search "<?php echo safe_output_supplier($search_query); ?>"</p>
                    <a href="supplier-list.php" class="btn btn-primary">
                        <i class="fas fa-list"></i> View All Suppliers
                    </a>
                <?php else: ?>
                    <h3>No Suppliers Found</h3>
                    <p>Get started by adding your first supplier.</p>
                    <a href="supplier-signup-form.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add First Supplier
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

/* Search Bar Styles */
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
    cursor: pointer;
}

.clear-search:hover {
    color: #dc3545;
}

.search-btn {
    white-space: nowrap;
}

.col-actions {
    width: 20%;
    text-align: center;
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
    min-width: 800px;
}

.products-table thead {
    background: linear-gradient(135deg, #1e3a8a, #3b82f6);
    color: white;
}

.products-table th {
    padding: 18px 15px;
    text-align: left;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.products-table td {
    padding: 15px;
    border-bottom: 1px solid #e2e8f0;
}

.product-row:hover {
    background-color: #f8fafc !important;
    transform: scale(1.001);
    transition: all 0.2s ease;
}

.text-center {
    text-align: center;
}

.type-badge {
    display: inline-block;
    padding: 4px 10px;
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    color: #1565c0;
    border-radius: 12px;
    font-size: 0.85em;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.address-cell, .phone-cell {
    max-width: 200px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.actions {
    white-space: nowrap;
}

.actions .btn {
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
    
    .products-table th,
    .products-table td {
        padding: 10px 8px;
    }
    
    .actions .btn {
        padding: 4px 8px;
        font-size: 0.8em;
    }
    
    .address-cell, .phone-cell {
        max-width: 120px;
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
            
            const supplierCode = this.dataset.supplierCode;
            const supplierName = this.dataset.supplierName;
            const supplierPhone = this.dataset.supplierPhone;
            const supplierEmail = this.dataset.supplierEmail;
            const supplierType = this.dataset.supplierType;
            const csrfToken = this.dataset.csrfToken;
            
            Swal.fire({
                icon: 'warning',
                title: 'Delete Supplier?',
                html: `
                    <div style="text-align: left; max-width: 450px; margin: 0 auto;">
                        <div style="padding: 20px; background: #f8f9fa; border-radius: 10px; margin-bottom: 20px;">
                            <div style="font-size: 17px; font-weight: 600; color: #212529; margin-bottom: 8px;">
                                ${supplierName}
                            </div>
                            <div style="display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 10px;">
                                <span style="background: #dc3545; color: white; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    ${supplierCode}
                                </span>
                                ${supplierType ? `<span style="background: #007bff; color: white; padding: 4px 12px; border-radius: 6px; font-size: 13px; font-weight: 500;">
                                    ${supplierType}
                                </span>` : ''}
                            </div>
                            ${supplierEmail ? `<div style="font-size: 13px; color: #6c757d; margin-bottom: 4px;">
                                <i class="fas fa-envelope"></i> ${supplierEmail}
                            </div>` : ''}
                            ${supplierPhone ? `<div style="font-size: 13px; color: #6c757d;">
                                <i class="fas fa-phone"></i> ${supplierPhone}
                            </div>` : ''}
                        </div>

                        <div style="padding: 16px; background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 8px;">
                            <p style="color: #856404; font-size: 14px; margin: 0; line-height: 1.5; font-weight: 500;">
                                <i class="fas fa-exclamation-triangle"></i> This action cannot be undone. The supplier will be permanently removed from your system.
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
                    
                    // Create and submit form
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'supplier-delete-process.php';
                    
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = 'csrf_token';
                    csrfInput.value = csrfToken;
                    form.appendChild(csrfInput);
                    
                    const supplierIdInput = document.createElement('input');
                    supplierIdInput.type = 'hidden';
                    supplierIdInput.name = 'supplier_id';
                    supplierIdInput.value = supplierCode;
                    form.appendChild(supplierIdInput);
                    
                    const deleteOptionInput = document.createElement('input');
                    deleteOptionInput.type = 'hidden';
                    deleteOptionInput.name = 'delete_option';
                    deleteOptionInput.value = 'check_only';
                    form.appendChild(deleteOptionInput);
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        });
    });
});
</script>

</main>
</body>
</html>

<?php 
// Close the database connection if it exists
if (isset($condb) && $condb) {
    mysqli_close($condb);
}
?>