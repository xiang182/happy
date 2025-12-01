<?php
// Manual check-in by student_id (fallback when camera scan is unavailable)
require_once '../config/database.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'message'=>'Only POST requests are allowed']);
  exit();
}

try {
  $conn = getDBConnection();

  // Parse JSON or form
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true);
  if (!is_array($input) || empty($input)) { $input = $_POST; }

  $sid = isset($input['student_id']) ? trim($input['student_id']) : '';
  if ($sid === '') { echo json_encode(['success'=>false,'message'=>'student_id is required']); exit(); }

  // Ensure users.student_id column exists
  try { $conn->exec("ALTER TABLE users ADD COLUMN student_id VARCHAR(32) UNIQUE NULL AFTER id"); } catch (Exception $e) {}

  // Find user by student_id
  $stmt = $conn->prepare('SELECT id, name, class, subject FROM users WHERE student_id = ?');
  $stmt->execute([$sid]);
  $user = $stmt->fetch();
  if (!$user) { echo json_encode(['success'=>false,'message'=>'Student not found']); exit(); }

  // Ensure attendance table exists and has required columns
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
  try { $conn->exec("ALTER TABLE attendance ADD COLUMN time_out TIME NULL AFTER status"); } catch (Exception $e) {}
  try { $conn->exec("ALTER TABLE attendance ADD COLUMN status_out ENUM('on_time','early') NULL AFTER time_out"); } catch (Exception $e) {}

  // Load settings for cutoff
  $cutoff = '09:00:00';
  try {
    $conn->exec("CREATE TABLE IF NOT EXISTS attendance_settings (
      id TINYINT PRIMARY KEY,
      checkin_cutoff TIME NOT NULL DEFAULT '09:00:00',
      checkout_cutoff TIME NOT NULL DEFAULT '17:00:00',
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    $s = $conn->query("SELECT checkin_cutoff FROM attendance_settings WHERE id=1")->fetch();
    if ($s && isset($s['checkin_cutoff'])) { $cutoff = $s['checkin_cutoff']; }
  } catch (Exception $e) {}

  $nowDate = (new DateTime('now'))->format('Y-m-d');
  $nowTime = (new DateTime('now'))->format('H:i:s');
  $status = ($nowTime <= $cutoff) ? 'on_time' : 'late';

  // Insert (ignore if duplicate for date+subject)
  $ins = $conn->prepare('INSERT INTO attendance (user_id, class, subject, date, time_in, status) VALUES (?,?,?,?,?,?)');
  $created = true;
  try { $ins->execute([$user['id'], $user['class'] ?? null, $user['subject'] ?? null, $nowDate, $nowTime, $status]); }
  catch (PDOException $e) {
    if (stripos($e->getMessage(), 'Duplicate') !== false || stripos($e->getMessage(), 'duplicate') !== false) { $created = false; }
    else { throw $e; }
  }

  $stmt2 = $conn->prepare('SELECT id, user_id, class, subject, date, time_in, status FROM attendance WHERE user_id=? AND date=? ORDER BY time_in ASC LIMIT 1');
  $stmt2->execute([$user['id'], $nowDate]);
  $record = $stmt2->fetch();

  echo json_encode([
    'success'=>true,
    'message'=> $created ? 'Check-in recorded' : 'Already checked in today',
    'data'=>[
      'user'=>['id'=>$user['id'],'name'=>$user['name'],'class'=>$user['class']??null,'subject'=>$user['subject']??null],
      'attendance'=>$record
    ]
  ]);
} catch (PDOException $e) {
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
