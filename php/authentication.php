<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

$signInPage = "../pages/User_login.php";
$adminSignInPage = "../pages/User_login.php";
$unifiedSignInPage = "../pages/User_login.php";
$dashboardPage = "../pages/Client.php/Client_Home.php";
$adminDashboardPage = "../pages/Admin.php/Admin_Home.php";

function authSetting($name) {
    $value = getenv($name);

    if ($value === false && isset($_SERVER[$name])) {
        $value = $_SERVER[$name];
    }

    return trim((string) $value);
}

function redirectWithMessage($page, $type, $message) {
    if (
        isset($_SERVER["HTTP_ACCEPT"]) &&
        strpos($_SERVER["HTTP_ACCEPT"], "application/json") !== false
    ) {
        header("Content-Type: application/json; charset=utf-8");
        http_response_code($type === "error" ? 400 : 200);
        echo json_encode([
            "success" => $type === "success",
            "message" => $message
        ]);
        exit;
    }

    header("Location: " . $page . "?" . $type . "=" . urlencode($message));
    exit;
}

function redirectAfterLogin($page) {
    if (
        isset($_SERVER["HTTP_ACCEPT"]) &&
        strpos($_SERVER["HTTP_ACCEPT"], "application/json") !== false
    ) {
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "success" => true,
            "message" => "Signed in successfully. Redirecting...",
            "redirect" => $page
        ]);
        exit;
    }

    header("Location: " . $page);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: " . $signInPage);
    exit;
}

$mode = $_POST["mode"] ?? "";
$email = trim($_POST["email"] ?? "");
$userPassword = $_POST["password"] ?? "";

if (
    in_array($mode, ["register", "admin_register", "admin_login"], true) &&
    !valid_csrf_token($_POST["csrf_token"] ?? null)
) {
    $csrfPage = $mode === "admin_register" || $mode === "admin_login"
        ? $adminSignInPage
        : ($mode === "register" ? $unifiedSignInPage : $signInPage);
    redirectWithMessage($csrfPage, "error", "Your session expired. Please try again.");
}

if ($mode === "request_password_reset") {
    $accountRole = $_POST["account_role"] === "admin" ? "admin" : "customer";
    $resetSignInPage = $accountRole === "admin" ? $adminSignInPage : $signInPage;
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        redirectWithMessage($resetSignInPage, "error", "Please enter a valid email address.");
    }

    $appBaseUrl = rtrim(authSetting("APP_BASE_URL"), "/");
    $mailFrom = authSetting("MAIL_FROM");
    $baseUrlParts = parse_url($appBaseUrl);

    if (
        !$baseUrlParts ||
        !in_array($baseUrlParts["scheme"] ?? "", ["http", "https"], true) ||
        empty($baseUrlParts["host"]) ||
        isset($baseUrlParts["user"]) ||
        isset($baseUrlParts["pass"]) ||
        isset($baseUrlParts["query"]) ||
        isset($baseUrlParts["fragment"]) ||
        !filter_var($appBaseUrl, FILTER_VALIDATE_URL) ||
        !filter_var($mailFrom, FILTER_VALIDATE_EMAIL) ||
        !function_exists("mail")
    ) {
        error_log("Password reset is unavailable: APP_BASE_URL or MAIL_FROM is not configured.");
        redirectWithMessage(
            $resetSignInPage,
            "error",
            "Password reset is temporarily unavailable. Please contact the administrator."
        );
    }

    $lookup = mysqli_prepare(
        $conn,
        "SELECT user_id FROM users
         WHERE email = ? AND role = ? AND account_status = 'active'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($lookup, "ss", $email, $accountRole);
    mysqli_stmt_execute($lookup);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);

    if ($user) {
        $userId = (int) $user["user_id"];
        $recent = mysqli_prepare(
            $conn,
            "SELECT token_id FROM password_reset_tokens
             WHERE user_id = ?
               AND created_at > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)
             LIMIT 1"
        );
        mysqli_stmt_bind_param($recent, "i", $userId);
        mysqli_stmt_execute($recent);
        $requestWasRecent = mysqli_num_rows(mysqli_stmt_get_result($recent)) > 0;
        mysqli_stmt_close($recent);

        if (!$requestWasRecent) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash("sha256", $token);
            $saveToken = mysqli_prepare(
                $conn,
                "INSERT INTO password_reset_tokens
                    (user_id, token_hash, created_at, expires_at)
                 VALUES (?, ?, UTC_TIMESTAMP(), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR))
                 ON DUPLICATE KEY UPDATE
                    token_hash = VALUES(token_hash),
                    created_at = VALUES(created_at),
                    expires_at = VALUES(expires_at)"
            );
            mysqli_stmt_bind_param($saveToken, "is", $userId, $tokenHash);
            $tokenSaved = mysqli_stmt_execute($saveToken);
            mysqli_stmt_close($saveToken);

            if (!$tokenSaved) {
                error_log("Unable to save a password reset token.");
            } else {
                $resetPage = $accountRole === "admin"
                    ? "/pages/Admin.php/Admin_Sign-In.php"
                    : "/pages/Client.php/Client_Sign-In.php";
                $resetUrl = $appBaseUrl
                    . $resetPage . "#reset_token="
                    . rawurlencode($token);
                $subject = "Reset your Del Carmen Auto Assist password";
                $body = "We received a request to reset the password for your account.\r\n\r\n"
                    . "Use this link within one hour to choose a new password:\r\n"
                    . $resetUrl
                    . "\r\n\r\nIf you did not request this change, you can ignore this email.";
                $headers = "From: " . $mailFrom . "\r\n"
                    . "Content-Type: text/plain; charset=UTF-8";

                if (!mail($email, $subject, $body, $headers)) {
                    error_log("The configured mail transport rejected a password reset email.");
                }
            }
        }
    }

    redirectWithMessage(
        $resetSignInPage,
        "success",
        "If an active customer account matches that email and delivery is available, a reset link will be sent. Check your inbox and spam folder; if it doesn't arrive, contact the administrator."
    );
}

if ($mode === "reset_password") {
    $token = $_POST["token"] ?? "";
    $confirmPassword = $_POST["confirmPassword"] ?? "";
    $accountRole = $_POST["account_role"] === "admin" ? "admin" : "customer";
    $resetSignInPage = $accountRole === "admin" ? $adminSignInPage : $signInPage;

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        redirectWithMessage($resetSignInPage, "error", "This reset link is invalid or expired. Request a new one.");
    }

    if (strlen($userPassword) < 8) {
        redirectWithMessage($resetSignInPage, "error", "Password must be at least 8 characters.");
    }

    if ($userPassword !== $confirmPassword) {
        redirectWithMessage($resetSignInPage, "error", "Passwords do not match.");
    }

    $tokenHash = hash("sha256", $token);
    $lookup = mysqli_prepare(
        $conn,
        "SELECT t.user_id
         FROM password_reset_tokens t
         INNER JOIN users u ON u.user_id = t.user_id
         WHERE t.token_hash = ?
           AND t.expires_at > UTC_TIMESTAMP()
           AND u.role = ?
           AND u.account_status = 'active'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($lookup, "ss", $tokenHash, $accountRole);
    mysqli_stmt_execute($lookup);
    $reset = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);

    if (!$reset) {
        redirectWithMessage($resetSignInPage, "error", "This reset link is invalid or expired. Request a new one.");
    }

    $userId = (int) $reset["user_id"];
    $passwordHash = password_hash($userPassword, PASSWORD_DEFAULT);
    mysqli_begin_transaction($conn);

    $updatePassword = mysqli_prepare(
        $conn,
        "UPDATE users SET password_hash = ? WHERE user_id = ?"
    );
    mysqli_stmt_bind_param($updatePassword, "si", $passwordHash, $userId);
    $passwordUpdated = mysqli_stmt_execute($updatePassword);
    mysqli_stmt_close($updatePassword);

    if (!$passwordUpdated) {
        mysqli_rollback($conn);
        redirectWithMessage($resetSignInPage, "error", "We couldn't update your password. Please try again.");
    }

    $deleteTokens = mysqli_prepare(
        $conn,
        "DELETE FROM password_reset_tokens WHERE user_id = ?"
    );
    mysqli_stmt_bind_param($deleteTokens, "i", $userId);
    $tokensDeleted = mysqli_stmt_execute($deleteTokens);
    mysqli_stmt_close($deleteTokens);

    if (!$tokensDeleted) {
        mysqli_rollback($conn);
        redirectWithMessage($resetSignInPage, "error", "We couldn't complete the reset. Please try again.");
    }

    if (!mysqli_commit($conn)) {
        error_log("Could not commit the password reset transaction.");
        redirectWithMessage($resetSignInPage, "error", "We couldn't complete the reset. Please try again.");
    }

    redirectWithMessage(
        $resetSignInPage,
        "success",
        "Your password has been updated. You can now sign in with your new password."
    );
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $invalidEmailPage = in_array($mode, ["admin_register", "admin_login"], true)
        ? $adminSignInPage
        : ($mode === "register" ? $unifiedSignInPage : $signInPage);
    redirectWithMessage($invalidEmailPage, "error", "Please enter a valid email address.");
}

// ==============================
// CUSTOMER REGISTRATION
// ==============================

if (in_array($mode, ["register", "admin_register"], true)) {

    $fullName = trim($_POST["name"] ?? "");
    $confirmPassword = $_POST["confirmPassword"] ?? "";
    $isAdminRegistration = $mode === "admin_register";
    $registrationPage = $mode === "register"
        ? $unifiedSignInPage
        : ($isAdminRegistration ? $adminSignInPage : $signInPage);

    if ($fullName === "" || strlen($fullName) > 150) {
        redirectWithMessage($registrationPage, "error", "Please enter a valid full name.");
    }

    if (strlen($userPassword) < 8) {
        redirectWithMessage($registrationPage, "error", "Password must be at least 8 characters.");
    }

    if ($userPassword !== $confirmPassword) {
        redirectWithMessage($registrationPage, "error", "Passwords do not match.");
    }

    // Check duplicate email
    $check = mysqli_prepare(
        $conn,
        "SELECT user_id FROM users WHERE email = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($check, "s", $email);
    mysqli_stmt_execute($check);

    $result = mysqli_stmt_get_result($check);

    if (mysqli_num_rows($result) > 0) {
        mysqli_stmt_close($check);

        redirectWithMessage(
            $registrationPage,
            "error",
            "This email is already registered. Please sign in."
        );
    }

    mysqli_stmt_close($check);

    // Hash password
    $passwordHash = password_hash($userPassword, PASSWORD_DEFAULT);

    $selectedRole = $_POST["role"] ?? "";
    $accountRole = $mode === "admin_register"
        ? "admin"
        : ($mode === "register" && in_array($selectedRole, ["admin", "customer"], true)
            ? $selectedRole
            : "customer");
    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO users
        (full_name, email, password_hash, phone_number, address, role, account_status)
        VALUES (?, ?, ?, '', '', ?, 'active')"
    );

    mysqli_stmt_bind_param(
        $insert,
        "ssss",
        $fullName,
        $email,
        $passwordHash,
        $accountRole
    );

    if (mysqli_stmt_execute($insert)) {

        mysqli_stmt_close($insert);

        $message = $accountRole === "admin"
            ? "Admin account created successfully. Please sign in."
            : "Customer account created successfully. Please sign in.";
        $redirectPage = $mode === "register"
            ? "../pages/User_login.php"
            : ($isAdminRegistration
                ? "../pages/Admin.php/Admin_Sign-In.php"
                : "../pages/Client.php/Client_Sign-In.php");
        if (
            isset($_SERVER["HTTP_ACCEPT"]) &&
            strpos($_SERVER["HTTP_ACCEPT"], "application/json") !== false
        ) {
            header("Content-Type: application/json; charset=utf-8");
            echo json_encode([
                "success" => true,
                "message" => $message,
                "redirect" => $redirectPage
            ]);
            exit;
        }

        redirectWithMessage($registrationPage, "success", $message);

    } else {

        mysqli_stmt_close($insert);

        redirectWithMessage(
            $registrationPage,
            "error",
            "Registration failed. Please try again."
        );
    }
}

// ==============================
// CUSTOMER LOGIN
// ==============================

elseif (in_array($mode, ["login", "admin_login"], true)) {
    $loginContext = $_POST["login_context"] ?? "";
    $isUnifiedLogin = $loginContext !== "customer";

    $login = mysqli_prepare(
        $conn,
        "SELECT user_id, full_name, email, phone_number, address, password_hash,
                role, account_status
         FROM users
         WHERE email = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($login, "s", $email);
    mysqli_stmt_execute($login);

    $result = mysqli_stmt_get_result($login);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($login);

    $expectedRole = $mode === "admin_login"
        ? "admin"
        : ($isUnifiedLogin ? (string) ($user["role"] ?? "") : "customer");
    $passwordMatches = $user && password_verify($userPassword, $user["password_hash"]);

    // Older local database entries may still contain an unhashed password.
    if (
        $user &&
        !$passwordMatches &&
        hash_equals((string) $user["password_hash"], (string) $userPassword)
    ) {
        $legacyHash = password_hash($userPassword, PASSWORD_DEFAULT);
        $upgrade = mysqli_prepare(
            $conn,
            "UPDATE users SET password_hash = ? WHERE user_id = ? AND password_hash = ?"
        );
        mysqli_stmt_bind_param(
            $upgrade,
            "sis",
            $legacyHash,
            $user["user_id"],
            $user["password_hash"]
        );
        $passwordMatches = mysqli_stmt_execute($upgrade);
        mysqli_stmt_close($upgrade);
    }

    if (
        !$user ||
        !$passwordMatches ||
        ($mode === "admin_login" && $user["role"] !== "admin") ||
        ($mode === "login" && !$isUnifiedLogin && $user["role"] !== "customer") ||
        ($mode === "login" && $isUnifiedLogin && !in_array($user["role"], ["admin", "customer"], true))
    ) {
        $loginPage = $mode === "admin_login"
            ? $adminSignInPage
            : ($mode === "login" ? $unifiedSignInPage : $signInPage);
        redirectWithMessage(
            $loginPage,
            "error",
            "Incorrect email or password. Please try again."
        );
    }

    // Check account status
    if ($user["account_status"] !== "active") {
        $inactivePage = $mode === "admin_login"
            ? $adminSignInPage
            : ($mode === "login" ? $unifiedSignInPage : $signInPage);
        redirectWithMessage(
            $inactivePage,
            "error",
            "Your account is not active. Please contact the administrator."
        );
    }

    establish_user_session($user);

    redirectAfterLogin($user["role"] === "admin" ? $adminDashboardPage : $dashboardPage);
}
else {

    redirectWithMessage(
        $signInPage,
        "error",
        "Invalid request. Please try again."
    );
}




?>