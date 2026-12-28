window.addEventListener("error", function (event) {
  if (event && event.message && event.message.includes("RadioNodeList")) {
    event.preventDefault();
  }
});

document.addEventListener("DOMContentLoaded", function () {
  const dialog = document.getElementById("paymentDialog");
  const form = document.getElementById("paymentMethodForm");
  const paymentId = document.getElementById("paymentId");
  const gcashForm = document.getElementById("gcashForm");
  const choices = document.getElementById("methodChoices");
  const refInput = gcashForm ? gcashForm.querySelector('input[name="reference_number"]') : null;
  const proofInput = gcashForm ? gcashForm.querySelector('input[name="proof"]') : null;

  let currentAction = "select_cash";

  function setGcashRequired(isRequired) {
    if (refInput) refInput.required = isRequired;
    if (proofInput) proofInput.required = isRequired;
  }

  function openDialog(id) {
    paymentId.value = id;
    currentAction = "select_cash";
    if (gcashForm) gcashForm.hidden = true;
    if (choices) choices.hidden = false;
    if (refInput) refInput.value = "";
    if (proofInput) proofInput.value = "";
    setGcashRequired(false);

    const button =
      document.querySelector(`[data-select-payment="${id}"]`) ||
      document.querySelector(`[data-gcash-payment="${id}"]`);
    if (button) {
      const card = button.closest(".payment-card");
      if (card) {
        const due = card.querySelector(".payment-details div:nth-child(3) dd");
        const requestText = card.querySelector(".payment-card-heading strong");
        const summaryEl = document.getElementById("checkoutRequestAmount");
        if (summaryEl) {
          summaryEl.textContent =
            (requestText ? requestText.textContent + " · " : "") +
            (due ? "Total Amount to Pay: " + due.textContent : "");
        }
      }
    }
    if (dialog && !dialog.open) dialog.showModal();
  }

  function showGcash() {
    currentAction = "submit_gcash";
    if (choices) choices.hidden = true;
    if (gcashForm) gcashForm.hidden = false;
    setGcashRequired(true);
  }

  document.querySelectorAll("[data-select-payment], [data-gcash-payment]").forEach(function (button) {
    button.addEventListener("click", function () {
      openDialog(button.dataset.selectPayment || button.dataset.gcashPayment);
      if (button.dataset.gcashPayment) showGcash();
    });
  });

  const chooseGcashBtn = document.getElementById("chooseGcash");
  if (chooseGcashBtn) {
    chooseGcashBtn.addEventListener("click", showGcash);
  }

  const closeBtn = document.getElementById("closePaymentDialog");
  if (closeBtn) {
    closeBtn.addEventListener("click", function () {
      if (dialog) dialog.close();
    });
  }

  const checkoutRequestId = new URLSearchParams(window.location.search).get("request_id");
  if (checkoutRequestId) {
    const paymentCards = Array.from(document.querySelectorAll(".payment-card"));
    const paymentCard = paymentCards.find(function (card) {
      return card.textContent.includes(`Request #${checkoutRequestId}`);
    });
    if (paymentCard) {
      const button = paymentCard.querySelector("[data-select-payment], [data-gcash-payment]");
      if (button) {
        openDialog(button.dataset.selectPayment || button.dataset.gcashPayment);
        if (button.dataset.gcashPayment) showGcash();
      }
    }
  }

  if (form) {
    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submitter = event.submitter;
      if (submitter && submitter.value === "select_cash") {
        currentAction = "select_cash";
        setGcashRequired(false);
      } else if (gcashForm && !gcashForm.hidden) {
        currentAction = "submit_gcash";
        setGcashRequired(true);
      }

      if (currentAction === "submit_gcash") {
        const refVal = refInput ? refInput.value.trim() : "";
        const hasFile = proofInput && proofInput.files && proofInput.files.length > 0;
        if (!refVal) {
          window.alert("Ilagay muna ang GCash Transaction Reference Number.");
          if (refInput) refInput.focus();
          return;
        }
        if (!hasFile) {
          window.alert("Pumili muna ng GCash Payment Screenshot (JPG o PNG).");
          if (proofInput) proofInput.focus();
          return;
        }
      }

      const formData = new FormData(form);
      formData.set("action", currentAction);

      const submitButtons = Array.from(form.querySelectorAll("button[type='submit']"));
      submitButtons.forEach(function (btn) { btn.disabled = true; });

      try {
        const endpoint = new URL("../../php/payment_actions.php", window.location.href).href;
        const response = await fetch(endpoint, {
          method: "POST",
          body: formData,
          credentials: "same-origin",
          headers: { "Accept": "application/json" }
        });
        const text = await response.text();
        let result = null;
        try {
          result = JSON.parse(text);
        } catch (_) {
          throw new Error("Hindi valid JSON ang sagot ng server: " + text.slice(0, 120));
        }
        window.alert(result.message || (result.success ? "Payment submitted." : "Hindi na-process ang payment."));
        if (response.ok && result.success) {
          window.location.reload();
        }
      } catch (error) {
        window.alert(error.message || "Nagka-error sa pag-submit ng payment.");
      } finally {
        submitButtons.forEach(function (btn) { btn.disabled = false; });
      }
    });
  }
});





const topActions = document.querySelector(".topbar .top-actions");
  const sidebar = document.getElementById("sidebar");

  if (topActions && sidebar) {
    const backdrop = document.createElement("div");
    backdrop.className = "sidebar-backdrop";
    document.body.appendChild(backdrop);

    const toggleBtn = document.createElement("button");
    toggleBtn.type = "button";
    toggleBtn.className = "mobile-nav-toggle";
    toggleBtn.setAttribute("aria-label", "Toggle navigation menu");
    toggleBtn.setAttribute("aria-expanded", "false");
    toggleBtn.innerHTML =
      '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>';

    const notifBadge = sidebar.querySelector(".notification-badge");
    if (notifBadge && parseInt(notifBadge.textContent, 10) > 0) {
      const badgeClone = document.createElement("span");
      badgeClone.className = "mobile-nav-badge";
      badgeClone.textContent = notifBadge.textContent.trim();
      toggleBtn.appendChild(badgeClone);
    }

    topActions.insertBefore(toggleBtn, topActions.firstChild);

    function setSidebarOpen(isOpen) {
      document.body.classList.toggle("sidebar-open", isOpen);
      toggleBtn.setAttribute("aria-expanded", String(isOpen));
    }

    toggleBtn.addEventListener("click", function () {
      setSidebarOpen(!document.body.classList.contains("sidebar-open"));
    });

    backdrop.addEventListener("click", function () {
      setSidebarOpen(false);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && document.body.classList.contains("sidebar-open")) {
        setSidebarOpen(false);
      }
    });
  }




  const menuBtn = document.getElementById("topbarMenuBtn");
  const sidebarEl = document.getElementById("sidebar");

  if (menuBtn && sidebarEl) {
    const backdrop = document.createElement("div");
    backdrop.className = "sidebar-backdrop";
    document.body.appendChild(backdrop);

    function setDrawerOpen(open) {
      sidebarEl.classList.toggle("is-drawer-open", open);
      document.body.classList.toggle("drawer-open", open);
      menuBtn.setAttribute("aria-expanded", String(open));
    }

    menuBtn.addEventListener("click", function () {
      const next = !sidebarEl.classList.contains("is-drawer-open");
      setDrawerOpen(next);
    });

    backdrop.addEventListener("click", function () {
      setDrawerOpen(false);
    });

    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && sidebarEl.classList.contains("is-drawer-open")) {
        setDrawerOpen(false);
      }
    });
  }