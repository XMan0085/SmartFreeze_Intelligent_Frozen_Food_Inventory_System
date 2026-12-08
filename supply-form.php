<?php
session_start();
include('header.php');
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    die("<script>alert('System temporarily unavailable. Please try again later.'); window.location.href='index.php';</script>");
}

if (mysqli_connect_errno()) {
    die("<script>alert('Database connection error. Please try again later.'); window.location.href='index.php';</script>");
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = md5(uniqid(rand(), true));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Supply</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
        }

        h2 {
            text-align: center;
            color: white;
            font-size: 2.5em;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
        }

        .info-box {
            background: #e8f4f8;
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 25px;
            border-radius: 5px;
        }

        .info-box p {
            margin: 0;
            color: #2c3e50;
            font-size: 14px;
        }

        .form-section {
            margin-bottom: 30px;
        }

        .form-section-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e1e5e9;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }

        .required {
            color: #e74c3c;
        }

        select, input[type="number"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }

        select:focus, input[type="number"]:focus {
            outline: none;
            border-color: #1abc9c;
        }

        .materials-container {
            background: #f9fafb;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .material-item {
            background: white;
            border: 1px solid #e1e5e9;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 15px;
            align-items: end;
        }

        .material-item:last-child {
            margin-bottom: 0;
        }

        .material-field {
            display: flex;
            flex-direction: column;
        }

        .material-field label {
            margin-bottom: 6px;
            font-size: 13px;
        }

        .material-field select,
        .material-field input {
            padding: 10px 12px;
            font-size: 14px;
        }

        .btn-remove {
            background: #e74c3c;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease;
            white-space: nowrap;
        }

        .btn-remove:hover {
            background: #c0392b;
        }

        .btn-remove:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
        }

        .btn-add-material {
            background: #3498db;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.3s ease;
            margin-top: 10px;
        }

        .btn-add-material:hover {
            background: #2980b9;
        }

        .material-counter {
            font-size: 12px;
            color: #7f8c8d;
            margin-top: 10px;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 14px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s ease;
        }

        .btn-submit {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }

        .btn-submit:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            transform: none;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(149, 165, 166, 0.3);
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-container {
            animation: fadeInUp 0.6s ease forwards;
        }

        .material-item {
            animation: fadeInUp 0.3s ease forwards;
        }

        @media (max-width: 768px) {
            .material-item {
                grid-template-columns: 1fr;
            }

            .btn-group {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2><i class="fas fa-truck"></i> Add New Supply</h2>

        <div class="form-container">
            <div class="info-box">
                <p><strong><i class="fas fa-info-circle"></i> Note:</strong> Select a supplier and add multiple raw materials in one supply record. The stock will be automatically updated for each material.</p>
            </div>

            <form action="secure-supply-process.php" method="POST" id="supplyForm">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">

                <!-- Supplier Selection Section -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-industry"></i> Supplier Information</div>
                    
                    <div class="form-group">
                        <label for="supplier_code">Supplier <span class="required">*</span></label>
                        <select name="supplier_code" id="supplier_code" required>
                            <option value="">-- Select Supplier --</option>
                            <?php
                            $check_phone = mysqli_query($condb, "SHOW COLUMNS FROM supplier LIKE 'phone'");
                            $has_phone = mysqli_num_rows($check_phone) > 0;
                            
                            $check_contact = mysqli_query($condb, "SHOW COLUMNS FROM supplier LIKE 'contact'");
                            $has_contact = mysqli_num_rows($check_contact) > 0;
                            
                            $supplier_sql = "SELECT supplier_code, name";
                            if ($has_contact) {
                                $supplier_sql .= ", contact";
                            } elseif ($has_phone) {
                                $supplier_sql .= ", phone";
                            }
                            $supplier_sql .= " FROM supplier ORDER BY name ASC";
                            
                            $stmt = mysqli_prepare($condb, $supplier_sql);
                            
                            if ($stmt) {
                                mysqli_stmt_execute($stmt);
                                $result = mysqli_stmt_get_result($stmt);
                                
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $code = htmlspecialchars($row['supplier_code']);
                                    $name = htmlspecialchars($row['name']);
                                    
                                    $phone_info = '';
                                    if ($has_contact && !empty($row['contact'])) {
                                        $phone_info = ' - ' . htmlspecialchars($row['contact']);
                                    } elseif ($has_phone && !empty($row['phone'])) {
                                        $phone_info = ' - ' . htmlspecialchars($row['phone']);
                                    }
                                    
                                    echo "<option value='{$code}'>{$name} ({$code}){$phone_info}</option>";
                                }
                                mysqli_stmt_close($stmt);
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <!-- Raw Materials Section -->
                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-boxes"></i> Raw Materials</div>
                    
                    <div class="materials-container" id="materialsContainer">
                        <!-- Material items will be added here dynamically -->
                        <div class="material-item" data-item-index="0">
                            <div class="material-field">
                                <label for="raw_code_0">Raw Material <span class="required">*</span></label>
                                <select name="materials[0][raw_code]" id="raw_code_0" class="raw-select" required>
                                    <option value="">-- Select Raw Material --</option>
                                    <?php
                                    // FIXED QUERY - Now matches stock-status.php calculation
                                    $raw_sql = "
                                    SELECT
                                        r.raw_code,
                                        r.name_raw,
                                        r.unit,
                                        COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = r.raw_code), 0) AS total_supplied,
                                        COALESCE((
                                            SELECT SUM(pr.quantity_needed * prod.quantity_produced)
                                            FROM product_raw pr
                                            JOIN production prod ON prod.product_code = pr.product_code
                                            WHERE pr.raw_code = r.raw_code
                                        ), 0) AS total_used,
                                        COALESCE((SELECT SUM(sr.quantity) FROM supplier_raw sr WHERE sr.raw_code = r.raw_code), 0)
                                        - COALESCE((
                                            SELECT SUM(pr.quantity_needed * prod.quantity_produced)
                                            FROM product_raw pr
                                            JOIN production prod ON prod.product_code = pr.product_code
                                            WHERE pr.raw_code = r.raw_code
                                        ), 0) AS stock_balance
                                    FROM raw_material r
                                    ORDER BY r.name_raw ASC
                                    ";
                                    
                                    $stmt = mysqli_prepare($condb, $raw_sql);
                                    
                                    if ($stmt) {
                                        mysqli_stmt_execute($stmt);
                                        $result = mysqli_stmt_get_result($stmt);
                                        
                                        while ($row = mysqli_fetch_assoc($result)) {
                                            $code = htmlspecialchars($row['raw_code']);
                                            $name = htmlspecialchars($row['name_raw']);
                                            $stock = number_format($row['stock_balance'], 2);
                                            $unit = htmlspecialchars($row['unit'] ?? 'units');
                                            
                                            // Add warning for low/out of stock
                                            $stock_warning = '';
                                            if ($row['stock_balance'] <= 0) {
                                                $stock_warning = ' ⚠️ OUT OF STOCK';
                                            } elseif ($row['stock_balance'] <= 20) {
                                                $stock_warning = ' ⚠️ LOW';
                                            }
                                            
                                            echo "<option value='{$code}' data-unit='{$unit}' data-name='{$name}'>{$name} ({$code}) - Stock: {$stock} {$unit}{$stock_warning}</option>";
                                        }
                                        mysqli_stmt_close($stmt);
                                    }
                                    mysqli_close($condb);
                                    ?>
                                </select>
                            </div>

                            <div class="material-field">
                                <label for="quantity_0">Quantity <span class="required">*</span></label>
                                <input 
                                    type="number" 
                                    name="materials[0][quantity]" 
                                    id="quantity_0"
                                    class="quantity-input"
                                    step="0.01" 
                                    min="0.01" 
                                    max="999999"
                                    placeholder="0.00"
                                    required
                                >
                            </div>

                            <div class="material-field">
                                <label for="unit_0">Unit</label>
                                <input 
                                    type="text" 
                                    id="unit_0"
                                    class="unit-display"
                                    readonly
                                    placeholder="units"
                                >
                            </div>

                            <button type="button" class="btn-remove" onclick="removeMaterial(0)" disabled>
                                <i class="fas fa-trash"></i> Remove
                            </button>
                        </div>
                    </div>

                    <button type="button" class="btn-add-material" onclick="addMaterial()">
                        <i class="fas fa-plus"></i> Add Another Material
                    </button>

                    <div class="material-counter">
                        <i class="fas fa-list"></i> Total materials: <span id="materialCount">1</span>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="btn-group">
                    <button type="submit" class="btn btn-submit">
                        <i class="fas fa-check-circle"></i> Add Supply
                    </button>
                    <a href="supply-status.php" class="btn btn-secondary">
                        <i class="fas fa-times-circle"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        let materialCount = 1;

        function addMaterial() {
            const container = document.getElementById('materialsContainer');
            const newIndex = materialCount;
            
            const newMaterial = document.createElement('div');
            newMaterial.className = 'material-item';
            newMaterial.setAttribute('data-item-index', newIndex);
            newMaterial.innerHTML = `
                <div class="material-field">
                    <label for="raw_code_${newIndex}">Raw Material <span class="required">*</span></label>
                    <select name="materials[${newIndex}][raw_code]" id="raw_code_${newIndex}" class="raw-select" required>
                        <option value="">-- Select Raw Material --</option>
                        ${document.getElementById('raw_code_0').innerHTML}
                    </select>
                </div>

                <div class="material-field">
                    <label for="quantity_${newIndex}">Quantity <span class="required">*</span></label>
                    <input 
                        type="number" 
                        name="materials[${newIndex}][quantity]" 
                        id="quantity_${newIndex}"
                        class="quantity-input"
                        step="0.01" 
                        min="0.01" 
                        max="999999"
                        placeholder="0.00"
                        required
                    >
                </div>

                <div class="material-field">
                    <label for="unit_${newIndex}">Unit</label>
                    <input 
                        type="text" 
                        id="unit_${newIndex}"
                        class="unit-display"
                        readonly
                        placeholder="units"
                    >
                </div>

                <button type="button" class="btn-remove" onclick="removeMaterial(${newIndex})">
                    <i class="fas fa-trash"></i> Remove
                </button>
            `;
            
            container.appendChild(newMaterial);
            materialCount++;
            
            updateRemoveButtons();
            updateMaterialCount();
            
            // Add unit display listener to new select
            document.getElementById(`raw_code_${newIndex}`).addEventListener('change', function() {
                const unit = this.options[this.selectedIndex].getAttribute('data-unit') || 'units';
                document.getElementById(`unit_${newIndex}`).value = unit;
            });
        }

        function removeMaterial(index) {
            const item = document.querySelector(`[data-item-index="${index}"]`);
            if (item) {
                item.remove();
            }
            updateRemoveButtons();
            updateMaterialCount();
        }

        function updateRemoveButtons() {
            const items = document.querySelectorAll('.material-item');
            const removeButtons = document.querySelectorAll('.btn-remove');
            
            // Only allow removal if there's more than 1 item
            removeButtons.forEach(btn => {
                btn.disabled = items.length <= 1;
            });
        }

        function updateMaterialCount() {
            document.getElementById('materialCount').textContent = document.querySelectorAll('.material-item').length;
        }

        // Initialize first material with unit display
        document.getElementById('raw_code_0').addEventListener('change', function() {
            const unit = this.options[this.selectedIndex].getAttribute('data-unit') || 'units';
            document.getElementById('unit_0').value = unit;
        });

        // Enhanced form validation with SweetAlert2
        document.getElementById('supplyForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const supplierCode = document.getElementById('supplier_code').value;
            const supplierName = document.getElementById('supplier_code').options[document.getElementById('supplier_code').selectedIndex].text;
            
            if (!supplierCode) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Missing Supplier',
                    text: 'Please select a supplier before submitting.',
                    confirmButtonColor: '#3498db'
                });
                return false;
            }

            const materialItems = document.querySelectorAll('.material-item');
            let hasError = false;
            let errorMessage = '';

            // Collect material data for preview
            let materialsData = [];

            materialItems.forEach((item, index) => {
                const rawSelect = item.querySelector('.raw-select');
                const rawCode = rawSelect.value;
                const rawName = rawSelect.options[rawSelect.selectedIndex].getAttribute('data-name') || '';
                const quantity = item.querySelector('.quantity-input').value;
                const unit = item.querySelector('.unit-display').value || 'units';

                if (!rawCode) {
                    errorMessage = 'Please select a raw material for all items.';
                    hasError = true;
                    return;
                }

                if (!quantity || parseFloat(quantity) <= 0) {
                    errorMessage = 'Please enter a valid quantity for all materials.';
                    hasError = true;
                    return;
                }

                if (parseFloat(quantity) > 999999) {
                    errorMessage = 'Quantity cannot exceed 999,999.';
                    hasError = true;
                    return;
                }

                materialsData.push({
                    name: rawName,
                    code: rawCode,
                    quantity: parseFloat(quantity).toFixed(2),
                    unit: unit
                });
            });

            if (hasError) {
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    text: errorMessage,
                    confirmButtonColor: '#e74c3c'
                });
                return false;
            }

            // Build materials preview HTML
            let materialsHTML = '';
            materialsData.forEach(mat => {
                materialsHTML += `
                    <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center;">
                        <div style="text-align: left;">
                            <div style="font-weight: 600; color: #2c3e50;">${mat.name}</div>
                            <div style="font-size: 12px; color: #7f8c8d;">${mat.code}</div>
                        </div>
                        <div style="font-weight: 700; color: #27ae60;">
                            ${mat.quantity} ${mat.unit}
                        </div>
                    </div>
                `;
            });

            // Show beautiful confirmation dialog
            Swal.fire({
                icon: 'question',
                title: 'Confirm Supply Addition',
                html: `
                    <div style="text-align: left; max-width: 500px; margin: 0 auto;">
                        <!-- Supplier Info -->
                        <div style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 20px; border-radius: 12px; margin-bottom: 20px;">
                            <div style="font-size: 14px; opacity: 0.9; margin-bottom: 5px;">
                                <i class="fas fa-industry"></i> Supplier
                            </div>
                            <div style="font-size: 18px; font-weight: 700;">
                                ${supplierName}
                            </div>
                        </div>

                        <!-- Materials List -->
                        <div style="margin-bottom: 20px;">
                            <div style="font-size: 14px; font-weight: 600; color: #2c3e50; margin-bottom: 12px;">
                                <i class="fas fa-boxes"></i> Materials (${materialsData.length})
                            </div>
                            ${materialsHTML}
                        </div>

                        <!-- Info Message -->
                        <div style="background: #e8f8f5; padding: 15px; border-radius: 8px; border-left: 3px solid #1abc9c;">
                            <div style="color: #0e6655; font-size: 13px; line-height: 1.5;">
                                <i class="fas fa-info-circle"></i> Stock will be automatically updated for all materials
                            </div>
                        </div>
                    </div>
                `,
                width: '650px',
                showCancelButton: true,
                confirmButtonText: '<i class="fas fa-check"></i> Yes, Add Supply',
                cancelButtonText: '<i class="fas fa-times"></i> Cancel',
                confirmButtonColor: '#27ae60',
                cancelButtonColor: '#95a5a6',
                reverseButtons: true,
                customClass: {
                    popup: 'animated-popup'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Show loading and submit
                    Swal.fire({
                        title: 'Processing Supply...',
                        html: '<div style="padding: 20px;"><i class="fas fa-circle-notch fa-spin" style="font-size: 48px; color: #3498db;"></i></div>',
                        allowOutsideClick: false,
                        showConfirmButton: false,
                        didOpen: () => {
                            document.getElementById('supplyForm').submit();
                        }
                    });
                }
            });
        });

        // Initialize
        updateRemoveButtons();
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

        .swal2-popup {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif !important;
        }

        .swal2-confirm, .swal2-cancel {
            padding: 12px 24px !important;
            font-weight: 600 !important;
            border-radius: 8px !important;
            font-size: 14px !important;
            transition: all 0.3s ease !important;
        }

        .swal2-confirm:hover, .swal2-cancel:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2) !important;
        }
    </style>
</body>
</html>