(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("settingsSearch");
  const clearSearch = document.getElementById("clearSearch");
  const searchEmpty = document.getElementById("searchEmpty");
  const status = document.getElementById("settingsStatus");
  const rows = [...document.querySelectorAll(".setting-row[data-search]")];
  const groups = [...document.querySelectorAll(".settings-group")];
  const toggles = [...document.querySelectorAll(".preference-toggle")];

  if (
    !sidebar ||
    !menuToggle ||
    !searchInput ||
    !clearSearch ||
    !searchEmpty ||
    !status ||
    rows.length === 0 ||
    toggles.length === 0
  ) {
    throw new Error("Customer settings page is missing required controls or settings.");
  }

  function announce(message) {
    status.textContent = message;
    status.classList.add("is-visible");
    window.clearTimeout(announce.timeoutId);
    announce.timeoutId = window.setTimeout(() => {
      status.classList.remove("is-visible");
      status.textContent = "";
    }, 3200);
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

  function updateSwitchLabel(toggle) {
    const state = toggle.closest(".switch-control").querySelector(".switch-state");
    state.textContent = toggle.checked ? "On" : "Off";
  }

  toggles.forEach((toggle) => {
    const storageKey = `delCarmen.customerSettings.${toggle.dataset.preference}`;

    try {
      const savedValue = window.localStorage.getItem(storageKey);
      if (savedValue === "true" || savedValue === "false") {
        toggle.checked = savedValue === "true";
      }
    } catch (error) {
      announce("Could not load saved preferences. Browser storage may be unavailable.");
    }

    updateSwitchLabel(toggle);
    toggle.addEventListener("change", () => {
      updateSwitchLabel(toggle);
      document.body.classList.toggle(
        "reduce-motion",
        document.querySelector('[data-preference="reduceMotion"]').checked
      );

      try {
        window.localStorage.setItem(storageKey, String(toggle.checked));
        announce("Preference saved in this browser.");
      } catch (error) {
        announce("Could not save this preference. It will reset when you leave this page.");
      }
    });
  });

  document.body.classList.toggle(
    "reduce-motion",
    document.querySelector('[data-preference="reduceMotion"]').checked
  );

  function filterSettings() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleRows = 0;

    rows.forEach((row) => {
      const text = `${row.dataset.search || ""} ${row.textContent}`.toLocaleLowerCase();
      const matches = !query || text.includes(query);
      row.hidden = !matches;
      if (matches) visibleRows += 1;
    });

    groups.forEach((group) => {
      group.hidden = !group.querySelector(".setting-row:not([hidden])");
    });

    clearSearch.hidden = query.length === 0;
    searchEmpty.hidden = visibleRows > 0;
  }

  searchInput.addEventListener("input", filterSettings);
  clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    filterSettings();
    searchInput.focus();
  });

  filterSettings();
})();
