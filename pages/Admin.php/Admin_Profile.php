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
  <title>Admin Profile | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Profile.css">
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
     <a class="side-link " href="Admin_Reports.php">Reports</a>
        <a class="side-link" href="Admin_Notifications.php">Notifications</a>
        <a class="side-link" href="Admin_Settings.php">Settings</a>
      </nav>

      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-current="page" aria-label="Admin profile">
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
          </a><button class="topbar-icon active-menu" id="menuToggle" type="button" aria-label="Toggle sidebar" title="Menu" aria-expanded="true">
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

      <section class="profile-page" aria-labelledby="profileTitle">
        <div class="profile-heading">
          <h1 id="profileTitle">PROFILE</h1>
        </div>

        <div class="profile-content">
          <section class="profile-hero" aria-label="Admin account profile">
            <div class="cover-band">
              <span class="cover-label">DEL CARMEN POBLACION AUTO ASSIST</span>
            </div>
            <div class="identity-row">
              <div class="profile-avatar" aria-hidden="true">
                <svg viewBox="0 0 64 64"><circle cx="32" cy="22" r="13"></circle><path d="M8 60c1-14 10-22 24-22s23 8 24 22"></path></svg>
              </div>
              <div class="identity-copy">
                <h2 id="profileNameHeading"><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></h2>
                <p><span id="profileRoleHeading">Shop Administrator</span> <span aria-hidden="true">·</span> <span id="profileBusinessHeading">Del Carmen Poblacion Auto Assist</span></p>
              </div>
              <span class="profile-badge"><span aria-hidden="true">●</span> Admin account</span>
            </div>
          </section>

          <form class="profile-form" id="profileForm">
            <section class="profile-card" aria-labelledby="personalTitle">
              <div class="card-heading">
                <div>
                  <h2 id="personalTitle">Personal information</h2>
                  <p>Contact details for the person managing the repair service.</p>
                </div>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21c0-5 3-8 8-8s8 3 8 8"></path></svg>
              </div>
              <div class="profile-fields">
                <label class="profile-field">
                  <span>Full name</span>
                  <input name="fullName" type="text" maxlength="80" value="<?= escape_html($_SESSION["full_name"] ?? "Administrator") ?>" autocomplete="name" required>
                </label>
                <label class="profile-field">
                  <span>Role</span>
                  <input name="role" type="text" maxlength="60" value="Shop Administrator" autocomplete="organization-title">
                </label>
                <label class="profile-field">
                  <span>Work email</span>
                  <input name="email" type="email" maxlength="120" placeholder="Add an admin contact email" autocomplete="email">
                </label>
                <label class="profile-field">
                  <span>Contact number</span>
                  <input name="phone" type="tel" maxlength="30" placeholder="Add a shop contact number" autocomplete="tel">
                </label>
              </div>
            </section>

            <section class="profile-card" aria-labelledby="businessTitle">
              <div class="card-heading">
                <div>
                  <h2 id="businessTitle">Repair service profile</h2>
                  <p>Business information used to help customers reach the shop.</p>
                </div>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18l-1.5-6h-15L3 10Z"></path><path d="M5 10v10h14V10M9 20v-6h6v6"></path></svg>
              </div>
              <div class="profile-fields">
                <label class="profile-field field-wide">
                  <span>Business name</span>
                  <input name="businessName" type="text" maxlength="100" value="Del Carmen Poblacion Auto Assist" required>
                </label>
                <label class="profile-field field-wide">
                  <span>Service area or shop address</span>
                  <input name="serviceArea" type="text" maxlength="140" placeholder="Add your service area or shop address">
                </label>
                <label class="profile-field">
                  <span>Business hours</span>
                  <input name="businessHours" type="text" maxlength="80" placeholder="e.g. Mon–Sat, 8:00 AM–5:00 PM">
                </label>
                <label class="profile-field">
                  <span>Primary services</span>
                  <input name="services" type="text" maxlength="140" placeholder="e.g. Motorcycle repair, oil change">
                </label>
              </div>
            </section>

            <div class="profile-actions">
              <p>Saved profile details are stored in this browser on this device.</p>
              <button class="save-profile" type="submit">Save profile</button>
            </div>
          </form>
          <p class="profile-status" id="profileStatus" role="status" aria-live="polite"></p>
        </div>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_Profile.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
