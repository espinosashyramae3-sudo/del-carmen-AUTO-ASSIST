<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");

$adminUserId = (int) ($_SESSION["user_id"] ?? 0);
$adminUnreadCount = 0;
if ($adminUserId > 0) {
    $unreadAdminStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($unreadAdminStmt, "i", $adminUserId);
    mysqli_stmt_execute($unreadAdminStmt);
    $adminUnreadCount = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($unreadAdminStmt))["c"] ?? 0);
    mysqli_stmt_close($unreadAdminStmt);
}

$type = $_GET["type"] ?? "all";
$status = $_GET["status"] ?? "all";
$search = trim($_GET["search"] ?? "");
$paymentId = filter_var($_GET["payment_id"] ?? null, FILTER_VALIDATE_INT) ?: null;
$requestId = filter_var($_GET["request_id"] ?? null, FILTER_VALIDATE_INT) ?: null;
$dateFrom = $_GET["date_from"] ?? "";
$dateTo = $_GET["date_to"] ?? "";

$where = ["1=1"];
$params = [];
$types = "";
if (in_array($type, ["ONLINE","OVER_THE_COUNTER"], true)) {
    $where[] = "p.payment_category = ?"; $types .= "s"; $params[] = $type;
}
if (in_array($status, ["Unpaid","Pending Cash","For Verification","Paid","Rejected"], true)) {
    $where[] = "p.payment_status = ?"; $types .= "s"; $params[] = $status;
}
if ($search !== "") {
    $where[] = "(u.full_name LIKE ? OR u.email LIKE ? OR p.payment_status LIKE ?
                 OR CAST(p.payment_id AS CHAR) LIKE ? OR CAST(p.request_id AS CHAR) LIKE ?)";
    $searchValue = "%" . $search . "%";
    $types .= "sssss";
    array_push($params, $searchValue, $searchValue, $searchValue, $searchValue, $searchValue);
}
if ($paymentId) { $where[] = "p.payment_id = ?"; $types .= "i"; $params[] = $paymentId; }
if ($requestId) { $where[] = "p.request_id = ?"; $types .= "i"; $params[] = $requestId; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = "DATE(p.payment_date) >= ?"; $types .= "s"; $params[] = $dateFrom;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = "DATE(p.payment_date) <= ?"; $types .= "s"; $params[] = $dateTo;
}

$summary = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT
      COALESCE(SUM(CASE WHEN payment_status='Paid' THEN amount ELSE 0 END),0) AS collected,
      COALESCE(SUM(CASE WHEN payment_status='Paid' AND payment_category='ONLINE' THEN amount ELSE 0 END),0) AS online_collected,
      COALESCE(SUM(CASE WHEN payment_status='Paid' AND payment_category='OVER_THE_COUNTER' THEN amount ELSE 0 END),0) AS cash_collected,
      SUM(payment_status='Pending Cash') AS pending_cash,
      SUM(payment_status='For Verification') AS gcash_verification,
      SUM(payment_status='Rejected') AS rejected_count
     FROM payments"));

$gcashConfig = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT account_name, account_number, qr_image_path
     FROM gcash_payment_config WHERE config_id=1"
));

$sql = "SELECT p.*, u.full_name, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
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
        WHERE " . implode(" AND ", $where) . "
        ORDER BY p.created_at DESC";
$statement = mysqli_prepare($conn, $sql);
if ($types !== "") mysqli_stmt_bind_param($statement, $types, ...$params);
mysqli_stmt_execute($statement);
$payments = mysqli_stmt_get_result($statement);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payment Management | Admin</title>
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Payments.css">
</head>
<body>
  <div class="dashboard-layout">
    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
      <div class="sidebar-heading">
        <a class="sidebar-brand" href="Admin_Home.php">
          <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
          <span class="brand-copy">
            <strong>Del Carmen</strong>
            <small>Poblacion Auto Assist</small>
          </span>
        </a>
        <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Close sidebar">×</button>
      </div>

      <nav class="side-nav" aria-label="Admin pages">
        <a class="side-link" href="Admin_Dashboard.php">Dashboard</a>
        <a class="side-link" href="Admin_Customer%20Requests.php">Customer Requests</a>
        <a class="side-link" href="Admin_Service_Locator_Map.php">Service Locator Map</a>
        <a class="side-link" href="Admin_Schedule.php">Schedule</a>
        <a class="side-link current" href="Admin_Payments.php" aria-current="page">Payment Management</a>
     <a class="side-link" href="Admin_Reports.php">Reports</a>     
        <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link" href="Admin_Settings.php">Settings</a>
      </nav>

      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <circle cx="24" cy="17" r="9"></circle>
            <path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path>
          </svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong>
          <small>Shop Administrator</small>
        </a>
      </div>

      <button class="logout-link" id="logoutBtn" type="button" aria-label="Log out">
        <span aria-hidden="true">←</span> Log Out
      </button>

      <!-- STEP 1: LOGOUT CONFIRMATION POPUP -->
      <div class="logout-modal" id="logoutConfirmModal" hidden>
        <div class="logout-box" role="dialog" aria-modal="true" aria-labelledby="confirmLogoutTitle">
          <button class="close-logout" id="closeConfirmLogout" type="button" aria-label="Close">×</button>
          <p class="logout-message">Are you sure you want to</p>
          <h2 id="confirmLogoutTitle">Log out of your account?</h2>
          <div class="logout-actions">
            <button class="login-again" id="cancelLogout" type="button">Cancel</button>
            <button class="logout-exit" id="confirmLogout" type="button">Log out</button>
          </div>
          <p class="logout-help">You can log in again at any time.</p>
        </div>
      </div>

      <!-- LOGOUT SUCCESS POPUP -->
      <div class="logout-modal" id="logoutModal" hidden>
        <div class="logout-box" role="dialog" aria-modal="true" aria-labelledby="logoutTitle">
          <button class="close-logout" id="closeLogout" type="button" aria-label="Close popup">×</button>
          <p class="logout-message">You have been securely logged out of your account</p>
          <h2 id="logoutTitle">Logged out successfully</h2>
          <div class="logout-actions">
            <button class="login-again" id="loginAgain" type="button">Log In Again</button>
            <button class="logout-exit" id="exitLogout" type="button">Exit</button>
          </div>
          <p class="logout-help">
            Returning to the app in
            <span id="logoutCountdown">30</span>
            seconds unless you log in again.
          </p>
        </div>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <div class="topbar-actions" aria-label="Quick links">
          <a class="topbar-icon" href="Admin_Home.php" aria-label="Home" title="Home">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
          </a>
       <button class="topbar-icon active-menu" id="menuToggle" type="button" aria-label="Toggle sidebar" title="Menu" aria-expanded="true">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
  <span id="adminAlertBadge"
        class="notification-badge"
        style="<?= $adminUnreadCount <= 0 ? 'display:none;' : 'display:inline-flex;' ?>"
       ><?= $adminUnreadCount ?></span>
</button>
          <a class="topbar-icon" href="Admin_About.php" aria-label="Information" title="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>
      </header>

      <section class="payment-admin-content">
        <details class="gcash-config-panel">
          <summary>Configure Simulated GCash Checkout</summary>
          <form method="post" action="../../php/payment_actions.php" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
            <input type="hidden" name="action" value="save_gcash_config">
            <label>Shop GCash Account Name
              <input name="account_name" maxlength="150" value="<?= escape_html($gcashConfig["account_name"] ?? "") ?>">
            </label>
            <label>Shop GCash Account Number
              <input name="account_number" maxlength="50" value="<?= escape_html($gcashConfig["account_number"] ?? "") ?>">
            </label>
            <label>GCash QR Code Image
              <input name="qr_image" type="file" accept="image/jpeg,image/png">
            </label>
            <?php if (!empty($gcashConfig["qr_image_path"])): ?>
              <p>Current QR: <?= escape_html($gcashConfig["qr_image_path"]) ?></p>
            <?php endif; ?>
            <button type="submit">Save GCash Configuration</button>
          </form>
        </details>
        <div class="payment-summary">
          <article><span>Total Payments Collected</span><strong>₱<?= number_format((float)$summary["collected"],2) ?></strong></article>
          <article><span>Total Online (GCash)</span><strong>₱<?= number_format((float)$summary["online_collected"],2) ?></strong></article>
          <article><span>Total Over-the-Counter (Cash)</span><strong>₱<?= number_format((float)$summary["cash_collected"],2) ?></strong></article>
          <article><span>Pending Cash</span><strong><?= (int)$summary["pending_cash"] ?></strong></article>
          <article><span>GCash For Verification</span><strong><?= (int)$summary["gcash_verification"] ?></strong></article>
          <article><span>Rejected Payments</span><strong><?= (int)$summary["rejected_count"] ?></strong></article>
        </div>
        <form class="admin-payment-filters" method="get">
          <label>Payment Type<select name="type"><option value="all">All Payment Types</option><option value="ONLINE" <?= $type==="ONLINE"?"selected":"" ?>>Online Payment (GCash)</option><option value="OVER_THE_COUNTER" <?= $type==="OVER_THE_COUNTER"?"selected":"" ?>>Over-the-Counter Payment (Cash)</option></select></label>
          <label>Payment Status<select name="status"><option value="all">All Statuses</option><?php foreach(["Unpaid","Pending Cash","For Verification","Paid","Rejected"] as $option): ?><option <?= $status===$option?"selected":"" ?>><?= $option ?></option><?php endforeach; ?></select></label>
          <label>Search name, IDs, or status<input name="search" value="<?= escape_html($search) ?>"></label>
          <label>Payment ID<input name="payment_id" type="number" value="<?= $paymentId ?: "" ?>"></label>
          <label>Service Request ID<input name="request_id" type="number" value="<?= $requestId ?: "" ?>"></label>
          <label>Date From<input name="date_from" type="date" value="<?= escape_html($dateFrom) ?>"></label>
          <label>Date To<input name="date_to" type="date" value="<?= escape_html($dateTo) ?>"></label>
          <button type="submit">Filter</button>
        </form>
        <div class="admin-payment-table-wrap">
          <table class="admin-payment-table">
            <thead><tr><th>Payment ID</th><th>Request ID</th><th>Customer</th><th>Vehicle</th><th>Service</th><th>Type / Method</th><th>Amount</th><th>Reference</th><th>Payment Date</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php while ($payment=mysqli_fetch_assoc($payments)): ?>
              <tr>
                <td><?= (int)$payment["payment_id"] ?></td><td><?= (int)$payment["request_id"] ?></td><td><?= escape_html($payment["full_name"]) ?></td>
                <td><?= escape_html(trim($payment["vehicle_type"]." ".$payment["vehicle_brand"]." ".$payment["vehicle_model"])) ?></td>
                <td><?= escape_html($payment["service_description"]) ?></td>
                <td><?= $payment["payment_category"]==="ONLINE"?"ONLINE – GCash":($payment["payment_category"]==="OVER_THE_COUNTER"?"OVER THE COUNTER – Cash":"—") ?></td>
                <td>₱<?= number_format((float)$payment["amount"],2) ?></td><td><?= escape_html($payment["transaction_reference"] ?: "—") ?></td>
                <td><?= $payment["payment_date"]?escape_html(date("M j, Y g:i A",strtotime($payment["payment_date"]))):"—" ?></td>
                <td><?= escape_html($payment["payment_status"]) ?></td>
                <td>
                  <?php if($payment["payment_status"]==="Pending Cash" && $payment["payment_method"]==="cash"): ?>
                    <button type="button" data-confirm-cash="<?= (int)$payment["payment_id"] ?>">Confirm Cash Payment</button>
                  <?php elseif($payment["payment_status"]==="For Verification" && $payment["payment_method"]==="gcash"): ?>
                    <a href="../../php/payment_proof.php?payment_id=<?= (int)$payment["payment_id"] ?>" target="_blank" rel="noopener">View Proof</a>
                    <button type="button" data-review-gcash="<?= (int)$payment["payment_id"] ?>">Review GCash</button>
                 
                 <?php elseif($payment["payment_status"]==="Paid"): ?>
    <a href="../Client.php/Payment_Receipt.php?payment_id=<?= (int)$payment["payment_id"] ?>">
        View Receipt
    </a>
<?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </section>
    </main>
  </div>
  <dialog id="adminPaymentDialog" class="admin-payment-dialog">
    <form id="adminPaymentForm" method="post" action="../../php/payment_actions.php">
      <h2 id="adminPaymentTitle">Verify Payment</h2>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="payment_id" id="adminPaymentId">
      <input type="hidden" name="action" id="adminPaymentAction">
      <label id="rejectionField" hidden>Rejection reason<textarea name="rejection_reason" maxlength="2000"></textarea></label>
      <div class="dialog-actions">
        <button type="button" id="closeAdminPayment">Close</button>
        <button type="submit" id="approveGcash" value="approve_gcash" hidden>Verify and Approve Payment</button>
        <button type="button" id="showReject" hidden>Reject Payment</button>
        <button type="submit" id="rejectGcash" value="reject_gcash" hidden>Submit Rejection</button>
        <button type="submit" id="confirmCash" value="confirm_cash" hidden>Confirm Cash Payment</button>
      </div>
    </form>
  </dialog>
<script src="../../js/main.js/Admin_Payments.js?v=99"></script>
</body>
</html>
