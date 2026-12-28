(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const form = document.getElementById("customerProfileForm");
  const status = document.getElementById("profileStatus");
  const nameHeading = document.getElementById("profileName");
  const accountName = document.querySelector(".account-copy strong");
  const search = document.getElementById("profileSearch");
  const profileCards = Array.from(document.querySelectorAll(".profile-card"));
  const searchEmpty = document.getElementById("profileSearchEmpty");
  const customerAlertBadge = document.getElementById("customerAlertBadge");
  if (!sidebar || !menuToggle || !form || !status || !nameHeading || !accountName) {
    throw new Error("Customer profile is missing required page controls.");
  }

  function announce(message) {
    status.textContent = message;
    status.classList.add("is-visible");

    window.clearTimeout(announce.timeoutId);
    announce.timeoutId = window.setTimeout(() => {
      status.classList.remove("is-visible");
      status.textContent = "";
    }, 3500);
  }

  function updateDisplayedName() {
    const name = form.elements.namedItem("fullName").value.trim() || "Customer profile";
    nameHeading.textContent = name;
    accountName.textContent = name;
  }

  updateDisplayedName();
  form.elements.namedItem("fullName").addEventListener("input", updateDisplayedName);

  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!form.reportValidity()) return;
    const submit = form.querySelector("button[type='submit']");
    submit.disabled = true;
    try {
      const response = await fetch("../../php/update_customer_profile.php", {
        method: "POST",
        body: new FormData(form),
        credentials: "same-origin",
        headers: { Accept: "application/json" }
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Could not save your profile.");
      }
      updateDisplayedName();
      announce(result.message);
    } catch (error) {
      announce(error.message || "Could not save your profile. Please try again.");
    } finally {
      submit.disabled = false;
    }
  });

  search.addEventListener("input", () => {
    const query = search.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    profileCards.forEach((card) => {
      const fieldValues = Array.from(card.querySelectorAll("input"))
        .map((input) => input.value)
        .join(" ");
      const matches = (card.textContent + " " + fieldValues)
        .toLocaleLowerCase()
        .includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    searchEmpty.hidden = visibleCount > 0;
  });

  async function refreshCustomerBadge() {
    if (!customerAlertBadge) return;
    try {
      const response = await fetch(
        "../../php/customer_alert_status.php?session_context=customer&passive=1",
        { credentials: "same-origin", cache: "no-store" }
      );
      if (!response.ok) return;
      const result = await response.json();
      const count = Math.max(0, Number(result.count) || 0);
      customerAlertBadge.textContent = count > 99 ? "99+" : String(count);
      customerAlertBadge.hidden = count === 0;
      customerAlertBadge.style.display = count === 0 ? "none" : "inline-flex";
    } catch (error) {
      console.error("Unable to refresh customer notification badge:", error);
    }
  }
  refreshCustomerBadge();
  window.setInterval(refreshCustomerBadge, 10000);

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
})();
