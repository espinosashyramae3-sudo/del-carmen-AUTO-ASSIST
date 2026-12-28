<?php

require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function services_response($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function services_input($key)
{
    return isset($_POST[$key]) && is_string($_POST[$key])
        ? trim($_POST[$key])
        : "";
}
function service_record($row)
{
    return [
        "id" => (int) $row["service_id"],
        "name" => $row["service_name"],
        "category" => $row["category"],
        "description" => $row["description"] ?? "",
        "price" => (float) $row["base_price"],
        "image" => $row["service_image"] ?? "",
        "imageUrl" => !empty($row["service_image"])
            ? "../../" . $row["service_image"]
            : "",
        "duration" => $row["estimated_duration"] ?? "",
        "vehicle" => $row["vehicle_compatibility"] ?? "",
        "includes" => $row["service_includes"] ?? "",
        "notes" => $row["service_notes"] ?? "",
        "availability" => $row["availability"],
        "displayOrder" => (int) $row["display_order"],
        "deleted_at" => $row["deleted_at"] ?? null
    ];
}

if (!isset($_SESSION["user_id"], $_SESSION["role"]) ||
    !in_array($_SESSION["role"], ["admin", "customer"], true)) {
    services_response(401, ["success" => false, "message" => "Please sign in to view services."]);
}
touch_user_session();

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    try {

$sql = "SELECT service_id, service_name, category, description, base_price,
               service_image, estimated_duration, vehicle_compatibility,
               service_includes, service_notes, availability, display_order
        FROM services
        WHERE deleted_at IS NULL";

if ($_SESSION["role"] === "customer") {
    $sql .= " AND availability = 'available'";
}



        $sql .= " ORDER BY display_order ASC, service_id ASC";
        $result = mysqli_query($conn, $sql);
        $services = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $services[] = service_record($row);
        }
        mysqli_free_result($result);
        services_response(200, ["success" => true, "services" => $services]);
    } catch (Throwable $error) {
        error_log("Unable to load services: " . $error->getMessage());
        services_response(500, ["success" => false, "message" => "Services could not be loaded. Please try again."]);
    }
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Allow: GET, POST");
    services_response(405, ["success" => false, "message" => "This endpoint accepts service reads and admin saves only."]);
}

if ($_SESSION["role"] !== "admin") {
    services_response(403, ["success" => false, "message" => "Only an admin can change services."]);
}

if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    services_response(403, ["success" => false, "message" => "Your session has expired. Refresh the page and try again."]);
}















// ==========================================
// DELETE SERVICE - ADMIN ONLY
// ==========================================

if (services_input("action") === "delete") {

    $deleteServiceId = services_input("serviceId");

    // Validate service ID
    if ($deleteServiceId === "" ||
        !ctype_digit($deleteServiceId) ||
        (int) $deleteServiceId < 1) {

        services_response(422, [
            "success" => false,
            "message" => "Invalid service ID."
        ]);
    }

    try {

        $deleteId = (int) $deleteServiceId;

// Check whether the service exists and has not already been deleted.
$lookup = mysqli_prepare(
    $conn,
    "SELECT service_id
     FROM services
     WHERE service_id = ?
     AND deleted_at IS NULL
     LIMIT 1"
);

if (!$lookup) {
    throw new Exception(mysqli_error($conn));
}

mysqli_stmt_bind_param($lookup, "i", $deleteId);
mysqli_stmt_execute($lookup);

$existingService = mysqli_fetch_assoc(
    mysqli_stmt_get_result($lookup)
);

mysqli_stmt_close($lookup);

if (!$existingService) {
    services_response(404, [
        "success" => false,
        "message" => "This service no longer exists or has already been deleted."
    ]);
}

// Soft-delete: preserve the service record and its image.
$deleteStatement = mysqli_prepare(
    $conn,
    "UPDATE services
     SET deleted_at = CURRENT_TIMESTAMP
     WHERE service_id = ?
     AND deleted_at IS NULL"
);

if (!$deleteStatement) {
    throw new Exception(mysqli_error($conn));
}

mysqli_stmt_bind_param($deleteStatement, "i", $deleteId);

if (!mysqli_stmt_execute($deleteStatement)) {
    $statementError = mysqli_stmt_error($deleteStatement);
    mysqli_stmt_close($deleteStatement);
    throw new Exception($statementError);
}

$deletedRows = mysqli_stmt_affected_rows($deleteStatement);
mysqli_stmt_close($deleteStatement);

if ($deletedRows !== 1) {
    services_response(500, [
        "success" => false,
        "message" => "The service could not be deleted."
    ]);
}

        services_response(200, [
            "success" => true,
            "message" => "Service successfully deleted.",
            "serviceId" => $deleteId
        ]);

    } catch (Throwable $error) {

        error_log(
            "Unable to delete service: " . $error->getMessage()
        );

        services_response(500, [
            "success" => false,
            "message" => "The service could not be deleted. It may be connected to existing records."
        ]);
    }
}







// ==========================================
// LIST DELETED SERVICES - ADMIN ONLY
// ==========================================
if (services_input("action") === "list_deleted") {

    try {
        $sql = "SELECT service_id, service_name, category, description, base_price,
                       service_image, estimated_duration, vehicle_compatibility,
                       service_includes, service_notes, availability, display_order,
                       deleted_at
                FROM services
                WHERE deleted_at IS NOT NULL
                ORDER BY deleted_at DESC, service_id DESC";

        $result = mysqli_query($conn, $sql);

        if (!$result) {
            throw new Exception(mysqli_error($conn));
        }

        $deletedServices = [];

        while ($row = mysqli_fetch_assoc($result)) {
            $deletedServices[] = service_record($row);
        }

        mysqli_free_result($result);

        services_response(200, [
            "success" => true,
            "services" => $deletedServices
        ]);

    } catch (Throwable $error) {
        error_log("Unable to load deleted services: " . $error->getMessage());

        services_response(500, [
            "success" => false,
            "message" => "Deleted services could not be loaded."
        ]);
    }
}


// ==========================================
// RESTORE SERVICE - ADMIN ONLY
// ==========================================

if (services_input("action") === "restore") {

    $restoreServiceId = services_input("serviceId");

    if (
        $restoreServiceId === "" ||
        !ctype_digit($restoreServiceId) ||
        (int) $restoreServiceId < 1
    ) {
        services_response(422, [
            "success" => false,
            "message" => "Invalid service ID."
        ]);
    }

    try {
        $restoreId = (int) $restoreServiceId;

        $restoreStatement = mysqli_prepare(
            $conn,
            "UPDATE services
             SET deleted_at = NULL
             WHERE service_id = ?
             AND deleted_at IS NOT NULL"
        );

        if (!$restoreStatement) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $restoreStatement,
            "i",
            $restoreId
        );

        if (!mysqli_stmt_execute($restoreStatement)) {
            $statementError = mysqli_stmt_error($restoreStatement);
            mysqli_stmt_close($restoreStatement);

            throw new Exception($statementError);
        }

        $restoredRows = mysqli_stmt_affected_rows($restoreStatement);

        mysqli_stmt_close($restoreStatement);

        if ($restoredRows !== 1) {
            services_response(404, [
                "success" => false,
                "message" => "The deleted service could not be found or was already restored."
            ]);
        }

        services_response(200, [
            "success" => true,
            "message" => "Service successfully restored.",
            "serviceId" => $restoreId
        ]);

    } catch (Throwable $error) {
        error_log("Unable to restore service: " . $error->getMessage());
services_response(500, [
            "success" => false,
            "message" => "The service could not be restored. Please try again."
        ]);
    }
}


// ==========================================
// PERMANENTLY DELETE SERVICE - ADMIN ONLY
// ==========================================

if (services_input("action") === "delete_permanent") {

    $permanentDeleteId = services_input("serviceId");

    if (
        $permanentDeleteId === "" ||
        !ctype_digit($permanentDeleteId) ||
        (int) $permanentDeleteId < 1
    ) {
        services_response(422, [
            "success" => false,
            "message" => "Invalid service ID."
        ]);
    }

    try {
        $targetId = (int) $permanentDeleteId;

        $lookup = mysqli_prepare(
            $conn,
            "SELECT service_id, service_image
             FROM services
             WHERE service_id = ?
             LIMIT 1"
        );

        if (!$lookup) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($lookup, "i", $targetId);
        mysqli_stmt_execute($lookup);
        $existingService = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);

        if (!$existingService) {
            services_response(404, [
                "success" => false,
                "message" => "This service no longer exists in the database."
            ]);
        }

        // Burahin muna ang kaugnay na rows sa request_services kung mayroon
        $childCheck = mysqli_query($conn, "SHOW TABLES LIKE 'request_services'");
        if ($childCheck && mysqli_num_rows($childCheck) > 0) {
            $deleteChild = mysqli_prepare(
                $conn,
                "DELETE FROM request_services WHERE service_id = ?"
            );
            if ($deleteChild) {
                mysqli_stmt_bind_param($deleteChild, "i", $targetId);
                if (!mysqli_stmt_execute($deleteChild)) {
                    $childErr = mysqli_stmt_error($deleteChild);
                    mysqli_stmt_close($deleteChild);
                    throw new Exception($childErr);
                }
                mysqli_stmt_close($deleteChild);
            }
        }

        // Tuluyang burahin ang record sa services table
        $hardDelete = mysqli_prepare(
            $conn,
            "DELETE FROM services WHERE service_id = ?"
        );

        if (!$hardDelete) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param($hardDelete, "i", $targetId);

        if (!mysqli_stmt_execute($hardDelete)) {
            $statementError = mysqli_stmt_error($hardDelete);
            mysqli_stmt_close($hardDelete);
            throw new Exception($statementError);
        }

        $deletedRows = mysqli_stmt_affected_rows($hardDelete);
        mysqli_stmt_close($hardDelete);

        if ($deletedRows !== 1) {
            services_response(500, [
                "success" => false,
                "message" => "The service could not be permanently deleted."
            ]);
        }

        $serviceImage = $existingService["service_image"] ?? "";
        if (
            $serviceImage !== "" &&
            preg_match('/\Aassets\/uploads\/services\/[A-Za-z0-9_-]+\.(?:jpg|png|webp)\z/', $serviceImage) &&
            is_file(__DIR__ . "/../" . $serviceImage)
        ) {
            @unlink(__DIR__ . "/../" . $serviceImage);
        }

        services_response(200, [
            "success" => true,
            "message" => "Service permanently deleted from the database.",
            "serviceId" => $targetId
        ]);

    } catch (Throwable $error) {
        error_log("Unable to permanently delete service: " . $error->getMessage());

        services_response(500, [
            "success" => false,
            "message" => "The service could not be permanently deleted. It may still be linked to existing records."
        ]);
    }
}


$serviceId = services_input("serviceId");
$name = services_input("productName");
$category = services_input("productCategory");
$description = services_input("productDescription");
$priceInput = services_input("productPrice");
$duration = services_input("productDuration");
$vehicle = services_input("productVehicle");
$includes = services_input("productIncludes");
$notes = services_input("productNotes");
$displayOrderInput = services_input("displayOrder");
$availability = isset($_POST["availability"]) ? "available" : "unavailable";

if (
    ($serviceId !== "" && (!ctype_digit($serviceId) || (int) $serviceId < 1)) ||
    $name === "" || strlen($name) > 150 ||
    $category === "" || strlen($category) > 100 ||
    $description === "" || strlen($description) > 500 ||
    ($priceInput !== "" && (!is_numeric($priceInput) || (float) $priceInput < 0 || (float) $priceInput > 99999999.99)) ||
    strlen($duration) > 100 ||
    strlen($vehicle) > 255 ||
    strlen($includes) > 2000 ||
    strlen($notes) > 2000 ||
    $displayOrderInput === "" || !ctype_digit($displayOrderInput) || (int) $displayOrderInput > 2147483647
) {
    services_response(422, ["success" => false, "message" => "Please check the service name, category, price, details, and display order."]);
}

$duplicateCheck = mysqli_prepare(
    $conn,
 "SELECT service_id
 FROM services
 WHERE service_name = ?
 AND service_id <> ?
 AND deleted_at IS NULL
 LIMIT 1");
$duplicateExclusionId = $serviceId === "" ? 0 : (int) $serviceId;
mysqli_stmt_bind_param($duplicateCheck, "si", $name, $duplicateExclusionId);
mysqli_stmt_execute($duplicateCheck);
$duplicate = mysqli_fetch_assoc(mysqli_stmt_get_result($duplicateCheck));
mysqli_stmt_close($duplicateCheck);
if ($duplicate) {
    services_response(409, ["success" => false, "message" => "A service with that name already exists."]);
}

$existingImage = "";
if ($serviceId !== "") {
  $lookup = mysqli_prepare(
    $conn,
    "SELECT service_image
     FROM services
     WHERE service_id = ?
     AND deleted_at IS NULL"
);   mysqli_stmt_bind_param($lookup, "i", $serviceId);
    mysqli_stmt_execute($lookup);
    $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
    mysqli_stmt_close($lookup);
    if (!$existing) {
        services_response(404, ["success" => false, "message" => "That service no longer exists. Refresh and try again."]);
    }
    $existingImage = $existing["service_image"] ?? "";
}

$imagePath = $existingImage;
$newImagePath = "";
$upload = isset($_FILES["productImage"]) ? $_FILES["productImage"] : null;
if ($upload && $upload["error"] !== UPLOAD_ERR_NO_FILE) {
    if ($upload["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($upload["tmp_name"])) {
        services_response(422, ["success" => false, "message" => "The service picture could not be uploaded. Choose another image."]);
    }
    if ($upload["size"] < 1 || $upload["size"] > 5 * 1024 * 1024) {
        services_response(422, ["success" => false, "message" => "Service pictures must be smaller than 5 MB."]);
    }

    $imageInfo = @getimagesize($upload["tmp_name"]);
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($upload["tmp_name"]);
    $imageTypes = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];
    if (!$imageInfo || !isset($imageTypes[$mimeType]) || $imageInfo["mime"] !== $mimeType) {
        services_response(422, ["success" => false, "message" => "Choose a valid JPG, PNG, or WebP service picture."]);
    }

    $uploadDirectory = __DIR__ . "/../assets/uploads/services";
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        services_response(500, ["success" => false, "message" => "The service picture folder is unavailable."]);
    }
    $fileName = "service_" . bin2hex(random_bytes(16)) . "." . $imageTypes[$mimeType];
    if (!move_uploaded_file($upload["tmp_name"], $uploadDirectory . "/" . $fileName)) {
        services_response(500, ["success" => false, "message" => "The service picture could not be saved."]);
    }
    $newImagePath = "assets/uploads/services/" . $fileName;
    $imagePath = $newImagePath;
} elseif ($serviceId === "") {
    services_response(422, ["success" => false, "message" => "Choose a picture for the new service."]);
}

$price = $priceInput === "" ? "0.00" : number_format((float) $priceInput, 2, ".", "");
$displayOrder = (int) $displayOrderInput;
$savedId = $serviceId === "" ? 0 : (int) $serviceId;

try {
    if ($serviceId === "") {
        $statement = mysqli_prepare(
            $conn,
            "INSERT INTO services
                (service_name, category, description, base_price, availability, service_image,
                 estimated_duration, vehicle_compatibility, service_includes, service_notes, display_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $statement,
            "ssssssssssi",
            $name,
            $category,
            $description,
            $price,
            $availability,
            $imagePath,
            $duration,
            $vehicle,
            $includes,
            $notes,
            $displayOrder
        );
    } else {
        $statement = mysqli_prepare(
            $conn,
            "UPDATE services
             SET service_name = ?, category = ?, description = ?, base_price = ?, availability = ?,
                 service_image = ?, estimated_duration = ?, vehicle_compatibility = ?,
                 service_includes = ?, service_notes = ?, display_order = ?
             WHERE service_id = ?"
        );
        mysqli_stmt_bind_param(
            $statement,
            "ssssssssssii",
            $name,
            $category,
            $description,
            $price,
            $availability,
            $imagePath,
            $duration,
            $vehicle,
            $includes,
            $notes,
            $displayOrder,
            $savedId
        );
    }
    mysqli_stmt_execute($statement);
    if ($serviceId === "") {
        $savedId = (int) mysqli_insert_id($conn);
    }
    mysqli_stmt_close($statement);
} catch (Throwable $error) {
    if ($newImagePath !== "" && is_file(__DIR__ . "/../" . $newImagePath)) {
        unlink(__DIR__ . "/../" . $newImagePath);
    }
    error_log("Unable to save a service: " . $error->getMessage());
    services_response(500, ["success" => false, "message" => "The service could not be saved. Please try again."]);
}

if (
    $newImagePath !== "" &&
    preg_match('/\Aassets\/uploads\/services\/[A-Za-z0-9_-]+\.(?:jpg|png|webp)\z/', $existingImage) &&
    is_file(__DIR__ . "/../" . $existingImage) &&
    !unlink(__DIR__ . "/../" . $existingImage)
) {
    error_log("Unable to remove a replaced service picture: " . $existingImage);
}

services_response(200, [
    "success" => true,
    "message" => $serviceId === "" ? "Service added." : "Service updated.",
    "serviceId" => $savedId
]);
