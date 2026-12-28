<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    $_SESSION["role"] !== "customer"
) {
    http_response_code(401);
    echo json_encode(["success" => false, "message" => "Please sign in as a customer."]);
    exit;
}

if ((string) ($_GET["passive"] ?? "") !== "1") {
    touch_user_session();
}

try {
    $customerId = (int) $_SESSION["user_id"];
    $query = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS unread_count
         FROM notifications
         WHERE user_id = ? AND is_read = 0"
    );
    mysqli_stmt_bind_param($query, "i", $customerId);
    mysqli_stmt_execute($query);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    mysqli_stmt_close($query);

    echo json_encode([
        "success" => true,
        "count" => (int) ($row["unread_count"] ?? 0)
    ]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to refresh customer notification count: " . $error->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Notifications are temporarily unavailable."]);
}
