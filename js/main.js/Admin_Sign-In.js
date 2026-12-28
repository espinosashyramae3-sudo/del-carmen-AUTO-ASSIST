const accountForm = document.getElementById("accountForm");
const formMessage = document.getElementById("formMessage");
const submitButton = document.getElementById("submitButton");
const formMode = document.getElementById("formMode");
const formTitle = document.getElementById("formTitle");
const formDescription = document.getElementById("formDescription");
const fullName = document.getElementById("fullName");
const nameRow = document.getElementById("nameRow");
const password = document.getElementById("password");
const confirmPassword = document.getElementById("confirmPassword");
const confirmRow = document.getElementById("confirmRow");
const roleRow = document.getElementById("roleRow");
const role = document.getElementById("role");
const switchMode = document.getElementById("switchMode");
const accountSwitch = document.getElementById("accountSwitch");
const forgotPassword = document.getElementById("forgotPassword");
let isCreatingAccount = false;

document.querySelectorAll("[data-visibility-target]").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.visibilityTarget);
    const showPassword = input.type === "password";

    input.type = showPassword ? "text" : "password";
    button.setAttribute("aria-pressed", String(showPassword));
    button.setAttribute(
      "aria-label",
      `${showPassword ? "Hide" : "Show"} ${button.dataset.visibilityLabel}`
    );
  });
});

switchMode.addEventListener("click", () => {
  isCreatingAccount = !isCreatingAccount;
  accountForm.reset();
  formMessage.hidden = true;

  nameRow.hidden = !isCreatingAccount;
  confirmRow.hidden = !isCreatingAccount;
  roleRow.hidden = !isCreatingAccount;
  fullName.required = isCreatingAccount;
  confirmPassword.required = isCreatingAccount;
  role.required = isCreatingAccount;
  password.minLength = isCreatingAccount ? 8 : 0;
  confirmPassword.minLength = isCreatingAccount ? 8 : 0;
  password.autocomplete = isCreatingAccount ? "new-password" : "current-password";
  formMode.value = isCreatingAccount ? "register" : "login";

  formTitle.textContent = isCreatingAccount ? "Create your account" : "Welcome Admin";
  formDescription.textContent = isCreatingAccount
    ? "Create an account to access local vehicle repair services."
    : "Sign in to access your admin account and manage repair services.";
  submitButton.textContent = isCreatingAccount ? "Create Account" : "Log In";
  accountSwitch.firstChild.textContent = isCreatingAccount
    ? "Already have an account? "
    : "Don’t have an account? ";
  switchMode.textContent = isCreatingAccount ? "Sign In" : "Create Account";
  forgotPassword.hidden = isCreatingAccount;
});

accountForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  formMessage.hidden = true;

  if (!accountForm.reportValidity()) return;

  if (isCreatingAccount && password.value !== confirmPassword.value) {
    confirmPassword.setCustomValidity("Passwords do not match.");
    confirmPassword.reportValidity();
    confirmPassword.setCustomValidity("");
    return;
  }

  submitButton.disabled = true;
  try {
    const response = await fetch(accountForm.action, {
      method: "POST",
      body: new FormData(accountForm),
      headers: { Accept: "application/json" },
      credentials: "same-origin"
    });
    const result = await response.json();

    formMessage.textContent = result.message || "Unable to continue.";
    formMessage.hidden = false;

    if (result.success && result.redirect) {
      const destination = new URL(result.redirect, accountForm.action).href;
      if (isCreatingAccount) {
        window.setTimeout(() => window.location.assign(destination), 900);
      } else {
        window.location.assign(destination);
      }
    }
  } catch {
    formMessage.textContent = "We could not connect to the server. Please try again.";
    formMessage.hidden = false;
  } finally {
    submitButton.disabled = false;
  }
});

const email = document.getElementById("email");
const googleButton = document.getElementById("googleButton");
const authModal = document.getElementById("authModal");
const modalTitle = document.getElementById("modalTitle");
const modalDescription = document.getElementById("modalDescription");
const modalClose = document.getElementById("modalClose");
const modalAction = document.getElementById("modalAction");
const modalLoginForm = document.getElementById("loginModalForm");
const forgotModalForm = document.getElementById("forgotModalForm");
const forgotEmail = document.getElementById("forgotEmail");
const resetModalForm = document.getElementById("resetModalForm");
const resetPassword = document.getElementById("resetPassword");
const resetConfirmPassword = document.getElementById("resetConfirmPassword");
const googleModalForm = document.getElementById("googleModalForm");
const modalStatus = document.getElementById("modalStatus");
const modalForms = [modalLoginForm, forgotModalForm, resetModalForm, googleModalForm];

function openModal(mode) {
  const content = {
    login: ["Sign in to your account", "Enter your account details to continue."],
    forgot: ["Reset your password", "Enter the email address linked to your account."],
    reset: ["Choose a new password", "Use at least 8 characters for your new password."],
    google: ["Continue with Google", "Continue securely using your Google account."]
  }[mode];

  modalTitle.textContent = content[0];
  modalDescription.textContent = content[1];
  modalDescription.hidden = false;
  modalForms.forEach(form => {
    form.hidden = form.id !== `${mode}ModalForm`;
  });
  modalStatus.hidden = true;
  modalStatus.textContent = "";
  modalAction.hidden = true;
  authModal.hidden = false;
  const firstInput = authModal.querySelector('form:not([hidden]) input:not([type="hidden"])');
  (firstInput || modalClose).focus();
}

function showModalStatus(title, message) {
  modalTitle.textContent = title;
  modalDescription.textContent = "";
  modalDescription.hidden = true;
  authModal.hidden = false;
  modalForms.forEach(form => { form.hidden = true; });
  modalStatus.textContent = message;
  modalStatus.hidden = false;
  modalAction.hidden = false;
  modalAction.focus();
}

function closeModal() {
  authModal.hidden = true;
  modalDescription.hidden = false;
}

async function submitAuthentication(form) {
  const formSubmitButton = form.querySelector('[type="submit"]');
  formSubmitButton.disabled = true;

  try {
    const response = await fetch(accountForm.action, {
      method: "POST",
      body: new FormData(form),
      headers: { Accept: "application/json" },
      credentials: "same-origin"
    });
    const result = await response.json();
    showModalStatus(result.success ? "Success" : "Unable to continue", result.message || "Unable to continue.");

    if (result.redirect) {
      window.setTimeout(() => {
        window.location.assign(new URL(result.redirect, accountForm.action).href);
      }, 900);
    }
  } catch {
    showModalStatus("Unable to connect", "We could not complete your request. Please try again.");
  } finally {
    formSubmitButton.disabled = false;
  }
}

forgotPassword.addEventListener("click", () => {
  forgotEmail.value = email.value;
  openModal("forgot");
});

googleButton.addEventListener("click", () => openModal("google"));
modalClose.addEventListener("click", closeModal);
modalAction.addEventListener("click", closeModal);

modalLoginForm.addEventListener("submit", event => {
  event.preventDefault();
  modalLoginForm.querySelector('[name="mode"]').value = "admin_login";
  submitAuthentication(modalLoginForm);
});

forgotModalForm.addEventListener("submit", event => {
  event.preventDefault();
  submitAuthentication(forgotModalForm);
});

resetModalForm.addEventListener("submit", event => {
  event.preventDefault();
  resetConfirmPassword.setCustomValidity("");
  if (resetPassword.value !== resetConfirmPassword.value) {
    resetConfirmPassword.setCustomValidity("Passwords do not match.");
    resetConfirmPassword.reportValidity();
    return;
  }
  submitAuthentication(resetModalForm);
});

googleModalForm.addEventListener("submit", event => {
  event.preventDefault();
  window.location.assign("../../php/google_auth.php?flow=admin");
});

authModal.addEventListener("click", event => {
  if (event.target === authModal) closeModal();
});

document.addEventListener("keydown", event => {
  if (event.key === "Escape" && !authModal.hidden) closeModal();
});
