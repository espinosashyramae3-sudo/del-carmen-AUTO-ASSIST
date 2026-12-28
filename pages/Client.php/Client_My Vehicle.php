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
  <meta name="description" content="View your vehicle repair overview, requests, schedule and recent activity.">
  <title>Customer Dashboard | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Client_My Vehicle.css">
   <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
</head>
<body>
  <div class="dashboard-app">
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


      <a class="brand" href="Client_Home.php" aria-label="Del Carmen Poblacion Auto Assist customer home">
        
       
      </a>







      
      <nav class="top-actions" aria-label="Quick links">
        <a class="top-icon" href="Client_Home.php" title="Customer home" aria-label="Customer home">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7"></path><path d="M5 9v12h14V9M9 21v-7h6v7"></path></svg>
        </a>
        
        <button class="top-icon menu-toggle active"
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
        <div class="sidebar-heading">
          <span>Del Carmen Poblacion</span>
          <strong>Auto Assist</strong>
        </div>

        <nav class="side-nav">
          <a class="nav-link dashboard-nav-link" href="Client_Dashboard.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>
            <span>Dashboard</span>
          </a>

          <a class="nav-link is-active" href="Client_My Vehicle.php" aria-current="page">   <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg>
            <span>My Vehicle</span>
          </a>
          <a class="nav-link" href="Client_Map.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"></path><path d="M9 3v15m6-12v15"></path></svg>
            <span>Service Locator Map</span>
          </a>
          <a class="nav-link" href="Client_My Requests.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h10l4 4v14H3V3h4Z"></path><path d="M7 3v5h10V3M7 13h10M7 17h7"></path></svg>
            <span>My Requests</span>
          </a>
          <a class="nav-link" href="Client_Schedule.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18m-13 4h3m-3 3h7"></path></svg>
            <span>Schedule</span>
          </a>
                    <a class="nav-link" href="Client_Payments.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="M3 10h18M7 15h4"></path></svg>
            <span>Payments</span>
          </a>
          <a class="nav-link" href="Client_Notifications.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"></path></svg>
            <span>Notifications</span>
          </a>
          <a class="nav-link" href="Client_Settings.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"></circle><path d="m19.4 15 .1.1a1.7 1.7 0 0 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 0 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 0 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 0 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 0 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 0 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 0 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 0 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z"></path></svg>
            <span>Settings</span>
          </a>
        </nav>

        <div class="sidebar-account">
          <span class="avatar" aria-hidden="true">
            <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M8 42c1-9 7-14 16-14s15 5 16 14"></path></svg>
          </span>
          <a class="account-copy" href="Client_Profile.php" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Platinum member</small></a>
        </div>
        <a class="logout-link" href="Client_Log Out.php">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg>
          <span>Log Out</span>
        </a>
      </aside>

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Customer Dashboard</h1>
          <label class="vehicle-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="vehicleSearch" type="search" placeholder="Search my vehicles" aria-label="Search my vehicles">
            <button id="clearSearch" type="button" aria-label="Clear vehicle search" hidden>×</button>
          </label>
        </div>

        <section class="vehicle-content" aria-labelledby="vehicleTitle">
          <div class="page-intro">
            <div><p class="eyebrow">YOUR GARAGE</p><h2 id="vehicleTitle">My vehicles</h2><p>Review your vehicle details and the latest reported service concern.</p></div>
            <div class="vehicle-page-actions">
              <button class="add-vehicle-link" id="openAddVehicle" type="button">Add a vehicle <span aria-hidden="true">+</span></button>
              <a class="request-vehicle-link" href="Client_Home.php#services">Request a service <span aria-hidden="true">→</span></a>
            </div>
          </div>
          <p class="vehicle-feedback" id="vehicleFeedback" role="status" aria-live="polite"></p>

          <div class="vehicle-list" id="vehicleList">
            <article class="vehicle-card" data-vehicle-type="Scooter / automatic motorcycle" data-vehicle="honda click 125i kkg-1234 scooter front brake">
         
<div class="vehicle-art scooter-art">
  <img
    src="../../assets/images/banner.img/Honda%20Click%20125i.png"
    alt="Honda Click 125i scooter"
    class="vehicle-photo"
  >
</div>

              <div class="vehicle-information">
                <span class="vehicle-status"><span></span> Example vehicle</span>
                <h3>Honda Click 125i</h3>
                <p class="plate">Plate number: KKG-1234</p>
                <div class="vehicle-details"><div><span>Latest reported issue</span><p>Front brake not responding properly; needs a check.</p></div><div class="last-service"><span>Last service</span><p>12 October 2026</p></div></div>
              </div>
              <button class="details-button" type="button" data-vehicle-details>View details</button>
            </article>

            <article class="vehicle-card" data-vehicle-type="Motorcycle" data-vehicle="suzuki raider 150 kbr-9012 motorcycle oil chain maintenance">
           
<div class="vehicle-art raider-art">
  <img
    src="../../assets/images/banner.img/Suzuki%20Raider%20150.png"
    alt="Suzuki Raider 150 motorcycle"
    class="vehicle-photo"
  >
</div>

              <div class="vehicle-information">
                <span class="vehicle-status"><span></span> Example vehicle</span>
                <h3>Suzuki Raider 150</h3>
                <p class="plate">Plate number: KBR-9012</p>
                <div class="vehicle-details"><div><span>Latest reported issue</span><p>Oil change and chain adjustment; routine maintenance.</p></div><div class="last-service"><span>Last service</span><p>12 September 2025</p></div></div>
              </div>
              <button class="details-button" type="button" data-vehicle-details>View details</button>
            </article>

            <article class="vehicle-card" data-vehicle-type="Motorcycle" data-vehicle="kawasaki barako ii aec-3456 motorcycle starting carburetor">
            
<div class="vehicle-art barako-art">
  <img
    src="../../assets/images/banner.img/Kawasaki%20Barako%20II.png"
    alt="Kawasaki Barako II motorcycle"
    class="vehicle-photo"
  >
</div>

              <div class="vehicle-information">
                <span class="vehicle-status"><span></span> Example vehicle</span>
                <h3>Kawasaki Barako II</h3>
                <p class="plate">Plate number: AEC-3456</p>
                <div class="vehicle-details"><div><span>Latest reported issue</span><p>Hard to start in the morning; carburetor service may be needed.</p></div><div class="last-service"><span>Last service</span><p>12 January 2025</p></div></div>
              </div>
              <button class="details-button" type="button" data-vehicle-details>View details</button>
            </article>
          </div>
          <p class="empty-state" id="emptyVehicles" hidden>No vehicles match your search.</p>
        </section>







      </main>
    </div>
  </div>
  <dialog class="vehicle-dialog" id="vehicleDialog" aria-labelledby="dialogVehicleName">
    <div class="dialog-head">
      <div><p class="eyebrow">VEHICLE DETAILS</p><h2 id="dialogVehicleName"></h2></div>
      <button class="dialog-close" id="closeVehicleDialog" type="button" aria-label="Close vehicle details">×</button>
    </div>
    <div class="dialog-content">
      <div class="dialog-meta"><span>Vehicle type</span><strong id="dialogVehicleType"></strong></div>
      <div class="dialog-meta"><span>Make and model</span><strong id="dialogVehicleModel"></strong></div>
      <div class="dialog-meta"><span>Plate number</span><strong id="dialogPlate"></strong></div>
      <div class="dialog-meta"><span>Color</span><strong id="dialogVehicleColor"></strong></div>
      <div class="dialog-meta"><span>Latest reported issue</span><strong id="dialogIssue"></strong></div>
      <div class="dialog-meta"><span>Last service</span><strong id="dialogServiceDate"></strong></div>
    </div>
    <div class="dialog-actions">
      <button class="secondary-button" id="closeDetailsButton" type="button">Close</button>
    </div>
  </dialog>

  <dialog class="vehicle-dialog add-vehicle-dialog" id="addVehicleDialog" aria-labelledby="addVehicleTitle">
    <div class="dialog-head">
      <div><p class="eyebrow">YOUR GARAGE</p><h2 id="addVehicleTitle">Add a vehicle</h2></div>
      <button class="dialog-close" id="closeAddVehicle" type="button" aria-label="Close add vehicle form">×</button>
    </div>
    <form id="addVehicleForm">
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <label for="newVehicleType">Vehicle type</label>
      <select id="newVehicleType" name="vehicle_type" required>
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
      <label for="newVehicleBrand">Make <span>(optional)</span></label>
      <input id="newVehicleBrand" name="vehicle_brand" maxlength="100" autocomplete="organization">
      <label for="newVehicleModel">Model</label>
      <input id="newVehicleModel" name="vehicle_model" maxlength="100" required>
      <label for="newVehicleColor">Color <span>(optional)</span></label>
      <input id="newVehicleColor" name="vehicle_color" maxlength="50">
      <label for="newVehiclePlate">Plate number <span>(optional)</span></label>
      <input id="newVehiclePlate" name="plate_number" maxlength="30">
      <p class="vehicle-feedback" id="addVehicleFeedback" role="status" aria-live="polite"></p>
      <div class="dialog-actions">
        <button class="secondary-button" id="cancelAddVehicle" type="button">Cancel</button>
        <button class="primary-button" type="submit">Save vehicle</button>
      </div>
    </form>
  </dialog>

  <script src="../../js/main.js/Client_My Vehicle.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
