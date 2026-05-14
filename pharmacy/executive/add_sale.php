<?php
require_once '../auth/check_session.php';
requireRole('area_executive');
require_once '../config/db.php';
$user = getCurrentUser();

$products = [
    'Amoxicillin 250mg','Amoxicillin 500mg','Azithromycin 250mg','Azithromycin 500mg',
    'Paracetamol 500mg','Paracetamol 650mg','Ibuprofen 400mg','Ibuprofen 600mg',
    'Metformin 500mg','Metformin 1000mg','Atorvastatin 10mg','Atorvastatin 20mg',
    'Atorvastatin 40mg','Cetirizine 5mg','Cetirizine 10mg','Omeprazole 20mg',
    'Omeprazole 40mg','Pantoprazole 20mg','Pantoprazole 40mg','Metronidazole 200mg',
    'Metronidazole 400mg','Ciprofloxacin 500mg','Doxycycline 100mg','Losartan 50mg',
    'Amlodipine 5mg','Amlodipine 10mg','Aspirin 75mg','Clopidogrel 75mg',
    'Vitamin D3 60K','Vitamin B12 1500mcg'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Add Sale — PharmaFlow</title>
<link rel="stylesheet" href="/pharmacy/assets/css/style.css">
<link rel="stylesheet" href="/pharmacy/assets/css/executive.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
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
        <a href="my_history.php" class="nav-item"><i class="fas fa-history"></i>My History</a>
      </div>
      <div class="nav-section">
        <div class="nav-label">Log Activity</div>
        <a href="add_sale.php" class="nav-item active"><i class="fas fa-plus-circle"></i>Add Sale</a>
        <a href="add_call.php" class="nav-item"><i class="fas fa-phone-plus"></i>Log Call</a>
      </div>
    </nav>
    <div class="sidebar-footer"><a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <a href="dashboard.php" style="color:#6b7280;text-decoration:none;font-size:18px"><i class="fas fa-arrow-left"></i></a>
        <div><h1>Add New Sale</h1><p style="font-size:13px;color:#6b7280;margin-top:2px">Log a pharmacy sale transaction</p></div>
      </div>
      <span class="badge-role"><i class="fas fa-user-tie" style="margin-right:5px"></i>Area Executive</span>
    </div>

    <div class="content">
      <div style="max-width:700px;margin:0 auto">
        <div class="form-card">
          <h2 style="color:#f9fafb">Record Sale</h2>
          <p>Fill in the details below to log a new pharmacy sale.</p>

          <form id="saleForm">
            <div class="form-group">
              <label><i class="fas fa-pills" style="margin-right:6px;color:#00D4AA"></i>Product Name</label>
              <select name="product_name" id="product_name" class="form-control" required>
                <option value="">— Select Product —</option>
                <?php foreach($products as $p): ?>
                <option value="<?= $p ?>"><?= $p ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
              <div class="form-group">
                <label><i class="fas fa-hashtag" style="margin-right:6px;color:#00D4AA"></i>Quantity (Units)</label>
                <input type="number" name="quantity" id="quantity" class="form-control" min="1" placeholder="e.g. 50" required oninput="calcTotal()">
              </div>
              <div class="form-group">
                <label><i class="fas fa-indian-rupee-sign" style="margin-right:6px;color:#00D4AA"></i>Unit Price (₹)</label>
                <input type="number" name="unit_price" id="unit_price" class="form-control" min="1" step="0.01" placeholder="e.g. 250" oninput="calcTotal()">
              </div>
            </div>

            <div class="form-group">
              <label><i class="fas fa-money-bill" style="margin-right:6px;color:#00D4AA"></i>Total Amount (₹)</label>
              <input type="number" name="amount" id="amount" class="form-control" min="1" step="0.01" placeholder="Auto-calculated or enter manually" required>
            </div>

            <div class="form-group">
              <label><i class="fas fa-calendar" style="margin-right:6px;color:#00D4AA"></i>Sale Date</label>
              <input type="date" name="sale_date" id="sale_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;margin-top:8px;background:linear-gradient(135deg,#00D4AA,#10B981)">
              <i class="fas fa-check" style="margin-right:8px"></i>Submit Sale
            </button>
          </form>
        </div>

        <!-- Recent Sales Preview -->
        <div class="form-card" style="margin-top:20px">
          <h2 style="color:#f9fafb;font-size:17px">Today's Sales</h2>
          <p>Sales logged today: <?= date('d M Y') ?></p>
          <div id="todaySales">
            <?php
            $today = $pdo->prepare("SELECT * FROM sales WHERE user_id=? AND sale_date=? ORDER BY created_at DESC");
            $today->execute([$user['id'], date('Y-m-d')]); $todaySales=$today->fetchAll();
            if(empty($todaySales)): ?>
            <div class="empty-state" style="padding:20px"><i class="fas fa-box-open" style="font-size:28px"></i><p style="margin-top:8px">No sales logged today</p></div>
            <?php else: foreach($todaySales as $s): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
              <div>
                <div style="font-size:14px;font-weight:600;color:#f9fafb"><?= htmlspecialchars($s['product_name']) ?></div>
                <div style="font-size:12px;color:#6b7280">Qty: <?= $s['quantity'] ?></div>
              </div>
              <div style="font-size:15px;font-weight:700;color:#00D4AA">₹<?= number_format($s['amount']) ?></div>
            </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

<div class="toast" id="toast"></div>

<script>
function calcTotal() {
  const qty   = parseFloat(document.getElementById('quantity').value) || 0;
  const price = parseFloat(document.getElementById('unit_price').value) || 0;
  if (qty && price) document.getElementById('amount').value = (qty * price).toFixed(2);
}

document.getElementById('saleForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('action','add_sale');
  const res = await fetch('/pharmacy/api/add_record.php', {method:'POST', body:formData});
  const data = await res.json();
  if (data.success) {
    showToast('Sale recorded successfully! ✓', 'success');
    this.reset();
    document.getElementById('sale_date').value = new Date().toISOString().split('T')[0];
    setTimeout(()=>location.reload(), 1500);
  } else {
    showToast(data.error || 'Failed to save sale', 'error');
  }
});

function showToast(msg, type) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.className = 'toast '+type+' show';
  setTimeout(()=>t.classList.remove('show'), 3000);
}
</script>
</body>
</html>
