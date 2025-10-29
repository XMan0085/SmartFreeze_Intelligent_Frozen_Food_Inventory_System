<?php
// Set page title
$page_title = "Add New Product";

// Include header and database connection
include('header.php');
include('connection.php');

// Error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to safely output data
function safe_output_add($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// Generate next Product Code
$new_product_code = 'PRO001';
try {
    if (isset($condb) && $condb) {
        $query = "SELECT product_code FROM product ORDER BY product_code DESC LIMIT 1";
        $result = mysqli_query($condb, $query);
        
        if ($result && $row = mysqli_fetch_assoc($result)) {
            $last_code = $row['product_code'];
            if (preg_match('/^PRO(\d{3})$/', $last_code, $matches)) {
                $number = (int)$matches[1] + 1;
                $new_product_code = 'PRO' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
        }
    }
} catch (Exception $e) {
    error_log("Error generating product code: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 100px 20px 40px 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .product-management-container {
            max-width: 700px;
            margin: 0 auto;
        }

        .page-title {
            text-align: center;
            color: white;
            font-size: 2.2em;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .btn-primary {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            animation: fadeIn 0.6s ease forwards;
            margin-bottom: 30px;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-container h3 {
            margin-top: 0;
            color: #1e3a8a;
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 25px;
            font-size: 1.3em;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #374151;
            font-size: 0.95em;
        }

        .required {
            color: #dc2626;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .readonly-field {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #dee2e6;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            color: #6b7280;
            font-size: 0.85em;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 35px;
            flex-wrap: wrap;
        }

        .form-actions .btn {
            flex: 1;
            justify-content: center;
            min-width: 140px;
        }

        .footer-info {
            text-align: center;
            padding: 30px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: fadeIn 0.6s ease forwards 0.2s backwards;
        }

        .footer-info p {
            margin: 8px 0;
            color: #6c757d;
            font-size: 0.9em;
        }

        .footer-info .tagline {
            font-style: italic;
            font-weight: 500;
            color: #495057;
        }

        @media (max-width: 768px) {
            body {
                padding: 90px 15px 20px 15px;
            }

            .product-management-container {
                margin: 0;
            }

            .form-container {
                padding: 25px 20px;
            }

            .page-title {
                font-size: 1.8em;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .form-actions {
                flex-direction: column;
            }

            .form-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="product-management-container">
        <h2 class="page-title">
            <i class="fas fa-plus-circle"></i>
            Add New Product
        </h2>

        <div class="action-buttons">
            <a href="product-list.php" class="btn btn-primary">
                <i class="fas fa-list"></i> View Products
            </a>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Back to Home
            </a>
        </div>

        <div class="form-container">
            <h3><i class="fas fa-box"></i> Product Information</h3>
            
            <form action="product-add-process.php" method="POST" id="productForm">
                <input type="hidden" name="csrf_token" value="<?= safe_output_add($_SESSION['csrf_token']) ?>">
                
                <div class="form-group">
                    <label for="product_code">Product Code</label>
                    <input type="text" 
                           id="product_code" 
                           name="id" 
                           value="<?= safe_output_add($new_product_code) ?>" 
                           readonly 
                           class="form-control readonly-field">
                    <small>Auto-generated product code</small>
                </div>

                <div class="form-group">
                    <label for="product_name">Product Name <span class="required">*</span></label>
                    <input type="text" 
                           id="product_name"
                           name="name_product" 
                           required 
                           maxlength="100"
                           class="form-control"
                           placeholder="Enter product name">
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="quantity">Initial Stock Quantity <span class="required">*</span></label>
                        <input type="number" 
                               id="quantity"
                               name="amount" 
                               value="0"
                               required 
                               min="0"
                               max="99999"
                               class="form-control">
                    </div>

                    <div class="form-group">
                        <label for="price">Unit Price (RM) <span class="required">*</span></label>
                        <input type="number" 
                               id="price"
                               name="price" 
                               step="0.01" 
                               min="0.01"
                               max="999999.99"
                               required 
                               class="form-control"
                               placeholder="0.00">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Add Product
                    </button>
                    <button type="reset" class="btn btn-secondary">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('product_name').addEventListener('input', function() {
            this.value = this.value.replace(/[^a-zA-Z0-9\s\-'\.&()]/g, '');
        });

        document.getElementById('productForm').addEventListener('submit', function(e) {
            const name = document.getElementById('product_name').value.trim();
            const quantity = parseFloat(document.getElementById('quantity').value);
            const price = parseFloat(document.getElementById('price').value);
            
            if (!name || name.length < 2) {
                alert('Product name must be at least 2 characters long.');
                e.preventDefault();
                return;
            }
            
            if (isNaN(quantity) || quantity < 0) {
                alert('Quantity must be a valid number (0 or greater).');
                e.preventDefault();
                return;
            }
            
            if (isNaN(price) || price <= 0) {
                alert('Price must be greater than 0.');
                e.preventDefault();
                return;
            }
        });
    </script>

</main>
</body>
</html>

<?php 
if (isset($condb) && $condb) {
    mysqli_close($condb);
}
?>