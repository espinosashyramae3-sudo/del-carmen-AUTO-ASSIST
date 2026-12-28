<?php

require_once __DIR__ . "/auth_helpers.php";

$role = $_SESSION["role"] ?? ($GLOBALS["expired_session_role"] ?? "customer");
$target = $_GET["target"] ?? "login";

// Clear session data
$_SESSION = [];

// Remove session cookie if present
if (session_status() === PHP_SESSION_ACTIVE && ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        "",
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session
session_destroy();

if ($target === "exit") {
    header("Location: ../index.php");
    exit;
}

if ($role === "admin") {
    header("Location: ../pages/Admin.php/Admin_Sign-In.php");
} else {
    header("Location: ../pages/User_login.php");
}
exit;