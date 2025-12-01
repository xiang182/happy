<?php
// Attendance Summary API (Admin)
require_once '../config/database.php';

// Accept GET for summary queries
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
    echo json_encode(['success' => false, 'message' => 'Unsupported method']);
    exit();
}

try {
    $conn = getDBConnection();

    // Ensure attendance table exists (in case check-in not called yet)
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        class VARCHAR(100) NULL,
        subject VARCHAR(100) NULL,
        date DATE NOT NULL,
        time_in TIME NOT NULL,
        status ENUM('on_time','late') NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_date_subject (user_id, date, subject),
        INDEX idx_date (date),
        INDEX idx_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Ensure users table has extended columns used by admin queries (compatible with MySQL versions)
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

    $input = $_SERVER['REQUEST_METHOD'] === 'POST'
        ? json_decode(file_get_contents('php://input'), true) ?? []
        : $_GET;

    $date = isset($input['date']) && $input['date'] !== '' ? $input['date'] : (new DateTime('now'))->format('Y-m-d');
    $class = isset($input['class']) && $input['class'] !== '' ? $input['class'] : null;
    $subject = isset($input['subject']) && $input['subject'] !== '' ? $input['subject'] : null;

    // Filters
    $filters = ['a.date = ?'];
    $params = [$date];
    $userFilters = [];
    $userParams = [];

    if ($class !== null) { $filters[] = 'a.class = ?'; $params[] = $class; $userFilters[] = 'u.class = ?'; $userParams[] = $class; }
    if ($subject !== null) { $filters[] = 'a.subject = ?'; $params[] = $subject; $userFilters[] = 'u.subject = ?'; $userParams[] = $subject; }

    $where = implode(' AND ', $filters);
    $userWhere = count($userFilters) ? ('WHERE ' . implode(' AND ', $userFilters)) : '';

    // Present (on_time)
    $sqlOnTime = "SELECT a.id AS att_id, a.user_id, a.time_in, u.name, u.ic, u.sex, u.class, u.subject
                  FROM attendance a
                  JOIN users u ON u.id = a.user_id
                  WHERE $where AND a.status = 'on_time'";
    $stmt = $conn->prepare($sqlOnTime);
    $stmt->execute($params);
    $onTime = $stmt->fetchAll();

    // Present (late)
    $sqlLate = "SELECT a.id AS att_id, a.user_id, a.time_in, u.name, u.ic, u.sex, u.class, u.subject
                FROM attendance a
                JOIN users u ON u.id = a.user_id
                WHERE $where AND a.status = 'late'";
    $stmt = $conn->prepare($sqlLate);
    $stmt->execute($params);
    $late = $stmt->fetchAll();

    // All candidate users (for absent computation)
    $sqlUsers = "SELECT u.id as user_id, u.name, u.ic, u.sex, u.class, u.subject FROM users u $userWhere";
    $stmt = $conn->prepare($sqlUsers);
    $stmt->execute($userParams);
    $allUsers = $stmt->fetchAll();

    // Attendance user ids today
    $sqlPresentIds = "SELECT DISTINCT a.user_id FROM attendance a WHERE $where";
    $stmt = $conn->prepare($sqlPresentIds);
    $stmt->execute($params);
    $presentIds = array_column($stmt->fetchAll(), 'user_id');
    $presentSet = array_fill_keys($presentIds, true);

    $absent = array_values(array_filter($allUsers, function ($u) use ($presentSet) {
        return !isset($presentSet[$u['user_id']]);
    }));

    echo json_encode([
        'success' => true,
        'message' => 'Attendance summary for ' . $date,
        'filters' => [
            'date' => $date,
            'class' => $class,
            'subject' => $subject
        ],
        'data' => [
            'on_time' => $onTime,
            'late' => $late,
            'absent' => $absent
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
