<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function booking_response($status, $message, $requestId = null)
{
    http_response_code($status);
    echo json_encode([
        "success" => $status >= 200 && $status < 300,
        "message" => $message,
        "requestId" => $requestId
    ]);
    exit;
}

function booking_input($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? trim($_POST[$key])
        : "";
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    booking_response(405, "This endpoint accepts booking requests only.");
}

if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "customer") {
    booking_response(401, "Please sign in as a customer before submitting a request.");
}
touch_user_session();

if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    booking_response(403, "Your session has expired. Refresh the page and try again.");
}

$submissionToken = booking_input("submission_token");
if (!preg_match('/^[a-f0-9]{32}$/', $submissionToken)) {
    booking_response(422, "Refresh the booking form before submitting your request.");
}

$customerId = (int) $_SESSION["user_id"];
$existingRequest = mysqli_prepare(
    $conn,
    "SELECT request_id
     FROM service_requests
     WHERE customer_id = ? AND submission_token = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($existingRequest, "is", $customerId, $submissionToken);
mysqli_stmt_execute($existingRequest);
$existingRequestRow = mysqli_fetch_assoc(mysqli_stmt_get_result($existingRequest));
mysqli_stmt_close($existingRequest);
if ($existingRequestRow) {
    booking_response(200, "Your service request has already been submitted.", (int) $existingRequestRow["request_id"]);
}

$serviceName = booking_input("serviceName");
$vehicleType = booking_input("vehicleType");
$vehicleModel = booking_input("vehicleModel");
$vehicleBrand = booking_input("vehicleBrand");
$vehicleColor = booking_input("vehicleColor");
$plateNumber = booking_input("plateNumber");
$location = booking_input("customerLocation");
$locationLandmark = booking_input("location_landmark");
$issue = booking_input("vehicleIssue");

$latitude = booking_input("latitude");
$longitude = booking_input("longitude");

$phone = booking_input("customerPhone");
$date = booking_input("appointmentDate");
$time = booking_input("appointmentTime");

if (
    $vehicleType === "" || strlen($vehicleType) > 80 ||
    ($vehicleModel !== "" && strlen($vehicleModel) > 100) ||
    ($vehicleBrand !== "" && strlen($vehicleBrand) > 100) ||
    ($vehicleColor !== "" && strlen($vehicleColor) > 50) ||
    ($plateNumber !== "" && strlen($plateNumber) > 30) ||
    $location === "" || strlen($location) > 160 ||
    strlen($locationLandmark) > 255 ||
    $issue === "" || strlen($issue) > 1000 ||
    strlen($serviceName) > 150
) {
    booking_response(422, "Please provide valid vehicle, service, location, and issue details.");
}




// Validate map coordinates
if (($latitude === "") !== ($longitude === "")) {
    booking_response(422, "Both latitude and longitude are required.");
}

if ($latitude !== "" && $longitude !== "") {
    if (
        !is_numeric($latitude) ||
        !is_numeric($longitude) ||
        (float)$latitude < -90 ||
        (float)$latitude > 90 ||
        (float)$longitude < -180 ||
        (float)$longitude > 180
    ) {
        booking_response(422, "Invalid map coordinates. Please select your location again.");
    }
}


if ($phone !== "" && (
    strlen($phone) > 25 ||
    !preg_match('/^[0-9+\s().-]{7,25}$/', $phone)
)) {
    booking_response(422, "Please enter a valid contact number.");
}

$preferredSchedule = null;
if ($date !== "" || $time !== "") {
    $schedule = DateTime::createFromFormat("!Y-m-d H:i", $date . " " . $time);
    $scheduleErrors = DateTime::getLastErrors();
    if (
        !$schedule ||
        ($scheduleErrors !== false &&
            ($scheduleErrors["warning_count"] > 0 || $scheduleErrors["error_count"] > 0)) ||
        $schedule < new DateTime()
    ) {
        booking_response(422, "Choose a valid preferred date and time in the future.");
    }
    $preferredSchedule = $schedule->format("Y-m-d H:i:s");
}

$serviceId = null;
$servicePrice = null;
if ($serviceName !== "") {
    $serviceLookup = mysqli_prepare(
        $conn,
        "SELECT service_id, service_name, base_price, availability
         FROM services
         WHERE LOWER(service_name) = LOWER(?)
         LIMIT 1"
    );
    mysqli_stmt_bind_param($serviceLookup, "s", $serviceName);
    mysqli_stmt_execute($serviceLookup);
    $service = mysqli_fetch_assoc(mysqli_stmt_get_result($serviceLookup));
    mysqli_stmt_close($serviceLookup);

    if ($service && $service["availability"] !== "available") {
        booking_response(422, "That service is currently unavailable. Please choose another service.");
    }
    if ($service) {
        $serviceId = (int) $service["service_id"];
        $servicePrice = (float) $service["base_price"];
    }
}

if ($serviceName !== "" && $serviceId === null) {
    $issue = $serviceName . ": " . $issue;
}

$estimatedMin = $servicePrice !== null && $servicePrice > 0 ? $servicePrice : null;
$estimatedMax = null;

mysqli_begin_transaction($conn);
try {
    if ($phone !== "") {
        $updatePhone = mysqli_prepare(
            $conn,
            "UPDATE users SET phone_number = ? WHERE user_id = ? AND role = 'customer'"
        );
        mysqli_stmt_bind_param($updatePhone, "si", $phone, $customerId);
        mysqli_stmt_execute($updatePhone);
        mysqli_stmt_close($updatePhone);
    }

   
$latitudeValue = $latitude === "" ? null : (float) $latitude;
$longitudeValue = $longitude === "" ? null : (float) $longitude;
$locationLandmarkValue = $locationLandmark === "" ? null : $locationLandmark;

$insertRequest = mysqli_prepare(
    $conn,
    "INSERT INTO service_requests
        (customer_id, vehicle_type, vehicle_brand, vehicle_model, vehicle_color,
         plate_number, problem_description, service_location, preferred_schedule,
     estimated_min, estimated_max, latitude, longitude, location_landmark,
     submission_token, request_status)
 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
);

$vehicleBrandValue = $vehicleBrand === "" ? null : $vehicleBrand;
$vehicleModelValue = $vehicleModel === "" ? null : $vehicleModel;
$vehicleColorValue = $vehicleColor === "" ? null : $vehicleColor;
$plateNumberValue = $plateNumber === "" ? null : $plateNumber;

mysqli_stmt_bind_param(
    $insertRequest,
    "issssssssddddss",
    $customerId,
    $vehicleType,
    $vehicleBrandValue,
    $vehicleModelValue,
    $vehicleColorValue,
    $plateNumberValue,
    $issue,
    $location,
    $preferredSchedule,
    $estimatedMin,
    $estimatedMax,
    $latitudeValue,
    $longitudeValue,
    $locationLandmarkValue,
    $submissionToken
);

mysqli_stmt_execute($insertRequest);
$requestId = (int) mysqli_insert_id($conn);
mysqli_stmt_close($insertRequest);


    if ($serviceId !== null) {
        $insertService = mysqli_prepare(
            $conn,
            "INSERT INTO request_services (request_id, service_id, quantity, service_price)
             VALUES (?, ?, 1, ?)"
        );
        mysqli_stmt_bind_param($insertService, "iid", $requestId, $serviceId, $servicePrice);
        mysqli_stmt_execute($insertService);
        mysqli_stmt_close($insertService);
    }

    $insertHistory = mysqli_prepare(
        $conn,
        "INSERT INTO request_status_history
            (request_id, updated_by, previous_status, new_status, remarks)
         VALUES (?, ?, NULL, 'pending', 'Request submitted by customer.')"
    );
    mysqli_stmt_bind_param($insertHistory, "ii", $requestId, $customerId);
    mysqli_stmt_execute($insertHistory);
    mysqli_stmt_close($insertHistory);

    $customerName = (string) ($_SESSION["full_name"] ?? "A customer");
    $requestDescription = trim($serviceName !== "" ? $serviceName : $issue);
    $vehicleDescription = trim(implode(" ", array_filter([
        $vehicleType,
        $vehicleBrand,
        $vehicleModel
    ])));
    $adminTitle = "New Customer Service Request";
    $adminMessage = $customerName . " submitted request #" . $requestId
        . " for " . $requestDescription . " (" . $vehicleDescription . "). Location: "
        . $location . ($locationLandmarkValue !== null ? " — " . $locationLandmarkValue : "")
        . ". Status: Pending.";
    $adminNotification = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         SELECT user_id, ?, ?, ?
         FROM users
         WHERE role = 'admin' AND account_status = 'active'"
    );
    mysqli_stmt_bind_param($adminNotification, "iss", $requestId, $adminTitle, $adminMessage);
    mysqli_stmt_execute($adminNotification);
    if (mysqli_stmt_affected_rows($adminNotification) < 1) {
        mysqli_stmt_close($adminNotification);
        mysqli_rollback($conn);
        booking_response(500, "We couldn't notify the service team. Please try again.");
    }
    mysqli_stmt_close($adminNotification);

    $customerTitle = "Repair request submitted";
    $customerMessage = "Your request #" . $requestId . " for " . $requestDescription
        . " (" . $vehicleDescription . ") was submitted and is pending review.";
    $customerNotification = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $customerNotification,
        "iiss",
        $customerId,
        $requestId,
        $customerTitle,
        $customerMessage
    );
    mysqli_stmt_execute($customerNotification);
    mysqli_stmt_close($customerNotification);

    if ($preferredSchedule !== null) {
        $scheduleDate = $schedule->format("Y-m-d");
        $scheduleTime = $schedule->format("H:i:s");
        $vehicleInfo = trim(implode(" / ", array_filter([
            $vehicleType,
            trim(implode(" ", array_filter([$vehicleBrand, $vehicleModel])))
        ])));
        if ($vehicleInfo === "") {
            $vehicleInfo = $vehicleType;
        }
        $scheduleServiceName = $serviceName !== "" ? $serviceName : "Repair Service";
        $requestNumber = "Request #" . $requestId;
        $insertSchedule = mysqli_prepare(
            $conn,
            "INSERT INTO schedules
                (request_id, customer_id, mechanic_id, service_name, vehicle_info,
                 schedule_date, schedule_time, status, request_number)
             VALUES (?, ?, 0, ?, ?, ?, ?, 'Pending', ?)
             ON DUPLICATE KEY UPDATE
                customer_id = VALUES(customer_id),
                service_name = VALUES(service_name),
                vehicle_info = VALUES(vehicle_info),
                schedule_date = VALUES(schedule_date),
                schedule_time = VALUES(schedule_time),
                status = VALUES(status),
                request_number = VALUES(request_number)"
        );
        mysqli_stmt_bind_param(
            $insertSchedule,
            "iisssss",
            $requestId,
            $customerId,
            $scheduleServiceName,
            $vehicleInfo,
            $scheduleDate,
            $scheduleTime,
            $requestNumber
        );
        mysqli_stmt_execute($insertSchedule);
        mysqli_stmt_close($insertSchedule);
    }

    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The booking transaction could not be committed.");
    }
    if ($phone !== "") {
        $_SESSION["phone_number"] = $phone;
    }
} catch (mysqli_sql_exception $error) {
    $databaseError = mysqli_errno($conn);
    mysqli_rollback($conn);
    if ($databaseError === 1062) {
        $duplicateLookup = mysqli_prepare(
            $conn,
            "SELECT request_id
             FROM service_requests
             WHERE customer_id = ? AND submission_token = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($duplicateLookup, "is", $customerId, $submissionToken);
        mysqli_stmt_execute($duplicateLookup);
        $duplicateRequest = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateLookup));
        mysqli_stmt_close($duplicateLookup);
        if ($duplicateRequest) {
            booking_response(200, "Your service request has already been submitted.", (int) $duplicateRequest["request_id"]);
        }
    }
    error_log("Unable to save a customer service request: " . $error->getMessage());
    booking_response(500, "We couldn't save your request. Please try again.");
}

booking_response(201, "Your service request has been submitted.", $requestId);