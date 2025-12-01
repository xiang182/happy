<?php
// Attendance Settings API (Admin)
require_once '../config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    $conn = getDBConnection();

    // Ensure settings table exists
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance_settings (
        id TINYINT PRIMARY KEY,
        checkin_cutoff TIME NOT NULL DEFAULT '09:00:00',
        checkout_cutoff TIME NOT NULL DEFAULT '17:00:00',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Ensure a default row exists (id = 1)
    $stmt = $conn->prepare("SELECT COUNT(*) FROM attendance_settings WHERE id = 1");
    $stmt->execute();
    if ((int)$stmt->fetchColumn() === 0) {
        $conn->exec("INSERT INTO attendance_settings (id) VALUES (1)");
    }

    if ($method === 'GET') {
        $stmt = $conn->prepare("SELECT checkin_cutoff, checkout_cutoff FROM attendance_settings WHERE id = 1");
        $stmt->execute();
        $row = $stmt->fetch();
        echo json_encode([
            'success' => true,
            'data' => $row
        ]);
        exit();
    }

    if ($method === 'POST') {
        // Accept JSON or form data
        $raw = file_get_contents('php://input');
        $input = json_decode($raw, true);
        if (!is_array($input) || empty($input)) {
            $input = $_POST; // fallback to form-urlencoded
        }

        $in = isset($input['checkin_cutoff']) ? trim($input['checkin_cutoff']) : '';
        $out = isset($input['checkout_cutoff']) ? trim($input['checkout_cutoff']) : '';

        if ($in === '' || $out === '') {
            echo json_encode(['success' => false, 'message' => 'Both checkin_cutoff and checkout_cutoff are required (HH:MM).']);
            exit();
        }

        // Basic HH:MM or HH:MM:SS validation
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $in)) {
            echo json_encode(['success' => false, 'message' => 'Invalid time format for checkin_cutoff. Use HH:MM or HH:MM:SS']);
            exit();
        }
        if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $out)) {
            echo json_encode(['success' => false, 'message' => 'Invalid time format for checkout_cutoff. Use HH:MM or HH:MM:SS']);
            exit();
        }

        // Normalize to HH:MM:SS
        if (strlen($in) === 5) $in .= ':00';
        if (strlen($out) === 5) $out .= ':00';

        $stmt = $conn->prepare("UPDATE attendance_settings SET checkin_cutoff = ?, checkout_cutoff = ? WHERE id = 1");
        $stmt->execute([$in, $out]);

        echo json_encode(['success' => true, 'message' => 'Settings updated']);
        exit();
    }

    echo json_encode(['success' => false, 'message' => 'Unsupported method']);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'System error: ' . $e->getMessage()]);
}
