<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";

require_once __DIR__ . "/../../php/fastapi_services.php";


// Retrieve actual repair services from FastAPI
$fastApiServicesResult = getServicesFromFastAPI();

$fastApiServices = $fastApiServicesResult["success"]
    ? $fastApiServicesResult["data"]
    : [];

require_user_role("customer", "Client_Sign-In.php");
$currentUser = [
    "full_name" => $_SESSION["full_name"] ?? "",
    "phone_number" => $_SESSION["phone_number"] ?? ""
];
$bookingSubmissionToken = generate_idempotency_key();
// Get the customer's unread notification count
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
  <meta name="theme-color" content="#087f80">
  <meta name="description" content="Browse repair services and sample estimates from Del Carmen Poblacion Auto Assist.">
  <title>Customer Home | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_Home_Selection.css">
</head>
<body>

  <div class="app-shell">
    
 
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
    <a
       class="topbar-icon active" 
      href="Client_Home.php"
      aria-label="Home"
      title="Home"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M3.5 10.5 12 3.5l8.5 7"></path>
        <path d="M5.5 9v11.5h13V9"></path>
        <path d="M9 20.5v-8h6v8"></path>
      </svg>
    </a>
<!-- Dashboard with Notification Badge -->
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
      class="topbar-icon"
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


    <main>
      <section class="service-hero" aria-labelledby="welcomeTitle">
        <div class="hero-shade"></div>
        <div class="hero-copy">
          <p class="hero-kicker"><span></span> REPAIR SERVICES · DEL CARMEN, SIARGAO</p>
          <h1 id="welcomeTitle">Smooth rides<br><em>start here.</em></h1>
          <p>Choose a repair service to see what's included, select your vehicle, and review an estimated price before requesting an appointment.</p>
          <a href="#services" class="hero-cta">Explore repair services <span aria-hidden="true">↓</span></a>
        </div>
    
      </section>

      <section class="service-section" id="services" aria-labelledby="serviceTitle">
        <div class="section-heading">
          <div>
            <p class="section-kicker"> CHOOSE A REPAIR SERVICE</p>
            <h2 id="serviceTitle">What does your vehicle need?</h2>
            <p>Select a service to check what it may include and see an estimate for your vehicle.</p>
          </div>
          <label class="service-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="serviceSearch" type="search" placeholder="Find a service" aria-label="Search repair services">
          </label>
        </div>

        <div class="service-grid" id="serviceGrid" aria-live="polite"></div>
        <p class="empty-state" id="emptyServices" role="status">Loading repair services…</p>
        <p class="service-load-error" id="serviceLoadError" role="alert" hidden></p>
      </section>

 
    </main>

<footer class="site-footer">

  <!-- Left side: Logo and copyright -->
  <a class="footer-brand" href="Client_Home.php">
    <img
      src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"
      alt="Del Carmen Auto Assist Logo"
      class="footer-logo"
    >
    <span>
      Del Carmen Poblacion Auto Assist | © 2026 · Vehicle Repair &amp; Roadside Assistance
    </span>
  </a>

  <!-- Right side: Follow us -->
  <div class="footer-social">
    <span class="follow-label">Follow us</span>

    <!-- Facebook -->
    <a href="https://www.facebook.com/"
       class="social-icon"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Facebook">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M13.5 21v-8h2.8l.4-3.1h-3.2v-2c0-.9.3-1.5 1.6-1.5h1.7V3.6c-.8-.1-1.6-.2-2.4-.2-2.5 0-4.2 1.5-4.2 4.3v2.2H7.4V13h2.8v8z"/>
      </svg>
    </a>

    <!-- Instagram -->
    <a href="https://www.instagram.com/"
       class="social-icon instagram-icon"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Instagram">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="3" y="3" width="18" height="18" rx="5"/>
        <circle cx="12" cy="12" r="4.2"/>
        <circle class="instagram-dot" cx="17.5" cy="6.8" r="1"/>
      </svg>
    </a>

    <!-- YouTube -->
    <a href="https://www.youtube.com/"
       class="social-icon youtube-icon"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="YouTube">
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="1.5" y="4" width="21" height="16" rx="4.5"/>
        <path class="youtube-play" d="M10 8.2 16 12l-6 3.8z"/>
      </svg>
    </a>
  </div>

</footer>


  </div>

  <dialog class="service-dialog" id="serviceDialog" aria-labelledby="dialogServiceName">
    <div class="dialog-top"><span class="dialog-step" id="dialogStep">STEP 1 OF 2 · SERVICE DETAILS</span><button class="dialog-close" id="closeServiceDialog" type="button" aria-label="Close service details">×</button></div>
    <section id="serviceDetails">
      <div class="dialog-heading"><span class="dialog-service-icon" id="dialogServiceIcon" aria-hidden="true"></span><div><p class="section-kicker">DEL CARMEN POBLACION AUTO ASSIST</p><h2 id="dialogServiceName"></h2></div></div>
      <p class="dialog-description" id="dialogDescription"></p>
      <div class="detail-grid">
        <div><span>What it may include</span><p id="dialogIncludes"></p></div>
        <div><span>Typical repair time</span><p id="dialogDuration"></p></div>
      </div>
      <div class="vehicle-picker">
        <label for="vehicleType">STEP 2 · SELECT YOUR VEHICLE TYPE</label>
        <select id="vehicleType" required>
          <option value="">Choose vehicle type</option>
          <option value="bicycle">Bicycle (pedal-powered)</option>
          <option value="scooter">Scooter / automatic motorcycle</option>
          <option value="motorcycle">Motorcycle (standard / sport)</option>
          <option value="tricycle">Passenger tricycle</option>
          <option value="toktok">Toktok / motorized utility tricycle</option>
          <option value="bajaj">Bajaj / three-wheeler</option>
          <option value="suv">SUV / crossover</option>
          <option value="pickup">Pickup truck</option>
        </select>
        <label for="vehicleModel">Make and model <span>(if known)</span></label>
        <input id="vehicleModel" type="text" maxlength="100" placeholder="e.g. Honda TMX 125">
      </div>
      <div class="estimate-panel" id="estimatePanel" aria-live="polite">
        <span class="estimate-tag">SAMPLE ESTIMATED PRICE</span><strong id="dialogEstimate">Choose a vehicle to see a sample range</strong>
        <p id="dialogEstimateNote">An estimated price is calculated based on available service and vehicle information. Price may vary after inspection.</p>
      </div>
      <p class="price-warning">Not a confirmed quote. Parts, damage found, exact model and travel can change the final price. Ask the shop to confirm the total before approving repairs.</p>
      <div class="shop-link"><div><strong>Need shop details first?</strong><span>View the service location and available information.</span></div><a href="Client_Map.php">Shop information ↗</a></div>
      <div class="dialog-actions"><button class="secondary-button" id="cancelService" type="button">Back to services</button><button class="request-service-button" id="continueBooking" type="button" disabled>Continue to booking <span aria-hidden="true">→</span></button></div>
    </section>

    <form id="bookingForm" data-customer-id="<?= $customerId ?>" hidden>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="customer">
      <input type="hidden" name="submission_token" id="bookingSubmissionToken" value="<?= escape_html($bookingSubmissionToken) ?>">
      <input type="hidden" name="serviceName" id="bookingServiceName">
      <input type="hidden" name="vehicleType" id="bookingVehicleType">
      <input type="hidden" name="vehicleModel" id="bookingVehicleModel">
      <input type="hidden" name="latitude" id="bookingLatitude">
      <input type="hidden" name="longitude" id="bookingLongitude">
      <input type="hidden" name="location_landmark" id="bookingLandmark">
      <div class="booking-heading"><p class="section-kicker">BOOKING REQUEST</p><h2>Where and when should we help?</h2><p>Complete your details to prepare an appointment request.</p></div>
      <div class="booking-summary" id="bookingSummary"></div>
      <div class="booking-fields">
        <label for="customerName">Your name</label><input id="customerName" type="text" autocomplete="name" value="<?= escape_html($currentUser["full_name"]) ?>" readonly>
        <label for="customerPhone">Contact number</label><input id="customerPhone" name="customerPhone" type="tel" autocomplete="tel" maxlength="25" value="<?= escape_html($currentUser["phone_number"]) ?>" placeholder="e.g. 09XX XXX XXXX" required>
        <label for="appointmentDate">Preferred date</label><input id="appointmentDate" name="appointmentDate" type="date" required>
        <label for="appointmentTime">Preferred time</label><input id="appointmentTime" name="appointmentTime" type="time" required>
        <label for="customerLocation">Vehicle location / area</label><input id="customerLocation" name="customerLocation" type="text" maxlength="160" placeholder="Area or nearby landmark" required>
        <div class="shop-link">
          <div><strong>Choose an exact breakdown location</strong><span>Pin the location on the existing Service Locator Map.</span></div>
          <a href="Client_Map.php?booking=1" id="chooseBookingMapLocation">Choose on map ↗</a>
        </div>
        <p id="bookingMapLocationStatus" class="demo-notice" role="status" aria-live="polite">You can continue to use an address, or select exact coordinates on the Service Locator Map.</p>
        <label for="vehicleIssue">What is the issue?</label><textarea id="vehicleIssue" name="vehicleIssue" rows="3" maxlength="500" placeholder="Symptoms or any safety concerns" required></textarea>
      </div>
      <p class="demo-notice" id="bookingError" role="alert" hidden></p>
      <p class="demo-notice">Your request is saved for the shop to review. It is not confirmed until the shop approves it.</p>
      <div class="dialog-actions"><button class="secondary-button" id="backToDetails" type="button">Back to service details</button><button class="request-service-button" type="submit">send request <span aria-hidden="true">→</span></button></div>
    </form>

    <section id="bookingConfirmation" hidden aria-live="polite">
      <div class="confirmation-mark" aria-hidden="true">✓</div><p class="section-kicker">REQUEST SUBMITTED</p><h2>Your request is pending</h2>
      <p class="confirmation-message" id="confirmationMessage"></p>
      <p class="demo-notice">You can see status updates in My Requests. Your appointment is not confirmed until the shop approves it.</p>
      <div class="dialog-actions"><a class="secondary-button" href="Client_My Requests.php">My requests</a><button class="request-service-button" id="finishBooking" type="button">Back to services</button></div>
    </section>
  </dialog>

<script>
    window.fastApiServices = <?= json_encode(
        $fastApiServices,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    ) ?>;

    window.fastApiServicesStatus = <?= json_encode(
        $fastApiServicesResult["success"]
    ) ?>;

    window.fastApiServicesMessage = <?= json_encode(
        $fastApiServicesResult["message"]
    ) ?>;
</script>



  <script src="../../js/main.js/Client_Home_Selection.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
