document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("settingsSearch");
  const settingItems = Array.from(document.querySelectorAll(".setting-item[data-search]"));
  const groups = Array.from(document.querySelectorAll(".settings-group"));
  const toggles = Array.from(document.querySelectorAll(".preference-toggle"));
  const emptyState = document.getElementById("emptyState");
  const status = document.getElementById("settingsStatus");
  const isMobile = window.matchMedia("(max-width: 650px)");

  function announce(message) {
    status.textContent = message;
    status.classList.add("is-visible");

    window.clearTimeout(announce.timeoutId);
    announce.timeoutId = window.setTimeout(function () {
      status.classList.remove("is-visible");
      status.textContent = "";
    }, 3000);
  }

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

  function filterSettings() {
    const query = searchInput.value.trim().toLowerCase();
    let visibleCount = 0;

    settingItems.forEach(function (item) {
      const searchableText = (item.dataset.search + " " + item.textContent).toLowerCase();
      const matches = searchableText.includes(query);
      item.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    groups.forEach(function (group) {
      group.hidden = !group.querySelector(".setting-item:not([hidden])");
    });

    emptyState.hidden = visibleCount > 0;
  }

  searchInput.addEventListener("input", filterSettings);

  toggles.forEach(function (toggle) {
    const storageKey = "delCarmen.adminSettings." + toggle.dataset.preference;

    try {
      const savedValue = window.localStorage.getItem(storageKey);
      if (savedValue === "true" || savedValue === "false") {
        toggle.checked = savedValue === "true";
      }
    } catch (error) {
      announce("Could not load saved preferences. Your browser may have storage disabled.");
    }

    function updateSwitchLabel() {
      toggle.closest(".switch-control").querySelector(".switch-state").textContent =
        toggle.checked ? "On" : "Off";
    }

    updateSwitchLabel();
    toggle.addEventListener("change", function () {
      updateSwitchLabel();
      document.body.classList.toggle(
        "reduce-motion",
        document.querySelector('[data-preference="reduceMotion"]').checked
      );

      try {
        window.localStorage.setItem(storageKey, String(toggle.checked));
        announce("Preference saved.");
      } catch (error) {
        announce("Could not save this preference. It will reset when you leave this page.");
      }
    });
  });

  document.body.classList.toggle(
    "reduce-motion",
    document.querySelector('[data-preference="reduceMotion"]').checked
  );

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") toggleSidebar(false);
  });

  updateSidebarState();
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





