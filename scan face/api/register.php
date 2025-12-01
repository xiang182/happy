<?php
// User Registration API
require_once '../config/database.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
    exit();
}

try {
    // Get form data
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $age = isset($_POST['age']) ? intval($_POST['age']) : 0;
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $ic = isset($_POST['ic']) ? trim($_POST['ic']) : '';
    $sex = isset($_POST['sex']) ? trim($_POST['sex']) : '';
    $klass = isset($_POST['class']) ? trim($_POST['class']) : '';
    $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
    $faceDescriptor = isset($_POST['face_descriptor']) ? $_POST['face_descriptor'] : '';
    
    // Validate data
    if (empty($name) || empty($phone) || empty($faceDescriptor) || empty($ic) || empty($sex) || empty($klass) || empty($subject)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        exit();
    }
    
    if ($age < 1 || $age > 150) {
        echo json_encode(['success' => false, 'message' => 'Age must be between 1-150']);
        exit();
    }
    
    if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
        echo json_encode(['success' => false, 'message' => 'Invalid phone number format']);
        exit();
    }
    
    // Handle photo upload
    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['success' => false, 'message' => 'Photo upload failed']);
        exit();
    }
    
    $photo = $_FILES['photo'];
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    
    if (!in_array($photo['type'], $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Only JPG or PNG format photos are allowed']);
        exit();
    }
    
    // Create upload directory
    $uploadDir = '../uploads/photos/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $extension = pathinfo($photo['name'], PATHINFO_EXTENSION);
    $filename = uniqid('user_') . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($photo['tmp_name'], $filepath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save photo']);
        exit();
    }
    
    // Connect to database
    $conn = getDBConnection();
    
    // Check if phone number already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    
    if ($stmt->fetch()) {
        // Delete uploaded photo
        unlink($filepath);
        echo json_encode(['success' => false, 'message' => 'This phone number is already registered']);
        exit();
    }
    
    // Generate a unique student ID (fallback if not provided by form)
    $studentId = null;
    // Ensure column student_id exists before generating to avoid wasted work
    try {
        $conn->exec("ALTER TABLE users ADD COLUMN student_id VARCHAR(32) UNIQUE NULL AFTER id");
    } catch (Exception $e) { /* ignore */ }
    // Generate candidate student id and ensure uniqueness
    do {
        $studentId = 'SID' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
        $chk = $conn->prepare('SELECT 1 FROM users WHERE student_id = ?');
        $chk->execute([$studentId]);
        $exists = (bool)$chk->fetchColumn();
    } while ($exists);

    // Insert user data with extended fields; if columns missing, attempt to add them and retry
    $insertSql = "INSERT INTO users (student_id, name, age, phone, ic, sex, class, subject, photo_path, face_descriptor) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $params = [
        $studentId,
        $name,
        $age,
        $phone,
        $ic,
        $sex,
        $klass,
        $subject,
        'uploads/photos/' . $filename,
        $faceDescriptor
    ];

    try {
        $stmt = $conn->prepare($insertSql);
        $stmt->execute($params);
    } catch (PDOException $e) {
        // If columns missing, add them
        $msg = $e->getMessage();
        if (stripos($msg, 'unknown column') !== false) {
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS ic VARCHAR(100) AFTER phone");
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS sex VARCHAR(20) AFTER ic");
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS class VARCHAR(100) AFTER sex");
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS subject VARCHAR(100) AFTER class");
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS student_id VARCHAR(32) UNIQUE NULL AFTER id");
            $stmt = $conn->prepare($insertSql);
            $stmt->execute($params);
        } else {
            // rethrow if other DB error
            throw $e;
        }
    }
    
    $userId = $conn->lastInsertId();
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'user_id' => $userId,
        'data' => [
            'student_id' => $studentId,
            'name' => $name,
            'age' => $age,
            'phone' => $phone,
            'ic' => $ic,
            'sex' => $sex,
            'class' => $klass,
            'subject' => $subject,
            'photo' => 'uploads/photos/' . $filename
        ]
    ]);
    
} catch(PDOException $e) {
    // Delete uploaded file if exists
    if (isset($filepath) && file_exists($filepath)) {
        unlink($filepath);
    }
    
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

