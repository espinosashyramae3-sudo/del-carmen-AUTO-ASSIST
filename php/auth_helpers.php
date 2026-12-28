<?php

const USER_SESSION_TIMEOUT = 600;

function session_context_from_request()
{
    $requestedContext = $_POST["session_context"] ?? $_GET["session_context"] ?? "";
    if (in_array($requestedContext, ["customer", "admin"], true)) {
        return $requestedContext;
    }













$requestPath = strtolower((string) parse_url($_SERVER["REQUEST_URI"] ?? "", PHP_URL_PATH));
    if (
        strpos($requestPath, "/pages/admin.php") !== false ||
        strpos($requestPath, "/pages/admin/") !== false ||
        strpos($requestPath, "admin_dashboard") !== false ||
        strpos($requestPath, "admin_backup") !== false
    ) {
        return "admin";
    }
    if (
        strpos($requestPath, "/pages/client.php") !== false ||
        strpos($requestPath, "/pages/client/") !== false ||
        strpos($requestPath, "client_profile") !== false ||
        strpos($requestPath, "client_dashboard") !== false
    ) {
        return "customer";
    }

    $refererPath = strtolower((string) parse_url($_SERVER["HTTP_REFERER"] ?? "", PHP_URL_PATH));
    if (
        strpos($refererPath, "/pages/admin.php") !== false ||
        strpos($refererPath, "/pages/admin/") !== false ||
        strpos($refererPath, "admin_dashboard") !== false ||
        strpos($refererPath, "admin_backup") !== false
    ) {
        return "admin";
    }
    if (
        strpos($refererPath, "/pages/client.php") !== false ||
        strpos($refererPath, "/pages/client/") !== false ||
        strpos($refererPath, "client_profile") !== false ||
        strpos($refererPath, "client_dashboard") !== false
    ) {
        return "customer";
    }


    if (($_POST["mode"] ?? "") === "admin_login") {
        return "admin";
    }

    if (basename($requestPath) === "google_auth.php") {
        $flow = $_GET["flow"] ?? "";
        if (in_array($flow, ["customer", "admin"], true)) {
            return $flow;
        }

        $state = $_GET["state"] ?? "";
        if (is_string($state) && preg_match('/^(customer|admin)\.[a-f0-9]{64}$/', $state, $match)) {
            return $match[1];
        }
    }

    return "login";
}

function session_cookie_name($context)
{
    if ($context === "customer") {
        return "CAA_CUSTOMER_SESSION";
    }
    if ($context === "admin") {
        return "CAA_ADMIN_SESSION";
    }
    return "CAA_LOGIN_SESSION";
}

function configure_session_cookie()
{
    $secureCookie = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    ini_set("session.gc_maxlifetime", (string) USER_SESSION_TIMEOUT);
    ini_set("session.cookie_lifetime", (string) USER_SESSION_TIMEOUT);
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "lifetime" => USER_SESSION_TIMEOUT,
        "path" => "/",
        "secure" => $secureCookie,
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function expire_current_session($now)
{
    $GLOBALS["expired_session_role"] = $_SESSION["role"] ?? null;
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }

    $secureCookie = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    setcookie(session_name(), "", [
        "expires" => $now - 42000,
        "path" => "/",
        "secure" => $secureCookie,
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function touch_user_session()
{
    if (
        session_status() !== PHP_SESSION_ACTIVE ||
        !isset($_SESSION["user_id"], $_SESSION["role"])
    ) {
        return;
    }

    $now = time();
    $_SESSION["last_activity"] = $now;
    $secureCookie = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
    setcookie(session_name(), session_id(), [
        "expires" => $now + USER_SESSION_TIMEOUT,
        "path" => "/",
        "secure" => $secureCookie,
        "httponly" => true,
        "samesite" => "Lax"
    ]);
}

function establish_user_session(array $user)
{
    $role = $user["role"] ?? "";
    if (!in_array($role, ["customer", "admin"], true)) {
        throw new InvalidArgumentException("Only customer and administrator sessions are supported.");
    }

    $targetSessionName = session_cookie_name($role);
    $previousSessionName = session_name();
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    if ($previousSessionName !== $targetSessionName) {
        $secureCookie = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
        setcookie($previousSessionName, "", [
            "expires" => time() - 42000,
            "path" => "/",
            "secure" => $secureCookie,
            "httponly" => true,
            "samesite" => "Lax"
        ]);
    }

    session_name($targetSessionName);
    configure_session_cookie();
    session_start();
    session_regenerate_id(true);
    $_SESSION = [
        "user_id" => (int) $user["user_id"],
        "full_name" => (string) $user["full_name"],
        "email" => (string) $user["email"],
        "phone_number" => (string) ($user["phone_number"] ?? ""),
        "address" => (string) ($user["address"] ?? ""),
        "role" => $role,
        "last_activity" => time()
    ];
    touch_user_session();
}

$sessionContext = session_context_from_request();
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name(session_cookie_name($sessionContext));
    configure_session_cookie();
    session_start();

    if (isset($_SESSION["user_id"], $_SESSION["role"])) {
        $now = time();
        $lastActivity = filter_var(
            $_SESSION["last_activity"] ?? null,
            FILTER_VALIDATE_INT
        );
        if (
            $lastActivity === false ||
            $lastActivity > $now ||
            $now - $lastActivity >= USER_SESSION_TIMEOUT
        ) {
            expire_current_session($now);
        }
    }
}

function require_user_role($role, $redirect)
{
    if (
        !isset($_SESSION["user_id"], $_SESSION["role"]) ||
        $_SESSION["role"] !== $role
    ) {
        if ($role === "customer" && basename($redirect) === "Client_Sign-In.php") {
            $redirect = "../User_login.php";
        }
        if ($role === "admin" && basename($redirect) === "Admin_Sign-In.php") {
            $redirect = "../User_login.php";
        }
        header("Location: " . $redirect);
        exit;
    }

    touch_user_session();
}

function csrf_token()
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function valid_csrf_token($token)
{
    return isset($_SESSION["csrf_token"]) &&
        is_string($token) &&
        hash_equals($_SESSION["csrf_token"], $token);
}

function generate_idempotency_key()
{
    return bin2hex(random_bytes(16));
}

function escape_html($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
