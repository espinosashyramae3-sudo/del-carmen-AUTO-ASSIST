<?php
header("Content-Type: application/json; charset=utf-8");

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";





$adminId = (int) ($_SESSION["user_id"] ?? 0);
if ($adminId <= 0 || !isset($_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    http_response_code(401);
    echo json_encode([
        "ok" => false,
        "count" => 0,
        "reason" => "unauthenticated"
    ]);
    exit;
}

$adminId = (int) ($_SESSION["user_id"] ?? 0);
$count = 0;

if ($adminId > 0 && isset($conn) && $conn instanceof mysqli) {
    // 1. Parehong query ng Admin_Dashboard.php
    $sqlNotifications = "SELECT COUNT(*) AS unread_count
                         FROM notifications
                         WHERE user_id = " . $adminId . " AND is_read = 0";
    $res = mysqli_query($conn, $sqlNotifications);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $count = (int) ($row["unread_count"] ?? 0);
    }

    // 2. Kung 0 sa notifications, i-check ang admin_notifications para sa admin_id na ito
    if ($count === 0) {
        $sqlAdminNotif = "SELECT COUNT(*) AS unread_count
                          FROM admin_notifications
                          WHERE admin_id = " . $adminId . " AND is_read = 0";
        $resAdmin = @mysqli_query($conn, $sqlAdminNotif);
        if ($resAdmin && ($rowAdmin = mysqli_fetch_assoc($resAdmin))) {
            $count = (int) ($rowAdmin["unread_count"] ?? 0);
        }
    }
}

echo json_encode([
    "ok" => true,
    "count" => $count
]);