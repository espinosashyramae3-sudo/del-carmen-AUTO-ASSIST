document.addEventListener("DOMContentLoaded", function () {
  const layout = document.getElementById("dashboardLayout");
  const sidebar = document.getElementById("sidebar");
  const searchInput = document.getElementById("requestSearch");
  const requestCards = Array.from(document.querySelectorAll(".request-card"));
  const emptyState = document.getElementById("emptyState");
  const detailsDialog = document.getElementById("requestDetails");
  const statusForm = document.getElementById("requestStatusActions");
  const scheduleForm = document.getElementById("scheduleUpdateForm");
  const detailStatus = document.getElementById("detailStatus");
  const statusRequestId = document.getElementById("statusRequestId");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const locationDialog = document.getElementById("customerLocationDialog");
  const conversationDialog = document.getElementById("requestConversationDialog");
  const conversationForm = document.getElementById("conversationForm");
  const adminLocationForm = document.getElementById("adminLocationUpdateForm");
  let activeRequestCard = null;
  let locationMap = null;
  let locationMarker = null;
  let locationMapClickBound = false;
  let conversationTimer = null;
  const statusTextMap = {
    pending: "Pending",
    accepted: "Accepted",
    confirmed: "Confirmed",
    canceled: "Cancelled",
    processing: "Repair Started",
    ongoing: "In Progress",
    completed: "Completed"
  };
  const statusTransitions = {
    pending: ["accepted", "canceled"],
    accepted: ["confirmed", "canceled"],
    confirmed: ["processing", "canceled"],
    processing: ["ongoing", "canceled"],
    ongoing: ["completed", "canceled"],
    completed: [],
    canceled: []
  };

  function setSidebarOpen(isOpen) {
    if (window.matchMedia("(max-width: 650px)").matches) {
      sidebar.classList.toggle("is-open", isOpen);
      openButton.setAttribute("aria-expanded", String(isOpen));
      menuToggle.setAttribute("aria-expanded", String(isOpen));
      return;
    }

    layout.classList.toggle("sidebar-collapsed", !isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
  }

  openButton.addEventListener("click", function () {
    setSidebarOpen(true);
  });

  closeButton.addEventListener("click", function () {
    setSidebarOpen(false);
  });

  menuToggle.addEventListener("click", function () {
    const isOpen = window.matchMedia("(max-width: 650px)").matches
      ? !sidebar.classList.contains("is-open")
      : layout.classList.contains("sidebar-collapsed");
    setSidebarOpen(isOpen);
  });
  setSidebarOpen(!window.matchMedia("(max-width: 650px)").matches);

  function filterRequests() {
    const query = searchInput.value.trim().toLowerCase();
    let visibleCount = 0;

    requestCards.forEach(function (card) {
      const searchableText = (card.dataset.search + " " + card.textContent).toLowerCase();
      const matches = searchableText.includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    emptyState.hidden = visibleCount > 0;
  }

  searchInput.addEventListener("input", filterRequests);

  function updateStatusActions(status) {
    const allowedStatuses = statusTransitions[status] || [];
    document.querySelectorAll("#requestStatusActions button[name='request_status']").forEach(function (button) {
      button.hidden = !allowedStatuses.includes(button.value);
    });
    const confirmButton = statusForm.querySelector("button[name='request_status'][value='confirmed']");
    if (confirmButton) {
      confirmButton.hidden = !allowedStatuses.includes("confirmed") ||
        !activeRequestCard ||
        !activeRequestCard.dataset.scheduleDate ||
        !activeRequestCard.dataset.scheduleTime;
    }
    document.querySelectorAll("#requestStatusActions .request-action-group").forEach(function (group) {
      group.hidden = !Array.from(group.querySelectorAll("button[name='request_status']"))
        .some(function (button) { return !button.hidden; });
    });
    statusForm.hidden = allowedStatuses.length === 0;
    scheduleForm.hidden = !["accepted", "confirmed"].includes(status);
  }

  function updateRequestCard(card, status) {
    const label = statusTextMap[status] || status;
    card.dataset.status = status;
    card.dataset.search = [
      card.dataset.requestId,
      card.dataset.customer,
      card.dataset.vehicle,
      card.dataset.repair,
      status,
      card.dataset.email,
      card.dataset.phone,
      card.dataset.scheduleDate,
      card.dataset.scheduleTime
    ].join(" ");
    const statusLine = card.querySelector(".request-info p");
    if (statusLine) {
      statusLine.textContent = `Request #${card.dataset.requestId} · ${label}`;
    }
    if (detailStatus) detailStatus.textContent = label;
    document.getElementById("paymentChargeForm").hidden = status !== "completed";
    updateStatusActions(status);
    filterRequests();
  }

  function showRequestDetails(card) {
    document.getElementById("requestDetailsTitle").textContent =
      `Request #${card.dataset.requestId}`;
    document.getElementById("detailRequestId").textContent = card.dataset.requestId;
    document.getElementById("detailCustomer").textContent = card.dataset.customer;
    document.getElementById("detailVehicle").textContent = card.dataset.vehicle;
    document.getElementById("detailVehicleInfo").textContent = [
      card.dataset.vehicleBrand,
      card.dataset.vehicleModel,
      card.dataset.vehicleColor
    ].filter(Boolean).join(" / ") || "Not provided";
    document.getElementById("detailRepair").textContent = card.dataset.repair;
    document.getElementById("detailStatus").textContent =
      statusTextMap[card.dataset.status] || card.dataset.status;
    document.getElementById("detailTime").textContent = card.dataset.time;
    document.getElementById("detailEmail").textContent = card.dataset.email || "Not provided";
    document.getElementById("detailPhone").textContent = card.dataset.phone || "Not provided";
    document.getElementById("detailLocation").textContent = card.dataset.location;
    document.getElementById("detailIssue").textContent = card.dataset.issue;
    statusRequestId.value = card.dataset.requestId;
    activeRequestCard = card;
    updateStatusActions(card.dataset.status);
    document.getElementById("scheduleRequestId").value = card.dataset.requestId;
    document.getElementById("scheduleDate").value = card.dataset.scheduleDate || "";
    document.getElementById("scheduleTime").value = card.dataset.scheduleTime || "";
    document.getElementById("scheduleUpdateStatus").textContent = "";
    document.getElementById("scheduleDate").min = new Date().toISOString().slice(0, 10);
    document.getElementById("chargeRequestId").value = card.dataset.requestId;
    document.getElementById("paymentChargeForm").hidden = card.dataset.status !== "completed";
    const requestMapUrl = new URL("Admin_Service_Locator_Map.php", window.location.href);
    requestMapUrl.searchParams.set("request_id", card.dataset.requestId);
    document.getElementById("openMapRequest").href = requestMapUrl.href;
    detailsDialog.showModal();
  }

  document.getElementById("viewCustomerLocation").addEventListener("click", function () {
    if (!activeRequestCard) return;
    const card = activeRequestCard;
    const latitude = Number(card.dataset.latitude);
    const longitude = Number(card.dataset.longitude);
    const hasCoordinates = card.dataset.latitude !== "" && card.dataset.longitude !== "" &&
      Number.isFinite(latitude) && Number.isFinite(longitude);
    document.getElementById("customerLocationAddress").textContent =
      `Address: ${card.dataset.location || "Not provided"}${card.dataset.landmark ? ` · Landmark: ${card.dataset.landmark}` : ""}`;
    document.getElementById("customerLocationCoordinates").textContent =
      hasCoordinates
        ? `Latitude: ${latitude.toFixed(7)} · Longitude: ${longitude.toFixed(7)}`
        : "This request has no saved map coordinates.";
    const directions = document.getElementById("locationDirections");
    const fullMap = document.getElementById("locationFullMap");
    document.getElementById("adminLocationRequestId").value = card.dataset.requestId;
    document.getElementById("adminLocationAddress").value = card.dataset.location || "";
    document.getElementById("adminLocationLandmark").value = card.dataset.landmark || "";
    if (hasCoordinates) {
      const directionUrl = new URL("https://www.google.com/maps/dir/");
      directionUrl.searchParams.set("api", "1");
      directionUrl.searchParams.set("destination", `${latitude},${longitude}`);
      directions.href = directionUrl.href;
      directions.hidden = false;
      if (!locationMap) {
        locationMap = L.map("customerLocationMap", { zoomControl: true }).setView([latitude, longitude], 16);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap contributors'
        }).addTo(locationMap);
      }
      if (locationMarker) locationMarker.setLatLng([latitude, longitude]);
      else {
        locationMarker = L.marker([latitude, longitude], { draggable: true }).addTo(locationMap);
        locationMarker.on("dragend", () => {
          const point = locationMarker.getLatLng();
          setAdminLocationPoint(point.lat, point.lng);
        });
      }
      locationMap.setView([latitude, longitude], 16);
      setAdminLocationPoint(latitude, longitude);
    } else {
      directions.removeAttribute("href");
      directions.hidden = true;
      if (!locationMap) {
        locationMap = L.map("customerLocationMap", { zoomControl: true }).setView([9.8694, 125.9718], 14);
        L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
          maxZoom: 19,
          attribution: '&copy; OpenStreetMap contributors'
        }).addTo(locationMap);
      }
      if (locationMarker) {
        locationMap.removeLayer(locationMarker);
        locationMarker = null;
      }
      document.getElementById("adminLocationLatitude").value = "";
      document.getElementById("adminLocationLongitude").value = "";
    }
    if (locationMap && !locationMapClickBound) {
      locationMap.on("click", (event) => setAdminLocationPoint(event.latlng.lat, event.latlng.lng));
      locationMapClickBound = true;
    }
    const mapUrl = new URL("Admin_Service_Locator_Map.php", window.location.href);
    mapUrl.searchParams.set("request_id", card.dataset.requestId);
    fullMap.href = mapUrl.href;
    locationDialog.showModal();
    if (locationMap) window.setTimeout(() => locationMap.invalidateSize(), 50);
  });

  function setAdminLocationPoint(latitude, longitude) {
    document.getElementById("adminLocationLatitude").value = String(latitude);
    document.getElementById("adminLocationLongitude").value = String(longitude);
    document.getElementById("customerLocationCoordinates").textContent =
      `Latitude: ${Number(latitude).toFixed(7)} · Longitude: ${Number(longitude).toFixed(7)}`;
    if (locationMarker) locationMarker.setLatLng([latitude, longitude]);
    else {
      locationMarker = L.marker([latitude, longitude], { draggable: true }).addTo(locationMap);
      locationMarker.on("dragend", () => {
        const point = locationMarker.getLatLng();
        setAdminLocationPoint(point.lat, point.lng);
      });
    }
  }

  if (adminLocationForm) {
    adminLocationForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submit = adminLocationForm.querySelector("button[type='submit']");
      if (!document.getElementById("adminLocationLatitude").value ||
          !document.getElementById("adminLocationLongitude").value) {
        document.getElementById("adminLocationUpdateStatus").textContent =
          "Choose the updated point on the map first.";
        return;
      }
      submit.disabled = true;
      try {
        const response = await fetch("../../php/update_service_request_location.php", {
          method: "POST",
          body: new FormData(adminLocationForm),
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "The location update failed.");
        }
        activeRequestCard.dataset.location = document.getElementById("adminLocationAddress").value.trim();
        activeRequestCard.dataset.landmark = document.getElementById("adminLocationLandmark").value.trim();
        activeRequestCard.dataset.latitude = document.getElementById("adminLocationLatitude").value;
        activeRequestCard.dataset.longitude = document.getElementById("adminLocationLongitude").value;
        document.getElementById("customerLocationAddress").textContent =
          `Address: ${activeRequestCard.dataset.location}${activeRequestCard.dataset.landmark ? ` · Landmark: ${activeRequestCard.dataset.landmark}` : ""}`;
        document.getElementById("adminLocationUpdateStatus").textContent = result.message;
        const directionUrl = new URL("https://www.google.com/maps/dir/");
        directionUrl.searchParams.set("api", "1");
        directionUrl.searchParams.set(
          "destination",
          `${activeRequestCard.dataset.latitude},${activeRequestCard.dataset.longitude}`
        );
        document.getElementById("locationDirections").href = directionUrl.href;
      } catch (error) {
        document.getElementById("adminLocationUpdateStatus").textContent =
          error.message || "The location update failed.";
      } finally {
        submit.disabled = false;
      }
    });
  }

  async function loadConversation(passive = false) {
    if (!activeRequestCard) return;
    const requestId = activeRequestCard.dataset.requestId;
    const endpoint = new URL(
      `../../php/get_service_request_messages.php?request_id=${encodeURIComponent(requestId)}&session_context=admin${passive ? "&passive=1" : ""}`,
      window.location.href
    );
    try {
      const response = await fetch(endpoint, { credentials: "same-origin", cache: "no-store" });
      const result = await response.json();
      if (!response.ok || !result.success || !Array.isArray(result.messages)) {
        throw new Error(result.message || "Messages could not be loaded.");
      }
      const list = document.getElementById("conversationMessages");
      list.replaceChildren();
      result.messages.forEach((message) => {
        const item = document.createElement("article");
        item.className = "conversation-message";
        const heading = document.createElement("strong");
        heading.textContent = `${message.full_name} · ${message.sender_role}`;
        const body = document.createElement("p");
        body.textContent = message.message;
        const time = document.createElement("small");
        time.textContent = `${message.created_at}${message.sender_role === "admin" ? (Number(message.is_read) ? " · Read" : " · Sent") : ""}`;
        item.append(heading, body, time);
        list.append(item);
      });
      list.scrollTop = list.scrollHeight;
      document.getElementById("conversationStatus").textContent =
        result.messages.length ? "" : "No messages yet. Send a message to this customer.";
    } catch (error) {
      document.getElementById("conversationStatus").textContent =
        error.message || "Messages could not be loaded.";
    }
  }

  document.getElementById("messageCustomer").addEventListener("click", function () {
    if (!activeRequestCard) return;
    document.getElementById("conversationTitle").textContent =
      `Message Customer · Request #${activeRequestCard.dataset.requestId}`;
    document.getElementById("conversationRequestId").value = activeRequestCard.dataset.requestId;
    conversationDialog.showModal();
    loadConversation();
    conversationTimer = window.setInterval(() => loadConversation(true), 10000);
  });

  if (conversationForm) {
    conversationForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submit = conversationForm.querySelector("button[type='submit']");
      submit.disabled = true;
      try {
        const response = await fetch("../../php/send_service_request_message.php", {
          method: "POST",
          body: new FormData(conversationForm),
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "The message could not be sent.");
        }
        document.getElementById("conversationInput").value = "";
        conversationForm.elements.client_message_id.value = newClientMessageId();
        document.getElementById("conversationStatus").textContent = result.message;
        await loadConversation();
      } catch (error) {
        document.getElementById("conversationStatus").textContent =
          error.message || "The message could not be sent.";
      } finally {
        submit.disabled = false;
      }
    });
  }

  function newClientMessageId() {
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
  }

  function closeConversation() {
    if (conversationTimer) {
      window.clearInterval(conversationTimer);
      conversationTimer = null;
    }
    conversationDialog.close();
  }

  document.querySelectorAll("[data-close-location]").forEach((button) => {
    button.addEventListener("click", () => locationDialog.close());
  });
  document.querySelectorAll("[data-close-conversation]").forEach((button) => {
    button.addEventListener("click", closeConversation);
  });
  locationDialog.addEventListener("click", (event) => {
    if (event.target === locationDialog) locationDialog.close();
  });
  conversationDialog.addEventListener("click", (event) => {
    if (event.target === conversationDialog) closeConversation();
  });

  requestCards.forEach(function (card) {
    card.addEventListener("click", function () {
      showRequestDetails(card);
    });
    card.addEventListener("keydown", function (event) {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        showRequestDetails(card);
      }
    });
  });

  document.querySelectorAll("[data-close-request-details]").forEach(function (button) {
    button.addEventListener("click", function () {
      detailsDialog.close();
    });
  });

  document.querySelector(".request-details-close").addEventListener("click", function () {
    detailsDialog.close();
  });

  detailsDialog.addEventListener("click", function (event) {
    if (event.target === detailsDialog) detailsDialog.close();
  });

  if (statusForm) {
    statusForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const clickedButton = event.submitter;
      const nextStatus = clickedButton ? clickedButton.value : "";
      const requestId = statusRequestId ? statusRequestId.value : "";
      const card = requestCards.find(function (item) {
        return item.dataset.requestId === requestId;
      });

      if (!requestId || !statusTextMap[nextStatus] || !card) {
        window.alert("The selected request or status is invalid. Refresh the page and try again.");
        return;
      }

      const buttons = Array.from(statusForm.querySelectorAll("button[type='submit']"));
      buttons.forEach(function (button) { button.disabled = true; });
      try {
        const formData = new FormData(statusForm);
        formData.set("request_status", nextStatus);
        const endpoint = new URL("../../php/update_status.php", window.location.href).href;
        const response = await fetch(endpoint, {
          method: "POST",
          body: formData,
          credentials: "same-origin",
          headers: { "Accept": "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "The request status could not be updated.");
        }

        updateRequestCard(card, nextStatus);
        window.alert(result.message || "Request status updated successfully.");
      } catch (error) {
        window.alert(error.message || "The request status could not be updated. Please try again.");
      } finally {
        buttons.forEach(function (button) { button.disabled = false; });
      }
    });
  }

  if (scheduleForm) {
    scheduleForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submit = scheduleForm.querySelector("button[type='submit']");
      const feedback = document.getElementById("scheduleUpdateStatus");
      if (!activeRequestCard) {
        feedback.textContent = "Select a service request first.";
        return;
      }

      submit.disabled = true;
      feedback.textContent = "";
      try {
        const response = await fetch("../../php/update_service_request_schedule.php", {
          method: "POST",
          body: new FormData(scheduleForm),
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "The appointment could not be updated.");
        }

        activeRequestCard.dataset.scheduleDate = result.schedule_date;
        activeRequestCard.dataset.scheduleTime = result.schedule_time;
        activeRequestCard.dataset.time = `${result.schedule_date} ${result.schedule_time}`;
        updateRequestCard(activeRequestCard, "confirmed");
        document.getElementById("scheduleDate").value = result.schedule_date;
        document.getElementById("scheduleTime").value = result.schedule_time;
        feedback.textContent = result.message;
      } catch (error) {
        feedback.textContent = error.message || "The appointment could not be updated.";
      } finally {
        submit.disabled = false;
      }
    });
  }

  const paymentChargeForm = document.getElementById("paymentChargeForm");
  if (paymentChargeForm) {
    paymentChargeForm.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submitBtn = paymentChargeForm.querySelector("button[type='submit']");
      if (submitBtn) submitBtn.disabled = true;
      try {
        const endpoint = new URL("../../php/payment_actions.php", window.location.href).href;
        const response = await fetch(endpoint, {
          method: "POST",
          body: new FormData(paymentChargeForm),
          credentials: "same-origin",
          headers: { "Accept": "application/json" }
        });
        const result = await response.json();
        window.alert(result.message || (result.success ? "Final repair amount confirmed." : "Unable to confirm final amount."));
        if (response.ok && result.success) {
          window.location.reload();
        }
      } catch (error) {
        window.alert("Network error while confirming final amount. Please try again.");
      } finally {
        if (submitBtn) submitBtn.disabled = false;
      }
    });
  }

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape" && sidebar.classList.contains("is-open")) setSidebarOpen(false);
  });

  const requestIdFromUrl = new URLSearchParams(window.location.search).get("request_id");
  if (requestIdFromUrl) {
    const requestedCard = requestCards.find((card) => card.dataset.requestId === requestIdFromUrl);
    if (requestedCard) showRequestDetails(requestedCard);
  }
});

/* NOTIFICATION BADGE */
const dashboardBadge = document.getElementById("adminAlertBadge");
let badgeTimer = null;

async function updateDashboardIconBadge() {
  if (!dashboardBadge) return;
  try {
    const endpoint = new URL("../../php/admin_alert_status.php?session_context=admin&passive=1", window.location.href).href;
    const response = await fetch(endpoint, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store"
    });
    if (response.status === 401) {
      if (badgeTimer) {
        clearInterval(badgeTimer);
        badgeTimer = null;
      }
      return;
    }
    if (!response.ok) return;

    const data = await response.json();
    const count = Math.max(0, Number(data.count) || 0);
    dashboardBadge.textContent = count > 99 ? "99+" : String(count);
    dashboardBadge.hidden = count === 0;
    dashboardBadge.style.display = count === 0 ? "none" : "inline-flex";
  } catch (error) {
    console.error("Dashboard badge error:", error);
  }
}

updateDashboardIconBadge();
badgeTimer = setInterval(updateDashboardIconBadge, 3000);