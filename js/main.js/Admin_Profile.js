document.addEventListener("DOMContentLoaded", function () {
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const form = document.getElementById("profileForm");
  const status = document.getElementById("profileStatus");
  const nameHeading = document.getElementById("profileNameHeading");
  const accountName = document.querySelector(".account-copy strong");
  const accountRole = document.querySelector(".account-copy small");
  const roleHeading = document.getElementById("profileRoleHeading");
  const businessHeading = document.getElementById("profileBusinessHeading");
  const isMobile = window.matchMedia("(max-width: 650px)");
  const storageKey = "delCarmen.adminProfile";
  const fields = ["fullName", "role", "email", "phone", "businessName", "serviceArea", "businessHours", "services"];

  function announce(message) {
    status.textContent = message;
    status.classList.add("is-visible");

    window.clearTimeout(announce.timeoutId);
    announce.timeoutId = window.setTimeout(function () {
      status.classList.remove("is-visible");
      status.textContent = "";
    }, 3500);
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

  try {
    const savedProfile = window.localStorage.getItem(storageKey);
    if (savedProfile) {
      const profile = JSON.parse(savedProfile);
      if (profile && typeof profile === "object" && !Array.isArray(profile)) {
        fields.forEach(function (fieldName) {
          if (typeof profile[fieldName] === "string") {
            form.elements.namedItem(fieldName).value = profile[fieldName];
          }
        });
      }
    }
  } catch (error) {
    announce("Could not load the saved profile. Check whether browser storage is available.");
  }

  function updateDisplayedProfile() {
    const name = form.elements.namedItem("fullName").value.trim() || "Admin profile";
    const role = form.elements.namedItem("role").value.trim() || "Shop Administrator";
    const business = form.elements.namedItem("businessName").value.trim() || "Repair service";
    nameHeading.textContent = name;
    accountName.textContent = name;
    accountRole.textContent = role;
    roleHeading.textContent = role;
    businessHeading.textContent = business;
  }

  ["fullName", "role", "businessName"].forEach(function (fieldName) {
    form.elements.namedItem(fieldName).addEventListener("input", updateDisplayedProfile);
  });

  updateDisplayedProfile();

  form.addEventListener("submit", function (event) {
    event.preventDefault();

    if (!form.reportValidity()) return;

    const profile = {};
    fields.forEach(function (fieldName) {
      profile[fieldName] = form.elements.namedItem(fieldName).value.trim();
    });

    try {
      window.localStorage.setItem(storageKey, JSON.stringify(profile));
      updateDisplayedProfile();
      announce("Profile saved on this device.");
    } catch (error) {
      announce("Could not save the profile. Check whether browser storage is available.");
    }
  });

  document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") toggleSidebar(false);
  });

  updateSidebarState();
});




/*NOTIFICATION BADGE*/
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