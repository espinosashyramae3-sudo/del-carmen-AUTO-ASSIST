(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const search = document.getElementById("scheduleSearch");
  const appointments = Array.from(document.querySelectorAll(".appointment-card"));
  const searchEmpty = document.getElementById("scheduleSearchEmpty");
  const scheduleEmpty = document.getElementById("scheduleEmptyState");

  if (!sidebar || !menuToggle) {
    throw new Error("Customer schedule is missing its navigation controls.");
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

  search.addEventListener("input", () => {
    const query = search.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    appointments.forEach((appointment) => {
      const matches = (appointment.dataset.search + " " + appointment.textContent)
        .toLocaleLowerCase()
        .includes(query);
      appointment.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    if (scheduleEmpty) scheduleEmpty.hidden = Boolean(query);
    searchEmpty.hidden = visibleCount > 0 || !query;
  });
})();