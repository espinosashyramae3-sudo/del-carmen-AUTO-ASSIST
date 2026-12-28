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

$reviewQuery = mysqli_query(
    $conn,
    "SELECT rv.review_id, rv.request_id, rv.rating, rv.comments, rv.created_at,
            u.full_name,
            COALESCE(review_services.services, r.problem_description) AS service_name
     FROM reviews rv
     INNER JOIN users u ON u.user_id = rv.customer_id AND u.role = 'customer'
     INNER JOIN service_requests r ON r.request_id = rv.request_id
     LEFT JOIN (
         SELECT rs.request_id,
                GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
         FROM request_services rs
         INNER JOIN services s ON s.service_id = rs.service_id
         GROUP BY rs.request_id
     ) review_services ON review_services.request_id = rv.request_id
     ORDER BY rv.created_at DESC, rv.review_id DESC"
);
$reviewCount = mysqli_num_rows($reviewQuery);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Customer Reviews | Del Carmen Poblacion Auto Assist</title>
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
          <span class="brand-copy"><strong>Del Carmen</strong><small>Poblacion Auto Assist</small></span>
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
        <a class="side-link" href="Admin_Settings.php">Settings</a>
      </nav>
      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong><small>Shop Administrator</small>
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
            <span id="adminAlertBadge" class="notification-badge" style="<?= $adminUnreadCount === 0 ? 'display:none;' : 'display:inline-flex;' ?>"><?= $adminUnreadCount ?></span>
          </button>
          <a class="topbar-icon" href="Admin_About.php" aria-label="Information" title="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>
      </header>
      <section class="schedule-content" aria-labelledby="reviewsTitle">
        <div class="content-heading">
          <h1 id="reviewsTitle">Customer Reviews</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="reviewSearch" type="search" placeholder="Search reviews" aria-label="Search customer reviews">
          </label>
        </div>
        <div class="schedule-intro">
          <h2>Submitted Reviews</h2>
          <p>Reviews are linked to completed service requests.</p>
        </div>
        <section class="appointments-panel" aria-label="Customer reviews">
          <div class="appointment-list" id="reviewList">
            <?php while ($review = mysqli_fetch_assoc($reviewQuery)): ?>
              <?php $searchText = strtolower(implode(" ", [
                  $review["full_name"], $review["service_name"], $review["rating"],
                  $review["comments"], $review["request_id"]
              ])); ?>
              <article class="appointment-card" data-search="<?= escape_html($searchText) ?>">
                <h2><?= escape_html($review["full_name"]) ?> · Request #<?= (int) $review["request_id"] ?></h2>
                <p>Service: <?= escape_html($review["service_name"]) ?></p>
                <p>Rating: <?= (int) $review["rating"] ?>/5</p>
                <p>Review: <?= nl2br(escape_html($review["comments"] ?: "No written comment.")) ?></p>
                <p>Submitted: <?= escape_html(date("M j, Y g:i A", strtotime($review["created_at"]))) ?></p>
              </article>
            <?php endwhile; ?>
          </div>
          <p class="no-appointments" id="reviewEmptyState" <?= $reviewCount > 0 ? "hidden" : "" ?>>
            <?= $reviewCount > 0 ? "No reviews match your search." : "No customer reviews have been submitted yet." ?>
          </p>
        </section>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_Reviews.js"></script>
  <script src="../../js/main.js/Admin_Log%20Out.js"></script>
</body>
</html>
