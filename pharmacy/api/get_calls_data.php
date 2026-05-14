<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

$user_id = intval($_GET['user_id'] ?? 0);
$month   = intval($_GET['month'] ?? 0);
$year    = intval($_GET['year'] ?? date('Y'));

$where = "WHERE c.user_id = :uid";
$params = [':uid' => $user_id];
if ($month) { $where .= " AND MONTH(c.call_date) = :month"; $params[':month'] = $month; }
if ($year)  { $where .= " AND YEAR(c.call_date) = :year";  $params[':year']  = $year; }

$stmt = $pdo->prepare("SELECT c.*, u.name as exec_name FROM calls c JOIN users u ON c.user_id=u.id $where ORDER BY c.call_date DESC LIMIT 100");
$stmt->execute($params);
$calls = $stmt->fetchAll();

// Summary counts
$stmt2 = $pdo->prepare("SELECT call_type, COUNT(*) as cnt FROM calls WHERE user_id=? GROUP BY call_type");
$stmt2->execute([$user_id]);
$summary = ['visit'=>0,'phone'=>0,'online'=>0];
foreach ($stmt2->fetchAll() as $r) $summary[$r['call_type']] = (int)$r['cnt'];

// Monthly call counts for this year
$stmt3 = $pdo->prepare("SELECT MONTH(call_date) as m, COUNT(*) as cnt FROM calls WHERE user_id=? AND YEAR(call_date)=? GROUP BY m");
$stmt3->execute([$user_id, $year]);
$monthly = array_fill(0,12,0);
foreach ($stmt3->fetchAll() as $r) $monthly[$r['m']-1] = (int)$r['cnt'];

echo json_encode(['calls'=>$calls,'summary'=>$summary,'monthly'=>$monthly]);
?>
