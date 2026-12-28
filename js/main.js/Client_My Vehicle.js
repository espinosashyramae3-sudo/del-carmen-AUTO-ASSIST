(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("vehicleSearch");
  const clearSearch = document.getElementById("clearSearch");
  const emptyState = document.getElementById("emptyVehicles");
  const vehicleList = document.getElementById("vehicleList");
  const detailsDialog = document.getElementById("vehicleDialog");
  const addDialog = document.getElementById("addVehicleDialog");
  const addForm = document.getElementById("addVehicleForm");
  const vehicleFeedback = document.getElementById("vehicleFeedback");
  const addVehicleFeedback = document.getElementById("addVehicleFeedback");

  if (
    !sidebar || !menuToggle || !searchInput || !clearSearch || !emptyState ||
    !vehicleList || !detailsDialog || !addDialog || !addForm ||
    !vehicleFeedback || !addVehicleFeedback
  ) {
    throw new Error("My Vehicle page is missing required controls.");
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

  function filterVehicles() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;

    vehicleList.querySelectorAll(".vehicle-card").forEach((card) => {
      const searchableText = `${card.dataset.vehicle || ""} ${card.textContent}`.toLocaleLowerCase();
      const matches = !query || searchableText.includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    clearSearch.hidden = query.length === 0;
    emptyState.hidden = !query || visibleCount > 0;
  }

  searchInput.addEventListener("input", filterVehicles);
  clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    filterVehicles();
    searchInput.focus();
  });

  function openVehicleDetails(card) {
    const fields = {
      model: card.querySelector(".vehicle-information h3"),
      plate: card.querySelector(".plate"),
      issue: card.querySelector(".vehicle-details > div:first-child p"),
      serviceDate: card.querySelector(".last-service p")
    };
    if (Object.values(fields).some((field) => !field)) {
      throw new Error("Vehicle card is missing detail information.");
    }

    document.getElementById("dialogVehicleName").textContent = fields.model.textContent.trim();
    document.getElementById("dialogVehicleType").textContent =
      card.dataset.vehicleType || "Not provided";
    document.getElementById("dialogVehicleModel").textContent = fields.model.textContent.trim();
    document.getElementById("dialogPlate").textContent =
      fields.plate.textContent.replace("Plate number:", "").trim() || "Not provided";
    document.getElementById("dialogVehicleColor").textContent =
      card.dataset.vehicleColor || "Not provided";
    document.getElementById("dialogIssue").textContent = fields.issue.textContent.trim();
    document.getElementById("dialogServiceDate").textContent = fields.serviceDate.textContent.trim();
    if (!detailsDialog.open) detailsDialog.showModal();
  }

  vehicleList.addEventListener("click", (event) => {
    const button = event.target.closest("[data-vehicle-details]");
    if (button) openVehicleDetails(button.closest(".vehicle-card"));
  });

  document.getElementById("closeVehicleDialog").addEventListener("click", () => detailsDialog.close());
  document.getElementById("closeDetailsButton").addEventListener("click", () => detailsDialog.close());
  detailsDialog.addEventListener("click", (event) => {
    if (event.target === detailsDialog) detailsDialog.close();
  });

  function createVehicleCard(vehicle) {
    const card = document.createElement("article");
    const fullName = [vehicle.vehicle_brand, vehicle.vehicle_model].filter(Boolean).join(" ");
    card.className = "vehicle-card vehicle-card--saved";
    card.dataset.vehicleType = vehicle.vehicle_type || "";
    card.dataset.vehicleColor = vehicle.vehicle_color || "";
    card.dataset.vehicle = [
      vehicle.vehicle_type,
      fullName,
      vehicle.vehicle_color,
      vehicle.plate_number
    ].filter(Boolean).join(" ").toLocaleLowerCase();

    const art = document.createElement("div");
    art.className = "vehicle-art vehicle-art--saved";
    const artLabel = document.createElement("span");
    artLabel.textContent = vehicle.vehicle_type || "Vehicle";
    art.append(artLabel);

    const information = document.createElement("div");
    information.className = "vehicle-information";
    const status = document.createElement("span");
    status.className = "vehicle-status";
    const statusDot = document.createElement("span");
    status.append(statusDot, document.createTextNode("Saved vehicle"));

    const heading = document.createElement("h3");
    heading.textContent = fullName || vehicle.vehicle_type;
    const plate = document.createElement("p");
    plate.className = "plate";
    plate.textContent = `Plate number: ${vehicle.plate_number || "Not provided"}`;

    const details = document.createElement("div");
    details.className = "vehicle-details";
    const issue = document.createElement("div");
    const issueLabel = document.createElement("span");
    issueLabel.textContent = "Latest reported issue";
    const issueValue = document.createElement("p");
    issueValue.textContent = "No issue reported";
    issue.append(issueLabel, issueValue);
    const lastService = document.createElement("div");
    lastService.className = "last-service";
    const serviceLabel = document.createElement("span");
    serviceLabel.textContent = "Last service";
    const serviceValue = document.createElement("p");
    serviceValue.textContent = "Not serviced yet";
    lastService.append(serviceLabel, serviceValue);
    details.append(issue, lastService);
    information.append(status, heading, plate, details);

    const button = document.createElement("button");
    button.className = "details-button";
    button.type = "button";
    button.dataset.vehicleDetails = "";
    button.textContent = "View details";
    card.append(art, information, button);
    return card;
  }

  async function loadSavedVehicles() {
    const response = await fetch("../../php/customer_vehicles.php", {
      credentials: "same-origin",
      cache: "no-store",
      headers: { Accept: "application/json" }
    });
    const result = await response.json();
    if (!response.ok || !result.success || !Array.isArray(result.vehicles)) {
      throw new Error(result.message || "Your saved vehicles could not be loaded.");
    }

    result.vehicles.forEach((vehicle) => vehicleList.append(createVehicleCard(vehicle)));
    filterVehicles();
  }

  document.getElementById("openAddVehicle").addEventListener("click", () => {
    addVehicleFeedback.textContent = "";
    addForm.reset();
    addDialog.showModal();
  });
  document.getElementById("closeAddVehicle").addEventListener("click", () => addDialog.close());
  document.getElementById("cancelAddVehicle").addEventListener("click", () => addDialog.close());
  addDialog.addEventListener("click", (event) => {
    if (event.target === addDialog) addDialog.close();
  });

  addForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const submit = addForm.querySelector("button[type='submit']");
    submit.disabled = true;
    addVehicleFeedback.textContent = "Saving your vehicle…";
    try {
      const response = await fetch("../../php/customer_vehicles.php", {
        method: "POST",
        body: new FormData(addForm),
        credentials: "same-origin",
        headers: { Accept: "application/json" }
      });
      const result = await response.json();
      if (!response.ok || !result.success || !result.vehicle) {
        throw new Error(result.message || "Your vehicle could not be saved.");
      }

      const card = createVehicleCard(result.vehicle);
      vehicleList.prepend(card);
      searchInput.value = "";
      filterVehicles();
      vehicleFeedback.textContent = result.message;
      addDialog.close();
    } catch (error) {
      addVehicleFeedback.textContent =
        error.message || "Your vehicle could not be saved. Please try again.";
    } finally {
      submit.disabled = false;
    }
  });

  loadSavedVehicles().catch((error) => {
    vehicleFeedback.textContent =
      error.message || "Your saved vehicles could not be loaded.";
  });
})();
