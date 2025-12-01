<?php
require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'message'=>'Method not allowed']);
  exit();
}

try{
  $conn = getDBConnection();

  // Ensure attendance table exists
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

  // Read JSON or form data
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true);
  if (!is_array($input) || empty($input)) { $input = $_POST; }

  $id = isset($input['id']) ? intval($input['id']) : 0;
  if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid id']); exit(); }

  $stmt = $conn->prepare('DELETE FROM attendance WHERE id = ?');
  $stmt->execute([$id]);

  echo json_encode(['success'=>true,'message'=>'Attendance record deleted']);
} catch (PDOException $e) {
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
