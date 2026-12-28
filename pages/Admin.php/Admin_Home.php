<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_user_role("admin", "Admin_Sign-In.php");

$notifCount = 0;

$queries = [
    "SELECT COUNT(*) AS total FROM notifications WHERE is_read = 0",
    "SELECT COUNT(*) AS total FROM notifications WHERE status = 'unread'",
    "SELECT COUNT(*) AS total FROM service_requests WHERE status = 'pending'",
    "SELECT COUNT(*) AS total FROM requests WHERE status = 'pending'"
];

if (isset($pdo) && $pdo instanceof PDO) {
    foreach ($queries as $sql) {
        try {
            $stmt = $pdo->query($sql);
            if ($stmt) {
                $notifCount = (int) $stmt->fetchColumn();
                break;
            }
        } catch (Throwable $e) {
            // Subukan ang susunod na query kung wala pa ang table/column na ito
        }
    }
} elseif (isset($conn) && $conn instanceof mysqli) {
    foreach ($queries as $sql) {
        $res = @$conn->query($sql);
        if ($res && ($row = $res->fetch_assoc())) {
            $notifCount = (int) ($row["total"] ?? 0);
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#168486">
  <title>Repair Services Homepage | Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../../css/style.css/Admin_Home.css">
</head>
<body>
  <div class="page-shell">
    <header class="site-header">
      <nav class="nav" aria-label="Main navigation">
        <a class="brand" href="Admin_Home.php" aria-label="Del Carmen Poblacion Auto Assist home">
          <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="Del Carmen Poblacion Auto Assist logo" class="logo">
        </a>

        <label class="header-search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg>
          <input id="productSearch" type="search" placeholder="Search" aria-label="Search services">
          <svg class="microphone" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"></rect><path d="M5 11a7 7 0 0 0 14 0M12 18v3M9 21h6"></path></svg>
        </label>

        <div class="links" id="links">
        <a class="icon-btn active"
   href="Admin_Home.php"
   aria-label="Home"
   title="Home"
   aria-current="page">

  <svg viewBox="0 0 24 24" aria-hidden="true">
    <path d="m3 10 9-7 9 7"></path>
    <path d="M5 9v12h14V9M9 21v-7h6v7"></path>
  </svg>
</a>
         <!-- 2. DASHBOARD (DITO YUNG CODE MO) -->
  <a class="icon-btn"
     id="adminBurgerIcon"
     href="Admin_Dashboard.php"
     aria-label="Dashboard"
     title="Dashboard">
    <svg viewBox="0 0 24 24" aria-hidden="true">
      <path d="M3 5h18M3 12h18M3 19h18"></path>
    </svg>


    <span id="adminAlertBadge"
      class="notification-badge"
      style="<?= $notifCount <= 0 ? 'display:none;' : 'display:inline-flex;' ?>"
     ><?= $notifCount ?></span>
  </a>

          <a class="icon-btn" href="Admin_About.php" aria-label="Information" title="Information">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 11v5M12 8h.01"></path></svg>
          </a>
        </div>

        <button class="menu-btn" id="menuBtn" type="button" aria-label="Open navigation menu" aria-expanded="false">☰</button>
      </nav>
    </header>

    <main>
      <section class="welcome-banner" aria-label="Welcome">
        <img src="../../assets/images/banner.img/Welcome%20Admin.png" alt="Welcome, Admin! Manage your shop, service requests, schedules, and keep your customers happy. Quality service builds trust." class="welcome-image">
      </section>

      <section class="services-panel" aria-label="Repair services">
        <div class="services-toolbar">
          <div class="profile">
            <span class="profile-avatar" aria-hidden="true">
              <svg viewBox="0 0 48 48"><circle cx="24" cy="17" r="9"></circle><path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path></svg>
            </span>
            <span class="profile-copy"><strong>Del Carmen Poblacion Auto Assist</strong><small>Motorcycle repair and roadside assistance</small></span>
          </div>
          <button class="add-product" id="addProductButton" type="button">+Add Service</button>
        </div>
<div class="catalog-controls">
  <p class="result-count" id="resultCount" aria-live="polite">7 services</p>

  <div class="catalog-actions">
    <label class="sort-control">
      <span class="visually-hidden">Sort services</span>
      <select id="sortProducts" aria-label="Sort services">
        <option value="order" selected>Display order</option>
        <option value="latest">Latest</option>
        <option value="az">Name: A to Z</option>
        <option value="za">Name: Z to A</option>
      </select>
    </label>
<button
      class="restore-icon-button"
      id="openDeletedServices"
      type="button"
      aria-label="View deleted services"
      title="Deleted Services"
    >
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="9.5"></circle>
        <path d="M9 9.5L6.5 12L9 14.5"></path>
        <path d="M6.8 12H14.5C16.4 12 18 13.3 18 15C18 16.7 16.4 18 14.5 18H10.5"></path>
      </svg>
    </button>
  </div>
</div>
        <div class="product-grid" id="productGrid" aria-live="polite"></div>
        <p class="empty-state" id="emptyState" hidden>No services match your search.</p>
        <p class="catalog-status" id="catalogStatus" role="status" aria-live="polite"></p>
      </section>
    </main>

    <footer class="site-footer">
      <a class="footer-brand" href="Admin_Home.php">
        <img src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png" alt="" class="footer-logo">
        <span>Del Carmen Poblacion Auto Assist&nbsp; | &nbsp;© 2026 All Rights Reserved.</span>
      </a>
      <div class="social-block">
        <span>Follow us</span>
        <div class="social-links" aria-label="Social media">
          <a href="#" aria-label="Facebook" title="Facebook">f</a>
          <a href="#" aria-label="Instagram" title="Instagram">◎</a>
          <a href="#" aria-label="YouTube" title="YouTube">▶</a>
        </div>
      </div>
    </footer>
  </div>

  <dialog class="product-dialog details-dialog" id="serviceDetailsDialog" aria-labelledby="detailsTitle">
    <div class="dialog-heading">
      <h2 id="detailsTitle">Service details</h2>
      <button class="dialog-close" id="closeDetails" type="button" aria-label="Close service details">×</button>
    </div>
    <img class="details-image" id="detailsImage" alt="">
    <p class="details-description" id="detailsDescription"></p>
    <dl class="service-facts">
      <div><dt>Price</dt><dd id="detailsPrice"></dd></div>
      <div><dt>Estimated time</dt><dd id="detailsDuration"></dd></div>
      <div><dt>Vehicle</dt><dd id="detailsVehicle"></dd></div>
      <div><dt>Includes</dt><dd id="detailsIncludes"></dd></div>
      <div class="fact-wide"><dt>Important information</dt><dd id="detailsNotes"></dd></div>
    </dl>
    <div class="dialog-actions">

  <button class="add-product" id="editServiceButton" type="button">
    Edit service
  </button>

  <button class="delete-service-button" id="deleteServiceButton" type="button">
    Delete Service
  </button>

 



       <button class="cancel-button" id="closeDetailsButton" type="button">
    Close
  </button>
</div>
  </dialog>

<dialog class="product-dialog deleted-services-dialog"
        id="deletedServicesDialog"
        aria-labelledby="deletedServicesTitle">

  <div class="dialog-heading">
    <h2 id="deletedServicesTitle">Deleted Services</h2>

    <button
      class="dialog-close"
      id="closeDeletedServices"
      type="button"
      aria-label="Close deleted services"
    >×</button>
  </div>

  <p class="deleted-services-description">
    These services are hidden from the active service list.
    You can restore them whenever you need.
  </p>

  <div id="deletedServicesList" aria-live="polite">
    <p class="deleted-services-message">Loading deleted services...</p>
  </div>

  <div class="dialog-actions">
    <button class="cancel-button" id="closeDeletedServicesButton" type="button">
      Close
    </button>
  </div>
</dialog>

  <dialog class="product-dialog" id="productDialog" aria-labelledby="dialogTitle">
    <form id="productForm">
      <h2 id="dialogTitle">Add a service</h2>
      <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
      <input type="hidden" name="serviceId" id="serviceId">
      <label for="productName">Service name</label>
      <input id="productName" name="productName" type="text" maxlength="150" required>
      <label for="productCategory">Category</label>
      <input id="productCategory" name="productCategory" type="text" maxlength="100" required>
      <label for="productDescription">Short description (shown on card)</label>
      <textarea id="productDescription" name="productDescription" rows="2" maxlength="500" required></textarea>
      <label for="productPrice">Price in PHP (optional)</label>
      <input id="productPrice" name="productPrice" type="number" min="0" step="0.01" inputmode="decimal" placeholder="Leave blank if quoted after inspection">
      <p class="price-help">A listed price is shown as a sample estimate. Confirm the final quote after inspecting the vehicle.</p>
      <label for="productImage">Service picture</label>
      <input id="productImage" name="productImage" type="file" accept="image/jpeg,image/png,image/webp">
      <img class="form-image-preview" id="productImagePreview" alt="Current service picture" hidden>
      <label for="productDisplayOrder">Display order</label>
      <input id="productDisplayOrder" name="displayOrder" type="number" min="0" step="1" value="0" required>
      <label class="availability-control" for="productAvailability">
        <input id="productAvailability" name="availability" type="checkbox" checked>
        Show this service to customers
      </label>
      <label for="productDuration">Estimated duration</label>
      <input id="productDuration" name="productDuration" type="text" maxlength="60" placeholder="e.g. 30–60 minutes">
      <label for="productVehicle">Vehicle type</label>
      <input id="productVehicle" name="productVehicle" type="text" maxlength="100" placeholder="e.g. Most motorcycles; confirm model">
      <label for="productIncludes">What this service includes</label>
      <textarea id="productIncludes" name="productIncludes" rows="3" maxlength="300" required></textarea>
      <label for="productNotes">Notes or exclusions</label>
      <textarea id="productNotes" name="productNotes" rows="3" maxlength="300"></textarea>
      <div class="dialog-actions">
        <button class="cancel-button" id="cancelProduct" type="button">Cancel</button>
        <button class="add-product" type="submit">Save Service</button>
      </div>
    </form>
  </dialog>




  

  <script src="../../js/main.js/Admin_Home.js"></script>
  
</body>
</html>
