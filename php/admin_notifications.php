<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function admin_notifications_response($status, array $response)
{
    http_response_code($status);
    echo json_encode($response);
    exit;
}

if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    admin_notifications_response(401, [
        "success" => false,
        "message" => "Please sign in as an administrator.",
        "redirect" => "../User_login.php"
    ]);
}
touch_user_session();

$adminId = (int) $_SESSION["user_id"];

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $countQuery = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS unread_count
             FROM admin_notifications
             WHERE admin_id = ? AND is_read = 0"
        );
        mysqli_stmt_bind_param($countQuery, "i", $adminId);
        mysqli_stmt_execute($countQuery);
        $countRow = mysqli_fetch_assoc(mysqli_stmt_get_result($countQuery));
        mysqli_stmt_close($countQuery);

        $showAll = isset($_GET["view"]) && $_GET["view"] === "all";
        $sql = "SELECT notification_id, message, notification_type, related_id, is_read, created_at
                FROM admin_notifications
                WHERE admin_id = ?
                ORDER BY created_at DESC, notification_id DESC";
        if (!$showAll) {
            $sql .= " LIMIT 8";
        }
        $notificationQuery = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($notificationQuery, "i", $adminId);
        mysqli_stmt_execute($notificationQuery);
        $notifications = mysqli_fetch_all(mysqli_stmt_get_result($notificationQuery), MYSQLI_ASSOC);
        mysqli_stmt_close($notificationQuery);

        admin_notifications_response(200, [
            "success" => true,
            "unreadCount" => (int) ($countRow["unread_count"] ?? 0),
            "notifications" => $notifications
        ]);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        admin_notifications_response(405, [
            "success" => false,
            "message" => "This endpoint accepts notification reads only."
        ]);
    }

    if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
        admin_notifications_response(403, [
            "success" => false,
            "message" => "Your session has expired. Refresh the page and try again."
        ]);
    }

    $action = $_POST["action"] ?? "";
    if ($action === "mark_all_read") {
        $update = mysqli_prepare(
            $conn,
            "UPDATE admin_notifications
             SET is_read = 1
             WHERE admin_id = ? AND is_read = 0"
        );
        mysqli_stmt_bind_param($update, "i", $adminId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        admin_notifications_response(200, ["success" => true, "message" => "All notifications marked as read."]);
    }

    if ($action === "mark_read") {
        $notificationId = filter_var($_POST["notification_id"] ?? null, FILTER_VALIDATE_INT);
        if (!$notificationId || $notificationId < 1) {
            admin_notifications_response(422, ["success" => false, "message" => "Choose a valid notification."]);
        }

        $update = mysqli_prepare(
            $conn,
            "UPDATE admin_notifications
             SET is_read = 1
             WHERE notification_id = ? AND admin_id = ?"
        );
        mysqli_stmt_bind_param($update, "ii", $notificationId, $adminId);
        mysqli_stmt_execute($update);
        $affected = mysqli_stmt_affected_rows($update);
        mysqli_stmt_close($update);

        if ($affected === 0) {
            $lookup = mysqli_prepare(
                $conn,
                "SELECT notification_id
                 FROM admin_notifications
                 WHERE notification_id = ? AND admin_id = ?"
            );
            mysqli_stmt_bind_param($lookup, "ii", $notificationId, $adminId);
            mysqli_stmt_execute($lookup);
            $exists = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
            mysqli_stmt_close($lookup);
            if (!$exists) {
                admin_notifications_response(404, [
                    "success" => false,
                    "message" => "That notification is not available."
                ]);
            }
        }

        admin_notifications_response(200, ["success" => true, "message" => "Notification marked as read."]);
    }

    admin_notifications_response(422, ["success" => false, "message" => "Choose a valid notification action."]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to process admin notifications: " . $error->getMessage());
    admin_notifications_response(500, [
        "success" => false,
        "message" => "We couldn't update or load notifications. Please try again."
    ]);
}
