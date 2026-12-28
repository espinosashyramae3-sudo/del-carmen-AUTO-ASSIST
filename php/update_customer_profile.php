<?php

require_once __DIR__ . "/database.php";
require_once __DIR__ . "/service_request_api_helpers.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    service_request_api_response(405, [
        "success" => false,
        "message" => "Invalid request method."
    ]);
}

$customerId = service_request_api_user_id("customer");
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    service_request_api_response(403, [
        "success" => false,
        "message" => "Your session has expired. Refresh the page and try again."
    ]);
}

$fullName = trim((string) ($_POST["fullName"] ?? ""));
$email = trim((string) ($_POST["email"] ?? ""));
$phone = trim((string) ($_POST["phone"] ?? ""));
$address = trim((string) ($_POST["address"] ?? ""));
if (
    $fullName === "" || strlen($fullName) > 150 ||
    strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    strlen($phone) > 25 ||
    ($phone !== "" && !preg_match('/^[0-9+\s().-]{7,25}$/', $phone)) ||
    strlen($address) > 2000
) {
    service_request_api_response(422, [
        "success" => false,
        "message" => "Enter a valid name, email address, phone number, and address."
    ]);
}

$update = null;

try {
    $update = mysqli_prepare(
        $conn,
        "UPDATE users
         SET full_name = ?, email = ?, phone_number = ?, address = ?
         WHERE user_id = ? AND role = 'customer'"
    );
    if (!$update) {
        throw new mysqli_sql_exception(mysqli_error($conn));
    }
    mysqli_stmt_bind_param($update, "ssssi", $fullName, $email, $phone, $address, $customerId);
    mysqli_stmt_execute($update);
    mysqli_stmt_close($update);
    $update = null;
} catch (mysqli_sql_exception $error) {
    if ($update instanceof mysqli_stmt) {
        mysqli_stmt_close($update);
    }
    if ((int) $error->getCode() === 1062) {
        service_request_api_response(409, [
            "success" => false,
            "message" => "That email address is already associated with another account."
        ]);
    }
    error_log("Unable to update customer profile: " . $error->getMessage());
    service_request_api_response(500, [
        "success" => false,
        "message" => "We couldn't save your profile. Please try again."
    ]);
}

$_SESSION["full_name"] = $fullName;
$_SESSION["email"] = $email;
$_SESSION["phone_number"] = $phone;
$_SESSION["address"] = $address;

service_request_api_response(200, [
    "success" => true,
    "message" => "Your profile has been saved to your account.",
    "profile" => [
        "fullName" => $fullName,
        "email" => $email,
        "phone" => $phone,
        "address" => $address
    ]
]);