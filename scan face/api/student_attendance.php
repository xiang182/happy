<?php
require_once '../config/database.php';

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','POST'])) {
  echo json_encode(['success'=>false,'message'=>'Unsupported method']);
  exit();
}

try{
  $conn = getDBConnection();

  $input = $_SERVER['REQUEST_METHOD']==='POST' ? (json_decode(file_get_contents('php://input'), true) ?? []) : $_GET;
  $userId = isset($input['user_id']) ? intval($input['user_id']) : 0;
  if ($userId<=0) { echo json_encode(['success'=>false,'message'=>'Invalid user_id']); exit(); }

  $dateFrom = isset($input['from']) ? $input['from'] : null;
  $dateTo   = isset($input['to']) ? $input['to'] : null;
  $limit  = isset($input['limit']) ? max(1, min(500, intval($input['limit']))) : 50;
  $offset = isset($input['offset']) ? max(0, intval($input['offset'])) : 0;

  $where = ['a.user_id = ?'];
  $params = [$userId];
  if ($dateFrom) { $where[] = 'a.date >= ?'; $params[] = $dateFrom; }
  if ($dateTo)   { $where[] = 'a.date <= ?'; $params[] = $dateTo; }

  // Ensure optional columns exist for safety
  try { $conn->exec("ALTER TABLE attendance ADD COLUMN time_out TIME NULL"); } catch (Exception $e) {}
  try { $conn->exec("ALTER TABLE attendance ADD COLUMN status_out ENUM('on_time','early') NULL"); } catch (Exception $e) {}

  $sql = "SELECT a.id, a.date, a.class, a.subject, a.time_in, a.status, a.time_out, a.status_out
          FROM attendance a
          WHERE ".implode(' AND ', $where)." ORDER BY a.date DESC, a.time_in ASC LIMIT $limit OFFSET $offset";
  $stmt = $conn->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll();

  echo json_encode(['success'=>true,'data'=>$rows]);
}catch(PDOException $e){
  echo json_encode(['success'=>false,'message'=>'Database error: '.$e->getMessage()]);
}catch(Exception $e){
  echo json_encode(['success'=>false,'message'=>'System error: '.$e->getMessage()]);
}
