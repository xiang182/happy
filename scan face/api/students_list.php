<?php
require_once '../config/database.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'])) {
  echo json_encode(['success' => false, 'message' => 'Unsupported method']);
  exit();
}

try {
  $conn = getDBConnection();

  // Ensure required columns exist
  $cols = [
    ['name'=>'ic','ddl'=>'ALTER TABLE users ADD COLUMN ic VARCHAR(100) NULL AFTER phone'],
    ['name'=>'sex','ddl'=>'ALTER TABLE users ADD COLUMN sex VARCHAR(20) NULL AFTER ic'],
    ['name'=>'class','ddl'=>'ALTER TABLE users ADD COLUMN class VARCHAR(100) NULL AFTER sex'],
    ['name'=>'subject','ddl'=>'ALTER TABLE users ADD COLUMN subject VARCHAR(100) NULL AFTER class'],
    ['name'=>'student_id','ddl'=>'ALTER TABLE users ADD COLUMN student_id VARCHAR(32) UNIQUE NULL AFTER id']
  ];
  foreach ($cols as $c) {
    $chk = $conn->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME=?");
    $chk->execute([$c['name']]);
    if ((int)$chk->fetchColumn() === 0) { try { $conn->exec($c['ddl']); } catch (Exception $e) {} }
  }

  $input = $_SERVER['REQUEST_METHOD'] === 'POST' ? (json_decode(file_get_contents('php://input'), true) ?? []) : $_GET;
  $q = isset($input['q']) ? trim($input['q']) : '';
  $limit = isset($input['limit']) ? max(1, min(500, intval($input['limit']))) : 200;
  $offset = isset($input['offset']) ? max(0, intval($input['offset'])) : 0;

  $where = '1=1';
  $params = [];
  if ($q !== '') {
    $where .= " AND (name LIKE ? OR phone LIKE ? OR ic LIKE ? OR class LIKE ? OR subject LIKE ? OR student_id LIKE ?)";
    $like = "%$q%";
    $params = array_merge($params, [$like, $like, $like, $like, $like, $like]);
  }

  $sql = "SELECT id, student_id, name, age, phone, ic, sex, class, subject, photo_path FROM users WHERE $where ORDER BY id DESC LIMIT $limit OFFSET $offset";
  $stmt = $conn->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll();

  echo json_encode(['success'=>true,'data'=>$rows]);
} catch (PDOException $e) {
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
