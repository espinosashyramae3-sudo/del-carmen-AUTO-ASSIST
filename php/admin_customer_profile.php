<?php
declare(strict_types=1);

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";
require_user_role("admin", "../Admin_Sign-In.php");

header("Content-Type: application/json; charset=utf-8");

$customerId = isset($_GET["customer_id"]) ? (int) $_GET["customer_id"] : 0;
if ($customerId <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Invalid customer ID.",
        "profile" => null
    ]);
    exit;
}

$sql = "SELECT u.user_id,
               u.full_name,
               u.email,
               u.phone_number,
               u.address,
               u.account_status,
               u.created_at,
               COUNT(r.request_id) AS total_requests
        FROM users u
        LEFT JOIN service_requests r
               ON r.customer_id = u.user_id
              AND r.deleted_at IS NULL
        WHERE u.user_id = ?
          AND u.role = 'customer'
        GROUP BY u.user_id, u.full_name, u.email, u.phone_number,
                 u.address, u.account_status, u.created_at
        LIMIT 1";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    $fallbackSql = "SELECT u.user_id,
                           u.full_name,
                           u.email,
                           u.phone_number,
                           u.address,
                           'Active' AS account_status,
                           u.created_at,
                           COUNT(r.request_id) AS total_requests
                    FROM users u
                    LEFT JOIN service_requests r
                           ON r.customer_id = u.user_id
                          AND r.deleted_at IS NULL
                    WHERE u.user_id = ?
                      AND u.role = 'customer'
                    GROUP BY u.user_id, u.full_name, u.email, u.phone_number,
                             u.address, u.created_at
                    LIMIT 1";
    $stmt = mysqli_prepare($conn, $fallbackSql);
}

if (!$stmt) {
    error_log("Failed to prepare customer profile query: " . mysqli_error($conn));
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Unable to load customer profile.",
        "profile" => null
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $customerId);
if (!mysqli_stmt_execute($stmt)) {
    error_log("Failed to execute customer profile query: " . mysqli_error($conn));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Unable to load customer profile.",
        "profile" => null
    ]);
    exit;
}

$result = mysqli_stmt_get_result($stmt);
$profile = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$profile) {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "error" => "Customer not found.",
        "profile" => null
    ]);
    exit;
}

if (!empty($profile["created_at"])) {
    $ts = strtotime((string) $profile["created_at"]);
    if ($ts !== false) {
        $profile["created_at"] = date("M j, Y", $ts);
    }
}

$profile["profile_photo"] = "";

echo json_encode([
    "success" => true,
    "profile" => $profile
]);