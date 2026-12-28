document.addEventListener("DOMContentLoaded", function () {
  const dialog = document.getElementById("adminPaymentDialog");
  const form = document.getElementById("adminPaymentForm");
  const titleEl = document.getElementById("adminPaymentTitle");
  const paymentIdInput = document.getElementById("adminPaymentId");
  const actionInput = document.getElementById("adminPaymentAction");
  const rejectionField = document.getElementById("rejectionField");
  const rejectionTextarea = rejectionField ? rejectionField.querySelector("textarea[name='rejection_reason']") : null;

  const closeBtn = document.getElementById("closeAdminPayment");
  const approveBtn = document.getElementById("approveGcash");
  const showRejectBtn = document.getElementById("showReject");
  const rejectSubmitBtn = document.getElementById("rejectGcash");
  const confirmCashBtn = document.getElementById("confirmCash");

  let currentAction = "";

  function resetButtons() {
    if (rejectionField) rejectionField.hidden = true;
    if (rejectionTextarea) rejectionTextarea.value = "";
    if (approveBtn) approveBtn.hidden = true;
    if (showRejectBtn) showRejectBtn.hidden = true;
    if (rejectSubmitBtn) rejectSubmitBtn.hidden = true;
    if (confirmCashBtn) confirmCashBtn.hidden = true;
  }

  function openReviewGcash(id) {
    resetButtons();
    currentAction = "approve_gcash";
    if (titleEl) titleEl.textContent = "Verify GCash Payment #" + id;
    if (paymentIdInput) paymentIdInput.value = id;
    if (actionInput) actionInput.value = "approve_gcash";
    if (approveBtn) approveBtn.hidden = false;
    if (showRejectBtn) showRejectBtn.hidden = false;
    if (dialog && !dialog.open) dialog.showModal();
  }

  function openConfirmCash(id) {
    resetButtons();
    currentAction = "confirm_cash";
    if (titleEl) titleEl.textContent = "Confirm Cash Payment #" + id;
    if (paymentIdInput) paymentIdInput.value = id;
    if (actionInput) actionInput.value = "confirm_cash";
    if (confirmCashBtn) confirmCashBtn.hidden = false;
    if (dialog && !dialog.open) dialog.showModal();
  }

  document.querySelectorAll("[data-review-gcash]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      openReviewGcash(btn.dataset.reviewGcash);
    });
  });

  document.querySelectorAll("[data-confirm-cash]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      openConfirmCash(btn.dataset.confirmCash);
    });
  });

  if (showRejectBtn) {
    showRejectBtn.addEventListener("click", function () {
      currentAction = "reject_gcash";
      if (actionInput) actionInput.value = "reject_gcash";
      if (rejectionField) rejectionField.hidden = false;
      if (rejectSubmitBtn) rejectSubmitBtn.hidden = false;
      if (approveBtn) approveBtn.hidden = true;
      if (showRejectBtn) showRejectBtn.hidden = true;
      if (rejectionTextarea) rejectionTextarea.focus();
    });
  }

  if (approveBtn) {
    approveBtn.addEventListener("click", function () {
      currentAction = "approve_gcash";
      if (actionInput) actionInput.value = "approve_gcash";
    });
  }

  if (rejectSubmitBtn) {
    rejectSubmitBtn.addEventListener("click", function () {
      currentAction = "reject_gcash";
      if (actionInput) actionInput.value = "reject_gcash";
    });
  }

  if (confirmCashBtn) {
    confirmCashBtn.addEventListener("click", function () {
      currentAction = "confirm_cash";
      if (actionInput) actionInput.value = "confirm_cash";
    });
  }

  if (closeBtn) {
    closeBtn.addEventListener("click", function () {
      if (dialog) dialog.close();
    });
  }

  if (form) {
    form.addEventListener("submit", async function (event) {
      event.preventDefault();
      const submitter = event.submitter;
      const chosenAction = (submitter && submitter.value) || currentAction || (actionInput ? actionInput.value : "");

      if (!chosenAction) {
        window.alert("Walang napiling action.");
        return;
      }

      if (chosenAction === "reject_gcash") {
        const reason = rejectionTextarea ? rejectionTextarea.value.trim() : "";
        if (!reason) {
          window.alert("Ilagay muna ang rejection reason.");
          if (rejectionTextarea) rejectionTextarea.focus();
          return;
        }
      }

      const formData = new FormData(form);
      formData.set("action", chosenAction);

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

        window.alert(result.message || (result.success ? "Payment updated." : "Hindi na-update ang payment."));
        if (response.ok && result.success) {
          window.location.reload();
        }
      } catch (error) {
        window.alert(error.message || "Nagka-error sa pag-verify ng payment.");
      } finally {
        submitButtons.forEach(function (btn) { btn.disabled = false; });
      }
    });
  }
});