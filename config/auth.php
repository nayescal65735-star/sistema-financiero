<?php
// config/auth.php
require_once __DIR__ . '/init.php';

function checkAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /sis-financiero/login.php");
        exit();
    }
}

function checkAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: /sis-financiero/dashboard.php?error=No+tienes+permisos");
        exit();
    }
}

function login($userId, $name, $role, $status) {
    if ($status === 'pending') {
        return false; // No se puede loguear si esta pendiente
    }
    $_SESSION['user_id'] = $userId;
    $_SESSION['name'] = $name;
    $_SESSION['role'] = $role;
    $_SESSION['status'] = $status;
    return true;
}

function logout() {
    session_destroy();
    header("Location: /sis-financiero/login.php");
    exit();
}
?>
