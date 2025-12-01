<?php
// Database Connection Test Script
echo "<h1>Database Connection Test</h1>";

// Test database connection
try {
    $conn = new PDO(
        "mysql:host=localhost;dbname=face_recognition;charset=utf8mb4",
        "root",
        "",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "<p style='color: green;'>✅ Database connection successful!</p>";
    
    // Test if tables exist
    $tables = ['users', 'recognition_logs'];
    foreach ($tables as $table) {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Table '$table' exists</p>";
            
            // Display record count
            $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch();
            echo "<p style='color: blue;'>📊 Table '$table' has {$count['cnt']} record(s)</p>";
        } else {
            echo "<p style='color: red;'>❌ Table '$table' does not exist</p>";
        }
    }
    
    // If there are users, display list
    $stmt = $conn->query("SELECT id, name, age, phone, photo_path, created_at FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll();
    
    if (count($users) > 0) {
        echo "<h2>Registered Users List:</h2>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Photo</th><th>Name</th><th>Age</th><th>Phone</th><th>Registration Time</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td><img src='{$user['photo_path']}' width='50' height='50' style='border-radius: 50%;'></td>";
            echo "<td>{$user['name']}</td>";
            echo "<td>{$user['age']}</td>";
            echo "<td>{$user['phone']}</td>";
            echo "<td>{$user['created_at']}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No registered users yet</p>";
    }
    
    // Display recognition logs
    $stmt = $conn->query("
        SELECT r.*, u.name, u.phone 
        FROM recognition_logs r 
        JOIN users u ON r.user_id = u.id 
        ORDER BY r.recognition_time DESC 
        LIMIT 10
    ");
    $logs = $stmt->fetchAll();
    
    if (count($logs) > 0) {
        echo "<h2>Recent Recognition Logs:</h2>";
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>User</th><th>Phone</th><th>Confidence</th><th>Recognition Time</th></tr>";
        
        foreach ($logs as $log) {
            echo "<tr>";
            echo "<td>{$log['id']}</td>";
            echo "<td>{$log['name']}</td>";
            echo "<td>{$log['phone']}</td>";
            echo "<td>" . round($log['confidence'], 2) . "%</td>";
            echo "<td>{$log['recognition_time']}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No recognition logs yet</p>";
    }
    
    echo "<hr>";
    echo "<h2>System Information:</h2>";
    echo "<p>PHP Version: " . phpversion() . "</p>";
    echo "<p>MySQL Version: " . $conn->getAttribute(PDO::ATTR_SERVER_VERSION) . "</p>";
    echo "<p>Upload Directory: " . (is_writable('uploads/photos') ? '✅ Writable' : '❌ Not Writable') . "</p>";
    
    echo "<hr>";
    echo "<p><a href='index.html'>Home</a> | <a href='register.html'>User Registration</a> | <a href='recognize.html'>Face Recognition</a></p>";
    
} catch(PDOException $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "<p>Please check:</p>";
    echo "<ol>";
    echo "<li>MySQL service is running</li>";
    echo "<li>Database 'face_recognition' has been created</li>";
    echo "<li>database.sql has been imported</li>";
    echo "<li>Configuration in config/database.php is correct</li>";
    echo "</ol>";
}
?>
