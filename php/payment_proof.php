<?php
require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    http_response_code(401);
    exit("Authentication required.");
}
touch_user_session();
$paymentId = filter_var($_GET["payment_id"] ?? null, FILTER_VALIDATE_INT);
if (!$paymentId) {
    http_response_code(404);
    exit("Payment proof not found.");
}
$sql = "SELECT p.customer_id, p.request_id,
               (SELECT proof_of_payment FROM payment_submission_history
                WHERE payment_id=p.payment_id
                ORDER BY submitted_at DESC, submission_id DESC LIMIT 1) AS proof
        FROM payments p WHERE p.payment_id=?";
$types = "i";
$params = [$paymentId];
if ($_SESSION["role"] === "customer") {
    $sql .= " AND p.customer_id=?";
    $types .= "i";
    $params[] = (int)$_SESSION["user_id"];
} elseif ($_SESSION["role"] !== "admin") {
    http_response_code(403);
    exit("You are not authorized to view this payment proof.");
}
$statement = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($statement, $types, ...$params);
mysqli_stmt_execute($statement);
$record = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
mysqli_stmt_close($statement);
if (!$record || empty($record["proof"])) {
    http_response_code(404);
    exit("Payment proof not found.");
}
$safeProof = basename((string)$record["proof"]);
$path = dirname(__DIR__) . "/uploads/payment/proofs/" . $safeProof;
if (!is_file($path)) {
    http_response_code(404);
    exit("Payment proof file not found.");
}
$info = getimagesize($path);
if (!$info) {
    http_response_code(404);
    exit("Payment proof is unavailable.");
}
header("Content-Type: " . $info["mime"]);
header("X-Content-Type-Options: nosniff");
header("Content-Disposition: inline; filename=\"" . $safeProof . "\"");
header("Cache-Control: private, no-store");
readfile($path);
