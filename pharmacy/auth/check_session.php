<?php
session_start();
function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: /pharmacy/index.php');
        exit;
    }
}
function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role) {
        header('Location: /pharmacy/index.php');
        exit;
    }
}
function getCurrentUser() {
    return [
        'id'    => $_SESSION['user_id'] ?? null,
        'name'  => $_SESSION['name'] ?? '',
        'role'  => $_SESSION['role'] ?? '',
        'region'=> $_SESSION['region'] ?? '',
        'avatar_color' => $_SESSION['avatar_color'] ?? '#6C63FF'
    ];
}
?>
