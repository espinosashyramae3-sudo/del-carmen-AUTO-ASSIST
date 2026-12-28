<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

function service_request_api_response($status, array $payload)
{
    http_response_code($status);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($payload);
    exit;
}

function service_request_api_user_id($requiredRole = null)
{
    if (
        !isset($_SESSION["user_id"], $_SESSION["role"]) ||
        ($requiredRole !== null && $_SESSION["role"] !== $requiredRole) ||
        !in_array($_SESSION["role"], ["customer", "admin"], true)
    ) {
        service_request_api_response(401, [
            "success" => false,
            "message" => "Please sign in with an authorized account."
        ]);
    }

    $passiveRequest = (string) ($_GET["passive"] ?? $_POST["passive"] ?? "") === "1";
    if (!$passiveRequest) {
        touch_user_session();
    }

    return (int) $_SESSION["user_id"];
}

function service_request_api_request_id($value)
{
    $requestId = filter_var($value, FILTER_VALIDATE_INT);
    return $requestId !== false && $requestId > 0 ? (int) $requestId : 0;
}

function service_request_api_get_owned_request(mysqli $connection, $requestId, $userId, $role)
{
    $query = mysqli_prepare(
        $connection,
        "SELECT request_id, customer_id, request_status
         FROM service_requests
         WHERE request_id = ? AND (? = 'admin' OR customer_id = ?)
         LIMIT 1"
    );
    mysqli_stmt_bind_param($query, "isi", $requestId, $role, $userId);
    mysqli_stmt_execute($query);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($query));
    mysqli_stmt_close($query);
    return $request ?: null;
}

function service_request_api_valid_coordinates($latitude, $longitude)
{
    if (
        !is_string($latitude) || !is_numeric($latitude) ||
        !is_string($longitude) || !is_numeric($longitude)
    ) {
        return false;
    }

    return (float) $latitude >= -90 && (float) $latitude <= 90 &&
        (float) $longitude >= -180 && (float) $longitude <= 180;
}
