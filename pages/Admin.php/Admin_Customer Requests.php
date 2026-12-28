<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");



// ILALAGAY LANG ITO: para may laman ang $adminUnreadCount sa topbar badge
$adminUnreadCount = 0;
$adminId = (int) ($_SESSION["user_id"] ?? 0);
if ($adminId > 0 && isset($conn) && $conn instanceof mysqli) {
    $unreadRes = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = " . $adminId . " AND is_read = 0"
    );
    if ($unreadRes && ($unreadRow = mysqli_fetch_assoc($unreadRes))) {
        $adminUnreadCount = (int) ($unreadRow["unread_count"] ?? 0);
    }
}

$requestQuery = mysqli_query(
    $conn,
    "SELECT r.request_id, r.customer_id, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
            r.vehicle_color, r.plate_number, r.problem_description, r.service_location,
            r.location_landmark, r.latitude, r.longitude,
            r.preferred_schedule, r.request_status, r.created_at,
            COALESCE(request_schedule.schedule_date, DATE(r.preferred_schedule)) AS schedule_date,
            COALESCE(request_schedule.schedule_time, TIME(r.preferred_schedule)) AS schedule_time,
            u.full_name, u.email, u.phone_number, requested_services.services
     FROM service_requests r
     INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
     LEFT JOIN schedules request_schedule ON request_schedule.request_id = r.request_id
     LEFT JOIN (
         SELECT rs.request_id,
                GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
         FROM request_services rs
         INNER JOIN services s ON s.service_id = rs.service_id
         GROUP BY rs.request_id
     ) requested_services ON requested_services.request_id = r.request_id
     ORDER BY FIELD(r.request_status, 'pending', 'accepted', 'confirmed', 'processing', 'ongoing', 'completed', 'canceled'),
              r.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Customer Requests | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Customer%20Requests.css?v=<?php echo filemtime(__DIR__ . '/../../css/style.css/Admin_Customer Requests.css'); ?>">
  <link rel="stylesheet" href="../../css/style.css/Admin_Log%20Out.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
</head>
<body>
  <div class="dashboard-layout" id="dashboardLayout">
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
        <a class="side-link current" href="Admin_Customer%20Requests.php" aria-current="page">Customer Requests</a>
        <a class="side-link" href="Admin_Service_Locator_Map.php">Service Locator Map</a>
        <a class="side-link" href="Admin_Schedule.php">Schedule</a>
        <a class="side-link" href="Admin_Payments.php">Payment Management</a>
     <a class="side-link" href="Admin_Reports.php">Reports</a>   <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link" href="Admin_Settings.php">Settings</a>
      </nav>

      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong>
          <small>Shop Administrator</small>
        </a>
        <a class="logout-link" href="../../php/logout.php" aria-label="Log out"><span aria-hidden="true">←</span> Log Out</a>
      </div>
    </aside>

    <main class="main-area">
      <header class="topbar">
        <button class="topbar-menu" id="sidebarOpen" type="button" aria-label="Open sidebar" aria-expanded="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div class="topbar-actions" aria-label="Quick links">
          <a class="topbar-icon home-icon" href="Admin_Home.php" aria-label="Home" title="Home">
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

      <section class="customer-content" aria-labelledby="requestsTitle">
        <div class="content-heading">
          <h1 id="requestsTitle">Customer Requests</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="requestSearch" type="search" placeholder="Search" aria-label="Search customer requests">
            <svg class="request-microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
          </label>
        </div>

        <?php if (isset($_GET["success"]) || isset($_GET["error"])): ?>
          <p class="request-feedback" role="status"><?= escape_html($_GET["success"] ?? $_GET["error"]) ?></p>
        <?php endif; ?>
        <div class="requests-panel">
          <div class="request-list" id="requestList">
            <?php while ($request = mysqli_fetch_assoc($requestQuery)): ?>
              <?php
                $vehicle = trim(implode(" ", array_filter([
                    $request["vehicle_type"],
                    $request["vehicle_brand"],
                    $request["vehicle_model"]
                ])));
                $repair = $request["services"] ?: $request["problem_description"];
                $requestedAt = $request["preferred_schedule"] ?: $request["created_at"];
                $statusLabels = [
                    "accepted" => "Accepted",
                    "confirmed" => "Confirmed",
                    "processing" => "Repair Started",
                    "ongoing" => "In Progress",
                    "completed" => "Completed",
                    "canceled" => "Cancelled"
                ];
                $statusLabel = $statusLabels[$request["request_status"]]
                    ?? ucfirst($request["request_status"]);
                $searchText = implode(" ", [
                    $request["request_id"], $request["full_name"], $vehicle, $repair,
                    $request["request_status"], $request["email"], $request["phone_number"],
                    $request["schedule_date"], $request["schedule_time"]
                ]);
              ?>
              <article class="request-card" tabindex="0" role="button"
                aria-label="View request details for <?= escape_html($request["full_name"]) ?>"
                data-request-id="<?= (int) $request["request_id"] ?>"
                data-customer="<?= escape_html($request["full_name"]) ?>"
                data-email="<?= escape_html($request["email"]) ?>"
                data-phone="<?= escape_html($request["phone_number"] ?? "") ?>"
                data-vehicle="<?= escape_html($vehicle) ?>"
                data-vehicle-type="<?= escape_html($request["vehicle_type"]) ?>"
                data-vehicle-brand="<?= escape_html($request["vehicle_brand"] ?? "") ?>"
                data-vehicle-model="<?= escape_html($request["vehicle_model"] ?? "") ?>"
                data-vehicle-color="<?= escape_html($request["vehicle_color"] ?? "") ?>"
                data-repair="<?= escape_html($repair) ?>"
                data-issue="<?= escape_html($request["problem_description"]) ?>"
                data-location="<?= escape_html($request["service_location"]) ?>"
                data-landmark="<?= escape_html($request["location_landmark"] ?? "") ?>"
                data-latitude="<?= escape_html($request["latitude"] ?? "") ?>"
                data-longitude="<?= escape_html($request["longitude"] ?? "") ?>"
                data-customer-id="<?= (int) $request["customer_id"] ?>"
                data-status="<?= escape_html($request["request_status"]) ?>"
                data-time="<?= escape_html(date("M j, Y g:i A", strtotime($requestedAt))) ?>"
                data-schedule-date="<?= escape_html($request["schedule_date"] ?? "") ?>"
                data-schedule-time="<?= escape_html($request["schedule_time"] ? substr((string) $request["schedule_time"], 0, 5) : "") ?>"
                data-search="<?= escape_html($searchText) ?>">
                <span class="request-avatar" aria-hidden="true">
                  <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
                </span>
                <div class="request-info">
                  <h2><?= escape_html($request["full_name"]) ?></h2>
                  <p>Request #<?= (int) $request["request_id"] ?> · <?= escape_html($statusLabel) ?></p>
                  <p>Vehicle: <?= escape_html($vehicle) ?></p>
                  <p>Repair needed: <?= escape_html($repair) ?></p>
                </div>
                <span class="request-chevron" aria-hidden="true">›</span>
              </article>
            <?php endwhile; ?>
          </div>
          <p class="empty-state" id="emptyState" <?= mysqli_num_rows($requestQuery) > 0 ? "hidden" : "" ?>><?= mysqli_num_rows($requestQuery) > 0 ? "No customer requests match your search." : "No customer requests have been submitted yet." ?></p>
        </div>
      </section>
    </main>
  </div>

  <dialog class="request-details-dialog" id="requestDetails" aria-labelledby="requestDetailsTitle">
    <div class="request-details-heading">
      <h2 id="requestDetailsTitle">Customer request</h2>
      <button class="request-details-close" type="button" aria-label="Close request details">×</button>
    </div>
    <dl class="request-details-list">
      <div><dt>Request ID</dt><dd id="detailRequestId"></dd></div>
      <div><dt>Customer</dt><dd id="detailCustomer"></dd></div>
      <div><dt>Vehicle type</dt><dd id="detailVehicle"></dd></div>
      <div><dt>Vehicle brand / model / color</dt><dd id="detailVehicleInfo"></dd></div>
      <div><dt>Repair needed</dt><dd id="detailRepair"></dd></div>
      <div><dt>Status</dt><dd id="detailStatus"></dd></div>
      <div><dt>Request time</dt><dd id="detailTime"></dd></div>
      <div><dt>Contact email</dt><dd id="detailEmail"></dd></div>
      <div><dt>Contact number</dt><dd id="detailPhone"></dd></div>
      <div><dt>Vehicle location</dt><dd id="detailLocation"></dd></div>
      <div><dt>Issue details</dt><dd id="detailIssue"></dd></div>
    </dl>
    <p class="request-details-note">The repair team will confirm availability, repair scope, and any quote before work begins.</p>
    <div class="request-extra-actions">
      <button class="request-details-done" id="viewCustomerLocation" type="button">View Customer Location</button>
      <button class="request-details-done" id="messageCustomer" type="button">Message Customer</button>
      <a class="request-details-done" id="openMapRequest" href="Admin_Service_Locator_Map.php">Open Full Service Locator Map</a>
    </div>


<form class="request-status-actions" id="requestStatusActions" method="post" action="../../php/update_status.php" hidden>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="admin">
      <input type="hidden" name="request_id" id="statusRequestId">

      <div class="request-actions-grid" style="display:grid;grid-template-columns:repeat(2, minmax(0, 1fr));gap:14px;width:100%;align-items:stretch;">
        <div class="request-action-group" data-action-group="management" style="min-width:0;width:100%;box-sizing:border-box;display:flex;flex-direction:column;gap:8px;padding:10px;border-radius:10px;background:#f8fafc;">
          <h3 style="margin:0;font-size:0.9rem;line-height:1.25;">Request Management</h3>
          <div class="request-action-buttons" style="display:flex;flex-direction:column;gap:8px;margin:0;padding:0;">
            <button class="request-details-done" type="submit" name="request_status" value="accepted" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Accept request</button>
            <button class="request-details-done" type="submit" name="request_status" value="confirmed" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Confirm request</button>
            <button class="request-details-cancel" type="submit" name="request_status" value="canceled" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Cancel request</button>
          </div>
        </div>

        <div class="request-action-group" data-action-group="repair" style="min-width:0;width:100%;box-sizing:border-box;display:flex;flex-direction:column;gap:8px;padding:10px;border-radius:10px;background:#f8fafc;">
          <h3 style="margin:0;font-size:0.9rem;line-height:1.25;">Repair Progress</h3>
          <div class="request-action-buttons" style="display:flex;flex-direction:column;gap:8px;margin:0;padding:0;">
            <button class="request-details-done" type="submit" name="request_status" value="processing" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Start repair</button>
            <button class="request-details-done" type="submit" name="request_status" value="ongoing" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Mark in progress</button>
            <button class="request-details-done" type="submit" name="request_status" value="completed" style="width:100%;margin:0;font-size:0.82rem;padding:8px 10px;line-height:1.25;box-sizing:border-box;">Mark completed</button>
          </div>
        </div>
      </div>
    </form>

    <form class="request-status-actions" id="scheduleUpdateForm" method="post" action="../../php/update_service_request_schedule.php" hidden>
      <h3>Appointment Schedule</h3>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="admin">
      <input type="hidden" name="request_id" id="scheduleRequestId">
      <label for="scheduleDate">Appointment date</label>
      <input id="scheduleDate" name="schedule_date" type="date" required>
      <label for="scheduleTime">Appointment time</label>
      <input id="scheduleTime" name="schedule_time" type="time" required>
      <button class="request-details-done" type="submit">Confirm / Update Schedule</button>
      <p id="scheduleUpdateStatus" role="status" aria-live="polite"></p>
    </form>

    <form class="payment-charge-form" id="paymentChargeForm" method="post" action="../../php/payment_actions.php" hidden>
      <h3>Final Repair Charges</h3>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="admin">
      <input type="hidden" name="action" value="confirm_final_amount">
      <input type="hidden" name="request_id" id="chargeRequestId">
      <label>Labor Fee (₱)<input name="labor_fee" type="number" min="0" step="0.01" required></label>
      <label>Parts and Materials Cost (₱)<input name="parts_cost" type="number" min="0" step="0.01" required></label>
      <label>Additional Charges (₱)<input name="additional_charges" type="number" min="0" step="0.01" value="0" required></label>
      <button type="submit">Confirm Final Amount</button>
    </form>
    <button class="request-details-done" type="button" data-close-request-details>Close</button>
  </dialog>
  <dialog class="request-details-dialog service-location-dialog" id="customerLocationDialog" aria-labelledby="customerLocationTitle">
    <div class="request-details-heading">
      <h2 id="customerLocationTitle">Customer Service Location</h2>
      <button class="request-details-close" type="button" data-close-location aria-label="Close location">×</button>
    </div>
    <p id="customerLocationAddress"></p>
    <p id="customerLocationCoordinates"></p>
    <div id="customerLocationMap" aria-label="Customer service location map"></div>
    <form id="adminLocationUpdateForm">
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="admin">
      <input type="hidden" name="request_id" id="adminLocationRequestId">
      <input type="hidden" name="latitude" id="adminLocationLatitude">
      <input type="hidden" name="longitude" id="adminLocationLongitude">
      <label for="adminLocationAddress">Update address</label>
      <input id="adminLocationAddress" name="service_location" maxlength="160" required>
      <label for="adminLocationLandmark">Update landmark</label>
      <input id="adminLocationLandmark" name="location_landmark" maxlength="255">
      <button class="request-details-done" type="submit">Save Location Update</button>
      <p id="adminLocationUpdateStatus" role="status" aria-live="polite"></p>
    </form>
    <div class="request-extra-actions">
      <a class="request-details-done" id="locationDirections" target="_blank" rel="noopener noreferrer">Open Directions</a>
      <a class="request-details-done" id="locationFullMap">Open Full Admin Map</a>
    </div>
  </dialog>
  <dialog class="request-details-dialog conversation-dialog" id="requestConversationDialog" aria-labelledby="conversationTitle">
    <div class="request-details-heading">
      <h2 id="conversationTitle">Message Customer</h2>
      <button class="request-details-close" type="button" data-close-conversation aria-label="Close messages">×</button>
    </div>
    <p class="conversation-status" id="conversationStatus" role="status" aria-live="polite"></p>
    <div class="conversation-messages" id="conversationMessages" role="log" aria-live="polite"></div>
    <form id="conversationForm">
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="admin">
      <input type="hidden" name="client_message_id" value="<?= escape_html(generate_idempotency_key()) ?>">
      <input type="hidden" name="request_id" id="conversationRequestId">
      <label for="conversationInput">Reply to customer</label>
      <textarea id="conversationInput" name="message" maxlength="4000" required></textarea>
      <button class="request-details-done" type="submit">Send Message</button>
    </form>
  </dialog>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../../js/main.js/Admin_Customer%20Requests.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
