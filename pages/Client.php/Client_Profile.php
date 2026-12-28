<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("customer", "Client_Sign-In.php");

$customerId = (int) $_SESSION["user_id"];
$profileQuery = mysqli_prepare(
    $conn,
    "SELECT full_name, email, phone_number, address
     FROM users
     WHERE user_id = ? AND role = 'customer'
     LIMIT 1"
);
mysqli_stmt_bind_param($profileQuery, "i", $customerId);
mysqli_stmt_execute($profileQuery);
$customerProfile = mysqli_fetch_assoc(mysqli_stmt_get_result($profileQuery));
mysqli_stmt_close($profileQuery);
$customerUnreadCount = 0;
if ($customerId > 0) {
    $unreadStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($unreadStmt, "i", $customerId);
    mysqli_stmt_execute($unreadStmt);
    $customerUnreadCount = (int) (mysqli_fetch_assoc(mysqli_stmt_get_result($unreadStmt))["c"] ?? 0);
    mysqli_stmt_close($unreadStmt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1b7d7e">
  <meta name="description" content="View your Del Carmen Poblacion Auto Assist customer profile.">
  <title>Profile Account | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_Map.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Profile.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Profile.css?v=3">
</head>
<body>
  <div class="map-app profile-app">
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
      <nav class="top-actions" aria-label="Quick links">
        <a class="top-icon" href="Client_Home.php" title="Customer home" aria-label="Customer home">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
        </a>
        
        <button class="top-icon menu-toggle active has-badge-top"
        id="menuToggle"
        type="button"
        aria-label="Open dashboard menu"
        aria-expanded="false"
        aria-controls="sidebar">
    <span id="customerAlertBadge" class="notification-badge badge-top"
          style="<?= $customerUnreadCount <= 0 ? 'display:none;' : 'display:inline-flex;' ?>"
          <?= $customerUnreadCount <= 0 ? "hidden" : "" ?>><?= $customerUnreadCount > 99 ? "99+" : $customerUnreadCount ?></span>
    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"></path>
    </svg>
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
          <a class="nav-link" href="Client_Settings.php"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"></path></svg><span>Settings</span></a>
        </nav>
        <div class="sidebar-account">
          <span class="avatar" aria-hidden="true"><svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M8 42c1-9 7-14 16-14s15 5 16 14"></path></svg></span>
          <a class="account-copy" href="Client_Profile.php" aria-current="page" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Platinum member</small></a>
        </div>
        <a class="logout-link" href="Client_Log Out.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg><span>Log Out</span></a>
      </aside>

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Profile Account</h1>
          <label class="map-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="profileSearch" type="search" placeholder="Search" aria-label="Search profile">
            <svg class="profile-microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
          </label>
        </div>

        <section class="profile-content" aria-labelledby="profileName">
        <div class="profile-cover" aria-hidden="true"></div>
        <div class="profile-identity">
          <div class="profile-photo" aria-hidden="true">
            <svg viewBox="0 0 64 64"><circle cx="32" cy="22" r="13"></circle><path d="M8 60c1-14 10-22 24-22s23 8 24 22"></path></svg>
          </div>
          <div class="profile-name">
            <h2 id="profileName"><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></h2>
            <p>Platinum member · Customer account</p>
          </div>
        </div>

          <div class="profile-details">
            <section class="profile-card" aria-labelledby="personalInfoTitle">
              <div class="profile-card-heading">
                <div>
                  <h2 id="personalInfoTitle">Personal information</h2>
                  <p>Keep your contact details up to date for service requests.</p>
                </div>
                <span class="membership-badge"><span aria-hidden="true">★</span> Platinum member</span>
              </div>

              <form class="profile-form" id="customerProfileForm">
                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
                    <input type="hidden" name="session_context" value="customer">
                <div class="profile-fields">
                  <label class="profile-field">
                    <span>Full name</span>
                    <input id="customerName" name="fullName" type="text" maxlength="150" value="<?= escape_html($customerProfile["full_name"] ?? $_SESSION["full_name"] ?? "Customer") ?>" autocomplete="name" required>
                  </label>
                  <label class="profile-field">
                    <span>Email address</span>
                    <input name="email" type="email" maxlength="150" value="<?= escape_html($customerProfile["email"] ?? "") ?>" placeholder="Add your email address" autocomplete="email" required>
                  </label>
                  <label class="profile-field">
                    <span>Phone number</span>
                    <input name="phone" type="tel" maxlength="25" value="<?= escape_html($customerProfile["phone_number"] ?? "") ?>" placeholder="Add your mobile number" autocomplete="tel">
                  </label>
                  <label class="profile-field">
                    <span>Address or service area</span>
                    <input name="address" type="text" maxlength="140" value="<?= escape_html($customerProfile["address"] ?? "") ?>" placeholder="Add your address or service area" autocomplete="street-address">
                  </label>
                </div>
                <div class="profile-actions">
                  <p>Your details are saved to your customer account.</p>
                  <button class="save-profile" type="submit">Save changes</button>
                </div>
              </form>
            </section>

            <section class="profile-card account-links-card" aria-labelledby="accountLinksTitle">
              <div class="profile-card-heading">
                <div>
                  <h2 id="accountLinksTitle">Your Auto Assist</h2>
                  <p>Quick access to your vehicle and service activity.</p>
                </div>
              </div>
              <nav class="profile-shortcuts" aria-label="Your Auto Assist links">
                <a class="profile-shortcut" href="Client_My Vehicle.php">
                  <span class="shortcut-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg>
                  </span>
                  <span><strong>My vehicles</strong><small>Review your saved vehicle details</small></span>
                  <span class="shortcut-arrow" aria-hidden="true">→</span>
                </a>
                <a class="profile-shortcut" href="Client_My Requests.php">
                  <span class="shortcut-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M7 3h10l4 4v14H3V3h4Z"></path><path d="M7 3v5h10V3M7 13h10M7 17h7"></path></svg>
                  </span>
                  <span><strong>My requests</strong><small>Check your repair request updates</small></span>
                  <span class="shortcut-arrow" aria-hidden="true">→</span>
                </a>
                <a class="profile-shortcut" href="Client_Schedule.php">
                  <span class="shortcut-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg>
                  </span>
                  <span><strong>My schedule</strong><small>View upcoming service appointments</small></span>
                  <span class="shortcut-arrow" aria-hidden="true">→</span>
                </a>
              </nav>
            </section>
          </div>
          <p class="profile-status" id="profileStatus" role="status" aria-live="polite"></p>
          <p class="profile-status" id="profileSearchEmpty" role="status" hidden>No profile information matches your search.</p>
        </section>
      </main>
    </div>
  </div>
  <script src="../../js/main.js/Client_Profile.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
