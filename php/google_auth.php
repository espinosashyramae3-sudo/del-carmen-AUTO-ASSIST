<?php

require_once __DIR__ . "/auth_helpers.php";

$signInPage = "../pages/User_login.php";
$dashboardPage = "../pages/Client.php/Client_Home.php";
$googleFlow = $_GET["flow"] ?? ($_SESSION["google_oauth_flow"] ?? "customer");

if ($googleFlow === "admin") {
    $dashboardPage = "../pages/Admin.php/Admin_Home.php";
}

function authSetting($name) {
    $value = getenv($name);

    if ($value === false && isset($_SERVER[$name])) {
        $value = $_SERVER[$name];
    }

    return trim((string) $value);
}

function googleAuthFailure($message) {
    global $signInPage;
    header("Location: " . $signInPage . "?error=" . urlencode($message));
    exit;
}

function base64UrlEncode($value) {
    return rtrim(strtr(base64_encode($value), "+/", "-_"), "=");
}

function googleRequest($url, $postFields = null, $headers = []) {
    $curl = curl_init($url);

    if ($curl === false) {
        throw new RuntimeException("Google OAuth request could not be initialized.");
    }

    $options = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => $headers
    ];

    if ($postFields !== null) {
        $options[CURLOPT_POST] = true;
        $options[CURLOPT_POSTFIELDS] = http_build_query($postFields);
    }

    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $requestFailed = $body === false;
    curl_close($curl);

    if ($requestFailed) {
        throw new RuntimeException("Google OAuth request failed.");
    }

    $data = json_decode($body, true);

    if ($status < 200 || $status >= 300 || !is_array($data)) {
        throw new RuntimeException("Google OAuth returned an invalid response.");
    }

    return $data;
}

$clientId = authSetting("GOOGLE_CLIENT_ID");
$clientSecret = authSetting("GOOGLE_CLIENT_SECRET");
$redirectUri = authSetting("GOOGLE_REDIRECT_URI");
$appBaseUrl = rtrim(authSetting("APP_BASE_URL"), "/");

if ($redirectUri === "" && $appBaseUrl !== "") {
    $redirectUri = $appBaseUrl . "/php/google_auth.php";
}

if (
    $clientId === "" ||
    $clientSecret === "" ||
    $redirectUri === "" ||
    !filter_var($redirectUri, FILTER_VALIDATE_URL) ||
    !function_exists("curl_init")
) {
    error_log("Google sign-in is unavailable: OAuth settings or cURL are missing.");
    googleAuthFailure("Google sign-in is not configured yet. Please contact the administrator.");
}

$authorizationCode = $_GET["code"] ?? "";
$providerError = $_GET["error"] ?? "";

if ($authorizationCode === "" && $providerError === "") {
    $state = $googleFlow . "." . bin2hex(random_bytes(32));
    $verifier = base64UrlEncode(random_bytes(32));
    $_SESSION["google_oauth_state"] = $state;
    $_SESSION["google_oauth_verifier"] = $verifier;
    $_SESSION["google_oauth_flow"] = $googleFlow;

    $authorizationUrl = "https://accounts.google.com/o/oauth2/v2/auth?" . http_build_query([
        "client_id" => $clientId,
        "redirect_uri" => $redirectUri,
        "response_type" => "code",
        "scope" => "openid email profile",
        "state" => $state,
        "code_challenge" => base64UrlEncode(hash("sha256", $verifier, true)),
        "code_challenge_method" => "S256",
        "prompt" => "select_account"
    ]);

    header("Location: " . $authorizationUrl);
    exit;
}

$expectedState = $_SESSION["google_oauth_state"] ?? "";
$verifier = $_SESSION["google_oauth_verifier"] ?? "";
$googleFlow = $_SESSION["google_oauth_flow"] ?? $googleFlow;
unset($_SESSION["google_oauth_state"], $_SESSION["google_oauth_verifier"]);
unset($_SESSION["google_oauth_flow"]);

if (
    $expectedState === "" ||
    $verifier === "" ||
    !isset($_GET["state"]) ||
    !hash_equals($expectedState, (string) $_GET["state"])
) {
    googleAuthFailure("Google sign-in expired or could not be verified. Please try again.");
}

if ($providerError !== "") {
    googleAuthFailure("Google sign-in was cancelled. You can try again.");
}

try {
    $tokenResponse = googleRequest(
        "https://oauth2.googleapis.com/token",
        [
            "code" => $authorizationCode,
            "client_id" => $clientId,
            "client_secret" => $clientSecret,
            "redirect_uri" => $redirectUri,
            "grant_type" => "authorization_code",
            "code_verifier" => $verifier
        ],
        ["Content-Type: application/x-www-form-urlencoded"]
    );

    if (empty($tokenResponse["access_token"])) {
        throw new RuntimeException("Google did not return an access token.");
    }

    $profile = googleRequest(
        "https://openidconnect.googleapis.com/v1/userinfo",
        null,
        ["Authorization: Bearer " . $tokenResponse["access_token"]]
    );
} catch (RuntimeException $error) {
    error_log("Google OAuth verification failed.");
    googleAuthFailure("Google couldn't verify your account. Please try again.");
}

$googleSubject = $profile["sub"] ?? "";
$email = strtolower(trim($profile["email"] ?? ""));

if (
    $googleSubject === "" ||
    ($profile["email_verified"] ?? false) !== true ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    googleAuthFailure("Google did not provide a verified email address for this account.");
}

require_once __DIR__ . "/database.php";

$findBySubject = mysqli_prepare(
    $conn,
    "SELECT user_id, full_name, email, role, account_status, google_subject
     FROM users WHERE google_subject = ? LIMIT 1"
);
mysqli_stmt_bind_param($findBySubject, "s", $googleSubject);
mysqli_stmt_execute($findBySubject);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($findBySubject));
mysqli_stmt_close($findBySubject);

if (!$user) {
    $findByEmail = mysqli_prepare(
        $conn,
        "SELECT user_id, full_name, email, role, account_status, google_subject
         FROM users WHERE email = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($findByEmail, "s", $email);
    mysqli_stmt_execute($findByEmail);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($findByEmail));
    mysqli_stmt_close($findByEmail);
}

if ($user) {
    $expectedRole = $googleFlow === "admin" ? "admin" : "customer";
    if ($user["role"] !== $expectedRole || $user["account_status"] !== "active") {
        googleAuthFailure("This account cannot sign in for the selected account type.");
    }

    if (
        !empty($user["google_subject"]) &&
        !hash_equals($user["google_subject"], $googleSubject)
    ) {
        googleAuthFailure("This email is already linked to a different Google account.");
    }

    if (empty($user["google_subject"])) {
        $linkAccount = mysqli_prepare(
            $conn,
            "UPDATE users SET google_subject = ? WHERE user_id = ? AND google_subject IS NULL"
        );
        mysqli_stmt_bind_param($linkAccount, "si", $googleSubject, $user["user_id"]);

        if (
            !mysqli_stmt_execute($linkAccount) ||
            mysqli_stmt_affected_rows($linkAccount) !== 1
        ) {
            mysqli_stmt_close($linkAccount);
            error_log("Could not link a verified Google identity to the customer account.");
            googleAuthFailure("Google sign-in couldn't be linked to this account. Please try again.");
        }

        mysqli_stmt_close($linkAccount);
    }
} else {
    if ($googleFlow === "admin") {
        googleAuthFailure("No admin account is registered for this Google account.");
    }

    $fullName = trim($profile["name"] ?? "");

    if ($fullName === "") {
        $fullName = strstr($email, "@", true);
    }

    $fullName = function_exists("mb_substr")
        ? mb_substr($fullName, 0, 150, "UTF-8")
        : substr($fullName, 0, 150);
    $randomPassword = bin2hex(random_bytes(32));
    $passwordHash = password_hash($randomPassword, PASSWORD_DEFAULT);
    $createAccount = mysqli_prepare(
        $conn,
        "INSERT INTO users
            (full_name, email, password_hash, role, account_status, google_subject)
         VALUES (?, ?, ?, 'customer', 'active', ?)"
    );
    mysqli_stmt_bind_param(
        $createAccount,
        "ssss",
        $fullName,
        $email,
        $passwordHash,
        $googleSubject
    );

    if (!mysqli_stmt_execute($createAccount)) {
        mysqli_stmt_close($createAccount);
        error_log("Could not create a customer account for a verified Google identity.");
        googleAuthFailure("A customer account couldn't be created. Please try again.");
    }

    $user = [
        "user_id" => mysqli_insert_id($conn),
        "full_name" => $fullName,
        "email" => $email,
        "role" => "customer"
    ];
    mysqli_stmt_close($createAccount);
}

establish_user_session($user);

header("Location: " . $dashboardPage);
exit;