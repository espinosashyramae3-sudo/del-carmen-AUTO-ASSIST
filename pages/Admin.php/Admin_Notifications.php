<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");
$adminId = (int) $_SESSION["user_id"];

$notificationQuery = mysqli_prepare(
    $conn,
    "SELECT
        notification_id,
        notification_type AS title,
        message,
        related_id,
        is_read,
        created_at
     FROM admin_notifications
     WHERE admin_id = ?
     ORDER BY created_at DESC, notification_id DESC"
);

mysqli_stmt_bind_param($notificationQuery, "i", $adminId);
mysqli_stmt_execute($notificationQuery);

$notifications = mysqli_fetch_all(
    mysqli_stmt_get_result($notificationQuery),
    MYSQLI_ASSOC
);

mysqli_stmt_close($notificationQuery);

$unreadCount = count(array_filter($notifications, function ($notification) {
    return (int) $notification["is_read"] === 0;
}));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Notifications | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Notifications.css">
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
        <a class="side-link" href="Admin_Schedule.php">Schedule</a>
        <a class="side-link" href="Admin_Payments.php">Payment Management</a>
  <a class="side-link" href="Admin_Reports.php">Reports</a>       <a class="side-link current" href="Admin_Notifications.php" aria-current="page">Notifications<?php if ($unreadCount > 0): ?> <span class="notification-badge"><?= $unreadCount ?></span><?php endif; ?></a>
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
          </a><button class="topbar-icon active-menu" id="menuToggle" type="button" aria-label="Toggle sidebar" title="Menu" aria-expanded="true">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"></path></svg>
 <span id="adminAlertBadge"
      class="notification-badge"
      style="<?= $unreadCount <= 0 ? 'display:none;' : 'display:inline-flex;' ?>"
><?= $unreadCount ?></span>
</button>
          <a class="topbar-icon" href="Admin_About.php" aria-label="Information" title="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>
      </header>

      <section class="notifications-content" aria-labelledby="pageTitle">
        <div class="content-heading">
          <h1 id="pageTitle">Repair Services Dashboard</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="notificationSearch" type="search" placeholder="Search" aria-label="Search notifications">
            <svg class="notification-microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
          </label>
        </div>

        <section class="notification-panel" aria-labelledby="notificationsTitle">
          <div class="notification-header">
            <div class="notification-title">
              <h2 id="notificationsTitle">Notifications</h2>
              <button class="new-count" id="newCount" type="button" aria-label="Show unread notifications" aria-pressed="false">
                <span id="newCountLabel" aria-live="polite"><?= $unreadCount ?> New</span>
                <svg viewBox="0 0 12 12" aria-hidden="true"><path d="m2 4 4 4 4-4"></path></svg>
              </button>
            </div>
            <button class="mark-read" id="markRead" type="button">Mark all as read</button>
          </div>

          <div class="notification-list" id="notificationList" data-csrf-token="<?= escape_html(csrf_token()) ?>">
            <?php foreach ($notifications as $notification): ?>
              <?php $isUnread = (int) $notification["is_read"] === 0; ?>
              <article class="notification-card<?= $isUnread ? " unread" : " read" ?>"
                       data-notification-id="<?= (int) $notification["notification_id"] ?>"
                       data-search="<?= escape_html($notification["title"] . " " . $notification["message"]) ?>">
                <div class="notification-title-row">
                  <span class="notification-dot" aria-hidden="true"></span>
                  <h3><?= escape_html($notification["title"]) ?></h3>
                </div>
                <p class="notification-description"><?= escape_html($notification["message"]) ?></p>
                <time class="notification-time" datetime="<?= escape_html(date("c", strtotime($notification["created_at"]))) ?>"><?= escape_html(date("M j, Y g:i A", strtotime($notification["created_at"]))) ?></time>
              </article>
            <?php endforeach; ?>
          </div>
          <p class="notification-empty" id="notificationEmpty" hidden>No notifications match your search.</p>
          <p class="notification-status" id="notificationStatus" role="status" aria-live="polite"></p>
        </section>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_Notifications.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
