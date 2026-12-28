<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("customer", "Client_Sign-In.php");

$customerId = (int) $_SESSION["user_id"];
$requestQuery = mysqli_prepare(
  $conn,
  "SELECT r.request_id, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
          r.plate_number, r.problem_description, r.service_location,
          r.request_status, r.created_at, r.updated_at,
          COALESCE(requested_services.services, r.problem_description) AS services,
          p.payment_id, p.payment_status, p.final_amount_confirmed, p.amount
   FROM service_requests r
   LEFT JOIN (
     SELECT rs.request_id,
            GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
     FROM request_services rs
     INNER JOIN services s ON s.service_id = rs.service_id
     GROUP BY rs.request_id
   ) requested_services ON requested_services.request_id = r.request_id
   LEFT JOIN payments p ON p.request_id = r.request_id
   WHERE r.customer_id = ?
   ORDER BY r.created_at DESC"
);
mysqli_stmt_bind_param($requestQuery, "i", $customerId);
mysqli_stmt_execute($requestQuery);
$requestResult = mysqli_stmt_get_result($requestQuery);
$customerRequests = mysqli_fetch_all($requestResult, MYSQLI_ASSOC);
mysqli_stmt_close($requestQuery);

$requestGroups = [
  "active" => [],
  "confirmed" => [],
  "pending" => [],
  "completed" => []
];
foreach ($customerRequests as $request) {
  if (in_array($request["request_status"], ["processing", "ongoing"], true)) {
    $requestGroups["active"][] = $request;
  } elseif (in_array($request["request_status"], ["accepted", "confirmed"], true)) {
    $requestGroups["confirmed"][] = $request;
  } elseif ($request["request_status"] === "pending") {
    $requestGroups["pending"][] = $request;
  } elseif ($request["request_status"] === "completed") {
    $requestGroups["completed"][] = $request;
  }
}

$activityQuery = mysqli_prepare(
  $conn,
  "SELECT h.request_id, h.previous_status, h.new_status, h.remarks, h.changed_at,
          r.vehicle_type, r.vehicle_brand, r.vehicle_model,
          COALESCE(requested_services.services, r.problem_description) AS services
   FROM request_status_history h
   INNER JOIN service_requests r ON r.request_id = h.request_id
   LEFT JOIN (
     SELECT rs.request_id,
            GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
     FROM request_services rs
     INNER JOIN services s ON s.service_id = rs.service_id
     GROUP BY rs.request_id
   ) requested_services ON requested_services.request_id = r.request_id
   WHERE r.customer_id = ?
   ORDER BY h.changed_at DESC
   LIMIT 8"
);
mysqli_stmt_bind_param($activityQuery, "i", $customerId);
mysqli_stmt_execute($activityQuery);
$activities = mysqli_fetch_all(mysqli_stmt_get_result($activityQuery), MYSQLI_ASSOC);
mysqli_stmt_close($activityQuery);

$unreadResult = mysqli_query(
  $conn,
  "SELECT COUNT(*) AS unread_count
   FROM notifications
   WHERE user_id = " . $customerId . " AND is_read = 0"
);
if (!$unreadResult) {
  error_log("Unable to count customer notifications: " . mysqli_error($conn));
  http_response_code(500);
  exit("Notification data is temporarily unavailable.");
}
$customerUnreadCount = (int) mysqli_fetch_assoc($unreadResult)["unread_count"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1b7d7e">
  <meta name="description" content="View your vehicle repair overview, requests, schedule and recent activity.">
  <title>Customer Dashboard | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
</head>
<body>
  <div class="dashboard-app">
    <header class="topbar">
  <!-- LEFT: Logo and Website Name -->
  <a href="Client_Home.php" class="brand">
    <img
      src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"
      alt="Del Carmen Auto Assist Logo"
      class="brand-logo"
    >

    <span class="brand-name">
      Del Carmen Poblacion Auto Assist
    </span>
  </a>


      <a class="brand" href="Client_Home.php" aria-label="Del Carmen Poblacion Auto Assist customer home">
        
       
      </a>







      
      <nav class="top-actions" aria-label="Quick links">
        <a class="top-icon" href="Client_Home.php" title="Customer home" aria-label="Customer home">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
        </a><button class="top-icon menu-toggle active"
    id="menuToggle"
    type="button"
    aria-label="Open dashboard menu"
    aria-expanded="false"
    aria-controls="sidebar">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"></path>
    </svg>

    <?php if ($customerUnreadCount > 0): ?>
        <span class="menu-notification-badge">
            <?= $customerUnreadCount ?>
        </span>
    <?php endif; ?>

</button>
</button>
        <a class="top-icon" href="Client_About.php" title="About Auto Assist" aria-label="About Auto Assist">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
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
          <a class="nav-link dashboard-nav-link is-active" href="Client_Dashboard.php" aria-current="page">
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
          
          <a class="nav-link" href="Client_Payments.php">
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

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Customer Dashboard</h1>
          <label class="dashboard-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="dashboardSearch" type="search" placeholder="Search dashboard" aria-label="Search dashboard">
            <button id="clearSearch" type="button" aria-label="Clear search" hidden>×</button>
          </label>
        </div>
        <p class="dashboard-greeting">Hi, <?= escape_html($_SESSION["full_name"] ?? "") ?>! 👋</p>

        <div class="content-scroll">
          <h2 class="overview-title">My service overview</h2>
          <section class="dashboard-panel" aria-label="Repair overview and activity">
            <div class="stats-grid" id="statsGrid">
              <button class="stat-card" type="button" data-status="active" data-search="active repairs currently in progress">
                <div class="stat-heading"><h3>Active Repairs</h3></div>
                <p class="stat-value"><?= count($requestGroups["active"]) ?></p>
                <p class="stat-note">Currently in progress</p>
              </button>
              <button class="stat-card" type="button" data-status="confirmed" data-search="confirmed repairs appointments">
                <div class="stat-heading"><h3>Confirmed Repairs</h3></div>
                <p class="stat-value"><?= count($requestGroups["confirmed"]) ?></p>
                <p class="stat-note">Awaiting or scheduled</p>
              </button>
              <button class="stat-card" type="button" data-status="pending" data-search="pending repairs requests waiting">
                <div class="stat-heading"><h3>Pending Requests</h3></div>
                <p class="stat-value"><?= count($requestGroups["pending"]) ?></p>
                <p class="stat-note">Waiting for review</p>
              </button>
              <button class="stat-card" type="button" data-status="completed" data-search="completed service history repairs">
                <div class="stat-heading"><h3>Completed</h3></div>
                <p class="stat-value"><?= count($requestGroups["completed"]) ?></p>
                <p class="stat-note">Service history</p>
              </button>
            </div>

            <section class="activity-section" aria-labelledby="activityTitle">
              <div class="activity-heading">
                <div>
                  <h2 id="activityTitle">Recent Activity</h2>
                  <p>Updates about your repair requests</p>
                </div>
                <a class="view-all" href="Client_My Requests.php">View all <span aria-hidden="true">›</span></a>
              </div>
              <?php if (count($activities) === 0): ?>
              <div class="empty-activity" id="emptyActivity">
                <span class="empty-icon" aria-hidden="true">!</span>
                <div>
                  <strong>No recent activity</strong>
                  <p>Your request updates and completed services will appear here.</p>
                </div>
                <a href="Client_Home.php#request">Request a service <span aria-hidden="true">→</span></a>
              </div>
              <?php else: ?>
                <div class="activity-list">
                  <?php foreach ($activities as $activity): ?>
                    <?php
                      $vehicleLabel = trim(implode(" ", array_filter([
                        $activity["vehicle_type"],
                        $activity["vehicle_brand"],
                        $activity["vehicle_model"]
                      ])));
                      $activityTitle = $activity["previous_status"] === null
                        ? "Service request submitted"
                        : "Request " . ucfirst($activity["new_status"]);
                      $activityDescription = "Request #" . (int) $activity["request_id"] . " · "
                        . $activity["services"] . " · " . $vehicleLabel;
                    ?>
                    <article class="activity-item">
                      <span class="activity-marker" aria-hidden="true"></span>
                      <div class="activity-copy">
                        <strong><?= escape_html($activityTitle) ?></strong>
                        <p><?= escape_html($activityDescription) ?></p>
                        <?php if (!empty($activity["remarks"])): ?><p><?= escape_html($activity["remarks"]) ?></p><?php endif; ?>
                      </div>
                      <time datetime="<?= escape_html(date("c", strtotime($activity["changed_at"]))) ?>"><?= escape_html(date("M j, Y g:i A", strtotime($activity["changed_at"]))) ?></time>
                    </article>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </section>

            <section class="quick-access" aria-labelledby="quickAccessTitle">
              <div class="quick-heading">
                <h2 id="quickAccessTitle">Quick access</h2>
                <p>Useful places to manage your vehicle service</p>
              </div>
              <div class="quick-grid">
                <a class="quick-card" href="Client_Home.php#vehicles" data-search="find service repair options estimate vehicle">
                  <span class="quick-icon" aria-hidden="true">+</span><span><strong>Explore services</strong><small>Browse repair options and sample estimates</small></span><span class="quick-arrow" aria-hidden="true">→</span>
                </a>
                <a class="quick-card" href="Client_My Vehicle.php" data-search="my vehicle add details">
                  <span class="quick-icon" aria-hidden="true">⌁</span><span><strong>My vehicle</strong><small>Review your saved vehicle information</small></span><span class="quick-arrow" aria-hidden="true">→</span>
                </a>
                <a class="quick-card" href="Client_Schedule.php" data-search="schedule appointment service">
                  <span class="quick-icon" aria-hidden="true">▦</span><span><strong>Schedule</strong><small>Check your repair appointment schedule</small></span><span class="quick-arrow" aria-hidden="true">→</span>
                </a>
              </div>
            </section>
            <p class="search-empty" id="searchEmpty" hidden>No dashboard items match your search.</p>
          </section>
        </div>


      </main>
    </div>
  </div>
  <dialog class="customer-requests-dialog" id="customerRequestsDialog" aria-labelledby="customerRequestsTitle">
    <div class="customer-dialog-heading">
      <h2 id="customerRequestsTitle"></h2>
      <button type="button" data-close-customer-dialog aria-label="Close request details">×</button>
    </div>
    <ul id="customerRequestList"></ul>
    <p id="customerRequestEmpty" hidden>No requests in this category.</p>
  </dialog>
  <script type="application/json" id="customerRequestData"><?= json_encode(
    $requestGroups,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
  ) ?></script>
  <script src="../../js/main.js/Client_Dashboard.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>