<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_user_role("customer", "Client_Sign-In.php");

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
  <meta name="description" content="Manage customer notification preferences and accessibility settings for Del Carmen Poblacion Auto Assist.">
  <title>Settings | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_Settings.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
    <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
</head>
<body>
  <div class="settings-app">
    <header class="topbar">
      <a class="brand" href="Client_Home.php" aria-label="Del Carmen Poblacion Auto Assist home">
        <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
        <span>Del Carmen Poblacion Auto Assist</span>
      </a>
      <nav class="top-actions" aria-label="Quick links">
        <a class="top-icon" href="Client_Home.php" title="Customer home" aria-label="Customer home">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
        </a>   <button class="top-icon menu-toggle active"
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
        <div class="sidebar-heading"><span>Del Carmen Poblacion</span><strong>Auto Assist</strong></div>
        <nav class="side-nav">
          <a class="nav-link" href="Client_Dashboard.php"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg><span>Dashboard</span></a>
          <a class="nav-link" href="Client_My Vehicle.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg><span>My Vehicle</span></a>
          <a class="nav-link" href="Client_Map.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"></path><path d="M9 3v15m6-12v15"></path></svg><span>Service Locator Map</span></a>
          <a class="nav-link" href="Client_My Requests.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10l4 4v14H3V3h4Z"></path><path d="M7 3v5h10V3M7 13h10M7 17h7"></path></svg><span>My Requests</span></a>
          <a class="nav-link" href="Client_Schedule.php"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg><span>Schedule</span></a>
                    <a class="nav-link" href="Client_Payments.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>
            <span>Payments</span>
          </a>
          <a class="nav-link" href="Client_Notifications.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg><span>Notifications</span></a>
          <a class="nav-link is-active" href="Client_Settings.php" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"></path></svg><span>Settings</span></a>
        </nav>
        <div class="sidebar-account">
          <span class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M8 42c1-9 7-14 16-14s15 5 16 14"></path></svg></span>
          <a class="account-copy" href="Client_Profile.php" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Platinum member</small></a>
        </div>
        <a class="logout-link" href="Client_Log Out.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg><span>Log Out</span></a>
      </aside>

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Customer Dashboard</h1>
          <label class="settings-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="settingsSearch" type="search" placeholder="Search settings" aria-label="Search settings">
            <button id="clearSearch" type="button" aria-label="Clear settings search" hidden>×</button>
          </label>
        </div>

        <section class="settings-scroll" aria-labelledby="settingsPageTitle">
          <div class="settings-intro">
            <div>
              <p class="eyebrow">PERSONAL WORKSPACE</p>
              <h2 id="settingsPageTitle">Settings</h2>
              <p>Keep your preferences current for vehicle service updates.</p>
            </div>
            <a class="intro-link" href="Client_Notifications.php">View notifications <span aria-hidden="true">→</span></a>
          </div>

          <div class="settings-groups">
            <section class="settings-group" aria-labelledby="securityTitle">
              <div class="group-title">
                <span class="group-icon security-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 10V7a5 5 0 0 1 10 0v3"></path><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M12 14v3"></path></svg></span>
                <div><h3 id="securityTitle">ACCOUNT SECURITY</h3><p>Review account protection and sign-in options</p></div>
              </div>
              <div class="settings-card">
                <article class="setting-row" data-search="password account sign in change password">
                  <span class="row-icon" aria-hidden="true">●</span>
                  <span class="setting-copy"><strong>Account password</strong><small>Password changes are not available in this demo. Contact the service administrator if you need help securing your account.</small></span>
                  <span class="setting-badge">Account access</span>
                </article>
                <article class="setting-row" data-search="two step verification security mobile code login">
                  <span class="row-icon shield-icon" aria-hidden="true">✓</span>
                  <span class="setting-copy"><strong>Two-step verification</strong><small>Sign-in verification is not connected. Avoid entering passwords or verification codes on this demo page.</small></span>
                  <span class="setting-badge muted-badge">Not connected</span>
                </article>
              </div>
            </section>

            <section class="settings-group" aria-labelledby="alertsTitle">
              <div class="group-title">
                <span class="group-icon alert-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg></span>
                <div><h3 id="alertsTitle">ALERT PREFERENCES</h3><p>Choose the service updates you would like to receive</p></div>
              </div>
              <div class="settings-card">
                <label class="setting-row" data-search="request status repair updates notification">
                  <span class="row-icon">↻</span>
                  <span class="setting-copy"><strong>Request status updates</strong><small>Show updates when a repair request is reviewed, confirmed, or completed.</small></span>
                  <span class="switch-control"><input class="preference-toggle" type="checkbox" data-preference="requestUpdates" checked><span class="switch" aria-hidden="true"></span><span class="switch-state">On</span></span>
                </label>
                <label class="setting-row" data-search="emergency dispatch mechanic roadside on way">
                  <span class="row-icon">!</span>
                  <span class="setting-copy"><strong>Roadside and dispatch alerts</strong><small>Preference for urgent updates about assistance availability and mechanic dispatch.</small></span>
                  <span class="switch-control"><input class="preference-toggle" type="checkbox" data-preference="dispatchAlerts" checked><span class="switch" aria-hidden="true"></span><span class="switch-state">On</span></span>
                </label>
                <label class="setting-row" data-search="maintenance reminders oil service maintenance vehicle">
                  <span class="row-icon">◷</span>
                  <span class="setting-copy"><strong>Maintenance reminders</strong><small>Preference for reminders to check upcoming vehicle maintenance.</small></span>
                  <span class="switch-control"><input class="preference-toggle" type="checkbox" data-preference="maintenanceReminders" checked><span class="switch" aria-hidden="true"></span><span class="switch-state">On</span></span>
                </label>
                <label class="setting-row" data-search="appointment schedule reminders booking repair">
                  <span class="row-icon">▦</span>
                  <span class="setting-copy"><strong>Appointment reminders</strong><small>Preference for reminders about a scheduled inspection or repair.</small></span>
                  <span class="switch-control"><input class="preference-toggle" type="checkbox" data-preference="appointmentReminders" checked><span class="switch" aria-hidden="true"></span><span class="switch-state">On</span></span>
                </label>
              </div>
              <p class="group-footnote">These preferences are saved only in this browser. SMS, email, and live notification delivery are not connected.</p>
            </section>

            <section class="settings-group" aria-labelledby="privacyTitle">
              <div class="group-title">
                <span class="group-icon privacy-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6l-8-3Z"></path><path d="m9 12 2 2 4-4"></path></svg></span>
                <div><h3 id="privacyTitle">PRIVACY &amp; ACCESSIBILITY</h3><p>Understand this demo and tailor the display</p></div>
              </div>
              <div class="settings-card">
                <label class="setting-row" data-search="reduce motion animation accessibility movement">
                  <span class="row-icon">◌</span>
                  <span class="setting-copy"><strong>Reduce motion</strong><small>Limit decorative animation and transitions on this page.</small></span>
                  <span class="switch-control"><input class="preference-toggle" type="checkbox" data-preference="reduceMotion"><span class="switch" aria-hidden="true"></span><span class="switch-state">Off</span></span>
                </label>
                <article class="setting-row" data-search="privacy data browser local storage personal information">
                  <span class="row-icon shield-icon">i</span>
                  <span class="setting-copy"><strong>Data and privacy</strong><small>Settings toggles are stored in this browser only. This demo does not send your preferences to the shop or a server.</small></span>
                  <a class="row-link" href="Client_About.php">Learn more <span aria-hidden="true">→</span></a>
                </article>
              </div>
            </section>

            <section class="settings-group" aria-labelledby="serviceInfoTitle">
              <div class="group-title">
                <span class="group-icon service-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg></span>
                <div><h3 id="serviceInfoTitle">SERVICE INFORMATION</h3><p>Quick links for planning your next visit</p></div>
              </div>
              <div class="settings-card link-card">
                <a class="setting-row" href="Client_Map.php" data-search="service area map shop location estimate pricing travel fee">
                  <span class="row-icon">⌖</span>
                  <span class="setting-copy"><strong>Service area and sample prices</strong><small>Review the illustrative map, available services, and sample estimates. Confirm exact location and final price with the service team.</small></span>
                  <span class="row-link">Open map <span aria-hidden="true">→</span></span>
                </a>
                <a class="setting-row" href="Client_Home.php#request" data-search="request service vehicle repair assessment">
                  <span class="row-icon">+</span>
                  <span class="setting-copy"><strong>Request vehicle assistance</strong><small>Choose your vehicle and describe the issue to prepare an assessment request.</small></span>
                  <span class="row-link">Get started <span aria-hidden="true">→</span></span>
                </a>
              </div>
            </section>
          </div>

          <p class="search-empty" id="searchEmpty" hidden>No settings match your search.</p>
        </section>
        <p class="settings-status" id="settingsStatus" role="status" aria-live="polite"></p>


      </main>
    </div>
  </div>
  <script src="../../js/main.js/Client_Settings.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
