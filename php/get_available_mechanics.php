
<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db_connection.php';

// Make sure this matches your existing database connection.
if (!isset($conn) || !($conn instanceof mysqli)) {
    echo json_encode([
        "success" => false,
        "message" => "Database connection unavailable."
    ]);
    exit;
}

try {
    $sql = "
        SELECT
            mechanic_id,
            full_name,
            specialization,
            contact_number,
            years_experience,
            profile_image,
            availability_status
        FROM mechanics
        WHERE role = 'Mechanic'
          AND availability_status = 'Available'
          AND account_status = 'Active'
        ORDER BY full_name ASC
    ";

    $result = $conn->query($sql);

    if (!$result) {
        throw new Exception($conn->error);
    }

    $mechanics = [];

    while ($row = $result->fetch_assoc()) {
        $mechanics[] = $row;
    }

    echo json_encode([
        "success" => true,
        "mechanics" => $mechanics
    ]);

} catch (Throwable $error) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Unable to retrieve available mechanics."
    ]);
}
