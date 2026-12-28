
<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";

require_user_role("admin", "Admin_Sign-In.php");

header("Content-Type: application/json; charset=UTF-8");

function send_delete_response($success, $message, $status = 200)
{
    http_response_code($status);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    send_delete_response(false, "Invalid request method.", 405);
}

$sessionToken = $_SESSION["delete_csrf_token"] ?? "";
$submittedToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? "";

if (
    $sessionToken === "" ||
    $submittedToken === "" ||
    !hash_equals($sessionToken, $submittedToken)
) {
    send_delete_response(false, "Security token is invalid. Refresh the page and try again.", 403);
}

$action = $_POST["action"] ?? "";
$requestId = filter_input(INPUT_POST, "request_id", FILTER_VALIDATE_INT);
$adminId = (int) ($_SESSION["user_id"] ?? 0);

if (!$requestId || $requestId <= 0 || $adminId <= 0) {
    send_delete_response(false, "Invalid request information.", 400);
}

if (!in_array($action, ["delete", "restore"], true)) {
    send_delete_response(false, "Invalid action.", 400);
}

try {
    if ($action === "delete") {
        $sql = "UPDATE service_requests
                SET deleted_at = NOW(), deleted_by = ?
                WHERE request_id = ?
                  AND deleted_at IS NULL";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            throw new Exception("Unable to prepare delete request.");
        }

        mysqli_stmt_bind_param($stmt, "ii", $adminId, $requestId);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected === 0) {
            send_delete_response(
                false,
                "This request does not exist or is already in Recently Deleted.",
                409
            );
        }

        send_delete_response(
            true,
            "Service request successfully moved to Recently Deleted."
        );
    }

    if ($action === "restore") {
        $sql = "UPDATE service_requests
                SET deleted_at = NULL, deleted_by = NULL
                WHERE request_id = ?
                  AND deleted_at IS NOT NULL";

        $stmt = mysqli_prepare($conn, $sql);

        if (!$stmt) {
            throw new Exception("Unable to prepare restore request.");
        }

        mysqli_stmt_bind_param($stmt, "i", $requestId);
        mysqli_stmt_execute($stmt);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);

        if ($affected === 0) {
            send_delete_response(
                false,
                "This request does not exist or has already been restored.",
                409
            );
        }

        send_delete_response(
            true,
            "Service request successfully restored."
        );
    }

} catch (Throwable $error) {
    error_log("Admin delete/restore error: " . $error->getMessage());

    send_delete_response(
        false,
        "The operation could not be completed. Please try again.",
        500
    );
}
