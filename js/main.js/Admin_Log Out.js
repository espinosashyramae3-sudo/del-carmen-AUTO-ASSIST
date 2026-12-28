(() => {
  "use strict";

  const logoutLinks = [...document.querySelectorAll('.logout-link[href$="logout.php"]')];
  if (logoutLinks.length === 0) return;

  const exitUrl = new URL("../../php/logout.php?target=exit", window.location.href).href;
  const loginUrl = new URL("../../php/logout.php?target=login", window.location.href).href;
  const confirmModal = document.createElement("div");
  confirmModal.className = "admin-logout-modal";
  confirmModal.hidden = true;
  confirmModal.innerHTML = `
    <div class="admin-logout-box" role="dialog" aria-modal="true" aria-labelledby="adminConfirmLogoutTitle">
      <button class="admin-logout-close" type="button" aria-label="Close dialog">×</button>
      <p class="admin-logout-message">Are you sure you want to log out?</p>
      <h2 id="adminConfirmLogoutTitle">Log out of your account?</h2>
      <div class="admin-logout-actions">
        <button class="admin-logout-button admin-logout-cancel" type="button">Cancel</button>
        <button class="admin-logout-button admin-logout-confirm" type="button">Log out</button>
      </div>
      <p class="admin-logout-help">You can log in again at any time.</p>
    </div>
  `;

  const successModal = document.createElement("div");
  successModal.className = "admin-logout-modal";
  successModal.hidden = true;
  successModal.innerHTML = `
    <div class="admin-logout-box" role="dialog" aria-modal="true" aria-labelledby="adminLogoutTitle">
      <button class="admin-logout-close" type="button" aria-label="Exit to landing page">×</button>
      <p class="admin-logout-message">You have been securely logged out of your account</p>
      <h2 id="adminLogoutTitle">Logged out successfully</h2>
      <div class="admin-logout-actions">
        <a class="admin-logout-button admin-logout-exit" href="${exitUrl}">Exit</a>
        <a class="admin-logout-button admin-logout-login" href="${loginUrl}">Log In Again</a>
      </div>
      <p class="admin-logout-help">Returning to the app in <span data-logout-countdown>30</span> seconds.</p>
    </div>
  `;
  document.body.append(confirmModal, successModal);

  const cancelButton = confirmModal.querySelector(".admin-logout-cancel");
  const confirmButton = confirmModal.querySelector(".admin-logout-confirm");
  const closeButton = confirmModal.querySelector(".admin-logout-close");
  const successCloseButton = successModal.querySelector(".admin-logout-close");
  const countdown = successModal.querySelector("[data-logout-countdown]");
  let countdownTimer = null;

  function closeConfirmation() {
    confirmModal.hidden = true;
  }

  function leaveToLanding() {
    window.clearInterval(countdownTimer);
    window.location.assign(exitUrl);
  }

  logoutLinks.forEach((link) => {
    link.addEventListener("click", (event) => {
      event.preventDefault();
      successModal.hidden = true;
      confirmModal.hidden = false;
      cancelButton.focus();
    });
  });

  cancelButton.addEventListener("click", closeConfirmation);
  closeButton.addEventListener("click", closeConfirmation);
  successCloseButton.addEventListener("click", leaveToLanding);
  confirmButton.addEventListener("click", () => {
    closeConfirmation();
    successModal.hidden = false;
    countdown.textContent = "30";
    window.clearInterval(countdownTimer);
    countdownTimer = window.setInterval(() => {
      const remaining = Number(countdown.textContent) - 1;
      countdown.textContent = String(remaining);
      if (remaining <= 0) leaveToLanding();
    }, 1000);
    successModal.querySelector(".admin-logout-login").focus();
  });

  [confirmModal, successModal].forEach((modal) => {
    modal.addEventListener("click", (event) => {
      if (event.target !== modal) return;
      if (modal === confirmModal) closeConfirmation();
      else leaveToLanding();
    });
  });

  successModal.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => window.clearInterval(countdownTimer), { once: true });
  });

  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (!confirmModal.hidden) closeConfirmation();
    else if (!successModal.hidden) leaveToLanding();
  });
})();