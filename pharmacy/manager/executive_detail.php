<?php
require_once '../auth/check_session.php';
requireRole('manager');
require_once '../config/db.php';
$user = getCurrentUser();
$exec_id = intval($_GET['id'] ?? 0);
if (!$exec_id) { header('Location: dashboard.php'); exit; }

$exec = $pdo->prepare("SELECT * FROM users WHERE id=? AND role='area_executive'");
$exec->execute([$exec_id]); $exec = $exec->fetch();
if (!$exec) { header('Location: dashboard.php'); exit; }

// All execs for sidebar
$allExecs = $pdo->query("SELECT id,name,region,avatar_color FROM users WHERE role='area_executive'")->fetchAll();

$year = intval($_GET['year'] ?? date('Y'));
$month = intval($_GET['month'] ?? 0);

// Stats
$totalSales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM sales WHERE user_id=? AND YEAR(sale_date)=?");
$totalSales->execute([$exec_id,$year]); $totalSales=$totalSales->fetchColumn();

$totalCalls = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE user_id=?");
$totalCalls->execute([$exec_id]); $totalCalls=$totalCalls->fetchColumn();

$totalOrders = $pdo->prepare("SELECT COUNT(*) FROM sales WHERE user_id=? AND YEAR(sale_date)=?");
$totalOrders->execute([$exec_id,$year]); $totalOrders=$totalOrders->fetchColumn();

// Sales records
$where = "WHERE s.user_id=? AND YEAR(s.sale_date)=?"; $params=[$exec_id,$year];
if ($month) { $where.=" AND MONTH(s.sale_date)=?"; $params[]=$month; }
$sales = $pdo->prepare("SELECT * FROM sales s $where ORDER BY s.sale_date DESC LIMIT 50");
$sales->execute($params); $sales=$sales->fetchAll();

// Calls
$cwhere = "WHERE c.user_id=? AND YEAR(c.call_date)=?"; $cparams=[$exec_id,$year];
if ($month) { $cwhere.=" AND MONTH(c.call_date)=?"; $cparams[]=$month; }
$calls = $pdo->prepare("SELECT * FROM calls c $cwhere ORDER BY c.call_date DESC LIMIT 50");
$calls->execute($cparams); $calls=$calls->fetchAll();

$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$callTypeIcons = ['visit'=>'fa-person-walking','phone'=>'fa-phone','online'=>'fa-video'];
$callTypeColors = ['visit'=>'#6C63FF','phone'=>'#00D4AA','online'=>'#FFB347'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($exec['name']) ?> — PharmaFlow</title>
<link rel="stylesheet" href="/pharmacy/assets/css/style.css">
<link rel="stylesheet" href="/pharmacy/assets/css/manager.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="logo">
        <div class="logo-icon"><i class="fas fa-capsules"></i></div>
        <div class="logo-text"><h2>PharmaFlow</h2><span>MANAGEMENT SYSTEM</span></div>
      </div>
    </div>
    <div class="sidebar-user">
      <div class="user-avatar" style="background:<?= $user['avatar_color'] ?>"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="user-info"><h4><?= htmlspecialchars($user['name']) ?></h4><span>Regional Manager</span></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Overview</div>
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-pie"></i>Dashboard</a>
        <a href="history.php" class="nav-item"><i class="fas fa-clock-rotate-left"></i>Sales History</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Team</div>
        <?php foreach($allExecs as $ex): ?>
        <a href="executive_detail.php?id=<?= $ex['id'] ?>" class="nav-item <?= $ex['id']==$exec_id?'active':'' ?>">
          <i class="fas fa-user-tie"></i><?= htmlspecialchars(explode(' ',$ex['name'])[0]) ?>
          <span style="font-size:10px;color:#4b5563;margin-left:auto"><?= $ex['region'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </nav>
    <div class="sidebar-footer"><a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:14px">
        <a href="dashboard.php" style="color:#6b7280;text-decoration:none"><i class="fas fa-arrow-left"></i></a>
        <div class="user-avatar" style="background:<?= $exec['avatar_color'] ?>;width:44px;height:44px;font-size:18px"><?= strtoupper(substr($exec['name'],0,1)) ?></div>
        <div>
          <h1><?= htmlspecialchars($exec['name']) ?></h1>
          <p style="font-size:13px;color:#6b7280"><i class="fas fa-map-marker-alt" style="margin-right:4px"></i><?= $exec['region'] ?></p>
        </div>
      </div>
      <div class="topbar-right">
        <select onchange="location.href='?id=<?= $exec_id ?>&year='+this.value+'&month=<?= $month ?>'" class="form-control" style="width:100px;padding:7px 10px;font-size:13px">
          <option value="2026" <?= $year==2026?'selected':'' ?>>2026</option>
          <option value="2025" <?= $year==2025?'selected':'' ?>>2025</option>
        </select>
        <select onchange="location.href='?id=<?= $exec_id ?>&year=<?= $year ?>&month='+this.value" class="form-control" style="width:110px;padding:7px 10px;font-size:13px">
          <option value="0" <?= !$month?'selected':'' ?>>All Months</option>
          <?php foreach($months as $mi=>$mn): ?>
          <option value="<?= $mi+1 ?>" <?= $month==$mi+1?'selected':'' ?>><?= $mn ?></option>
          <?php endforeach; ?>
        </select>
        <span class="badge-role"><i class="fas fa-crown" style="margin-right:5px"></i>Manager</span>
      </div>
    </div>

    <div class="content">
      <!-- KPIs -->
      <div class="kpi-grid">
        <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-indian-rupee-sign"></i></div><div class="kpi-label">Total Sales <?= $year ?></div><div class="kpi-value">₹<?= number_format($totalSales/1000,1) ?>K</div></div>
        <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-receipt"></i></div><div class="kpi-label">Transactions</div><div class="kpi-value"><?= $totalOrders ?></div></div>
        <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-phone-volume"></i></div><div class="kpi-label">Total Calls</div><div class="kpi-value"><?= $totalCalls ?></div></div>
        <div class="kpi-card"><div class="kpi-icon"><i class="fas fa-user-doctor"></i></div><div class="kpi-label">Avg per Call</div><div class="kpi-value">₹<?= $totalCalls>0?number_format($totalSales/$totalCalls,0):0 ?></div></div>
      </div>

      <!-- Charts -->
      <div class="two-col">
        <div class="chart-card">
          <div class="chart-header"><div><h3>Monthly Sales Trend</h3><p><?= $exec['name'] ?> — <?= $year ?></p></div></div>
          <canvas id="trendChart"></canvas>
        </div>
        <div class="chart-card">
          <div class="chart-header"><div><h3>Call Activity</h3><p>Monthly call count</p></div></div>
          <canvas id="callChart"></canvas>
        </div>
      </div>

      <!-- Sales Table -->
      <div class="card" style="margin-bottom:24px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
          <h3 style="font-size:16px;font-weight:700">Sales Records</h3>
          <span style="font-size:13px;color:#6b7280"><?= count($sales) ?> records</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Product</th><th>Qty</th><th>Amount</th></tr></thead>
            <tbody>
              <?php if(empty($sales)): ?>
              <tr><td colspan="4" class="empty-state"><i class="fas fa-box-open"></i>No sales records found</td></tr>
              <?php else: foreach($sales as $s): ?>
              <tr>
                <td><?= date('d M Y', strtotime($s['sale_date'])) ?></td>
                <td><strong><?= htmlspecialchars($s['product_name']) ?></strong></td>
                <td><?= $s['quantity'] ?></td>
                <td><strong style="color:#00D4AA">₹<?= number_format($s['amount']) ?></strong></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Calls Table -->
      <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px">
          <h3 style="font-size:16px;font-weight:700">Call Logs</h3>
          <span style="font-size:13px;color:#6b7280"><?= count($calls) ?> records</span>
        </div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>Date</th><th>Doctor</th><th>Clinic</th><th>Type</th><th>Notes</th></tr></thead>
            <tbody>
              <?php if(empty($calls)): ?>
              <tr><td colspan="5" class="empty-state"><i class="fas fa-phone-slash"></i>No call records found</td></tr>
              <?php else: foreach($calls as $c): ?>
              <tr>
                <td><?= date('d M Y', strtotime($c['call_date'])) ?></td>
                <td><strong><?= htmlspecialchars($c['doctor_name']) ?></strong></td>
                <td><?= htmlspecialchars($c['clinic_name']) ?></td>
                <td><span class="tag" style="background:<?= $callTypeColors[$c['call_type']] ?>22;color:<?= $callTypeColors[$c['call_type']] ?>"><i class="fas <?= $callTypeIcons[$c['call_type']] ?>"></i><?= ucfirst($c['call_type']) ?></span></td>
                <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($c['notes']) ?></td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const execId = <?= $exec_id ?>;
const year   = <?= $year ?>;
const color  = '<?= $exec['avatar_color'] ?>';

fetch(`/pharmacy/api/get_sales_data.php?year=${year}`)
.then(r=>r.json()).then(data=>{
  const ex = data.executives.find(e=>e.id==execId);
  if (!ex) return;
  const ctx = document.getElementById('trendChart').getContext('2d');
  new Chart(ctx,{
    type:'line',
    data:{labels:months,datasets:[
      {label:'Sales',data:ex.monthly,borderColor:color,backgroundColor:color+'22',fill:true,tension:0.4,pointBackgroundColor:color,pointRadius:5,borderWidth:2},
      {label:'Target',data:ex.targets,borderColor:'#4b5563',borderDash:[5,5],fill:false,tension:0,pointRadius:0,borderWidth:1.5}
    ]},
    options:{responsive:true,plugins:{legend:{labels:{color:'#9ca3af',font:{family:'Inter',size:12}}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}},y:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280',callback:v=>'₹'+v.toLocaleString()}}}}
  });
});

fetch(`/pharmacy/api/get_calls_data.php?user_id=${execId}&year=${year}`)
.then(r=>r.json()).then(data=>{
  const ctx = document.getElementById('callChart').getContext('2d');
  new Chart(ctx,{
    type:'bar',
    data:{labels:months,datasets:[{label:'Calls',data:data.monthly,backgroundColor:color+'88',borderColor:color,borderWidth:1,borderRadius:6}]},
    options:{responsive:true,plugins:{legend:{labels:{color:'#9ca3af'}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}},y:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}}}}
  });
});
</script>
</body>
</html>
