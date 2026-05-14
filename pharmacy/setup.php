<?php
// One-time database installer — DELETE THIS FILE AFTER SETUP
$host     = '127.0.0.1';
$port     = '3306';
$username = 'root';
$password = isset($_POST['pwd']) ? $_POST['pwd'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $username, $password,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $sql = file_get_contents(__DIR__ . '/pharmacy_db.sql');
        // Split and execute each statement
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        $count = 0;
        foreach ($statements as $stmt) {
            if (!empty($stmt)) {
                $pdo->exec($stmt);
                $count++;
            }
        }
        $success = "✅ Database imported successfully! $count statements executed.";
        // Update db.php with the working password
        $dbConfig = file_get_contents(__DIR__ . '/config/db.php');
        $dbConfig = preg_replace("/\\\$password = '.*?';/", "\$password = '" . addslashes($password) . "';", $dbConfig);
        file_put_contents(__DIR__ . '/config/db.php', $dbConfig);
    } catch (Exception $e) {
        $error = "❌ " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PharmaFlow — Database Setup</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:#0a0a0f;color:#f9fafb;display:flex;align-items:center;justify-content:center;min-height:100vh;}
.box{background:rgba(255,255,255,0.04);border:1px solid rgba(255,255,255,0.1);border-radius:20px;padding:40px;width:100%;max-width:480px;}
h1{font-size:24px;font-weight:700;margin-bottom:6px;}
p{color:#9ca3af;font-size:14px;margin-bottom:24px;}
label{display:block;font-size:13px;color:#9ca3af;margin-bottom:8px;}
input{width:100%;background:rgba(255,255,255,0.06);border:1px solid rgba(255,255,255,0.1);border-radius:10px;padding:12px;color:#fff;font-size:14px;font-family:'Inter',sans-serif;outline:none;margin-bottom:16px;}
button{width:100%;background:linear-gradient(135deg,#6C63FF,#00D4AA);border:none;border-radius:10px;padding:13px;color:#fff;font-size:15px;font-weight:600;cursor:pointer;font-family:'Inter',sans-serif;}
.msg{padding:14px;border-radius:10px;margin-bottom:20px;font-size:14px;font-weight:600;}
.msg.ok{background:rgba(0,212,170,0.15);border:1px solid rgba(0,212,170,0.3);color:#6ee7b7;}
.msg.err{background:rgba(255,107,107,0.15);border:1px solid rgba(255,107,107,0.3);color:#fca5a5;}
.goto{display:block;text-align:center;margin-top:16px;color:#6C63FF;text-decoration:none;font-size:14px;font-weight:600;}
.info{background:rgba(108,99,255,0.1);border:1px solid rgba(108,99,255,0.2);border-radius:10px;padding:14px;margin-bottom:20px;font-size:13px;color:#a5b4fc;}
.info strong{display:block;margin-bottom:4px;}
</style>
</head>
<body>
<div class="box">
  <h1>🗄️ Database Setup</h1>
  <p>This will create the <strong>pharmacy_db</strong> database and import all tables and sample data.</p>

  <?php if (!empty($success)): ?>
    <div class="msg ok"><?= $success ?></div>
    <div class="info"><strong>✅ Setup Complete!</strong>Your database is ready. Click below to open the application.</div>
    <a href="/pharmacy/index.php" class="goto">→ Open PharmaFlow</a>
    <p style="text-align:center;margin-top:12px;font-size:12px;color:#4b5563">Remember to delete <code>setup.php</code> after testing!</p>
  <?php elseif (!empty($error)): ?>
    <div class="msg err"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <?php if (empty($success)): ?>
  <div class="info">
    <strong>ℹ️ MySQL 8.0 detected on port 3306</strong>
    Enter your MySQL root password below. If you have no password, leave it blank and click Import.
  </div>
  <form method="POST">
    <label>MySQL Root Password</label>
    <input type="password" name="pwd" placeholder="Leave blank if no password">
    <button type="submit">⚡ Import Database</button>
  </form>
  <?php endif; ?>
</div>
</body>
</html>
