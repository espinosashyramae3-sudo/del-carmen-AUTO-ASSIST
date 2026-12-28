<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("customer", "Client_Sign-In.php");

$customerId = (int) $_SESSION["user_id"];
$scheduleQuery = mysqli_prepare(
  $conn,
  "SELECT r.request_id, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
          r.problem_description, r.preferred_schedule, r.request_status, r.created_at,
          COALESCE(s.service_name, requested_services.services, r.problem_description) AS schedule_service,
          COALESCE(s.schedule_date, DATE(r.preferred_schedule)) AS schedule_date,
          COALESCE(s.schedule_time, TIME(r.preferred_schedule)) AS schedule_time,
          COALESCE(s.status, r.request_status) AS schedule_status,
          requested_services.services
   FROM service_requests r
   LEFT JOIN schedules s ON s.request_id = r.request_id
   LEFT JOIN (
     SELECT rs.request_id,
            GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
     FROM request_services rs
     INNER JOIN services s ON s.service_id = rs.service_id
     GROUP BY rs.request_id
   ) requested_services ON requested_services.request_id = r.request_id
   WHERE r.customer_id = ?
   ORDER BY COALESCE(r.preferred_schedule, r.created_at) ASC"
);
mysqli_stmt_bind_param($scheduleQuery, "i", $customerId);
mysqli_stmt_execute($scheduleQuery);
$scheduledRequests = mysqli_stmt_get_result($scheduleQuery);
$scheduledCount = mysqli_num_rows($scheduledRequests);

require_once __DIR__ . "/../../php/database.php";

// Get unread notifications for the logged-in customer
$customerId = (int) $_SESSION["user_id"];

$unreadQuery = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS unread_count
     FROM notifications
     WHERE user_id = ? AND is_read = 0"
);

mysqli_stmt_bind_param($unreadQuery, "i", $customerId);
mysqli_stmt_execute($unreadQuery);

$unreadResult = mysqli_stmt_get_result($unreadQuery);
$customerUnreadCount = (int) mysqli_fetch_assoc($unreadResult)["unread_count"];

mysqli_stmt_close($unreadQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1b7d7e">
  <meta name="description" content="View your upcoming auto service appointments.">
  <title>Schedule | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_Map.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Schedule.css">
    <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
</head>
<body>
  <div class="map-app">
    <header class="topbar">
      <a class="brand" href="Client_Home.php" aria-label="Del Carmen Poblacion Auto Assist customer home">
        <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="Logo" class="brand-logo">
        <span>Del Carmen Poblacion Auto Assist</span>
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

        <nav class="side-nav" aria-label="Customer pages">
          <a class="nav-link" href="Client_Dashboard.php">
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
          <a class="nav-link is-active" href="Client_Schedule.php" aria-current="page">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg>
            <span>Schedule</span>
          </a>
                    <a class="nav-link" href="Client_Payments.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>
            <span>Payments</span>
          </a>
          <a class="nav-link" href="Client_Notifications.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
            <span>Notifications</span>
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
          <label class="map-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="scheduleSearch" type="search" placeholder="Search" aria-label="Search schedule">
            <svg class="schedule-microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
          </label>
        </div>

        <section class="schedule-content" aria-labelledby="scheduleTitle">
          <h2 class="schedule-title" id="scheduleTitle">My Schedule</h2>
          <div class="schedule-description">
            <h3>Upcoming Appointments</h3>
            <p>Service requests arranged by preferred date.</p>
          </div>

          <section class="schedule-card" aria-label="Scheduled appointments">
            <?php if ($scheduledCount > 0): ?>
              <?php while ($request = mysqli_fetch_assoc($scheduledRequests)): ?>
                <?php
                  $vehicle = trim(implode(" ", array_filter([
                    $request["vehicle_type"],
                    $request["vehicle_brand"],
                    $request["vehicle_model"]
                  ])));
                  $repair = $request["schedule_service"] ?: $request["problem_description"];
                  $scheduledAt = $request["schedule_date"] && $request["schedule_time"]
                    ? $request["schedule_date"] . " " . $request["schedule_time"]
                    : ($request["preferred_schedule"] ?: $request["created_at"]);
                  $statusLabel = $request["schedule_status"];
                ?>
                <article class="appointment-card" data-search="<?= escape_html(strtolower(implode(" ", [
                    $repair, $vehicle, $request["request_id"], $request["schedule_status"],
                    $request["schedule_date"] ?? "", $request["schedule_time"] ?? ""
                ]))) ?>">
                  <h3><?= escape_html($repair) ?></h3>
                  <p><?= escape_html($vehicle) ?> · <?= escape_html(date("M j, Y g:i A", strtotime($scheduledAt))) ?></p>
                  <p>Status: <?= escape_html(ucfirst($statusLabel)) ?></p>
                  <p>Request #<?= (int) $request["request_id"] ?></p>
                </article>
              <?php endwhile; ?>
            <?php else: ?>
              <div id="scheduleEmptyState">
              <span class="empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="1"></rect><rect x="6" y="6" width="12" height="4" rx=".5"></rect><path d="M6 13h2v2H6zm5 0h2v2h-2zm5 0h2v2h-2zM6 17h2v2H6zm5 0h2v2h-2zm5 0h2v2h-2z"></path></svg>
              </span>
              <h3>No Scheduled repairs</h3>
              <h3>and</h3>
              <h3>upcoming visits</h3>
              <p>Scheduled service appointments will be listed here.</p>
              </div>
            <?php endif; ?>
            <p class="schedule-search-empty" id="scheduleSearchEmpty" hidden>No schedules match your search.</p>
          </section>
        </section>
      </main>
    </div>
  </div>
  <script src="../../js/main.js/Client_Schedule.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
