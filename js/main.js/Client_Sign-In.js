
const accountForm = document.getElementById("accountForm");
const email = document.getElementById("email");
const formTitle = document.getElementById("formTitle");
const formDescription = document.getElementById("formDescription");
const nameRow = document.getElementById("nameRow");
const fullName = document.getElementById("fullName");
const confirmRow = document.getElementById("confirmRow");
const confirmPassword = document.getElementById("confirmPassword");
const password = document.getElementById("password");
const submitButton = document.getElementById("submitButton");
const forgotPassword = document.getElementById("forgotPassword");
const switchMode = document.getElementById("switchMode");
const accountSwitch = document.getElementById("accountSwitch");
const googleButton = document.getElementById("googleButton");
const formMessage = document.getElementById("formMessage");
const formMode = document.getElementById("formMode");
const authModal = document.getElementById("authModal");
const modalTitle = document.getElementById("modalTitle");
const modalDescription = document.getElementById("modalDescription");
const modalClose = document.getElementById("modalClose");
const modalAction = document.getElementById("modalAction");
const modalLoginForm = document.getElementById("loginModalForm");
const modalLoginEmail = document.getElementById("modalLoginEmail");
const modalLoginPassword = document.getElementById("modalLoginPassword");
const forgotModalForm = document.getElementById("forgotModalForm");
const forgotEmail = document.getElementById("forgotEmail");
const resetModalForm = document.getElementById("resetModalForm");
const resetPassword = document.getElementById("resetPassword");
const resetConfirmPassword = document.getElementById("resetConfirmPassword");
const googleModalForm = document.getElementById("googleModalForm");
const modalStatus = document.getElementById("modalStatus");
const modalForms = [modalLoginForm, forgotModalForm, resetModalForm, googleModalForm];

let isCreatingAccount = false;

function openModal(mode) {
    const modalContent = {
        login: {
            title: "Sign in to your account",
            description: "Enter your account details to continue."
        },
        forgot: {
            title: "Reset your password",
            description: "Enter the email address linked to your account."
        },
        reset: {
            title: "Choose a new password",
            description: "Use at least 8 characters for your new password."
        },
        google: {
            title: "Continue with Google",
            description: "Continue securely using your Google account."
        }
    }[mode];

    modalTitle.textContent = modalContent.title;
    modalDescription.textContent = modalContent.description;
    modalForms.forEach(form => {
        form.hidden = form.id !== `${mode}ModalForm`;
    });
    modalStatus.hidden = true;
    modalStatus.textContent = "";
    modalAction.hidden = true;
    authModal.hidden = false;
    const firstInput = authModal.querySelector(
        'form:not([hidden]) input:not([type="hidden"])'
    );
    (firstInput || modalClose).focus();
}

function showModalStatus(title, message) {
    modalTitle.textContent = title;
    modalDescription.textContent = "";
    modalDescription.hidden = true;
    authModal.hidden = false;
    modalForms.forEach(form => {
        form.hidden = true;
    });
    modalStatus.textContent = message;
    modalStatus.hidden = false;
    modalAction.hidden = false;
    modalAction.focus();
}

function closeModal() {
    authModal.hidden = true;
    modalDescription.hidden = false;
}

// Show or hide password
document.querySelectorAll("[data-visibility-target]").forEach(button => {
    button.addEventListener("click", () => {
        const input = document.getElementById(
            button.dataset.visibilityTarget
        );

        const showPassword = input.type === "password";

        input.type = showPassword ? "text" : "password";

        button.setAttribute("aria-pressed", String(showPassword));

        button.setAttribute(
            "aria-label",
            `${showPassword ? "Hide" : "Show"} ${button.dataset.visibilityLabel}`
        );
    });
});

// Switch between login and registration
switchMode.addEventListener("click", () => {

    isCreatingAccount = !isCreatingAccount;

    accountForm.reset();
    formMessage.hidden = true;

    nameRow.hidden = !isCreatingAccount;
    confirmRow.hidden = !isCreatingAccount;

    fullName.required = isCreatingAccount;
    confirmPassword.required = isCreatingAccount;

    password.autocomplete = isCreatingAccount
        ? "new-password"
        : "current-password";

    formMode.value = isCreatingAccount ? "register" : "login";

    formTitle.textContent = isCreatingAccount
        ? "Create your account"
        : "Welcome, dear users";

    formDescription.textContent = isCreatingAccount
        ? "Create an account to access local vehicle repair services."
        : "Sign in to access your account and request vehicle repair services.";

    submitButton.textContent = isCreatingAccount
        ? "Create Account"
        : "Sign In";

    accountSwitch.firstChild.textContent = isCreatingAccount
        ? "Already have an account? "
        : "Don’t have an account? ";

    switchMode.textContent = isCreatingAccount
        ? "Sign In"
        : "Create Account";

    forgotPassword.hidden = isCreatingAccount;
});

// Clear password error
confirmPassword.addEventListener("input", () => {
    confirmPassword.setCustomValidity("");
});

password.addEventListener("input", () => {
    password.setCustomValidity("");
});

// Validate the form, then submit credentials to the existing database-backed endpoint.
accountForm.addEventListener("submit", event => {

    if (!isCreatingAccount) {
        if (!accountForm.reportValidity()) {
            event.preventDefault();
        }
        return;
    }

    confirmPassword.setCustomValidity("");
    password.setCustomValidity("");

    if (!accountForm.reportValidity()) {
        event.preventDefault();
        return;
    }

    if (isCreatingAccount && password.value.length < 8) {
        event.preventDefault();

        password.setCustomValidity(
            "Password must be at least 8 characters."
        );

        password.reportValidity();
        password.setCustomValidity("");

        return;
    }

    if (isCreatingAccount &&
        password.value !== confirmPassword.value) {

        event.preventDefault();

        confirmPassword.setCustomValidity(
            "Passwords do not match."
        );

        confirmPassword.reportValidity();

        return;
    }

    event.preventDefault();
    submitAuthentication(accountForm);
});

forgotPassword.addEventListener("click", () => {
    forgotEmail.value = email.value;
    openModal("forgot");
});

googleButton.addEventListener("click", () => {
    openModal("google");
});

modalClose.addEventListener("click", closeModal);
modalAction.addEventListener("click", closeModal);

modalLoginForm.addEventListener("submit", event => {
    event.preventDefault();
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
googleModalForm.addEventListener("submit", async event => {
    event.preventDefault();
    const submitBtn = googleModalForm.querySelector('[type="submit"]');
    submitBtn.disabled = true;

    try {
        // Send your typed email and password to google_auth.php
        const response = await fetch("../php/google_auth.php", {
            method: "POST",
            body: new FormData(googleModalForm),
            headers: { Accept: "application/json" },
            credentials: "same-origin"
        });

        const result = await response.json();

        // Show success or error inside the modal
        showModalStatus(
            result.success ? "Success" : "Unable to continue",
            result.message || "Unable to continue."
        );

        // If login matched your database, open the homepage
        if (result.success && result.redirect) {
            window.setTimeout(() => {
                window.location.assign(result.redirect);
            }, 900);
        }
    } catch {
        showModalStatus(
            "Unable to connect",
            "We could not complete your request. Please try again."
        );
    } finally {
        submitBtn.disabled = false;
    }
});

authModal.addEventListener("click", event => {
    if (event.target === authModal) {
        closeModal();
    }
});

document.addEventListener("keydown", event => {
    if (event.key === "Escape" && !authModal.hidden) {
        closeModal();
    }
});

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

        if (!result.message) {
            throw new Error("The server returned an unexpected response.");
        }

        showModalStatus(
            result.success ? "Success" : "Unable to continue",
            result.message
        );

        if (result.redirect) {
            window.setTimeout(() => {
                window.location.assign(
                    new URL(result.redirect, accountForm.action).href
                );
            }, 900);
        } else if (result.success && isCreatingAccount) {
            accountForm.reset();
            switchMode.click();
        } else if (result.success && form === resetModalForm) {
            resetModalForm.reset();
            window.history.replaceState(null, "", window.location.pathname);
        }
    } catch (error) {
        showModalStatus(
            "Unable to connect",
            "We could not complete your request. Please check your connection and try again."
        );
    } finally {
        formSubmitButton.disabled = false;
    }
}

const resetTokenFromUrl = new URLSearchParams(window.location.hash.slice(1)).get("reset_token")
    || new URLSearchParams(window.location.search).get("reset_token");
if (resetTokenFromUrl) {
    document.getElementById("resetToken").value = resetTokenFromUrl;
    window.history.replaceState(null, "", window.location.pathname);
    openModal("reset");
}

const redirectParams = new URLSearchParams(window.location.search);
const redirectError = redirectParams.get("error");
const redirectSuccess = redirectParams.get("success");
if (redirectError || redirectSuccess) {
    formMessage.hidden = true;
    showModalStatus(
        redirectError ? "Unable to continue" : "Success",
        redirectError || redirectSuccess
    );
    window.history.replaceState(null, "", window.location.pathname);
}
