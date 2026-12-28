<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_user_role("admin", "Admin_Sign-In.php");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Settings | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Settings.css">
  <link rel="stylesheet" href="../../css/style.css/Admin_Log%20Out.css">
</head>
<body>
  <div class="dashboard-layout">
    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
      <div class="sidebar-heading">
        <a class="sidebar-brand" href="Admin_Home.php" aria-label="Del Carmen Poblacion Auto Assist home">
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
   <a class="side-link" href="Admin_Reports.php">Reports</a>
         <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link current" href="Admin_Settings.php" aria-current="page">Settings</a>
      </nav>

      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong>
          <small>Platinum member</small>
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
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 11 9-7 9 7"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path></svg>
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

      <section class="settings-page" aria-labelledby="settingsTitle">
        <div class="content-heading">
          <h1 id="settingsTitle">Repair Services Settings</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="settingsSearch" type="search" placeholder="Search settings" aria-label="Search settings">
            <span class="mic-icon" aria-hidden="true">⌕</span>
          </label>
        </div>

        <div class="settings-section" id="settingsSection">
          <section class="settings-group" aria-labelledby="securityTitle">
            <div class="group-heading">
              <svg class="group-icon security-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3"></path><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M12 14v3"></path></svg>
              <h2 id="securityTitle">SECURITY</h2>
            </div>
            <p class="group-description">Protect your account and review access</p>
            <div class="settings-card">
              <article class="setting-item" data-search="account password last changed">
                <div class="setting-copy">
                  <h3>Account password</h3>
                  <p>Last changed 4 months ago</p>
                </div>
                <span class="setting-note">Contact your account administrator to update</span>
              </article>
              <label class="setting-item nested" data-search="two-step verification mobile number security">
                <span class="setting-copy">
                  <h3>Two-step verification</h3>
                  <p>Require a second check when signing in</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="twoStepVerification" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
            </div>
          </section>

          <section class="settings-group" aria-labelledby="alertsTitle">
            <div class="group-heading">
              <svg class="group-icon alert-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4M12 2V1M3 5 2 4M21 5l1-1"></path></svg>
              <h2 id="alertsTitle">ALERT PREFERENCES</h2>
            </div>
            <p class="group-description">Choose the updates you want to receive</p>
            <div class="settings-card">
              <label class="setting-item" data-search="emergency dispatch alerts sms mechanic assigned on the way">
                <span class="setting-copy">
                  <h3>Emergency dispatch alerts</h3>
                  <p>Get SMS updates when a mechanic is assigned and on the way.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="dispatchAlerts" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
              <label class="setting-item" data-search="maintenance reminders upcoming vehicle service">
                <span class="setting-copy">
                  <h3>Maintenance reminders</h3>
                  <p>Receive reminders for upcoming vehicle maintenance.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="maintenanceReminders" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
              <label class="setting-item" data-search="request status email updates customer notifications">
                <span class="setting-copy">
                  <h3>Request status updates</h3>
                  <p>Send an email when a service request changes status.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="requestUpdates" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
            </div>
          </section>

          <section class="settings-group" aria-labelledby="shopTitle">
            <div class="group-heading">
              <svg class="group-icon shop-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18l-1.5-6h-15L3 10Z"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path><path d="M3 10a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"></path></svg>
              <h2 id="shopTitle">SHOP PREFERENCES</h2>
            </div>
            <p class="group-description">Control how service requests and shop updates are handled</p>
            <div class="settings-card">
              <label class="setting-item" data-search="new request notifications admin dashboard">
                <span class="setting-copy">
                  <h3>New request notifications</h3>
                  <p>Show an alert in the admin dashboard when a request arrives.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="newRequestAlerts" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
              <label class="setting-item" data-search="shop availability accepting customer requests">
                <span class="setting-copy">
                  <h3>Accepting service requests</h3>
                  <p>Let customers know the shop is currently available.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="acceptingRequests" checked>
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">On</span>
                </span>
              </label>
            </div>
          </section>

          <section class="settings-group" aria-labelledby="displayTitle">
            <div class="group-heading">
              <svg class="group-icon display-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 3v18M3 12h18"></path></svg>
              <h2 id="displayTitle">DISPLAY &amp; ACCESSIBILITY</h2>
            </div>
            <p class="group-description">Choose comfortable display options for this device</p>
            <div class="settings-card">
              <label class="setting-item" data-search="reduce motion animations accessibility">
                <span class="setting-copy">
                  <h3>Reduce motion</h3>
                  <p>Limit interface animations and transitions.</p>
                </span>
                <span class="switch-control">
                  <input class="preference-toggle" type="checkbox" data-preference="reduceMotion">
                  <span class="switch" aria-hidden="true"></span>
                  <span class="switch-state">Off</span>
                </span>
              </label>
            </div>
          </section>

          <p class="empty-state" id="emptyState" hidden>No settings match your search.</p>
        </div>
        <p class="settings-status" id="settingsStatus" role="status" aria-live="polite"></p>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_Settings.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>