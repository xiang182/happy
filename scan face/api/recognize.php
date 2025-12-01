<?php
// Face Recognition API
require_once '../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
    exit();
}

try {
    // Connect to database
    $conn = getDBConnection();
    
    // Get all users' face descriptors
    $stmt = $conn->prepare("SELECT id, name, age, phone, photo_path, face_descriptor FROM users");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo json_encode([
            'success' => false,
            'message' => 'No registered users in database'
        ]);
        exit();
    }
    
    // Return face descriptors to frontend for matching
    // Actual matching is done in frontend JavaScript, as face-api.js runs in browser
    $userDescriptors = [];
    foreach ($users as $user) {
        $userDescriptors[] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'age' => $user['age'],
            'phone' => $user['phone'],
            'photo' => $user['photo_path'],
            'descriptor' => $user['face_descriptor']
        ];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'User data retrieved successfully',
        'users' => $userDescriptors
    ]);
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'System error: ' . $e->getMessage()
    ]);
}
?>

