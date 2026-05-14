<?php
session_start();
require_once '../config/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? 'monthly';
$year = intval($_GET['year'] ?? date('Y'));

// Monthly sales per executive for the year
$stmt = $pdo->prepare("
    SELECT u.id, u.name, u.avatar_color, u.region,
           MONTH(s.sale_date) as month,
           SUM(s.amount) as total,
           COUNT(s.id) as count
    FROM users u
    LEFT JOIN sales s ON s.user_id = u.id AND YEAR(s.sale_date) = ?
    WHERE u.role = 'area_executive'
    GROUP BY u.id, u.name, u.avatar_color, u.region, MONTH(s.sale_date)
    ORDER BY u.id, month
");
$stmt->execute([$year]);
$rows = $stmt->fetchAll();

$executives = [];
$monthlyData = [];

foreach ($rows as $row) {
    $uid = $row['id'];
    if (!isset($executives[$uid])) {
        $executives[$uid] = ['id'=>$uid,'name'=>$row['name'],'color'=>$row['avatar_color'],'region'=>$row['region'],'monthly'=>array_fill(1,12,0),'monthly_count'=>array_fill(1,12,0)];
    }
    if ($row['month']) {
        $executives[$uid]['monthly'][$row['month']] = (float)$row['total'];
        $executives[$uid]['monthly_count'][$row['month']] = (int)$row['count'];
    }
}

// Total per exec
foreach ($executives as &$ex) {
    $ex['total'] = array_sum($ex['monthly']);
    $ex['monthly'] = array_values($ex['monthly']);
    $ex['monthly_count'] = array_values($ex['monthly_count']);
}
unset($ex);

// Targets
$stmt2 = $pdo->prepare("SELECT user_id, month, target_amount FROM targets WHERE year = ?");
$stmt2->execute([$year]);
$targets = [];
foreach ($stmt2->fetchAll() as $t) {
    $targets[$t['user_id']][$t['month']-1] = (float)$t['target_amount'];
}
foreach ($executives as $uid => &$ex) {
    $ex['targets'] = [];
    for ($m=0;$m<12;$m++) {
        $ex['targets'][] = $targets[$uid][$m] ?? 0;
    }
}
unset($ex);

// KPIs
$totalSales = array_sum(array_column(array_values($executives),'total'));
$totalCalls = $pdo->query("SELECT COUNT(*) FROM calls c JOIN users u ON c.user_id=u.id WHERE u.role='area_executive'")->fetchColumn();

echo json_encode(['executives'=>array_values($executives),'total_sales'=>$totalSales,'total_calls'=>$totalCalls,'year'=>$year]);
?>
