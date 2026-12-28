
(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("requestSearch");
  const clearSearch = document.getElementById("clearSearch");
  const rows = [...document.querySelectorAll("#requestRows tr")];
  const tableFrame = document.querySelector(".requests-table-frame");
  const noRequests = document.getElementById("noRequests");
  const requestCount = document.getElementById("requestCount");
  const customerAlertBadge = document.getElementById("customerAlertBadge");

  if (
    !sidebar ||
    !menuToggle ||
    !searchInput ||
    !clearSearch ||
    !tableFrame ||
    !noRequests ||
    !requestCount
  ) {
    throw new Error("Repair Requests page is missing required controls.");
  }

  function setMenuOpen(isOpen) {
    sidebar.classList.toggle("is-open", isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
    menuToggle.setAttribute("aria-label", isOpen ? "Close customer menu" : "Open customer menu");
  }

  menuToggle.addEventListener("click", () => {
    setMenuOpen(!sidebar.classList.contains("is-open"));
  });

  sidebar.addEventListener("click", (event) => {
    if (event.target.closest("a")) setMenuOpen(false);
  });

  document.addEventListener("click", (event) => {
    if (
      sidebar.classList.contains("is-open") &&
      !sidebar.contains(event.target) &&
      !menuToggle.contains(event.target)
    ) {
      setMenuOpen(false);
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar.classList.contains("is-open")) {
      setMenuOpen(false);
      menuToggle.focus();
    }
  });

  function filterRequests() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;

    rows.forEach((row) => {
      const matches = !query || row.textContent.toLocaleLowerCase().includes(query);
      row.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    noRequests.hidden = visibleCount > 0;
    noRequests.textContent = query
      ? "No repair requests match your search."
      : "You have not submitted any service requests yet.";
    requestCount.textContent =
      `${visibleCount} ${visibleCount === 1 ? "request" : "requests"}`;
    clearSearch.hidden = query.length === 0;
  }

  searchInput.addEventListener("input", filterRequests);
  clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    filterRequests();
    searchInput.focus();
  });

  const locationDialog = document.getElementById("myLocationDialog");
  const conversationDialog = document.getElementById("myConversationDialog");
  const reviewDialog = document.getElementById("serviceReviewDialog");
  const requestStatusDialog = document.getElementById("requestStatusDialog");
  const correctionForm = document.getElementById("locationCorrectionForm");
  const conversationForm = document.getElementById("myConversationForm");
  const reviewForm = document.getElementById("serviceReviewForm");
  const ratingFeedback = document.getElementById("ratingFeedback");

if (reviewForm && ratingFeedback) {
  reviewForm.querySelectorAll('input[name="rating"]').forEach((star) => {
    star.addEventListener("change", () => {
      const rating = Number(star.value);

      ratingFeedback.textContent =
        `${rating} out of 5 stars selected.`;

      ratingFeedback.classList.add("has-rating");
    });
  });

  if (ratingFeedback) {
  ratingFeedback.textContent = "Choose your rating";
  ratingFeedback.classList.remove("has-rating");
}
}
  let selectedRequestRow = null;
  let reviewRequestRow = null;
  let requestMap = null;
  let requestMarker = null;
  let conversationTimer = null;



  // STAR RATING FUNCTIONALITY
const reviewStarRating = document.getElementById("reviewStarRating");
const reviewRatingInput = document.getElementById("reviewRating");
const reviewRatingText = document.getElementById("reviewRatingText");

if (reviewStarRating && reviewRatingInput) {
  reviewStarRating.addEventListener("click", (event) => {
    const star = event.target.closest("[data-rating-value]");
    if (!star) return;

    const rating = Number(star.dataset.ratingValue);

    reviewRatingInput.value = String(rating);

    reviewStarRating.querySelectorAll(".review-star").forEach((button) => {
      const value = Number(button.dataset.ratingValue);
      button.classList.toggle("is-selected", value <= rating);
      button.setAttribute("aria-pressed", String(value === rating));
    });

    if (reviewRatingText) {
      reviewRatingText.textContent =
        `${rating} out of 5 stars selected`;
    }
  });
}

function resetReviewStars() {
  if (reviewRatingInput) reviewRatingInput.value = "";

  if (reviewStarRating) {
    reviewStarRating.querySelectorAll(".review-star").forEach((button) => {
      button.classList.remove("is-selected");
      button.setAttribute("aria-pressed", "false");
    });
  }

  if (reviewRatingText) {
    reviewRatingText.textContent = "Choose your rating";
  }
}



  function showCoordinate(lat, lng) {
    document.getElementById("correctedLatitude").value = String(lat);
    document.getElementById("correctedLongitude").value = String(lng);
    document.getElementById("myLocationCoordinates").textContent =
      `Latitude: ${Number(lat).toFixed(7)} · Longitude: ${Number(lng).toFixed(7)}`;
    if (requestMarker) requestMarker.setLatLng([lat, lng]);
    else {
      requestMarker = L.marker([lat, lng], { draggable: true }).addTo(requestMap);
      requestMarker.on("dragend", () => {
        const point = requestMarker.getLatLng();
        showCoordinate(point.lat, point.lng);
      });
    }
    requestMap.setView([lat, lng], Math.max(requestMap.getZoom(), 16));
  }

  function openLocation(row) {
    selectedRequestRow = row;
    const latitude = Number(row.dataset.latitude);
    const longitude = Number(row.dataset.longitude);
    const hasCoordinates = row.dataset.latitude !== "" && row.dataset.longitude !== "" &&
      Number.isFinite(latitude) && Number.isFinite(longitude);
    const isPending = row.dataset.status === "pending";
    document.getElementById("myLocationTitle").textContent =
      `My Service Location · Request #${row.dataset.requestId}`;
    document.getElementById("myLocationAddress").textContent =
      `Address: ${row.dataset.location || "Not provided"}${row.dataset.landmark ? ` · Landmark: ${row.dataset.landmark}` : ""}`;
    document.getElementById("locationRequestId").value = row.dataset.requestId;
    document.getElementById("correctedAddress").value = row.dataset.location || "";
    document.getElementById("correctedLandmark").value = row.dataset.landmark || "";
    document.getElementById("locationCorrectionMessage").textContent = "";
    correctionForm.hidden = !isPending;
    document.getElementById("locationCorrectionRestriction").hidden = isPending;
    const directions = document.getElementById("myLocationDirections");
    if (hasCoordinates) {
      const directionUrl = new URL("https://www.google.com/maps/dir/");
      directionUrl.searchParams.set("api", "1");
      directionUrl.searchParams.set("destination", `${latitude},${longitude}`);
      directions.href = directionUrl.href;
    } else {
      directions.removeAttribute("href");
      document.getElementById("myLocationCoordinates").textContent =
        "No map coordinates have been saved for this request.";
    }

    if (!requestMap) {
      requestMap = L.map("myRequestMap").setView([9.8694, 125.9718], 14);
      L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 19,
        attribution: "&copy; OpenStreetMap contributors"
      }).addTo(requestMap);
      requestMap.on("click", (event) => showCoordinate(event.latlng.lat, event.latlng.lng));
    }
    if (requestMarker) {
      requestMap.removeLayer(requestMarker);
      requestMarker = null;
    }
    if (hasCoordinates) showCoordinate(latitude, longitude);
    else {
      document.getElementById("correctedLatitude").value = "";
      document.getElementById("correctedLongitude").value = "";
      requestMap.setView([9.8694, 125.9718], 14);
    }
    locationDialog.showModal();
    window.setTimeout(() => requestMap.invalidateSize(), 50);
  }

  document.addEventListener("click", (event) => {
    const row = event.target.closest("tr[data-request-id]");
    if (!row) return;
    if (event.target.closest("[data-view-request-location]")) {
      event.preventDefault();
      openLocation(row);
    
    } else if (event.target.closest("[data-view-request-status]")) {
      event.preventDefault();

      if (!requestStatusDialog) {
        console.error("Request Status Modal was not found in the PHP page.");
        return;
      }

      const status = (row.dataset.status || "pending").toLowerCase();

      const statusMessages = {
        pending: "Your service request is waiting for the administrator to review and respond.",
        accepted: "The administrator has accepted your service request.",
        confirmed: "Your service appointment has been confirmed.",
        processing: "Your service request is currently being processed.",
        ongoing: "The repair or service work on your vehicle is currently in progress.",
        completed: "Your service request has been completed. Thank you for choosing Auto Assist!",
        canceled: "This service request has been canceled. Please contact the administrator if you need assistance."
      };

      document.getElementById("statusModalRequestNumber").textContent =
        `Request #${row.dataset.requestId}`;

      document.getElementById("statusModalBadge").textContent =
        status.charAt(0).toUpperCase() + status.slice(1);

      document.getElementById("statusModalBadge").className =
        `request-status-badge status-${status}`;

      document.getElementById("statusModalHeading").textContent =
        `Your request is currently ${status}.`;

      document.getElementById("statusModalDescription").textContent =
        statusMessages[status] || "Please contact the administrator for more information.";

      requestStatusDialog.showModal();
 } 
    
    
    else if (event.target.closest("[data-message-admin]")) {
      event.preventDefault();
      selectedRequestRow = row;
      document.getElementById("myConversationTitle").textContent =
        `Message Admin · Request #${row.dataset.requestId}`;
      document.getElementById("myConversationRequestId").value = row.dataset.requestId;
      conversationDialog.showModal();
      loadConversation();
      conversationTimer = window.setInterval(() => loadConversation(true), 10000);
    } else if (event.target.closest("[data-write-review]")) {
      event.preventDefault();
      if (row.dataset.status !== "completed") return;
      reviewRequestRow = row;
      document.getElementById("reviewRequestId").value = row.dataset.requestId;
      document.getElementById("serviceReviewTitle").textContent =
        `Review Completed Service · Request #${row.dataset.requestId}`;
      document.getElementById("serviceReviewStatus").textContent = "";
    resetReviewStars();
document.getElementById("reviewComments").value = "";
      reviewForm.hidden = false;
      reviewDialog.showModal();
    }
  });


  // REQUEST STATUS MODAL CLOSE BUTTONS
  const closeStatusButton = document.getElementById("closeRequestStatus");
  const closeStatusFooter = document.getElementById("closeRequestStatusFooter");

  if (closeStatusButton) {
    closeStatusButton.addEventListener("click", () => {
      requestStatusDialog.close();
    });
  }

  if (closeStatusFooter) {
    closeStatusFooter.addEventListener("click", () => {
      requestStatusDialog.close();
    });
  }

  if (requestStatusDialog) {
    requestStatusDialog.addEventListener("click", (event) => {
      if (event.target === requestStatusDialog) {
        requestStatusDialog.close();
      }
    });
  }




  if (correctionForm) {
    correctionForm.addEventListener("submit", async (event) => {
      event.preventDefault();
      const submit = correctionForm.querySelector("button[type='submit']");
      if (!document.getElementById("correctedLatitude").value ||
          !document.getElementById("correctedLongitude").value) {
        document.getElementById("locationCorrectionMessage").textContent =
          "Select or drag the marker to the corrected map location.";
        return;
      }
      submit.disabled = true;
      try {
        const response = await fetch("../../php/update_service_request_location.php", {
          method: "POST",
          body: new FormData(correctionForm),
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || "Location update failed.");
        selectedRequestRow.dataset.location = document.getElementById("correctedAddress").value.trim();
        selectedRequestRow.dataset.landmark = document.getElementById("correctedLandmark").value.trim();
        selectedRequestRow.dataset.latitude = document.getElementById("correctedLatitude").value;
        selectedRequestRow.dataset.longitude = document.getElementById("correctedLongitude").value;
        document.getElementById("locationCorrectionMessage").textContent = result.message;
        document.getElementById("myLocationAddress").textContent =
          `Address: ${selectedRequestRow.dataset.location}${selectedRequestRow.dataset.landmark ? ` · Landmark: ${selectedRequestRow.dataset.landmark}` : ""}`;
        const directionUrl = new URL("https://www.google.com/maps/dir/");
        directionUrl.searchParams.set("api", "1");
        directionUrl.searchParams.set("destination", `${selectedRequestRow.dataset.latitude},${selectedRequestRow.dataset.longitude}`);
        document.getElementById("myLocationDirections").href = directionUrl.href;
      } catch (error) {
        document.getElementById("locationCorrectionMessage").textContent =
          error.message || "Location update failed.";
      } finally {
        submit.disabled = false;
      }
    });
  }

  async function loadConversation(passive = false) {
    if (!selectedRequestRow) return;
    try {
      const endpoint = `../../php/get_service_request_messages.php?request_id=${encodeURIComponent(selectedRequestRow.dataset.requestId)}&session_context=customer${passive ? "&passive=1" : ""}`;
      const response = await fetch(endpoint, { credentials: "same-origin", cache: "no-store" });
      const result = await response.json();
      if (!response.ok || !result.success || !Array.isArray(result.messages)) {
        throw new Error(result.message || "Messages could not be loaded.");
      }
      const list = document.getElementById("myConversationMessages");
      list.replaceChildren();
      result.messages.forEach((message) => {
        const item = document.createElement("article");
        item.className = "customer-conversation-message";
        const heading = document.createElement("strong");
        heading.textContent = `${message.full_name} · ${message.sender_role}`;
        const body = document.createElement("p");
        body.textContent = message.message;
        const time = document.createElement("small");
        time.textContent = `${message.created_at}${message.sender_role === "customer" ? (Number(message.is_read) ? " · Read" : " · Sent") : ""}`;
        item.append(heading, body, time);
        list.append(item);
      });
      list.scrollTop = list.scrollHeight;
      document.getElementById("myConversationStatus").textContent =
        result.messages.length ? "" : "No messages yet. Send a message to the admin.";
      refreshCustomerBadge();
    } catch (error) {
      document.getElementById("myConversationStatus").textContent =
        error.message || "Messages could not be loaded.";
    }
  }

  if (conversationForm) {
    conversationForm.addEventListener("submit", async (event) => {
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
        if (!response.ok || !result.success) throw new Error(result.message || "The message could not be sent.");
        document.getElementById("myConversationInput").value = "";
        conversationForm.elements.client_message_id.value = newClientMessageId();
        document.getElementById("myConversationStatus").textContent = result.message;
        await loadConversation();
      } catch (error) {
        document.getElementById("myConversationStatus").textContent =
          error.message || "The message could not be sent.";
      } finally {
        submit.disabled = false;
      }
    });
  }

  if (reviewForm) {
    reviewForm.addEventListener("submit", async (event) => {
      event.preventDefault();
const selectedRating = reviewForm.querySelector(
  'input[name="rating"]:checked'
);

if (!selectedRating) {
  document.getElementById("serviceReviewStatus").textContent =
    "Please choose a star rating before submitting your review.";
  return;
}
      const submit = reviewForm.querySelector("button[type='submit']");
      const status = document.getElementById("serviceReviewStatus");
      submit.disabled = true;
      try {
        const response = await fetch("../../php/submit_service_review.php", {
          method: "POST",
          body: new FormData(reviewForm),
          credentials: "same-origin",
          headers: { Accept: "application/json" }
        });
        const result = await response.json();
        if (!response.ok || !result.success) {
          throw new Error(result.message || "Your review could not be saved.");
        }

        const actions = reviewRequestRow.querySelector(".request-row-actions");
        const reviewButton = actions.querySelector("[data-write-review]");
        if (reviewButton) reviewButton.remove();
        const reviewSummary = document.createElement("span");
        reviewSummary.textContent = `${result.rating}/5 stars · Review submitted`;
        actions.append(reviewSummary);
        reviewForm.hidden = true;
        status.textContent = result.message;
      } catch (error) {
        status.textContent = error.message || "Your review could not be saved.";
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

  let customerBadgeTimer = null;
  async function refreshCustomerBadge() {
    if (!customerAlertBadge) return;
    try {
      const response = await fetch(
        "../../php/customer_alert_status.php?session_context=customer&passive=1",
        { credentials: "same-origin", cache: "no-store" }
      );
      if (response.status === 401) {
        if (customerBadgeTimer) window.clearInterval(customerBadgeTimer);
        customerBadgeTimer = null;
        return;
      }
      const result = await response.json();
      if (!response.ok || !result.success) return;
      const count = Math.max(0, Number(result.count) || 0);
      customerAlertBadge.textContent = count > 99 ? "99+" : String(count);
      customerAlertBadge.hidden = count === 0;
      customerAlertBadge.style.display = count === 0 ? "none" : "inline-flex";
    } catch (error) {
      console.error("Unable to refresh customer notification badge:", error);
    }
  }

  document.querySelectorAll("[data-close-request-dialog]").forEach((button) => {
    button.addEventListener("click", () => locationDialog.close());
  });
  document.querySelectorAll("[data-close-conversation]").forEach((button) => {
    button.addEventListener("click", () => {
      if (conversationTimer) window.clearInterval(conversationTimer);
      conversationTimer = null;
      conversationDialog.close();
    });
    document.querySelectorAll("[data-close-review]").forEach((button) => {
      button.addEventListener("click", () => reviewDialog.close());
    });
  });
  locationDialog.addEventListener("click", (event) => {
    if (event.target === locationDialog) locationDialog.close();
  });
  conversationDialog.addEventListener("click", (event) => {
    if (event.target === conversationDialog) {
      if (conversationTimer) window.clearInterval(conversationTimer);
      conversationTimer = null;
      conversationDialog.close();
    }
  });
  reviewDialog.addEventListener("click", (event) => {
    if (event.target === reviewDialog) reviewDialog.close();
  });

  filterRequests();
  refreshCustomerBadge();
  customerBadgeTimer = window.setInterval(refreshCustomerBadge, 10000);
})();
