// ============================================
// MOBILE NAVIGATION
// ============================================

const links = document.getElementById("links");
const menuBtn = document.getElementById("menuBtn");

menuBtn.addEventListener("click", () => {
  links.classList.toggle("open");
});


links.querySelectorAll("a").forEach((link) => {
  link.addEventListener("click", () => {
    links.classList.remove("open");
  });
});


// ============================================
// REVEAL ELEMENTS WHEN THEY ENTER VIEWPORT
// ============================================

const observer = new IntersectionObserver(
  (entries) => {

    entries.forEach((entry) => {

      if (entry.isIntersecting) {

        entry.target.classList.add("show");

        observer.unobserve(entry.target);
      }

    });

  },
  {
    threshold: 0.12
  }
);


document
  .querySelectorAll(".reveal")
  .forEach((element) => {

    observer.observe(element);

  });


// ============================================
// DEMONSTRATION ETA
// ============================================

let eta = 28;

const etaElement = document.getElementById("eta");


setInterval(() => {

  eta = eta > 1 ? eta - 1 : 28;

  etaElement.textContent = eta;

}, 4000);


// ============================================
// DEMONSTRATION CONTACT FORM
// ============================================

const bookForm = document.getElementById("bookForm");

bookForm?.addEventListener("submit", (event) => {
  event.preventDefault();
  window.location.assign("pages/Continue as.php");
});






const bookingForm = document.getElementById("bookForm");
const roleModal = document.getElementById("roleModal");
const closeRoleModal = document.getElementById("closeRoleModal");

let rolePopupShown = false;

// Show the welcome/role popup when the customer starts typing
if (bookingForm && roleModal) {
  bookingForm.querySelectorAll("input, select, textarea").forEach((field) => {
    field.addEventListener("input", function () {
      showRolePopup();
    });

    // Also show it when a field is clicked or selected
    field.addEventListener("focus", function () {
      showRolePopup();
    });

    field.addEventListener("change", function () {
      showRolePopup();
    });
  });
}

function showRolePopup() {
  if (!roleModal || rolePopupShown) return;

  rolePopupShown = true;
  roleModal.classList.add("show");
  roleModal.setAttribute("aria-hidden", "false");
}

function hideRolePopup() {
  if (!roleModal) return;

  roleModal.classList.remove("show");
  roleModal.setAttribute("aria-hidden", "true");
  rolePopupShown = false;
}

// Close popup and return to the booking form
if (closeRoleModal) {
  closeRoleModal.addEventListener("click", hideRolePopup);
}

// Continue as Customer
document.getElementById("customerBtn")?.addEventListener("click", function () {
  window.location.href = "pages/User_login.php";
});

// Continue as Service Provider
document.getElementById("providerBtn")?.addEventListener("click", function () {
  window.location.href = "pages/User_login.php";
});







document.addEventListener("DOMContentLoaded", function () {
  const bookingForm = document.getElementById("bookForm");
  const getStarted = document.getElementById("getStarted");

  if (!bookingForm || !getStarted) return;

  let roleRequired = false;

  function showSignInRequired(event) {
    if (roleRequired) return;

    roleRequired = true;

    // Reveal the Get Started section.
    getStarted.classList.add("show", "highlight");

    // Stop further typing into the booking fields.
    bookingForm.querySelectorAll("input, select, textarea, button")
      .forEach(function (element) {
        element.disabled = true;
      });

    // Return the user to the top of the page.
    window.scrollTo({
      top: 0,
      behavior: "smooth"
    });

    // Animate the role buttons after scrolling starts.
    setTimeout(function () {
      getStarted.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });

      getStarted.classList.add("highlight");
    }, 400);
  }

  bookingForm.querySelectorAll("input, select, textarea")
    .forEach(function (field) {
      field.addEventListener("focus", showSignInRequired);
      field.addEventListener("input", showSignInRequired);
      field.addEventListener("change", showSignInRequired);
    });

  bookingForm.addEventListener("submit", function (event) {
    event.preventDefault();
    showSignInRequired(event);
  });
});









// ============================================
// GET STARTED NAVIGATION AND ROLE SELECTION
// ============================================

document.addEventListener("DOMContentLoaded", function () {
  const getStartedButton = document.querySelector(
    '.btn-get-started[href="#getStarted"]'
  );

  const getStartedSection = document.getElementById("getStarted");
  const getStartedCard = document.querySelector(".get-started-card");
  const bookForm = document.getElementById("bookForm");

  // Scroll to the role-selection section
  if (getStartedButton && getStartedSection) {
    getStartedButton.addEventListener("click", function (event) {
      event.preventDefault();

      getStartedSection.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });

      if (getStartedCard) {
        getStartedCard.classList.add("show");
      }

      // Close the mobile navigation menu
      const links = document.getElementById("links");
      if (links) {
        links.classList.remove("open");
      }
    });
  }

  // Prevent a service request before sign-in.
  // Typing in the form redirects the user to role selection.
  if (bookForm && getStartedSection) {
    const formFields = bookForm.querySelectorAll(
      "input, select, textarea"
    );

    function requireSignIn(event) {
      event.preventDefault();

      getStartedSection.scrollIntoView({
        behavior: "smooth",
        block: "start"
      });

      if (getStartedCard) {
        getStartedCard.classList.add("show");
      }

    }

    formFields.forEach(function (field) {
      field.addEventListener("focus", requireSignIn);
      field.addEventListener("input", requireSignIn);
      field.addEventListener("change", requireSignIn);
    });

    bookForm.addEventListener("submit", function (event) {
      event.preventDefault();
      requireSignIn(event);
    });
  }
});





const backToTopBtn = document.getElementById('backToTop');

window.addEventListener('scroll', () => {
  if (window.scrollY > 300) {
    backToTopBtn.classList.add('visible');
  } else {
    backToTopBtn.classList.remove('visible');
  }
});

backToTopBtn.addEventListener('click', () => {
  window.scrollTo({ top: 0, behavior: 'smooth' });
});






// ============================================
// JQUERY: BACK TO TOP BUTTON
// ============================================

$(document).ready(function () {

    // Hide the button initially
    $("#backToTop").hide();

    // Show the button when scrolling down
    $(window).on("scroll", function () {
        if ($(this).scrollTop() > 300) {
            $("#backToTop").fadeIn(300);
        } else {
            $("#backToTop").fadeOut(300);
        }
    });

    // Scroll smoothly to the top when clicked
    $("#backToTop").on("click", function () {
        $("html, body").animate({
            scrollTop: 0
        }, 600);
    });

});