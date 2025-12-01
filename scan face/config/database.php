<?php
// Database Configuration File
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'Xiang@1234');
define('DB_NAME', 'scan_face');

// Create Database Connection
function getDBConnection() {
    try {
        $conn = new PDO(
            "mysql:host=" . DB_HOST . ";port=3307;dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        // Ensure MySQL session uses local timezone (UTC+08:00). Adjust if needed.
        try { $conn->exec("SET time_zone = '+08:00'"); } catch (Exception $e) { /* ignore */ }
        return $conn;
    } catch(PDOException $e) {
        die(json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $e->getMessage()
        ]));
    }
}

// CORS Settings
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json; charset=utf-8');

// Make PHP use local timezone consistently (UTC+08:00)
if (function_exists('date_default_timezone_set')) {
    @date_default_timezone_set('Asia/Kuala_Lumpur');
}

// Handle OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}
?>

