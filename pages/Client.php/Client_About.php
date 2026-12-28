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
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <meta name="description" content="Learn how Del Carmen Poblacion Auto Assist helps customers request repair and roadside assistance.">
  <title>About | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_About.css">
</head>
<body>

  <div class="dashboard-layout">
      
    <main class="main-area"> 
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

  <!-- RIGHT: Navigation Icons -->
  <nav class="topbar-actions" aria-label="Main navigation">

    <!-- Home -->
<a href="Client_Home.php" class="top-icon home-icon" aria-label="Home">
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path d="M3 10.5 12 3l9 7.5"></path>
    <path d="M5.5 9.5V21h13V9.5"></path>
    <path d="M9 21v-7h6v7"></path>
  </svg>
</a>

<a
  class="topbar-icon dashboard-notification-icon"
  href="Client_Dashboard.php"
  aria-label="Dashboard"
  title="Dashboard"
>
  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path d="M3 6h18"></path>
    <path d="M3 12h18"></path>
    <path d="M3 18h18"></path>
  </svg>

  <?php if ($customerUnreadCount > 0): ?>
    <span class="dashboard-notification-badge">
      <?= $customerUnreadCount ?>
    </span>
  <?php endif; ?>

</a>

    <!-- About -->
    <a
      class="topbar-icon active"
      href="Client_About.php"
      aria-label="About"
      title="About"
      aria-current="page"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9"></circle>
        <path d="M12 11v5"></path>
        <path d="M12 8h.01"></path>
      </svg>
    </a>

  </nav>
</header>

      <section class="about-page" aria-labelledby="aboutTitle">
        <div class="about-heading">
          <div>
            <p class="eyebrow">ABOUT THE SERVICE</p>
            <h1 id="aboutTitle">Del Carmen Poblacion Auto Assist</h1>
          </div>
          <a class="about-home-link" href="Client_Home.php">View service catalog <span aria-hidden="true">→</span></a>
        </div>

        <div class="about-scroll">
          <section class="about-hero" aria-labelledby="aboutHeroTitle">
            <div class="hero-copy">
              <span class="hero-kicker"><span aria-hidden="true">●</span> Vehicle repair and roadside assistance</span>
              <h2 id="aboutHeroTitle">Helpful repair support, with clear information at every step.</h2>
              <p>Del Carmen Poblacion Auto Assist helps motorcycle, tricycle, Toktok and other vehicle owners describe a problem and find out what assistance may be available in Del Carmen Poblacion.</p>
              <p>Customers can share their vehicle details, location and symptoms so the service team can review the request and explain the next steps.</p>
              <div class="hero-actions">
                <a href="Client_My Requests.php" class="primary-action">Review customer requests</a>
                <a href="Client_Schedule.php" class="secondary-action">Open schedule</a>
              </div>
            </div>
            <div class="hero-mark" aria-hidden="true">
              <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="">
              <span>LOCAL VEHICLE<br>ASSISTANCE</span>
            </div>
          </section>

          <section class="about-section" aria-labelledby="servicesTitle">
            <div class="section-heading">
              <div>
                <p class="eyebrow">HOW WE CAN HELP</p>
                <h2 id="servicesTitle">Common repair and roadside services</h2>
              </div>
              <p>Service options depend on the vehicle, repair needs, mechanic availability and location.</p>
            </div>
            <div class="service-cards">
              <article class="info-card">
                <span class="info-icon battery" aria-hidden="true">ϟ</span>
                <h3>Battery &amp; starting</h3>
                <p>Jump-starts, battery checks and help with common starting issues.</p>
              </article>
              <article class="info-card">
                <span class="info-icon wrench" aria-hidden="true">⚙</span>
                <h3>Engine &amp; mechanical</h3>
                <p>Initial checks for engine symptoms and common mechanical concerns.</p>
              </article>
              <article class="info-card">
                <span class="info-icon wheel" aria-hidden="true">◎</span>
                <h3>Tires &amp; brakes</h3>
                <p>Support for flat tires and common brake or wheel-related problems.</p>
              </article>
              <article class="info-card">
                <span class="info-icon fluids" aria-hidden="true">◉</span>
                <h3>Oil &amp; fluids</h3>
                <p>Oil, filter and selected fluid maintenance based on vehicle requirements.</p>
              </article>
              <article class="info-card">
                <span class="info-icon electrical" aria-hidden="true">⌁</span>
                <h3>Electrical checks</h3>
                <p>Assessment of common electrical symptoms and wiring concerns.</p>
              </article>
              <article class="info-card">
                <span class="info-icon roadside" aria-hidden="true">↗</span>
                <h3>Roadside assistance</h3>
                <p>Help for vehicles that cannot safely continue, subject to availability.</p>
              </article>
            </div>
          </section>

          <section class="about-section process-section" aria-labelledby="processTitle">
            <div class="section-heading">
              <div>
                <p class="eyebrow">THE REQUEST PROCESS</p>
                <h2 id="processTitle">From a problem to a clear next step</h2>
              </div>
            </div>
            <ol class="process-steps">
              <li><span>01</span><div><h3>Describe the vehicle and issue</h3><p>Include the vehicle type/model, symptoms, and anything that may help the mechanic prepare.</p></div></li>
              <li><span>02</span><div><h3>Share where help is needed</h3><p>Give a useful location in or near Poblacion. Coverage and travel depend on availability.</p></div></li>
              <li><span>03</span><div><h3>Review availability and the quote</h3><p>Wait for the service team to confirm. Ask about scope, parts, travel costs and price before approving repair work.</p></div></li>
            </ol>
          </section>

          <section class="about-bottom-grid">
            <article class="coverage-card" aria-labelledby="coverageTitle">
              <p class="eyebrow">SERVICE AREA</p>
              <h2 id="coverageTitle">Focused on Del Carmen Poblacion</h2>
              <p>Requests may be considered around Town Plaza, Public Market, Del Carmen Pier and other Poblacion areas. This is not a guarantee of service coverage; confirm the exact location with the team.</p>
              <div class="coverage-chips"><span>Town Plaza</span><span>Public Market</span><span>Del Carmen Pier</span><span>Nearby Poblacion</span></div>
            </article>
            <article class="notice-card" aria-labelledby="knowTitle">
              <p class="eyebrow">GOOD TO KNOW</p>
              <h2 id="knowTitle">Before any repair begins</h2>
              <ul>
                <li>Service cards are guides; a mechanic must check the vehicle to confirm the problem.</li>
                <li>Ask for a clear quote, including parts and any travel fee. Approve work before it starts.</li>
                <li>Availability and arrival time must be confirmed by the service team.</li>
                <li>For immediate danger or a medical emergency, contact local emergency services first.</li>
              </ul>
            </article>
          </section>

          <section class="admin-tools" aria-label="Admin tools">
            <div>
              <p class="eyebrow">FOR THE ADMIN TEAM</p>
              <h2>Keep service information accurate and requests up to date.</h2>
              <p>Use the admin pages to review incoming requests, organize the schedule, update service descriptions and manage notifications.</p>
            </div>
            <div class="admin-tool-links">
              <a href="Client_Dashboard.php">Dashboard</a>
              <a href="Client_Settings.php">Settings</a>
              <a href="Client_Profile.php">My profile</a>
            </div>
          </section>

          <p class="about-footer-note">Del Carmen Poblacion Auto Assist · Vehicle repair and roadside assistance · Service subject to confirmation and availability.</p>
        </div>
      </section>
    </main>
  </div>
  <script src="../../js/main.js/Admin_About.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>