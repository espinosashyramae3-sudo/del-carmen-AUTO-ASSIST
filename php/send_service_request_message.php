<?php
require_once __DIR__ . "/service_request_api_helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    service_request_api_response(405, ["success" => false, "message" => "This endpoint accepts messages only."]);
}

$userId = service_request_api_user_id();
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    service_request_api_response(403, ["success" => false, "message" => "Your session has expired. Refresh and try again."]);
}

$requestId = service_request_api_request_id($_POST["request_id"] ?? null);
$message = isset($_POST["message"]) && is_string($_POST["message"])
    ? trim($_POST["message"])
    : "";
$clientMessageId = isset($_POST["client_message_id"]) && is_string($_POST["client_message_id"])
    ? trim($_POST["client_message_id"])
    : "";
if (
    $requestId < 1 || $message === "" || strlen($message) > 4000 ||
    !preg_match('/^[a-f0-9]{32}$/', $clientMessageId)
) {
    service_request_api_response(422, ["success" => false, "message" => "Enter a valid message of up to 4,000 characters and try again."]);
}

try {
    $request = service_request_api_get_owned_request($conn, $requestId, $userId, $_SESSION["role"]);
    if (!$request) {
        service_request_api_response(404, ["success" => false, "message" => "That conversation is not available."]);
    }

    $duplicateLookup = mysqli_prepare(
        $conn,
        "SELECT message_id, request_id
         FROM service_request_messages
         WHERE sender_id = ? AND client_message_id = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($duplicateLookup, "is", $userId, $clientMessageId);
    mysqli_stmt_execute($duplicateLookup);
    $duplicateMessage = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateLookup));
    mysqli_stmt_close($duplicateLookup);
    if ($duplicateMessage) {
        if ((int) $duplicateMessage["request_id"] !== $requestId) {
            service_request_api_response(409, ["success" => false, "message" => "That message token was already used for another conversation."]);
        }
        service_request_api_response(200, [
            "success" => true,
            "messageId" => (int) $duplicateMessage["message_id"],
            "message" => "Your message was already sent."
        ]);
    }

    if ($_SESSION["role"] === "admin") {
        $receiverId = (int) $request["customer_id"];
        $notificationTitle = "Message from the service team";
    } else {
        $adminQuery = mysqli_query(
            $conn,
            "SELECT user_id FROM users
             WHERE role = 'admin' AND account_status = 'active'
             ORDER BY user_id ASC LIMIT 1"
        );
        $admin = $adminQuery ? mysqli_fetch_assoc($adminQuery) : null;
        if (!$admin) {
            service_request_api_response(503, ["success" => false, "message" => "The service team is not available to receive messages."]);
        }
        $receiverId = (int) $admin["user_id"];
        $notificationTitle = "Customer sent a service request message";
    }

    mysqli_begin_transaction($conn);
    $transactionStarted = true;
    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO service_request_messages
            (request_id, sender_id, receiver_id, message, client_message_id)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($insert, "iiiss", $requestId, $userId, $receiverId, $message, $clientMessageId);
    mysqli_stmt_execute($insert);
    $messageId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($insert);

    $notification = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         VALUES (?, ?, ?, ?)"
    );
    $notificationMessage = "New message about service request #" . $requestId . ".";
    mysqli_stmt_bind_param(
        $notification,
        "iiss",
        $receiverId,
        $requestId,
        $notificationTitle,
        $notificationMessage
    );
    mysqli_stmt_execute($notification);
    mysqli_stmt_close($notification);
    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The message transaction could not be committed.");
    }
    $transactionStarted = false;

    service_request_api_response(201, ["success" => true, "messageId" => $messageId, "message" => "Your message was sent."]);
} catch (mysqli_sql_exception $error) {
    $databaseError = mysqli_errno($conn);
    if (!empty($transactionStarted)) mysqli_rollback($conn);
    if ($databaseError === 1062) {
        $duplicateLookup = mysqli_prepare(
            $conn,
            "SELECT message_id, request_id
             FROM service_request_messages
             WHERE sender_id = ? AND client_message_id = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($duplicateLookup, "is", $userId, $clientMessageId);
        mysqli_stmt_execute($duplicateLookup);
        $duplicateMessage = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateLookup));
        mysqli_stmt_close($duplicateLookup);
        if ($duplicateMessage && (int) $duplicateMessage["request_id"] === $requestId) {
            service_request_api_response(200, [
                "success" => true,
                "messageId" => (int) $duplicateMessage["message_id"],
                "message" => "Your message was already sent."
            ]);
        }
    }
    error_log("Unable to send service request message: " . $error->getMessage());
    service_request_api_response(500, ["success" => false, "message" => "We couldn't send your message. Please try again."]);
}
