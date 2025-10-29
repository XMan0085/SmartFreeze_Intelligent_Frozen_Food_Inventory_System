<?php
session_start();
include('header.php');
include('connection.php');

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    if (function_exists('random_bytes')) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } else {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

// Enhanced database connection validation
if (!$condb) {
    die("<script>alert('System temporarily unavailable. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

if (mysqli_connect_errno()) {
    die("<script>alert('Database connection error. Please try again later.'); window.location.href='supplier-list.php';</script>");
}

// Generate next Supplier Code using prepared statement
$new_supplier_code = 'SUP001'; // Default value
$result_sql = "SELECT supplier_code FROM supplier ORDER BY supplier_code DESC LIMIT 1";
$result_stmt = mysqli_prepare($condb, $result_sql);

if ($result_stmt) {
    if (mysqli_stmt_execute($result_stmt)) {
        $result = mysqli_stmt_get_result($result_stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            $last_id = $row['supplier_code'];
            if (preg_match('/\d+/', $last_id, $matches)) {
                $number = (int)$matches[0] + 1;
                $new_supplier_code = 'SUP' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
        }
    } else {
        error_log("Failed to execute supplier code generation query: " . mysqli_stmt_error($result_stmt));
    }
    mysqli_stmt_close($result_stmt);
} else {
    error_log("Failed to prepare supplier code generation query: " . mysqli_error($condb));
}

mysqli_close($condb);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Supplier</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 80px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-container {
            max-width: 500px;
            margin: 30px auto;
            padding: 25px 30px;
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

        .form-group input.valid {
            border-color: #28a745;
            background: rgba(40, 167, 69, 0.05);
        }

        .form-group input.invalid,
        .form-group select.invalid {
            border-color: #dc3545;
            background: rgba(220, 53, 69, 0.05);
        }

        .form-submit {
            text-align: center;
            margin-top: 25px;
        }

        .btn {
            padding: 12px 24px;
            font-size: 16px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-weight: 600;
        }

        .btn-primary {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 123, 255, 0.3);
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
            margin-left: 10px;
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

        .readonly-field {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef) !important;
            color: #6c757d;
            cursor: not-allowed;
        }

        .required::after {
            content: " *";
            color: #dc3545;
        }

        .form-note {
            font-size: 11px;
            color: #6c757d;
            margin-top: 3px;
            opacity: 0.8;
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

        .progress-bar {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            margin-bottom: 20px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #1abc9c, #3498db);
            width: 0%;
            transition: width 0.5s ease;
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

            .btn-secondary {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="loading-overlay" id="loadingOverlay">
        <div style="text-align: center;">
            <div class="loading-spinner"></div>
            <div style="color: white; margin-top: 15px; font-size: 16px;">Registering supplier...</div>
        </div>
    </div>

    <div class="form-container">
        <h3>Register New Supplier</h3>
        
        <div class="progress-bar">
            <div class="progress-fill" id="progressFill"></div>
        </div>
        
        <form action="supplier-signup-process.php" method="POST" id="supplierForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            
            <div class="form-group">
                <label for="supplier_code" class="required">Supplier Code</label>
                <input type="text" id="supplier_code" name="id" value="<?php echo htmlspecialchars($new_supplier_code, ENT_QUOTES, 'UTF-8'); ?>" 
                       readonly required class="readonly-field">
                <div class="form-note">Auto-generated supplier code</div>
            </div>

            <div class="form-group">
                <label for="name" class="required">Supplier Name</label>
                <input type="text" id="name" name="name" required maxlength="100"
                       placeholder="Enter supplier name (2-100 characters)">
                <div class="error-message" id="nameError"></div>
                <div class="success-message" id="nameSuccess">Name is available!</div>
            </div>

            <div class="form-group">
                <label for="address" class="required">Address</label>
                <input type="text" id="address" name="address" required maxlength="255"
                       placeholder="Enter supplier address (5-255 characters)">
                <div class="error-message" id="addressError"></div>
                <div class="success-message" id="addressSuccess">Address looks good!</div>
            </div>

            <div class="form-group">
                <label for="phone" class="required">Phone Number</label>
                <input type="text" id="phone" name="phone" required maxlength="20"
                       placeholder="e.g., 012-3456789 or +6012-3456789">
                <div class="error-message" id="phoneError"></div>
                <div class="success-message" id="phoneSuccess">Phone format is valid!</div>
                <div class="form-note">Format: numbers, spaces, -, +, ( ) - 8 to 20 characters</div>
            </div>

            <div class="form-group">
                <label for="type" class="required">Supplier Type</label>
                <select id="type" name="type" required>
                    <option value="">-- Select Type --</option>
                    <option value="International">International</option>
                    <option value="Regional">Regional</option>
                    <option value="Local">Local</option>
                </select>
                <div class="error-message" id="typeError"></div>
                <div class="success-message" id="typeSuccess">Type selected!</div>
            </div>

            <div class="form-submit">
                <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                    Complete All Fields
                </button>
                <button type="button" class="btn btn-secondary" onclick="window.location.href='supplier-list.php';">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <script>
        const validationStates = {
            name: false,
            address: false,
            phone: false,
            type: false
        };

        function updateProgressBar() {
            const validCount = Object.values(validationStates).filter(Boolean).length;
            const progress = (validCount / 4) * 100;
            document.getElementById('progressFill').style.width = progress + '%';
            
            const submitBtn = document.getElementById('submitBtn');
            const allValid = Object.values(validationStates).every(Boolean);
            submitBtn.disabled = !allValid;
            submitBtn.textContent = allValid ? 'Register Supplier' : 'Complete All Fields';
        }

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
            updateProgressBar();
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

        document.getElementById('supplierForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (!validateForm()) {
                alert('Please fix all errors before submitting.');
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
        });
        
        document.getElementById('address').addEventListener('blur', validateAddress);
        document.getElementById('address').addEventListener('input', function() {
            if (this.value.trim().length >= 5) validateAddress();
        });
        
        document.getElementById('phone').addEventListener('blur', validatePhone);
        document.getElementById('phone').addEventListener('input', function() {
            if (this.value.trim().length >= 8) validatePhone();
        });
        
        document.getElementById('type').addEventListener('change', validateType);

        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }

        updateProgressBar();
    </script>

</body>
</html>