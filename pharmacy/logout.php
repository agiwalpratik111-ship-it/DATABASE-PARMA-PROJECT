<?php
session_start();
session_destroy();
header('Location: /pharmacy/index.php');
exit;
?>
