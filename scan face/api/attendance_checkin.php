<?php
// Attendance Check-in API
require_once '../config/database.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Only POST requests are allowed']);
    exit();
}

try {
    $conn = getDBConnection();

    // Parse JSON body
    $input = json_decode(file_get_contents('php://input'), true);
    $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;

    if ($userId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
        exit();
    }

    // Ensure attendance table exists
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        class VARCHAR(100) NULL,
        subject VARCHAR(100) NULL,
        date DATE NOT NULL,
        time_in TIME NOT NULL,
        status ENUM('on_time','late') NOT NULL,
        time_out TIME NULL,
        status_out ENUM('on_time','early') NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_date_subject (user_id, date, subject),
        INDEX idx_date (date),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Backfill columns if table existed without checkout fields
    try { $conn->exec("ALTER TABLE attendance ADD COLUMN time_out TIME NULL AFTER status"); } catch (Exception $e) {}
    try { $conn->exec("ALTER TABLE attendance ADD COLUMN status_out ENUM('on_time','early') NULL AFTER time_out"); } catch (Exception $e) {}

    // Ensure users table has extended columns referenced by admin/attendance
    $requiredCols = [
        ['name' => 'ic', 'ddl' => 'ALTER TABLE users ADD COLUMN ic VARCHAR(100) AFTER phone'],
        ['name' => 'sex', 'ddl' => 'ALTER TABLE users ADD COLUMN sex VARCHAR(20) AFTER ic'],
        ['name' => 'class', 'ddl' => 'ALTER TABLE users ADD COLUMN class VARCHAR(100) AFTER sex'],
        ['name' => 'subject', 'ddl' => 'ALTER TABLE users ADD COLUMN subject VARCHAR(100) AFTER class'],
    ];
    foreach ($requiredCols as $col) {
        $chk = $conn->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = ?");
        $chk->execute([$col['name']]);
        $exists = (int)$chk->fetchColumn() > 0;
        if (!$exists) {
            try { $conn->exec($col['ddl']); } catch (Exception $e) { /* ignore */ }
        }
    }

    // Fetch user info
    $stmt = $conn->prepare("SELECT id, name, class, subject FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'User not found']);
        exit();
    }

    // Determine on-time vs late using settings
    $settings = ['checkin_cutoff' => '09:00:00'];
    try {
        $conn->exec("CREATE TABLE IF NOT EXISTS attendance_settings (
            id TINYINT PRIMARY KEY,
            checkin_cutoff TIME NOT NULL DEFAULT '09:00:00',
            checkout_cutoff TIME NOT NULL DEFAULT '17:00:00',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $stmtS = $conn->prepare("SELECT checkin_cutoff FROM attendance_settings WHERE id = 1");
        $stmtS->execute();
        $rowS = $stmtS->fetch();
        if ($rowS && isset($rowS['checkin_cutoff'])) { $settings['checkin_cutoff'] = $rowS['checkin_cutoff']; }
    } catch (Exception $e) { /* ignore */ }
    $cutoff = $settings['checkin_cutoff'];
    $nowDate = (new DateTime('now'))->format('Y-m-d');
    $nowTime = (new DateTime('now'))->format('H:i:s');
    $status = ($nowTime <= $cutoff) ? 'on_time' : 'late';

    // Insert or ignore if already checked in today for this subject
    $insert = $conn->prepare("INSERT INTO attendance (user_id, class, subject, date, time_in, status) VALUES (?, ?, ?, ?, ?, ?) ");

    try {
        $insert->execute([$userId, $user['class'] ?? null, $user['subject'] ?? null, $nowDate, $nowTime, $status]);
        $created = true;
    } catch (PDOException $e) {
        // Duplicate (already checked in) -> fetch existing row
        if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), 'duplicate') !== false) {
            $created = false;
        } else {
            throw $e;
        }
    }

    // Fetch today record to return
    $stmt2 = $conn->prepare("SELECT id, user_id, class, subject, date, time_in, status FROM attendance WHERE user_id = ? AND date = ? ORDER BY time_in ASC LIMIT 1");
    $stmt2->execute([$userId, $nowDate]);
    $record = $stmt2->fetch();

    echo json_encode([
        'success' => true,
        'message' => $created ? 'Check-in recorded' : 'Already checked in today',
        'data' => [
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'class' => $user['class'] ?? null,
                'subject' => $user['subject'] ?? null,
            ],
            'attendance' => $record
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'System error: ' . $e->getMessage()
    ]);
}
