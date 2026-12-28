<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";

$role = $_SESSION["role"] ?? "";
if (!isset($_SESSION["user_id"]) || !in_array($role, ["customer", "admin"], true)) {
    header("Location: ../../php/logout.php");
    exit;
}
$paymentId = filter_var($_GET["payment_id"] ?? null, FILTER_VALIDATE_INT);
if (!$paymentId) {
    http_response_code(404);
    exit("Payment receipt not found.");
}
$sql = "SELECT p.*, u.full_name, u.phone_number, verifier.full_name AS verifier_name,
               r.vehicle_type, r.vehicle_brand, r.vehicle_model,
               r.plate_number, r.problem_description,
               COALESCE(rs.services, r.problem_description) AS service_description
        FROM payments p
        INNER JOIN users u ON u.user_id=p.customer_id
        INNER JOIN service_requests r ON r.request_id=p.request_id
        LEFT JOIN (
          SELECT rs.request_id, GROUP_CONCAT(DISTINCT s.service_name SEPARATOR ', ') AS services
          FROM request_services rs INNER JOIN services s ON s.service_id=rs.service_id
          GROUP BY rs.request_id
        ) rs ON rs.request_id=r.request_id
        LEFT JOIN users verifier ON verifier.user_id=p.verified_by
        WHERE p.payment_id=? AND p.payment_status='Paid'";
$types = "i";
$params = [$paymentId];
if ($role === "customer") {
    $sql .= " AND p.customer_id=?";
    $types .= "i";
    $params[] = (int)$_SESSION["user_id"];
}
$statement = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($statement, $types, ...$params);
mysqli_stmt_execute($statement);
$payment = mysqli_fetch_assoc(mysqli_stmt_get_result($statement));
if (!$payment) {
    http_response_code(404);
    exit("A confirmed payment receipt is not available.");
}
$vehicle = trim(implode(" ", array_filter([$payment["vehicle_type"], $payment["vehicle_brand"], $payment["vehicle_model"], $payment["plate_number"]])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payment Receipt <?= escape_html($payment["receipt_number"]) ?></title>
  <link rel="stylesheet" href="../../css/style.css/Payment.css">
   <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
  <style>
    body{background:#eee}.receipt{max-width:760px;margin:24px auto;padding:32px;background:#fff;color:#173}.receipt h1{text-align:center}.receipt table{width:100%;border-collapse:collapse}.receipt td{padding:8px;border-bottom:1px solid #ddd}.receipt td:first-child{width:42%;font-weight:700}.paid{text-align:center;color:#168486;font-weight:800;font-size:22px}@media print{body{background:#fff}.receipt{margin:0;max-width:none}.no-print{display:none}}
  </style>
</head>
<body>
  <main class="receipt">
    <h1>Del Carmen Poblacion Auto Assist</h1>
    <p style="text-align:center">Official Payment Receipt</p>
    <p><strong>Receipt Number:</strong> <?= escape_html($payment["receipt_number"]) ?></p>
    <table>
      <tr><td>Payment ID</td><td><?= (int)$payment["payment_id"] ?></td></tr>
      <tr><td>Service Request ID</td><td><?= (int)$payment["request_id"] ?></td></tr>
      <tr><td>Customer Full Name</td><td><?= escape_html($payment["full_name"]) ?></td></tr>
      <tr><td>Customer Contact Number</td><td><?= escape_html($payment["phone_number"] ?: "Not provided") ?></td></tr>
      <tr><td>Vehicle Information</td><td><?= escape_html($vehicle) ?></td></tr>
      <tr><td>Service Description</td><td><?= escape_html($payment["service_description"]) ?></td></tr>
      <tr><td>Labor Fee</td><td>₱<?= number_format((float)$payment["labor_fee"],2) ?></td></tr>
      <tr><td>Parts and Materials Cost</td><td>₱<?= number_format((float)$payment["parts_cost"],2) ?></td></tr>
      <tr><td>Additional Charges</td><td>₱<?= number_format((float)$payment["additional_charges"],2) ?></td></tr>
      <tr><td>Total Amount Paid</td><td>₱<?= number_format((float)$payment["amount"],2) ?></td></tr>
      <tr><td>Payment Category</td><td><?= $payment["payment_category"]==="ONLINE"?"ONLINE – GCash":"OVER THE COUNTER – Cash" ?></td></tr>
      <tr><td>Payment Method</td><td><?= $payment["payment_method"]==="gcash"?"GCash":"Cash" ?></td></tr>
      <?php if($payment["payment_category"]==="ONLINE"): ?><tr><td>GCash Reference Number</td><td><?= escape_html($payment["transaction_reference"]) ?></td></tr><?php endif; ?>
      <tr><td>Payment Date and Time</td><td><?= escape_html(date("M j, Y g:i A", strtotime($payment["payment_date"]))) ?></td></tr>
      <tr><td>Verified / Confirmed By</td><td><?= escape_html($payment["verifier_name"] ?: "Authorized Administrator") ?></td></tr>
      <tr><td>Verification Date</td><td><?= escape_html(date("M j, Y g:i A", strtotime($payment["verified_at"]))) ?></td></tr>
    </table>
    <p class="paid">PAYMENT STATUS: PAID</p>
    <button class="no-print" type="button" onclick="window.print()">Print Receipt</button>
  </main>
</body>
</html>
