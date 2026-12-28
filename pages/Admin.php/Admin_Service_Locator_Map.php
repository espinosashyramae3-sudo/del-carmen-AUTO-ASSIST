<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");

$adminId = (int) $_SESSION["user_id"];
$unreadQuery = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0"
);
mysqli_stmt_bind_param($unreadQuery, "i", $adminId);
mysqli_stmt_execute($unreadQuery);
$adminUnreadCount = (int) mysqli_fetch_assoc(mysqli_stmt_get_result($unreadQuery))["unread_count"];
mysqli_stmt_close($unreadQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#168486">
  <title>Service Locator Map | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Service_Locator_Map.css">
</head>
<body>
  <div class="dashboard-layout" id="dashboardLayout">
    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
      <div class="sidebar-heading">
        <a class="sidebar-brand" href="Admin_Home.php">
          <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
          <span class="brand-copy"><strong>Del Carmen</strong><small>Poblacion Auto Assist</small></span>
        </a>
        <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Close sidebar">×</button>
      </div>
      <nav class="side-nav" aria-label="Admin pages">
        <a class="side-link" href="Admin_Dashboard.php">Dashboard</a>
        <a class="side-link" href="Admin_Customer%20Requests.php">Customer Requests</a>
        <a class="side-link current" href="Admin_Service_Locator_Map.php" aria-current="page">Service Locator Map</a>
        <a class="side-link" href="Admin_Schedule.php">Schedule</a>
        <a class="side-link" href="Admin_Payments.php">Payment Management</a>
  <a class="side-link" href="Admin_Reports.php">Reports</a>      <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link" href="Admin_Settings.php">Settings</a>
      </nav>
      <div class="account">
        <div class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg></div>
        <a class="account-copy" href="Admin_Profile.php"><strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong><small>Shop Administrator</small></a>
        <a class="logout-link" href="../../php/logout.php"><span aria-hidden="true">←</span> Log Out</a>
      </div>
    </aside>
    <main class="main-area">
      <header class="topbar">
        <button class="topbar-menu" id="sidebarOpen" type="button" aria-label="Open sidebar" aria-expanded="false">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
        </button>
        <div class="topbar-actions">
          <a class="topbar-icon home-icon" href="Admin_Home.php" aria-label="Home">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
          </a>
          <button class="topbar-icon active-menu" id="menuToggle" type="button" aria-label="Toggle sidebar" aria-expanded="true">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
            <span id="adminAlertBadge" class="notification-badge" <?= $adminUnreadCount === 0 ? "hidden" : "" ?>><?= $adminUnreadCount ?></span>
          </button>
          <a class="topbar-icon" href="Admin_About.php" aria-label="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>
      </header>
      <section class="service-map-content" aria-labelledby="serviceMapTitle">
        <div class="service-map-heading">
          <div><p class="eyebrow">CUSTOMER REQUESTS</p><h1 id="serviceMapTitle">Service Locator Map</h1><p>Real customer-submitted service locations; requests without saved coordinates are not shown.</p></div>
          <div class="map-actions">
            <label for="statusFilter">Status</label>
            <select id="statusFilter">
              <option value="all">All Requests</option><option value="pending">Pending</option>
              <option value="accepted">Accepted</option><option value="confirmed">Confirmed</option>
              <option value="processing">Processing</option><option value="ongoing">Ongoing</option>
              <option value="completed">Completed</option><option value="canceled">Canceled</option>
            </select>
            <input id="locationSearch" type="search" placeholder="Search customer, request, vehicle" aria-label="Search customer, request ID, or vehicle">
            <button type="button" id="refreshLocations">Refresh map</button>
            <button type="button" id="resetMapView">Reset view</button>
          </div>
        </div>
        <p id="mapMessage" class="map-message" role="status" aria-live="polite">Loading saved customer locations…</p>
        <div class="service-map-frame">
          <div id="serviceRequestMap" role="region" aria-label="Map of saved customer service request locations"></div>
          <div class="map-legend" aria-label="Request status marker colors">
            <span><i class="pending"></i>Pending</span><span><i class="accepted"></i>Accepted / Confirmed</span>
            <span><i class="processing"></i>Processing / Ongoing</span><span><i class="completed"></i>Completed</span><span><i class="canceled"></i>Canceled</span>
          </div>
        </div>
      </section>
    </main>
  </div>
  <script>window.adminMapRequestId = <?= json_encode(
    (string) ($_GET["request_id"] ?? ""),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
  ) ?>;</script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../../js/main.js/Admin_Service_Locator_Map.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
