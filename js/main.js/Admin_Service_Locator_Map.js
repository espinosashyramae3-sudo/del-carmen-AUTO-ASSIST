(() => {
  "use strict";

  const mapElement = document.getElementById("serviceRequestMap");
  const messageElement = document.getElementById("mapMessage");
  const statusFilter = document.getElementById("statusFilter");
  const searchInput = document.getElementById("locationSearch");
  const refreshButton = document.getElementById("refreshLocations");
  const resetButton = document.getElementById("resetMapView");
  const sidebar = document.getElementById("sidebar");
  const sidebarOpen = document.getElementById("sidebarOpen");
  const sidebarClose = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");

  if (!mapElement || !messageElement || !statusFilter || !searchInput || !window.L) {
    if (messageElement) messageElement.textContent = "The service locator map could not be initialized.";
    return;
  }

  const defaultCenter = [9.8694, 125.9718];
  const map = L.map(mapElement, { minZoom: 3, maxZoom: 19 }).setView(defaultCenter, 14);
  L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
  }).addTo(map);

  const markers = new Map();
  let latestLocations = [];
  let hasInitialView = false;
  const requestedId = String(window.adminMapRequestId || "").trim();

  function setSidebarOpen(isOpen) {
    if (window.matchMedia("(max-width: 760px)").matches) {
      sidebar.classList.toggle("is-open", isOpen);
    } else {
      document.getElementById("dashboardLayout").classList.toggle("sidebar-collapsed", !isOpen);
    }
    if (sidebarOpen) sidebarOpen.setAttribute("aria-expanded", String(isOpen));
    if (menuToggle) menuToggle.setAttribute("aria-expanded", String(isOpen));
  }

  if (sidebar && sidebarOpen && sidebarClose && menuToggle) {
    sidebarOpen.addEventListener("click", () => setSidebarOpen(true));
    sidebarClose.addEventListener("click", () => setSidebarOpen(false));
    menuToggle.addEventListener("click", () => setSidebarOpen(
      window.matchMedia("(max-width: 760px)").matches
        ? !sidebar.classList.contains("is-open")
        : document.getElementById("dashboardLayout").classList.contains("sidebar-collapsed")
    ));
  }

  function safeText(value) {
    return String(value === null || value === undefined || value === "" ? "Not provided" : value);
  }

  function statusLabel(status) {
    return String(status || "").charAt(0).toUpperCase() + String(status || "").slice(1);
  }

  function markerIcon(status) {
    return L.divIcon({
      className: "",
      html: `<span class="request-pin request-pin--${status}"></span>`,
      iconSize: [25, 25],
      iconAnchor: [12, 23]
    });
  }

  function popupElement(request) {
    const root = document.createElement("div");
    root.className = "request-popup";
    const heading = document.createElement("h3");
    heading.textContent = `Request #${request.request_id} · ${safeText(request.full_name)}`;
    root.append(heading);

    const vehicle = [request.vehicle_type, request.vehicle_brand, request.vehicle_model, request.vehicle_color]
      .filter(Boolean).join(" · ");
    const details = [
      ["Phone", request.phone_number],
      ["Vehicle", vehicle],
      ["Requested service", request.requested_service],
      ["Problem", request.problem_description],
      ["Address", request.service_location],
      ["Landmark", request.location_landmark],
      ["Coordinates", `${request.latitude}, ${request.longitude}`],
      ["Request date", request.created_at],
      ["Status", statusLabel(request.request_status)]
    ];
    for (const [label, value] of details) {
      const line = document.createElement("p");
      const strong = document.createElement("strong");
      strong.textContent = `${label}: `;
      line.append(strong, document.createTextNode(safeText(value)));
      root.append(line);
    }

    const actions = document.createElement("div");
    actions.className = "request-popup-actions";
    const pageUrl = new URL("Admin_Customer%20Requests.php", window.location.href);
    pageUrl.searchParams.set("request_id", request.request_id);
    const directions = new URL("https://www.google.com/maps/dir/");
    directions.searchParams.set("api", "1");
    directions.searchParams.set("destination", `${request.latitude},${request.longitude}`);
    const adminPage = (label, href) => {
      const link = document.createElement("a");
      link.textContent = label;
      link.href = href;
      return link;
    };
    actions.append(
      adminPage("View Request Details", pageUrl.href),
      adminPage("Update Request Status", pageUrl.href)
    );
    if (request.phone_number) {
      const phone = document.createElement("a");
      phone.textContent = "Contact Customer";
      phone.href = `tel:${String(request.phone_number).replace(/[^\d+]/g, "")}`;
      actions.append(phone);
    }
    actions.append(adminPage("Open Directions", directions.href));
    root.append(actions);
    return root;
  }

  function visible(request) {
    const statusMatches = statusFilter.value === "all" || request.request_status === statusFilter.value;
    const terms = searchInput.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
    const haystack = [
      request.request_id, request.full_name, request.vehicle_type, request.vehicle_brand,
      request.vehicle_model, request.vehicle_color, request.plate_number
    ].join(" ").toLocaleLowerCase();
    return statusMatches && terms.every((term) => haystack.includes(term));
  }

  function renderMarkers() {
    for (const request of latestLocations) {
      const id = String(request.request_id);
      let marker = markers.get(id);
      if (!visible(request)) {
        if (marker && map.hasLayer(marker)) map.removeLayer(marker);
        continue;
      }

      const point = [Number(request.latitude), Number(request.longitude)];
      if (!Number.isFinite(point[0]) || !Number.isFinite(point[1])) continue;
      if (!marker) {
        marker = L.marker(point, { icon: markerIcon(request.request_status), title: `Request #${id}` });
        markers.set(id, marker);
      } else {
        marker.setLatLng(point);
        marker.setIcon(markerIcon(request.request_status));
      }
      marker.bindPopup(popupElement(request));
      if (!map.hasLayer(marker)) marker.addTo(map);
    }

    const visibleCount = latestLocations.filter(visible).length;
    messageElement.textContent = visibleCount
      ? `${visibleCount} saved service location${visibleCount === 1 ? "" : "s"} shown. Updates check every 20 seconds.`
      : "No saved customer locations match the selected filter. Requests without coordinates are not displayed.";

    if (!hasInitialView && visibleCount > 0) {
      const displayed = latestLocations.filter(visible);
      if (requestedId) {
        const selected = displayed.find((request) => String(request.request_id) === requestedId);
        if (selected) {
          const marker = markers.get(requestedId);
          map.setView(marker.getLatLng(), 17);
          marker.openPopup();
        }
      } else if (displayed.length === 1) {
        map.setView([Number(displayed[0].latitude), Number(displayed[0].longitude)], 15);
      } else {
        const group = L.featureGroup(displayed.map((request) => markers.get(String(request.request_id))));
        map.fitBounds(group.getBounds().pad(0.15), { maxZoom: 15 });
      }
      hasInitialView = true;
    }

    if (requestedId && !hasInitialView && latestLocations.length > 0) {
      const selected = latestLocations.find((request) => String(request.request_id) === requestedId);
      if (selected) {
        statusFilter.value = "all";
        searchInput.value = "";
        renderMarkers();
        const marker = markers.get(requestedId);
        if (marker) {
          map.setView(marker.getLatLng(), 17);
          marker.openPopup();
          hasInitialView = true;
        }
      }
    }
  }

  async function loadLocations(passive = false) {
    refreshButton.disabled = true;
    try {
      const endpoint = new URL("../../php/get_customer_service_locations.php", window.location.href);
      endpoint.searchParams.set("session_context", "admin");
      if (passive) endpoint.searchParams.set("passive", "1");
      const response = await fetch(endpoint, {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" }
      });
      const result = await response.json();
      if (!response.ok || !result.success || !Array.isArray(result.locations)) {
        throw new Error(result.message || "Could not load saved service locations.");
      }
      latestLocations = result.locations;
      renderMarkers();
      if (requestedId && !latestLocations.some((request) => String(request.request_id) === requestedId)) {
        messageElement.textContent = `Request #${requestedId} has no saved map coordinates or is unavailable.`;
      }
    } catch (error) {
      messageElement.textContent = error.message || "Could not refresh service locations.";
      console.error("Service locator map refresh failed:", error);
    } finally {
      refreshButton.disabled = false;
    }
  }

  statusFilter.addEventListener("change", renderMarkers);
  searchInput.addEventListener("input", renderMarkers);
  refreshButton.addEventListener("click", loadLocations);
  resetButton.addEventListener("click", () => {
    const shown = latestLocations.filter(visible).map((request) => markers.get(String(request.request_id))).filter(Boolean);
    if (shown.length) map.fitBounds(L.featureGroup(shown).getBounds().pad(0.15), { maxZoom: 15 });
    else map.setView(defaultCenter, 14);
  });
  loadLocations();
  window.setInterval(() => loadLocations(true), 20000);

  const notificationBadge = document.getElementById("adminAlertBadge");
  async function refreshNotificationBadge() {
    if (!notificationBadge) return;
    try {
      const response = await fetch("../../php/admin_alert_status.php?session_context=admin&passive=1", {
        credentials: "same-origin",
        cache: "no-store"
      });
      if (!response.ok) return;
      const result = await response.json();
      const count = Math.max(0, Number(result.count) || 0);
      notificationBadge.textContent = count > 99 ? "99+" : String(count);
      notificationBadge.hidden = count === 0;
    } catch (error) {
      console.error("Unable to refresh admin notification badge:", error);
    }
  }
  refreshNotificationBadge();
  window.setInterval(refreshNotificationBadge, 5000);
})();



