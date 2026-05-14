<?php
session_start();
require_once 'config/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = trim($_POST['password'] ?? '');
    if ($email && $pass) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = MD5(?)");
        $stmt->execute([$email, $pass]);
        $user = $stmt->fetch();
        if ($user) {
            $_SESSION['user_id']     = $user['id'];
            $_SESSION['name']        = $user['name'];
            $_SESSION['role']        = $user['role'];
            $_SESSION['region']      = $user['region'];
            $_SESSION['avatar_color']= $user['avatar_color'];
            if ($user['role'] === 'manager') {
                header('Location: /pharmacy/manager/dashboard.php');
            } else {
                header('Location: /pharmacy/executive/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill in all fields.';
    }
}
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'manager') header('Location: /pharmacy/manager/dashboard.php');
    else header('Location: /pharmacy/executive/dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PharmaFlow — Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;}
body{font-family:'Inter',sans-serif;min-height:100vh;background:#0a0a0f;display:flex;align-items:center;justify-content:center;overflow:hidden;position:relative;}
.bg-orbs{position:fixed;inset:0;pointer-events:none;z-index:0;}
.orb{position:absolute;border-radius:50%;filter:blur(80px);animation:float 8s ease-in-out infinite;}
.orb1{width:400px;height:400px;background:rgba(108,99,255,0.25);top:-100px;left:-100px;animation-delay:0s;}
.orb2{width:350px;height:350px;background:rgba(0,212,170,0.2);bottom:-80px;right:-80px;animation-delay:-3s;}
.orb3{width:250px;height:250px;background:rgba(255,107,107,0.15);top:50%;left:50%;transform:translate(-50%,-50%);animation-delay:-5s;}
@keyframes float{0%,100%{transform:translateY(0) scale(1);}50%{transform:translateY(-30px) scale(1.05);}}
.login-wrapper{position:relative;z-index:1;width:100%;max-width:460px;padding:20px;}
.brand{text-align:center;margin-bottom:36px;}
.brand-icon{width:72px;height:72px;background:linear-gradient(135deg,#6C63FF,#00D4AA);border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:32px;color:#fff;box-shadow:0 20px 40px rgba(108,99,255,0.4);}
.brand h1{font-size:28px;font-weight:800;color:#fff;letter-spacing:-0.5px;}
.brand h1 span{background:linear-gradient(135deg,#6C63FF,#00D4AA);-webkit-background-clip:text;-webkit-text-fill-color:transparent;}
.brand p{color:#6b7280;font-size:14px;margin-top:6px;}
.card{background:rgba(255,255,255,0.04);backdrop-filter:blur(20px);border:1px solid rgba(255,255,255,0.08);border-radius:24px;padding:40px;box-shadow:0 40px 80px rgba(0,0,0,0.5);}
.card h2{font-size:22px;font-weight:700;color:#fff;margin-bottom:6px;}
.card p.sub{color:#6b7280;font-size:14px;margin-bottom:28px;}
.form-group{margin-bottom:20px;}
label{display:block;color:#9ca3af;font-size:13px;font-weight:500;margin-bottom:8px;letter-spacing:0.3px;}
.input-wrap{position:relative;}
.input-wrap i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#6b7280;font-size:15px;}
input{width:100%;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:12px;padding:13px 14px 13px 42px;color:#fff;font-size:14px;font-family:'Inter',sans-serif;outline:none;transition:all .3s;}
input:focus{border-color:#6C63FF;background:rgba(108,99,255,0.08);box-shadow:0 0 0 3px rgba(108,99,255,0.15);}
input::placeholder{color:#4b5563;}
.error-msg{background:rgba(255,107,107,0.15);border:1px solid rgba(255,107,107,0.3);border-radius:10px;padding:12px 16px;color:#FF6B6B;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px;}
.btn-login{width:100%;background:linear-gradient(135deg,#6C63FF,#5a52d5);border:none;border-radius:12px;padding:14px;color:#fff;font-size:15px;font-weight:600;font-family:'Inter',sans-serif;cursor:pointer;transition:all .3s;position:relative;overflow:hidden;}
.btn-login:hover{transform:translateY(-2px);box-shadow:0 12px 30px rgba(108,99,255,0.5);}
.btn-login:active{transform:translateY(0);}
.divider{border:none;border-top:1px solid rgba(255,255,255,0.07);margin:24px 0;}
.demo-creds{background:rgba(255,255,255,0.03);border:1px solid rgba(255,255,255,0.07);border-radius:12px;padding:16px;}
.demo-creds p{color:#6b7280;font-size:12px;margin-bottom:10px;font-weight:500;text-transform:uppercase;letter-spacing:0.5px;}
.cred-item{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.cred-item:last-child{margin-bottom:0;}
.badge{font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;}
.badge.manager{background:rgba(108,99,255,0.2);color:#a5b4fc;}
.badge.exec{background:rgba(0,212,170,0.15);color:#6ee7b7;}
.cred-item span{color:#9ca3af;font-size:12px;font-family:monospace;}
.click-fill{cursor:pointer;transition:color .2s;}
.click-fill:hover{color:#fff;}
</style>
</head>
<body>
<div class="bg-orbs">
  <div class="orb orb1"></div>
  <div class="orb orb2"></div>
  <div class="orb orb3"></div>
</div>
<div class="login-wrapper">
  <div class="brand">
    <div class="brand-icon"><i class="fas fa-capsules"></i></div>
    <h1>Pharma<span>Flow</span></h1>
    <p>Pharmacy Management System</p>
  </div>
  <div class="card">
    <h2>Welcome back</h2>
    <p class="sub">Sign in to your account to continue</p>
    <?php if($error): ?>
    <div class="error-msg"><i class="fas fa-exclamation-circle"></i><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="">
      <div class="form-group">
        <label>Email Address</label>
        <div class="input-wrap">
          <i class="fas fa-envelope"></i>
          <input type="email" name="email" id="email" placeholder="Enter your email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
      </div>
      <div class="form-group">
        <label>Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" name="password" id="password" placeholder="Enter your password" required>
        </div>
      </div>
      <button type="submit" class="btn-login"><i class="fas fa-sign-in-alt" style="margin-right:8px"></i>Sign In</button>
    </form>
    <hr class="divider">
    <div class="demo-creds">
      <p><i class="fas fa-key" style="margin-right:6px"></i>Demo Credentials (click to fill)</p>
      <div class="cred-item click-fill" onclick="fill('manager@pharma.com','manager123')">
        <span class="badge manager">Manager</span>
        <span>manager@pharma.com / manager123</span>
      </div>
      <div class="cred-item click-fill" onclick="fill('alex@pharma.com','exec123')">
        <span class="badge exec">Alex (North)</span>
        <span>alex@pharma.com / exec123</span>
      </div>
      <div class="cred-item click-fill" onclick="fill('sarah@pharma.com','exec123')">
        <span class="badge exec">Sarah (South)</span>
        <span>sarah@pharma.com / exec123</span>
      </div>
      <div class="cred-item click-fill" onclick="fill('john@pharma.com','exec123')">
        <span class="badge exec">John (East)</span>
        <span>john@pharma.com / exec123</span>
      </div>
    </div>
  </div>
</div>
<script>
function fill(e,p){document.getElementById('email').value=e;document.getElementById('password').value=p;}
</script>
</body>
</html>
