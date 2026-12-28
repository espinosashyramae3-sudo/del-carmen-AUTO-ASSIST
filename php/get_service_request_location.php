<?php
require_once __DIR__ . "/service_request_api_helpers.php";

$userId = service_request_api_user_id();
$requestId = service_request_api_request_id($_GET["request_id"] ?? null);
if ($requestId < 1) {
    service_request_api_response(422, ["success" => false, "message" => "Choose a valid service request."]);
}

try {
    $query = mysqli_prepare(
        $conn,
        "SELECT r.request_id, r.customer_id, r.vehicle_type, r.vehicle_brand,
                r.vehicle_model, r.vehicle_color, r.plate_number,
                r.problem_description, r.service_location, r.location_landmark,
                r.latitude, r.longitude, r.request_status, r.created_at,
                u.full_name, u.phone_number
         FROM service_requests r
         INNER JOIN users u ON u.user_id = r.customer_id
         WHERE r.request_id = ? AND (? = 'admin' OR r.customer_id = ?)
         LIMIT 1"
    );
    $role = $_SESSION["role"];
    mysqli_stmt_bind_param($query, "isi", $requestId, $role, $userId);
    mysqli_stmt_execute($query);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    mysqli_stmt_close($query);

    if (!$request) {
        service_request_api_response(404, ["success" => false, "message" => "That service request is not available."]);
    }
    service_request_api_response(200, ["success" => true, "request" => $request]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to load service request location: " . $error->getMessage());
    service_request_api_response(500, ["success" => false, "message" => "The service location is temporarily unavailable."]);
}
