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
