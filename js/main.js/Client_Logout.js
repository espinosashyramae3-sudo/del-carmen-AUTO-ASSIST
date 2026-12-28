(() => {
  "use strict";

  const logoutLinks = [...document.querySelectorAll(
    '.logout-link[href$="Client_Log Out.php"], .logout-link#logoutTrigger'
  )];
  const logoutPageCountdown = document.querySelector("[data-logout-countdown]");
  const logoutPageLoginLink = document.querySelector("[data-logout-login]");
  if (logoutLinks.length === 0 && !logoutPageCountdown) return;

  const logoutExitUrl = new URL("../../php/logout.php?target=exit", window.location.href).href;
  const logoutLoginUrl = new URL("../../php/logout.php?target=login", window.location.href).href;
  const redirectDelaySeconds = 30;
  let redirectIntervalId = null;
  let redirectDeadline = null;

  function leaveToAppEntry() {
    stopRedirectCountdown();
    window.location.assign(logoutExitUrl);
  }

  function stopRedirectCountdown() {
    if (redirectIntervalId !== null) {
      window.clearInterval(redirectIntervalId);
      redirectIntervalId = null;
    }
    redirectDeadline = null;
  }

  function startRedirectCountdown(countdownElement) {
    stopRedirectCountdown();
    redirectDeadline = Date.now() + redirectDelaySeconds * 1000;

    function updateCountdown() {
      const remainingSeconds = Math.max(
        0,
        Math.ceil((redirectDeadline - Date.now()) / 1000)
      );
      countdownElement.textContent = String(remainingSeconds);

      if (remainingSeconds === 0) leaveToAppEntry();
    }

    updateCountdown();
    redirectIntervalId = window.setInterval(updateCountdown, 250);
  }

  if (logoutPageCountdown) {
    startRedirectCountdown(logoutPageCountdown);
  }
  if (logoutPageLoginLink) {
    logoutPageLoginLink.setAttribute("href", logoutLoginUrl);
  }
  logoutPageLoginLink?.addEventListener("click", stopRedirectCountdown, { once: true });

  if (logoutLinks.length === 0) return;

  const dialog = document.createElement("dialog");
  dialog.className = "logout-dialog";
  dialog.setAttribute("aria-labelledby", "logoutDialogTitle");
  dialog.setAttribute("aria-describedby", "logoutDialogMessage");
  dialog.innerHTML = `
    <div class="logout-dialog-inner">
      <button class="logout-dialog-close" type="button" aria-label="Close dialog">×</button>
      <p class="logout-dialog-message" id="logoutDialogMessage">Are you sure you want to log out?</p>
      <h2 class="logout-dialog-title" id="logoutDialogTitle">Log out of your account?</h2>
      <div class="logout-dialog-actions">
        <button class="logout-dialog-button logout-dialog-button-cancel" type="button" data-logout-cancel>Cancel</button>
        <button class="logout-dialog-button logout-dialog-button-confirm" type="button" data-logout-confirm>Log out</button>
      </div>
      <p class="logout-dialog-help">You can log in again at any time.</p>
    </div>
  `;
  document.body.append(dialog);

  const closeButton = dialog.querySelector(".logout-dialog-close");
  const message = dialog.querySelector("#logoutDialogMessage");
  const title = dialog.querySelector("#logoutDialogTitle");
  const actions = dialog.querySelector(".logout-dialog-actions");
  const help = dialog.querySelector(".logout-dialog-help");
  let activeLogoutLink = null;
  let logoutComplete = false;

  function resetDialog() {
    stopRedirectCountdown();
    logoutComplete = false;
    dialog.dataset.state = "confirm";
    closeButton.hidden = false;
    message.textContent = "Are you sure you want to log out?";
    title.textContent = "Log out of your account?";
    actions.innerHTML = `
        <button class="logout-dialog-button logout-dialog-button-cancel" type="button" data-logout-cancel>Cancel</button>
        <button class="logout-dialog-button logout-dialog-button-confirm" type="button" data-logout-confirm>Log out</button>
      `;
    help.textContent = "You can log in again at any time.";
  }

  logoutLinks.forEach((link) => {
    link.addEventListener("click", (event) => {
      event.preventDefault();
      activeLogoutLink = link;
      resetDialog();
      dialog.showModal();
      dialog.querySelector("[data-logout-cancel]").focus();
    });
  });

  dialog.addEventListener("click", (event) => {
    if (event.target.closest("[data-logout-cancel]")) {
      dialog.close();
      activeLogoutLink?.focus();
      return;
    }

    if (event.target.closest("[data-logout-confirm]")) {
      logoutComplete = true;
      dialog.dataset.state = "success";
      closeButton.hidden = true;
      message.textContent = "You have been securely logged out of your account";
      title.textContent = "Logged out successfully";
      actions.innerHTML = `
        <a class="logout-dialog-button logout-dialog-button-exit" href="${logoutExitUrl}">Exit</a>
        <a class="logout-dialog-button logout-dialog-button-login" href="${logoutLoginUrl}">Log In Again</a>
      `;
      help.innerHTML = `Returning to the app in <strong data-logout-countdown>${redirectDelaySeconds}</strong> seconds unless you log in again.`;
      dialog.querySelector(".logout-dialog-button-exit").addEventListener(
        "click",
        stopRedirectCountdown,
        { once: true }
      );
      const loginLink = dialog.querySelector(".logout-dialog-button-login");
      loginLink.addEventListener("click", stopRedirectCountdown, { once: true });
      startRedirectCountdown(dialog.querySelector("[data-logout-countdown]"));
      loginLink.focus();
      return;
    }

    if (event.target === dialog && logoutComplete) {
      leaveToAppEntry();
    } else if (event.target === dialog) {
      dialog.close();
      activeLogoutLink?.focus();
    }
  });

  closeButton.addEventListener("click", () => {
    if (logoutComplete) {
      leaveToAppEntry();
      return;
    }

    dialog.close();
    activeLogoutLink?.focus();
  });

  dialog.addEventListener("cancel", (event) => {
    if (logoutComplete) {
      event.preventDefault();
      leaveToAppEntry();
    } else {
      activeLogoutLink?.focus();
    }
  });
})();