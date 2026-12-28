(() => {
  "use strict";

  const modal = document.getElementById("logoutModal");
  const cancelBtn = document.getElementById("cancelLogoutBtn");
  const closeBtn = document.getElementById("cancelLogoutClose");

  if (!modal) return;

  function openLogoutModal(event) {
    if (event) event.preventDefault();
    modal.hidden = false;
    modal.setAttribute("aria-hidden", "false");
    if (cancelBtn) cancelBtn.focus();
  }

  function closeLogoutModal() {
    modal.hidden = true;
    modal.setAttribute("aria-hidden", "true");
  }

  document.addEventListener("click", (event) => {
    const trigger = event.target.closest(".logout-link, #logoutTrigger");
    if (trigger) {
      openLogoutModal(event);
      return;
    }

    if (event.target === modal) {
      closeLogoutModal();
    }
  });

  if (cancelBtn) cancelBtn.addEventListener("click", closeLogoutModal);
  if (closeBtn) closeBtn.addEventListener("click", closeLogoutModal);

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && !modal.hidden) {
      closeLogoutModal();
    }
  });
})();