<?php
require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";
require_user_role("admin", "../Admin_Sign-In.php");

header("Content-Type: application/json; charset=utf-8");

$customerId = isset($_GET["customer_id"]) ? (int) $_GET["customer_id"] : 0;
if ($customerId <= 0) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Invalid customer ID.",
        "records" => []
    ]);
    exit;
}

$sql = "SELECT r.request_id,
               r.customer_id,
               r.vehicle_type,
               r.vehicle_brand,
               r.vehicle_model,
               r.vehicle_color,
               r.plate_number,
               r.problem_description,
               r.service_location,
               r.request_status,
               r.created_at,
               u.full_name,
               u.phone_number,
               COALESCE(requested_services.services, r.problem_description) AS services
        FROM service_requests r
        INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
        LEFT JOIN (
            SELECT rs.request_id,
                   GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
            FROM request_services rs
            INNER JOIN services s ON s.service_id = rs.service_id
            GROUP BY rs.request_id
        ) requested_services ON requested_services.request_id = r.request_id
        WHERE r.customer_id = ?
          AND r.deleted_at IS NULL
        ORDER BY r.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    error_log("Failed to prepare customer service history query: " . mysqli_error($conn));
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Unable to load service history.",
        "records" => []
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $customerId);
if (!mysqli_stmt_execute($stmt)) {
    error_log("Failed to execute customer service history query: " . mysqli_error($conn));
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Unable to load service history.",
        "records" => []
    ]);
    exit;
}

$result = mysqli_stmt_get_result($stmt);
$records = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode([
    "success" => true,
    "customer_id" => $customerId,
    "records" => $records
]);