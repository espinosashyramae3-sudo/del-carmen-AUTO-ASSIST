
<?php
require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function notification_action_response($status, $message, $redirect = null)
{
    http_response_code($status);

    $response = [
        "success" => $status >= 200 && $status < 300,
        "message" => $message
    ];

    if ($redirect !== null) {
        $response["redirect"] = $redirect;
    }

    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    notification_action_response(405, "This endpoint accepts POST requests only.");
}

// Validate login session and role.
if (
    !isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["admin", "customer"], true)
) {
    $role = $_SESSION["role"] ?? "customer";

    $loginPage = $role === "admin"
        ? "Admin_Sign-In.php"
        : "Client_Sign-In.php";

    notification_action_response(
        401,
        "Your session expired. Please sign in again.",
        $loginPage
    );
}

touch_user_session();

// Validate CSRF token.
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    notification_action_response(
        403,
        "Your session has expired. Refresh the page and try again."
    );
}

$userId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];
$action = $_POST["action"] ?? "";

// Select the correct notification table for the logged-in role.
if ($role === "admin") {
    $table = "admin_notifications";
    $ownerColumn = "admin_id";
} else {
    $table = "notifications";
    $ownerColumn = "user_id";
}

try {

    // Mark all notifications as read.
    if ($action === "mark_all_read") {

        $sql = "UPDATE {$table}
                SET is_read = 1
                WHERE {$ownerColumn} = ?
                AND is_read = 0";

        $update = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param($update, "i", $userId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);

        notification_action_response(
            200,
            "All notifications marked as read."
        );
    }

    // Mark one notification as read.
    if ($action === "mark_read") {

        $notificationId = filter_var(
            $_POST["notification_id"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$notificationId || $notificationId < 1) {
            notification_action_response(
                422,
                "Choose a valid notification."
            );
        }

        $sql = "UPDATE {$table}
                SET is_read = 1
                WHERE notification_id = ?
                AND {$ownerColumn} = ?";

        $update = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $update,
            "ii",
            $notificationId,
            $userId
        );

        mysqli_stmt_execute($update);
        $updated = mysqli_stmt_affected_rows($update);
        mysqli_stmt_close($update);

        // If no rows changed, check whether the notification
        // already exists and belongs to this logged-in user.
        if ($updated === 0) {

            $lookupSql = "SELECT notification_id
                          FROM {$table}
                          WHERE notification_id = ?
                          AND {$ownerColumn} = ?
                          LIMIT 1";

            $lookup = mysqli_prepare($conn, $lookupSql);

            mysqli_stmt_bind_param(
                $lookup,
                "ii",
                $notificationId,
                $userId
            );

            mysqli_stmt_execute($lookup);

            $result = mysqli_stmt_get_result($lookup);
            $exists = mysqli_fetch_assoc($result);

            mysqli_stmt_close($lookup);

            if (!$exists) {
                notification_action_response(
                    404,
                    "That notification is not available."
                );
            }
        }

        notification_action_response(
            200,
            "Notification marked as read."
        );
    }

    notification_action_response(
        422,
        "Choose a valid notification action."
    );

} catch (Throwable $error) {

    error_log(
        "Notification update failed: " . $error->getMessage()
    );

    notification_action_response(
        500,
        "We couldn't update the notification. Please try again."
    );
}
