<?php
// ── Database Configuration ──────────────────────────────
// Using MySQL 8.0 (system install, port 3306)
// If your MySQL root has a password, set it below.
$host     = '127.0.0.1';   // use IP to force TCP (avoids socket issues)
$port     = '3306';
$dbname   = 'pharmacy_db';
$username = 'root';
$password = 'Pratik#11@';             // ← Change this if your MySQL root has a password

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES   => false]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('<div style="font-family:monospace;padding:20px;background:#1a0000;color:#ff6b6b;border-radius:8px;margin:20px">
         <strong>DB Connection Error:</strong><br>'
         . htmlspecialchars($e->getMessage())
         . '<br><br><em>Tip: Open <code>config/db.php</code> and set the correct MySQL password.</em></div>');
}
?>
