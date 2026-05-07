<?php
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . 'auth/login.php');
        exit();
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['user_type'] !== $role && $_SESSION['user_type'] !== 'admin') {
        header('Location: ' . SITE_URL . 'dashboard.php');
        exit();
    }
}

function getUserType() {
    return $_SESSION['user_type'] ?? null;
}
?>