<?php
session_start();
include('header.php');
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    die("<script>alert('System temporarily unavailable. Please try again later.'); window.location.href='raw-material-list.php';</script>");
}

if (mysqli_connect_errno()) {
    die("<script>alert('Database connection error. Please try again later.'); window.location.href='raw-material-list.php';</script>");
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// Validate raw material ID parameter
if (empty($_GET['id'])) {
    die("<script>alert('Raw material ID is required.'); window.location.href='raw-material-list.php';</script>");
}

// Validate Raw Code format before querying database
$raw_id = trim($_GET['id']);
if (!preg_match('/^[A-Z0-9\-_]{3,20}$/i', $raw_id)) {
    die("<script>alert('Invalid raw material code format.'); window.location.href='raw-material-list.php';</script>");
}

// Fetch raw material data with CALCULATED stock (same as stock-status.php)
$sql = "
SELECT
    r.raw_code,
    r.name_raw,
    r.material_type,
    r.description,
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
WHERE r.raw_code = ?
LIMIT 1
";

$stmt = mysqli_prepare($condb, $sql);

if (!$stmt) {
    error_log("Failed to prepare raw material fetch statement: " . mysqli_error($condb));
    die("<script>alert('System error. Please try again later.'); window.location.href='raw-material-list.php';</script>");
}

mysqli_stmt_bind_param($stmt, "s", $raw_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Failed to execute raw material fetch: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("<script>alert('System error. Please try again later.'); window.location.href='raw-material-list.php';</script>");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($condb);
    die("<script>alert('Raw material not found.'); window.location.href='raw-material-list.php';</script>");
}

$material = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
mysqli_close($condb);

// Validate fetched data integrity
if (empty($material['raw_code']) || empty($material['name_raw'])) {
    die("<script>alert('Invalid raw material data.'); window.location.href='raw-material-list.php';</script>");
}

// Calculate stock balance
$stock_balance = floatval($material['stock_balance']);
$total_supplied = floatval($material['total_supplied']);
$total_used = floatval($material['total_used']);

// Determine stock status
$stock_status = 'Normal';
$stock_color = '#27ae60';
if ($stock_balance <= 0) {
    $stock_status = 'Out of Stock';
    $stock_color = '#e74c3c';
} elseif ($stock_balance <= 20) {
    $stock_status = 'Low Stock';
    $stock_color = '#f39c12';
}

// Sanitize output data
$safe_material = [
    'raw_code' => htmlspecialchars($material['raw_code'], ENT_QUOTES, 'UTF-8'),
    'name_raw' => htmlspecialchars($material['name_raw'], ENT_QUOTES, 'UTF-8'),
    'material_type' => htmlspecialchars($material['material_type'], ENT_QUOTES, 'UTF-8'),
    'description' => htmlspecialchars($material['description'], ENT_QUOTES, 'UTF-8'),
    'unit' => htmlspecialchars($material['unit'] ?? 'units', ENT_QUOTES, 'UTF-8'),
    'stock_balance' => $stock_balance,
    'total_supplied' => $total_supplied,
    'total_used' => $total_used
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Raw Material - <?php echo $safe_material['name_raw']; ?></title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 700px;
            margin: 30px auto;
            padding-top: 50px;
        }

        h3 {
            text-align: center;
            color: white;
            font-size: 2.2em;
            margin-bottom: 30px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .form-container {
            background: rgba(255, 255, 255, 0.95);
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            backdrop-filter: blur(10px);
            animation: fadeIn 0.6s ease forwards;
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

        .material-info {
            background: rgba(26, 188, 156, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #1abc9c;
        }

        .material-info strong {
            color: #1abc9c;
        }

        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 12px 15px;
            margin-bottom: 25px;
            border-radius: 5px;
            font-size: 0.9em;
            color: #1565c0;
        }

        .info-box i {
            margin-right: 8px;
        }

        .stock-display {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 2px solid #dee2e6;
        }

        .stock-display .stock-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stock-display .stock-label {
            font-weight: 600;
            color: #495057;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stock-display .stock-status {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stock-display .stock-main {
            display: flex;
            align-items: baseline;
            gap: 10px;
            margin-bottom: 15px;
        }

        .stock-display .stock-value {
            font-size: 2.5em;
            font-weight: bold;
        }

        .stock-display .stock-unit {
            font-size: 1.2em;
            color: #6c757d;
            font-weight: 500;
        }

        .stock-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            padding-top: 15px;
            border-top: 2px solid #dee2e6;
        }

        .stock-detail-item {
            background: white;
            padding: 10px;
            border-radius: 6px;
            border-left: 3px solid #dee2e6;
        }

        .stock-detail-label {
            font-size: 0.75em;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .stock-detail-value {
            font-size: 1.2em;
            font-weight: 600;
            color: #2c3e50;
        }

        .stock-detail-item.supplied {
            border-left-color: #3498db;
        }

        .stock-detail-item.used {
            border-left-color: #e74c3c;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #374151;
            transition: color 0.3s ease;
        }

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            font-size: 14px;
            transition: all 0.3s ease;
            background: white;
            box-sizing: border-box;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1abc9c;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
            transform: translateY(-2px);
        }

        .form-group input.valid,
        .form-group select.valid,
        .form-group textarea.valid {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.05);
        }

        .form-group input.invalid,
        .form-group select.invalid,
        .form-group textarea.invalid {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.05);
        }

        .readonly-field {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #dee2e6;
        }

        .error-message {
            color: #dc3545;
            font-size: 12px;
            margin-top: 5px;
            display: none;
            animation: fadeInError 0.3s ease;
        }

        @keyframes fadeInError {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .success-message {
            color: #28a745;
            font-size: 12px;
            margin-top: 5px;
            display: none;
        }

        .form-note {
            font-size: 11px;
            color: #6c757d;
            margin-top: 3px;
        }

        .form-submit {
            text-align: center;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 25px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 0 5px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
        }

        .btn-primary:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            opacity: 0.6;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d, #5a6268);
            color: white;
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.3);
        }

        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }

        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #1abc9c;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 600px) {
            .container {
                margin: 15px;
            }

            .form-container {
                padding: 20px;
            }

            .btn {
                width: 100%;
                margin: 5px 0;
            }

            .stock-details {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div style="text-align: center;">
            <div class="loading-spinner"></div>
            <div style="color: white; margin-top: 15px; font-size: 16px;">Updating material...</div>
        </div>
    </div>

    <div class="container">
        <h3>Update Raw Material</h3>

        <div class="form-container">
            <div class="material-info">
                <strong>Updating:</strong> <?php echo $safe_material['name_raw']; ?> 
                (<?php echo $safe_material['raw_code']; ?>)
            </div>

            <div class="info-box">
                <i class="fas fa-info-circle"></i>
                <strong>Note:</strong> Stock cannot be edited here. Use Supply Management to adjust inventory.
            </div>

            <div class="stock-display">
                <div class="stock-header">
                    <div class="stock-label">Current Stock Balance (Calculated)</div>
                    <div class="stock-status" style="background: <?php echo $stock_color; ?>20; color: <?php echo $stock_color; ?>;">
                        <?php echo $stock_status; ?>
                    </div>
                </div>
                
                <div class="stock-main">
                    <div class="stock-value" style="color: <?php echo $stock_color; ?>;">
                        <?php echo number_format($safe_material['stock_balance'], 2); ?>
                    </div>
                    <div class="stock-unit"><?php echo $safe_material['unit']; ?></div>
                </div>

                <div class="stock-details">
                    <div class="stock-detail-item supplied">
                        <div class="stock-detail-label">Total Supplied</div>
                        <div class="stock-detail-value">
                            <?php echo number_format($safe_material['total_supplied'], 2); ?> <?php echo $safe_material['unit']; ?>
                        </div>
                    </div>
                    <div class="stock-detail-item used">
                        <div class="stock-detail-label">Total Used</div>
                        <div class="stock-detail-value">
                            <?php echo number_format($safe_material['total_used'], 2); ?> <?php echo $safe_material['unit']; ?>
                        </div>
                    </div>
                </div>

                <div class="form-note" style="margin-top: 12px; text-align: center;">
                    <i class="fas fa-calculator"></i> Balance = Supplied - Used | 
                    <i class="fas fa-sync-alt"></i> Updates in real-time
                </div>
            </div>

            <form action="raw-update-process.php" method="POST" id="updateForm">
                <!-- CSRF Protection -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="old_id" value="<?php echo $safe_material['raw_code']; ?>">
                <input type="hidden" name="unit" value="<?php echo $safe_material['unit']; ?>">

                <div class="form-group">
                    <label class="required">Raw Material Code</label>
                    <input type="text" name="id" value="<?php echo $safe_material['raw_code']; ?>" readonly class="readonly-field">
                    <div class="form-note">Material codes cannot be changed</div>
                </div>

                <div class="form-group">
                    <label for="name" class="required">Material Name</label>
                    <input type="text" name="name" id="name" value="<?php echo $safe_material['name_raw']; ?>" 
                           required maxlength="100" placeholder="Enter material name (2-100 characters)">
                    <div class="error-message" id="nameError"></div>
                    <div class="success-message" id="nameSuccess">Name looks good!</div>
                </div>

                <div class="form-group">
                    <label for="type_raw" class="required">Material Type</label>
                    <select name="type_raw" id="type_raw" required>
                        <option value="">-- Select Material Type --</option>
                        <?php
                        $types = ['Powder', 'Liquid', 'Solid', 'Chemical', 'Organic', 'Synthetic', 'Natural', 'Other'];
                        foreach ($types as $type) {
                            $selected = ($material['material_type'] == $type) ? 'selected' : '';
                            echo "<option value=\"" . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . "\" $selected>" . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . "</option>";
                        }
                        ?>
                    </select>
                    <div class="error-message" id="type_rawError"></div>
                    <div class="success-message" id="type_rawSuccess">Type selected!</div>
                </div>

                <div class="form-group">
                    <label for="description" class="required">Description</label>
                    <textarea name="description" id="description" required maxlength="500" rows="3"
                              placeholder="Enter detailed description (10-500 characters)"><?php echo $safe_material['description']; ?></textarea>
                    <div class="error-message" id="descriptionError"></div>
                    <div class="success-message" id="descriptionSuccess">Description looks good!</div>
                    <div class="form-note">Provide detailed information about the material, its properties, and usage</div>
                </div>

                <div class="form-submit">
                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>No Changes Made</button>
                    <a href="raw-material-list.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Store original values for change detection
        const originalValues = <?php echo json_encode([
            'name' => $material['name_raw'],
            'type_raw' => $material['material_type'],
            'description' => $material['description']
        ]); ?>;

        const validationStates = {
            name: true,
            type_raw: true,
            description: true
        };

        function showFieldStatus(fieldId, isValid, message = '') {
            const field = document.getElementById(fieldId);
            const errorEl = document.getElementById(fieldId + 'Error');
            const successEl = document.getElementById(fieldId + 'Success');
            
            if (!field || !errorEl || !successEl) return;
            
            field.classList.remove('valid', 'invalid');
            errorEl.style.display = 'none';
            successEl.style.display = 'none';
            
            if (isValid) {
                field.classList.add('valid');
                successEl.style.display = 'block';
            } else if (message) {
                field.classList.add('invalid');
                errorEl.textContent = message;
                errorEl.style.display = 'block';
            }
            
            validationStates[fieldId] = isValid;
            updateSubmitButton();
        }

        function updateSubmitButton() {
            const submitBtn = document.getElementById('submitBtn');
            if (!submitBtn) return;
            
            const allValid = Object.values(validationStates).every(Boolean);
            const hasChanges = checkForChanges();
            
            submitBtn.disabled = !(allValid && hasChanges);
            
            if (allValid && hasChanges) {
                submitBtn.textContent = 'Update Material';
            } else if (allValid && !hasChanges) {
                submitBtn.textContent = 'No Changes Made';
            } else {
                submitBtn.textContent = 'Fix Errors First';
            }
        }

        function checkForChanges() {
            const currentValues = {
                name: document.getElementById('name').value.trim(),
                type_raw: document.getElementById('type_raw').value,
                description: document.getElementById('description').value.trim()
            };

            return Object.keys(originalValues).some(key => 
                String(originalValues[key]) !== String(currentValues[key])
            );
        }

        // Validation functions
        function validateName() {
            const name = document.getElementById('name').value.trim();
            const nameRegex = /^[a-zA-Z0-9\s\-'\.&()]{2,100}$/;
            
            if (!name) {
                showFieldStatus('name', false, 'Material name is required.');
                return false;
            } else if (!nameRegex.test(name)) {
                showFieldStatus('name', false, 'Name must be 2-100 characters. Letters, numbers, spaces, and basic punctuation allowed.');
                return false;
            } else {
                showFieldStatus('name', true);
                return true;
            }
        }

        function validateType() {
            const type = document.getElementById('type_raw').value;
            
            if (type === '') {
                showFieldStatus('type_raw', false, 'Please select a material type.');
                return false;
            } else {
                showFieldStatus('type_raw', true);
                return true;
            }
        }

        function validateDescription() {
            const description = document.getElementById('description').value.trim();
            
            if (description.length < 10) {
                showFieldStatus('description', false, 'Description must be at least 10 characters long.');
                return false;
            } else if (description.length > 500) {
                showFieldStatus('description', false, 'Description cannot exceed 500 characters.');
                return false;
            } else {
                showFieldStatus('description', true);
                return true;
            }
        }

        function validateForm() {
            return validateName() && validateType() && validateDescription();
        }

        // Form submission handler
        document.getElementById('updateForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateForm()) {
                alert('Please fix all errors before submitting.');
                return false;
            }

            if (!checkForChanges()) {
                alert('No changes were made to update.');
                return false;
            }

            // Show loading overlay
            const loadingOverlay = document.getElementById('loadingOverlay');
            const submitBtn = document.getElementById('submitBtn');
            
            if (loadingOverlay) loadingOverlay.style.display = 'flex';
            if (submitBtn) submitBtn.disabled = true;
            
            // Submit the form
            this.submit();
        });

        // Event listeners for real-time validation
        document.getElementById('name').addEventListener('blur', validateName);
        document.getElementById('name').addEventListener('input', function() {
            if (this.value.trim().length >= 2) validateName();
            updateSubmitButton();
        });
        
        document.getElementById('type_raw').addEventListener('change', function() {
            validateType();
            updateSubmitButton();
        });
        
        document.getElementById('description').addEventListener('input', function() {
            const description = this.value.trim();
            const remaining = 500 - description.length;
            const noteEl = this.parentElement.querySelector('.form-note');
            
            if (noteEl) {
                if (remaining < 50) {
                    noteEl.style.color = remaining < 0 ? '#dc3545' : '#f39c12';
                    noteEl.textContent = `${remaining} characters remaining`;
                } else {
                    noteEl.style.color = '#6c757d';
                    noteEl.textContent = 'Provide detailed information about the material, its properties, and usage';
                }
            }
            
            if (description.length >= 10) validateDescription();
            updateSubmitButton();
        });
        document.getElementById('description').addEventListener('blur', validateDescription);

        // Prevent accidental navigation with unsaved changes
        let formSubmitted = false;
        
        window.addEventListener('beforeunload', function(e) {
            if (checkForChanges() && !formSubmitted) {
                const message = 'You have unsaved changes. Are you sure you want to leave?';
                e.returnValue = message;
                return message;
            }
        });

        document.getElementById('updateForm').addEventListener('submit', function() {
            formSubmitted = true;
        });

        // Initialize
        updateSubmitButton();

        // Auto-resize textarea
        const descriptionField = document.getElementById('description');
        if (descriptionField) {
            descriptionField.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });
        }
    </script>

</body>
</html>