<?php
require_once '../auth/check_session.php';
requireRole('manager');
require_once '../config/db.php';
$user = getCurrentUser();
$allExecs = $pdo->query("SELECT id,name,region,avatar_color FROM users WHERE role='area_executive'")->fetchAll();

$year = intval($_GET['year'] ?? date('Y'));
$months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

// Year-over-year monthly totals per exec
$yoy = [];
foreach([2025,2026] as $y) {
    foreach($allExecs as $ex) {
        $stmt = $pdo->prepare("SELECT MONTH(sale_date) as m, SUM(amount) as total FROM sales WHERE user_id=? AND YEAR(sale_date)=? GROUP BY m");
        $stmt->execute([$ex['id'],$y]);
        $monthly = array_fill(0,12,0);
        foreach($stmt->fetchAll() as $r) $monthly[$r['m']-1]=(float)$r['total'];
        $yoy[$y][$ex['id']] = $monthly;
    }
}

// Top products across all execs this year
$topProducts = $pdo->prepare("SELECT product_name, SUM(quantity) as qty, SUM(amount) as total FROM sales WHERE YEAR(sale_date)=? GROUP BY product_name ORDER BY total DESC LIMIT 10");
$topProducts->execute([$year]); $topProducts=$topProducts->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Sales History — PharmaFlow</title>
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
        <a href="history.php" class="nav-item active"><i class="fas fa-clock-rotate-left"></i>Sales History</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Team</div>
        <?php foreach($allExecs as $ex): ?>
        <a href="executive_detail.php?id=<?= $ex['id'] ?>" class="nav-item"><i class="fas fa-user-tie"></i><?= htmlspecialchars(explode(' ',$ex['name'])[0]) ?></a>
        <?php endforeach; ?>
      </div>
    </nav>
    <div class="sidebar-footer"><a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div><h1>Sales History</h1><p style="font-size:13px;color:#6b7280;margin-top:2px">Year-over-Year Comparison</p></div>
      <div class="topbar-right">
        <span class="badge-role"><i class="fas fa-crown" style="margin-right:5px"></i>Manager</span>
      </div>
    </div>

    <div class="content">
      <!-- YoY Comparison Charts -->
      <?php foreach($allExecs as $ex): ?>
      <div class="chart-card" style="margin-bottom:20px">
        <div class="chart-header">
          <div style="display:flex;align-items:center;gap:12px">
            <div class="user-avatar" style="background:<?= $ex['avatar_color'] ?>;width:40px;height:40px"><?= strtoupper(substr($ex['name'],0,1)) ?></div>
            <div><h3><?= htmlspecialchars($ex['name']) ?></h3><p><?= $ex['region'] ?> — 2025 vs 2026 comparison</p></div>
          </div>
        </div>
        <canvas id="yoy_<?= $ex['id'] ?>" style="max-height:200px"></canvas>
      </div>
      <?php endforeach; ?>

      <!-- Top Products -->
      <div class="chart-grid">
        <div class="chart-card">
          <div class="chart-header"><div><h3>Top Products by Revenue</h3><p><?= $year ?></p></div></div>
          <canvas id="productChart"></canvas>
        </div>
        <div class="card">
          <h3 style="font-size:16px;font-weight:700;margin-bottom:16px">Product Breakdown</h3>
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>Product</th><th>Qty</th><th>Revenue</th></tr></thead>
              <tbody>
                <?php foreach($topProducts as $i=>$p): ?>
                <tr>
                  <td style="color:#6b7280"><?= $i+1 ?></td>
                  <td><strong><?= htmlspecialchars($p['product_name']) ?></strong></td>
                  <td><?= number_format($p['qty']) ?></td>
                  <td><strong style="color:#00D4AA">₹<?= number_format($p['total']) ?></strong></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
const yoyData = <?= json_encode($yoy) ?>;
const execs   = <?= json_encode($allExecs) ?>;

execs.forEach(ex => {
  const ctx = document.getElementById('yoy_'+ex.id).getContext('2d');
  const d2025 = yoyData['2025']?.[ex.id] || Array(12).fill(0);
  const d2026 = yoyData['2026']?.[ex.id] || Array(12).fill(0);
  new Chart(ctx, {
    type:'bar',
    data:{
      labels:months,
      datasets:[
        {label:'2025',data:d2025,backgroundColor:'rgba(107,114,128,0.4)',borderColor:'#6b7280',borderWidth:1,borderRadius:4},
        {label:'2026',data:d2026,backgroundColor:ex.avatar_color+'88',borderColor:ex.avatar_color,borderWidth:1,borderRadius:4}
      ]
    },
    options:{responsive:true,maintainAspectRatio:true,
      plugins:{legend:{labels:{color:'#9ca3af',font:{family:'Inter',size:11}}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#6b7280',font:{size:11}}},
              y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#6b7280',callback:v=>'₹'+v.toLocaleString()}}}}
  });
});

// Product chart
const products = <?= json_encode($topProducts) ?>;
const pCtx = document.getElementById('productChart').getContext('2d');
const colors=['#6C63FF','#00D4AA','#FF6B6B','#FFB347','#8B5CF6','#06B6D4','#F59E0B','#10B981','#EC4899','#14B8A6'];
new Chart(pCtx, {
  type:'bar',
  data:{
    labels:products.map(p=>p.product_name.split(' ').slice(0,2).join(' ')),
    datasets:[{label:'Revenue',data:products.map(p=>p.total),backgroundColor:products.map((_,i)=>colors[i]+'99'),borderColor:products.map((_,i)=>colors[i]),borderWidth:1,borderRadius:6}]
  },
  options:{
    indexAxis:'y',responsive:true,
    plugins:{legend:{display:false}},
    scales:{x:{grid:{color:'rgba(255,255,255,0.05)'},ticks:{color:'#6b7280',callback:v=>'₹'+v.toLocaleString()}},
            y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#9ca3af',font:{size:11}}}}
  }
});
</script>
</body>
</html>
