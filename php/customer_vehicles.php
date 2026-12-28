<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function customer_vehicle_response($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function customer_vehicle_input($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? trim($_POST[$key])
        : "";
}

if (!isset($_SESSION["user_id"], $_SESSION["role"]) || $_SESSION["role"] !== "customer") {
    customer_vehicle_response(401, [
        "success" => false,
        "message" => "Please sign in as a customer to manage your vehicles."
    ]);
}
touch_user_session();

$customerId = (int) $_SESSION["user_id"];

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $query = mysqli_prepare(
            $conn,
            "SELECT vehicle_id, vehicle_type, vehicle_brand, vehicle_model,
                    vehicle_color, plate_number, created_at
             FROM customer_vehicles
             WHERE customer_id = ?
             ORDER BY created_at DESC, vehicle_id DESC"
        );
        mysqli_stmt_bind_param($query, "i", $customerId);
        mysqli_stmt_execute($query);
        $result = mysqli_stmt_get_result($query);
        $vehicles = [];
        while ($vehicle = mysqli_fetch_assoc($result)) {
            $vehicles[] = $vehicle;
        }
        mysqli_stmt_close($query);
        customer_vehicle_response(200, ["success" => true, "vehicles" => $vehicles]);
    }

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        customer_vehicle_response(405, [
            "success" => false,
            "message" => "This endpoint accepts vehicle list and save requests only."
        ]);
    }

    if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
        customer_vehicle_response(403, [
            "success" => false,
            "message" => "Your session has expired. Refresh the page and try again."
        ]);
    }

    $vehicleType = customer_vehicle_input("vehicle_type");
    $vehicleBrand = customer_vehicle_input("vehicle_brand");
    $vehicleModel = customer_vehicle_input("vehicle_model");
    $vehicleColor = customer_vehicle_input("vehicle_color");
    $plateNumber = customer_vehicle_input("plate_number");

    if (
        $vehicleType === "" || strlen($vehicleType) > 80 ||
        $vehicleModel === "" || strlen($vehicleModel) > 100 ||
        strlen($vehicleBrand) > 100 ||
        strlen($vehicleColor) > 50 ||
        strlen($plateNumber) > 30
    ) {
        customer_vehicle_response(422, [
            "success" => false,
            "message" => "Enter a valid vehicle type and make/model. Other fields must fit their limits."
        ]);
    }

    $vehicleBrand = $vehicleBrand === "" ? null : $vehicleBrand;
    $vehicleColor = $vehicleColor === "" ? null : $vehicleColor;
    $plateNumber = $plateNumber === "" ? null : $plateNumber;

    $insert = mysqli_prepare(
        $conn,
        "INSERT INTO customer_vehicles
            (customer_id, vehicle_type, vehicle_brand, vehicle_model, vehicle_color, plate_number)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $insert,
        "isssss",
        $customerId,
        $vehicleType,
        $vehicleBrand,
        $vehicleModel,
        $vehicleColor,
        $plateNumber
    );
    mysqli_stmt_execute($insert);
    $vehicleId = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($insert);

    customer_vehicle_response(201, [
        "success" => true,
        "message" => "Vehicle added to your garage.",
        "vehicle" => [
            "vehicle_id" => $vehicleId,
            "vehicle_type" => $vehicleType,
            "vehicle_brand" => $vehicleBrand,
            "vehicle_model" => $vehicleModel,
            "vehicle_color" => $vehicleColor,
            "plate_number" => $plateNumber
        ]
    ]);
} catch (mysqli_sql_exception $error) {
    error_log("Unable to load or save customer vehicles: " . $error->getMessage());
    customer_vehicle_response(500, [
        "success" => false,
        "message" => "Your vehicles could not be loaded or saved. Please try again."
    ]);
}
