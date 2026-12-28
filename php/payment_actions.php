<?php
require_once __DIR__ . "/auth_helpers.php";
require_once __DIR__ . "/database.php";

header("Content-Type: application/json; charset=utf-8");

function payment_response($status, $message, $extra = [])
{
    http_response_code($status);
    echo json_encode(array_merge([
        "success" => $status >= 200 && $status < 300,
        "message" => $message
    ], $extra));
    exit;
}

function notify_user($conn, $userId, $requestId, $title, $message)
{
    $statement = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         VALUES (?, ?, ?, ?)");
    mysqli_stmt_bind_param($statement, "iiss", $userId, $requestId, $title, $message);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
}






function notify_admins($conn, $requestId, $title, $message)
{
    $statement = mysqli_prepare($conn,
        "INSERT INTO notifications (user_id, request_id, title, message)
         SELECT user_id, ?, ?, ? FROM users
         WHERE role = 'admin' AND account_status = 'active'");
    mysqli_stmt_bind_param($statement, "iss", $requestId, $title, $message);
    mysqli_stmt_execute($statement);
    mysqli_stmt_close($statement);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    payment_response(405, "This endpoint accepts payment actions only.");
}
if (!isset($_SESSION["user_id"], $_SESSION["role"])) {
    payment_response(401, "Please sign in.");
}
if (!valid_csrf_token($_POST["csrf_token"] ?? null)) {
    payment_response(403, "Your session has expired. Refresh the page and try again.");
}
touch_user_session();

$action = $_POST["action"] ?? "";
$adminId = (int) $_SESSION["user_id"];
$role = $_SESSION["role"];

try {
    if ($action === "save_gcash_config") {
        if ($role !== "admin") payment_response(403, "Only administrators can configure GCash.");
        $accountName = trim($_POST["account_name"] ?? "");
        $accountNumber = trim($_POST["account_number"] ?? "");
        if (strlen($accountName) > 150 || strlen($accountNumber) > 50) {
            payment_response(422, "Enter valid GCash account details.");
        }
        $qrPath = null;
        if (!empty($_FILES["qr_image"]["tmp_name"]) && is_uploaded_file($_FILES["qr_image"]["tmp_name"])) {
            if ($_FILES["qr_image"]["size"] > 5 * 1024 * 1024) {
                payment_response(422, "The QR image must be 5 MB or smaller.");
            }
            $info = getimagesize($_FILES["qr_image"]["tmp_name"]);
            $allowed = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];
            if (!$info || !isset($allowed[$info[2]])) {
                payment_response(422, "Only JPG and PNG QR images are allowed.");
            }
            $dir = dirname(__DIR__) . "/uploads/payment/gcash_qr";
            if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
                payment_response(500, "GCash QR storage is unavailable.");
            }
            $filename = "official_qr." . $allowed[$info[2]];
            if (!move_uploaded_file($_FILES["qr_image"]["tmp_name"], $dir . "/" . $filename)) {
                payment_response(500, "The GCash QR image could not be saved.");
            }
            $qrPath = "uploads/payment/gcash_qr/" . $filename;
        }
        mysqli_begin_transaction($conn);
        if ($qrPath) {
            $save = mysqli_prepare($conn,
                "UPDATE gcash_payment_config
                 SET account_name=?, account_number=?, qr_image_path=?, updated_by=?, updated_at=NOW()
                 WHERE config_id=1");
            mysqli_stmt_bind_param($save, "sssi", $accountName, $accountNumber, $qrPath, $adminId);
        } else {
            $save = mysqli_prepare($conn,
                "UPDATE gcash_payment_config
                 SET account_name=?, account_number=?, updated_by=?, updated_at=NOW()
                 WHERE config_id=1");
            mysqli_stmt_bind_param($save, "ssi", $accountName, $accountNumber, $adminId);
        }
        mysqli_stmt_execute($save);
        mysqli_stmt_close($save);
        mysqli_commit($conn);
        payment_response(200, "GCash checkout configuration saved.");
    }

    if ($action === "confirm_final_amount") {
        if ($role !== "admin") payment_response(403, "Only an administrator can confirm repair charges.");
        $requestId = filter_var($_POST["request_id"] ?? null, FILTER_VALIDATE_INT);
        $labor = filter_var($_POST["labor_fee"] ?? null, FILTER_VALIDATE_FLOAT);
        $parts = filter_var($_POST["parts_cost"] ?? null, FILTER_VALIDATE_FLOAT);
        $additional = filter_var($_POST["additional_charges"] ?? null, FILTER_VALIDATE_FLOAT);
        if (!$requestId || $labor === false || $parts === false || $additional === false ||
            $labor < 0 || $parts < 0 || $additional < 0) {
            payment_response(422, "Enter valid repair charge amounts.");
        }
        $lookup = mysqli_prepare($conn,
            "SELECT customer_id, request_status FROM service_requests WHERE request_id = ? FOR UPDATE");
        mysqli_stmt_bind_param($lookup, "i", $requestId);
        mysqli_stmt_execute($lookup);
        $request = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);
        if (!$request || $request["request_status"] !== "completed") {
            payment_response(422, "Final charges can be confirmed only after the repair is completed.");
        }
        $existing = mysqli_prepare($conn,
            "SELECT payment_status FROM payments WHERE request_id=? FOR UPDATE");
        mysqli_stmt_bind_param($existing, "i", $requestId);
        mysqli_stmt_execute($existing);
        $existingPayment = mysqli_fetch_assoc(mysqli_stmt_get_result($existing));
        mysqli_stmt_close($existing);
        if ($existingPayment && $existingPayment["payment_status"] === "Paid") {
            payment_response(422, "A confirmed final amount cannot be changed after payment has been paid.");
        }
        $amount = round((float)$labor + (float)$parts + (float)$additional, 2);
        mysqli_begin_transaction($conn);
        $sql = "INSERT INTO payments
                  (request_id, customer_id, amount, labor_fee, parts_cost, additional_charges,
                   payment_category, payment_status, final_amount_confirmed,
                   final_amount_confirmed_by, final_amount_confirmed_at, repair_completed_at)
                VALUES (?, ?, ?, ?, ?, ?, NULL, 'Unpaid', 1, ?, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                  amount = VALUES(amount), labor_fee = VALUES(labor_fee),
                  parts_cost = VALUES(parts_cost), additional_charges = VALUES(additional_charges),
                  final_amount_confirmed = 1, final_amount_confirmed_by = VALUES(final_amount_confirmed_by),
                  final_amount_confirmed_at = NOW(), repair_completed_at = NOW(),
                  customer_id = VALUES(customer_id)";
        $statement = mysqli_prepare($conn, $sql);
        $customerId = (int)$request["customer_id"];
        mysqli_stmt_bind_param($statement, "iiddddi",
            $requestId, $customerId, $amount, $labor, $parts, $additional, $adminId);
        mysqli_stmt_execute($statement);
        mysqli_stmt_close($statement);
        mysqli_commit($conn);
        payment_response(200, "Final repair amount confirmed.", ["amount" => number_format($amount, 2, ".", "")]);
    }










    
    if ($action === "select_cash") {
        if ($role !== "customer") payment_response(403, "Only customers can select a payment method.");
        $paymentId = filter_var($_POST["payment_id"] ?? null, FILTER_VALIDATE_INT);
      $lookup = mysqli_prepare($conn,
            "SELECT p.request_id, p.customer_id, p.amount, p.final_amount_confirmed,
                    p.payment_status, r.request_status
             FROM payments p INNER JOIN service_requests r ON r.request_id = p.request_id
             WHERE p.payment_id = ? FOR UPDATE");
        mysqli_stmt_bind_param($lookup, "i", $paymentId);
        mysqli_stmt_execute($lookup);
        $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);
        $customerId = (int)$_SESSION["user_id"];
        if (!$payment || (int)$payment["customer_id"] !== $customerId ||
            $payment["request_status"] !== "completed" || !(int)$payment["final_amount_confirmed"]) {
            payment_response(403, "This payment is not available.");
        }
        if (!in_array($payment["payment_status"], ["Unpaid", "Rejected"], true)) {
            payment_response(422, "This payment already has a selected method.");
        }
        mysqli_begin_transaction($conn);
        $update = mysqli_prepare($conn,
            "UPDATE payments SET payment_category='OVER_THE_COUNTER', payment_method='cash',
             payment_status='Pending Cash', payment_date=NULL, rejection_reason=NULL
             WHERE payment_id=?");
        mysqli_stmt_bind_param($update, "i", $paymentId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        $requestId = (int)$payment["request_id"];
        notify_user($conn, $customerId, $requestId, "Cash payment selected",
            "Cash payment has been selected for your service request. Please pay the authorized mechanic.");
        notify_admins($conn, $requestId, "Cash payment selected",
            "A customer selected Cash payment for Service Request #" . $requestId . ".");
        mysqli_commit($conn);
        payment_response(200, "Cash payment selected. Please settle your payment directly with our authorized mechanic.");
    }

    if ($action === "submit_gcash") {
        if ($role !== "customer") payment_response(403, "Only customers can submit GCash payments.");
        $paymentId = filter_var($_POST["payment_id"] ?? null, FILTER_VALIDATE_INT);
        $reference = trim($_POST["reference_number"] ?? "");
        if (!$paymentId || $reference === "" || strlen($reference) > 150) {
            payment_response(422, "Enter a valid GCash transaction reference number.");
        }
        $lookup = mysqli_prepare($conn,
            "SELECT p.request_id,p.customer_id,p.amount,p.final_amount_confirmed,r.request_status,p.payment_status
             FROM payments p INNER JOIN service_requests r ON r.request_id=p.request_id
             WHERE p.payment_id=? FOR UPDATE");
        mysqli_stmt_bind_param($lookup, "i", $paymentId);
        mysqli_stmt_execute($lookup);
        $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);
        $customerId = (int)$_SESSION["user_id"];
        if (!$payment || (int)$payment["customer_id"] !== $customerId ||
            $payment["request_status"] !== "completed" || !(int)$payment["final_amount_confirmed"]) {
            payment_response(403, "This payment is not available.");
        }
        if (!in_array($payment["payment_status"], ["Unpaid", "Rejected"], true)) {
            payment_response(422, "This GCash submission is already awaiting or has completed verification.");
        }
        $historyDuplicate = mysqli_prepare($conn,
            "SELECT submission_id FROM payment_submission_history
             WHERE reference_number=? LIMIT 1");
        mysqli_stmt_bind_param($historyDuplicate, "s", $reference);
        mysqli_stmt_execute($historyDuplicate);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($historyDuplicate))) {
            mysqli_stmt_close($historyDuplicate);
            payment_response(422, "That GCash reference number has already been submitted.");
        }
        mysqli_stmt_close($historyDuplicate);
        $duplicate = mysqli_prepare($conn,
            "SELECT payment_id FROM payments WHERE transaction_reference=? LIMIT 1");
        mysqli_stmt_bind_param($duplicate, "s", $reference);
        mysqli_stmt_execute($duplicate);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($duplicate))) {
            mysqli_stmt_close($duplicate);
            payment_response(422, "That GCash reference number has already been submitted.");
        }
        mysqli_stmt_close($duplicate);
        if (empty($_FILES["proof"]["tmp_name"]) || !is_uploaded_file($_FILES["proof"]["tmp_name"])) {
            payment_response(422, "Upload a valid GCash payment screenshot.");
        }
        if ($_FILES["proof"]["size"] > 5 * 1024 * 1024) {
            payment_response(422, "The payment proof must be 5 MB or smaller.");
        }
        $imageInfo = getimagesize($_FILES["proof"]["tmp_name"]);
        $allowed = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png"];
        if (!$imageInfo || !isset($allowed[$imageInfo[2]])) {
            payment_response(422, "Only JPG and PNG payment proofs are allowed.");
        }
        $proofDir = dirname(__DIR__) . "/uploads/payment/proofs";
        if (!is_dir($proofDir) && !mkdir($proofDir, 0750, true)) {
            payment_response(500, "Payment proof storage is unavailable.");
        }
        $filename = bin2hex(random_bytes(16)) . "." . $allowed[$imageInfo[2]];
        $destination = $proofDir . "/" . $filename;
        if (!move_uploaded_file($_FILES["proof"]["tmp_name"], $destination)) {
            payment_response(500, "The payment proof could not be saved.");
        }
        $proofPath = "uploads/payment/proofs/" . $filename;
        mysqli_begin_transaction($conn);
        $update = mysqli_prepare($conn,
            "UPDATE payments SET payment_category='ONLINE', payment_method='gcash',
             payment_status='For Verification', transaction_reference=?, rejection_reason=NULL,
             payment_date=NULL
             WHERE payment_id=?");
        mysqli_stmt_bind_param($update, "si", $reference, $paymentId);
        mysqli_stmt_execute($update);
        mysqli_stmt_close($update);
        $history = mysqli_prepare($conn,
            "INSERT INTO payment_submission_history
             (payment_id, reference_number, proof_of_payment, submission_status, submitted_at)
             VALUES (?, ?, ?, 'For Verification', NOW())");
        mysqli_stmt_bind_param($history, "iss", $paymentId, $reference, $proofPath);
        mysqli_stmt_execute($history);
        mysqli_stmt_close($history);
        $requestId = (int)$payment["request_id"];
        notify_user($conn, $customerId, $requestId, "GCash payment submitted",
            "Your GCash payment has been submitted successfully and is awaiting verification.");
        notify_admins($conn, $requestId, "GCash payment for verification",
            "A new GCash payment requires verification for Service Request #" . $requestId . ".");
        mysqli_commit($conn);
        payment_response(200, "Your GCash payment has been submitted successfully. Please wait while our Admin verifies your transaction.");
    }

    if ($action === "confirm_cash" || $action === "approve_gcash" || $action === "reject_gcash") {
        if ($role !== "admin") payment_response(403, "Only administrators can verify payments.");
        $paymentId = filter_var($_POST["payment_id"] ?? null, FILTER_VALIDATE_INT);
        if (!$paymentId) payment_response(422, "Choose a valid payment.");
        $lookup = mysqli_prepare($conn,
            "SELECT * FROM payments WHERE payment_id=? FOR UPDATE");
        mysqli_stmt_bind_param($lookup, "i", $paymentId);
        mysqli_stmt_execute($lookup);
        $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($lookup));
        mysqli_stmt_close($lookup);
        if (!$payment) payment_response(404, "Payment record not found.");
        mysqli_begin_transaction($conn);
        if ($action === "confirm_cash") {
            if ($payment["payment_method"] !== "cash" || $payment["payment_status"] !== "Pending Cash")
                payment_response(422, "This cash payment cannot be confirmed.");
            $update = mysqli_prepare($conn,
                "UPDATE payments SET payment_status='Paid', payment_date=NOW(), paid_at=NOW(),
                 verified_by=?, verified_at=NOW(), receipt_number=?
                 WHERE payment_id=?");
            $receipt = "RCP-" . date("Y") . "-" . str_pad((string)$paymentId, 5, "0", STR_PAD_LEFT);
            mysqli_stmt_bind_param($update, "isi", $adminId, $receipt, $paymentId);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
            notify_user($conn, (int)$payment["customer_id"], (int)$payment["request_id"], "Cash payment confirmed",
                "Your cash payment has been successfully received and confirmed. Thank you for choosing Del Carmen Poblacion Auto Assist!");
        } elseif ($action === "approve_gcash") {
            if ($payment["payment_method"] !== "gcash" || $payment["payment_status"] !== "For Verification")
                payment_response(422, "This GCash payment cannot be approved.");
            $receipt = "RCP-" . date("Y") . "-" . str_pad((string)$paymentId, 5, "0", STR_PAD_LEFT);
            $update = mysqli_prepare($conn,
                "UPDATE payments SET payment_status='Paid', payment_date=NOW(), paid_at=NOW(),
                 verified_by=?, verified_at=NOW(), receipt_number=?
                 WHERE payment_id=?");
            mysqli_stmt_bind_param($update, "isi", $adminId, $receipt, $paymentId);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
            $history = mysqli_prepare($conn,
                "UPDATE payment_submission_history SET submission_status='Paid', reviewed_by=?, reviewed_at=NOW()
                 WHERE payment_id=? AND submission_status='For Verification'");
            mysqli_stmt_bind_param($history, "ii", $adminId, $paymentId);
            mysqli_stmt_execute($history);
            mysqli_stmt_close($history);
            notify_user($conn, (int)$payment["customer_id"], (int)$payment["request_id"], "GCash payment approved",
                "Your GCash payment has been successfully verified. Thank you for choosing Del Carmen Poblacion Auto Assist!");
        } else {
            $reason = trim($_POST["rejection_reason"] ?? "");
            if ($reason === "") payment_response(422, "A rejection reason is required.");
            if ($payment["payment_method"] !== "gcash" || $payment["payment_status"] !== "For Verification")
                payment_response(422, "This GCash payment cannot be rejected.");
            $update = mysqli_prepare($conn,
                "UPDATE payments SET payment_status='Rejected', rejection_reason=?, verified_by=?, verified_at=NOW()
                 WHERE payment_id=?");
            mysqli_stmt_bind_param($update, "sii", $reason, $adminId, $paymentId);
            mysqli_stmt_execute($update);
            mysqli_stmt_close($update);
            $history = mysqli_prepare($conn,
                "UPDATE payment_submission_history SET submission_status='Rejected', rejection_reason=?,
                 reviewed_by=?, reviewed_at=NOW()
                 WHERE payment_id=? AND submission_status='For Verification'");
            mysqli_stmt_bind_param($history, "sii", $reason, $adminId, $paymentId);
            mysqli_stmt_execute($history);
            mysqli_stmt_close($history);
            notify_user($conn, (int)$payment["customer_id"], (int)$payment["request_id"], "GCash payment rejected",
                "Your GCash payment could not be verified. Please check the rejection reason and submit the correct payment information.");
        }
        mysqli_commit($conn);
        payment_response(200, $action === "reject_gcash"
            ? "The GCash payment was rejected."
            : "The payment was confirmed and marked as Paid.");
    }

    payment_response(422, "Choose a valid payment action.");
} catch (Throwable $error) {
    mysqli_rollback($conn);
    error_log("Payment action failed: " . $error->getMessage());
    payment_response(500, "The payment action could not be completed.");
}
