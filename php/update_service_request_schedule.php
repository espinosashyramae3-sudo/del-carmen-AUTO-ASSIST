<?php

require_once __DIR__ . "/service_request_api_helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    service_request_api_response(405, [
        "success" => false,
        "message" => "Invalid request method."
    ]);
}

$adminId = service_request_api_user_id("admin");
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    service_request_api_response(403, [
        "success" => false,
        "message" => "Your session has expired. Refresh the page and try again."
    ]);
}

$requestId = service_request_api_request_id($_POST["request_id"] ?? null);
$date = trim((string) ($_POST["schedule_date"] ?? ""));
$time = trim((string) ($_POST["schedule_time"] ?? ""));
$scheduledAt = DateTimeImmutable::createFromFormat("!Y-m-d H:i", $date . " " . $time);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    $requestId < 1 ||
    !$scheduledAt ||
    ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0)) ||
    $scheduledAt->format("Y-m-d") !== $date ||
    $scheduledAt->format("H:i") !== $time ||
    $scheduledAt < new DateTimeImmutable("now")
) {
    service_request_api_response(422, [
        "success" => false,
        "message" => "Choose a valid appointment date and time in the future."
    ]);
}

$scheduleValue = $scheduledAt->format("Y-m-d H:i:s");
$scheduleDate = $scheduledAt->format("Y-m-d");
$scheduleTime = $scheduledAt->format("H:i:s");

mysqli_begin_transaction($conn);
try {
    $lookup = mysqli_prepare(
        $conn,
        "SELECT request_id, customer_id, request_status, preferred_schedule,
                vehicle_type, vehicle_brand, vehicle_model
         FROM service_requests
         WHERE request_id = ?
         FOR UPDATE"
    );
    mysqli_stmt_bind_param($lookup, "i", $requestId);
    mysqli_stmt_execute($lookup);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);

    if (!$request || !in_array($request["request_status"], ["accepted", "confirmed"], true)) {
        mysqli_rollback($conn);
        service_request_api_response(409, [
            "success" => false,
            "message" => "Accept the request before setting or changing its appointment."
        ]);
    }

    $serviceLookup = mysqli_prepare(
        $conn,
        "SELECT GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS service_name
         FROM request_services rs
         INNER JOIN services s ON s.service_id = rs.service_id
         WHERE rs.request_id = ?"
    );
    mysqli_stmt_bind_param($serviceLookup, "i", $requestId);
    mysqli_stmt_execute($serviceLookup);
    $serviceRow = mysqli_fetch_assoc(mysqli_stmt_get_result($serviceLookup));
    mysqli_stmt_close($serviceLookup);

    $serviceName = $serviceRow["service_name"] ?: "Service request";
    $vehicleInfo = trim(implode(" ", array_filter([
        $request["vehicle_type"],
        $request["vehicle_brand"],
        $request["vehicle_model"]
    ])));
    if ($vehicleInfo === "") {
        $vehicleInfo = $request["vehicle_type"];
    }
    $previousSchedule = $request["preferred_schedule"]
        ? (new DateTimeImmutable($request["preferred_schedule"]))->format("Y-m-d H:i:s")
        : null;
    $scheduleChanged = $previousSchedule !== $scheduleValue;
    $wasAccepted = $request["request_status"] === "accepted";
    $alreadyConfirmed = !$scheduleChanged && !$wasAccepted;

    $updateRequest = mysqli_prepare(
        $conn,
        "UPDATE service_requests
         SET preferred_schedule = ?, request_status = 'confirmed', updated_at = CURRENT_TIMESTAMP
         WHERE request_id = ?"
    );
    mysqli_stmt_bind_param($updateRequest, "si", $scheduleValue, $requestId);
    mysqli_stmt_execute($updateRequest);
    mysqli_stmt_close($updateRequest);

    $requestNumber = "Request #" . $requestId;
    $upsertSchedule = mysqli_prepare(
        $conn,
        "INSERT INTO schedules
            (request_id, customer_id, mechanic_id, service_name, vehicle_info,
             schedule_date, schedule_time, status, request_number)
         VALUES (?, ?, 0, ?, ?, ?, ?, 'Confirmed', ?)
         ON DUPLICATE KEY UPDATE
            customer_id = VALUES(customer_id),
            service_name = VALUES(service_name),
            vehicle_info = VALUES(vehicle_info),
            schedule_date = VALUES(schedule_date),
            schedule_time = VALUES(schedule_time),
            status = 'Confirmed',
            request_number = VALUES(request_number)"
    );
    $customerId = (int) $request["customer_id"];
    mysqli_stmt_bind_param(
        $upsertSchedule,
        "iisssss",
        $requestId,
        $customerId,
        $serviceName,
        $vehicleInfo,
        $scheduleDate,
        $scheduleTime,
        $requestNumber
    );
    mysqli_stmt_execute($upsertSchedule);
    mysqli_stmt_close($upsertSchedule);

    if (!$alreadyConfirmed) {
        $previousStatus = $request["request_status"];
        $newStatus = "confirmed";
        $remarks = $wasAccepted
            ? "Appointment confirmed by administrator."
            : "Appointment schedule changed by administrator.";
        $history = mysqli_prepare(
            $conn,
            "INSERT INTO request_status_history
                (request_id, updated_by, previous_status, new_status, remarks)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($history, "iisss", $requestId, $adminId, $previousStatus, $newStatus, $remarks);
        mysqli_stmt_execute($history);
        mysqli_stmt_close($history);
    }

    if (!$alreadyConfirmed) {
        $formattedSchedule = $scheduledAt->format("F j, Y \\a\\t g:i A");
        $title = $wasAccepted ? "Schedule confirmed" : "Schedule updated";
        $message = "Your " . $serviceName . " appointment for request #" . $requestId
            . " is " . ($wasAccepted ? "confirmed" : "updated") . " for " . $formattedSchedule . ".";
        $notification = mysqli_prepare(
            $conn,
            "INSERT INTO notifications (user_id, request_id, title, message)
             VALUES (?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($notification, "iiss", $customerId, $requestId, $title, $message);
        mysqli_stmt_execute($notification);
        mysqli_stmt_close($notification);
    }

    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The appointment update transaction could not be committed.");
    }
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conn);
    error_log("Unable to update service request schedule: " . $error->getMessage());
    service_request_api_response(500, [
        "success" => false,
        "message" => "We couldn't update the appointment. Please try again."
    ]);
}

service_request_api_response(200, [
    "success" => true,
    "message" => $alreadyConfirmed
        ? "That appointment was already confirmed."
        : ($wasAccepted ? "The appointment was confirmed." : "The appointment was updated."),
    "schedule_date" => $scheduleDate,
    "schedule_time" => substr($scheduleTime, 0, 5)
]);
