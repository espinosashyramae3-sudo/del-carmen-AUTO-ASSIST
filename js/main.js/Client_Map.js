(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const mapSearch = document.getElementById("mapSearch");
  const mapCanvas = document.getElementById("mapLayer");
  const mapStatus = document.getElementById("mapStatus");
  const noResults = document.getElementById("mapNoResults");
  const shopDialog = document.getElementById("shopDialog");
  const shopDialogTitle = document.getElementById("shopDialogTitle");
  const shopLocationStatus = document.getElementById("shopLocationStatus");
  const shopLocationAddress = document.getElementById("shopLocationAddress");
  const shopDescription = document.getElementById("shopDescription");
  const shopServicesTitle = document.getElementById("shopServicesTitle");




  const shopServiceList = document.getElementById("shopServiceList");
  const shopPrices = document.getElementById("shopPrices");
  const assessmentDialog = document.getElementById("assessmentDialog");
  const assessmentForm = document.getElementById("assessmentForm");
  const assessmentPreview = document.getElementById("assessmentPreview");
  const assessmentSummary = document.getElementById("assessmentSummary");
  const assessmentShop = document.getElementById("assessmentShop");
  const assessmentService = document.getElementById("assessmentService");
  const locateButton = document.getElementById("locateMe");
  const useCurrentLocationButton = document.getElementById("useCurrentLocation");
  const locationAddress = document.getElementById("breakdownAddress");
  const locationLandmark = document.getElementById("breakdownLandmark");
  const selectedLatitude = document.getElementById("selectedLatitude");
  const selectedLongitude = document.getElementById("selectedLongitude");
  const confirmLocationButton = document.getElementById("confirmBreakdownLocation");
  const locationConfirmation = document.getElementById("locationConfirmation");
  const sendLocationToBooking = document.getElementById("sendLocationToBooking");
  const locationReviewDialog = document.getElementById("locationReviewDialog");
  const assessmentLatitude = document.getElementById("assessmentLatitude");
  const assessmentLongitude = document.getElementById("assessmentLongitude");
  const assessmentLocation = document.getElementById("assessmentLocation");
  const assessmentLandmark = document.getElementById("assessmentLandmark");

  if (!mapCanvas || !confirmLocationButton || !locationAddress || !locationConfirmation) {
    console.error("Service locator map is missing core map or breakdown location elements.");
    return;
  }
  const bookingCustomerId = mapCanvas.dataset.customerId;
  if (!/^\d+$/.test(bookingCustomerId || "")) {
    console.error("Service locator map is missing the authenticated customer context.");
    return;
  }
  const bookingLocationKey = `customerBookingLocation:${bookingCustomerId}`;

  function setMenuOpen(isOpen) {
    sidebar.classList.toggle("is-open", isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
    menuToggle.setAttribute(
      "aria-label",
      isOpen ? "Close dashboard menu" : "Open dashboard menu"
    );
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

  function setMapStatus(message) {
    mapStatus.textContent = message;
    mapStatus.hidden = !message;
  }

  if (!window.L) {
    setMapStatus("The interactive map could not load. Check your internet connection and reload this page.");
    console.error("Leaflet failed to load; the service locator map is unavailable.");
    return;
  }

  const serviceLocation = [9.8686509, 125.9697828];
  const campusLocation = [9.8731, 125.9683];
  const initialMapZoom = 15;
  const repairServices = [
    "Oil change",
    "Engine inspection",
    "Brake service",
    "Tire service",
    "Battery service",
    "Clutch inspection",
    "General maintenance",
    "Roadside assistance",
    "Other / not sure"
  ];
  const shops = [
    {
      id: "auto-assist",
      name: "Del Carmen Poblacion Auto Assist",
      label: "Auto Assist",
      location: serviceLocation,
      address: "Poblacion, Del Carmen, Siargao, Surigao del Norte, Philippines",
      status: "Approximate service area",
      isSample: false,
      services: repairServices.slice(0, -1),
      description: "This listing identifies an approximate service area, not a verified storefront. Confirm service capability, availability, exact meeting point, and travel fees with the service team before traveling."
    },
    {
      id: "sample-motorcycle",
      name: "Poblacion Motorcycle Repair (Sample)",
      label: "Moto Repair · sample",
      location: [9.8712, 125.9655],
      address: "Approximate sample point in Poblacion, Del Carmen",
      status: "Sample listing — not verified",
      isSample: true,
      services: ["Oil change", "Engine inspection", "Brake service", "Clutch inspection"],
      description: "Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services."
    },
    {
      id: "sample-tire-battery",
      name: "Del Carmen Tire & Battery Shop (Sample)",
      label: "Tire Shop · sample",
      location: [9.8662, 125.974],
      address: "Approximate sample point in Poblacion, Del Carmen",
      status: "Sample listing — not verified",
      isSample: true,
      services: ["Tire service", "Battery service", "Roadside assistance"],
      description: "Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services."
    },
    {
      id: "sample-tricycle",
      name: "Siargao Tricycle Service Center (Sample)",
      label: "Tricycle · sample",
      location: [9.8648, 125.966],
      address: "Approximate sample point in Poblacion, Del Carmen",
      status: "Sample listing — not verified",
      isSample: true,
      services: ["Engine inspection", "Brake service", "Clutch inspection", "General maintenance"],
      description: "Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services."
    },
    {
      id: "sample-roadside",
      name: "Island Roadside Auto Care (Sample)",
      label: "Roadside · sample",
      location: [9.8721, 125.975],
      address: "Approximate sample point in Poblacion, Del Carmen",
      status: "Sample listing — not verified",
      isSample: true,
      services: ["Engine inspection", "Tire service", "Battery service", "Roadside assistance"],
      description: "Illustrative shop name and approximate map point for this demo. This is not a verified business; do not travel there or rely on its listed services."
    }
  ];
  const shopById = new Map(shops.map((shop) => [shop.id, shop]));
  const map = L.map(mapCanvas, {
    zoomControl: false,
    minZoom: 3,
    maxZoom: 19
  });

  const tileLayer = L.tileLayer(
    "https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png",
    {
      maxZoom: 19,
      attribution:
        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }
  ).addTo(map);
  tileLayer.on("tileerror", (event) => {
    setMapStatus("Real map tiles could not be loaded. Check your internet connection and reload this page.");
    console.error("An OpenStreetMap tile failed to load.", event.error);
  });

  function showInitialMapView() {
    map.invalidateSize({ pan: false });
    map.setView(serviceLocation, initialMapZoom, {
      animate: false
    });
  }

  showInitialMapView();



  
  showInitialMapView();

  window.requestAnimationFrame(() => {
    map.invalidateSize({ pan: false });
  });




  const markerSvg =
    '<svg viewBox="0 0 40 50" aria-hidden="true"><path d="M20 49S2 28 2 18a18 18 0 1 1 36 0c0 10-18 31-18 31Z" fill="currentColor" stroke="#fff" stroke-width="2"/><circle cx="20" cy="18" r="6" fill="#fff"/></svg>';

  function markerIcon(label, type) {
    const userClass = type === "user" ? " map-pin-label--user" : "";
    return L.divIcon({
      className: "map-marker-icon",
      html:
        `<span class="map-pin map-pin--${type}">${markerSvg}` +
        `<span class="map-pin-label${userClass}">${label}</span></span>`,
      iconSize: [150, 54],
      iconAnchor: [20, 49],
      popupAnchor: [0, -48]
    });
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, (character) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;"
    })[character]);
  }

  function shopPopup(shop) {
    const availability = shop.isSample
      ? "Sample listing only; business and availability are not verified."
      : "This is an approximate service area, not a verified storefront. Confirm availability before traveling.";
    return (
      `<div class="shop-popup"><h3>${escapeHtml(shop.name)}</h3>` +
      `<p>${escapeHtml(shop.status)}: ${escapeHtml(shop.address)}.</p>` +
      `<p>${availability}</p>` +
      `<button type="button" data-open-shop-details data-shop-id="${escapeHtml(shop.id)}">View location and services</button></div>`
    );
  }

  let activeShopId = shops[0].id;
  function showShopDetails(shopId) {
    const shop = shopById.get(shopId);
    if (!shop) return;
    activeShopId = shop.id;
    shopDialogTitle.textContent = shop.name;
    shopLocationStatus.textContent = shop.status;
    shopLocationAddress.textContent = shop.address;
    shopDescription.textContent = shop.description;
    shopServicesTitle.textContent = shop.isSample
      ? "Example services (not verified)"
      : "Common services to ask about";
    shopServiceList.replaceChildren();
    for (const service of shop.services) {
      const item = document.createElement("li");
      const name = document.createElement("span");
      const details = document.createElement("small");
      name.textContent = service;
      details.textContent = shop.isSample
        ? "Example service only; contact a verified provider to confirm."
        : "Ask the service team to confirm availability, scope, and price.";
      item.append(name, details);
      shopServiceList.append(item);
    }shopPrices.hidden = shop.isSample;

// Display mechanics only for the actual Auto Assist shop.
const staffSection = document.getElementById("shopStaffSection");
const staffList = document.getElementById("shopStaffList");

if (staffSection && staffList) {

    if (shop.id === "auto-assist") {

        staffSection.hidden = false;

        staffList.innerHTML =
            "<li>Loading available mechanics...</li>";

        displayAvailableMechanics();

    } else {

        staffSection.hidden = true;

        staffList.innerHTML = "";

    }
}

if (!shopDialog.open) {
    shopDialog.showModal();
}
  }

  const locations = [];
  const shopMarkers = new Map();
  for (const shop of shops) {
    const marker = L.marker(shop.location, {
      icon: markerIcon(shop.label, "shop"),
      title: shop.name,
      alt: shop.name
    }).addTo(map);
    marker.bindPopup(shopPopup(shop));
    marker.on("click", () => {
      activeShopId = shop.id;
    });
    shopMarkers.set(shop.id, marker);
    locations.push({
      layer: marker,
      search: `${shop.name} ${shop.address} ${shop.services.join(" ")} ${shop.isSample ? "sample" : "auto assist"} repair service poblacion`.toLocaleLowerCase()
    });
  }

  const requestMarkers = new Map();
  async function refreshCustomerRequestMarkers() {
    try {
      const response = await fetch(
        "../../php/get_customer_service_locations.php?session_context=customer&passive=1",
        { credentials: "same-origin", cache: "no-store" }
      );
      const result = await response.json();
      if (!response.ok || !result.success || !Array.isArray(result.locations)) {
        throw new Error(result.message || "Saved service locations could not be loaded.");
      }

      for (const request of result.locations) {
        const latitude = Number(request.latitude);
        const longitude = Number(request.longitude);
        if (!Number.isFinite(latitude) || !Number.isFinite(longitude) ||
            latitude < -90 || latitude > 90 || longitude < -180 || longitude > 180) {
          continue;
        }

        const requestId = String(request.request_id);
        const title = `My request #${requestId}`;
        const status = String(request.request_status || "pending");
        const address = String(request.service_location || "Address not provided");
        const service = String(request.requested_service || "Service request");
        const popup = `<div class="shop-popup"><h3>${escapeHtml(title)}</h3>` +
          `<p>Status: ${escapeHtml(status)}</p><p>Service: ${escapeHtml(service)}</p>` +
          `<p>Location: ${escapeHtml(address)}</p></div>`;
        let markerEntry = requestMarkers.get(requestId);
        if (!markerEntry) {
          const marker = L.marker([latitude, longitude], {
            icon: markerIcon(title, "request"),
            title,
            alt: `Saved service location for request ${requestId}`
          });
          markerEntry = { layer: marker, search: "" };
          requestMarkers.set(requestId, markerEntry);
          locations.push(markerEntry);
        } else {
          markerEntry.layer.setLatLng([latitude, longitude]);
        }

        markerEntry.search = [
          title, request.full_name, service, status, address,
          request.location_landmark, request.vehicle_type, request.vehicle_brand,
          request.vehicle_model, request.problem_description
        ].filter(Boolean).join(" ").toLocaleLowerCase();
        markerEntry.layer.bindPopup(popup);
        const searchTerms = mapSearch.value.trim().toLocaleLowerCase().split(/\s+/).filter(Boolean);
        if (searchTerms.every((term) => markerEntry.search.includes(term))) {
          markerEntry.layer.addTo(map);
        } else if (map.hasLayer(markerEntry.layer)) {
          map.removeLayer(markerEntry.layer);
        }
      }
    } catch (error) {
      setMapStatus(error.message || "Saved service locations could not be loaded.");
      console.error("Unable to refresh customer service request locations:", error);
    }
  }

  refreshCustomerRequestMarkers();
  window.setInterval(refreshCustomerRequestMarkers, 30000);

  const serviceArea = L.circle(serviceLocation, {
    radius: 500,
    color: "#087c74",
    weight: 2,
    fillColor: "#1aa58f",
    fillOpacity: 0.2
  }).addTo(map);
  serviceArea.bindPopup(shopPopup(shops[0]));
  locations[0].layer = L.featureGroup([serviceArea, shopMarkers.get(shops[0].id)]).addTo(map);

  const campusMarker = L.marker(campusLocation, {
    icon: markerIcon("SNSU · sample", "user"),
    title: "SNSU Del Carmen Campus sample location",
    alt: "Approximate sample location near SNSU Del Carmen Campus"
  }).addTo(map);
  campusMarker.bindPopup(
    '<div class="shop-popup"><h3>SNSU Del Carmen Campus</h3>' +
    "<p>Approximate sample point near the campus in Del Carmen, Siargao.</p>" +
    "<p>This is a map example, not your live device location. Campus marker placement is approximate; tap Show my current location to see your actual position.</p></div>"
  );

  let userMarker = null;
  let selectedCoordinates = null;
  let locationConfirmed = false;

  function updateSelectedLocation(latitude, longitude, zoomMap) {
    selectedCoordinates = { latitude, longitude };
    locationConfirmed = false;
    confirmLocationButton.disabled = false;
    sendLocationToBooking.hidden = true;
    selectedLatitude.textContent = latitude.toFixed(7);
    selectedLongitude.textContent = longitude.toFixed(7);
    locationConfirmation.textContent =
      "Location selected. Enter the address and confirm it before submitting.";

    if (userMarker) {
      userMarker.setLatLng([latitude, longitude]);
    } else {
      userMarker = L.marker([latitude, longitude], {
        icon: markerIcon("Breakdown location", "user"),
        title: "Selected vehicle breakdown location",
        alt: "Selected breakdown location",
        draggable: true
      }).addTo(map);
      userMarker.on("dragend", () => {
        const point = userMarker.getLatLng();
        updateSelectedLocation(point.lat, point.lng, false);
      });
    }

    if (zoomMap) map.setView([latitude, longitude], Math.max(map.getZoom(), 16));
    setMapStatus("");
  }

  map.on("click", (event) => {
    updateSelectedLocation(event.latlng.lat, event.latlng.lng, false);
  });







  async function confirmSelectedLocation() {
    if (!selectedCoordinates) {
      locationConfirmation.textContent =
        "Please select a location on the map first.";
      return;
    }

    const address = locationAddress.value.trim();
    const landmark = locationLandmark.value.trim();

    if (!address) {
      locationConfirmation.textContent =
        "Please enter your breakdown address first.";
      locationAddress.focus();
      return;
    }

    if (confirmLocationButton.disabled) return;

    const csrfInput = document.querySelector(
      '#assessmentForm input[name="csrf_token"]'
    );

    if (!csrfInput || !csrfInput.value) {
      locationConfirmation.textContent =
        "Security token is missing. Please refresh the page.";
      return;
    }

    const formData = new FormData();

    formData.append("address", address);
    formData.append("landmark", landmark);
    formData.append("latitude", String(selectedCoordinates.latitude));
    formData.append("longitude", String(selectedCoordinates.longitude));
    formData.append("csrf_token", csrfInput.value);
    formData.append("session_context", "customer");

    confirmLocationButton.disabled = true;
    confirmLocationButton.textContent = "Confirming...";

    locationConfirmation.textContent =
      "Saving your location and notifying the administrator...";

    try {
      const response = await fetch(
        "../../php/confirm_location.php",
        {
          method: "POST",
          body: formData,
          credentials: "same-origin",
          headers: {
            "Accept": "application/json"
          }
        }
      );

      const responseText = await response.text();

      console.log("PHP HTTP Status:", response.status);
      console.log("PHP Response:", responseText);

      let result;

      try {
        result = JSON.parse(responseText);
      } catch {
        throw new Error(
          "The server returned an invalid response. Check your PHP file and server logs."
        );
      }

      if (!response.ok || !result.success) {
        throw new Error(
          result.message || "Unable to confirm location."
        );
      }

      // Mark the location as confirmed only after PHP succeeds.
      locationConfirmed = true;

      locationConfirmation.textContent =
        "SUCCESS! Your location has been saved and the administrator has been notified.";

      if (new URLSearchParams(window.location.search).has("booking")) {
        localStorage.setItem(bookingLocationKey, JSON.stringify({
          latitude: selectedCoordinates.latitude,
          longitude: selectedCoordinates.longitude,
          address,
          landmark,
          savedAt: Date.now()
        }));
        window.location.assign("Client_Home.php?booking_return=1");
        return;
      }

      sendLocationToBooking.hidden =
        !new URLSearchParams(window.location.search).has("booking");

      const reviewAddress =
        document.getElementById("reviewLocationAddress");

      const reviewLandmark =
        document.getElementById("reviewLocationLandmark");

      const reviewCoordinates =
        document.getElementById("reviewLocationCoordinates");

      if (reviewAddress) {
        reviewAddress.textContent = address;
      }

      if (reviewLandmark) {
        reviewLandmark.textContent = landmark || "Not provided";
      }

      if (reviewCoordinates) {
        reviewCoordinates.textContent =
          `${selectedCoordinates.latitude.toFixed(7)}, ` +
          `${selectedCoordinates.longitude.toFixed(7)}`;
      }

      locationConfirmation.dataset.locationId =
        result.locationId;

      if (locationReviewDialog) {
        locationReviewDialog.showModal();
      }

      console.log(
        "Location confirmed. Admin notifications created:",
        result.adminNotifications
      );

    } catch (error) {
      locationConfirmed = false;

      locationConfirmation.textContent =
        error.message || "Unable to send your location.";

      console.error("Location confirmation error:", error);

    } finally {
      confirmLocationButton.disabled = false;
      confirmLocationButton.textContent = "Confirm Location";
    }
  }

  // Only ONE click listener is needed.
  confirmLocationButton.addEventListener(
    "click",
    confirmSelectedLocation
  );












  sendLocationToBooking.addEventListener("click", () => {
    if (!locationConfirmed || !selectedCoordinates) {
      locationConfirmation.textContent = "Confirm the selected location before attaching it to your booking.";
      return;
    }
    localStorage.setItem(bookingLocationKey, JSON.stringify({
      latitude: selectedCoordinates.latitude,
      longitude: selectedCoordinates.longitude,
      address: locationAddress.value.trim(),
      landmark: locationLandmark.value.trim(),
      savedAt: Date.now()
    }));
    locationConfirmation.textContent = "Location attached to your booking. Return to the booking tab to review and submit.";
  });
  locationAddress.addEventListener("input", () => {
    if (locationConfirmed) {
      locationConfirmed = false;
      locationConfirmation.textContent = "Address changed. Confirm the location again before submitting.";
      sendLocationToBooking.hidden = true;
    }
  });
  locationLandmark.addEventListener("input", () => {
    if (locationConfirmed) {
      locationConfirmed = false;
      locationConfirmation.textContent = "Landmark changed. Confirm the location again before submitting.";
      sendLocationToBooking.hidden = true;
    }
  });
  assessmentLocation.addEventListener("input", () => {
    locationAddress.value = assessmentLocation.value;
    locationConfirmed = false;
    sendLocationToBooking.hidden = true;
    locationConfirmation.textContent = "Address changed. Confirm the location again before submitting.";
  });
  assessmentLandmark.addEventListener("input", () => {
    locationLandmark.value = assessmentLandmark.value;
    locationConfirmed = false;
    sendLocationToBooking.hidden = true;
    locationConfirmation.textContent = "Landmark changed. Confirm the location again before submitting.";
  });

  function showCurrentLocation(position) {
    locateButton.disabled = false;
    useCurrentLocationButton.disabled = false;
    const { latitude, longitude } = position.coords;
    updateSelectedLocation(latitude, longitude, true);

    const accuracyMeters = Number.isFinite(position.coords.accuracy)
      ? Math.round(position.coords.accuracy)
      : null;
    locationConfirmation.textContent = accuracyMeters
      ? `Current location selected (reported accuracy: about ${accuracyMeters} m). Enter your address and confirm it.`
      : "Current location selected. Enter your address and confirm it.";
  }

  function locationError(error) {
    const messages = {
      1: "Location permission was denied. Allow location access in your browser to show your position.",
      2: "Your device could not determine your location. Check location services and try again.",
      3: "Getting your location took too long. Try again when you have a clearer GPS or network signal."
    };
    setMapStatus(messages[error.code] || "Your current location could not be retrieved. Please try again.");
  }

  function requestCurrentLocation() {
    if (!navigator.geolocation) {
      setMapStatus("This browser does not support location access.");
      return;
    }

    if (!window.isSecureContext && location.hostname !== "localhost") {
      setMapStatus("For privacy, browsers require HTTPS or localhost to share your location. Open this app through XAMPP localhost.");
      return;
    }

    locateButton.disabled = true;
    useCurrentLocationButton.disabled = true;
    setMapStatus("Requesting your device location…");
    navigator.geolocation.getCurrentPosition(
      showCurrentLocation,
      (error) => {
        locateButton.disabled = false;
        useCurrentLocationButton.disabled = false;
        locationError(error);
      },
      { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
    );
  }

  locateButton.addEventListener("click", requestCurrentLocation);
  useCurrentLocationButton.addEventListener("click", requestCurrentLocation);

  document.getElementById("zoomIn").addEventListener("click", () => map.zoomIn());
  document.getElementById("zoomOut").addEventListener("click", () => map.zoomOut());
  document.getElementById("resetMap").addEventListener("click", () => {
    showInitialMapView();
    setMapStatus("");
  });

  mapSearch.addEventListener("input", () => {
    const query = mapSearch.value.trim().toLocaleLowerCase();
    const terms = query.split(/\s+/).filter(Boolean);
    let matches = 0;

    for (const location of locations) {
      const isMatch = terms.every((term) => location.search.includes(term));
      if (isMatch) {
        if (!map.hasLayer(location.layer)) location.layer.addTo(map);
        matches += 1;
      } else if (map.hasLayer(location.layer)) {
        map.removeLayer(location.layer);
      }
    }

    noResults.hidden = matches > 0;
  });

  document.addEventListener("click", (event) => {
    const detailsButton = event.target.closest("[data-open-shop-details]");
    if (detailsButton) {
      showShopDetails(detailsButton.dataset.shopId || activeShopId);
    }
  });

  document.getElementById("closeShopDialog").addEventListener("click", () => {
    shopDialog.close();
  });

  document.getElementById("closeShopDetails").addEventListener("click", () => {
    shopDialog.close();
  });

  function setAssessmentPreview(isVisible) {
    assessmentForm.hidden = isVisible;
    assessmentPreview.hidden = !isVisible;
  }

  function updateAssessmentServices() {
    const shop = shopById.get(assessmentShop.value);
    const previousService = assessmentService.value;
    assessmentService.replaceChildren(new Option("Choose a repair service", ""));
    if (shop) {
      for (const service of shop.services) {
        assessmentService.add(new Option(service, service));
      }
    }
    assessmentService.add(new Option("Other / not sure", "Other / not sure"));
    assessmentService.value = shop?.services.includes(previousService)
      ? previousService
      : "";
  }

  function openAssessmentForm() {
    shopDialog.close();
    assessmentForm.reset();
    assessmentLocation.value = locationAddress.value.trim();
    assessmentLandmark.value = locationLandmark.value.trim();
    assessmentLatitude.value = selectedCoordinates ? String(selectedCoordinates.latitude) : "";
    assessmentLongitude.value = selectedCoordinates ? String(selectedCoordinates.longitude) : "";
    assessmentSubmitted = false;
    finishAssessment.textContent = "Submit service request";
    assessmentSubmitMessage.textContent =
      "Review the details, then submit to save your request for the shop.";
    assessmentShop.replaceChildren();
    for (const shop of shops) {
      const suffix = shop.isSample ? " — sample, not verified" : " — availability unconfirmed";
      assessmentShop.add(new Option(`${shop.name}${suffix}`, shop.id));
    }
    assessmentShop.value = activeShopId;
    updateAssessmentServices();
    assessmentSummary.replaceChildren();
    setAssessmentPreview(false);
    assessmentDialog.showModal();
  }

  document.getElementById("openAssessmentForm").addEventListener("click", openAssessmentForm);
  document.getElementById("continueToAssessment").addEventListener("click", () => {
    locationReviewDialog.close();
    openAssessmentForm();
  });
  document.getElementById("editLocationReview").addEventListener("click", () => {
    locationReviewDialog.close();
    locationAddress.focus();
  });
  document.getElementById("closeLocationReview").addEventListener("click", () => {
    locationReviewDialog.close();
  });

  assessmentShop.addEventListener("change", updateAssessmentServices);

  document.getElementById("closeAssessmentDialog").addEventListener("click", () => {
    assessmentDialog.close();
  });

  document.getElementById("cancelAssessment").addEventListener("click", () => {
    assessmentDialog.close();
  });

  assessmentForm.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!assessmentForm.reportValidity()) return;
    if (!locationConfirmed || !selectedCoordinates) {
      assessmentDialog.close();
      locationConfirmation.textContent = "Confirm your selected breakdown location before reviewing the request.";
      document.getElementById("breakdownLocationTitle").scrollIntoView({ behavior: "smooth", block: "center" });
      return;
    }

    const formData = new FormData(assessmentForm);
    formData.set("latitude", String(selectedCoordinates.latitude));
    formData.set("longitude", String(selectedCoordinates.longitude));
    const requestDetails = [
      ["Service location", assessmentForm.elements.shop.selectedOptions[0].textContent.trim()],
      ["Repair service", formData.get("service")],
      ["Vehicle", `${formData.get("vehicle")}${formData.get("vehicleModel") ? ` — ${formData.get("vehicleModel")}` : ""}`],
      ["Name", formData.get("customerName")],
      ["Contact number", formData.get("phone")],
      ["Vehicle location", formData.get("location")],
      ["Landmark", formData.get("location_landmark") || "Not provided"],
      ["Coordinates", `${selectedCoordinates.latitude.toFixed(7)}, ${selectedCoordinates.longitude.toFixed(7)}`],
      ["Issue", formData.get("issue")]
    ];

    assessmentSummary.replaceChildren();
    for (const [label, value] of requestDetails) {
      const term = document.createElement("dt");
      const description = document.createElement("dd");
      term.textContent = label;
      description.textContent = String(value || "").trim();
      assessmentSummary.append(term, description);
    }
    setAssessmentPreview(true);
  });

  document.getElementById("editAssessment").addEventListener("click", () => {
    setAssessmentPreview(false);
  });

  const finishAssessment = document.getElementById("finishAssessment");
  const assessmentSubmitMessage = document.getElementById("assessmentSubmitMessage");
  let assessmentSubmitted = false;
  finishAssessment.addEventListener("click", async () => {
    if (assessmentSubmitted) {
      assessmentDialog.close();
      return;
    }

    const formData = new FormData(assessmentForm);
    const selectedShop = assessmentShop.selectedOptions[0];
    formData.set("serviceName", assessmentService.value);
    formData.set("vehicleType", assessmentForm.elements.vehicle.value);
    formData.set("vehicleModel", assessmentForm.elements.vehicleModel.value.trim());
    formData.set("customerPhone", assessmentForm.elements.phone.value.trim());
    formData.set("customerLocation", assessmentForm.elements.location.value.trim());
    formData.set("location_landmark", assessmentLandmark.value.trim());
    formData.set("latitude", assessmentLatitude.value);
    formData.set("longitude", assessmentLongitude.value);
    formData.set(
      "vehicleIssue",
      `${selectedShop.textContent.trim()}: ${assessmentForm.elements.issue.value.trim()}`
    );

    finishAssessment.disabled = true;
    assessmentSubmitMessage.textContent = "Submitting your request…";
    try {
      const response = await fetch("../../php/booking.php", {
        method: "POST",
        body: formData,
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "We couldn't save your request.");
      }

      assessmentSubmitMessage.textContent =
        `Request #${result.requestId} has been saved with pending status. You can track it in My Requests.`;
      finishAssessment.textContent = "Close";
      assessmentSubmitted = true;
    } catch (error) {
      assessmentSubmitMessage.textContent =
        error.message || "We couldn't connect to the server. Please try again.";
    } finally {
      finishAssessment.disabled = false;
    }
  });

  shopDialog.addEventListener("click", (event) => {
    if (event.target === shopDialog) shopDialog.close();
  });

  assessmentDialog.addEventListener("click", (event) => {
    if (event.target === assessmentDialog) assessmentDialog.close();
  });

  locationReviewDialog.addEventListener("click", (event) => {
    if (event.target === locationReviewDialog) locationReviewDialog.close();
  });

  window.addEventListener("resize", () => {
    const center = map.getCenter();
    const zoom = map.getZoom();
    map.invalidateSize({ pan: false });
    map.setView(center, zoom, { animate: false });
  });
})();




async function displayAvailableMechanics() {
    const staffSection = document.getElementById("shopStaffSection");
    const staffList = document.getElementById("shopStaffList");

    if (!staffSection || !staffList) return;

    // Show the mechanics section and loading message.
    staffSection.hidden = false;
    staffList.replaceChildren();

    const loading = document.createElement("li");
    loading.textContent = "Loading available mechanics...";
    staffList.appendChild(loading);

    try {
        // Retrieve actual mechanic records from PHP.
        const response = await fetch(
            "../../php/get_available_mechanics.php",
            {
                method: "GET",
                credentials: "same-origin",
                cache: "no-store",
                headers: {
                    "Accept": "application/json"
                }
            }
        );

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || "Unable to retrieve mechanics."
            );
        }

        const mechanics = Array.isArray(result.mechanics)
            ? result.mechanics
            : [];

        staffList.replaceChildren();

        if (mechanics.length === 0) {
            const li = document.createElement("li");
            li.textContent = "No mechanics are currently available.";
            staffList.appendChild(li);
            return;
        }

        mechanics.forEach((mechanic) => {
            const li = document.createElement("li");

            // Mechanic profile image (if available).
            if (mechanic.profile_image) {
                const image = document.createElement("img");
                image.src = mechanic.profile_image;
                image.alt = mechanic.full_name + " profile";
                image.className = "mechanic-profile-image";
                image.loading = "lazy";

                li.appendChild(image);
            }

            // Mechanic name.
            const name = document.createElement("strong");
            name.textContent = mechanic.full_name || "Unnamed mechanic";
            li.appendChild(name);

            // Specialization.
            const specialization = document.createElement("div");
            specialization.textContent =
                "Specialization: " +
                (mechanic.specialization || "Not specified");
            li.appendChild(specialization);

            // Experience.
            const experience = document.createElement("div");
            experience.textContent =
                "Experience: " +
                (mechanic.years_experience !== null &&
                 mechanic.years_experience !== ""
                    ? mechanic.years_experience + " years"
                    : "Not specified");
            li.appendChild(experience);

            // Contact number.
            const contact = document.createElement("div");
            contact.textContent =
                "Contact: " +
                (mechanic.contact_number || "Not provided");
            li.appendChild(contact);

            staffList.appendChild(li);
        });

    } catch (error) {
        console.error("Mechanics loading error:", error);

        staffList.replaceChildren();

        const li = document.createElement("li");
        li.textContent =
            error.message || "Unable to load available mechanics.";

        staffList.appendChild(li);
    }
}



