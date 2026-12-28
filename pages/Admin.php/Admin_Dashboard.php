<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";
require_user_role("admin", "Admin_Sign-In.php");
$dashboardCsrfToken = csrf_token(); /*para sa restore data back up*/
$_SESSION["delete_csrf_token"] = $dashboardCsrfToken; /*para ma delete an sa dashboard*/
function admin_dashboard_requests($conn, $condition, $limit = null)
{
  $sql = "SELECT r.request_id, r.customer_id, r.vehicle_type, r.vehicle_brand,
                 r.vehicle_model, r.vehicle_color, r.plate_number,
                 r.problem_description, r.service_location, r.request_status,
                 r.created_at, u.full_name, u.phone_number,
                 COALESCE(requested_services.services, r.problem_description) AS services
          FROM service_requests r
          INNER JOIN users u ON u.user_id = r.customer_id AND u.role = 'customer'
          LEFT JOIN (
            SELECT rs.request_id,
                   GROUP_CONCAT(DISTINCT s.service_name ORDER BY s.service_name SEPARATOR ', ') AS services
            FROM request_services rs
            INNER JOIN services s ON s.service_id = rs.service_id
            GROUP BY rs.request_id
          ) requested_services ON requested_services.request_id = r.request_id
       WHERE r.deleted_at IS NULL
  AND (" . $condition . ")
          ORDER BY r.created_at DESC";
  if ($limit !== null) {
    $sql .= " LIMIT " . (int) $limit;
  }
  $result = mysqli_query($conn, $sql);
  if (!$result) {
    error_log("Unable to load admin dashboard requests: " . mysqli_error($conn));
    http_response_code(500);
    exit("Dashboard request data is temporarily unavailable.");
  }
  return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

$newRequests = admin_dashboard_requests(
  $conn,
  "r.created_at >= CURDATE() AND r.created_at < CURDATE() + INTERVAL 1 DAY"
);
$pendingRequests = admin_dashboard_requests($conn, "r.request_status = 'pending'");
$completedRequests = admin_dashboard_requests($conn, "r.request_status = 'completed'");
$recentRequests = admin_dashboard_requests($conn, "1 = 1", 25);




$availableStaffResult = mysqli_query(
    $conn,
    "SELECT
        mechanic_id,
        full_name,
        role,
        specialization,
        contact_number,
        years_experience,
        availability_status,
        account_status
     FROM mechanics
     WHERE availability_status = 'Available'
       AND account_status = 'Active'
     ORDER BY full_name ASC"
);

if (!$availableStaffResult) {
    error_log("Unable to load available mechanics: " . mysqli_error($conn));
    http_response_code(500);
    exit("Available mechanics data is temporarily unavailable.");
}

$availableStaff = [];

while ($staff = mysqli_fetch_assoc($availableStaffResult)) {
    $availableStaff[] = [
        "mechanic_id" => $staff["mechanic_id"],
        "full_name" => $staff["full_name"],
        "specialization" => $staff["specialization"],
        "contact_number" => $staff["contact_number"],
        "years_experience" => $staff["years_experience"]
    ];
}











$availableServicesResult = mysqli_query(
  $conn,
  "SELECT service_name FROM services
   WHERE availability = 'available'
     AND deleted_at IS NULL
   ORDER BY display_order, service_name"
);
if (!$availableServicesResult) {
  error_log("Unable to load available dashboard services: " . mysqli_error($conn));
  http_response_code(500);
  exit("Dashboard service data is temporarily unavailable.");
}
$availableServices = [];
while ($service = mysqli_fetch_assoc($availableServicesResult)) {
  $availableServices[] = $service["service_name"];
}
$unreadResult = mysqli_query(
  $conn,
  "SELECT COUNT(*) AS unread_count
   FROM notifications
   WHERE user_id = " . (int) $_SESSION["user_id"] . " AND is_read = 0"
);
if (!$unreadResult) {
  error_log("Unable to count admin notifications: " . mysqli_error($conn));
  http_response_code(500);
  exit("Notification data is temporarily unavailable.");
}
$adminUnreadCount = (int) mysqli_fetch_assoc($unreadResult)["unread_count"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
<meta name="delete-csrf-token"
      content="<?= escape_html($dashboardCsrfToken) ?>">
  <title>Admin Dashboard | Del Carmen Poblacion Auto Assist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">
</head>
<body>
  <div class="dashboard-layout">
    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
      <div class="sidebar-heading">
        <a class="sidebar-brand" href="Admin_Home.php">
          <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="brand-logo">
          <span class="brand-copy">
            <strong>Del Carmen</strong>
            <small>Poblacion Auto Assist</small>
          </span>
        </a>
        <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Close sidebar">×</button>
      </div>







<nav class="side-nav" aria-label="Admin pages">

    <a class="side-link current"
       href="Admin_Dashboard.php"
       aria-current="page">
        Dashboard
    </a>



    <a class="side-link"
       href="Admin_Customer%20Requests.php">
        Customer Requests
    </a>

    <a class="side-link"
       href="Admin_Service_Locator_Map.php">
        Service Locator Map
    </a>

    <a class="side-link"
       href="Admin_Schedule.php">
        Schedule
    </a>

    <a class="side-link"
       href="Admin_Payments.php">
        Payment Management
    </a>

    <a class="side-link"
       href="Admin_Reports.php">
        Reports
    </a>

    <a class="side-link"
       href="Admin_Notifications.php">
        Notifications
        <?php if ($adminUnreadCount > 0): ?>
            <span class="notification-badge">
                <?= $adminUnreadCount ?>
            </span>
        <?php endif; ?>
    </a>

    <a class="side-link"
       href="Admin_Settings.php">
        Settings
    </a>

</nav>



      



      <div class="account">
        <div class="avatar" aria-hidden="true">
          <svg viewBox="0 0 48 48">
            <circle cx="24" cy="17" r="9"></circle>
            <path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path>
          </svg>
        </div>
        <a class="account-copy" href="Admin_Profile.php" aria-label="View admin profile">
          <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong>
          <small>Shop Administrator</small>
        </a>


        
<button class="logout-link" id="logoutBtn" type="button"
        aria-label="Log out">
  <span aria-hidden="true">←</span> Log Out
</button>



<!-- STEP 1: LOGOUT CONFIRMATION POPUP -->
<div class="logout-modal" id="logoutConfirmModal" hidden>
  <div class="logout-box" role="dialog"
       aria-modal="true" aria-labelledby="confirmLogoutTitle">

    <button class="close-logout" id="closeConfirmLogout"
            type="button" aria-label="Close">&times;</button>

    <p class="logout-message">
      Are you sure you want to
    </p>

    <h2 id="confirmLogoutTitle">Log out of your account?</h2>

    <div class="logout-actions">
      <button class="login-again" id="cancelLogout" type="button">
        Cancel  
      </button>

      <button class="logout-exit" id="confirmLogout" type="button">
        Log out
      </button>
    </div>

    <p class="logout-help">You can log in again at any time.</p>
  </div>
</div>



<!-- LOGOUT SUCCESS POPUP -->
<div class="logout-modal" id="logoutModal" hidden>
  <div class="logout-box" role="dialog"
       aria-modal="true" aria-labelledby="logoutTitle">


    <button class="close-logout" id="closeLogout"
            type="button" aria-label="Close popup">
      &times;
    </button>

    <p class="logout-message">
      You have been securely logged out of your account
    </p>

    <h2 id="logoutTitle">Logged out successfully</h2>

    <div class="logout-actions">
      <button class="login-again" id="loginAgain" type="button">
        Log In Again
      </button>

      <button class="logout-exit" id="exitLogout" type="button">
        Exit     
      </button>
    </div>

    <p class="logout-help">
      Returning to the app in
      <span id="logoutCountdown">30</span>
      seconds unless you log in again.
    </p>

  </div>
</div>



    </aside>

    <main class="main-area" id="dashboard">
      <header class="topbar">
        <button class="topbar-menu active-menu" id="sidebarOpen" type="button" aria-label="Open sidebar" aria-expanded="false">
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

      <section class="dashboard-content" aria-labelledby="dashboardTitle">
        <div class="content-heading">
          <h1 id="dashboardTitle">Repair Services Dashboard</h1>
          <label class="search-box">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
            <input id="serviceSearch" type="search" placeholder="Search services" aria-label="Search services">
            <span class="mic-icon" aria-hidden="true">🎙</span>
          </label>
        </div>
        <p class="dashboard-greeting">Welcome back, <?= escape_html($_SESSION["full_name"] ?? "") ?>! 👋</p>

        <div class="dashboard-panel">
          <p class="dashboard-status" id="dashboardStatus" role="status" aria-live="polite"></p>
          <section class="stat-cards" aria-label="Service request summary">
            <button class="stat-card" type="button" data-metric="new">
              <h2>New Service<br>Requests (Today)</h2>
              <p class="stat-number green"><?= count($newRequests) ?></p>
              <span class="stat-dot green-bg" aria-hidden="true"></span>
            </button>
            <button class="stat-card" type="button" data-metric="pending">
              <h2>Pending Request</h2>
              <p class="stat-number yellow"><?= count($pendingRequests) ?></p>
            </button>
            <button class="stat-card" type="button" data-metric="completed">
              <h2>Services Completed</h2>
              <p class="stat-number green"><?= count($completedRequests) ?></p>
            </button>
          </section>

          <section class="resource-cards" aria-label="Resources">
            <button class="resource-card" type="button" data-metric="staff">Available Staff</button>
            <button class="resource-card" type="button" data-metric="services">Available Services</button>
            <a class="resource-card dashboard-review-link" href="Admin_Reviews.php">View all Customer Reviews</a>
           </section>

          <section class="services-section" aria-labelledby="servicesTitle">
   <div class="table-title">
              <h2 id="servicesTitle">Services</h2>












<div class="table-title-actions">
                <button class="restore-button" id="openRecentlyDeleted" type="button" aria-label="View recently deleted requests" title="Recently Deleted">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7v6h6"></path><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path></svg>
                </button>
                <select id="statusFilter" class="status-filter-select" aria-label="Filter requests by status">
                  <option value="all" selected>All Requests</option>
                  <option value="pending">Pending</option>
                  <option value="accepted">Accepted</option>
                  <option value="confirmed">Confirmed</option>
                  <option value="processing">Processing</option>
                  <option value="ongoing">Ongoing</option>
                  <option value="completed">Completed</option>
                  <option value="canceled">Canceled</option>
                </select>
              </div>










            </div>


            <div class="table-scroll">
       <table class="services-table">
              <thead>
                  <tr>
                    <th scope="col">Request</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Vehicle / Contact</th>
                    <th scope="col">Plate</th>
                    <th scope="col">Service details</th>
                    <th scope="col">Request Time</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="actions-header refresh-header" aria-label="Refresh services">
                      <button class="refresh-button table-header-refresh" id="refreshServices" type="button" aria-label="Refresh dashboard service requests" title="Refresh service requests">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"></path><path d="M5.6 9A7 7 0 0 1 18 6l2 6M4 12l2 6a7 7 0 0 0 12.4-3"></path></svg>
                      </button>
                    </th>
                  </tr>
                </thead>
                <tbody id="serviceRows">





                  <?php foreach ($recentRequests as $request): ?>
                    <?php
                      $vehicle = trim(implode(" ", array_filter([
                        $request["vehicle_type"],
                        $request["vehicle_brand"],
                        $request["vehicle_model"]
                      ])));
                      $status = $request["request_status"];
                      $requestTime = date("M j, Y g:i A", strtotime($request["created_at"]));
                    ?>
                    <tr tabindex="0"
                    data-customer-id="<?= (int) $request["customer_id"] ?>"
                        data-id="<?= (int) $request["request_id"] ?>"
                        data-customer="<?= escape_html($request["full_name"]) ?>"
                        data-phone="<?= escape_html($request["phone_number"] ?? "") ?>"
                        data-vehicle="<?= escape_html($vehicle) ?>"
                        data-service="<?= escape_html($request["services"]) ?>"
                        data-time="<?= escape_html($requestTime) ?>"
                        data-status="<?= escape_html($status) ?>"
                        data-location="<?= escape_html($request["service_location"]) ?>"
                        data-issue="<?= escape_html($request["problem_description"]) ?>"
                        data-plate="<?= escape_html($request["plate_number"] ?? "") ?>">
                      <td class="customer-id">#<?= (int) $request["request_id"] ?></td>
                     <td>
    <button
        class="customer-detail"
        type="button"
        data-customer-id="<?= (int) $request["customer_id"] ?>"
    >
        <?= escape_html($request["full_name"]) ?>
    </button>
</td>  <td><?= escape_html($vehicle) ?><br><?= escape_html($request["phone_number"] ?? "No phone") ?></td>
                      <td><?= escape_html($request["plate_number"] ?? "—") ?></td>
                      <td><?= escape_html($request["services"]) ?></td>
                      <td><?= escape_html($requestTime) ?></td>
                      <td><span class="status <?= escape_html($status) ?>"><?= escape_html(ucfirst($status)) ?></span></td>
                    



<td class="request-actions-cell">
    <div class="request-actions">

        <button
            type="button"
            class="request-menu-toggle"
            aria-label="Open request actions"
            aria-expanded="false"
        >
           <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true">
    <circle cx="12" cy="5" r="2"></circle>
    <circle cx="12" cy="12" r="2"></circle>
    <circle cx="12" cy="19" r="2"></circle>
</svg>
        </button>

        <div class="request-dropdown" hidden>

            <button type="button" data-action="view-details">
                View Details
            </button>

            <button type="button" data-action="view-profile">
                View Customer Profile
            </button>

            <button type="button" data-action="view-history">
                View Service History
            </button>

            <button type="button" data-action="copy-id">
                Copy Request ID
            </button>

            <button
                type="button"
                data-action="delete-record"
                class="delete-action"
            >
                Delete Record
            </button>

        </div>
    </div>
</td>





                    </tr>
                  <?php endforeach; ?>







                </tbody>
              </table>
              <p class="empty-state" id="emptyState" <?= count($recentRequests) > 0 ? "hidden" : "" ?>><?= count($recentRequests) > 0 ? "No services match your search." : "No service requests have been submitted yet." ?></p>
            </div>
            
          </section>
          
      <div class="backup-actions">
              <span class="backup-label">Database Backup & Recovery</span>

              <div class="backup-buttons-group">
                <a
                  class="resource-card backup-button create-backup-button"
                  href="../../php/admin_backup.php"
                  download
                >
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 3v12"></path>
                    <path d="m7 10 5 5 5-5"></path>
                    <path d="M5 21h14"></path>
                  </svg>
                  <span>Create Backup Data</span>
                </a>

                <button
                  class="resource-card backup-button restore-backup-button"
                  id="openBackupRestoreModal"
                  type="button"
                >
                  <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 7v6h6"></path>
                    <path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path>
                  </svg>
                  <span>Restore Back Up Data</span>
                </button>
              </div>
            </div>


  <dialog class="dashboard-dialog delete-confirm-dialog"
        id="deleteRequestDialog"
        aria-labelledby="deleteRequestTitle">

    <div class="dialog-heading">
        <h2 id="deleteRequestTitle">Delete Service Request?</h2>

        <button type="button"
                class="dialog-close"
                id="cancelDeleteX"
                aria-label="Close">
            ×
        </button>
    </div>

    <p>
        Are you sure you want to delete this record?
        It will be moved to Recently Deleted, where you can restore it later.
    </p>

    <input type="hidden" id="deleteRequestId">

    <div class="delete-dialog-actions">
        <button type="button"
                id="cancelDelete"
                class="delete-cancel">
            Cancel
        </button>

        <button type="button"
                id="confirmDelete"
                class="delete-confirm">
            Delete Record
        </button>
    </div>

</dialog>
  <dialog class="dashboard-dialog" id="metricDialog" aria-labelledby="metricTitle">
    <div class="dialog-heading">
      <h2 id="metricTitle"></h2>
      <button class="dialog-close" type="button" data-close-dialog aria-label="Close details">×</button>
    </div>
    <p id="metricDescription"></p>
    <ul id="metricList"></ul>
    <button class="dialog-done" type="button" data-close-dialog>Close</button>
  </dialog>
  <dialog class="dashboard-dialog" id="requestDialog" aria-labelledby="requestTitle">
    <div class="dialog-heading">
      <h2 id="requestTitle">Customer request</h2>
      <button class="dialog-close" type="button" data-close-dialog aria-label="Close customer details">×</button>
    </div>









 <dl class="request-facts">
      <div><dt>Request ID</dt><dd id="requestId"></dd></div>
      <div><dt>Customer</dt><dd id="requestCustomer"></dd></div>
      <div><dt>Request time</dt><dd id="requestTime"></dd></div>
      <div><dt>Status</dt><dd id="requestStatus"></dd></div>
      <div><dt>Vehicle</dt><dd id="requestVehicle"></dd></div>
      <div><dt>Requested service</dt><dd id="requestService"></dd></div>
      <div><dt>Contact number</dt><dd id="requestPhone"></dd></div>
      <div><dt>Plate number</dt><dd id="requestPlate"></dd></div>
     <div><dt>Location</dt><dd id="requestLocation"></dd></div>
      <div><dt>Issue details</dt><dd id="requestIssue"></dd></div>
    </dl>
  </dialog>
<dialog class="dashboard-dialog" id="customerProfileDialog" aria-labelledby="profileTitle">
    <div class="dialog-heading">
      <h2 id="profileTitle">Customer Profile</h2>
      <button class="dialog-close" type="button" data-close-dialog aria-label="Close customer profile">×</button>
    </div>

    <div class="customer-profile-header" style="display:flex;align-items:center;gap:14px;margin:14px 0 6px;">
      <div class="customer-profile-avatar-wrap" style="width:68px;height:68px;border-radius:50%;overflow:hidden;background:#e5e7eb;display:grid;place-items:center;flex:0 0 68px;border:2px solid #d1d5db;">
        <img id="profileAvatarImg" src="" alt="Customer profile picture" style="width:100%;height:100%;object-fit:cover;display:none;">
        <svg id="profileDefaultIcon" viewBox="0 0 48 48" width="38" height="38" fill="#6b7280" aria-hidden="true">
          <circle cx="24" cy="17" r="9"></circle>
          <path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path>
        </svg>
      </div>
      <div>
        <div id="profileHeaderName" style="font-size:16px;font-weight:700;color:#111827;">—</div>
        <div id="profilePhotoStatus" style="font-size:12px;color:#6b7280;margin-top:2px;">No profile photo uploaded</div>
      </div>
    </div>

    <dl class="request-facts">
      <div><dt>Customer ID</dt><dd id="profileCustomerId">—</dd></div>
      <div><dt>Full Name</dt><dd id="profileFullName">—</dd></div>
      <div><dt>Email</dt><dd id="profileEmail">—</dd></div>
      <div><dt>Contact Number</dt><dd id="profilePhone">—</dd></div>
      <div><dt>Address</dt><dd id="profileAddress">—</dd></div>
      <div><dt>Account Status</dt><dd id="profileStatus">—</dd></div>
      <div><dt>Total Requests</dt><dd id="profileTotalRequests">—</dd></div>
      <div><dt>Member Since</dt><dd id="profileCreatedAt">—</dd></div>
    </dl>
    <button class="dialog-done" type="button" data-close-dialog>Close</button>
  </dialog>

  <dialog class="dashboard-dialog" id="serviceHistoryDialog" aria-labelledby="historyTitle">
    <div class="dialog-heading">
      <h2 id="historyTitle">Service History</h2>
      <button class="dialog-close" type="button" data-close-dialog aria-label="Close service history">×</button>
    </div>
    <p id="historyCustomerInfo"></p>
    <ul id="historyList"></ul>
    <button class="dialog-done" type="button" data-close-dialog>Close</button>
  </dialog>

<dialog class="dashboard-dialog" id="recentlyDeletedDialog" aria-labelledby="recentlyDeletedTitle">
    <div class="dialog-heading">
      <h2 id="recentlyDeletedTitle">Recently Deleted</h2>
      <button class="dialog-close" type="button" data-close-dialog aria-label="Close recently deleted">×</button>
    </div>
    <p id="recentlyDeletedStatus">Select a record to restore back to active service requests.</p>
    <ul id="recentlyDeletedList" style="list-style:none;padding:0;margin:14px 0 0;display:grid;gap:10px;"></ul>
  </dialog>

<dialog class="dashboard-dialog" id="backupRestoreDialog" aria-labelledby="backupRestoreTitle">
  <div class="dialog-heading">
    <h2 id="backupRestoreTitle">Restore Backup Data</h2>
    <button class="dialog-close" type="button" data-close-dialog aria-label="Close backup restore">×</button>
  </div>
  <p id="backupRestoreStatus">Select a backup snapshot to view its date and time and restore data.</p>
  <ul id="backupSnapshotList" style="list-style:none;padding:0;margin:14px 0 0;display:grid;gap:10px;"></ul>
</dialog>



















  <script type="application/json" id="dashboardMetricData">
  
<?= json_encode(
    [
      "new" => $newRequests,
      "pending" => $pendingRequests,
      "completed" => $completedRequests,
      "staff" => $availableStaff,
      "services" => $availableServices
    ],
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
  ) ?>

</script>
  <script src="../../js/main.js/Admin_Dashboard.js"></script>
  
</body>
</html>