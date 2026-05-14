<?php
require_once '../auth/check_session.php';
requireRole('area_executive');
require_once '../config/db.php';
$user = getCurrentUser();
$uid  = $user['id'];

$year  = intval($_GET['year']  ?? date('Y'));
$month = intval($_GET['month'] ?? 0);
$tab   = $_GET['tab'] ?? 'sales';

// Sales
$sw = "WHERE user_id=? AND YEAR(sale_date)=?"; $sp=[$uid,$year];
if ($month) { $sw.=" AND MONTH(sale_date)=?"; $sp[]=$month; }
$sales = $pdo->prepare("SELECT * FROM sales $sw ORDER BY sale_date DESC");
$sales->execute($sp); $sales=$sales->fetchAll();
$totalSalesAmt = array_sum(array_column($sales,'amount'));

// Calls
$cw = "WHERE user_id=? AND YEAR(call_date)=?"; $cp=[$uid,$year];
if ($month) { $cw.=" AND MONTH(call_date)=?"; $cp[]=$month; }
$calls = $pdo->prepare("SELECT * FROM calls $cw ORDER BY call_date DESC");
$calls->execute($cp); $calls=$calls->fetchAll();

$months = ['','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$typeColors = ['visit'=>'#6C63FF','phone'=>'#00D4AA','online'=>'#FFB347'];
$typeIcons  = ['visit'=>'fa-person-walking','phone'=>'fa-phone','online'=>'fa-video'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>My History — PharmaFlow</title>
<link rel="stylesheet" href="/pharmacy/assets/css/style.css">
<link rel="stylesheet" href="/pharmacy/assets/css/executive.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
.tab-bar{display:flex;gap:4px;background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.08);border-radius:12px;padding:4px;margin-bottom:24px;width:fit-content;}
.tab-btn{padding:9px 24px;border-radius:9px;font-size:14px;font-weight:600;border:none;background:transparent;color:#9ca3af;cursor:pointer;font-family:'Inter',sans-serif;transition:all .3s;}
.tab-btn.active{background:rgba(0,212,170,0.15);color:#00D4AA;}
.filter-bar{display:flex;gap:12px;align-items:center;margin-bottom:20px;flex-wrap:wrap;}
.filter-bar select{padding:9px 14px;border-radius:10px;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.1);color:#f9fafb;font-size:13px;font-family:'Inter',sans-serif;cursor:pointer;}
.filter-bar select option{background:#1a1a2e;}
.summary-bar{display:flex;gap:16px;margin-bottom:20px;flex-wrap:wrap;}
.summary-pill{padding:8px 18px;border-radius:10px;font-size:13px;font-weight:600;background:rgba(255,255,255,0.05);border:1px solid rgba(255,255,255,0.08);}
</style>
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
        <a href="dashboard.php" class="nav-item"><i class="fas fa-chart-line"></i>My Overview</a>
        <a href="my_history.php" class="nav-item active"><i class="fas fa-history"></i>My History</a>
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
      <div><h1>My History</h1><p style="font-size:13px;color:#6b7280;margin-top:2px">All your sales and call records</p></div>
      <span class="badge-role"><i class="fas fa-user-tie" style="margin-right:5px"></i>Area Executive</span>
    </div>

    <div class="content">
      <!-- Mini chart -->
      <div class="chart-card" style="margin-bottom:24px">
        <div class="chart-header"><div><h3>My Sales Trend</h3><p>Month-over-month <?= $year ?></p></div></div>
        <canvas id="histTrend" style="max-height:180px"></canvas>
      </div>

      <!-- Tabs & Filters -->
      <div class="tab-bar" id="tabs">
        <button class="tab-btn <?= $tab==='sales'?'active':'' ?>" onclick="switchTab('sales')"><i class="fas fa-receipt" style="margin-right:6px"></i>Sales</button>
        <button class="tab-btn <?= $tab==='calls'?'active':'' ?>" onclick="switchTab('calls')" id="callsTabBtn"><i class="fas fa-phone" style="margin-right:6px"></i>Calls</button>
      </div>

      <div class="filter-bar">
        <select onchange="applyFilter()" id="fYear">
          <option value="2026" <?= $year==2026?'selected':'' ?>>2026</option>
          <option value="2025" <?= $year==2025?'selected':'' ?>>2025</option>
        </select>
        <select onchange="applyFilter()" id="fMonth">
          <option value="0" <?= !$month?'selected':'' ?>>All Months</option>
          <?php for($i=1;$i<=12;$i++): ?>
          <option value="<?=$i?>" <?=$month==$i?'selected':''?>><?=$months[$i]?></option>
          <?php endfor; ?>
        </select>
        <div class="summary-pill" id="summaryPill"></div>
      </div>

      <!-- SALES TAB -->
      <div id="salesTab" style="display:<?= $tab==='sales'?'block':'none' ?>">
        <div class="summary-bar">
          <div class="summary-pill"><i class="fas fa-receipt" style="color:#00D4AA;margin-right:6px"></i><?= count($sales) ?> Transactions</div>
          <div class="summary-pill"><i class="fas fa-indian-rupee-sign" style="color:#00D4AA;margin-right:6px"></i>₹<?= number_format($totalSalesAmt) ?> Total</div>
          <div class="summary-pill"><i class="fas fa-chart-bar" style="color:#00D4AA;margin-right:6px"></i>Avg ₹<?= count($sales)>0?number_format($totalSalesAmt/count($sales)):0 ?>/sale</div>
        </div>
        <div class="card">
          <div class="table-wrap">
            <table>
              <thead><tr><th>Date</th><th>Product</th><th>Quantity</th><th>Amount</th></tr></thead>
              <tbody>
                <?php if(empty($sales)): ?>
                <tr><td colspan="4"><div class="empty-state"><i class="fas fa-box-open"></i><p>No sales found for this period</p></div></td></tr>
                <?php else: foreach($sales as $s): ?>
                <tr>
                  <td style="white-space:nowrap"><?= date('d M Y', strtotime($s['sale_date'])) ?></td>
                  <td><strong><?= htmlspecialchars($s['product_name']) ?></strong></td>
                  <td><?= number_format($s['quantity']) ?> units</td>
                  <td><strong style="color:#00D4AA">₹<?= number_format($s['amount']) ?></strong></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- CALLS TAB -->
      <div id="callsTab" id="calls" style="display:<?= $tab==='calls'?'block':'none' ?>">
        <div class="summary-bar">
          <div class="summary-pill"><i class="fas fa-phone" style="color:#6C63FF;margin-right:6px"></i><?= count($calls) ?> Total Calls</div>
          <div class="summary-pill"><i class="fas fa-person-walking" style="color:#6C63FF;margin-right:6px"></i><?= count(array_filter($calls,fn($c)=>$c['call_type']==='visit')) ?> Visits</div>
          <div class="summary-pill"><i class="fas fa-phone-volume" style="color:#00D4AA;margin-right:6px"></i><?= count(array_filter($calls,fn($c)=>$c['call_type']==='phone')) ?> Phone</div>
          <div class="summary-pill"><i class="fas fa-video" style="color:#FFB347;margin-right:6px"></i><?= count(array_filter($calls,fn($c)=>$c['call_type']==='online')) ?> Online</div>
        </div>
        <div class="card">
          <div class="table-wrap">
            <table>
              <thead><tr><th>Date</th><th>Doctor</th><th>Clinic</th><th>Type</th><th>Notes</th></tr></thead>
              <tbody>
                <?php if(empty($calls)): ?>
                <tr><td colspan="5"><div class="empty-state"><i class="fas fa-phone-slash"></i><p>No calls found for this period</p></div></td></tr>
                <?php else: foreach($calls as $c): ?>
                <tr>
                  <td style="white-space:nowrap"><?= date('d M Y', strtotime($c['call_date'])) ?></td>
                  <td><strong><?= htmlspecialchars($c['doctor_name']) ?></strong></td>
                  <td><?= htmlspecialchars($c['clinic_name']) ?></td>
                  <td><span class="tag" style="background:<?= $typeColors[$c['call_type']] ?>22;color:<?= $typeColors[$c['call_type']] ?>"><i class="fas <?= $typeIcons[$c['call_type']] ?>"></i><?= ucfirst($c['call_type']) ?></span></td>
                  <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#9ca3af"><?= htmlspecialchars($c['notes'] ?: '—') ?></td>
                </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const uid = <?= $uid ?>;
const months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

function switchTab(tab) {
  document.getElementById('salesTab').style.display = tab==='sales'?'block':'none';
  document.getElementById('callsTab').style.display = tab==='calls'?'block':'none';
  document.querySelectorAll('.tab-btn').forEach(b=>b.classList.remove('active'));
  event.target.closest('.tab-btn').classList.add('active');
}

function applyFilter() {
  const y = document.getElementById('fYear').value;
  const m = document.getElementById('fMonth').value;
  const tab = document.querySelector('.tab-btn.active').textContent.trim().toLowerCase().includes('call')?'calls':'sales';
  location.href = `my_history.php?year=${y}&month=${m}&tab=${tab}`;
}

// Trend chart
fetch(`/pharmacy/api/get_sales_data.php?year=<?= $year ?>`)
.then(r=>r.json()).then(data=>{
  const ex = data.executives.find(e=>e.id==uid);
  if (!ex) return;
  const ctx = document.getElementById('histTrend').getContext('2d');
  const color = '<?= $user['avatar_color'] ?>';
  new Chart(ctx,{
    type:'bar',
    data:{labels:months,datasets:[
      {label:'Sales',data:ex.monthly,backgroundColor:color+'66',borderColor:color,borderWidth:1,borderRadius:6},
      {label:'Target',data:ex.targets,type:'line',borderColor:'#374151',borderDash:[5,5],fill:false,pointRadius:0,borderWidth:1.5}
    ]},
    options:{responsive:true,plugins:{legend:{labels:{color:'#9ca3af',font:{family:'Inter',size:11}}}},
      scales:{x:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#6b7280'}},
              y:{grid:{color:'rgba(255,255,255,0.04)'},ticks:{color:'#6b7280',callback:v=>'₹'+v.toLocaleString()}}}}
  });
});
</script>
</body>
</html>
