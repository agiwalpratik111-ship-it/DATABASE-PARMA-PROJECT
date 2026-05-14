<?php
require_once '../auth/check_session.php';
requireRole('area_executive');
require_once '../config/db.php';
$user = getCurrentUser();
$uid  = $user['id'];
$thisMonth = date('n'); $thisYear = date('Y');

// KPIs
$monthSales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM sales WHERE user_id=? AND MONTH(sale_date)=? AND YEAR(sale_date)=?");
$monthSales->execute([$uid,$thisMonth,$thisYear]); $monthSales=(float)$monthSales->fetchColumn();

$yearSales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM sales WHERE user_id=? AND YEAR(sale_date)=?");
$yearSales->execute([$uid,$thisYear]); $yearSales=(float)$yearSales->fetchColumn();

$monthCalls = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE user_id=? AND MONTH(call_date)=? AND YEAR(call_date)=?");
$monthCalls->execute([$uid,$thisMonth,$thisYear]); $monthCalls=$monthCalls->fetchColumn();

$monthTarget = $pdo->prepare("SELECT COALESCE(target_amount,0) FROM targets WHERE user_id=? AND month=? AND year=?");
$monthTarget->execute([$uid,$thisMonth,$thisYear]); $monthTarget=(float)$monthTarget->fetchColumn();
$targetPct = $monthTarget>0 ? min(100,round($monthSales/$monthTarget*100)) : 0;

// Recent sales
$recentSales = $pdo->prepare("SELECT * FROM sales WHERE user_id=? ORDER BY sale_date DESC LIMIT 5");
$recentSales->execute([$uid]); $recentSales=$recentSales->fetchAll();

// Recent calls
$recentCalls = $pdo->prepare("SELECT * FROM calls WHERE user_id=? ORDER BY call_date DESC LIMIT 5");
$recentCalls->execute([$uid]); $recentCalls=$recentCalls->fetchAll();

$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$callTypeColors = ['visit'=>'#6C63FF','phone'=>'#00D4AA','online'=>'#FFB347'];
$callTypeIcons  = ['visit'=>'fa-person-walking','phone'=>'fa-phone','online'=>'fa-video'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My Dashboard — PharmaFlow</title>
<link rel="stylesheet" href="/pharmacy/assets/css/style.css">
<link rel="stylesheet" href="/pharmacy/assets/css/executive.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="sidebar-brand">
      <div class="logo">
        <div class="logo-icon"><i class="fas fa-capsules"></i></div>
        <div class="logo-text"><h2>PharmaFlow</h2><span>MY DASHBOARD</span></div>
      </div>
    </div>
    <div class="sidebar-user">
      <div class="user-avatar" style="background:<?= $user['avatar_color'] ?>"><?= strtoupper(substr($user['name'],0,1)) ?></div>
      <div class="user-info"><h4><?= htmlspecialchars($user['name']) ?></h4><span><?= htmlspecialchars($user['region']) ?></span></div>
    </div>
    <nav class="sidebar-nav">
      <div class="nav-section">
        <div class="nav-label">Dashboard</div>
        <a href="dashboard.php" class="nav-item active"><i class="fas fa-chart-line"></i>My Overview</a>
        <a href="my_history.php" class="nav-item"><i class="fas fa-history"></i>My History</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Log Activity</div>
        <a href="add_sale.php" class="nav-item"><i class="fas fa-plus-circle"></i>Add Sale</a>
        <a href="add_call.php" class="nav-item"><i class="fas fa-phone-plus"></i>Log Call</a>
      </div>
    </nav>
    <div class="sidebar-footer"><a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div>
        <h1>Welcome back, <?= htmlspecialchars(explode(' ',$user['name'])[0]) ?>! 👋</h1>
        <p style="font-size:13px;color:#6b7280;margin-top:2px"><?= date('l, d F Y') ?> • <?= htmlspecialchars($user['region']) ?></p>
      </div>
      <div class="topbar-right">
        <span class="badge-role"><i class="fas fa-user-tie" style="margin-right:5px"></i>Area Executive</span>
      </div>
    </div>

    <div class="content">
      <!-- KPI CARDS -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-calendar-day"></i></div>
          <div class="kpi-label">This Month Sales</div>
          <div class="kpi-value">₹<?= number_format($monthSales/1000,1) ?>K</div>
          <div class="kpi-sub"><?= date('F Y') ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-indian-rupee-sign"></i></div>
          <div class="kpi-label">Year Total</div>
          <div class="kpi-value">₹<?= number_format($yearSales/1000,1) ?>K</div>
          <div class="kpi-sub"><?= $thisYear ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-phone-volume"></i></div>
          <div class="kpi-label">Calls This Month</div>
          <div class="kpi-value"><?= $monthCalls ?></div>
          <div class="kpi-sub"><?= date('F') ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-bullseye"></i></div>
          <div class="kpi-label">Target Achievement</div>
          <div class="kpi-value"><?= $targetPct ?>%</div>
          <div class="kpi-sub">₹<?= number_format($monthTarget/1000,0) ?>K target</div>
          <div class="progress-bar" style="margin-top:10px"><div class="progress-fill" style="width:<?= $targetPct ?>%;background:<?= $targetPct>=100?'#00D4AA':($targetPct>=60?'#FFB347':'#FF6B6B') ?>"></div></div>
        </div>
      </div>

      <!-- CHARTS ROW -->
      <div class="chart-grid" style="margin-bottom:28px">
        <div class="chart-card">
          <div class="chart-header"><div><h3>My Monthly Sales</h3><p><?= $thisYear ?> performance</p></div></div>
          <canvas id="myTrendChart"></canvas>
        </div>
        <div class="chart-card">
          <div class="chart-header"><div><h3>Target vs Achieved</h3><p><?= date('F Y') ?></p></div></div>
          <div class="gauge-wrap">
            <canvas id="gaugeChart" style="max-height:200px"></canvas>
            <div class="gauge-pct"><?= $targetPct ?>%</div>
            <div class="gauge-label">of ₹<?= number_format($monthTarget/1000,0) ?>K target</div>
          </div>
        </div>
      </div>

      <!-- QUICK ACTIONS -->
      <div class="section-title">Quick Actions</div>
      <div class="two-col" style="margin-bottom:28px">
        <a href="add_sale.php" class="action-btn"><i class="fas fa-plus"></i><div><strong>Log New Sale</strong><br><small>Record a pharmacy sale</small></div></a>
        <a href="add_call.php" class="action-btn purple"><i class="fas fa-phone"></i><div><strong>Log Doctor Call</strong><br><small>Record a visit or call</small></div></a>
      </div>

      <!-- RECENT ACTIVITY -->
      <div class="two-col">
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h3 style="font-size:15px;font-weight:700">Recent Sales</h3>
            <a href="my_history.php" style="font-size:12px;color:#00D4AA;text-decoration:none">View all →</a>
          </div>
          <?php if(empty($recentSales)): ?>
          <div class="empty-state"><i class="fas fa-box-open"></i><p>No sales yet</p></div>
          <?php else: foreach($recentSales as $s): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
            <div>
              <div style="font-size:14px;font-weight:600;color:#f9fafb"><?= htmlspecialchars($s['product_name']) ?></div>
              <div style="font-size:12px;color:#6b7280"><?= date('d M', strtotime($s['sale_date'])) ?> • Qty: <?= $s['quantity'] ?></div>
            </div>
            <div style="font-size:15px;font-weight:700;color:#00D4AA">₹<?= number_format($s['amount']) ?></div>
          </div>
          <?php endforeach; endif; ?>
        </div>
        <div class="card">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px">
            <h3 style="font-size:15px;font-weight:700">Recent Calls</h3>
            <a href="my_history.php#calls" style="font-size:12px;color:#00D4AA;text-decoration:none">View all →</a>
          </div>
          <?php if(empty($recentCalls)): ?>
          <div class="empty-state"><i class="fas fa-phone-slash"></i><p>No calls logged yet</p></div>
          <?php else: foreach($recentCalls as $c): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
            <div>
              <div style="font-size:14px;font-weight:600;color:#f9fafb"><?= htmlspecialchars($c['doctor_name']) ?></div>
              <div style="font-size:12px;color:#6b7280"><?= htmlspecialchars($c['clinic_name']) ?> • <?= date('d M', strtotime($c['call_date'])) ?></div>
            </div>
            <span class="tag" style="background:<?= $callTypeColors[$c['call_type']] ?>22;color:<?= $callTypeColors[$c['call_type']] ?>"><i class="fas <?= $callTypeIcons[$c['call_type']] ?>"></i><?= ucfirst($c['call_type']) ?></span>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const uid = <?= $uid ?>;
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const myColor = '<?= $user['avatar_color'] ?>';

fetch(`/pharmacy/api/get_sales_data.php?year=<?= $thisYear ?>`)
.then(r=>r.json()).then(data=>{
  const ex = data.executives.find(e=>e.id==uid);
  if (!ex) return;
  const ctx = document.getElementById('myTrendChart').getContext('2d');
  new Chart(ctx,{
    type:'line',
    data:{labels:months,datasets:[
      {label:'My Sales',data:ex.monthly,borderColor:myColor,backgroundColor:myColor+'22',fill:true,tension:0.4,pointBackgroundColor:myColor,pointRadius:5,borderWidth:2},
      {label:'Target',data:ex.targets,borderColor:'#374151',borderDash:[5,5],fill:false,tension:0,pointRadius:0,borderWidth:1.5}
    ]},
    options:{responsive:true,plugins:{legend:{labels:{color:'#9ca3af',font:{family:'Inter',size:12}}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}},y:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280',callback:v=>'₹'+v.toLocaleString()}}}}
  });
});

// Gauge (doughnut)
const gCtx = document.getElementById('gaugeChart').getContext('2d');
const pct = <?= $targetPct ?>;
new Chart(gCtx, {
  type:'doughnut',
  data:{datasets:[{data:[pct, Math.max(0,100-pct)],backgroundColor:[myColor, 'rgba(255,255,255,0.06)'],borderWidth:0,circumference:270,rotation:225}]},
  options:{cutout:'75%',plugins:{legend:{display:false},tooltip:{enabled:false}}}
});
</script>
</body>
</html>
