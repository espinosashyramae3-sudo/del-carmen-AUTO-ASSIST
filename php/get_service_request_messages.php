<?php
require_once __DIR__ . "/service_request_api_helpers.php";

$userId = service_request_api_user_id();
$requestId = service_request_api_request_id($_GET["request_id"] ?? null);
if ($requestId < 1) {
    service_request_api_response(422, ["success" => false, "message" => "Choose a valid service request."]);
}

try {
    $request = service_request_api_get_owned_request($conn, $requestId, $userId, $_SESSION["role"]);
    if (!$request) {
        service_request_api_response(404, ["success" => false, "message" => "That conversation is not available."]);
    }

    $markRead = mysqli_prepare(
        $conn,
        "UPDATE service_request_messages
         SET is_read = 1
         WHERE request_id = ? AND receiver_id = ? AND is_read = 0"
    );
    mysqli_stmt_bind_param($markRead, "ii", $requestId, $userId);
    mysqli_stmt_execute($markRead);
    mysqli_stmt_close($markRead);

    $readNotificationTitles = $_SESSION["role"] === "admin"
        ? ["Customer sent a service request message"]
        : ["Message from the service team"];
    $markNotificationsRead = mysqli_prepare(
        $conn,
        "UPDATE notifications
         SET is_read = 1
         WHERE user_id = ? AND request_id = ? AND is_read = 0 AND title = ?"
    );
    foreach ($readNotificationTitles as $notificationTitle) {
        mysqli_stmt_bind_param($markNotificationsRead, "iis", $userId, $requestId, $notificationTitle);
        mysqli_stmt_execute($markNotificationsRead);
    }
    mysqli_stmt_close($markNotificationsRead);

    $query = mysqli_prepare(
        $conn,
        "SELECT m.message_id, m.sender_id, m.receiver_id, m.message, m.is_read, m.created_at,
                u.full_name, u.role AS sender_role
         FROM service_request_messages m
         INNER JOIN users u ON u.user_id = m.sender_id
         WHERE m.request_id = ?
         ORDER BY m.created_at ASC, m.message_id ASC"
    );
    mysqli_stmt_bind_param($query, "i", $requestId);
    mysqli_stmt_execute($query);
    $messages = mysqli_fetch_all(mysqli_stmt_get_result($query), MYSQLI_ASSOC);
    mysqli_stmt_close($query);

    service_request_api_response(200, ["success" => true, "messages" => $messages]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to load service request messages: " . $error->getMessage());
    service_request_api_response(500, ["success" => false, "message" => "Messages are temporarily unavailable."]);
}
