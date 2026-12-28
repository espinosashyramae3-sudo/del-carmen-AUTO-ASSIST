document.addEventListener("DOMContentLoaded", function () {
  const layout = document.getElementById("dashboardLayout");
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const scheduleSearch = document.getElementById("scheduleSearch");
  const appointments = Array.from(document.querySelectorAll(".appointment-card"));
  const searchEmpty = document.getElementById("scheduleSearchEmpty");
  const scheduleEmpty = document.getElementById("scheduleEmptyState");

  function setSidebarOpen(isOpen) {
    if (window.matchMedia("(max-width: 650px)").matches) {
      sidebar.classList.toggle("is-open", isOpen);
      openButton.setAttribute("aria-expanded", String(isOpen));
      return;
    }

    layout.classList.toggle("sidebar-collapsed", !isOpen);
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

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") setSidebarOpen(false);
  });

  scheduleSearch.addEventListener("input", function () {
    const query = scheduleSearch.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    appointments.forEach(function (appointment) {
      const matches = (appointment.dataset.search + " " + appointment.textContent)
        .toLocaleLowerCase()
        .includes(query);
      appointment.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    if (scheduleEmpty) scheduleEmpty.hidden = Boolean(query);
    searchEmpty.hidden = visibleCount > 0 || !query;
    if (appointments.length > 0) {
      searchEmpty.textContent = "No appointments match your search.";
    }
  });
});





/*nOTIFICATION BADGE*/

const dashboardBadge = document.getElementById("adminAlertBadge");

async function updateDashboardIconBadge() {
  if (!dashboardBadge) return;
  try {
    const endpoint = new URL("../../php/admin_alert_status.php", window.location.href).href;
    const response = await fetch(endpoint, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store"
    });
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
setInterval(updateDashboardIconBadge, 3000);