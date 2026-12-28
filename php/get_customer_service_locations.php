<?php
require_once __DIR__ . "/service_request_api_helpers.php";

$userId = service_request_api_user_id();
$role = $_SESSION["role"];

try {
    $query = mysqli_prepare(
        $conn,
        "SELECT r.request_id, r.customer_id, r.vehicle_type, r.vehicle_brand,
                r.vehicle_model, r.vehicle_color, r.plate_number,
                r.problem_description, r.service_location, r.location_landmark,
                r.latitude, r.longitude, r.request_status, r.created_at,
                u.full_name, u.phone_number,
                COALESCE(requested_services.services, r.problem_description) AS requested_service
         FROM service_requests r
         INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
         LEFT JOIN (
             SELECT rs.request_id,
                    GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
             FROM request_services rs
             INNER JOIN services s ON s.service_id = rs.service_id
             GROUP BY rs.request_id
         ) requested_services ON requested_services.request_id = r.request_id
         WHERE r.latitude BETWEEN -90 AND 90
           AND r.longitude BETWEEN -180 AND 180
           AND (? = 'admin' OR r.customer_id = ?)
         ORDER BY r.updated_at DESC, r.request_id DESC"
    );
    mysqli_stmt_bind_param($query, "si", $role, $userId);
    mysqli_stmt_execute($query);
    $locations = mysqli_fetch_all(mysqli_stmt_get_result($query), MYSQLI_ASSOC);
    mysqli_stmt_close($query);
    service_request_api_response(200, ["success" => true, "locations" => $locations]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to load service request map locations: " . $error->getMessage());
    service_request_api_response(500, [
        "success" => false,
        "message" => "Service request locations are temporarily unavailable."
    ]);
}
