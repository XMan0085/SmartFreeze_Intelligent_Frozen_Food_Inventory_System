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

// Generate next Raw Code using prepared statement
$new_raw_code = 'RAW001'; // Default value
$result_sql = "SELECT raw_code FROM raw_material ORDER BY raw_code DESC LIMIT 1";
$result_stmt = mysqli_prepare($condb, $result_sql);

if ($result_stmt) {
    if (mysqli_stmt_execute($result_stmt)) {
        $result = mysqli_stmt_get_result($result_stmt);
        
        if ($row = mysqli_fetch_assoc($result)) {
            $last_id = $row['raw_code'];
            if (preg_match('/\d+/', $last_id, $matches)) {
                $number = (int)$matches[0] + 1;
                $new_raw_code = 'RAW' . str_pad($number, 3, '0', STR_PAD_LEFT);
            }
        }
    }
    mysqli_stmt_close($result_stmt);
}

mysqli_close($condb);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register New Raw Material</title>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 50px 20px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .form-container {
            max-width: 600px;
            margin: 30px auto;
            padding: 35px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }

        h3 {
            color: #2c3e50;
            font-size: 1.8em;
            text-align: center;
            margin-bottom: 30px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #374151;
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
            box-sizing: border-box;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #1abc9c;
            box-shadow: 0 0 0 3px rgba(26, 188, 156, 0.1);
        }

        .readonly-field {
            background: #f8f9fa !important;
            color: #6c757d;
            cursor: not-allowed;
        }

        .readonly-field:focus {
            border-color: #e1e5e9 !important;
            box-shadow: none !important;
        }

        .form-submit {
            text-align: center;
            margin-top: 30px;
        }

        .btn {
            padding: 12px 30px;
            font-size: 16px;
            font-weight: 600;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            margin: 0 5px;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1e40af;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 600px) {
            body {
                padding: 20px 10px;
            }
            .form-container {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="form-container">
        <h3>Register New Raw Material</h3>

        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>Note:</strong> All new materials start with 0 stock. Use the Supply Management system to add stock.
        </div>

        <form action='raw-signup-process.php' method='POST'>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
            
            <div class="form-group">
                <label for="id" class="required">Raw Material Code</label>
                <input type="text" id="id" name="id" value="<?= htmlspecialchars($new_raw_code) ?>" readonly class="readonly-field">
            </div>

            <div class="form-group">
                <label for="name" class="required">Material Name</label>
                <input type="text" id="name" name="name" required maxlength="100" placeholder="Enter material name">
            </div>

            <div class="form-group">
                <label for="type_raw" class="required">Material Type</label>
                <select id="type_raw" name="type_raw" required>
                    <option value="">-- Select Material Type --</option>
                    <option value="Powder">Powder</option>
                    <option value="Liquid">Liquid</option>
                    <option value="Solid">Solid</option>
                    <option value="Chemical">Chemical</option>
                    <option value="Organic">Organic</option>
                    <option value="Synthetic">Synthetic</option>
                    <option value="Natural">Natural</option>
                    <option value="Other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label for="unit" class="required">Unit of Measurement</label>
                <select id="unit" name="unit" required>
                    <option value="">-- Select Unit --</option>
                    <option value="kg">kg (Kilogram)</option>
                    <option value="g">g (Gram)</option>
                    <option value="liters">liters (Liter)</option>
                    <option value="ml">ml (Milliliter)</option>
                    <option value="pieces">pieces (Pieces)</option>
                    <option value="box">box (Box)</option>
                    <option value="bag">bag (Bag)</option>
                    <option value="units">units (Unit)</option>
                </select>
            </div>

            <div class="form-group">
                <label for="description" class="required">Description</label>
                <textarea id="description" name="description" required maxlength="500" rows="3"
                          placeholder="Enter detailed description (10-500 characters)"></textarea>
            </div>

            <div class="form-submit">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check-circle"></i> Register Material
                </button>
                <a href="raw-material-list.php" class="btn btn-secondary">
                    <i class="fas fa-times-circle"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</body>
</html>