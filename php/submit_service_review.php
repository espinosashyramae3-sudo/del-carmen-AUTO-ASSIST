<?php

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

$requestId = service_request_api_request_id($_POST["request_id"] ?? null);
$rating = filter_var($_POST["rating"] ?? null, FILTER_VALIDATE_INT);
$comments = trim((string) ($_POST["comments"] ?? ""));
if ($requestId < 1 || $rating === false || $rating < 1 || $rating > 5 || strlen($comments) > 4000) {
    service_request_api_response(422, [
        "success" => false,
        "message" => "Choose a rating from 1 to 5 and enter a review of 4,000 characters or fewer."
    ]);
}

mysqli_begin_transaction($conn);
try {
    $requestLookup = mysqli_prepare(
        $conn,
        "SELECT request_id, request_status
         FROM service_requests
         WHERE request_id = ? AND customer_id = ?
         FOR UPDATE"
    );
    mysqli_stmt_bind_param($requestLookup, "ii", $requestId, $customerId);
    mysqli_stmt_execute($requestLookup);
    $request = mysqli_fetch_assoc(mysqli_stmt_get_result($requestLookup));
    mysqli_stmt_close($requestLookup);

    if (!$request || $request["request_status"] !== "completed") {
        mysqli_rollback($conn);
        service_request_api_response(403, [
            "success" => false,
            "message" => "Only your completed service requests can be reviewed."
        ]);
    }

    $existingReview = mysqli_prepare(
        $conn,
        "SELECT review_id FROM reviews WHERE request_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($existingReview, "i", $requestId);
    mysqli_stmt_execute($existingReview);
    $alreadyReviewed = mysqli_fetch_assoc(mysqli_stmt_get_result($existingReview));
    mysqli_stmt_close($existingReview);
    if ($alreadyReviewed) {
        mysqli_rollback($conn);
        service_request_api_response(409, [
            "success" => false,
            "message" => "A review has already been submitted for this service request."
        ]);
    }

    $insertReview = mysqli_prepare(
        $conn,
        "INSERT INTO reviews (request_id, customer_id, rating, comments)
         VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($insertReview, "iiis", $requestId, $customerId, $rating, $comments);
    mysqli_stmt_execute($insertReview);
    mysqli_stmt_close($insertReview);

    $serviceLookup = mysqli_prepare(
        $conn,
        "SELECT COALESCE(
             GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', '),
             r.problem_description
         ) AS service_name
         FROM service_requests r
         LEFT JOIN request_services rs ON rs.request_id = r.request_id
         LEFT JOIN services s ON s.service_id = rs.service_id
         WHERE r.request_id = ?
         GROUP BY r.request_id, r.problem_description"
    );
    mysqli_stmt_bind_param($serviceLookup, "i", $requestId);
    mysqli_stmt_execute($serviceLookup);
    $service = mysqli_fetch_assoc(mysqli_stmt_get_result($serviceLookup));
    mysqli_stmt_close($serviceLookup);

    $customerName = "A customer";
    $customerLookup = mysqli_prepare(
        $conn,
        "SELECT full_name FROM users WHERE user_id = ? AND role = 'customer' LIMIT 1"
    );
    mysqli_stmt_bind_param($customerLookup, "i", $customerId);
    mysqli_stmt_execute($customerLookup);
    $customer = mysqli_fetch_assoc(mysqli_stmt_get_result($customerLookup));
    mysqli_stmt_close($customerLookup);
    if ($customer) {
        $customerName = $customer["full_name"];
    }

    $title = "New customer review";
    $message = $customerName . " reviewed " . ($service["service_name"] ?? "a completed service")
        . " for request #" . $requestId . " (" . $rating . "/5 stars).";
    $adminNotifications = mysqli_prepare(
        $conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         SELECT user_id, ?, ?, ?
         FROM users
         WHERE role = 'admin'"
    );
    mysqli_stmt_bind_param($adminNotifications, "iss", $requestId, $title, $message);
    mysqli_stmt_execute($adminNotifications);
    mysqli_stmt_close($adminNotifications);

    if (!mysqli_commit($conn)) {
        throw new mysqli_sql_exception("The review transaction could not be committed.");
    }
} catch (mysqli_sql_exception $error) {
    mysqli_rollback($conn);
    if ((int) $error->getCode() === 1062) {
        service_request_api_response(409, [
            "success" => false,
            "message" => "A review has already been submitted for this service request."
        ]);
    }
    error_log("Unable to save service review: " . $error->getMessage());
    service_request_api_response(500, [
        "success" => false,
        "message" => "We couldn't save your review. Please try again."
    ]);
}

service_request_api_response(200, [
    "success" => true,
    "message" => "Thank you. Your review has been saved.",
    "rating" => $rating,
    "comments" => $comments
]);
