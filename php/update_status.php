<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

function status_response($success, $message, $httpStatus = 200)
{
    $accept = $_SERVER["HTTP_ACCEPT"] ?? "";
    if (stripos($accept, "application/json") !== false) {
        http_response_code($httpStatus);
        header("Content-Type: application/json; charset=utf-8");
        echo json_encode([
            "success" => $success,
            "message" => $message
        ]);
        exit;
    }

    header(
        "Location: ../pages/Admin.php/Admin_Customer%20Requests.php?"
        . ($success ? "success" : "error") . "=" . rawurlencode($message)
    );
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    status_response(false, "Invalid request.", 405);
}

if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    status_response(false, "Please sign in as an administrator and try again.", 401);
}
touch_user_session();

if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    status_response(false, "Your session has expired. Refresh the page and try again.", 403);
}

$requestId = filter_var($_POST["request_id"] ?? null, FILTER_VALIDATE_INT);
$newStatus = $_POST["request_status"] ?? "";
if (!$requestId || !in_array(
    $newStatus,
    ["accepted", "confirmed", "processing", "ongoing", "completed", "canceled"],
    true
)) {
    status_response(false, "Choose a valid request and status.", 422);
}

$allowedTransitions = [
    "pending" => ["accepted", "canceled"],
    "accepted" => ["confirmed", "canceled"],
    "confirmed" => ["processing", "canceled"],
    "processing" => ["ongoing", "canceled"],
    "ongoing" => ["completed", "canceled"],
    "completed" => [],
    "canceled" => []
];

mysqli_begin_transaction($conn);
try {
    $lookup = mysqli_prepare(
        $conn,
        "SELECT customer_id, request_status, vehicle_type, vehicle_brand,
                vehicle_model, problem_description, preferred_schedule
         FROM service_requests
         WHERE request_id = ?
         FOR UPDATE"
    );
    mysqli_stmt_bind_param($lookup, "i", $requestId);
    mysqli_stmt_execute($lookup);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);

    if (!$request || !in_array($newStatus, $allowedTransitions[$request["request_status"]] ?? [], true)) {
        mysqli_rollback($conn);
        status_response(false, "That status change is not allowed for this request.", 409);
    }
    if ($newStatus === "confirmed" && empty($request["preferred_schedule"])) {
        mysqli_rollback($conn);
        status_response(false, "Set an appointment date and time before confirming the schedule.", 422);
    }

    $previousStatus = $request["request_status"];
    $update = mysqli_prepare(
        $conn,
        "UPDATE service_requests SET request_status = ?, updated_at = CURRENT_TIMESTAMP
         WHERE request_id = ? AND request_status = ?"
    );
    mysqli_stmt_bind_param($update, "sis", $newStatus, $requestId, $previousStatus);
    mysqli_stmt_execute($update);
    if (mysqli_stmt_affected_rows($update) !== 1) {
        mysqli_stmt_close($update);
        mysqli_rollback($conn);
        status_response(false, "The request was updated by another administrator. Refresh and try again.", 409);
    }
    mysqli_stmt_close($update);

    $adminId = (int) $_SESSION["user_id"];
    $remarks = "Request status changed to " . ucfirst($newStatus) . " by administrator.";
    $history = mysqli_prepare(
        $conn,
        "INSERT INTO request_status_history
            (request_id, updated_by, previous_status, new_status, remarks)
         VALUES (?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $history,
        "iisss",
        $requestId,
        $adminId,
        $previousStatus,
        $newStatus,
        $remarks
    );
    mysqli_stmt_execute($history);
    mysqli_stmt_close($history);

    $scheduleStatus = ucfirst($newStatus);
    $updateSchedule = mysqli_prepare(
        $conn,
        "UPDATE schedules SET status = ? WHERE request_id = ?"
    );
    mysqli_stmt_bind_param($updateSchedule, "si", $scheduleStatus, $requestId);
    mysqli_stmt_execute($updateSchedule);
    mysqli_stmt_close($updateSchedule);

    if ($newStatus === "completed") {
        $createPayment = mysqli_prepare(
            $conn,
            "INSERT INTO payments
                (request_id, customer_id, amount, labor_fee, parts_cost, additional_charges,
                 payment_status, final_amount_confirmed,
                 final_amount_confirmed_by, final_amount_confirmed_at, repair_completed_at)
             SELECT r.request_id, r.customer_id,
                    COALESCE(r.final_amount,
                        COALESCE((SELECT SUM(rs.service_price * rs.quantity)
                                  FROM request_services rs
                                  WHERE rs.request_id = r.request_id),
                        r.estimated_min, 0)),
                    COALESCE(r.final_amount, 0),
                    0, 0, 'Unpaid', 0, NULL, NULL, NOW()
             FROM service_requests r
             WHERE r.request_id = ?
             ON DUPLICATE KEY UPDATE
                repair_completed_at = NOW(),
                amount = CASE WHEN final_amount_confirmed = 1
                              THEN amount
                              ELSE VALUES(amount) END"
        );
        mysqli_stmt_bind_param($createPayment, "i", $requestId);
        mysqli_stmt_execute($createPayment);
        mysqli_stmt_close($createPayment);
    }

    $notificationMessages = [
        "accepted" => "Your service request has been accepted by the service team.",
        "confirmed" => "Your service request has been confirmed. Please wait for further updates.",
        "processing" => "Your repair request is now being processed.",
        "ongoing" => "The repair service is now in progress.",
        "completed" => "Your repair request has been marked as completed.",
        "canceled" => "Your service request has been canceled. Please contact the service team if you need assistance."
    ];
    $title = "Request " . ucfirst($newStatus);
    $vehicleDescription = trim(implode(" ", array_filter([
        $request["vehicle_type"],
        $request["vehicle_brand"],
        $request["vehicle_model"]
    ])));
    $message = $notificationMessages[$newStatus]
        ?? ("Your service request #" . $requestId . " for " . $vehicleDescription
            . " (" . $request["problem_description"] . ") is now " . ucfirst($newStatus) . ".");
    $customerId = (int) $request["customer_id"];
    $notification = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($notification, "iiss", $customerId, $requestId, $title, $message);
    mysqli_stmt_execute($notification);
    mysqli_stmt_close($notification);

    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The request update transaction could not be committed.");
    }
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conn);
    error_log("Unable to update service request status: " . $error->getMessage());
    status_response(false, "We couldn't update the request. Please try again.", 500);
}

status_response(
    true,
    "The request status was updated to " . ucfirst($newStatus) . "."
);