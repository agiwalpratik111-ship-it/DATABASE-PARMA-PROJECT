<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(['error'=>'POST only']); exit; }
if (!isset($_SESSION['user_id'])) { echo json_encode(['error'=>'Unauthorized']); exit; }

$action = $_POST['action'] ?? '';

if ($action === 'add_sale') {
    $uid     = $_SESSION['user_id'];
    $product = trim($_POST['product_name'] ?? '');
    $qty     = intval($_POST['quantity'] ?? 0);
    $amount  = floatval($_POST['amount'] ?? 0);
    $date    = $_POST['sale_date'] ?? date('Y-m-d');
    if (!$product || !$qty || !$amount) { echo json_encode(['error'=>'Missing fields']); exit; }
    $stmt = $pdo->prepare("INSERT INTO sales (user_id,product_name,quantity,amount,sale_date) VALUES (?,?,?,?,?)");
    $stmt->execute([$uid,$product,$qty,$amount,$date]);
    echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]);

} elseif ($action === 'add_call') {
    $uid     = $_SESSION['user_id'];
    $doctor  = trim($_POST['doctor_name'] ?? '');
    $clinic  = trim($_POST['clinic_name'] ?? '');
    $type    = $_POST['call_type'] ?? 'visit';
    $notes   = trim($_POST['notes'] ?? '');
    $date    = $_POST['call_date'] ?? date('Y-m-d');
    if (!$doctor || !$clinic) { echo json_encode(['error'=>'Missing fields']); exit; }
    $stmt = $pdo->prepare("INSERT INTO calls (user_id,doctor_name,clinic_name,call_type,notes,call_date) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$uid,$doctor,$clinic,$type,$notes,$date]);
    echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]);

} elseif ($action === 'set_target') {
    if ($_SESSION['role'] !== 'manager') { echo json_encode(['error'=>'Forbidden']); exit; }
    $uid    = intval($_POST['user_id'] ?? 0);
    $month  = intval($_POST['month'] ?? 0);
    $year   = intval($_POST['year'] ?? date('Y'));
    $target = floatval($_POST['target_amount'] ?? 0);
    $stmt = $pdo->prepare("INSERT INTO targets (user_id,month,year,target_amount) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE target_amount=?");
    $stmt->execute([$uid,$month,$year,$target,$target]);
    echo json_encode(['success'=>true]);
} else {
    echo json_encode(['error'=>'Unknown action']);
}
?>
