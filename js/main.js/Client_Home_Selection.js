(() => {
  "use strict";

  const vehicleNames = {
    bicycle: "Bicycle",
    scooter: "Scooter / automatic motorcycle",
    motorcycle: "Motorcycle (standard / sport)",
    tricycle: "Passenger tricycle",
    toktok: "Toktok / motorized utility tricycle",
    bajaj: "Bajaj / three-wheeler",
    suv: "SUV / crossover",
    pickup: "Pickup truck"
  };
  const dialog = document.getElementById("serviceDialog");
  const detailsSection = document.getElementById("serviceDetails");
  const bookingForm = document.getElementById("bookingForm");
  const confirmationSection = document.getElementById("bookingConfirmation");
  const vehicleType = document.getElementById("vehicleType");
  const vehicleModel = document.getElementById("vehicleModel");
  const continueButton = document.getElementById("continueBooking");
  const serviceSearch = document.getElementById("serviceSearch");
  const serviceGrid = document.getElementById("serviceGrid");
  const serviceLoadError = document.getElementById("serviceLoadError");
  const menuButton = document.getElementById("menuButton");
  const headerLinks = document.getElementById("headerLinks");
  const mapLocationStatus = document.getElementById("bookingMapLocationStatus");
  const legacyBookingStateKey = "customerBookingFormState";
  const legacyBookingLocationKey = "customerBookingLocation";
  const bookingCustomerId = bookingForm && bookingForm.dataset.customerId;

  if (!dialog || !detailsSection || !bookingForm || !serviceGrid || !vehicleType) {
    throw new Error("Customer home is missing required service booking elements.");
  }
  if (!/^\d+$/.test(bookingCustomerId || "")) {
    throw new Error("Customer home is missing the authenticated customer context.");
  }

  const bookingStateKey = `${legacyBookingStateKey}:${bookingCustomerId}`;
  const bookingLocationKey = `${legacyBookingLocationKey}:${bookingCustomerId}`;
  sessionStorage.removeItem(legacyBookingStateKey);
  localStorage.removeItem(legacyBookingLocationKey);

  let services = [];
  let activeService = null;
  let pendingMapLocation = null;

  function newSubmissionToken() {
    const bytes = new Uint8Array(16);
    window.crypto.getRandomValues(bytes);
    return Array.from(bytes, (byte) => byte.toString(16).padStart(2, "0")).join("");
  }

  function clearBookingState() {
    sessionStorage.removeItem(bookingStateKey);
    localStorage.removeItem(bookingLocationKey);
  }

  function saveBookingState() {
    if (!activeService) return;
    const fields = {};
    for (const [name, value] of new FormData(bookingForm)) {
      fields[name] = value;
    }

    sessionStorage.setItem(bookingStateKey, JSON.stringify({
      serviceId: String(activeService.id),
      stage: bookingForm.hidden ? "details" : "booking",
      vehicleType: vehicleType.value,
      vehicleModel: vehicleModel.value,
      fields
    }));
  }

  function applyMapLocation(value) {
    const latitude = Number(value && value.latitude);
    const longitude = Number(value && value.longitude);
    if (
      !value || typeof value !== "object" ||
      !Number.isFinite(latitude) || latitude < -90 || latitude > 90 ||
      !Number.isFinite(longitude) || longitude < -180 || longitude > 180
    ) {
      return;
    }
    document.getElementById("bookingLatitude").value = String(latitude);
    document.getElementById("bookingLongitude").value = String(longitude);
    document.getElementById("bookingLandmark").value = String(value.landmark || "");
    document.getElementById("customerLocation").value = String(value.address || "");
    mapLocationStatus.textContent = `Map location attached: ${value.address || "address not provided"} · ${latitude.toFixed(7)}, ${longitude.toFixed(7)}.`;
    localStorage.removeItem(bookingLocationKey);
    if (activeService) saveBookingState();
  }

  window.addEventListener("storage", (event) => {
    if (event.key !== bookingLocationKey || !event.newValue) return;
    try {
      applyMapLocation(JSON.parse(event.newValue));
    } catch (error) {
      mapLocationStatus.textContent = "The map location could not be read. Please choose the location again.";
      console.error("Could not read the selected booking location:", error);
    }
  });

  try {
    const storedMapLocation = localStorage.getItem(bookingLocationKey);
    if (storedMapLocation) pendingMapLocation = JSON.parse(storedMapLocation);
  } catch (error) {
    mapLocationStatus.textContent = "The saved map location could not be read. Please choose it again.";
    console.error("Could not read the saved booking location:", error);
  }

  bookingForm.addEventListener("input", saveBookingState);
  bookingForm.addEventListener("change", saveBookingState);

  bookingForm.elements.customerLocation.addEventListener("input", () => {
    if (!bookingForm.elements.latitude.value && !bookingForm.elements.longitude.value) return;
    bookingForm.elements.latitude.value = "";
    bookingForm.elements.longitude.value = "";
    bookingForm.elements.location_landmark.value = "";
    mapLocationStatus.textContent = "Address changed; the attached map coordinates were cleared.";
  });

  function localDateStamp(date) {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
  }

  function samplePrice(service) {
    const price = Number(service.price);
    if (!Number.isFinite(price) || price <= 0) return "Price confirmed with shop";
    return "₱" + new Intl.NumberFormat("en-PH", {
      minimumFractionDigits: price % 1 ? 2 : 0,
      maximumFractionDigits: 2
    }).format(price);
  }

  function estimateFor(service, vehicleKey) {
    if (!vehicleKey) return "Choose a vehicle to see the sample estimate";
    if (!Number(service.price)) return "Confirm with shop";
    return "Est. from " + samplePrice(service);
  }

  function updateEstimate() {
    if (!activeService) return;
    const selected = vehicleType.value;
    document.getElementById("dialogEstimate").textContent = estimateFor(activeService, selected);
    document.getElementById("dialogEstimateNote").textContent = selected
      ? `Sample estimate for ${vehicleNames[selected]}${vehicleModel.value.trim() ? ` (${vehicleModel.value.trim()})` : ""}. Not a quote; final price may vary after inspection.`
      : "Select a vehicle to view the service's sample estimate. Confirm the final price after inspection.";
    continueButton.disabled = !selected;
  }

  function setActiveSection(section) {
    detailsSection.hidden = section !== "details";
    bookingForm.hidden = section !== "booking";
    confirmationSection.hidden = section !== "confirmation";
  }

  function createServiceCard(service) {
    const card = document.createElement("article");
    card.className = "service-card";
    card.dataset.serviceId = String(service.id);

    const picture = document.createElement("button");
    picture.className = "service-picture";
    picture.type = "button";
    picture.dataset.openService = String(service.id);
    picture.setAttribute("aria-label", "View " + service.name + " details");

    if (service.imageUrl) {
      const image = document.createElement("img");
      image.src = service.imageUrl;
      image.alt = service.name;
      image.loading = "lazy";
      picture.append(image);
    }

    const caption = document.createElement("span");
    caption.className = "picture-caption";
    caption.textContent = service.category || "REPAIR SERVICE";
    picture.append(caption);

    const title = document.createElement("h3");
    title.textContent = service.name;
    const description = document.createElement("p");
    description.textContent = service.description;

    const bottom = document.createElement("div");
    bottom.className = "service-card-bottom";
    const estimate = document.createElement("span");
    estimate.className = "card-estimate";
    estimate.textContent = Number(service.price) > 0 ? "Est. from" : "Price confirmed";
    if (Number(service.price) > 0) {
      const price = document.createElement("strong");
      price.textContent = samplePrice(service);
      estimate.append(price);
    }

    const bookButton = document.createElement("button");
    bookButton.className = "book-service";
    bookButton.type = "button";
    bookButton.dataset.openService = String(service.id);
    bookButton.append(document.createTextNode("Book a service "));
    const arrow = document.createElement("span");
    arrow.setAttribute("aria-hidden", "true");
    arrow.textContent = "→";
    bookButton.append(arrow);

    bottom.append(estimate, bookButton);
    card.append(picture, title, description, bottom);
    return card;
  }

  function filterServices() {
    const query = serviceSearch.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    serviceGrid.querySelectorAll(".service-card").forEach((card) => {
      const service = services.find((item) => String(item.id) === card.dataset.serviceId);
      const matches = service && [
        service.name,
        service.category,
        service.description,
        service.includes,
        service.vehicle
      ].join(" ").toLocaleLowerCase().includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    document.getElementById("emptyServices").hidden = visibleCount > 0;
  }

  function openService(serviceId, savedState = null) {
    const service = services.find((item) => String(item.id) === String(serviceId));
    if (!service) return;
    activeService = service;
    document.getElementById("dialogStep").textContent = "STEP 1 OF 2 · SERVICE DETAILS";
    document.getElementById("dialogServiceName").textContent = service.name;
    document.getElementById("dialogServiceIcon").textContent = "◉";
    document.getElementById("dialogDescription").textContent = service.description;
    document.getElementById("dialogIncludes").textContent = service.includes || service.description;
    document.getElementById("dialogDuration").textContent = service.duration || "Confirmed after inspection.";
    vehicleType.value = savedState ? String(savedState.vehicleType || "") : "";
    vehicleModel.value = savedState ? String(savedState.vehicleModel || "") : "";
    document.getElementById("dialogEstimate").textContent = "Choose a vehicle to see the sample estimate";
    document.getElementById("dialogEstimateNote").textContent =
      "Select a vehicle to view the service's sample estimate. Confirm the final price after inspection.";
    if (savedState) {
      for (const [name, value] of Object.entries(savedState.fields || {})) {
        if (name === "csrf_token") continue;
        const field = bookingForm.elements.namedItem(name);
        if (field && "value" in field) field.value = String(value);
      }
      updateEstimate();
      document.getElementById("bookingSummary").textContent =
        `${service.name} · ${vehicleNames[vehicleType.value] || vehicleType.value}${vehicleModel.value.trim() ? ` · ${vehicleModel.value.trim()}` : ""} · ${estimateFor(service, vehicleType.value)}. Final price after inspection.`;
      const resumeBooking = savedState.stage === "booking";
      document.getElementById("dialogStep").textContent =
        resumeBooking ? "STEP 2 OF 2 · BOOKING REQUEST" : "STEP 1 OF 2 · SERVICE DETAILS";
      setActiveSection(resumeBooking ? "booking" : "details");
      if (resumeBooking) {
        document.getElementById("appointmentDate").min = localDateStamp(new Date());
      }
    } else {
      bookingForm.reset();
      document.getElementById("bookingSubmissionToken").value = newSubmissionToken();
      continueButton.disabled = true;
      setActiveSection("details");
    }
    if (!dialog.open) dialog.showModal();
  }

  function restoreBookingState() {
    let savedState;
    try {
      const serialized = sessionStorage.getItem(bookingStateKey);
      if (!serialized) return false;
      savedState = JSON.parse(serialized);
    } catch (error) {
      mapLocationStatus.textContent = "Your saved booking details could not be restored.";
      console.error("Could not restore the booking form state:", error);
      return false;
    }

    if (!savedState || typeof savedState !== "object" || !savedState.serviceId) {
      return false;
    }

    const service = services.find((item) => String(item.id) === String(savedState.serviceId));
    if (!service) {
      mapLocationStatus.textContent = "The selected service is no longer available. Your saved form details are retained.";
      return false;
    }

    openService(service.id, savedState);
    if (pendingMapLocation) {
      applyMapLocation(pendingMapLocation);
      pendingMapLocation = null;
    }
    return true;
  }

  function renderServices() {
    serviceGrid.replaceChildren();
    services.forEach((service) => serviceGrid.append(createServiceCard(service)));
    filterServices();
  }

function loadServices() {
  try {
    if (
      window.fastApiServicesStatus !== true ||
      !Array.isArray(window.fastApiServices)
    ) {
      throw new Error(
        window.fastApiServicesMessage ||
        "Repair services could not be loaded from FastAPI."
      );
    }

    services = window.fastApiServices;

    renderServices();
    restoreBookingState();

    serviceLoadError.hidden = true;

    if (services.length === 0) {
      document.getElementById("emptyServices").textContent =
        "There are no services available right now.";

      document.getElementById("emptyServices").hidden = false;
    } else {
      document.getElementById("emptyServices").textContent =
        "No repair services match your search.";
    }

  } catch (error) {
    serviceLoadError.textContent =
      error.message ||
      "Could not connect to load repair services.";

    serviceLoadError.hidden = false;

    document.getElementById("emptyServices").textContent =
      "Services are temporarily unavailable.";

    document.getElementById("emptyServices").hidden = false;

    console.error("FastAPI service loading error:", error);
  }
}
  serviceGrid.addEventListener("click", (event) => {
    const button = event.target.closest("[data-open-service]");
    if (button) openService(button.dataset.openService);
  });

  vehicleType.addEventListener("change", () => {
    updateEstimate();
    saveBookingState();
  });
  vehicleModel.addEventListener("input", () => {
    updateEstimate();
    saveBookingState();
  });

  continueButton.addEventListener("click", () => {
    if (!activeService || !vehicleType.value) return;
    document.getElementById("bookingServiceName").value = activeService.name;
    document.getElementById("bookingVehicleType").value = vehicleNames[vehicleType.value];
    document.getElementById("bookingVehicleModel").value = vehicleModel.value.trim();
    document.getElementById("dialogStep").textContent = "STEP 2 OF 2 · BOOKING REQUEST";
    document.getElementById("bookingSummary").textContent =
      `${activeService.name} · ${vehicleNames[vehicleType.value]}${vehicleModel.value.trim() ? ` · ${vehicleModel.value.trim()}` : ""} · ${estimateFor(activeService, vehicleType.value)}. Final price after inspection.`;
    setActiveSection("booking");
    document.getElementById("appointmentDate").min = localDateStamp(new Date());
    saveBookingState();
    document.getElementById("customerName").focus();
  });

  document.getElementById("backToDetails").addEventListener("click", () => {
    document.getElementById("dialogStep").textContent = "STEP 1 OF 2 · SERVICE DETAILS";
    setActiveSection("details");
    saveBookingState();
    continueButton.focus();
  });

  document.getElementById("chooseBookingMapLocation").addEventListener("click", saveBookingState);
  document.getElementById("cancelService").addEventListener("click", () => {
    clearBookingState();
    dialog.close();
  });
  document.getElementById("closeServiceDialog").addEventListener("click", () => {
    clearBookingState();
    dialog.close();
  });
  dialog.addEventListener("cancel", () => clearBookingState());
  document.getElementById("finishBooking").addEventListener("click", () => {
    dialog.close();
    clearBookingState();
    bookingForm.reset();
    document.getElementById("bookingSubmissionToken").value = newSubmissionToken();
  });

  bookingForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!bookingForm.reportValidity() || !activeService || !vehicleType.value) return;
    const submitButton = bookingForm.querySelector('[type="submit"]');
    const errorMessage = document.getElementById("bookingError");
    errorMessage.hidden = true;
    submitButton.disabled = true;

    try {
      const response = await fetch("../../php/booking.php", {
        method: "POST",
        body: new FormData(bookingForm),
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "We couldn't save your request.");
      }

      clearBookingState();
      document.getElementById("bookingSubmissionToken").value = newSubmissionToken();
      document.getElementById("confirmationMessage").textContent =
        `Request #${result.requestId} for ${activeService.name} has been saved with pending status.`;
      document.getElementById("dialogStep").textContent = "REQUEST SUBMITTED";
      setActiveSection("confirmation");
      document.getElementById("finishBooking").focus();
    } catch (error) {
      errorMessage.textContent = error.message || "We couldn't connect to the server. Please try again.";
      errorMessage.hidden = false;
    } finally {
      submitButton.disabled = false;
    }
  });

  serviceSearch.addEventListener("input", filterServices);

  if (menuButton && headerLinks) {
    menuButton.addEventListener("click", () => {
      const isOpen = headerLinks.classList.toggle("is-open");
      menuButton.setAttribute("aria-expanded", String(isOpen));
      menuButton.setAttribute("aria-label", isOpen ? "Close navigation menu" : "Open navigation menu");
    });
    headerLinks.addEventListener("click", (event) => {
      if (event.target.closest("a")) {
        headerLinks.classList.remove("is-open");
        menuButton.setAttribute("aria-expanded", "false");
        menuButton.setAttribute("aria-label", "Open navigation menu");
      }
    });
    document.addEventListener("click", (event) => {
      if (!headerLinks.contains(event.target) && !menuButton.contains(event.target)) {
        headerLinks.classList.remove("is-open");
        menuButton.setAttribute("aria-expanded", "false");
        menuButton.setAttribute("aria-label", "Open navigation menu");
      }
    });
  }

  dialog.addEventListener("click", (event) => {
    if (event.target === dialog) dialog.close();
  });

  loadServices();
})();
