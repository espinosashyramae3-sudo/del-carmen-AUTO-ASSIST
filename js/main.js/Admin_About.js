document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const isMobile = window.matchMedia("(max-width: 650px)");

  function updateSidebarState() {
    const expanded = isMobile.matches
      ? sidebar.classList.contains("is-open")
      : !sidebar.classList.contains("is-collapsed");

    openButton.setAttribute("aria-expanded", String(expanded));
    menuToggle.setAttribute("aria-expanded", String(expanded));
  }

  function toggleSidebar(forceOpen) {
    if (isMobile.matches) {
      sidebar.classList.remove("is-collapsed");
      const isOpen = typeof forceOpen === "boolean"
        ? forceOpen
        : !sidebar.classList.contains("is-open");
      sidebar.classList.toggle("is-open", isOpen);
    } else {
      sidebar.classList.remove("is-open");
      const isOpen = typeof forceOpen === "boolean"
        ? forceOpen
        : sidebar.classList.contains("is-collapsed");
      sidebar.classList.toggle("is-collapsed", !isOpen);
    }

    updateSidebarState();
  }

  openButton.addEventListener("click", function () {
    toggleSidebar(true);
  });

  closeButton.addEventListener("click", function () {
    toggleSidebar(false);
  });

  menuToggle.addEventListener("click", function () {
    toggleSidebar();
  });

  isMobile.addEventListener("change", function () {
    sidebar.classList.remove("is-open", "is-collapsed");
    updateSidebarState();
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") toggleSidebar(false);
  });

  updateSidebarState();
});




/*NOTIFICATION BADGE*/
const aboutDashboardBadge = document.getElementById("adminAlertBadge");

async function updateAboutDashboardBadge() {
  if (!aboutDashboardBadge) return;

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

    aboutDashboardBadge.textContent = count > 99 ? "99+" : String(count);
    aboutDashboardBadge.hidden = count === 0;
    aboutDashboardBadge.style.display = count === 0 ? "none" : "inline-flex";
  } catch (error) {
    console.error("About dashboard badge error:", error);
  }
}

updateAboutDashboardBadge();
setInterval(updateAboutDashboardBadge, 3000);