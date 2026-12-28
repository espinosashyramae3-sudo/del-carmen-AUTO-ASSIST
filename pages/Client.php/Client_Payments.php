<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_once __DIR__ . "/../../php/payment_config.php";
require_user_role("customer", "Client_Sign-In.php");

$customerId = (int) $_SESSION["user_id"];
$requestId = filter_var($_GET["request_id"] ?? null, FILTER_VALIDATE_INT) ?: null;
$type = $_GET["type"] ?? "all";
$status = $_GET["status"] ?? "all";
$where = "p.customer_id = ?";
$params = [$customerId];
$types = "i";
if (in_array($type, ["ONLINE", "OVER_THE_COUNTER"], true)) {
    $where .= " AND p.payment_category = ?";
    $types .= "s";
    $params[] = $type;
}
if (in_array($status, ["Unpaid", "Pending Cash", "For Verification", "Paid", "Rejected"], true)) {
    $where .= " AND p.payment_status = ?";
    $types .= "s";
    $params[] = $status;
}
$sql = "SELECT p.*, r.request_status, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
               r.plate_number, r.problem_description, r.updated_at AS repair_updated_at,
               COALESCE(rs.services, r.problem_description) AS service_description
        FROM payments p
        INNER JOIN service_requests r ON r.request_id = p.request_id
        LEFT JOIN (
          SELECT rs.request_id, GROUP_CONCAT(DISTINCT s.service_name SEPARATOR ', ') AS services
          FROM request_services rs INNER JOIN services s ON s.service_id = rs.service_id
          GROUP BY rs.request_id
        ) rs ON rs.request_id = r.request_id
        WHERE $where
        ORDER BY p.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$payments = mysqli_stmt_get_result($stmt);

$unread = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM notifications WHERE user_id=? AND is_read=0");
mysqli_stmt_bind_param($unread, "i", $customerId);
mysqli_stmt_execute($unread);
$customerUnreadCount = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($unread))["c"];
mysqli_stmt_close($unread);

$gcashConfig = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT account_name, account_number, qr_image_path
     FROM gcash_payment_config WHERE config_id=1"
));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Payments | Del Carmen Poblacion Auto Assist</title>
  <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Payment.css">
</head>
<body>
<div class="dashboard-app">
  <header class="topbar">
    <a href="Client_Home.php" class="brand">
      <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
      <span class="brand-name">Del Carmen Poblacion Auto Assist</span>
    </a>



    <nav class="top-actions" aria-label="Quick links">
  <a class="top-icon top-home" href="Client_Home.php" aria-label="Home" title="Home">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true">
      <path d="M4 11.5 12 4.5l8 7"></path>
      <path d="M6.5 10v9.5h11V10"></path>
      <path d="M10.5 19.5v-5h3v5"></path>
    </svg>
    <span class="sr-only">Home</span>
  </a>

  <button type="button" class="top-icon top-menu" id="topbarMenuBtn" aria-label="Toggle menu" aria-expanded="false" aria-controls="sidebar">
    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true">
      <line x1="5" y1="7.5" x2="19" y2="7.5"></line>
      <line x1="5" y1="12" x2="19" y2="12"></line>
      <line x1="5" y1="16.5" x2="19" y2="16.5"></line>
    </svg>
    <?php if ($customerUnreadCount > 0): ?>
      <span class="top-badge" id="topbarUnreadBadge"><?= $customerUnreadCount ?></span>
    <?php endif; ?>
    <span class="sr-only">Menu</span>
  </button>

  <a class="top-icon top-info" href="Client_About.php" aria-label="About" title="About">
    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
      <circle cx="12" cy="12" r="9"></circle>
      <circle cx="12" cy="8" r="1.2" fill="currentColor" stroke="none"></circle>
      <line x1="12" y1="11.2" x2="12" y2="16.8" stroke-linecap="round"></line>
    </svg>
    <span class="sr-only">About</span>
  </a>
</nav>
  </header>
    <div class="workspace">
      <aside class="sidebar" id="sidebar" aria-label="Customer navigation">
        <div class="sidebar-heading">
          <span>Del Carmen Poblacion</span>
          <strong>Auto Assist</strong>
        </div>

        <nav class="side-nav">
          <a class="nav-link" href="Client_Dashboard.php" aria-current="page">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>
            <span>Dashboard</span>
          </a>
          <a class="nav-link" href="Client_My Vehicle.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg>
            <span>My Vehicle</span>
          </a>
          <a class="nav-link" href="Client_Map.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"></path><path d="M9 3v15m6-12v15"></path></svg>
            <span>Service Locator Map</span>
          </a>
          <a class="nav-link" href="Client_My Requests.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10l4 4v14H3V3h4Z"></path><path d="M7 3v5h10V3M7 13h10M7 17h7"></path></svg>
            <span>My Requests</span>
          </a>
          <a class="nav-link" href="Client_Schedule.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg>
            <span>Schedule</span>
          </a>
          
          <a class="nav-link payment-nav-link is-active" href="Client_Payments.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>
            <span>Payments</span>
          </a>
          <a class="nav-link" href="Client_Notifications.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
            <span>Notifications</span><?php if ($customerUnreadCount > 0): ?><span class="notification-badge"><?= $customerUnreadCount ?></span><?php endif; ?>
          </a>
          <a class="nav-link" href="Client_Settings.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"></path></svg>
            <span>Settings</span>
          </a>
        </nav>

        <div class="sidebar-account">
          <span class="avatar" aria-hidden="true">
            <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M8 42c1-9 7-14 16-14s15 5 16 14"></path></svg>
          </span>
          <a class="account-copy" href="Client_Profile.php" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Platinum member</small></a>
        </div>
        <a class="logout-link" href="Client_Log Out.php">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg>
          <span>Log Out</span>
        </a>
      </aside>



    <main class="main-content payment-main">
      <h1>Payment History</h1>
      <form class="payment-filters" method="get">
        <label>Payment Type
          <select name="type">
            <option value="all">All Payment Types</option>
            <option value="ONLINE" <?= $type === "ONLINE" ? "selected" : "" ?>>ONLINE – GCash</option>
            <option value="OVER_THE_COUNTER" <?= $type === "OVER_THE_COUNTER" ? "selected" : "" ?>>OVER THE COUNTER – Cash</option>
          </select>
        </label>
        <label>Payment Status
          <select name="status">
            <option value="all">All Statuses</option>
            <?php foreach (["Unpaid","Pending Cash","For Verification","Paid","Rejected"] as $option): ?>
              <option value="<?= $option ?>" <?= $status === $option ? "selected" : "" ?>><?= $option ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="submit">Filter</button>
      </form>

      <?php $count = 0; while ($payment = mysqli_fetch_assoc($payments)): $count++; ?>
        <article class="payment-card">
          <div class="payment-card-heading">
            <strong>Payment #<?= (int)$payment["payment_id"] ?> · Request #<?= (int)$payment["request_id"] ?></strong>
            <span class="payment-status status-<?= str_replace(" ", "-", strtolower($payment["payment_status"])) ?>"><?= escape_html($payment["payment_status"]) ?></span>
          </div>
          <dl class="payment-details">
            <div><dt>Vehicle</dt><dd><?= escape_html(trim($payment["vehicle_type"] . " " . $payment["vehicle_brand"] . " " . $payment["vehicle_model"])) ?></dd></div>
            <div><dt>Service</dt><dd><?= escape_html($payment["service_description"]) ?></dd></div>
            <div><dt>Total Due</dt><dd>₱<?= number_format((float)$payment["amount"], 2) ?></dd></div>
            <div><dt>Payment Type</dt><dd><?= $payment["payment_category"] === "ONLINE" ? "ONLINE – GCash" : ($payment["payment_category"] === "OVER_THE_COUNTER" ? "OVER THE COUNTER – Cash" : "Not selected") ?></dd></div>
            <div><dt>Reference</dt><dd><?= escape_html($payment["transaction_reference"] ?: "—") ?></dd></div>
            <div><dt>Payment Date</dt><dd><?= $payment["payment_date"] ? escape_html(date("M j, Y g:i A", strtotime($payment["payment_date"]))) : "—" ?></dd></div>
          </dl>
          <?php if ($payment["payment_status"] === "Rejected"): ?>
            <p class="payment-rejection"><strong>Rejection reason:</strong> <?= escape_html($payment["rejection_reason"] ?: "No reason provided.") ?></p>
          <?php endif; ?>
          <div class="payment-actions">
            <?php if ($payment["request_status"] === "completed" && (int)$payment["final_amount_confirmed"] === 1): ?>
              <?php if ($payment["payment_status"] === "Unpaid"): ?>
                <button type="button" class="payment-button" data-select-payment="<?= (int)$payment["payment_id"] ?>">Choose payment method</button>
              <?php elseif ($payment["payment_status"] === "Rejected" && $payment["payment_method"] === "gcash"): ?>
                <button type="button" class="payment-button" data-gcash-payment="<?= (int)$payment["payment_id"] ?>">Resubmit GCash payment</button>
              <?php elseif ($payment["payment_status"] === "Paid" && $payment["receipt_number"]): ?>
                <a class="payment-button" href="Payment_Receipt.php?payment_id=<?= (int)$payment["payment_id"] ?>">View / Print Receipt</a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endwhile; ?>
      <?php if ($count === 0): ?><p class="empty-payment">No payment records match your filters.</p><?php endif; ?>
    </main>
  </div>
</div>

<dialog id="paymentDialog" class="payment-dialog">
  <form id="paymentMethodForm" method="post" action="../../php/payment_actions.php">
    <h2 id="paymentDialogTitle">Choose payment method</h2>
    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
    <input type="hidden" name="payment_id" id="paymentId">
    <div class="checkout-summary">
      <strong>Payment Checkout</strong>
      <p id="checkoutRequestAmount"></p>
      <p id="checkoutCustomerName">Customer: <?= escape_html($_SESSION["full_name"] ?? "") ?></p>
      <p>Complete the payment only after selecting a method. GCash submission is an internal simulation and requires Admin verification.</p>
    </div>
    <div id="methodChoices">
      <button type="submit" name="action" value="select_cash">OVER THE COUNTER – Cash</button>
      <button type="button" id="chooseGcash">GCash – Simulated Online Checkout</button>
    </div>
    <div id="gcashForm" hidden>
      
      <div class="gcash-brand"><strong>GCash</strong><span>Simulated Checkout</span></div>
      <?php if (!empty($gcashConfig["account_name"]) || !empty($gcashConfig["account_number"])): ?>
        <p><strong>Shop Account:</strong> <?= escape_html($gcashConfig["account_name"] ?: "Not configured") ?></p>
        <p><strong>Account Number:</strong> <?= escape_html($gcashConfig["account_number"] ?: "Not configured") ?></p>
      <?php else: ?>
        <p><strong>GCash account details.</strong></p>
      <?php endif; ?>
      <?php if (!empty($gcashConfig["qr_image_path"]) && is_file(dirname(__DIR__, 2) . "/" . $gcashConfig["qr_image_path"])): ?>
        <img src="../../<?= escape_html($gcashConfig["qr_image_path"]) ?>" alt="Configured shop GCash QR code" class="gcash-qr">
      <?php else: ?>
        <div class="gcash-placeholder">GCash QR code is not available yet.</div>
      <?php endif; ?>
      <label>GCash Transaction Reference Number
        <input name="reference_number" maxlength="150" required>
      </label>
      <label>GCash Payment Screenshot
        <input name="proof" type="file" accept="image/jpeg,image/png" required>
      </label>
      <button type="submit" class="payment-button">Submit GCash Payment</button>
    </div>
  </form>
  <button type="button" id="closePaymentDialog">Close</button>
</dialog>
<script src="../../js/main.js/Payment.js"></script>
</body>
</html>
