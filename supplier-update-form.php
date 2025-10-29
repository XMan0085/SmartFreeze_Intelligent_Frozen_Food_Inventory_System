<?php
session_start();
include('header.php');
include('connection.php');

// Enhanced database connection validation
if (!$condb) {
    die("<script>alert('System temporarily unavailable. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

if (mysqli_connect_errno()) {
    die("<script>alert('Database connection error. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// Validate supplier ID parameter
if (empty($_GET['id'])) {
    die("<script>alert('Supplier ID is required.'); window.location.href='supplier-list.php';</script>");
}

// Validate supplier code format before querying database
$supplier_id = trim($_GET['id']);
if (!preg_match('/^SUP\d{3,}$/', $supplier_id)) {
    die("<script>alert('Invalid supplier code format.'); window.location.href='supplier-list.php';</script>");
}

// Fetch supplier data using prepared statement
$sql = "SELECT supplier_code, name, address, phone, supplier_type FROM supplier WHERE supplier_code = ? LIMIT 1";
$stmt = mysqli_prepare($condb, $sql);

if (!$stmt) {
    error_log("Failed to prepare supplier fetch statement: " . mysqli_error($condb));
    die("<script>alert('System error. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

mysqli_stmt_bind_param($stmt, "s", $supplier_id);

if (!mysqli_stmt_execute($stmt)) {
    error_log("Failed to execute supplier fetch: " . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    die("<script>alert('System error. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

$result = mysqli_stmt_get_result($stmt);

if (!$result || mysqli_num_rows($result) == 0) {
    mysqli_stmt_close($stmt);
    mysqli_close($condb);
    die("<script>alert('Supplier not found.'); window.location.href='supplier-list.php';</script>");
}

$supplier = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);
mysqli_close($condb);

// Validate fetched data integrity
if (empty($supplier['supplier_code']) || empty($supplier['name'])) {
    die("<script>alert('Invalid supplier data.'); window.location.href='supplier-list.php';</script>");
}

// Sanitize output data
$safe_supplier = [
    'supplier_code' => htmlspecialchars($supplier['supplier_code'], ENT_QUOTES, 'UTF-8'),
    'name' => htmlspecialchars($supplier['name'], ENT_QUOTES, 'UTF-8'),
    'address' => htmlspecialchars($supplier['address'], ENT_QUOTES, 'UTF-8'),
    'phone' => htmlspecialchars($supplier['phone'], ENT_QUOTES, 'UTF-8'),
    'supplier_type' => htmlspecialchars($supplier['supplier_type'], ENT_QUOTES, 'UTF-8')
];

// For JavaScript - use json_encode for safety
$js_supplier = [
    'name' => $supplier['name'],
    'address' => $supplier['address'],
    'phone' => $supplier['phone'],
    'supplier_type' => $supplier['supplier_type']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Supplier - <?php echo $safe_supplier['name']; ?></title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-container {
            max-width: 550px;
            margin: 30px auto;
            padding: 30px 35px;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.95);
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
        
        .form-container h3 {
            text-align: center;
            margin-bottom: 25px;
            color: #2c3e50;
            font-size: 1.8em;
            background: linear-gradient(45deg, #1abc9c, #3498db);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            border-bottom: 2px solid #1abc9c;
            padding-bottom: 15px;
        }

        .supplier-info {
            background: rgba(26, 188, 156, 0.1);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #1abc9c;
        }

        .supplier-info strong {
            color: #1abc9c;
        }
        
        .form-group {
            margin-bottom: 18px;
            position: relative;
        }
        
        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #374151;
            transition: color 0.3s ease;
        }
        
        .form-group input, 
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border-radius: 8px;
            border: 2px solid #e1e5e9;
            font-size: 14px;
            box-sizing: border-box;
            transition: all 0.3s ease;
            background: white;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #1abc9c;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
            transform: translateY(-2px);
        }

        .form-group input.valid,
        .form-group select.valid {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.05);
        }

        .form-group input.invalid,
        .form-group select.invalid {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.05);
        }
        
        .form-group input[readonly] {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
            color: #6c757d;
            cursor: not-allowed;
            border-color: #dee2e6;
        }
        
        .form-submit {
            text-align: center;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 25px;
            font-size: 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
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
        
        .required::after {
            content: " *";
            color: #dc3545;
        }

        .form-note {
            font-size: 11px;
            color: #6c757d;
            margin-top: 3px;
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

        .form-group:focus-within label {
            color: #1abc9c;
        }

        @media (max-width: 600px) {
            .form-container {
                margin: 15px;
                padding: 20px;
            }

            .btn {
                width: 100%;
                margin: 5px 0;
            }
        }
    </style>
</head>
<body>
    <div class="loading-overlay" id="loadingOverlay">
        <div style="text-align: center;">
            <div class="loading-spinner"></div>
            <div style="color: white; margin-top: 15px; font-size: 16px;">Updating supplier...</div>
        </div>
    </div>

    <div class="form-container">
        <h3>Update Supplier</h3>
        
        <div class="supplier-info">
            <strong>Updating:</strong> <?php echo $safe_supplier['name']; ?> 
            (<?php echo $safe_supplier['supplier_code']; ?>)
        </div>
        
        <form action='supplier-update-process.php' method='POST' id="updateForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="old_id" value="<?php echo $safe_supplier['supplier_code']; ?>">
            
            <div class="form-group">
                <label class="required">Supplier Code</label>
                <input type='text' name='id' value='<?php echo $safe_supplier['supplier_code']; ?>' readonly>
                <div class="form-note">Supplier codes cannot be changed</div>
            </div>

            <div class="form-group">
                <label for="name" class="required">Supplier Name</label>
                <input type='text' name='name' id='name' value='<?php echo $safe_supplier['name']; ?>' 
                       required maxlength="100" 
                       placeholder="Enter supplier name (2-100 characters)">
                <div class="error-message" id="nameError"></div>
                <div class="success-message" id="nameSuccess">Name looks good!</div>
            </div>

            <div class="form-group">
                <label for="address" class="required">Address</label>
                <input type='text' name='address' id='address' value='<?php echo $safe_supplier['address']; ?>' 
                       required maxlength="255" 
                       placeholder="Enter supplier address (5-255 characters)">
                <div class="error-message" id="addressError"></div>
                <div class="success-message" id="addressSuccess">Address looks good!</div>
            </div>

            <div class="form-group">
                <label for="phone" class="required">Phone Number</label>
                <input type='text' name='phone' id='phone' value='<?php echo $safe_supplier['phone']; ?>' 
                       required maxlength="20" 
                       placeholder="e.g., 012-3456789 or +6012-3456789">
                <div class="error-message" id="phoneError"></div>
                <div class="success-message" id="phoneSuccess">Phone format is valid!</div>
                <div class="form-note">Format: numbers, spaces, -, +, ( ) - 8 to 20 characters</div>
            </div>

            <div class="form-group">
                <label for="type" class="required">Supplier Type</label>
                <select name='type' id='type' required>
                    <option value=''>-- Select Type --</option>
                    <?php
                    $types = ['International', 'Regional', 'Local'];
                    foreach ($types as $type_option) {
                        $selected = ($supplier['supplier_type'] == $type_option) ? 'selected' : '';
                        echo "<option value='" . htmlspecialchars($type_option, ENT_QUOTES, 'UTF-8') . "' $selected>" . htmlspecialchars($type_option, ENT_QUOTES, 'UTF-8') . "</option>";
                    }
                    ?>
                </select>
                <div class="error-message" id="typeError"></div>
                <div class="success-message" id="typeSuccess">Type selected!</div>
            </div>

            <div class="form-submit">
                <button type='submit' class='btn btn-primary' id='submitBtn' disabled>No Changes Made</button>
                <a href='supplier-list.php' class='btn btn-secondary' id='cancelBtn'>Cancel</a>
            </div>
        </form>
    </div>

    <script>
        // Store original values - using JSON for safety
        const originalValues = <?php echo json_encode($js_supplier); ?>;

        const validationStates = {
            name: true,
            address: true,
            phone: true,
            type: true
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
                submitBtn.textContent = 'Update Supplier';
            } else if (allValid && !hasChanges) {
                submitBtn.textContent = 'No Changes Made';
            } else {
                submitBtn.textContent = 'Fix Errors First';
            }
        }

        function checkForChanges() {
            const currentValues = {
                name: document.getElementById('name').value.trim(),
                address: document.getElementById('address').value.trim(),
                phone: document.getElementById('phone').value.trim(),
                type: document.getElementById('type').value
            };

            return Object.keys(originalValues).some(key => 
                String(originalValues[key]) !== String(currentValues[key])
            );
        }

        function validateName() {
            const name = document.getElementById('name').value.trim();
            const nameRegex = /^[a-zA-Z0-9\s\-'\.&()]{2,100}$/;
            
            if (!name) {
                showFieldStatus('name', false, 'Supplier name is required.');
                return false;
            } else if (!nameRegex.test(name)) {
                showFieldStatus('name', false, 'Name must be 2-100 characters. Letters, numbers, spaces, and basic punctuation allowed.');
                return false;
            } else {
                showFieldStatus('name', true);
                return true;
            }
        }

        function validateAddress() {
            const address = document.getElementById('address').value.trim();
            
            if (!address) {
                showFieldStatus('address', false, 'Address is required.');
                return false;
            } else if (address.length < 5 || address.length > 255) {
                showFieldStatus('address', false, 'Address must be between 5 and 255 characters.');
                return false;
            } else {
                showFieldStatus('address', true);
                return true;
            }
        }

        function validatePhone() {
            const phone = document.getElementById('phone').value.trim();
            const phoneRegex = /^[\d\s\-+()]{8,20}$/;
            
            if (!phone) {
                showFieldStatus('phone', false, 'Phone number is required.');
                return false;
            } else if (!phoneRegex.test(phone)) {
                showFieldStatus('phone', false, 'Please enter a valid phone number (8-20 characters). Use numbers, spaces, hyphens, +, ( ).');
                return false;
            } else {
                showFieldStatus('phone', true);
                return true;
            }
        }

        function validateType() {
            const type = document.getElementById('type').value;
            
            if (type === '') {
                showFieldStatus('type', false, 'Please select a supplier type.');
                return false;
            } else {
                showFieldStatus('type', true);
                return true;
            }
        }

        function validateForm() {
            return validateName() && validateAddress() && validatePhone() && validateType();
        }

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

            const loadingOverlay = document.getElementById('loadingOverlay');
            const submitBtn = document.getElementById('submitBtn');
            
            if (loadingOverlay) loadingOverlay.style.display = 'flex';
            if (submitBtn) submitBtn.disabled = true;
            
            this.submit();
        });

        document.getElementById('name').addEventListener('blur', validateName);
        document.getElementById('name').addEventListener('input', function() {
            if (this.value.trim().length >= 2) validateName();
            updateSubmitButton();
        });
        
        document.getElementById('address').addEventListener('blur', validateAddress);
        document.getElementById('address').addEventListener('input', function() {
            if (this.value.trim().length >= 5) validateAddress();
            updateSubmitButton();
        });
        
        document.getElementById('phone').addEventListener('blur', validatePhone);
        document.getElementById('phone').addEventListener('input', function() {
            if (this.value.trim().length >= 8) validatePhone();
            updateSubmitButton();
        });
        
        document.getElementById('type').addEventListener('change', function() {
            validateType();
            updateSubmitButton();
        });

        let formSubmitted = false;
        
        // Only show warning if there are actual changes
        window.addEventListener('beforeunload', function(e) {
            if (checkForChanges() && !formSubmitted) {
                const message = 'You have unsaved changes. Are you sure you want to leave?';
                e.returnValue = message;
                return message;
            }
            // If no changes, allow navigation without warning
        });

        document.getElementById('updateForm').addEventListener('submit', function() {
            formSubmitted = true;
        });

        // Allow cancel button to work without warning when no changes
        document.getElementById('cancelBtn').addEventListener('click', function(e) {
            if (!checkForChanges()) {
                // No changes made, allow navigation without warning
                formSubmitted = true; // Prevent beforeunload warning
            }
            // Always set formSubmitted to true when cancel is clicked intentionally
            // This prevents the beforeunload warning from appearing
            formSubmitted = true;
        });
        
        updateSubmitButton();
    </script>

</body>
</html>