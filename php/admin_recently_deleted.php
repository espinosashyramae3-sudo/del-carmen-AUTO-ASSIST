<?php
require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";
require_user_role("admin", "../Admin_Sign-In.php");

header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_SERVER["HTTP_X_CSRF_TOKEN"] ?? ($_POST["csrf_token"] ?? "");
    $sessionToken = $_SESSION["delete_csrf_token"] ?? "";

    if ($sessionToken === "" || !hash_equals($sessionToken, $csrfToken)) {
        http_response_code(403);
        echo json_encode([
            "success" => false,
            "message" => "Invalid security token. Please refresh the page."
        ]);
        exit;
    }
$action = $_POST["action"] ?? "";
    $requestId = isset($_POST["request_id"]) ? (int) $_POST["request_id"] : 0;

    if (!in_array($action, ["restore", "delete_permanent"], true) || $requestId <= 0) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "message" => "Invalid request action."
        ]);
        exit;
    }
















if ($action === "delete_permanent") {
        // Delete child rows first if foreign keys exist without ON DELETE CASCADE
        $childTables = ["payments", "request_services", "request_mechanics", "service_payments", "service_reviews"];

        mysqli_begin_transaction($conn);
        try {
            foreach ($childTables as $childTable) {
                $checkTable = mysqli_query($conn, "SHOW TABLES LIKE '" . mysqli_real_escape_string($conn, $childTable) . "'");
                if ($checkTable && mysqli_num_rows($checkTable) > 0) {
                    $childStmt = mysqli_prepare($conn, "DELETE FROM `" . $childTable . "` WHERE request_id = ?");
                    if (!$childStmt) {
                        throw new RuntimeException("Unable to prepare cleanup for " . $childTable . ".");
                    }
                    mysqli_stmt_bind_param($childStmt, "i", $requestId);
                    if (!mysqli_stmt_execute($childStmt)) {
                        throw new RuntimeException("Unable to delete linked records from " . $childTable . ".");
                    }
                    mysqli_stmt_close($childStmt);
                }
            }

            $sql = "DELETE FROM service_requests
                    WHERE request_id = ?
                      AND deleted_at IS NOT NULL";

            $stmt = mysqli_prepare($conn, $sql);
            if (!$stmt) {
                throw new RuntimeException("Failed to prepare permanent delete query.");
            }

            mysqli_stmt_bind_param($stmt, "i", $requestId);
            if (!mysqli_stmt_execute($stmt)) {
                throw new RuntimeException("Failed to execute permanent delete query.");
            }

            $affectedRows = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($affectedRows === 0) {
                mysqli_rollback($conn);
                http_response_code(404);
                echo json_encode([
                    "success" => false,
                    "message" => "Record was not found in Recently Deleted."
                ]);
                exit;
            }

            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log("Permanent delete error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Unable to permanently delete service request."
            ]);
            exit;
        }

        echo json_encode([
            "success" => true,
            "message" => "Service request #" . $requestId . " has been permanently deleted."
        ]);
        exit;
    }









    $sql = "UPDATE service_requests
            SET deleted_at = NULL
            WHERE request_id = ?
              AND deleted_at IS NOT NULL";

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log("Failed to prepare restore query: " . mysqli_error($conn));
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to restore service request."
        ]);
        exit;
    }

    mysqli_stmt_bind_param($stmt, "i", $requestId);
    if (!mysqli_stmt_execute($stmt)) {
        error_log("Failed to execute restore query: " . mysqli_error($conn));
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Unable to restore service request."
        ]);
        exit;
    }

    if (mysqli_stmt_affected_rows($stmt) === 0) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "message" => "Record was not found in Recently Deleted."
        ]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "Service request #" . $requestId . " has been restored."
    ]);
    exit;
}

$sql = "SELECT r.request_id,
               r.customer_id,
               r.vehicle_type,
               r.vehicle_brand,
               r.vehicle_model,
               r.plate_number,
               r.problem_description,
               r.request_status,
               r.created_at,
               r.deleted_at,
               u.full_name,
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
        WHERE r.deleted_at IS NOT NULL
        ORDER BY r.deleted_at DESC
        LIMIT 50";

$result = mysqli_query($conn, $sql);
if (!$result) {
    error_log("Failed to load recently deleted requests: " . mysqli_error($conn));
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Unable to load recently deleted records.",
        "records" => []
    ]);
    exit;
}

$records = mysqli_fetch_all($result, MYSQLI_ASSOC);

echo json_encode([
    "success" => true,
    "records" => $records
]);