<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /web-project/login.php");
        exit();
    }
}

function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

function requireRole($role) {
    requireLogin();
    if (!hasRole($role)) {
        header("Location: /web-project/" . $_SESSION['user_role'] . "/dashboard.php");
        exit();
    }
}

function getCurrentUser() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return null;
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getDashboardUrl() {
    if (!isset($_SESSION['user_role'])) return '/web-project/login.php';
    return '/web-project/' . $_SESSION['user_role'] . '/dashboard.php';
}
