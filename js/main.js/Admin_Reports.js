"use strict";

document.addEventListener("DOMContentLoaded", () => {
  const layout = document.getElementById("dashboardLayout");
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const form = document.getElementById("reportFilters");
  const reportType = document.getElementById("reportType");
  const dateFilter = document.getElementById("dateFilter");
  const customDates = document.getElementById("customDateFields");
  const startDate = document.getElementById("startDate");
  const endDate = document.getElementById("endDate");
  const status = document.getElementById("reportStatus");
  const printButton = document.getElementById("printReport");
  const badge = document.getElementById("adminAlertBadge");

  const setSidebarOpen = (isOpen) => {
    if (!sidebar) return;
    if (window.matchMedia("(max-width: 650px)").matches) {
      sidebar.classList.toggle("is-open", isOpen);
      openButton?.setAttribute("aria-expanded", String(isOpen));
      menuToggle?.setAttribute("aria-expanded", String(isOpen));
    } else {
      layout?.classList.toggle("sidebar-collapsed", !isOpen);
      menuToggle?.setAttribute("aria-expanded", String(isOpen));
    }
  };

  openButton?.addEventListener("click", () => setSidebarOpen(true));
  closeButton?.addEventListener("click", () => setSidebarOpen(false));
  menuToggle?.addEventListener("click", () => {
    const isMobile = window.matchMedia("(max-width: 650px)").matches;
    const isOpen = isMobile
      ? sidebar.classList.contains("is-open")
      : !layout?.classList.contains("sidebar-collapsed");
    setSidebarOpen(!isOpen);
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar?.classList.contains("is-open")) {
      setSidebarOpen(false);
    }
  });
  setSidebarOpen(!window.matchMedia("(max-width: 650px)").matches);

  const submitFilters = () => {
    if (!form) return;
    status.textContent = "Updating report data…";
    form.classList.add("is-loading");
    form.querySelectorAll("button").forEach((button) => { button.disabled = true; });
    form.submit();
  };

  dateFilter?.addEventListener("change", () => {
    const isCustom = dateFilter.value === "custom";
    customDates.hidden = !isCustom;
    if (!isCustom) submitFilters();
    else startDate.focus();
  });
  reportType?.addEventListener("change", submitFilters);
  [startDate, endDate].forEach((input) => {
    input?.addEventListener("change", () => {
      if (dateFilter.value !== "custom" || !startDate.value || !endDate.value) return;
      if (startDate.value > endDate.value) {
        status.textContent = "The start date must be on or before the end date.";
        endDate.setCustomValidity("Choose a date on or after the start date.");
        endDate.reportValidity();
        return;
      }
      endDate.setCustomValidity("");
      submitFilters();
    });
  });
  form?.addEventListener("submit", () => {
    form.classList.add("is-loading");
    status.textContent = "Generating the selected report…";
  });
  printButton?.addEventListener("click", () => window.print());

  async function updateNotificationBadge() {
    if (!badge) return;
    try {
      const endpoint = new URL("../../php/admin_alert_status.php?session_context=admin&passive=1", window.location.href);
      const response = await fetch(endpoint, {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" }
      });
      if (!response.ok) return;
      const result = await response.json();
      const count = Math.max(0, Number(result.count) || 0);
      badge.textContent = count > 99 ? "99+" : String(count);
      badge.hidden = count === 0;
    } catch (error) {
      console.error("Unable to refresh admin notification badge:", error);
    }
  }

  updateNotificationBadge();
  window.setInterval(updateNotificationBadge, 5000);
});
