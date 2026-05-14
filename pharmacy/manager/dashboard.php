<?php
require_once '../auth/check_session.php';
requireRole('manager');
require_once '../config/db.php';
$user = getCurrentUser();

// KPI totals
$totalSales = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM sales")->fetchColumn();
$totalCalls = $pdo->query("SELECT COUNT(*) FROM calls")->fetchColumn();
$totalSalesCount = $pdo->query("SELECT COUNT(*) FROM sales")->fetchColumn();
$thisMonth = date('n'); $thisYear = date('Y');
$monthSales = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM sales WHERE MONTH(sale_date)=? AND YEAR(sale_date)=?");
$monthSales->execute([$thisMonth,$thisYear]);
$monthSales = $monthSales->fetchColumn();

// Executives
$execs = $pdo->query("SELECT id,name,region,avatar_color FROM users WHERE role='area_executive' ORDER BY id")->fetchAll();

// Per-exec totals this year
foreach ($execs as &$ex) {
    $s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total, COUNT(*) as cnt FROM sales WHERE user_id=? AND YEAR(sale_date)=?");
    $s->execute([$ex['id'], $thisYear]);
    $r = $s->fetch(); $ex['total']=$r['total']; $ex['cnt']=$r['cnt'];
    $c = $pdo->prepare("SELECT COUNT(*) FROM calls WHERE user_id=?");
    $c->execute([$ex['id']]); $ex['calls']=$c->fetchColumn();
    $t = $pdo->prepare("SELECT COALESCE(SUM(target_amount),0) FROM targets WHERE user_id=? AND year=?");
    $t->execute([$ex['id'],$thisYear]); $ex['target']=$t->fetchColumn();
    $ex['pct'] = $ex['target']>0 ? min(100,round($ex['total']/$ex['target']*100)) : 0;
}
unset($ex);
usort($execs, fn($a,$b) => $b['total'] <=> $a['total']);

$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Manager Dashboard — PharmaFlow</title>
<link rel="stylesheet" href="/pharmacy/assets/css/style.css">
<link rel="stylesheet" href="/pharmacy/assets/css/manager.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<div class="layout">
  <!-- SIDEBAR -->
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
        <a href="dashboard.php" class="nav-item active"><i class="fas fa-chart-pie"></i>Dashboard</a>
        <a href="history.php" class="nav-item"><i class="fas fa-clock-rotate-left"></i>Sales History</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Team</div>
        <?php foreach($execs as $ex): ?>
        <a href="executive_detail.php?id=<?= $ex['id'] ?>" class="nav-item">
          <i class="fas fa-user-tie"></i><?= htmlspecialchars(explode(' ',$ex['name'])[0]) ?>
          <span style="font-size:10px;color:#4b5563;margin-left:auto;"><?= $ex['region'] ?></span>
        </a>
        <?php endforeach; ?>
      </div>
    </nav>
    <div class="sidebar-footer">
      <a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">
    <div class="topbar">
      <div>
        <h1>Manager Dashboard</h1>
        <p style="font-size:13px;color:#6b7280;margin-top:2px;"><?= date('l, d F Y') ?></p>
      </div>
      <div class="topbar-right">
        <select id="yearFilter" class="form-control" style="width:110px;padding:8px 12px;font-size:13px;" onchange="loadCharts()">
          <option value="2026" selected>2026</option>
          <option value="2025">2025</option>
        </select>
        <span class="badge-role"><i class="fas fa-crown" style="margin-right:5px"></i>Manager</span>
      </div>
    </div>

    <div class="content">
      <!-- KPI CARDS -->
      <div class="kpi-grid">
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-indian-rupee-sign"></i></div>
          <div class="kpi-label">Total Revenue</div>
          <div class="kpi-value">₹<?= number_format($totalSales/100000,2) ?>L</div>
          <div class="kpi-sub">All time cumulative</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-calendar-check"></i></div>
          <div class="kpi-label">This Month Sales</div>
          <div class="kpi-value">₹<?= number_format($monthSales/1000,1) ?>K</div>
          <div class="kpi-sub"><?= date('F Y') ?></div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-phone-volume"></i></div>
          <div class="kpi-label">Total Calls</div>
          <div class="kpi-value"><?= number_format($totalCalls) ?></div>
          <div class="kpi-sub">All 3 executives</div>
        </div>
        <div class="kpi-card">
          <div class="kpi-icon"><i class="fas fa-receipt"></i></div>
          <div class="kpi-label">Total Orders</div>
          <div class="kpi-value"><?= number_format($totalSalesCount) ?></div>
          <div class="kpi-sub">Sales transactions</div>
        </div>
      </div>

      <!-- CHARTS ROW -->
      <div class="chart-grid">
        <div class="chart-card">
          <div class="chart-header">
            <div><h3>Monthly Sales Comparison</h3><p>All 3 executives — side by side</p></div>
            <div class="chart-actions">
              <button class="btn-sm active" id="btn-bar" onclick="switchChart('bar')">Bar</button>
              <button class="btn-sm" id="btn-line" onclick="switchChart('line')">Line</button>
            </div>
          </div>
          <canvas id="salesChart"></canvas>
        </div>
        <div class="chart-card">
          <div class="chart-header"><div><h3>Leaderboard</h3><p><?= date('Y') ?> Rankings</p></div></div>
          <?php foreach($execs as $i=>$ex): ?>
          <div class="lb-item">
            <div class="lb-rank r<?= $i+1 ?>"><?= $i+1 ?></div>
            <div class="user-avatar" style="background:<?= $ex['avatar_color'] ?>;width:36px;height:36px;font-size:14px"><?= strtoupper(substr($ex['name'],0,1)) ?></div>
            <div class="lb-info">
              <h4><?= htmlspecialchars(explode(' ',$ex['name'])[0]) ?></h4>
              <span><?= $ex['region'] ?> • <?= $ex['cnt'] ?> sales</span>
              <div class="progress-bar"><div class="progress-fill" style="width:<?= $ex['pct'] ?>%;background:<?= $ex['avatar_color'] ?>"></div></div>
            </div>
            <div class="lb-amount">₹<?= number_format($ex['total']/1000,1) ?>K</div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- AREA EXECUTIVE CARDS -->
      <div class="section-title">Area Executives</div>
      <div class="three-col" style="margin-bottom:28px">
        <?php foreach($execs as $ex): ?>
        <div class="exec-card">
          <div class="exec-card-header">
            <div class="user-avatar" style="background:<?= $ex['avatar_color'] ?>;width:50px;height:50px;font-size:20px"><?= strtoupper(substr($ex['name'],0,1)) ?></div>
            <div><div class="exec-name"><?= htmlspecialchars($ex['name']) ?></div><div class="exec-region"><i class="fas fa-map-marker-alt" style="margin-right:4px"></i><?= $ex['region'] ?></div></div>
          </div>
          <div class="exec-stat"><span class="exec-stat-label">Total Sales (<?= date('Y') ?>)</span><span class="exec-stat-value">₹<?= number_format($ex['total']/1000,1) ?>K</span></div>
          <div class="exec-stat"><span class="exec-stat-label">Transactions</span><span class="exec-stat-value"><?= $ex['cnt'] ?></span></div>
          <div class="exec-stat"><span class="exec-stat-label">Total Calls</span><span class="exec-stat-value"><?= $ex['calls'] ?></span></div>
          <div class="exec-stat"><span class="exec-stat-label">Target Achievement</span><span class="exec-stat-value"><?= $ex['pct'] ?>%</span></div>
          <div class="progress-bar" style="margin-top:8px"><div class="progress-fill" style="width:<?= $ex['pct'] ?>%;background:<?= $ex['avatar_color'] ?>"></div></div>
          <a href="executive_detail.php?id=<?= $ex['id'] ?>" class="btn-view"><i class="fas fa-eye"></i>View Details</a>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- CALL DISTRIBUTION CHART -->
      <div class="two-col">
        <div class="chart-card">
          <div class="chart-header"><div><h3>Call Distribution</h3><p>By type across all executives</p></div></div>
          <canvas id="callChart" style="max-height:260px"></canvas>
        </div>
        <div class="chart-card">
          <div class="chart-header"><div><h3>Revenue Share</h3><p>Each executive's contribution</p></div></div>
          <canvas id="pieChart" style="max-height:260px"></canvas>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
let salesChartObj = null;
let currentType = 'bar';
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

async function loadCharts() {
  const year = document.getElementById('yearFilter').value;
  const res = await fetch(`/pharmacy/api/get_sales_data.php?year=${year}`);
  const data = await res.json();
  renderSalesChart(data.executives, currentType);
  renderPie(data.executives);
  renderCallChart(data.executives);
}

function renderSalesChart(execs, type) {
  const ctx = document.getElementById('salesChart').getContext('2d');
  if (salesChartObj) salesChartObj.destroy();
  const datasets = execs.map(ex => ({
    label: ex.name.split(' ')[0],
    data: ex.monthly,
    backgroundColor: type==='bar' ? ex.color+'88' : 'transparent',
    borderColor: ex.color,
    borderWidth: 2,
    pointBackgroundColor: ex.color,
    pointRadius: 4,
    tension: 0.4,
    fill: type==='line',
  }));
  salesChartObj = new Chart(ctx, {
    type: type,
    data: { labels: months, datasets },
    options: {
      responsive: true, maintainAspectRatio: true,
      plugins: { legend: { labels: { color:'#9ca3af', font:{family:'Inter',size:12} } } },
      scales: {
        x: { grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#6b7280',font:{family:'Inter'}} },
        y: { grid:{color:'rgba(255,255,255,0.05)'}, ticks:{color:'#6b7280',font:{family:'Inter'},callback:v=>'₹'+v.toLocaleString()} }
      }
    }
  });
}

function renderPie(execs) {
  const ctx = document.getElementById('pieChart').getContext('2d');
  new Chart(ctx, {
    type:'doughnut',
    data:{
      labels: execs.map(e=>e.name.split(' ')[0]),
      datasets:[{data:execs.map(e=>e.total),backgroundColor:execs.map(e=>e.color),borderWidth:0,hoverOffset:8}]
    },
    options:{
      responsive:true,maintainAspectRatio:true,cutout:'65%',
      plugins:{legend:{position:'bottom',labels:{color:'#9ca3af',font:{family:'Inter',size:12},padding:16}}}
    }
  });
}

function renderCallChart(execs) {
  // Fetch call summaries
  Promise.all(execs.map(e=>fetch(`/pharmacy/api/get_calls_data.php?user_id=${e.id}&year=2026`).then(r=>r.json())))
  .then(results => {
    const ctx = document.getElementById('callChart').getContext('2d');
    const types = ['visit','phone','online'];
    const colors = ['#6C63FF','#00D4AA','#FFB347'];
    const datasets = types.map((t,i) => ({
      label: t.charAt(0).toUpperCase()+t.slice(1),
      data: execs.map((_,ei)=>results[ei].summary[t]||0),
      backgroundColor: colors[i]+'aa',
      borderColor: colors[i], borderWidth:1, borderRadius:6,
    }));
    new Chart(ctx, {
      type:'bar',
      data:{ labels:execs.map(e=>e.name.split(' ')[0]), datasets },
      options:{
        responsive:true,maintainAspectRatio:true,
        plugins:{legend:{labels:{color:'#9ca3af',font:{family:'Inter',size:12}}}},
        scales:{
          x:{stacked:true,grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}},
          y:{stacked:true,grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280'}}
        }
      }
    });
  });
}

function switchChart(type) {
  currentType = type;
  document.getElementById('btn-bar').classList.toggle('active', type==='bar');
  document.getElementById('btn-line').classList.toggle('active', type==='line');
  document.querySelectorAll('.btn-sm').forEach(b=>{
    b.style.color = b.classList.contains('active') ? '#fff' : '';
    b.style.borderColor = b.classList.contains('active') ? '#6C63FF' : '';
    b.style.background = b.classList.contains('active') ? 'rgba(108,99,255,0.2)' : '';
  });
  loadCharts();
}

loadCharts();
</script>
</body>
</html>
