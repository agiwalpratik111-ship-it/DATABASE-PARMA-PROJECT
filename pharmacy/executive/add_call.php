<?php
require_once '../auth/check_session.php';
requireRole('area_executive');
require_once '../config/db.php';
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Log Call — PharmaFlow</title>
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
        <a href="add_sale.php" class="nav-item"><i class="fas fa-plus-circle"></i>Add Sale</a>
        <a href="add_call.php" class="nav-item active"><i class="fas fa-phone-plus"></i>Log Call</a>
      </div>
    </nav>
    <div class="sidebar-footer"><a href="/pharmacy/logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i>Sign Out</a></div>
  </aside>

  <main class="main">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px">
        <a href="dashboard.php" style="color:#6b7280;text-decoration:none;font-size:18px"><i class="fas fa-arrow-left"></i></a>
        <div><h1>Log Doctor Call</h1><p style="font-size:13px;color:#6b7280;margin-top:2px">Record a visit, phone call, or online meeting</p></div>
      </div>
      <span class="badge-role"><i class="fas fa-user-tie" style="margin-right:5px"></i>Area Executive</span>
    </div>

    <div class="content">
      <div style="max-width:700px;margin:0 auto">
        <div class="form-card">
          <h2 style="color:#f9fafb">Call Details</h2>
          <p>Log your interaction with a doctor or medical professional.</p>

          <form id="callForm">
            <!-- Call Type -->
            <div class="form-group">
              <label><i class="fas fa-tags" style="margin-right:6px;color:#6C63FF"></i>Call Type</label>
              <div class="call-type-wrap">
                <div class="call-type-opt">
                  <input type="radio" name="call_type" id="t_visit" value="visit" checked>
                  <label for="t_visit"><i class="fas fa-person-walking" style="color:#6C63FF"></i>Field Visit</label>
                </div>
                <div class="call-type-opt">
                  <input type="radio" name="call_type" id="t_phone" value="phone">
                  <label for="t_phone"><i class="fas fa-phone" style="color:#00D4AA"></i>Phone Call</label>
                </div>
                <div class="call-type-opt">
                  <input type="radio" name="call_type" id="t_online" value="online">
                  <label for="t_online"><i class="fas fa-video" style="color:#FFB347"></i>Online Meet</label>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label><i class="fas fa-user-doctor" style="margin-right:6px;color:#6C63FF"></i>Doctor Name</label>
              <input type="text" name="doctor_name" class="form-control" placeholder="e.g. Dr. Rajesh Sharma" required>
            </div>

            <div class="form-group">
              <label><i class="fas fa-hospital" style="margin-right:6px;color:#6C63FF"></i>Clinic / Hospital Name</label>
              <input type="text" name="clinic_name" class="form-control" placeholder="e.g. Apollo Clinic, Andheri" required>
            </div>

            <div class="form-group">
              <label><i class="fas fa-calendar" style="margin-right:6px;color:#6C63FF"></i>Call Date</label>
              <input type="date" name="call_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="form-group">
              <label><i class="fas fa-note-sticky" style="margin-right:6px;color:#6C63FF"></i>Notes / Outcome</label>
              <textarea name="notes" class="form-control" rows="4" placeholder="What was discussed? Any orders placed? Follow-up needed?"></textarea>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;margin-top:8px">
              <i class="fas fa-check" style="margin-right:8px"></i>Submit Call Log
            </button>
          </form>
        </div>

        <!-- Today's Calls -->
        <div class="form-card" style="margin-top:20px">
          <h2 style="color:#f9fafb;font-size:17px">Today's Calls</h2>
          <p>Calls logged today: <?= date('d M Y') ?></p>
          <?php
          $todayCalls = $pdo->prepare("SELECT * FROM calls WHERE user_id=? AND call_date=? ORDER BY created_at DESC");
          $todayCalls->execute([$user['id'], date('Y-m-d')]); $todayCalls=$todayCalls->fetchAll();
          $typeColors = ['visit'=>'#6C63FF','phone'=>'#00D4AA','online'=>'#FFB347'];
          $typeIcons  = ['visit'=>'fa-person-walking','phone'=>'fa-phone','online'=>'fa-video'];
          if(empty($todayCalls)): ?>
          <div class="empty-state" style="padding:20px"><i class="fas fa-phone-slash" style="font-size:28px"></i><p style="margin-top:8px">No calls logged today</p></div>
          <?php else: foreach($todayCalls as $c): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid rgba(255,255,255,0.05)">
            <div>
              <div style="font-size:14px;font-weight:600;color:#f9fafb"><?= htmlspecialchars($c['doctor_name']) ?></div>
              <div style="font-size:12px;color:#6b7280"><?= htmlspecialchars($c['clinic_name']) ?></div>
            </div>
            <span class="tag" style="background:<?= $typeColors[$c['call_type']] ?>22;color:<?= $typeColors[$c['call_type']] ?>">
              <i class="fas <?= $typeIcons[$c['call_type']] ?>"></i><?= ucfirst($c['call_type']) ?>
            </span>
          </div>
          <?php endforeach; endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>

<div class="toast" id="toast"></div>

<script>
document.getElementById('callForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  const formData = new FormData(this);
  formData.append('action','add_call');
  const res = await fetch('/pharmacy/api/add_record.php', {method:'POST', body:formData});
  const data = await res.json();
  if (data.success) {
    showToast('Call logged successfully! ✓', 'success');
    this.reset();
    document.getElementById('t_visit').checked = true;
    document.querySelector('input[name="call_date"]').value = new Date().toISOString().split('T')[0];
    setTimeout(()=>location.reload(), 1500);
  } else {
    showToast(data.error || 'Failed to save call', 'error');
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
