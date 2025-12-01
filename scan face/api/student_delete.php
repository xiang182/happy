<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'message'=>'Only POST allowed']);
  exit();
}

try{
  $conn = getDBConnection();
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true);
  if (!is_array($input) || empty($input)) { $input = $_POST; }

  $id = isset($input['id']) ? intval($input['id']) : 0;
  if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid id']); exit(); }

  // Optionally also delete attendance records for this user
  $stmtA = $conn->prepare("DELETE FROM attendance WHERE user_id = ?");
  try { $stmtA->execute([$id]); } catch (Exception $e) {}

  $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
  $stmt->execute([$id]);
  echo json_encode(['success'=>true,'message'=>'Student deleted']);
} catch (PDOException $e) {
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
} catch (Exception $e) {
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
