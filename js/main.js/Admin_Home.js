// ===== ADMIN NOTIFICATION BADGE =====
const adminAlertBadge = document.getElementById("adminAlertBadge");

async function updateAdminAlertBadge() {
    if (!adminAlertBadge) return;

    try {
        const endpoint = new URL("../../php/admin_alert_status.php", window.location.href).href;
        const response = await fetch(endpoint, {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store"
        });

        if (!response.ok) return;

        const data = await response.json();
        const count = Number(data.count) || 0;

        adminAlertBadge.textContent = count > 99 ? "99+" : count;
        adminAlertBadge.hidden = count === 0;
        adminAlertBadge.style.display = count === 0 ? "none" : "inline-flex";
    } catch (error) {
        console.error("Admin notification error:", error);
    }
}

updateAdminAlertBadge();
setInterval(updateAdminAlertBadge, 3000);
document.addEventListener("DOMContentLoaded", function () {
  const menuButton = document.getElementById("menuBtn");
  const navigation = document.getElementById("links");
  const searchInput = document.getElementById("productSearch");
  const sortSelect = document.getElementById("sortProducts");
  const productGrid = document.getElementById("productGrid");
  const resultCount = document.getElementById("resultCount");
  const emptyState = document.getElementById("emptyState");
  const status = document.getElementById("catalogStatus");
  const dialog = document.getElementById("productDialog");
  const detailsDialog = document.getElementById("serviceDetailsDialog");
  const addProductButton = document.getElementById("addProductButton");
  const cancelProductButton = document.getElementById("cancelProduct");
  const closeDetailsButton = document.getElementById("closeDetailsButton");
  const closeDetailsIcon = document.getElementById("closeDetails");
  const editServiceButton = document.getElementById("editServiceButton");
  const deleteServiceButton = document.getElementById("deleteServiceButton");
  const productForm = document.getElementById("productForm");
// Deleted Services / Restore elements
const openDeletedServicesButton = document.getElementById("openDeletedServices");
const deletedServicesDialog = document.getElementById("deletedServicesDialog");
const closeDeletedServicesButton = document.getElementById("closeDeletedServices");
const closeDeletedServicesFooterButton = document.getElementById("closeDeletedServicesButton");
const deletedServicesList = document.getElementById("deletedServicesList");
  const fields = {
    id: document.getElementById("serviceId"),
    name: document.getElementById("productName"),
    category: document.getElementById("productCategory"),
    description: document.getElementById("productDescription"),
    price: document.getElementById("productPrice"),
    image: document.getElementById("productImage"),
    imagePreview: document.getElementById("productImagePreview"),
    displayOrder: document.getElementById("productDisplayOrder"),
    availability: document.getElementById("productAvailability"),
    duration: document.getElementById("productDuration"),
    vehicle: document.getElementById("productVehicle"),
    includes: document.getElementById("productIncludes"),
    notes: document.getElementById("productNotes")
  };

  let services = [];
  let activeServiceId = null;
  let previewUrl = null;

  function announce(message, isError) {
    status.textContent = message;
    status.classList.toggle("status-error", Boolean(isError));
  }

  function formatPrice(price) {
    const numericPrice = Number(price);
    if (!Number.isFinite(numericPrice) || numericPrice <= 0) {
      return "Price on inspection";
    }
    return "Est. from ₱" + new Intl.NumberFormat("en-PH", {
      minimumFractionDigits: numericPrice % 1 ? 2 : 0,
      maximumFractionDigits: 2
    }).format(numericPrice);
  }

  function createTextElement(tagName, className, text) {
    const element = document.createElement(tagName);
    element.className = className;
    element.textContent = text || "";
    return element;
  }

  function createServiceCard(service) {
    const card = document.createElement("button");
    card.type = "button";
    card.className = "product-card";
    card.dataset.id = String(service.id);
    card.dataset.name = service.name;
    card.setAttribute("aria-label", service.name + ", " + formatPrice(service.price) + ". View details.");

    const image = document.createElement("img");
    image.src = service.imageUrl;
    image.alt = service.name + " service";
    image.loading = "lazy";

    card.append(
      image,
      createTextElement("span", "product-name", service.name),
      createTextElement("span", "product-summary", service.description),
      createTextElement("span", "product-price", formatPrice(service.price))
    );
    if (service.availability !== "available") {
      card.classList.add("service-unavailable");
      card.append(createTextElement("span", "availability-badge", "Hidden from customers"));
    }
    return card;
  }

  function sortedServices() {
    const sortOrder = sortSelect.value;
    return services.slice().sort(function (first, second) {
      if (sortOrder === "az") return first.name.localeCompare(second.name);
      if (sortOrder === "za") return second.name.localeCompare(first.name);
      if (sortOrder === "latest") return Number(second.id) - Number(first.id);
      return Number(first.displayOrder) - Number(second.displayOrder) || Number(first.id) - Number(second.id);
    });
  }

  function renderServices() {
    productGrid.replaceChildren();
    sortedServices().forEach(function (service) {
      productGrid.append(createServiceCard(service));
    });
    filterServices();
  }

  function filterServices() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    productGrid.querySelectorAll(".product-card").forEach(function (card) {
      const service = services.find(function (item) {
        return String(item.id) === card.dataset.id;
      });
      const matches = service && [
        service.name,
        service.category,
        service.description,
        service.includes,
        service.vehicle
      ].join(" ").toLocaleLowerCase().includes(query);
      card.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    resultCount.textContent = visibleCount + (visibleCount === 1 ? " service" : " services");
    emptyState.hidden = visibleCount > 0;
  }

  function serviceById(id) {
    return services.find(function (service) {
      return String(service.id) === String(id);
    });
  }

  function openDetails(service) {
    activeServiceId = service.id;
    document.getElementById("detailsTitle").textContent = service.name;
    document.getElementById("detailsImage").src = service.imageUrl;
    document.getElementById("detailsImage").alt = service.name + " service";
    document.getElementById("detailsImage").hidden = !service.imageUrl;
    document.getElementById("detailsDescription").textContent = service.description;
    document.getElementById("detailsPrice").textContent = formatPrice(service.price);
    document.getElementById("detailsDuration").textContent = service.duration || "Confirmed after inspection.";
    document.getElementById("detailsVehicle").textContent = service.vehicle || "Confirm vehicle compatibility with the shop.";
    document.getElementById("detailsIncludes").textContent = service.includes || service.description;
    document.getElementById("detailsNotes").textContent = service.notes || "Confirm service scope with the shop before work begins.";
    detailsDialog.showModal();
  }

  function beginEdit(service) {
    productForm.reset();
    activeServiceId = service ? service.id : null;
    document.getElementById("dialogTitle").textContent = service ? "Edit service" : "Add a service";
    fields.id.value = service ? service.id : "";
    fields.name.value = service ? service.name : "";
    fields.category.value = service ? service.category : "";
    fields.description.value = service ? service.description : "";
    fields.price.value = service && Number(service.price) > 0 ? service.price : "";
    fields.displayOrder.value = service ? service.displayOrder : services.length;
    fields.availability.checked = !service || service.availability === "available";
    fields.duration.value = service ? service.duration : "";
    fields.vehicle.value = service ? service.vehicle : "";
    fields.includes.value = service ? service.includes : "";
    fields.notes.value = service ? service.notes : "";
    fields.image.required = !service;
    fields.image.value = "";
    fields.imagePreview.hidden = !service || !service.imageUrl;
    fields.imagePreview.src = service ? service.imageUrl : "";
    if (previewUrl) {
      URL.revokeObjectURL(previewUrl);
      previewUrl = null;
    }
    if (detailsDialog.open) detailsDialog.close();
    dialog.showModal();
    fields.name.focus();
  }










  async function loadServices() {
    announce("Loading services…", false);
    try {
      const response = await fetch("../../php/services.php", {
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      });
      const result = await response.json();
      if (!response.ok || !result.success || !Array.isArray(result.services)) {
        throw new Error(result.message || "Could not load the service list.");
      }
      services = result.services;
      renderServices();
      announce("", false);
      return true;
    } catch (error) {
      announce(error.message || "Could not connect to the service list.", true);
      emptyState.textContent = "Services could not be loaded. Please refresh the page.";
      emptyState.hidden = false;
      return false;
    }
  }



// ==========================================
// LOAD DELETED SERVICES
// ==========================================

async function loadDeletedServices() {
  deletedServicesList.replaceChildren();

  const loadingMessage = createTextElement(
    "p",
    "deleted-services-message",
    "Loading deleted services..."
  );

  deletedServicesList.appendChild(loadingMessage);

  try {
    const formData = new FormData();
    formData.append("action", "list_deleted");

    const csrfInput = productForm.querySelector('[name="csrf_token"]');

    if (!csrfInput || !csrfInput.value) {
      throw new Error("Security token missing. Please refresh the page.");
    }

    formData.append("csrf_token", csrfInput.value);
const response = await fetch("../../php/services.php", {
      method: "POST",
      body: formData,
      headers: {
        Accept: "application/json"
      },
      credentials: "same-origin"
    });

    const rawText = await response.text();
    let result;
    try {
      result = JSON.parse(rawText);
    } catch (_) {
      console.error("Server returned non-JSON:", rawText);
      throw new Error(`Invalid server response (HTTP ${response.status}). Check php/services.php.`);
    }

    if (!response.ok || !result.success || !Array.isArray(result.services)) {
      throw new Error(result.message || "Could not load deleted services.");
    }

    deletedServicesList.replaceChildren();

    if (result.services.length === 0) {
      deletedServicesList.appendChild(
        createTextElement(
          "p",
          "deleted-services-empty",
          "No deleted services found."
        )
      );
      return;
    }
function formatDeletedDateAndTime(service) {
      const rawValue =
        service?.deleted_at ||
        service?.deletedAt ||
        service?.deleted_on ||
        service?.deletedOn ||
        "";

      if (!rawValue) {
        return "Deleted: —";
      }

      const normalized = String(rawValue).trim().replace(" ", "T");
      const parsed = new Date(normalized);

      if (!Number.isNaN(parsed.getTime())) {
        const dateText = parsed.toLocaleDateString("en-US", {
          month: "short",
          day: "numeric",
          year: "numeric",
        });
        const timeText = parsed.toLocaleTimeString("en-US", {
          hour: "numeric",
          minute: "2-digit",
          hour12: true,
        });
        return `Deleted: ${dateText} • ${timeText}`;
      }

      return `Deleted: ${String(rawValue).trim()}`;
    }

    result.services.forEach(function (service) {
      const item = document.createElement("div");
      item.className = "deleted-service-item";

      const information = document.createElement("div");
      information.className = "deleted-service-information";

      const name = createTextElement(
        "strong",
        "deleted-service-name",
        service.name
      );

      const category = createTextElement(
        "span",
        "deleted-service-category",
        service.category || "Uncategorized"
      );

      const deletedStamp = createTextElement(
        "span",
        "deleted-service-category",
        formatDeletedDateAndTime(service)
      );

      information.append(name, category, deletedStamp);

    const actionsWrap = document.createElement("div");
      actionsWrap.className = "deleted-service-actions";

      const restoreButton = document.createElement("button");
      restoreButton.type = "button";
      restoreButton.className = "restore-service-button";
      restoreButton.dataset.id = String(service.id);
      restoreButton.textContent = "Restore";

      const deletePermanentButton = document.createElement("button");
      deletePermanentButton.type = "button";
      deletePermanentButton.className = "delete-permanent-service-button";
      deletePermanentButton.dataset.id = String(service.id);
      deletePermanentButton.textContent = "Delete Permanently";

      actionsWrap.append(restoreButton, deletePermanentButton);
      item.append(information, actionsWrap);
      deletedServicesList.appendChild(item);
    });

  } catch (error) {
    console.error("Load deleted services error:", error);

    deletedServicesList.replaceChildren();

    deletedServicesList.appendChild(
      createTextElement(
        "p",
        "deleted-services-error",
        error.message || "Unable to load deleted services."
      )
    );
  }
}














// ==========================================
// RESTORE A DELETED SERVICE
// ==========================================

function askRestoreServiceModal(message) {
  return new Promise((resolve) => {
    const existing = document.getElementById("restoreServiceConfirmDialog");
    if (existing) existing.remove();

    const dlg = document.createElement("dialog");
    dlg.id = "restoreServiceConfirmDialog";
    dlg.style.cssText =
      "position:fixed;inset:0;margin:auto;border:none;border-radius:14px;" +
      "padding:24px 26px;max-width:460px;width:calc(100% - 32px);" +
      "background:#ffffff;color:#111827;box-shadow:0 22px 50px rgba(0,0,0,0.38);" +
      "overflow:visible;font-family:'Plus Jakarta Sans',Arial,sans-serif;";

    dlg.innerHTML = `
      <style>
        #restoreServiceConfirmDialog::backdrop {
          background: rgba(15, 23, 42, 0.58);
        }
        #restoreServiceConfirmDialog .rsm-corner-tl {
          position:absolute;top:0;left:0;width:0;height:0;
          border-top:34px solid #168486;border-right:34px solid transparent;
          border-top-left-radius:14px;pointer-events:none;
        }
        #restoreServiceConfirmDialog .rsm-corner-tr {
          position:absolute;top:0;right:0;width:0;height:0;
          border-top:34px solid #dc2626;border-left:34px solid transparent;
          border-top-right-radius:14px;pointer-events:none;
        }
      </style>
      <span class="rsm-corner-tl"></span>
      <span class="rsm-corner-tr"></span>
      <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;color:#111827;">
        Restore Service?
      </h3>
      <p style="margin:0 0 20px;font-size:14px;line-height:1.55;color:#374151;">
        ${message}
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="rsmCancelBtn"
          style="padding:8px 18px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
          Cancel
        </button>
        <button type="button" id="rsmOkBtn"
          style="padding:8px 18px;border-radius:999px;border:none;background:#168486;color:#ffffff;font-weight:600;cursor:pointer;">
          OK
        </button>
      </div>
    `;

    document.body.appendChild(dlg);

    const finish = (choice) => {
      try {
        if (dlg.open) dlg.close();
      } catch (_) {}
      dlg.remove();
      resolve(choice);
    };

    dlg.querySelector("#rsmCancelBtn")?.addEventListener("click", () => finish(false));
    dlg.querySelector("#rsmOkBtn")?.addEventListener("click", () => finish(true));
    dlg.addEventListener("cancel", (e) => {
      e.preventDefault();
      finish(false);
    });

    if (typeof dlg.showModal === "function") {
      dlg.showModal();
    } else {
      dlg.setAttribute("open", "");
    }
  });
}

async function restoreService(serviceId, restoreButton) {
  const confirmed = await askRestoreServiceModal(
    "Are you sure you want to restore this service? It will return to the active service list."
  );

  if (!confirmed) return;

  restoreButton.disabled = true;
  restoreButton.textContent = "Restoring...";

  try {
    const formData = new FormData();
    formData.append("action", "restore");
    formData.append("serviceId", String(serviceId));

    const csrfInput = productForm.querySelector('[name="csrf_token"]');

    if (!csrfInput || !csrfInput.value) {
      throw new Error("Security token missing. Please refresh the page.");
    }

    formData.append("csrf_token", csrfInput.value);

    const response = await fetch("../../php/services.php", {
      method: "POST",
      body: formData,
      headers: {
        Accept: "application/json"
      },
      credentials: "same-origin"
    });

    const result = await response.json();

    if (!response.ok || !result.success) {
      throw new Error(result.message || "Could not restore this service.");
    }

    announce(result.message || "Service successfully restored.", false);

    // Reload both the deleted list and active service catalog.
    await loadDeletedServices();

    const refreshed = await loadServices();

    if (!refreshed) {
      announce(
        "Service restored, but the active service list could not refresh. Please reload the page.",
        true
      );
    }

  } catch (error) {
    console.error("Restore service error:", error);

    announce(
      error.message || "An error occurred while restoring the service.",
      true
    );
    restoreButton.disabled = false;
    restoreButton.textContent = "Restore";
  }
}







async function deleteServicePermanently(serviceId, deleteBtn, restoreBtn) {
  const serviceObj = services.find((item) => String(item.id) === String(serviceId));
  const serviceTitle = serviceObj?.name ? `"${serviceObj.name}"` : `service #${serviceId}`;

  const firstConfirmed = await new Promise((resolve) => {
    const existingFirst = document.getElementById("recentlyDeletedFirstServiceDialog");
    if (existingFirst) existingFirst.remove();

    const dialog = document.createElement("dialog");
    dialog.id = "recentlyDeletedFirstServiceDialog";
    dialog.style.cssText =
      "border:none;border-radius:14px;padding:22px 24px;max-width:460px;width:calc(100% - 32px);" +
      "box-shadow:0 18px 40px rgba(0,0,0,0.25);font-family:inherit;background:#fff;color:#111827;";

    dialog.innerHTML = `
      <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Permanently Delete ${serviceTitle}?</h3>
      <p style="margin:0 0 18px;font-size:14px;line-height:1.55;color:#374151;">
        Are you sure you want to permanently delete ${serviceTitle}?<br><br>
        This will permanently remove the record from the database and cannot be undone.<br>
        If you really want to delete this data, create a backup data first to restore it again to the database if ever you need it.
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="cancelRecentlyDeletedFirstBtn"
          style="padding:8px 16px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
          Cancel
        </button>
        <button type="button" id="okRecentlyDeletedFirstBtn"
          style="padding:8px 16px;border-radius:999px;border:none;background:#1b7d7e;color:#ffffff;font-weight:600;cursor:pointer;">
          OK
        </button>
      </div>
    `;

    document.body.appendChild(dialog);

    const finish = (choice) => {
      dialog.close();
      dialog.remove();
      resolve(choice);
    };

    dialog.querySelector("#cancelRecentlyDeletedFirstBtn")?.addEventListener("click", () => finish(false));
    dialog.querySelector("#okRecentlyDeletedFirstBtn")?.addEventListener("click", () => finish(true));
    dialog.addEventListener("cancel", (e) => {
      e.preventDefault();
      finish(false);
    });

    if (typeof dialog.showModal === "function") {
      dialog.showModal();
    } else {
      dialog.setAttribute("open", "");
    }
  });

  if (!firstConfirmed) return;

  const secondConfirmed = await new Promise((resolve) => {
    const existingSecond = document.getElementById("recentlyDeletedSecondServiceDialog");
    if (existingSecond) existingSecond.remove();

    const dialog = document.createElement("dialog");
    dialog.id = "recentlyDeletedSecondServiceDialog";
    dialog.style.cssText =
      "border:none;border-radius:14px;padding:22px 24px;max-width:460px;width:calc(100% - 32px);" +
      "box-shadow:0 18px 40px rgba(0,0,0,0.25);font-family:inherit;background:#fff;color:#111827;";

    dialog.innerHTML = `
      <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Are you really sure?</h3>
      <p style="margin:0 0 18px;font-size:14px;line-height:1.55;color:#374151;">
        You really want to delete ${serviceTitle}? Have you already created a backup data? All data is valuable. Please create a backup prior to deletion so it can be restored if needed.
        You can click <strong>Cancel</strong> to create a backup data first before deleting. 
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="cancelRecentlyDeletedSecondBtn"
          style="padding:8px 16px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
          Cancel
        </button>
        <button type="button" id="yesDeleteRecentlyDeletedServiceBtn"
          style="padding:8px 16px;border-radius:999px;border:none;background:#dc2626;color:#ffffff;font-weight:600;cursor:pointer;">
          Delete it
        </button>
      </div>
    `;

    document.body.appendChild(dialog);

    const finish = (choice) => {
      dialog.close();
      dialog.remove();
      resolve(choice);
    };

    dialog.querySelector("#cancelRecentlyDeletedSecondBtn")?.addEventListener("click", () => finish(false));
    dialog.querySelector("#yesDeleteRecentlyDeletedServiceBtn")?.addEventListener("click", () => finish(true));
    dialog.addEventListener("cancel", (e) => {
      e.preventDefault();
      finish(false);
    });

    if (typeof dialog.showModal === "function") {
      dialog.showModal();
    } else {
      dialog.setAttribute("open", "");
    }
  });

  if (!secondConfirmed) return;

  deleteBtn.disabled = true;
  if (restoreBtn) restoreBtn.disabled = true;
  deleteBtn.textContent = "Deleting...";

  try {
    const formData = new FormData();
    formData.append("action", "delete_permanent");
    formData.append("serviceId", String(serviceId));

    const csrfInput = productForm.querySelector('[name="csrf_token"]');
    if (!csrfInput || !csrfInput.value) {
      throw new Error("Security token missing. Please refresh the page.");
    }
    formData.append("csrf_token", csrfInput.value);

    const response = await fetch("../../php/services.php", {
      method: "POST",
      body: formData,
      headers: {
        Accept: "application/json"
      },
      credentials: "same-origin"
    });

    const result = await response.json();
    if (!response.ok || !result.success) {
      throw new Error(result.message || "Could not permanently delete this service.");
    }

    announce(result.message || "Service permanently deleted from database.", false);
    await loadDeletedServices();
    await loadServices();
} catch (error) {
    console.error("Permanent delete service error:", error);
    const msg = error.message || "An error occurred while permanently deleting the service.";
    announce(msg, true);
    alert(msg);
    deleteBtn.disabled = false;
    if (restoreBtn) restoreBtn.disabled = false;
    deleteBtn.textContent = "Delete Permanently";
  }
}

  menuButton.addEventListener("click", function () {
    const isOpen = navigation.classList.toggle("open");
    menuButton.setAttribute("aria-expanded", String(isOpen));
    menuButton.setAttribute("aria-label", isOpen ? "Close navigation menu" : "Open navigation menu");
  });

  navigation.querySelectorAll("a").forEach(function (link) {
    link.addEventListener("click", function () {
      navigation.classList.remove("open");
      menuButton.setAttribute("aria-expanded", "false");
    });
  });

  searchInput.addEventListener("input", filterServices);
  sortSelect.addEventListener("change", renderServices);

  // Open Deleted Services modal
openDeletedServicesButton.addEventListener("click", async function () {
  deletedServicesDialog.showModal();
  await loadDeletedServices();
});

// Close Deleted Services modal
closeDeletedServicesButton.addEventListener("click", function () {
  deletedServicesDialog.close();
});

closeDeletedServicesFooterButton.addEventListener("click", function () {
  deletedServicesDialog.close();
});// Handle Restore and Delete Permanently buttons inside the deleted services list.
deletedServicesList.addEventListener("click", function (event) {
  const restoreButton = event.target.closest(".restore-service-button");
  if (restoreButton && !restoreButton.disabled) {
    const permButton = restoreButton.parentElement?.querySelector(".delete-permanent-service-button");
    restoreService(restoreButton.dataset.id, restoreButton, permButton);
    return;
  }

  const permButton = event.target.closest(".delete-permanent-service-button");
  if (permButton && !permButton.disabled) {
    const restButton = permButton.parentElement?.querySelector(".restore-service-button");
    deleteServicePermanently(permButton.dataset.id, permButton, restButton);
  }
});

  productGrid.addEventListener("click", function (event) {
    const card = event.target.closest(".product-card");
    if (!card) return;
    const service = serviceById(card.dataset.id);
    if (service) openDetails(service);
  });

  addProductButton.addEventListener("click", function () {
    beginEdit(null);
  });

  editServiceButton.addEventListener("click", function () {
    const service = serviceById(activeServiceId);
    if (service) beginEdit(service);
  });

  cancelProductButton.addEventListener("click", function () {
    dialog.close();
  });

  closeDetailsButton.addEventListener("click", function () {
    detailsDialog.close();
  });

  closeDetailsIcon.addEventListener("click", function () {
    detailsDialog.close();
  });
















function askDeleteServiceModal(serviceName) {
  return new Promise((resolve) => {
    const existing = document.getElementById("serviceDeleteConfirmDialog");
    if (existing) existing.remove();

    const dlg = document.createElement("dialog");
    dlg.id = "serviceDeleteConfirmDialog";
    dlg.style.cssText =
      "position:fixed;inset:0;margin:auto;border:none;border-radius:14px;" +
      "padding:24px 26px;max-width:460px;width:calc(100% - 32px);" +
      "background:#ffffff;color:#111827;box-shadow:0 22px 50px rgba(0,0,0,0.38);" +
      "overflow:visible;font-family:'Plus Jakarta Sans',Arial,sans-serif;";

    dlg.innerHTML = `
      <style>
        #serviceDeleteConfirmDialog::backdrop {
          background: rgba(15, 23, 42, 0.58);
        }
   #serviceDeleteConfirmDialog .sdm-corner-tl {
          position:absolute;top:0;left:0;width:0;height:0;
          border-top:34px solid #168486;border-right:34px solid transparent;
          border-top-left-radius:14px;pointer-events:none;
        }
        #serviceDeleteConfirmDialog .sdm-corner-tr {
          position:absolute;top:0;right:0;width:0;height:0;
          border-top:34px solid #dc2626;border-left:34px solid transparent;
          border-top-right-radius:14px;pointer-events:none;
        }
      </style>
      <span class="sdm-corner-tl"></span>
      <span class="sdm-corner-tr"></span>
      <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;color:#111827;">
        Permanently Delete "${serviceName}"?
      </h3>
      <p style="margin:0 0 20px;font-size:14px;line-height:1.55;color:#374151;">
        Are you sure you want to permanently delete "${serviceName}"? This action cannot be undone.
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="sdmCancelBtn"
          style="padding:8px 18px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
          Cancel
        </button>
        <button type="button" id="sdmOkBtn"
          style="padding:8px 18px;border-radius:999px;border:none;background:#1b7d7e;color:#ffffff;font-weight:600;cursor:pointer;">
          OK
        </button>
      </div>
    `;

    document.body.appendChild(dlg);

    const finish = (choice) => {
      try {
        if (dlg.open) dlg.close();
      } catch (_) {}
      dlg.remove();
      resolve(choice);
    };

    dlg.querySelector("#sdmCancelBtn")?.addEventListener("click", () => finish(false));
    dlg.querySelector("#sdmOkBtn")?.addEventListener("click", () => finish(true));
    dlg.addEventListener("cancel", (e) => {
      e.preventDefault();
      finish(false);
    });

    if (typeof dlg.showModal === "function") {
      dlg.showModal();
    } else {
      dlg.setAttribute("open", "");
    }
  });
}

if (deleteServiceButton) {
  deleteServiceButton.addEventListener("click", async function () {
    if (!activeServiceId) {
      announce("Please select a service first.", true);
      return;
    }

    const service = serviceById(activeServiceId);
    if (!service) {
      announce("Service not found. Please refresh the page.", true);
      return;
    }

    const confirmed = await askDeleteServiceModal(service.name);
    if (!confirmed) return;

    deleteServiceButton.disabled = true;
    deleteServiceButton.textContent = "Deleting...";
    announce("Deleting service...", false);

    try {
      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("serviceId", String(activeServiceId));

      const csrfInput = productForm.querySelector('[name="csrf_token"]');
      if (!csrfInput || !csrfInput.value) {
        throw new Error("Security token missing. Please refresh the page.");
      }
      formData.append("csrf_token", csrfInput.value);

      const response = await fetch("../../php/services.php", {
        method: "POST",
        body: formData,
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      });

      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to delete this service.");
      }

      activeServiceId = null;
      detailsDialog.close();

      const refreshed = await loadServices();
      if (refreshed) {
        announce(result.message || "Service successfully deleted.", false);
      } else {
        announce(
          "Service deleted, but the service catalog could not refresh. Please reload the page.",
          true
        );
      }
    } catch (error) {
      console.error("Delete service error:", error);
      announce(error.message || "An error occurred while deleting the service.", true);
    } finally {
      deleteServiceButton.disabled = false;
      deleteServiceButton.textContent = "Delete Service";
    }
  });
}






















  fields.image.addEventListener("change", function () {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = fields.image.files && fields.image.files[0]
      ? URL.createObjectURL(fields.image.files[0])
      : null;
    if (previewUrl) {
      fields.imagePreview.src = previewUrl;
      fields.imagePreview.hidden = false;
    }
  });

  productForm.addEventListener("submit", async function (event) {
    event.preventDefault();
    if (!productForm.reportValidity()) return;

    const submitButton = productForm.querySelector('[type="submit"]');
    submitButton.disabled = true;
    announce("Saving service…", false);
    try {
      const response = await fetch("../../php/services.php", {
        method: "POST",
        body: new FormData(productForm),
        headers: { Accept: "application/json" },
        credentials: "same-origin"
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Could not save this service.");
      }
      dialog.close();
      if (await loadServices()) announce(result.message, false);
    } catch (error) {
      announce(error.message || "Could not connect to save this service.", true);
    } finally {
      submitButton.disabled = false;
    }
  });

  fields.price.addEventListener("input", function () {
    fields.price.setCustomValidity("");
  });

  loadServices();
});






