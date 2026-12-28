
<?php
require_once __DIR__ . "/../php/auth_helpers.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#e0bf17">
    <meta name="description" content="Sign in to your Del Carmen Poblacion Auto Assist admin account.">
    <meta name="referrer" content="no-referrer">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <title>User Login | Del Carmen Poblacion Auto Assist</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<link rel="stylesheet" href="../css/style.css/User_login.css?v=2">

<script src="../js/main.js/User_login.js?v=2" defer></script>
</head>

<body>

<main class="sign-in-page">

    <section class="sign-in-layout" aria-label="Admin account access">

        <aside class="brand-panel" aria-label="Del Carmen Poblacion Auto Assist">

            <div class="brand-copy">

                <img
                    class="brand-logo"
                    src="../assets/images/logo.img/DCL Carmen Tropical Auto Shield.png"
                    alt="Del Carmen Poblacion Auto Assist Logo"
                >

                <h1>Find Local Vehicle<br>Repair Services</h1>

            </div>

        </aside>

        <section class="account-panel" aria-labelledby="formTitle">

            <div class="form-content">

                <p class="form-kicker">DEL CARMEN · SIARGAO</p>

                <h2 id="formTitle">Welcome    Dear   User</h2>

                <p class="form-description" id="formDescription">
                    Sign in to manage local vehicle repair services.
                </p>

                <form
                    class="account-form"
                    id="accountForm"
                    method="POST"
                    action="../php/authentication.php"
                    novalidate
                >

                    <input
                        type="hidden"
                        name="mode"
                        id="formMode"
                        value="login"
                    >
                    <input type="hidden" name="login_context" value="unified">
                    <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">

                    <!-- Full Name -->
                    <label class="input-row name-row" id="nameRow" hidden>

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"></circle>
                            <path d="M4 21a8 8 0 0 1 16 0"></path>
                        </svg>

                        <input
                            id="fullName"
                            name="name"
                            type="text"
                            autocomplete="name"
                            placeholder="Enter your full name"
                            aria-label="Full name"
                            maxlength="150"
                        >

                    </label>

                    <!-- Email -->
                    <label class="input-row">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                            <path d="m4 7 8 6 8-6"></path>
                        </svg>

                        <input
                            id="email"
                            name="email"
                            type="email"
                            autocomplete="email"
                            placeholder="Enter your email"
                            aria-label="Email address"
                            required
                        >

                    </label>

                    <!-- Role Selection -->
                    <label class="input-row role-row" id="roleRow" hidden>

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="4"></circle>
                            <path d="M4 21a8 8 0 0 1 16 0"></path>
                        </svg>

                        <select
                            id="role"
                            name="role"
                            aria-label="Account role"
                        >
                            <option value="customer">Customer</option>
                            <option value="admin">Admin</option>
                        </select>

                    </label>

                    <!-- Password -->
                    <label class="input-row password-row">

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                            <circle cx="12" cy="15" r="1"></circle>
                        </svg>

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="Enter your password"
                            aria-label="Password"
                            required
                            minlength="8"
                        >

                        <button
                            class="visibility-toggle"
                            type="button"
                            data-visibility-target="password"
                            data-visibility-label="password"
                            aria-label="Show password"
                            aria-pressed="false"
                        >
                            <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>

                            <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4-.8"></path>
                            </svg>
                        </button>

                    </label>


                    <!-- Confirm Password -->
                    <label class="input-row password-row confirm-row" id="confirmRow" hidden>

                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                            <circle cx="12" cy="15" r="1"></circle>
                        </svg>

                        <input
                            id="confirmPassword"
                            name="confirmPassword"
                            type="password"
                            autocomplete="new-password"
                            placeholder="Confirm your password"
                            aria-label="Confirm password"
                            minlength="8"
                        >

                        <button
                            class="visibility-toggle"
                            type="button"
                            data-visibility-target="confirmPassword"
                            data-visibility-label="confirm password"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                        >
                            <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>

                            <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7a14.8 14.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4-.8"></path>
                            </svg>
                        </button>

                    </label>

                    <!-- Forgot Password -->
                    <div class="form-links">

                        <button
                            class="text-action forgot-action"
                            id="forgotPassword"
                            type="button"
                        >
                            Forgot password?
                        </button>

                    </div>









                    

                    <!-- Submit -->
                    <button class="submit-button" id="submitButton" type="submit">
                        Log In
                    </button>

                  <!-- Google Login -->
<a href="../php/google_auth.php?flow=customer"
   class="google-button"
   id="googleButton">

    <img
        class="google-logo-icon"
        src="../assets/images/logo.img/Google%20Logo.png"
        alt=""
        aria-hidden="true"
    >

    <span>Continue with Google</span>

</a>

                    <!-- PHP response messages -->
                    <p
                        class="form-message"
                        id="formMessage"
                        role="status"
                        aria-live="polite"
                        hidden
                    ></p>

                </form>

                <!-- Switch Account Mode -->
                <p class="account-switch" id="accountSwitch">

                    Don’t have an account?

                    <button class="text-action" id="switchMode" type="button">
                        Create Account
                    </button>

                </p>

            </div>

        </section>

    </section>

</main>

<div class="modal-overlay" id="authModal" hidden>
    <section
        class="modal-content"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modalTitle"
        aria-describedby="modalDescription"
    >
        <button class="modal-close" id="modalClose" type="button" aria-label="Close dialog">
            &times;
        </button>
        <h2 id="modalTitle"></h2>
        <p id="modalDescription"></p>

        <form class="modal-form" id="loginModalForm" hidden>
            <input type="hidden" name="mode" value="login">
            <input type="hidden" name="login_context" value="unified">
            <input type="hidden" name="csrf_token" value="<?= escape_html(csrf_token()) ?>">
            <label class="input-row">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <path d="m4 7 8 6 8-6"></path>
                </svg>
                <input
                    id="modalLoginEmail"
                    name="email"
                    type="email"
                    autocomplete="email"
                    placeholder="Enter your email"
                    aria-label="Email address"
                    required
                >
            </label>
            <label class="input-row password-row">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                    <circle cx="12" cy="15" r="1"></circle>
                </svg>
                <input
                    id="modalLoginPassword"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    aria-label="Password"
                    required
                >
                <button
                    class="visibility-toggle"
                    type="button"
                    data-visibility-target="modalLoginPassword"
                    data-visibility-label="password"
                    aria-label="Show password"
                    aria-pressed="false"
                >
                    <svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                        <path d="M9.9 5.2A10.7 10.7 0 0 1 12 5c6.5 0 10 7 10 7s-3.5 7-10 7a10.5 10.5 0 0 1-4-.8"></path>
                    </svg>
                </button>
            </label>
            <button class="modal-submit-btn" type="submit">Log In</button>
        </form>

        <form class="modal-form" id="forgotModalForm" hidden>
            <input type="hidden" name="mode" value="request_password_reset">
            <input type="hidden" name="account_role" value="admin">
            <label class="input-row">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                    <path d="m4 7 8 6 8-6"></path>
                </svg>
                <input
                    id="forgotEmail"
                    name="email"
                    type="email"
                    autocomplete="email"
                    placeholder="Enter your account email"
                    aria-label="Account email address"
                    required
                >
            </label>
            <button class="modal-submit-btn" type="submit">Request reset link</button>
        </form>

        <form class="modal-form" id="resetModalForm" hidden>
            <input type="hidden" name="mode" value="reset_password">
            <input type="hidden" name="account_role" value="admin">
            <input type="hidden" id="resetToken" name="token">
            <label class="input-row password-row">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                    <circle cx="12" cy="15" r="1"></circle>
                </svg>
                <input
                    id="resetPassword"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Enter your new password"
                    aria-label="New password"
                    minlength="8"
                    required
                >
            </label>
            <label class="input-row password-row">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                    <circle cx="12" cy="15" r="1"></circle>
                </svg>
                <input
                    id="resetConfirmPassword"
                    name="confirmPassword"
                    type="password"
                    autocomplete="new-password"
                    placeholder="Confirm your new password"
                    aria-label="Confirm new password"
                    minlength="8"
                    required
                >
            </label>
            <button class="modal-submit-btn" type="submit">Save new password</button>
        </form>
      
        <p class="modal-status" id="modalStatus" role="status" aria-live="polite" hidden></p>
        <button class="modal-submit-btn modal-action" id="modalAction" type="button" hidden>Close</button>
    </section>
</div>

<script>
    // Display PHP response messages after redirect
    const params = new URLSearchParams(window.location.search);
    const messageElement = document.getElementById("formMessage");

    const successMessage = params.get("success");
    const errorMessage = params.get("error");

    if (successMessage) {
        messageElement.textContent = successMessage;
        messageElement.hidden = false;
    } else if (errorMessage) {
        messageElement.textContent = errorMessage;
        messageElement.hidden = false;
    }
</script>

</body>
</html>
"



