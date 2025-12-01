<?php
// Recognition Log API
require_once '../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
    exit();
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
    $confidence = isset($input['confidence']) ? floatval($input['confidence']) : 0;
    
    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit();
    }
    
    // Connect to database
    $conn = getDBConnection();
    
    // Insert recognition log
    $stmt = $conn->prepare("
        INSERT INTO recognition_logs (user_id, confidence) 
        VALUES (?, ?)
    ");
    
    $stmt->execute([$userId, $confidence]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Recognition log saved'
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

