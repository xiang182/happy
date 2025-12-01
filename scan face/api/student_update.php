<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'message'=>'Only POST allowed']);
  exit();
}

try{
  $conn = getDBConnection();

  // accept JSON or form
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true);
  if (!is_array($input) || empty($input)) { $input = $_POST; }

  $id = isset($input['id']) ? intval($input['id']) : 0;
  if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid id']); exit(); }

  $fields = ['name','age','phone','ic','sex','class','subject'];
  $sets = [];
  $params = [];
  foreach ($fields as $f) {
    if (isset($input[$f])) {
      if ($f === 'age') { $sets[] = "$f = ?"; $params[] = intval($input[$f]); }
      else { $sets[] = "$f = ?"; $params[] = trim($input[$f]); }
    }
  }

  if (empty($sets)) { echo json_encode(['success'=>false,'message'=>'No fields to update']); exit(); }

  // simple validations
  if (isset($input['phone']) && !preg_match('/^[0-9]{10,15}$/', $input['phone'])) {
    echo json_encode(['success'=>false,'message'=>'Invalid phone number']);
    exit();
  }

  $sql = "UPDATE users SET ".implode(', ', $sets).", updated_at = CURRENT_TIMESTAMP WHERE id = ?";
  $params[] = $id;
  $stmt = $conn->prepare($sql);
  $stmt->execute($params);

  echo json_encode(['success'=>true,'message'=>'Student updated']);
} catch (PDOException $e) {
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
