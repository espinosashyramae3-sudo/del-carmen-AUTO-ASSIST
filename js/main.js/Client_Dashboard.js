(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("dashboardSearch");
  const clearSearch = document.getElementById("clearSearch");
  const searchEmpty = document.getElementById("searchEmpty");
  const searchableItems = [...document.querySelectorAll("[data-search]")];
  const requestDataNode = document.getElementById("customerRequestData");
  const requestsDialog = document.getElementById("customerRequestsDialog");
  const requestsList = document.getElementById("customerRequestList");
  const requestsTitle = document.getElementById("customerRequestsTitle");
  const requestsEmpty = document.getElementById("customerRequestEmpty");

  if (!sidebar || !menuToggle || !searchInput || !clearSearch || !searchEmpty) {
    throw new Error("Customer dashboard is missing required interactive controls.");
  }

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

  function filterDashboard() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;

    searchableItems.forEach((item) => {
      const content = `${item.dataset.search || ""} ${item.textContent}`.toLocaleLowerCase();
      const matches = !query || content.includes(query);
      item.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    searchEmpty.hidden = !query || visibleCount > 0;
    clearSearch.hidden = query.length === 0;
  }

  searchInput.addEventListener("input", filterDashboard);
  clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    filterDashboard();
    searchInput.focus();
  });

  let requestsByStatus;
  try {
    requestsByStatus = JSON.parse(requestDataNode.textContent);
  } catch (error) {
    throw new Error("Customer request details could not be loaded.");
  }

  const statusTitles = {
    active: "Active Repairs",
    confirmed: "Confirmed Repairs",
    pending: "Pending Requests",
    completed: "Completed Requests"
  };
  const requestStatusLabels = {
    pending: "Pending",
    accepted: "Accepted",
    confirmed: "Confirmed",
    processing: "Repair Started",
    ongoing: "In Progress",
    completed: "Completed",
    canceled: "Cancelled"
  };
  document.querySelectorAll(".stat-card[data-status]").forEach((card) => {
    card.addEventListener("click", () => {
      const status = card.dataset.status;
      const requests = requestsByStatus[status] || [];
      requestsTitle.textContent = statusTitles[status] || "Service Requests";
      requestsList.replaceChildren();
      requests.forEach((request) => {
        const item = document.createElement("li");
        const vehicle = [request.vehicle_type, request.vehicle_brand, request.vehicle_model]
          .filter(Boolean)
          .join(" ");
        const createdAt = new Date(request.created_at.replace(" ", "T"));
        const requestedAt = Number.isNaN(createdAt.getTime())
          ? request.created_at
          : createdAt.toLocaleString();
        const statusLabel = requestStatusLabels[request.request_status]
          || request.request_status;
        item.textContent = `Request #${request.request_id} — ${request.services}; ${vehicle}; `
          + `Status: ${statusLabel}; Submitted: ${requestedAt}; `
          + `Plate: ${request.plate_number || "Not provided"}; Issue: ${request.problem_description}; `
          + `Location: ${request.service_location}`;
        if (request.request_status === "completed"
          && Number(request.final_amount_confirmed) === 1
          && (!request.payment_status || ["Unpaid", "Rejected"].includes(request.payment_status))) {
          const payNow = document.createElement("a");
          payNow.href = `Client_Payments.php?request_id=${request.request_id}&checkout=1`;
          payNow.textContent = "Pay Now";
          payNow.className = "payment-button";
          item.append(document.createElement("br"), payNow);
        }
        requestsList.append(item);
      });
      requestsEmpty.hidden = requests.length > 0;
      requestsDialog.showModal();
    });
  });

  document.querySelectorAll("[data-close-customer-dialog]").forEach((button) => {
    button.addEventListener("click", () => requestsDialog.close());
  });

  filterDashboard();
})();
