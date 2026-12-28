<?php
require_once __DIR__ . "/service_request_api_helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    service_request_api_response(405, ["success" => false, "message" => "This endpoint accepts location updates only."]);
}

$userId = service_request_api_user_id();
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    service_request_api_response(403, ["success" => false, "message" => "Your session has expired. Refresh and try again."]);
}

$requestId = service_request_api_request_id($_POST["request_id"] ?? null);
$latitude = $_POST["latitude"] ?? null;
$longitude = $_POST["longitude"] ?? null;
$address = isset($_POST["service_location"]) && is_string($_POST["service_location"])
    ? trim($_POST["service_location"])
    : "";
$landmark = isset($_POST["location_landmark"]) && is_string($_POST["location_landmark"])
    ? trim($_POST["location_landmark"])
    : "";

if (
    $requestId < 1 || !service_request_api_valid_coordinates($latitude, $longitude) ||
    $address === "" || strlen($address) > 160 || strlen($landmark) > 255
) {
    service_request_api_response(422, ["success" => false, "message" => "Provide a valid address, landmark, and map location."]);
}

$role = $_SESSION["role"];
mysqli_begin_transaction($conn);
try {
    $lookup = mysqli_prepare(
        $conn,
        "SELECT customer_id, request_status, latitude, longitude, service_location, location_landmark
         FROM service_requests
         WHERE request_id = ? AND (? = 'admin' OR customer_id = ?)
         FOR UPDATE"
    );
    mysqli_stmt_bind_param($lookup, "isi", $requestId, $role, $userId);
    mysqli_stmt_execute($lookup);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);

    if (!$request) {
        mysqli_rollback($conn);
        service_request_api_response(404, ["success" => false, "message" => "That service request is not available."]);
    }
    if ($role === "customer" && $request["request_status"] !== "pending") {
        mysqli_rollback($conn);
        service_request_api_response(409, [
            "success" => false,
            "message" => "Location changes are available while a request is pending. Please message the service team for other requests."
        ]);
    }

    $latitudeValue = round((float) $latitude, 7);
    $longitudeValue = round((float) $longitude, 7);
    $landmarkValue = $landmark === "" ? null : $landmark;
    $changed = $request["latitude"] === null ||
        (float) $request["latitude"] !== $latitudeValue ||
        (float) $request["longitude"] !== $longitudeValue ||
        $request["service_location"] !== $address ||
        $request["location_landmark"] !== $landmarkValue;

    if ($changed) {
        $update = mysqli_prepare(
            $conn,
            "UPDATE service_requests
             SET latitude = ?, longitude = ?, service_location = ?, location_landmark = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE request_id = ?"
        );
        mysqli_stmt_bind_param($update, "ddssi", $latitudeValue, $longitudeValue, $address, $landmarkValue, $requestId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);

        $customerId = (int) $request["customer_id"];
        $title = "Service request location updated";
        $message = "The location for request #" . $requestId . " was updated to " . $address
            . ($landmarkValue !== null ? " (near " . $landmarkValue . ")." : ".");
        if ($role === "admin") {
            $notification = mysqli_prepare(
                $conn,
                "INSERT INTO notifications (user_id, request_id, title, message)
                 VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($notification, "iiss", $customerId, $requestId, $title, $message);
            mysqli_stmt_execute($notification);
            mysqli_stmt_close($notification);
        } else {
            $notification = mysqli_prepare(
                $conn,
                "INSERT INTO notifications (user_id, request_id, title, message)
                 SELECT user_id, ?, ?, ?
                 FROM users
                 WHERE role = 'admin' AND account_status = 'active'"
            );
            mysqli_stmt_bind_param($notification, "iss", $requestId, $title, $message);
            mysqli_stmt_execute($notification);
            mysqli_stmt_close($notification);
        }
    }

    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The location transaction could not be committed.");
    }
    service_request_api_response(200, [
        "success" => true,
        "changed" => $changed,
        "message" => $changed ? "The service location was updated." : "The service location is unchanged."
    ]);
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conn);
    error_log("Unable to update service request location: " . $error->getMessage());
    service_request_api_response(500, ["success" => false, "message" => "We couldn't update the service location."]);
}
