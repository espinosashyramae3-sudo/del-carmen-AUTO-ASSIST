<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_user_role("admin", "Admin_Sign-In.php");
require_once __DIR__ . "/../../php/database.php";

$scheduleQuery = mysqli_query(
  $conn,
  "SELECT r.request_id, r.customer_id, r.vehicle_type, r.vehicle_brand, r.vehicle_model,
          r.problem_description, r.service_location, r.preferred_schedule,
          r.request_status, r.created_at,
          u.full_name, u.email, u.phone_number,
          COALESCE(s.service_name, requested_services.services, r.problem_description) AS schedule_service,
          COALESCE(s.schedule_date, DATE(r.preferred_schedule)) AS schedule_date,
          COALESCE(s.schedule_time, TIME(r.preferred_schedule)) AS schedule_time,
          COALESCE(s.status, r.request_status) AS schedule_status,
          requested_services.services
   FROM service_requests r
   INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
   LEFT JOIN schedules s ON s.request_id = r.request_id
   LEFT JOIN (
     SELECT rs.request_id,
            GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
     FROM request_services rs
     INNER JOIN services s ON s.service_id = rs.service_id
     GROUP BY rs.request_id
   ) requested_services ON requested_services.request_id = r.request_id
   ORDER BY COALESCE(r.preferred_schedule, r.created_at) ASC"
);
$scheduledCount = mysqli_num_rows($scheduleQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Schedule | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Schedule.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Log%20Out.css">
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
        <a class="side-link" href="Admin_Customer%20Requests.php">Customer Requests</a>
        <a class="side-link" href="Admin_Service_Locator_Map.php">Service Locator Map</a>
        <a class="side-link current" href="Admin_Schedule.php" aria-current="page">Schedule</a>
        <a class="side-link" href="Admin_Payments.php">Payment Management</a>
  <a class="side-link" href="Admin_Reports.php">Reports</a>       <a class="side-link" href="Admin_Notifications.php">Notifications</a>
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

      <section class="schedule-content" aria-labelledby="scheduleTitle">
        <div class="content-heading">
          <h1 id="scheduleTitle">Repair Services Dashboard</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="scheduleSearch" type="search" placeholder="Search" aria-label="Search appointments">
            <svg class="schedule-microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
          </label>
        </div>

        <div class="schedule-intro">
          <h2>Upcoming Appointments</h2>
          <p>Service requests arrange by preferred date.</p>
        </div>

        <section class="appointments-panel" aria-label="Scheduled appointments">
          <?php if ($scheduledCount > 0): ?>
            <div class="appointment-list">
              <?php while ($request = mysqli_fetch_assoc($scheduleQuery)): ?>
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
                ?>
                <article class="appointment-card" data-search="<?= escape_html(strtolower(implode(" ", [
                    $request["full_name"], $vehicle, $repair, $request["schedule_status"],
                    $request["request_id"], $request["schedule_date"] ?? "", $request["schedule_time"] ?? ""
                ]))) ?>">
                  <h2><?= escape_html($request["full_name"]) ?> - Request #<?= (int) $request["request_id"] ?></h2>
                  <p>Vehicle: <?= escape_html($vehicle) ?></p>
                  <p>Repair needed: <?= escape_html($repair) ?></p>
                  <p>Preferred schedule: <?= escape_html(date("M j, Y g:i A", strtotime($scheduledAt))) ?></p>
                  <p>Status: <?= escape_html(ucfirst($request["schedule_status"])) ?></p>
                  <p>Location: <?= escape_html($request["service_location"]) ?></p>
                </article>
              <?php endwhile; ?>
            </div>
          <?php else: ?>
            <div class="no-appointments" id="scheduleEmptyState">
              <span class="calendar-icon" aria-hidden="true">
                <svg viewBox="0 0 32 32">
                  <rect x="5" y="7" width="22" height="21" rx="2"></rect>
                  <path d="M10 4v6M22 4v6M5 13h22M10 17h2v2h-2zM15 17h2v2h-2zM20 17h2v2h-2zM10 22h2v2h-2zM15 22h2v2h-2zM20 22h2v2h-2z"></path>
                </svg>
              </span>
              <p class="empty-title">No Scheduled repairs</p>
              <p class="empty-connector">and</p>
              <p class="empty-title">Scheduled visits</p>
              <p class="empty-caption">Scheduled service appointment will be listed here.</p>
            </div>
          <?php endif; ?>
          <p class="no-appointments" id="scheduleSearchEmpty" hidden>No appointments match your search.</p>
        </section>
      </section>
    </main>
  </div>

  <script src="../../js/main.js/Admin_Schedule.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
