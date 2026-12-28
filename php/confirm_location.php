<?php
declare(strict_types=1);

require_once __DIR__ . "/auth_helpers.php";
require_user_role("customer", "Client_Sign-In.php");

require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=UTF-8");

function sendJsonResponse(
    int $statusCode,
    bool $success,
    string $message,
    array $extra = []
): void {
    http_response_code($statusCode);

    echo json_encode(
        array_merge([
            "success" => $success,
            "message" => $message
        ], $extra)
    );

    exit;
}

// Only accept POST requests.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJsonResponse(405, false, "Invalid request method.");
}

// Get the logged-in customer.
$customerId = (int) ($_SESSION["user_id"] ?? 0);

if ($customerId <= 0) {
    sendJsonResponse(401, false, "Please log in again.");
}

// Validate CSRF token.
$submittedToken = $_POST["csrf_token"] ?? "";
$sessionToken = csrf_token();

if (
    !is_string($submittedToken) ||
    !is_string($sessionToken) ||
    !hash_equals($sessionToken, $submittedToken)
) {
    sendJsonResponse(
        403,
        false,
        "Your session has expired. Refresh the page and try again."
    );
}

// Get customer location details.
$address = trim($_POST["address"] ?? "");
$landmark = trim($_POST["landmark"] ?? "");

$latitude = filter_var(
    $_POST["latitude"] ?? null,
    FILTER_VALIDATE_FLOAT
);

$longitude = filter_var(
    $_POST["longitude"] ?? null,
    FILTER_VALIDATE_FLOAT
);

// Validate address.
if ($address === "" || strlen($address) > 160) {
    sendJsonResponse(
        422,
        false,
        "Please enter a valid breakdown address."
    );
}

if (strlen($landmark) > 255) {
    sendJsonResponse(
        422,
        false,
        "The landmark must not exceed 255 characters."
    );
}

// Validate coordinates.
if (
    $latitude === false ||
    $longitude === false ||
    $latitude < -90 ||
    $latitude > 90 ||
    $longitude < -180 ||
    $longitude > 180
) {
    sendJsonResponse(
        422,
        false,
        "Please select a valid location on the map."
    );
}

try {

    mysqli_begin_transaction($conn);

    // STEP 1: Save the confirmed location.
    $insertLocation = mysqli_prepare(
        $conn,
        "INSERT INTO breakdown_locations
        (
            customer_id,
            address,
            landmark,
            latitude,
            longitude,
            status,
            created_at
        )
        VALUES (?, ?, ?, ?, ?, 'pending', NOW())"
    );

    mysqli_stmt_bind_param(
        $insertLocation,
        "issdd",
        $customerId,
        $address,
        $landmark,
        $latitude,
        $longitude
    );

    // Use the correct mysqli bind types: i, s, s, d, d.
    mysqli_stmt_execute($insertLocation);

    $locationId = (int) mysqli_insert_id($conn);

    mysqli_stmt_close($insertLocation);

    if ($locationId <= 0) {
        throw new Exception("Failed to save the breakdown location.");
    }

    // STEP 2: Get the customer's name.
    $customerQuery = mysqli_prepare(
        $conn,
        "SELECT full_name
         FROM users
         WHERE user_id = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param(
        $customerQuery,
        "i",
        $customerId
    );

    mysqli_stmt_execute($customerQuery);

    $customerResult = mysqli_stmt_get_result($customerQuery);
    $customer = mysqli_fetch_assoc($customerResult);

    mysqli_stmt_close($customerQuery);

    $customerName = $customer["full_name"] ?? "A customer";

    // STEP 3: Prepare the admin notification.
    $message = $customerName .
        " confirmed a vehicle breakdown location at " .
        $address . ".";

    // STEP 4: Notify each active admin in the inbox shown by Admin_Notifications.php.
    $notificationQuery = mysqli_prepare(
        $conn,
        "INSERT INTO admin_notifications
            (admin_id, message, notification_type, related_id, is_read, created_at)
         SELECT user_id, ?, 'breakdown_location', ?, 0, NOW()
         FROM users
         WHERE role = 'admin' AND account_status = 'active'"
    );

    mysqli_stmt_bind_param($notificationQuery, "si", $message, $locationId);
    mysqli_stmt_execute($notificationQuery);
    $adminCount = mysqli_stmt_affected_rows($notificationQuery);
    mysqli_stmt_close($notificationQuery);

    if ($adminCount < 1) {
        throw new Exception(
            "No active admin account was notified. The location was not submitted."
        );
    }

    // STEP 5: Commit the location and notifications together.
    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception(
            "The location confirmation could not be committed."
        );
    }

    sendJsonResponse(
        200,
        true,
        "Your breakdown location has been confirmed and the admin has been notified.",
        [
            "locationId" => $locationId,
            "adminNotifications" => $adminCount
        ]
    );

} catch (Throwable $error) {

    mysqli_rollback($conn);

    error_log(
        "Confirm location error: " . $error->getMessage()
    );

    sendJsonResponse(
        500,
        false,
        "Unable to confirm your location right now. Please try again."
    );
}
