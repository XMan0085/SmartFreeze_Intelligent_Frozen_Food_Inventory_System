<?php
/**
 * Database Connection Manager
 * Secure and simple database connection handling
 * 
 * @version 2.2
 * @author FF Enterprise
 */

// Prevent direct access to this file
if (basename($_SERVER['PHP_SELF']) === 'connection.php') {
    http_response_code(403);
    die('Direct access not allowed');
}

// Start error handling
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users
ini_set('log_errors', 1);

// Database Configuration
// IMPORTANT: Move these to environment variables in production
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_DATABASE', 'ffenterprise');
define('DB_PORT', 3306);
define('DB_CHARSET', 'utf8mb4');

// Environment detection
$server_name = $_SERVER['SERVER_NAME'] ?? 'localhost';
$is_development = (
    $server_name === 'localhost' ||
    strpos($server_name, '.local') !== false ||
    strpos($server_name, '127.0.0.1') !== false
);

// In development, show errors
if ($is_development) {
    ini_set('display_errors', 1);
}

/**
 * Establish database connection with retry logic
 */
function connect_database($max_attempts = 3) {
    $attempt = 0;
    $last_error = '';
    
    while ($attempt < $max_attempts) {
        $attempt++;
        
        try {
            // Suppress connection warnings
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            
            // Create connection
            $connection = new mysqli(
                DB_HOST,
                DB_USERNAME,
                DB_PASSWORD,
                DB_DATABASE,
                DB_PORT
            );
            
            // Set charset
            if (!$connection->set_charset(DB_CHARSET)) {
                throw new Exception("Error setting charset: " . $connection->error);
            }
            
            // Set SQL mode for better security
            $connection->query("SET sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
            
            // Set timezone (Malaysia)
            $connection->query("SET time_zone = '+08:00'");
            
            // Test connection
            if (!$connection->ping()) {
                throw new Exception("Connection ping failed");
            }
            
            // Success
            if ($attempt > 1) {
                error_log("Database connected successfully on attempt $attempt");
            }
            
            return $connection;
            
        } catch (Exception $e) {
            $last_error = $e->getMessage();
            error_log("Database connection attempt $attempt failed: " . $last_error);
            
            if ($attempt < $max_attempts) {
                // Wait before retry (exponential backoff)
                sleep(pow(2, $attempt - 1));
            }
        }
    }
    
    // All attempts failed
    handle_connection_failure($last_error, $attempt);
    return null;
}

/**
 * Handle connection failure
 */
function handle_connection_failure($error_message, $attempts) {
    global $is_development;
    
    error_log("CRITICAL: Database connection failed after $attempts attempts. Error: $error_message");
    
    if ($is_development) {
        // Show detailed error in development
        http_response_code(503);
        die('
            <div style="font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; border: 2px solid #e74c3c; background: #fdf2f2; border-radius: 10px;">
                <h2 style="color: #e74c3c; margin-top: 0;">Database Connection Error</h2>
                <p><strong>Error:</strong> ' . htmlspecialchars($error_message) . '</p>
                <p><strong>Connection Attempts:</strong> ' . $attempts . '</p>
                <hr style="border: none; border-top: 1px solid #e74c3c; margin: 20px 0;">
                <h3>Configuration:</h3>
                <ul style="line-height: 1.8;">
                    <li><strong>Host:</strong> ' . htmlspecialchars(DB_HOST) . '</li>
                    <li><strong>Database:</strong> ' . htmlspecialchars(DB_DATABASE) . '</li>
                    <li><strong>Port:</strong> ' . htmlspecialchars(DB_PORT) . '</li>
                    <li><strong>Username:</strong> ' . htmlspecialchars(DB_USERNAME) . '</li>
                    <li><strong>Charset:</strong> ' . htmlspecialchars(DB_CHARSET) . '</li>
                </ul>
                <hr style="border: none; border-top: 1px solid #e74c3c; margin: 20px 0;">
                <h3>Troubleshooting Steps:</h3>
                <ol style="line-height: 1.8;">
                    <li>Check if MySQL/MariaDB server is running</li>
                    <li>Verify database credentials in connection.php</li>
                    <li>Ensure database "' . htmlspecialchars(DB_DATABASE) . '" exists</li>
                    <li>Check user permissions for database access</li>
                    <li>Review error logs for more details</li>
                </ol>
            </div>
        ');
    } else {
        // Show user-friendly error in production
        http_response_code(503);
        die('
            <div style="font-family: Arial, sans-serif; text-align: center; margin-top: 100px;">
                <h2 style="color: #e74c3c;">Service Temporarily Unavailable</h2>
                <p style="color: #7f8c8d; font-size: 1.1em;">We are experiencing technical difficulties.</p>
                <p style="color: #7f8c8d;">Please try again in a few moments.</p>
                <p style="color: #95a5a6; font-size: 0.9em; margin-top: 30px;">Error Reference: ' . uniqid('DB-') . '</p>
            </div>
        ');
    }
}

/**
 * Safe query execution with prepared statements
 */
function db_query($connection, $query, $types = '', $params = []) {
    if (!$connection || !$connection->ping()) {
        throw new Exception("Database connection not available");
    }
    
    $stmt = $connection->prepare($query);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $connection->error);
    }
    
    if (!empty($params) && !empty($types)) {
        if (!$stmt->bind_param($types, ...$params)) {
            $stmt->close();
            throw new Exception("Bind param failed: " . $stmt->error);
        }
    }
    
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception("Execute failed: " . $error);
    }
    
    return $stmt;
}

/**
 * Safe string escaping (use prepared statements instead when possible)
 */
function db_escape($connection, $string) {
    if (!$connection || !$connection->ping()) {
        return addslashes($string);
    }
    return $connection->real_escape_string($string);
}

/**
 * Get database connection info
 */
function db_get_info($connection) {
    if (!$connection || !$connection->ping()) {
        return null;
    }
    
    return [
        'server_info' => $connection->server_info,
        'host_info' => $connection->host_info,
        'protocol_version' => $connection->protocol_version,
        'charset' => $connection->character_set_name(),
        'thread_id' => $connection->thread_id
    ];
}

/**
 * Test database connection
 */
function db_test_connection($connection) {
    try {
        if (!$connection || !$connection->ping()) {
            return false;
        }
        
        $result = $connection->query("SELECT 1");
        if (!$result) {
            return false;
        }
        
        $result->free();
        return true;
        
    } catch (Exception $e) {
        error_log("Connection test failed: " . $e->getMessage());
        return false;
    }
}

// Initialize connection
$condb = connect_database();

// Verify connection is working
if (!$condb || !db_test_connection($condb)) {
    error_log("Database connection verification failed");
    handle_connection_failure("Connection verification failed", 1);
}

/**
 * Clean shutdown - close connection properly
 * FIXED: Properly handle already-closed connections
 */
register_shutdown_function(function() {
    global $condb;
    if ($condb instanceof mysqli) {
        try {
            // Use get_resource_type equivalent check for mysqli
            // Try to get thread_id - this will fail if connection is closed
            $thread_id = @$condb->thread_id;
            
            // If we got a valid thread_id, connection is still open
            if ($thread_id !== null) {
                $condb->close();
            }
        } catch (Throwable $e) {
            // Connection already closed or other error, safely ignore
            // Using Throwable catches both Exception and Error classes
        }
    }
});

/**
 * Debug mode (only accessible in development with ?db_debug=1)
 */
if ($is_development && isset($_GET['db_debug']) && $_GET['db_debug'] === '1') {
    echo '
    <div style="background: #f8f9fa; padding: 20px; margin: 20px; border: 1px solid #dee2e6; border-radius: 8px; font-family: monospace;">
        <h3 style="margin-top: 0; color: #2c3e50;">Database Debug Information</h3>
        <p><strong>Status:</strong> <span style="color: green; font-weight: bold;">Connected</span></p>
        <hr style="border: none; border-top: 1px solid #dee2e6; margin: 15px 0;">
        <h4>Connection Details:</h4>
        <table style="width: 100%; border-collapse: collapse;">
    ';
    
    $info = db_get_info($condb);
    if ($info) {
        foreach ($info as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            echo '<tr><td style="padding: 5px; border-bottom: 1px solid #eee;"><strong>' . 
                 htmlspecialchars($label) . ':</strong></td><td style="padding: 5px; border-bottom: 1px solid #eee;">' . 
                 htmlspecialchars($value) . '</td></tr>';
        }
    }
    
    echo '
        </table>
        <hr style="border: none; border-top: 1px solid #dee2e6; margin: 15px 0;">
        <p style="color: #7f8c8d; font-size: 0.9em; margin-bottom: 0;">
            <strong>Note:</strong> This debug panel is only visible in development mode.
        </p>
    </div>
    ';
}
?>