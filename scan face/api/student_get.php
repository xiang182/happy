<?php
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  echo json_encode(['success'=>false,'message'=>'Only GET allowed']);
  exit();
}

try{
  $conn = getDBConnection();
  $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
  if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'Invalid id']); exit(); }

  $stmt = $conn->prepare("SELECT id, student_id, name, age, phone, ic, sex, class, subject, photo_path, created_at, updated_at FROM users WHERE id = ?");
  $stmt->execute([$id]);
  $row = $stmt->fetch();
  if(!$row){ echo json_encode(['success'=>false,'message'=>'Not found']); exit(); }

  echo json_encode(['success'=>true,'data'=>$row]);
}catch(PDOException $e){
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
}catch(Exception $e){
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
