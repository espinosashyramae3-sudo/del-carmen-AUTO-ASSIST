


<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("customer", "Client_Sign-In.php");

$customerId = (int) $_SESSION["user_id"];
$requestQuery = mysqli_prepare(
    $conn,
    "SELECT r.request_id, r.vehicle_type, r.vehicle_brand, r.vehicle_model, r.vehicle_color,
            r.service_location, r.location_landmark, r.latitude, r.longitude,
            r.problem_description, r.preferred_schedule,
            r.request_status, r.estimated_min, r.estimated_max, r.final_amount,
            (SELECT h.remarks
             FROM request_status_history h
             INNER JOIN users admin_user ON admin_user.user_id = h.updated_by AND admin_user.role = 'admin'
             WHERE h.request_id = r.request_id
             ORDER BY h.changed_at DESC, h.history_id DESC
             LIMIT 1) AS latest_admin_update,
            r.created_at, request_services.services, request_services.service_total,
            p.payment_id, p.payment_status, p.final_amount_confirmed, p.amount,
            rv.review_id, rv.rating AS review_rating, rv.comments AS review_comments
     FROM service_requests r
     LEFT JOIN (
         SELECT rs.request_id,
                GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services,
                SUM(rs.service_price * rs.quantity) AS service_total
         FROM request_services rs
         INNER JOIN services s ON s.service_id = rs.service_id
         GROUP BY rs.request_id
     ) request_services ON request_services.request_id = r.request_id
     LEFT JOIN payments p ON p.request_id = r.request_id
     LEFT JOIN reviews rv ON rv.request_id = r.request_id AND rv.customer_id = r.customer_id
     WHERE r.customer_id = ?
     ORDER BY r.created_at DESC"
);
mysqli_stmt_bind_param($requestQuery, "i", $customerId);
mysqli_stmt_execute($requestQuery);
$requests = mysqli_stmt_get_result($requestQuery);
$requestCount = mysqli_num_rows($requests);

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
  <meta name="description" content="Review your repair requests and status updates for Del Carmen Poblacion Auto Assist.">
  <title>Repair Requests | Del Carmen Poblacion Auto Assist</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="../../css/style.css/Client_My_Requests.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Dashboard.css">
  <link rel="stylesheet" href="../../css/style.css/Client_Logout.css">
  

</head>

<body>
  <div class="vehicle-app">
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
        </a><button class="top-icon menu-toggle active"
        id="menuToggle"
        type="button"
        aria-label="Open dashboard menu"
        aria-expanded="false"
        aria-controls="sidebar">

    <svg viewBox="0 0 24 24" aria-hidden="true">
        <path d="M4 6h16M4 12h16M4 18h16"></path>
    </svg>

        <span class="menu-notification-badge" id="customerAlertBadge" <?= $customerUnreadCount <= 0 ? "hidden" : "" ?>>
            <?= $customerUnreadCount > 99 ? "99+" : $customerUnreadCount ?>
        </span>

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
          <a class="nav-link" href="Client_Dashboard.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="8" height="8" rx="1"></rect><rect x="13" y="3" width="8" height="5" rx="1"></rect><rect x="13" y="10" width="8" height="11" rx="1"></rect><rect x="3" y="13" width="8" height="8" rx="1"></rect></svg>
            <span>Dashboard</span>
          </a>

         <a class="nav-link" href="Client_My Vehicle.php" aria-current="page">   <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 11 2-5h10l2 5 2 2v5h-2"></path><path d="M5 18H3v-5l2-2m0 0h14M7 18h10"></path><circle cx="7" cy="16" r="2"></circle><circle cx="17" cy="16" r="2"></circle></svg>
            <span>My Vehicle</span>
          </a>
          <a class="nav-link" href="Client_Map.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"></path><path d="M9 3v15m6-12v15"></path></svg>
            <span>Service Locator Map</span>
          </a>
           <a class="nav-link is-active"href="Client_My Requests.php">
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
          <a class="account-copy" href="Client_Profile.php" aria-label="View your profile"><strong><?= escape_html($_SESSION["full_name"] ?? "Customer") ?></strong><small>Customer</small></a>
        </div>
<a class="logout-link" href="../../php/logout.php" id="logoutTrigger" role="button">
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 5 12l5-5m-5 5h13"></path><path d="M13 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"></path></svg>
  <span>Log Out</span>
</a>
      </aside>

      <main class="main-content">
        <div class="main-toolbar">
          <h1>Customer Dashboard</h1>
          <label class="request-search">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="requestSearch" type="search" placeholder="Search repair requests" aria-label="Search repair requests">
            <button id="clearSearch" type="button" aria-label="Clear request search" hidden>×</button>
          </label>
        </div>

        <section class="requests-content" aria-labelledby="requestsTitle">
          <div class="requests-heading"><div><p class="eyebrow">SERVICE RECORDS</p><h2 id="requestsTitle">Repair Requests</h2></div><span class="request-count" id="requestCount"><?= $requestCount ?> <?= $requestCount === 1 ? "request" : "requests" ?></span></div>
          <p class="sample-disclosure">Your saved service requests and their latest shop status.</p>
        <div class="requests-table-frame" role="region" aria-label="Repair request records" tabindex="0" style="height: 5560px !important; max-height: 360px !important; overflow-y: scroll !important; overflow-x: auto !important; display: block !important;">    <table class="requests-table">
              <thead><tr><th scope="col">Request / vehicle</th><th scope="col">Vehicle service</th><th scope="col">Requested</th><th scope="col">Status</th><th scope="col">Estimate (₱)</th><th scope="col">Issue / admin update</th><th scope="col">Payment / actions</th></tr></thead>
              <tbody id="requestRows">
                <?php while ($request = mysqli_fetch_assoc($requests)): ?>
                  <?php
                    $status = $request["request_status"];
                    $statusLabels = [
                      "accepted" => "Accepted",
                      "confirmed" => "Confirmed",
                      "processing" => "Repair Started",
                      "ongoing" => "In Progress",
                      "completed" => "Completed",
                      "canceled" => "Cancelled"
                    ];
                    $statusLabel = $statusLabels[$status] ?? ucfirst($status);
                    $statusClass = in_array($status, ["processing", "ongoing", "accepted", "confirmed"], true)
                        ? "progress"
                        : $status;
                    $requestedAt = $request["preferred_schedule"] ?: $request["created_at"];
                    $estimate = $request["final_amount"] ?? $request["estimated_min"] ?? $request["service_total"];
                    $serviceLabel = $request["services"] ?: $request["problem_description"];
                  ?>
                  <tr data-request-id="<?= (int) $request["request_id"] ?>"
                      data-status="<?= escape_html($status) ?>"
                      data-location="<?= escape_html($request["service_location"] ?? "") ?>"
                      data-landmark="<?= escape_html($request["location_landmark"] ?? "") ?>"
                      data-latitude="<?= escape_html($request["latitude"] ?? "") ?>"
                      data-longitude="<?= escape_html($request["longitude"] ?? "") ?>">
                    <td>#<?= (int) $request["request_id"] ?><br><?= escape_html(trim(implode(" ", array_filter([
                      $request["vehicle_type"], $request["vehicle_brand"], $request["vehicle_model"], $request["vehicle_color"]
                    ])))) ?></td>
                    <td><?= escape_html($serviceLabel) ?></td>
                    <td><?= escape_html(date("M j, Y", strtotime($requestedAt))) ?></td>
                    <td>
                      <span class="status <?= escape_html($statusClass) ?>"><?= escape_html($statusLabel) ?></span>
                      <?php if ($status === "canceled"): ?>
                        <span class="request-progress-canceled">Canceled</span>
                      <?php else: ?>
                        <ol class="request-progress" aria-label="Request progress">
                          <?php foreach (["pending", "accepted", "confirmed", "processing", "ongoing", "completed"] as $progressStatus): ?>
                            <?php
                              $progressIndex = array_search($status, ["pending", "accepted", "confirmed", "processing", "ongoing", "completed"], true);
                              $stepIndex = array_search($progressStatus, ["pending", "accepted", "confirmed", "processing", "ongoing", "completed"], true);
                              $stepClass = $stepIndex === $progressIndex ? "current" : ($stepIndex < $progressIndex ? "done" : "");
                            ?>
                            <li class="<?= escape_html($stepClass) ?>"><?= escape_html(ucfirst($progressStatus)) ?></li>
                          <?php endforeach; ?>
                        </ol>
                      <?php endif; ?>
                    </td>
                    <td class="total"><?= $estimate === null ? "—" : escape_html(number_format((float) $estimate, 2)) ?></td>
                    <td>
                      <strong><?= escape_html($request["service_location"] ?: "Address not provided") ?></strong>
                      <?php if (!empty($request["location_landmark"])): ?><br><span>Landmark: <?= escape_html($request["location_landmark"]) ?></span><?php endif; ?>
                      <br><?= escape_html($request["problem_description"]) ?>
                      <?php if (!empty($request["latest_admin_update"])): ?><br><small>Admin: <?= escape_html($request["latest_admin_update"]) ?></small><?php endif; ?>
                    </td>
                    <td>
                      <?php if ($status === "completed"
                        && (int)($request["final_amount_confirmed"] ?? 0) === 1
                        && in_array($request["payment_status"] ?? "Unpaid", ["Unpaid", "Rejected"], true)): ?>
                        <a class="pay-now-button" href="Client_Payments.php?request_id=<?= (int)$request["request_id"] ?>&checkout=1">Pay Now</a>
                      <?php elseif ($status === "completed"): ?>
                        <span><?= escape_html($request["payment_status"] ?? "Payment available") ?></span>
                      <?php else: ?>
                        <span>—</span>
                      <?php endif; ?>
                      <div class="request-row-actions">
                        <button type="button" data-view-request-location>View My Service Location</button>
                        <button type="button" data-view-request-status>View Request Status</button>
                        <button type="button" data-message-admin>Message Admin</button>
                        <?php if ($status === "completed" && !empty($request["review_id"])): ?>
                          <span><?= (int) $request["review_rating"] ?>/5 stars · Review submitted</span>
                        <?php elseif ($status === "completed"): ?>
                          <button type="button" data-write-review>Write a Review</button>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <dialog class="customer-request-dialog" id="myLocationDialog" aria-labelledby="myLocationTitle">
            <div class="customer-request-dialog-heading">
              <h2 id="myLocationTitle">My Service Location</h2>
              <button type="button" data-close-request-dialog aria-label="Close location">×</button>
            </div>
            <p id="myLocationAddress"></p>
            <p id="myLocationCoordinates"></p>
            <div id="myRequestMap" aria-label="Map showing the saved service location"></div>
            <form id="locationCorrectionForm">
              <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
              <input type="hidden" name="session_context" value="customer">
              <input type="hidden" name="request_id" id="locationRequestId">
              <input type="hidden" name="latitude" id="correctedLatitude">
              <input type="hidden" name="longitude" id="correctedLongitude">
              <label for="correctedAddress">Address</label>
              <input id="correctedAddress" name="service_location" maxlength="160" required>
              <label for="correctedLandmark">Landmark</label>
              <input id="correctedLandmark" name="location_landmark" maxlength="255">
              <button type="submit">Save Location Correction</button>
              <p id="locationCorrectionMessage" role="status" aria-live="polite"></p>
            </form>
            <p id="locationCorrectionRestriction" hidden>Location changes are available while a request is pending. Please message the admin to request a change.</p>
            <a id="myLocationDirections" target="_blank" rel="noopener noreferrer">Open Directions</a>
          </dialog>
          <dialog class="customer-request-dialog" id="myConversationDialog" aria-labelledby="myConversationTitle">
            <div class="customer-request-dialog-heading">
              <h2 id="myConversationTitle">Message Admin</h2>
              <button type="button" data-close-conversation aria-label="Close messages">×</button>
            </div>
            <p id="myConversationStatus" role="status" aria-live="polite"></p>
            <div id="myConversationMessages" role="log" aria-live="polite"></div>
            <form id="myConversationForm">
              <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
              <input type="hidden" name="session_context" value="customer">
              <input type="hidden" name="client_message_id" value="<?= escape_html(generate_idempotency_key()) ?>">
              <input type="hidden" name="request_id" id="myConversationRequestId">
              <label for="myConversationInput">Message about this request</label>
              <textarea id="myConversationInput" name="message" maxlength="4000" required></textarea>
              <button type="submit">Send Message</button>
            </form>
          </dialog>

          


<!-- REQUEST STATUS MODAL -->
<dialog class="customer-request-dialog" id="requestStatusDialog"
        aria-labelledby="requestStatusTitle">

    <div class="customer-request-dialog-heading">
        <h2 id="requestStatusTitle">Request Status</h2>

        <button type="button" id="closeRequestStatus"
                aria-label="Close request status">×</button>
    </div>

    <div class="request-status-content">

        <p id="statusModalRequestNumber">Request #86</p>

        <span id="statusModalBadge" class="request-status-badge">
            Pending
        </span>

        <h3 id="statusModalHeading">
            Your request is currently pending.
        </h3>

        <p id="statusModalDescription">
            Your service request is waiting for the administrator to review and respond.
        </p>

    </div>

    <div class="request-status-footer">
        <button type="button" id="closeRequestStatusFooter">
            Close
        </button>
    </div>

</dialog>

          

          <dialog class="customer-request-dialog" id="serviceReviewDialog" aria-labelledby="serviceReviewTitle">
            <div class="customer-request-dialog-heading">
              <h2 id="serviceReviewTitle">Review completed service</h2>
              <button type="button" data-close-review aria-label="Close review">×</button>
            </div>
            <p id="serviceReviewStatus" role="status" aria-live="polite"></p>
            <form id="serviceReviewForm">
              <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
              <input type="hidden" name="session_context" value="customer">
              <input type="hidden" name="request_id" id="reviewRequestId">
           
   <div class="review-rating-section">
    <label class="review-rating-label">Rating</label>

    <div class="star-rating" role="group" aria-label="Choose your rating">

        <input type="radio" id="star5" name="rating" value="5" required>
        <label for="star5" title="5 stars">★</label>

        <input type="radio" id="star4" name="rating" value="4">
        <label for="star4" title="4 stars">★</label>

        <input type="radio" id="star3" name="rating" value="3">
        <label for="star3" title="3 stars">★</label>

        <input type="radio" id="star2" name="rating" value="2">
        <label for="star2" title="2 stars">★</label>

        <input type="radio" id="star1" name="rating" value="1">
        <label for="star1" title="1 star">★</label>

    </div>

    <p id="ratingFeedback" class="rating-feedback" aria-live="polite">
        Choose your rating
    </p>
</div>

<p id="reviewRatingText" class="review-rating-text">Choose your rating</p>
              <label for="reviewComments">Your review</label>
              <textarea id="reviewComments" name="comments" maxlength="4000" rows="5"></textarea>
              <button type="submit">Submit Review</button>
            </form>
          </dialog>
          <p class="no-requests" id="noRequests" <?= $requestCount > 0 ? "hidden" : "" ?>><?= $requestCount > 0 ? "No repair requests match your search." : "You have not submitted any service requests yet." ?></p>
        </section>
      </main>
    </div>

    </div>

    <div id="logoutModal" class="logout-modal-backdrop" hidden aria-hidden="true">
  <div class="logout-modal-card" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle">
    <button type="button" class="logout-modal-close" id="cancelLogoutClose" aria-label="Close modal">&times;</button>
    <p class="logout-modal-subtitle">Are you sure you want to log out?</p>
    <h2 id="logoutModalTitle" class="logout-modal-title">Log out of your account?</h2>
    <div class="logout-modal-actions">
      <button type="button" class="logout-btn-cancel" id="cancelLogoutBtn">Cancel</button>
      <a href="../../php/logout.php" class="logout-btn-confirm" id="confirmLogoutBtn">Log out</a>
    </div>
    <p class="logout-modal-note">You can log in again at any time.</p>
  </div>
</div>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="../../js/main.js/Client_My_Requests.js"></script>
  <script src="../../js/main.js/Client_Logout.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>

<style>
    .requests-table-frame {
      display: block !important;
      width: 100% !important;
      max-width: 100% !important;
      height: 350px !important;
      max-height: 350px !important;
      min-height: 350px !important;
      overflow-x: auto !important;
      overflow-y: scroll !important;
      position: relative !important;
      background: #ffffff !important;
      box-sizing: border-box !important;
    }

    .requests-table-frame::-webkit-scrollbar {
      width: 14px !important;
      height: 12px !important;
    }

    .requests-table-frame::-webkit-scrollbar-track {
      background: #e7e9e9 !important;
    }

    .requests-table-frame::-webkit-scrollbar-thumb {
      background: #168486 !important;
      border-radius: 7px !important;
      border: 3px solid #e7e9e9 !important;
    }
  </style>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script></body>
</html>




















