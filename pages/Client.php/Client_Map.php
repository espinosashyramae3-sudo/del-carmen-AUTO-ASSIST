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


// Get available mechanics from the database
$availableMechanics = [];

$mechanicsQuery = mysqli_prepare(
    $conn,
    "SELECT
        mechanic_id,
        full_name,
        specialization,
        contact_number,
        years_experience
     FROM mechanics
     WHERE availability_status = 'Available'
       AND account_status = 'Active'
     ORDER BY full_name ASC"
);

if ($mechanicsQuery) {
    mysqli_stmt_execute($mechanicsQuery);

    $mechanicsResult = mysqli_stmt_get_result($mechanicsQuery);

    while ($mechanic = mysqli_fetch_assoc($mechanicsResult)) {
        $availableMechanics[] = $mechanic;
    }

    mysqli_stmt_close($mechanicsQuery);
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#1b7d7e">
  <meta name="description" content="Explore the Del Carmen Poblacion Auto Assist service area and common repair options.">
  <title>Service Locator Map | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Map.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
</head>
<body>
  <div class="map-app">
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
        <a class="top-icon" href="Client_Home.php" aria-label="Customer home" title="Customer home">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
        </a><button class="top-icon menu-toggle active"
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
        <a class="top-icon" href="Client_About.php" aria-label="About Auto Assist" title="About Auto Assist">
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
        <nav class="side-nav">
          <a class="nav-link" href="Client_Dashboard.php"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg><span>Dashboard</span></a>
          <a class="nav-link" href="Client_My Vehicle.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg><span>My Vehicle</span></a>
          <a class="nav-link is-active" href="Client_Map.php" aria-current="page"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"></path><path d="M9 3v15m6-12v15"></path></svg><span>Service Locator Map</span></a>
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
          <a class="account-copy" href="Client_Profile.php" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Platinum member</small></a>
        </div>
        <a class="logout-link" href="Client_Log Out.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg><span>Log Out</span></a>
      </aside>

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Service Locator Map</h1>
          <label class="map-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="mapSearch" type="search" placeholder="Search services" aria-label="Search services">
          </label>
        </div>

        <section class="map-content" aria-labelledby="activeShopTitle">
          <div class="map-heading">
            <div>
              <p class="eyebrow">SERVICE AREA</p>
              <h2 id="activeShopTitle">Del Carmen Poblacion Auto Assist</h2>
              <p>Choose the exact vehicle breakdown location on the map. Existing shop listings remain available for reference.</p>
            </div>
            <span class="availability"><span></span> Availability unconfirmed</span>
          </div>

          <div class="map-card">
            <div class="map-toolbar" aria-label="Map controls">
              <span class="map-caption"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg> Poblacion, Del Carmen, Siargao</span>
              <div class="zoom-controls">
                <button id="zoomIn" type="button" aria-label="Zoom in">+</button>
                <button id="zoomOut" type="button" aria-label="Zoom out">−</button>
                <button id="resetMap" type="button" aria-label="Reset map view">⌂</button>
                <button class="locate-control" id="locateMe" type="button" aria-label="Show my current location" title="Show my current location">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="7"></circle><circle cx="12" cy="12" r="2"></circle><path d="M12 2v3m0 14v3M2 12h3m14 0h3"></path></svg>
                </button>
              </div>
            </div>
            <div class="map-stage" id="mapStage" role="region" aria-label="Live interactive OpenStreetMap centered on Poblacion, Del Carmen, Siargao">
              <div class="map-canvas" id="mapLayer" data-customer-id="<?= $customerId ?>"></div>
              <p class="map-status" id="mapStatus" role="status" hidden></p>
              <p class="map-no-results" id="mapNoResults" hidden>No matching services found. Try a different search.</p>
              <div class="map-legend" aria-label="Map marker key">
                <span class="legend-item"><span class="legend-marker legend-marker--area"></span> Approx. service area</span>
                <span class="legend-item"><span class="legend-marker legend-marker--shop"></span> Repair shop</span>
                <span class="legend-item"><span class="legend-marker legend-marker--request"></span> My request</span>
                <span class="legend-item"><span class="legend-marker legend-marker--user"></span> SNSU sample / you are here</span>
              </div>
              <p class="map-disclaimer">OpenStreetMap data. Request pins show your saved service locations; yellow SNSU pin is approximate; “You are here” uses your shared GPS location. Teal pins include unverified sample shops.</p>
            </div>
          </div>
          <section class="breakdown-location" aria-labelledby="breakdownLocationTitle">
            <div>
              <p class="eyebrow">SERVICE REQUEST LOCATION</p>
              <h2 id="breakdownLocationTitle">Select Your Breakdown Location</h2>
              <p>Please confirm your exact vehicle breakdown location before submitting your service request.</p>
            </div>
            <div class="breakdown-location-controls">
              <button class="request-button" id="useCurrentLocation" type="button">Use My Current Location</button>
              <label for="breakdownAddress">Address</label>
              <input id="breakdownAddress" type="text" maxlength="160" placeholder="Barangay, street, or nearby area">
              <label for="breakdownLandmark">Landmark</label>
              <input id="breakdownLandmark" type="text" maxlength="255" placeholder="Nearby landmark (optional)">
              <p class="coordinate-readout">Latitude: <output id="selectedLatitude">Not selected</output> · Longitude: <output id="selectedLongitude">Not selected</output></p>
              <button class="secondary-button" id="confirmBreakdownLocation" type="button" disabled>Confirm Location</button>
              <p class="location-confirmation" id="locationConfirmation" role="status" aria-live="polite">Select a point on the map or use your current location.</p>
              <button class="request-button" id="sendLocationToBooking" type="button" hidden>Use this location in my booking</button>
            </div>
          </section>
        </section>

      </main>
    </div>
  </div>

  <dialog class="location-review-dialog" id="locationReviewDialog" aria-labelledby="locationReviewTitle">
    <div class="dialog-header">
      <div>
        <p class="eyebrow">LOCATION CONFIRMATION</p>
        <h2 id="locationReviewTitle">Review your breakdown location</h2></div>
      <button class="dialog-close" id="closeLocationReview" type="button" aria-label="Close location review">×</button>
    </div>
    <dl class="location-review-details">
      <div><dt>Address</dt><dd id="reviewLocationAddress"></dd></div>
      <div><dt>Landmark</dt><dd id="reviewLocationLandmark"></dd></div>
      <div><dt>Coordinates</dt><dd id="reviewLocationCoordinates"></dd></div>
    </dl>
    <p class="location-review-note">
    Your breakdown location has been successfully saved.
    The administrator has already received a notification about your confirmed location.
    You can now continue to submit your vehicle service request.
</p>    <div class="dialog-actions">
      <button class="secondary-button" id="editLocationReview" type="button">Edit location</button>
      <button class="request-button" id="continueToAssessment" type="button">Continue to service request</button>
    </div>
  </dialog>

  <dialog class="shop-dialog" id="shopDialog" aria-labelledby="shopDialogTitle">
    <div class="dialog-header">
      <div><p class="eyebrow">SERVICE LOCATION</p><h2 id="shopDialogTitle">Service provider</h2></div>
      <button class="dialog-close" id="closeShopDialog" type="button" aria-label="Close service information">×</button>
    </div>
    <div class="location-line">
      <span class="location-icon location-icon--shop" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg></span>
      <div><strong id="shopLocationStatus">Service location</strong><p id="shopLocationAddress">Poblacion, Del Carmen, Siargao, Surigao del Norte, Philippines</p></div>
    </div>
    <p class="shop-description" id="shopDescription"></p>
    
    <div class="dialog-section">
      <h3 id="shopServicesTitle">Services to ask about</h3>
      <ul class="service-list" id="shopServiceList"></ul>
    </div>


    <!-- AVAILABLE MECHANICS -->
<div class="dialog-section" id="shopStaffSection">

    <h3>Available Mechanics</h3>

    <p>
        These are the mechanics currently available to assist customers.
    </p>

    <ul class="service-list" id="shopStaffList">
        <li>Loading available mechanics...</li>
    </ul>

</div>




    <div class="dialog-section" id="shopPrices">
      <h3>Illustrative sample price ranges</h3>
      <div class="price-list">
        <div><span>Motorcycle / scooter oil change</span><strong>₱350–₱1,200</strong></div>
        <div><span>Toktok clutch inspection</span><strong>₱350–₱1,400</strong></div>
        <div><span>Tricycle brake / tire inspection</span><strong>₱300–₱1,400</strong></div>
        <div><span>Battery / starting check</span><strong>₱200–₱1,300</strong></div>
        <div><span>Car / SUV / pickup oil service</span><strong>₱1,200–₱3,800</strong></div>
      </div>
      <p class="price-caveat">These are planning examples, not confirmed shop prices or a quote. Final price may vary after inspection based on vehicle make/model, fault, parts, labor, service scope, and travel. Ask for the full price and get approval before repair work begins.</p>
    </div>
    <div class="dialog-section service-notes">
      <h3>Before arranging service</h3>
      <p>Share your vehicle type/model, symptoms, current location, and any safety concerns. Confirm service availability, exact meeting point, estimated cost, and any travel fee. Do not ride or drive a vehicle that feels unsafe.</p>
    </div>
    <div class="dialog-actions">
      <button class="secondary-button" id="closeShopDetails" type="button">Close</button>
      <button class="request-button" id="openAssessmentForm" type="button">Request an assessment <span aria-hidden="true">→</span></button>
    </div>
  </dialog>

  <dialog class="assessment-dialog" id="assessmentDialog" aria-labelledby="assessmentTitle">
    <div class="dialog-header">
      <div><p class="eyebrow">SERVICE REQUEST</p><h2 id="assessmentTitle">Request a repair assessment</h2></div>
      <button class="dialog-close" id="closeAssessmentDialog" type="button" aria-label="Close assessment form">×</button>
    </div>
    <form id="assessmentForm">
      <p class="assessment-intro">Choose a listed service location and describe the repair you need. The provider must confirm availability, location, price, and timing before any service is arranged.</p>
      <div class="assessment-fields">
        <label for="assessmentShop">Available service location</label>
        <select id="assessmentShop" name="shop" required></select>
        <label for="assessmentService">Repair service needed</label>
        <select id="assessmentService" name="service" required>
          <option value="">Choose a repair service</option>
          <option>Oil change</option>
          <option>Engine inspection</option>
          <option>Brake service</option>
          <option>Tire service</option>
          <option>Battery service</option>
          <option>Clutch inspection</option>
          <option>General maintenance</option>
          <option>Roadside assistance</option>
          <option>Other / not sure</option>
        </select>
        <label for="assessmentVehicle">Vehicle type</label>
        <select id="assessmentVehicle" name="vehicle" required>
          <option value="">Choose a vehicle type</option>
          <option>Bicycle</option>
          <option>Scooter / automatic motorcycle</option>
          <option>Motorcycle</option>
          <option>Passenger tricycle</option>
          <option>Toktok / utility tricycle</option>
          <option>Bajaj / three-wheeler</option>
          <option>Car</option>
          <option>SUV / crossover</option>
          <option>Pickup truck</option>
        </select>
        <label for="assessmentModel">Make and model <span>(if known)</span></label>
        <input id="assessmentModel" name="vehicleModel" type="text" maxlength="100" placeholder="e.g. Honda TMX 125">
        <label for="assessmentName">Your name</label>
        <input id="assessmentName" name="customerName" type="text" autocomplete="name" maxlength="150" value="<?= escape_html($_SESSION["full_name"] ?? "") ?>" readonly required>
        <label for="assessmentPhone">Contact number</label>
        <input id="assessmentPhone" name="phone" type="tel" autocomplete="tel" maxlength="25" value="<?= escape_html($_SESSION["phone_number"] ?? "") ?>" placeholder="e.g. 09XX XXX XXXX" required>
        <label for="assessmentLocation">Vehicle location or nearby landmark</label>
        <input id="assessmentLocation" name="location" type="text" maxlength="160" placeholder="Barangay, street, or nearby area" required>
        <label for="assessmentLandmark">Nearby landmark <span>(optional)</span></label>
        <input id="assessmentLandmark" name="location_landmark" type="text" maxlength="255" placeholder="Nearby landmark">
        <label for="assessmentIssue">Describe the issue</label>
        <textarea id="assessmentIssue" name="issue" rows="4" maxlength="600" placeholder="Symptoms, when they started, and any safety concerns" required></textarea>
      </div>
      <input type="hidden" name="latitude" id="assessmentLatitude">
      <input type="hidden" name="longitude" id="assessmentLongitude">
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="session_context" value="customer">
      <input type="hidden" name="submission_token" value="<?= escape_html(generate_idempotency_key()) ?>">
      <p class="assessment-notice">The shop must confirm availability, timing, and any final price after your request is submitted.</p>
      <div class="dialog-actions">
        <button class="secondary-button" id="cancelAssessment" type="button">Cancel</button>
        <button class="request-button" type="submit">Review request <span aria-hidden="true">→</span></button>
      </div>
    </form>
    <section id="assessmentPreview" hidden aria-live="polite">
      <p class="assessment-intro">Check these details before contacting the service provider:</p>
      <dl class="assessment-summary" id="assessmentSummary"></dl>
      <p class="assessment-notice" id="assessmentSubmitMessage">Review the details, then submit to save your request for the shop.</p>
      <div class="dialog-actions">
        <button class="secondary-button" id="editAssessment" type="button">Edit details</button>
        <button class="request-button" id="finishAssessment" type="button">Submit service request</button>
      </div>
    </section>
  </dialog>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
window.availableMechanics = <?= json_encode(
    $availableMechanics,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;
</script>

  <script src="../../js/main.js/Client_Map.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
