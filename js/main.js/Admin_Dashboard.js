"use strict";

document.addEventListener("DOMContentLoaded", () => {
  
  const layout = document.querySelector(".dashboard-layout");
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("serviceSearch");
  const refreshButton = document.getElementById("refreshServices");
  const tableBody = document.getElementById("serviceRows");
  const emptyState = document.getElementById("emptyState");
  const rows = Array.from(document.querySelectorAll("#serviceRows tr"));
  const metricDialog = document.getElementById("metricDialog");
  const requestDialog = document.getElementById("requestDialog");
    // DELETE REQUEST MODAL
  const deleteRequestDialog = document.getElementById("deleteRequestDialog");
  const deleteRequestIdInput = document.getElementById("deleteRequestId");
  const confirmDeleteButton = document.getElementById("confirmDelete");
  const cancelDeleteButton = document.getElementById("cancelDelete");
  const cancelDeleteX = document.getElementById("cancelDeleteX");

  const deleteCsrfToken =
    document.querySelector('meta[name="delete-csrf-token"]')?.content || "";
  const metricData = JSON.parse(document.getElementById("dashboardMetricData").textContent);
  const logoutExitUrl = new URL("../../php/logout.php?target=exit", window.location.href).href;
  const logoutLoginUrl = new URL("../../php/logout.php?target=login", window.location.href).href;







/* =================================
   CUSTOMER REQUEST THREE-DOTS MENU
================================= */

if (tableBody) {
  tableBody.addEventListener("click", async (event) => {

    // OPEN / CLOSE THREE-DOTS MENU
    const menuToggle = event.target.closest(".request-menu-toggle");

    if (menuToggle) {
      event.stopPropagation();

      const actions = menuToggle.closest(".request-actions");
      const currentMenu = actions?.querySelector(".request-dropdown");

      if (!currentMenu) return;

      const willOpen = currentMenu.hidden;

      // Close all other menus first
      tableBody.querySelectorAll(".request-dropdown").forEach((menu) => {
        menu.hidden = true;
      });

      tableBody.querySelectorAll(".request-menu-toggle").forEach((button) => {
        button.setAttribute("aria-expanded", "false");
      });

   currentMenu.hidden = !willOpen;
      menuToggle.setAttribute("aria-expanded", String(willOpen));

      if (willOpen) {
        const rect = menuToggle.getBoundingClientRect();
        const menuWidth = 205;
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;

        let left = rect.right - menuWidth;
        if (left < 10) left = 10;
        if (left + menuWidth > viewportWidth - 10) {
          left = viewportWidth - menuWidth - 10;
        }

        currentMenu.style.left = `${Math.round(left)}px`;
        currentMenu.style.right = "auto";
        currentMenu.style.top = `${Math.round(rect.bottom + 4)}px`;

        const menuHeight = currentMenu.offsetHeight || 220;
        if (rect.bottom + 4 + menuHeight > viewportHeight - 10) {
          const adjustedTop = Math.max(10, viewportHeight - menuHeight - 10);
          currentMenu.style.top = `${Math.round(adjustedTop)}px`;
        }
      }

      return;
    }

    // HANDLE DROPDOWN OPTIONS
    const actionButton = event.target.closest(".request-dropdown button");

    if (!actionButton) return;

    event.stopPropagation();

    const row = actionButton.closest("tr");
    if (!row) return;

    const action = actionButton.dataset.action;
    const requestId = row.dataset.id;

    // Close selected menu
    const dropdown = actionButton.closest(".request-dropdown");
    dropdown.hidden = true;

    const toggle = dropdown
      .closest(".request-actions")
      ?.querySelector(".request-menu-toggle");

    toggle?.setAttribute("aria-expanded", "false");

    switch (action) {
case "view-details":
  openRequestDetails(row);
  break;






case "view-profile":
  window.openProfileModal(row);
  break;

case "view-history":
  window.openHistoryModal(row);
  break;









      case "copy-id":
        try {
          await navigator.clipboard.writeText(String(requestId));
          alert("Request ID copied: #" + requestId);
        } catch (error) {
          console.error("Copy Request ID error:", error);
          alert("Unable to copy the Request ID.");
        }
        break;

          case "delete-record": {
        console.log("Delete Record clicked. Request ID:", requestId);

        if (!deleteRequestDialog || !deleteRequestIdInput) {
          alert("ERROR: Delete confirmation modal is missing.");
          break;
        }

        if (!requestId) {
          alert("ERROR: Request ID was not found.");
          break;
        }

        deleteRequestIdInput.value = requestId;

        deleteRequestDialog.showModal();

        break;
      }
    }
  });








  // CLOSE MENUS WHEN CLICKING OUTSIDE
  document.addEventListener("click", (event) => {
    if (event.target.closest(".request-actions")) return;

    tableBody.querySelectorAll(".request-dropdown").forEach((menu) => {
      menu.hidden = true;
    });

    tableBody.querySelectorAll(".request-menu-toggle").forEach((button) => {
      button.setAttribute("aria-expanded", "false");
    });
  });
}



/* =================================
   DELETE SERVICE REQUEST
================================= */

// Close the confirmation modal.
cancelDeleteButton?.addEventListener("click", () => {
  deleteRequestDialog?.close();
});

cancelDeleteX?.addEventListener("click", () => {
  deleteRequestDialog?.close();
});

// Process the delete after administrator confirmation.
confirmDeleteButton?.addEventListener("click", async () => {
  const requestId = deleteRequestIdInput?.value;

  if (!requestId) {
    alert("Invalid service request ID.");
    return;
  }

  if (!deleteCsrfToken) {
    alert("Security token is missing. Please refresh the dashboard.");
    return;
  }

  confirmDeleteButton.disabled = true;
  confirmDeleteButton.textContent = "Deleting...";

  try {
    const response = await fetch("Admin_Delete_Request.php", {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-CSRF-Token": deleteCsrfToken
      },
      body: new URLSearchParams({
        action: "delete",
        request_id: requestId
      })
    });

   const responseText = await response.text();

let result;






try {
  result = JSON.parse(responseText);
} catch (parseError) {
  console.error("Server returned HTML or invalid JSON:", responseText);

  throw new Error(
    "The PHP handler did not return JSON. Check Admin_Delete_Request.php. Open the browser console for the server response."
  );
}

    if (!response.ok || !result.success) {
      throw new Error(result.message || "Unable to delete this service request.");
    }

    deleteRequestDialog?.close();

    alert(result.message || "Service request has been successfully deleted.");

    // Reload the dashboard so the deleted request disappears.
    window.location.reload();

  } catch (error) {
    console.error("Delete Service Request Error:", error);
    alert(error.message || "Something went wrong while deleting the record.");

  } finally {
    confirmDeleteButton.disabled = false;
    confirmDeleteButton.textContent = "Delete Record";
  }
});











  let countdownTimer = null;
  let secondsRemaining = 30;

  const setSidebarOpen = (isOpen) => {
    if (!sidebar) return;
    const isMobile = window.matchMedia("(max-width: 650px)").matches;
    if (isMobile) {
      sidebar.classList.toggle("is-open", isOpen);
      openButton?.setAttribute("aria-expanded", String(isOpen));
      menuToggle?.setAttribute("aria-expanded", String(isOpen));
    } else {
      layout?.classList.toggle("sidebar-collapsed", !isOpen);
      menuToggle?.setAttribute("aria-expanded", String(isOpen));
    }
  };

  openButton?.addEventListener("click", () => setSidebarOpen(true));
  closeButton?.addEventListener("click", () => setSidebarOpen(false));
  menuToggle?.addEventListener("click", () => {
    if (window.matchMedia("(max-width: 650px)").matches) {
      setSidebarOpen(!sidebar.classList.contains("is-open"));
    } else {
      setSidebarOpen(layout?.classList.contains("sidebar-collapsed") || false);
    }
  });
  setSidebarOpen(!window.matchMedia("(max-width: 650px)").matches);

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar?.classList.contains("is-open")) {
      setSidebarOpen(false);
    }
  });



  const statusFilterSelect = document.getElementById("statusFilter");

  const filterRows = () => {
    const query = (searchInput?.value || "").trim().toLocaleLowerCase();
    const selectedStatus = (statusFilterSelect?.value || "all").trim().toLowerCase();
    let visibleCount = 0;

    rows.forEach((row) => {
      const rowStatus = (row.dataset.status || "").trim().toLowerCase();
      const matchesStatus = selectedStatus === "all" || rowStatus === selectedStatus;
      const matchesSearch = !query || row.textContent.toLocaleLowerCase().includes(query);
      const matches = matchesStatus && matchesSearch;
      row.hidden = !matches;
      if (matches) visibleCount += 1;
    });

    if (emptyState) {
      emptyState.hidden = visibleCount > 0;
    }
  };

  statusFilterSelect?.addEventListener("change", filterRows);
  searchInput?.addEventListener("input", filterRows);









const dashboardStatus = document.getElementById("dashboardStatus");

  const setDashboardStatus = (message, isError = false) => {
    if (!dashboardStatus) return;
    dashboardStatus.textContent = message;
    dashboardStatus.classList.toggle("is-error", isError);
  };

  const refreshServiceTable = async () => {
    if (!refreshButton || refreshButton.disabled) return;

    refreshButton.classList.add("is-refreshing");
    refreshButton.disabled = true;
    setDashboardStatus("Refreshing service requests...");






    try {
      const refreshUrl = new URL(window.location.href);
      refreshUrl.searchParams.set("_refresh", String(Date.now()));

      const response = await fetch(refreshUrl.toString(), {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store",
        headers: {
          "Cache-Control": "no-cache",
          Pragma: "no-cache",
        },
      });

      if (!response.ok) {
        throw new Error(`Refresh failed with HTTP ${response.status}`);
      }

      const htmlText = await response.text();
      const parser = new DOMParser();
      const doc = parser.parseFromString(htmlText, "text/html");

      const freshRows = Array.from(doc.querySelectorAll("#serviceRows tr"));
      const importedRows = freshRows.map((tr) => document.importNode(tr, true));

      if (tableBody) {
        tableBody.replaceChildren(...importedRows);
      }

      rows.splice(0, rows.length, ...importedRows);

      const freshStatNumbers = doc.querySelectorAll(".stat-cards .stat-number");
      const currentStatNumbers = document.querySelectorAll(".stat-cards .stat-number");
      if (freshStatNumbers.length === currentStatNumbers.length) {
        freshStatNumbers.forEach((freshEl, idx) => {
          currentStatNumbers[idx].textContent = freshEl.textContent;
        });
      }

      const freshMetricScript = doc.getElementById("dashboardMetricData");
      const currentMetricScript = document.getElementById("dashboardMetricData");
      if (freshMetricScript && currentMetricScript) {
        currentMetricScript.textContent = freshMetricScript.textContent;
        try {
          const parsedFresh = JSON.parse(freshMetricScript.textContent);
          Object.assign(metricData, parsedFresh);
        } catch (_) {
          // Ignore JSON parse fallback
        }
      }

      filterRows();
      await updateDashboardIconBadge();

      const timeLabel = new Date().toLocaleTimeString([], {
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
      });
      setDashboardStatus(`Service requests refreshed (${importedRows.length} rows) at ${timeLabel}.`);
    } catch (error) {
      console.error("Live table refresh error:", error);
      setDashboardStatus("Unable to refresh live. Reloading page...", true);
      window.location.reload();
      return;
    } finally {
      window.setTimeout(() => {
        refreshButton.classList.remove("is-refreshing");
        refreshButton.disabled = false;
      }, 350);
    }
  };

  refreshButton?.addEventListener("click", refreshServiceTable);





  const openRequestDetails = (row) => {
    document.getElementById("requestTitle").textContent = `Request #${row.dataset.id}`;
    document.getElementById("requestId").textContent = `#${row.dataset.id}`;
    document.getElementById("requestCustomer").textContent = row.dataset.customer;
    document.getElementById("requestTime").textContent = row.dataset.time;
    document.getElementById("requestStatus").textContent = row.dataset.status;
    document.getElementById("requestVehicle").textContent = row.dataset.vehicle;
    document.getElementById("requestService").textContent = row.dataset.service;
    document.getElementById("requestPhone").textContent = row.dataset.phone || "Not provided";
    document.getElementById("requestPlate").textContent = row.dataset.plate || "Not provided";
    document.getElementById("requestLocation").textContent = row.dataset.location;
    document.getElementById("requestIssue").textContent = row.dataset.issue;
    requestDialog.showModal();
  };

tableBody?.addEventListener("click", (event) => {
  // Do not open request details when clicking the three-dots menu
  if (event.target.closest(".request-actions")) return;

  const row = event.target.closest("tr");
  if (!row) return;

  openRequestDetails(row);
});

  tableBody?.addEventListener("keydown", (event) => {
    if (event.key !== "Enter" && event.key !== " ") return;
    const row = event.target.closest("tr");
    if (!row) return;
    event.preventDefault();
    openRequestDetails(row);
  });

  const showMetric = (kind) => {
    let title = "";
    let description = "";
    let items = [];

    if (kind === "new") {
      title = "New Service Requests Today";
      items = metricData.new;
      description = `${items.length} service requests were submitted today.`;
    } else if (kind === "pending") {
      title = "Pending Requests";
      items = metricData.pending;
      description = `${items.length} requests are waiting for administrator review.`;
    } else if (kind === "completed") {
      title = "Completed Services";
      items = metricData.completed;
      description = `${items.length} services have been completed.`;
    } else if (kind === "staff") {
      title = `Available Staff (${metricData.staff.length})`;
      description = "Active service providers currently marked available.";
      items = metricData.staff;
    } else {
      title = `Available Services (${metricData.services.length})`;
      description = "Services currently marked available in the service catalog.";
      items = metricData.services;
    }

    document.getElementById("metricTitle").textContent = title;
    document.getElementById("metricDescription").textContent = description;
    const list = document.getElementById("metricList");
    list.replaceChildren();



items.forEach((item) => {
  const entry = document.createElement("li");

  if (kind === "staff" && typeof item === "object") {

    const name = document.createElement("strong");
    name.textContent = item.full_name || "Unnamed Mechanic";

    const specialization = document.createElement("div");
    specialization.textContent =
      item.specialization || "No specialization listed";

    const experience = document.createElement("div");
    experience.textContent =
      item.years_experience !== null &&
      item.years_experience !== undefined &&
      item.years_experience !== ""
        ? `${item.years_experience} ${
            Number(item.years_experience) === 1 ? "year" : "years"
          } of experience`
        : "Experience not specified";

    const contact = document.createElement("div");
    contact.textContent =
      item.contact_number || "Contact number not provided";

    entry.appendChild(name);
    entry.appendChild(specialization);
    entry.appendChild(experience);
    entry.appendChild(contact);

  } else if (typeof item === "string") {

    entry.textContent = item;

  } else {

    const vehicle = [
      item.vehicle_type,
      item.vehicle_brand,
      item.vehicle_model
    ].filter(Boolean).join(" ");

    entry.textContent = `Request #${item.request_id} — ${item.full_name} (${item.phone_number || "No phone"}); `
      + `${vehicle}; ${item.services}; ${item.request_status}; ${item.created_at}; `
      + `Location: ${item.service_location}; Issue: ${item.problem_description}`;
  }

  list.append(entry);
});





    if (items.length === 0) {
      const entry = document.createElement("li");
      entry.textContent = kind === "staff"
        ? "No active service providers are currently marked available."
        : kind === "services"
          ? "No services are currently marked available."
          : "No matching requests are currently listed.";
      list.append(entry);
    }
    metricDialog.showModal();
  };

  document.querySelectorAll("[data-metric]").forEach((card) => {
    card.addEventListener("click", () => showMetric(card.dataset.metric));
  });
  document.querySelectorAll("[data-close-dialog]").forEach((button) => {
    button.addEventListener("click", () => button.closest("dialog").close());
  });

  const confirmModal = document.getElementById("logoutConfirmModal");
  const successModal = document.getElementById("logoutModal");
  const logoutButton = document.getElementById("logoutBtn");
  const countdownDisplay = document.getElementById("logoutCountdown");
  document.body.append(confirmModal, successModal);
  const leaveAfterLogout = () => {
    window.clearInterval(countdownTimer);
    countdownTimer = null;
    window.location.assign(logoutExitUrl);
  };
  const closeConfirmation = () => {
    confirmModal.hidden = true;
    logoutButton.focus();
  };

  confirmModal.hidden = true;
  successModal.hidden = true;
  logoutButton?.addEventListener("click", () => {
    window.clearInterval(countdownTimer);
    successModal.hidden = true;
    confirmModal.hidden = false;
    document.getElementById("cancelLogout").focus();
  });
  document.getElementById("cancelLogout").addEventListener("click", closeConfirmation);
  document.getElementById("closeConfirmLogout").addEventListener("click", closeConfirmation);
  document.getElementById("confirmLogout").addEventListener("click", () => {
    closeConfirmation();
    secondsRemaining = 30;
    countdownDisplay.textContent = String(secondsRemaining);
    successModal.hidden = false;
    document.getElementById("loginAgain").focus();
    countdownTimer = window.setInterval(() => {
      secondsRemaining -= 1;
      countdownDisplay.textContent = String(secondsRemaining);
      if (secondsRemaining <= 0) window.location.assign(logoutExitUrl);
    }, 1000);
  });
  document.getElementById("closeLogout").addEventListener("click", leaveAfterLogout);
  document.getElementById("exitLogout").addEventListener("click", () => {
    window.clearInterval(countdownTimer);
    window.location.assign(logoutExitUrl);
  });
  document.getElementById("loginAgain").addEventListener("click", () => {
    window.clearInterval(countdownTimer);
    window.location.assign(logoutLoginUrl);
  });
  [confirmModal, successModal].forEach((modal) => {
    modal.addEventListener("click", (event) => {
      if (event.target !== modal) return;
      if (modal === confirmModal) closeConfirmation();
      else leaveAfterLogout();
    });
  });
  document.addEventListener("keydown", (event) => {
    if (event.key !== "Escape") return;
    if (!confirmModal.hidden) closeConfirmation();
    else if (!successModal.hidden) leaveAfterLogout();
  });

});





/*NOtification badge */
const dashboardBadge = document.getElementById("adminAlertBadge");

async function updateDashboardIconBadge() {
  if (!dashboardBadge) return;
  try {
    const endpoint = new URL("../../php/admin_alert_status.php", window.location.href).href;
    const response = await fetch(endpoint, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store"
    });
    if (!response.ok) return;

    const data = await response.json();
    const count = Math.max(0, Number(data.count) || 0);
    dashboardBadge.textContent = count > 99 ? "99+" : String(count);
    dashboardBadge.hidden = count === 0;
    dashboardBadge.style.display = count === 0 ? "none" : "inline-flex";
  } catch (error) {
    console.error("Dashboard badge error:", error);
  }
}










(() => {const profileDialog = document.getElementById("customerProfileDialog");
  const profileHeaderName = document.getElementById("profileHeaderName");
  const profilePhotoStatus = document.getElementById("profilePhotoStatus");
  const profileAvatarImg = document.getElementById("profileAvatarImg");
  const profileDefaultIcon = document.getElementById("profileDefaultIcon");

  const profileFields = {
    id: document.getElementById("profileCustomerId"),
    name: document.getElementById("profileFullName"),
    email: document.getElementById("profileEmail"),
    phone: document.getElementById("profilePhone"),
    address: document.getElementById("profileAddress"),
    status: document.getElementById("profileStatus"),
    totalRequests: document.getElementById("profileTotalRequests"),
    createdAt: document.getElementById("profileCreatedAt"),
  };

  if (profileDialog) {
    profileDialog.querySelectorAll("[data-close-dialog]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (profileDialog.open) profileDialog.close();
      });
    });

    profileDialog.addEventListener("click", (event) => {
      if (event.target === profileDialog && profileDialog.open) {
        profileDialog.close();
      }
    });
  }

  function setProfilePhoto(photoUrl, displayName) {
    if (!profileAvatarImg || !profileDefaultIcon || !profilePhotoStatus) return;

    const cleanUrl = typeof photoUrl === "string" ? photoUrl.trim() : "";
    if (cleanUrl) {
      profileAvatarImg.alt = `${displayName || "Customer"} profile picture`;
      profileAvatarImg.onload = () => {
        profileAvatarImg.style.display = "block";
        profileDefaultIcon.style.display = "none";
        profilePhotoStatus.textContent = "Profile photo uploaded";
      };
      profileAvatarImg.onerror = () => {
        profileAvatarImg.removeAttribute("src");
        profileAvatarImg.style.display = "none";
        profileDefaultIcon.style.display = "block";
        profilePhotoStatus.textContent = "No profile photo uploaded";
      };
      profileAvatarImg.src = cleanUrl;
    } else {
      profileAvatarImg.removeAttribute("src");
      profileAvatarImg.style.display = "none";
      profileDefaultIcon.style.display = "block";
      profilePhotoStatus.textContent = "No profile photo uploaded";
    }
  }

  function fillProfile(data) {
    if (!profileFields.id) return;

    const displayName = data.full_name || "—";
    const totalReq =
      data.total_requests != null && data.total_requests !== ""
        ? String(data.total_requests)
        : "0";
    const memberSince = data.created_at || data.member_since || "—";

    if (profileHeaderName) profileHeaderName.textContent = displayName;
    profileFields.id.textContent = data.user_id ? `#${data.user_id}` : "—";
    profileFields.name.textContent = displayName;
    profileFields.email.textContent = data.email || "Not provided";
    profileFields.phone.textContent = data.phone_number || "No phone";
    profileFields.address.textContent = data.address || "Not provided";
    profileFields.status.textContent = data.account_status || "Active";
    profileFields.totalRequests.textContent = totalReq;
    profileFields.createdAt.textContent = memberSince;

    setProfilePhoto(
      data.profile_photo || data.avatar_url || data.photo_url || "",
      displayName
    );
  }

  window.openProfileModal = async function openProfileModal(row) {
    if (!profileDialog || !row) return;

    const customerId = Number(row.dataset.customerId || 0);
    const customerName = (row.dataset.customer || "Customer").trim();
    const customerPhone = (row.dataset.phone || "No phone").trim();

    fillProfile({
      user_id: customerId || "",
      full_name: customerName,
      email: "Loading...",
      phone_number: customerPhone,
      address: "Loading...",
      account_status: "Loading...",
      total_requests: "...",
      created_at: "Loading...",
      profile_photo: "",
    });

    if (!profileDialog.open) {
      profileDialog.showModal();
    }

    if (customerId <= 0) return;

    try {
      const res = await fetch(
        `../../php/admin_customer_profile.php?customer_id=${encodeURIComponent(customerId)}&_=${Date.now()}`,
        { credentials: "same-origin", cache: "no-store" }
      );
      if (!res.ok) throw new Error("Failed");
      const json = await res.json();
      if (json.success && json.profile) {
        fillProfile(json.profile);
      } else {
        throw new Error("No data");
      }
    } catch (_) {
      fillProfile({
        user_id: customerId,
        full_name: customerName,
        email: "Not provided",
        phone_number: customerPhone,
        address: "Not provided",
        account_status: "Active",
        total_requests: "—",
        created_at: "—",
        profile_photo: "",
      });
    }
  };



  





  
  const historyDialog = document.getElementById("serviceHistoryDialog");
  const historyCustomerInfo = document.getElementById("historyCustomerInfo");
  const historyList = document.getElementById("historyList");

  if (!historyDialog || !historyCustomerInfo || !historyList) {
    return;
  }

  function closeHistoryDialog() {
    if (historyDialog.open) {
      historyDialog.close();
    }
  }

  historyDialog.querySelectorAll("[data-close-dialog]").forEach((btn) => {
    btn.addEventListener("click", closeHistoryDialog);
  });

  historyDialog.addEventListener("click", (event) => {
    if (event.target === historyDialog) {
      closeHistoryDialog();
    }
  });

  function formatRecordText(rec) {
    const vehicleParts = [rec.vehicle_type, rec.vehicle_brand, rec.vehicle_model]
      .map((part) => (part ? String(part).trim() : ""))
      .filter(Boolean);
    const vehicleText = vehicleParts.length > 0 ? ` (${vehicleParts.join(" ")})` : "";
    const plateText = rec.plate_number ? ` [${rec.plate_number}]` : "";
    const serviceText = rec.services || rec.problem_description || "Service Request";
    const statusText = rec.request_status ? String(rec.request_status).toUpperCase() : "UNKNOWN";
    const dateText = rec.created_at ? ` • ${rec.created_at}` : "";

    return `#${rec.request_id} — ${serviceText}${vehicleText}${plateText} — ${statusText}${dateText}`;
  }

  function renderServiceHistory(records) {
    historyList.innerHTML = "";

    if (!Array.isArray(records) || records.length === 0) {
      const li = document.createElement("li");
      li.textContent = "No service history records found for this customer.";
      historyList.appendChild(li);
      return;
    }

    records.forEach((rec) => {
      const li = document.createElement("li");
      li.textContent = formatRecordText(rec);
      historyList.appendChild(li);
    });
  }

  function getFallbackRecords(customerId) {
    const combined = [];
    const metricDataEl = document.getElementById("dashboardMetricData");

    if (metricDataEl && metricDataEl.textContent) {
      try {
        const parsed = JSON.parse(metricDataEl.textContent);
        ["new", "pending", "completed"].forEach((key) => {
          if (Array.isArray(parsed[key])) {
            combined.push(...parsed[key]);
          }
        });
      } catch (_) {
        // Ignore invalid JSON
      }
    }

    document.querySelectorAll("#serviceRows tr[data-customer-id]").forEach((tr) => {
      if (Number(tr.dataset.customerId) === customerId) {
        combined.push({
          request_id: tr.dataset.id,
          customer_id: tr.dataset.customerId,
          vehicle_type: tr.dataset.vehicle || "",
          vehicle_brand: "",
          vehicle_model: "",
          plate_number: tr.dataset.plate || "",
          services: tr.dataset.service || "",
          problem_description: tr.dataset.issue || "",
          request_status: tr.dataset.status || "",
          created_at: tr.dataset.time || "",
        });
      }
    });

    const uniqueMap = new Map();
    combined.forEach((item) => {
      if (Number(item.customer_id) === customerId && item.request_id != null) {
        uniqueMap.set(String(item.request_id), item);
      }
    });

    return Array.from(uniqueMap.values());
  }

  window.openHistoryModal = async function openHistoryModal(row) {
    if (!row) return;
    const customerId = Number(row.dataset.customerId || 0);
    const customerName = (row.dataset.customer || "Customer").trim();

    historyCustomerInfo.textContent = `Loading service history for ${customerName}...`;
    historyList.innerHTML = "";

    if (!historyDialog.open) {
      historyDialog.showModal();
    }

    if (customerId <= 0) {
      historyCustomerInfo.textContent = `Service history for ${customerName}`;
      renderServiceHistory([]);
      return;
    }

    try {
      const url = `../../php/admin_customer_history.php?customer_id=${encodeURIComponent(customerId)}`;
      const response = await fetch(url, {
        method: "GET",
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });

      if (!response.ok) {
        throw new Error(`Request failed with status ${response.status}`);
      }

      const data = await response.json();
      const records = Array.isArray(data.records) ? data.records : [];
      historyCustomerInfo.textContent = `Service history for ${customerName} (${records.length} record${records.length === 1 ? "" : "s"})`;
      renderServiceHistory(records);
    } catch (_) {
      const fallbackRecords = getFallbackRecords(customerId);
      historyCustomerInfo.textContent = `Service history for ${customerName} (${fallbackRecords.length} record${fallbackRecords.length === 1 ? "" : "s"})`;
      renderServiceHistory(fallbackRecords);
    }
  };





})();

(() => {
  const openRestoreBtn = document.getElementById("openRecentlyDeleted");
  const recentlyDeletedDialog = document.getElementById("recentlyDeletedDialog");
  const recentlyDeletedStatus = document.getElementById("recentlyDeletedStatus");
  const recentlyDeletedList = document.getElementById("recentlyDeletedList");
  const csrfToken =
    document.querySelector('meta[name="delete-csrf-token"]')?.content || "";
  const endpointUrl = new URL(
    "../../php/admin_recently_deleted.php",
    window.location.href
  ).href;

  if (!openRestoreBtn || !recentlyDeletedDialog || !recentlyDeletedList) {
    return;
  }

  recentlyDeletedDialog.querySelectorAll("[data-close-dialog]").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (recentlyDeletedDialog.open) recentlyDeletedDialog.close();
    });
  });

  recentlyDeletedDialog.addEventListener("click", (event) => {
    if (event.target === recentlyDeletedDialog && recentlyDeletedDialog.open) {
      recentlyDeletedDialog.close();
    }
  });
async function restoreDeletedRequest(requestId, buttonEl, siblingBtn) {
    if (!requestId || !buttonEl) return;

    buttonEl.disabled = true;
    if (siblingBtn) siblingBtn.disabled = true;
    buttonEl.textContent = "Restoring...";

    try {
      const response = await fetch(endpointUrl, {
        method: "POST",
        credentials: "same-origin",
        headers: {
          "Content-Type": "application/x-www-form-urlencoded",
          "X-CSRF-Token": csrfToken,
        },




        
        body: new URLSearchParams({
          action: "restore",
          request_id: String(requestId),
          csrf_token: csrfToken,
        }),
      });

      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || "Unable to restore record.");
      }

      recentlyDeletedDialog.close();
      window.location.reload();
    } catch (error) {
      buttonEl.disabled = false;
      buttonEl.textContent = "Restore";
      if (recentlyDeletedStatus) {
        recentlyDeletedStatus.textContent =
          error.message || "Failed to restore record.";
      }
    }
  }



  function formatDeletedDateOnly(rawDate) {
    if (!rawDate) return "—";
    const normalized = String(rawDate).replace(" ", "T");
    const parsed = new Date(normalized);
    if (!Number.isNaN(parsed.getTime())) {
      return parsed.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
      });
    }
    return String(rawDate).split(" ")[0].split("T")[0] || "—";
  }

  function formatDeletedTimeOnly(rawDate) {
    if (!rawDate) return "";
    const normalized = String(rawDate).replace(" ", "T");
    const parsed = new Date(normalized);
    if (!Number.isNaN(parsed.getTime())) {
      return parsed.toLocaleTimeString("en-US", {
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
      });
    }
    const timeMatch = String(rawDate).match(/(\d{1,2}:\d{2})(?::\d{2})?\s*(AM|PM)?/i);
    return timeMatch ? timeMatch[0].trim() : "";
  }

  function renderRecentlyDeleted(records) {
    recentlyDeletedList.innerHTML = "";

    if (!Array.isArray(records) || records.length === 0) {
      const li = document.createElement("li");
      li.textContent = "No recently deleted service requests.";
      li.style.cssText = "padding:12px;color:#555;font-size:13px;";
      recentlyDeletedList.appendChild(li);
      return;
    }

    records.forEach((rec) => {
      const li = document.createElement("li");
      li.style.cssText =
        "display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-radius:8px;background:#f3f4f6;";

      const infoWrap = document.createElement("div");
      infoWrap.style.cssText = "min-width:0;font-size:13px;color:#111827;";

      const titleDiv = document.createElement("div");
      titleDiv.style.fontWeight = "700";
      titleDiv.textContent = `#${rec.request_id} — ${rec.full_name || "Customer"}`;

      const subDiv = document.createElement("div");
      subDiv.style.cssText = "font-size:12px;color:#4b5563;margin-top:2px;";
      const vehicle = [rec.vehicle_type, rec.vehicle_brand, rec.vehicle_model]
        .filter(Boolean)
        .join(" ");
      subDiv.textContent = `${rec.services || rec.problem_description || "Service"}${
        vehicle ? ` • ${vehicle}` : ""
      }`;

      const dateDiv = document.createElement("div");
      dateDiv.style.cssText = "font-size:12px;color:#374151;margin-top:2px;";
      const deletedTime = formatDeletedTimeOnly(rec.deleted_at);
      dateDiv.textContent = deletedTime
        ? `Deleted: ${formatDeletedDateOnly(rec.deleted_at)} • ${deletedTime}`
        : `Deleted: ${formatDeletedDateOnly(rec.deleted_at)}`;

      infoWrap.append(titleDiv, subDiv, dateDiv);
const actionsWrap = document.createElement("div");
      actionsWrap.style.cssText =
        "display:flex;align-items:center;gap:6px;flex-shrink:0;";

      const restoreBtn = document.createElement("button");
      restoreBtn.type = "button";
      restoreBtn.textContent = "Restore";
      restoreBtn.style.cssText =
        "padding:7px 12px;border:0;border-radius:7px;background:#168486;color:#fff;font-size:12px;font-weight:700;cursor:pointer;";
      restoreBtn.addEventListener("click", () =>
        restoreDeletedRequest(rec.request_id, restoreBtn, permanentDeleteBtn)
      );

      const permanentDeleteBtn = document.createElement("button");
      permanentDeleteBtn.type = "button";
      permanentDeleteBtn.textContent = "Delete Permanently";
      permanentDeleteBtn.style.cssText =
        "padding:7px 12px;border:0;border-radius:7px;background:#b91c1c;color:#fff;font-size:12px;font-weight:700;cursor:pointer;";
      permanentDeleteBtn.addEventListener("click", () =>
        permanentlyDeleteRequest(rec.request_id, permanentDeleteBtn, restoreBtn, li)
      );

      actionsWrap.append(restoreBtn, permanentDeleteBtn);
      li.append(infoWrap, actionsWrap);
      recentlyDeletedList.appendChild(li);
    });
  }














async function permanentlyDeleteRequest(requestId, buttonEl, siblingBtn, rowEl) {
  if (!requestId || !buttonEl) return;

  const confirmed = await new Promise((resolve) => {
    const existingFirstDialog = document.getElementById("firstPermanentDeleteDialog");
    if (existingFirstDialog) {
      existingFirstDialog.remove();
    }

    const dialog = document.createElement("dialog");
    dialog.id = "firstPermanentDeleteDialog";
    dialog.style.cssText =
      "border:none;border-radius:14px;padding:22px 24px;max-width:440px;width:calc(100% - 32px);" +
      "box-shadow:0 18px 40px rgba(0,0,0,0.25);font-family:inherit;background:#fff;color:#111827;";

    dialog.innerHTML = `
      <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Permanently Delete Request #${requestId}?</h3>
      <p style="margin:0 0 18px;font-size:14px;line-height:1.5;color:#374151;">
        Are you sure you want to permanently delete request <strong>#${requestId}</strong>?
        This will permanently remove the record from the database and cannot be undone.
        If you really want to delete this data, create a backup data first to restore it again to the database if ever you need it.
      </p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" id="cancelFirstDeleteBtn"
          style="padding:8px 16px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
          Cancel
        </button>
        <button type="button" id="continueFirstDeleteBtn"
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

    dialog.querySelector("#cancelFirstDeleteBtn")?.addEventListener("click", () => finish(false));
    dialog.querySelector("#continueFirstDeleteBtn")?.addEventListener("click", () => finish(true));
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
  if (!confirmed) return;














    
    const secondConfirm = await new Promise((resolve) => {
      const existingDialog = document.getElementById("permanentDeleteConfirmDialog");
      if (existingDialog) {
        existingDialog.remove();
      }

      const dialog = document.createElement("dialog");
      dialog.id = "permanentDeleteConfirmDialog";
      dialog.style.cssText =
        "border:none;border-radius:14px;padding:22px 24px;max-width:440px;width:calc(100% - 32px);" +
        "box-shadow:0 18px 40px rgba(0,0,0,0.25);font-family:inherit;background:#fff;color:#111827;";

      dialog.innerHTML = `
        <h3 style="margin:0 0 10px;font-size:18px;font-weight:700;">Are you really sure?</h3>
        <p style="margin:0 0 18px;font-size:14px;line-height:1.5;color:#374151;">
          You really want to delete request <strong>#${requestId}</strong>? Have you already created a backup data? All data is valuable. Please create a backup prior to deletion so it can be restored if needed
          You can click <strong>Cancel</strong> to create a backup data first before deleting. 
        </p>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
          <button type="button" id="cancelPermanentDeleteBtn"
            style="padding:8px 16px;border-radius:999px;border:1px solid #d1d5db;background:#f9fafb;color:#111827;font-weight:600;cursor:pointer;">
            Cancel
          </button>
          <button type="button" id="confirmDeleteItBtn"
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

      dialog.querySelector("#cancelPermanentDeleteBtn")?.addEventListener("click", () => finish(false));
      dialog.querySelector("#confirmDeleteItBtn")?.addEventListener("click", () => finish(true));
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

    if (!secondConfirm) return;
    let activeCsrfToken =
      document.querySelector('meta[name="delete-csrf-token"]')?.content?.trim() ||
      csrfToken ||
      "";

    buttonEl.disabled = true;
    if (siblingBtn) siblingBtn.disabled = true;
    buttonEl.textContent = "Deleting...";

    try {
      const sendPermanentDelete = (tokenValue) =>
        fetch(endpointUrl, {
          method: "POST",
          credentials: "same-origin",
          cache: "no-store",
          headers: {
            "Content-Type": "application/x-www-form-urlencoded",
            "X-CSRF-Token": tokenValue,
            Accept: "application/json"
          },
          body: new URLSearchParams({
            action: "delete_permanent",
            request_id: String(requestId),
            csrf_token: tokenValue,
          }),
        });

      let response = await sendPermanentDelete(activeCsrfToken);

      if (response.status === 403) {
        const pageRes = await fetch(window.location.href, {
          method: "GET",
          credentials: "same-origin",
          cache: "no-store"
        });
        if (pageRes.ok) {
          const html = await pageRes.text();
          const doc = new DOMParser().parseFromString(html, "text/html");
          const freshToken =
            doc.querySelector('meta[name="delete-csrf-token"]')?.content?.trim() || "";
          if (freshToken) {
            activeCsrfToken = freshToken;
            document
              .querySelector('meta[name="delete-csrf-token"]')
              ?.setAttribute("content", freshToken);
            response = await sendPermanentDelete(activeCsrfToken);
          }
        }
      }

      const rawText = await response.text();
      let data;
      try {
        data = JSON.parse(rawText);
      } catch (_) {
        throw new Error(
          "Server returned an error page instead of JSON. Check Network -> Response for details."
        );
      }

      if (!response.ok || !data.success) {
        throw new Error(data.message || "Unable to permanently delete record.");
      }

      if (rowEl) {
        rowEl.remove();
      }

      const remaining = recentlyDeletedList.querySelectorAll("li").length;
      if (recentlyDeletedStatus) {
        recentlyDeletedStatus.textContent =
          remaining === 0
            ? "No recently deleted service requests."
            : `${remaining} recently deleted record${remaining === 1 ? "" : "s"}.`;
      }
      if (remaining === 0) {
        renderRecentlyDeleted([]);
      }
    } catch (error) {
      buttonEl.disabled = false;
      if (siblingBtn) siblingBtn.disabled = false;
      buttonEl.textContent = "Delete Permanently";
      if (recentlyDeletedStatus) {
        recentlyDeletedStatus.textContent =
          error.message || "Failed to permanently delete record.";
      }
    }
  }








  openRestoreBtn.addEventListener("click", async () => {
    if (recentlyDeletedStatus) {
      recentlyDeletedStatus.textContent = "Loading recently deleted records...";
    }
    recentlyDeletedList.innerHTML = "";

    if (!recentlyDeletedDialog.open) {
      recentlyDeletedDialog.showModal();
    }
try {
      const response = await fetch(endpointUrl, {
        method: "GET",
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });

      const rawText = await response.text();
      let data;

      try {
        data = JSON.parse(rawText);
      } catch (_) {
        console.error("Expected JSON from admin_recently_deleted.php, got:", rawText);
        throw new Error(
          `Endpoint returned HTML/non-JSON (HTTP ${response.status}). Check if php/admin_recently_deleted.php exists at ${endpointUrl}.`
        );
      }

      if (!response.ok || !data.success) {
        throw new Error(data.message || "Unable to load records.");
      }

      const records = Array.isArray(data.records) ? data.records : [];
      if (recentlyDeletedStatus) {
        recentlyDeletedStatus.textContent = `${records.length} recently deleted record${
          records.length === 1 ? "" : "s"
        }.`;
      }
      renderRecentlyDeleted(records);
    } catch (error) {
      if (recentlyDeletedStatus) {
        recentlyDeletedStatus.textContent =
          error.message || "Unable to load recently deleted records.";
      }
    }
  });
})();



(() => {
  const openBackupRestoreBtn = document.getElementById("openBackupRestoreModal");
  const backupRestoreDialog = document.getElementById("backupRestoreDialog");
  const backupRestoreStatus = document.getElementById("backupRestoreStatus");
  const backupSnapshotList = document.getElementById("backupSnapshotList");
  const csrfToken =
    document.querySelector('meta[name="delete-csrf-token"]')?.content || "";
  const backupEndpoint = new URL(
    "../../php/admin_backup.php",
    window.location.href
  ).href;

  if (!openBackupRestoreBtn || !backupRestoreDialog || !backupSnapshotList) {
    return;
  }

  function formatBackupDateTime(rawDate) {
    if (!rawDate) return "Unknown date & time";
    const normalized = String(rawDate).replace(" ", "T");
    const parsed = new Date(normalized);
    if (!Number.isNaN(parsed.getTime())) {
      const datePart = parsed.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
      });
      const timePart = parsed.toLocaleTimeString("en-US", {
        hour: "numeric",
        minute: "2-digit",
        hour12: true,
      });
      return `${datePart} • ${timePart}`;
    }
    return String(rawDate);
  }

  backupRestoreDialog.querySelectorAll("[data-close-dialog]").forEach((btn) => {
    btn.addEventListener("click", () => {
      if (backupRestoreDialog.open) backupRestoreDialog.close();
    });
  });

  backupRestoreDialog.addEventListener("click", (event) => {
    if (event.target === backupRestoreDialog && backupRestoreDialog.open) {
      backupRestoreDialog.close();
    }
  });



































  /**delete*/



async function getFreshCsrfToken() {
  const metaEl = document.querySelector('meta[name="delete-csrf-token"]');
  const currentToken = metaEl?.content?.trim() || "";
  if (currentToken) return currentToken;

  try {
    const res = await fetch(window.location.href, {
      method: "GET",
      credentials: "same-origin",
      cache: "no-store"
    });
    if (!res.ok) return "";
    const html = await res.text();
    const doc = new DOMParser().parseFromString(html, "text/html");
    const freshToken =
      doc.querySelector('meta[name="delete-csrf-token"]')?.content?.trim() || "";
    if (freshToken && metaEl) {
      metaEl.setAttribute("content", freshToken);
    }
    return freshToken;
  } catch (_) {
    return "";
  }
}











async function ensureRestoreModalStyles() {
  if (document.getElementById("restoreFlowModalStyle")) return;
  const style = document.createElement("style");
  style.id = "restoreFlowModalStyle";
  style.textContent = `
    #restoreFlowModalOverlay {
      position: fixed;
      inset: 0;
      z-index: 2147483647;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 16px;
      background: rgba(15, 23, 42, 0.58);
    }
    #restoreFlowModalOverlay.is-open {
      display: flex;
    }
    #restoreFlowModalCard {
      position: relative;
      width: 100%;
      max-width: 460px;
      background: #ffffff;
      color: #111827;
      border-radius: 14px;
      padding: 24px 26px;
      box-shadow: 0 22px 50px rgba(0, 0, 0, 0.35);
      overflow: hidden;
      font-family: inherit;
    }
    #restoreFlowModalCard::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 0;
      height: 0;
      border-top: 34px solid #1b7d7e;
      border-right: 34px solid transparent;
      pointer-events: none;
    }
    #restoreFlowModalCard::after {
      content: "";
      position: absolute;
      top: 0;
      right: 0;
      width: 0;
      height: 0;
      border-top: 34px solid #dc2626;
      border-left: 34px solid transparent;
      pointer-events: none;
    }
    #restoreFlowModalTitle {
      margin: 0 0 10px;
      font-size: 18px;
      font-weight: 700;
      color: #111827;
    }
    #restoreFlowModalBody {
      margin: 0;
      font-size: 14px;
      line-height: 1.55;
      color: #374151;
      white-space: pre-line;
    }
    #restoreFlowModalActions {
      margin-top: 20px;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
    }
    .rfm-btn {
      padding: 8px 18px;
      border-radius: 999px;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
    }
    .rfm-btn-cancel {
      border: 1px solid #d1d5db;
      background: #f9fafb;
      color: #111827;
    }
    .rfm-btn-ok {
      border: none;
      background: #1b7d7e;
      color: #ffffff;
    }
  `;
  document.head.appendChild(style);
}

function openRestoreFlowModal({ title, message, showCancel }) {
  ensureRestoreModalStyles();

  return new Promise((resolve) => {
    const existing = document.getElementById("restoreFlowModalOverlay");
    if (existing) existing.remove();

    const overlay = document.createElement("div");
    overlay.id = "restoreFlowModalOverlay";
    overlay.setAttribute("role", "dialog");
    overlay.setAttribute("aria-modal", "true");

    const cancelHtml = showCancel
      ? `<button type="button" class="rfm-btn rfm-btn-cancel" id="rfmCancelBtn">Cancel</button>`
      : "";

    overlay.innerHTML = `
      <div id="restoreFlowModalCard">
        <h2 id="restoreFlowModalTitle"></h2>
        <p id="restoreFlowModalBody"></p>
        <div id="restoreFlowModalActions">
          ${cancelHtml}
          <button type="button" class="rfm-btn rfm-btn-ok" id="rfmOkBtn">OK</button>
        </div>
      </div>
    `;

    const parentTarget =
      Array.from(document.querySelectorAll("dialog[open]")).pop() ||
      document.body ||
      document.documentElement;
    parentTarget.appendChild(overlay);

    const titleEl = overlay.querySelector("#restoreFlowModalTitle");
    const bodyEl = overlay.querySelector("#restoreFlowModalBody");
    const cancelBtn = overlay.querySelector("#rfmCancelBtn");
    const okBtn = overlay.querySelector("#rfmOkBtn");

    titleEl.textContent = title;
    bodyEl.textContent = message;

    const finish = (resultValue) => {
      document.removeEventListener("keydown", onKeyDown);
      overlay.remove();
      resolve(resultValue);
    };

    const onKeyDown = (e) => {
      if (e.key === "Escape") {
        e.preventDefault();
        finish(showCancel ? false : true);
      }
    };

    cancelBtn?.addEventListener("click", () => finish(false));
    okBtn?.addEventListener("click", () => finish(true));
    overlay.addEventListener("click", (e) => {
      if (e.target === overlay) {
        finish(showCancel ? false : true);
      }
    });
    document.addEventListener("keydown", onKeyDown);

    overlay.classList.add("is-open");
    okBtn?.focus();
  });
}

async function restoreBackupSnapshot(backupId, buttonEl) {
  if (!backupId || !buttonEl) return;

  const confirmed = await openRestoreFlowModal({
    title: "Restore Database Backup?",
    message:
      "Are you sure you want to restore this database backup?\n\n" +
      "IMPORTANT: Restoring this backup will replace the current database tables and records with the selected backup's contents.\n\n" +
      "A safety backup will be created automatically before restoration.\n\n" +
      "Continue?",
    showCancel: true,
  });

  if (!confirmed) {
    return;
  }

  let activeCsrfToken = await getFreshCsrfToken();
  if (!activeCsrfToken) {
    if (backupRestoreStatus) {
      backupRestoreStatus.textContent =
        "Security token missing. Please refresh the dashboard.";
    }
    await openRestoreFlowModal({
      title: "Restore Notice",
      message: "Security token missing. Please refresh the dashboard.",
      showCancel: false,
    });
    return;
  }

  buttonEl.disabled = true;
  buttonEl.textContent = "Restoring...";

  if (backupRestoreStatus) {
    backupRestoreStatus.textContent =
      "Restoring selected database backup. Please wait and do not close this page.";
  }

  try {
    let response = await fetch(backupEndpoint, {
      method: "POST",
      credentials: "same-origin",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded",
        "X-CSRF-Token": activeCsrfToken,
        Accept: "application/json",
      },
      body: new URLSearchParams({
        action: "restore_backup",
        backup_id: String(backupId),
        csrf_token: activeCsrfToken,
      }),
    });

    if (response.status === 403) {
      const refreshedRes = await fetch(window.location.href, {
        method: "GET",
        credentials: "same-origin",
        cache: "no-store",
      });
      if (refreshedRes.ok) {
        const html = await refreshedRes.text();
        const doc = new DOMParser().parseFromString(html, "text/html");
        const nextToken =
          doc.querySelector('meta[name="delete-csrf-token"]')?.content?.trim() || "";
        if (nextToken) {
          activeCsrfToken = nextToken;
          document
            .querySelector('meta[name="delete-csrf-token"]')
            ?.setAttribute("content", nextToken);
          response = await fetch(backupEndpoint, {
            method: "POST",
            credentials: "same-origin",
            headers: {
              "Content-Type": "application/x-www-form-urlencoded",
              "X-CSRF-Token": activeCsrfToken,
              Accept: "application/json",
            },
            body: new URLSearchParams({
              action: "restore_backup",
              backup_id: String(backupId),
              csrf_token: activeCsrfToken,
            }),
          });
        }
      }
    }

    const rawText = await response.text();
    let data;

    try {
      data = JSON.parse(rawText);
    } catch {
      throw new Error(
        "The server returned an invalid response. Check the PHP error log."
      );
    }

    if (!response.ok || !data.success) {
      throw new Error(
        data.message || "The database backup could not be restored."
      );
    }

    if (backupRestoreStatus) {
      backupRestoreStatus.textContent =
        "Database restored successfully. Refreshing dashboard...";
    }

    let completionMessage =
      "Database restoration completed successfully!\n\nThe selected backup has been restored.";
    if (data.safety_backup_id) {
      completionMessage += `\n\nA safety backup was also created:\n${data.safety_backup_id}`;
    }

    await openRestoreFlowModal({
      title: "Database Restoration Completed",
      message: completionMessage,
      showCancel: false,
    });

    window.location.reload();
  } catch (error) {
    buttonEl.disabled = false;
    buttonEl.textContent = "Restore";

    if (backupRestoreStatus) {
      backupRestoreStatus.textContent =
        error.message || "Restoration failed. Please try again.";
    }

    await openRestoreFlowModal({
      title: "Restoration Failed",
      message: error.message || "Restoration failed. Please try again.",
      showCancel: false,
    });

    console.error("Database restoration error:", error);
  }
}

























  function renderBackupSnapshots(backups) {
    backupSnapshotList.innerHTML = "";

    if (!Array.isArray(backups) || backups.length === 0) {
      const li = document.createElement("li");
      li.textContent = "No saved backups found.";
      li.style.cssText = "padding:12px;color:#555;font-size:13px;";
      backupSnapshotList.appendChild(li);
      return;
    }

    backups.forEach((snap) => {
      const li = document.createElement("li");
      li.style.cssText =
        "display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border-radius:8px;background:#f3f4f6;";

    const backupRestoreDialogEl = document.getElementById("backupRestoreDialog");
      if (backupRestoreDialogEl) {
        backupRestoreDialogEl.style.maxWidth = "min(760px, calc(100vw - 24px))";
        backupRestoreDialogEl.style.width = "min(760px, calc(100vw - 24px))";
      }

      const info = document.createElement("div");
      info.style.cssText =
        "min-width:0;flex:1 1 auto;font-size:13px;color:#111827;word-break:break-all;overflow-wrap:anywhere;white-space:normal;";

      const title = document.createElement("div");
      title.style.cssText =
        "font-weight:700;word-break:break-all;overflow-wrap:anywhere;white-space:normal;line-height:1.35;";
      title.textContent = snap.label || snap.filename || `Backup #${snap.id}`;      const time = document.createElement("div");
      time.style.cssText = "font-size:12px;color:#4b5563;margin-top:2px;";
      time.textContent = `Backed up: ${formatBackupDateTime(
        snap.created_at || snap.backed_up_at || snap.timestamp
      )}`;

      info.append(title, time);
const rawFileName =
        snap.filename ||
        snap.file ||
        (typeof snap.id === "string" && /\.sql$/i.test(snap.id) ? snap.id : "") ||
        (/\.sql$/i.test(String(snap.label || "")) ? String(snap.label).trim() : "");

      if (rawFileName) {
        li.dataset.filename = rawFileName;
        title.title = rawFileName;
      }

      const restoreBtn = document.createElement("button");
      restoreBtn.type = "button";
      restoreBtn.textContent = "Restore";
      if (rawFileName) {
        restoreBtn.dataset.filename = rawFileName;
      }
      restoreBtn.style.cssText =
        "padding:7px 12px;border:0;border-radius:7px;background:#168486;color:#fff;font-size:12px;font-weight:700;cursor:pointer;flex-shrink:0;";
      restoreBtn.addEventListener("click", () =>
        restoreBackupSnapshot(snap.id ?? snap.filename, restoreBtn)
      );

      li.append(info, restoreBtn);
      backupSnapshotList.appendChild(li);
    });
  }

  openBackupRestoreBtn.addEventListener("click", async () => {
    if (backupRestoreStatus) {
      backupRestoreStatus.textContent = "Loading backup snapshots...";
    }
    backupSnapshotList.innerHTML = "";

    if (!backupRestoreDialog.open) {
      backupRestoreDialog.showModal();
    }

    try {
      const url = new URL(backupEndpoint);
      url.searchParams.set("action", "list_backups");

      const response = await fetch(url.toString(), {
        method: "GET",
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });

      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || "Could not load backups.");
      }

      const list = Array.isArray(data.backups) ? data.backups : [];
      if (backupRestoreStatus) {
        backupRestoreStatus.textContent = `${list.length} backup${
          list.length === 1 ? "" : "s"
        } available.`;
      }
      renderBackupSnapshots(list);
    } catch (error) {
      if (backupRestoreStatus) {
        backupRestoreStatus.textContent =
          error.message || "Unable to load backup history.";
      }
    }
  });
})();






// ==========================================
// DOWNLOAD BUTTON BEFORE RESTORE BUTTON
// ==========================================
(() => {
  function getBackupFileName(container, restoreBtn) {
    const attrCandidates = [
      restoreBtn?.dataset?.filename,
      restoreBtn?.dataset?.file,
      restoreBtn?.dataset?.backup,
      restoreBtn?.dataset?.snapshot,
      restoreBtn?.getAttribute("data-filename"),
      restoreBtn?.getAttribute("data-file"),
      restoreBtn?.getAttribute("data-backup"),
      restoreBtn?.getAttribute("data-snapshot"),
      container?.dataset?.filename,
      container?.dataset?.file,
      container?.dataset?.backup,
      container?.dataset?.snapshot,
      container?.getAttribute("data-filename"),
      container?.getAttribute("data-file"),
      container?.getAttribute("data-backup"),
      container?.getAttribute("data-snapshot"),
    ];

    for (const candidate of attrCandidates) {
      if (candidate && String(candidate).trim()) {
        return String(candidate).trim();
      }
    }

    if (container) {
      const namedEl = container.querySelector(
        "[data-filename], [data-file], [data-backup], [title*='.sql'], strong, b, code, a, span, div"
      );
      const titleAttr = namedEl?.getAttribute("title") || container.getAttribute("title");
      if (titleAttr && /\.sql\b/i.test(titleAttr)) {
        const m = titleAttr.match(/[A-Za-z0-9_.-]+\.sql\b/i);
        if (m) return m[0].trim();
      }

      const combinedText = [
        namedEl?.textContent || "",
        container.textContent || "",
      ].join(" ");
      const sqlMatch = combinedText.match(/[A-Za-z0-9_.-]+\.sql\b/i);
      if (sqlMatch) return sqlMatch[0].trim();
    }

    return "";
  }


function getDownloadCandidateUrls(fileName) {
    const cleanPath = window.location.pathname.replace(/\/pages\/.*$/i, "");
    const basePrefix = cleanPath ? cleanPath : "/Del Carmen Poblacion Auto Assist";

    const candidates = [
      new URL(`${basePrefix}/php/backup_download.php`, window.location.origin),
      new URL("../../php/backup_download.php", window.location.href),
    ];

    const uniqueUrls = [];
    const seen = new Set();

    for (const u of candidates) {
      u.searchParams.set("file", fileName);
      const str = u.toString();
      if (!seen.has(str)) {
        seen.add(str);
        uniqueUrls.push(str);
      }
    }
    return uniqueUrls;
  }
  async function downloadBackupFile(fileName, btnEl) {
    const cleanName = String(fileName || "").trim();
    if (!cleanName) {
      alert("Hindi nakuha ang filename ng backup.");
      return;
    }

    const originalText = btnEl ? btnEl.textContent : "Download";
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.textContent = "Downloading...";
    }

    const urls = getDownloadCandidateUrls(cleanName);
    let lastErrorMessage = "Hindi na-download ang backup file.";

    try {
      for (const targetUrl of urls) {
        try {
          const response = await fetch(targetUrl, {
            method: "GET",
            credentials: "same-origin",
            cache: "no-store",
          });

          if (!response.ok) {
            const errText = await response.text().catch(() => "");
            lastErrorMessage = `HTTP ${response.status} (${targetUrl}): ${errText || "Not found"}`;
            continue;
          }

          const blob = await response.blob();
          const blobUrl = URL.createObjectURL(blob);

          const a = document.createElement("a");
          a.href = blobUrl;
          a.download = cleanName;
          a.rel = "noopener";
          document.body.appendChild(a);
          a.click();
          a.remove();

          window.setTimeout(() => URL.revokeObjectURL(blobUrl), 2000);
          return;
        } catch (err) {
          lastErrorMessage = err?.message || String(err);
        }
      }

      alert(`Download failed: ${lastErrorMessage}`);
    } finally {
      if (btnEl) {
        btnEl.disabled = false;
        btnEl.textContent = originalText;
      }
    }
  }

  function injectDownloadBeforeRestore() {
    const snapshotList = document.getElementById("backupSnapshotList");
    if (!snapshotList) return;

    snapshotList.querySelectorAll("li").forEach((li) => {
      if (li.querySelector(".backup-download-btn")) return;

      const restoreBtn = Array.from(li.querySelectorAll("button")).find(
        (btn) => /^\s*restore\s*$/i.test(btn.textContent || "")
      );
      if (!restoreBtn) return;

      const fileName = getBackupFileName(li, restoreBtn);

      const downloadBtn = document.createElement("button");
      downloadBtn.type = "button";
      downloadBtn.className = "backup-download-btn";
      downloadBtn.textContent = "Download";
      downloadBtn.title = fileName ? `Download ${fileName}` : "Download backup";

      downloadBtn.addEventListener("click", (e) => {
        e.preventDefault();
        e.stopPropagation();
        const latestName = getBackupFileName(li, restoreBtn) || fileName;
        downloadBackupFile(latestName, downloadBtn);
      });


      let wrapper = restoreBtn.parentElement;
      if (!wrapper || wrapper === li || !wrapper.classList.contains("backup-row-actions")) {
        wrapper = document.createElement("div");
        wrapper.className = "backup-row-actions";
        restoreBtn.parentNode.insertBefore(wrapper, restoreBtn);
        wrapper.appendChild(restoreBtn);
      }

      wrapper.style.cssText = "display:flex;align-items:center;gap:6px;flex:0 0 auto;flex-shrink:0;margin-left:auto;";
      wrapper.insertBefore(downloadBtn, restoreBtn);
    });
  }

  function init() {
    injectDownloadBeforeRestore();
    const observer = new MutationObserver(() => {
      injectDownloadBeforeRestore();
    });
    observer.observe(document.body, { childList: true, subtree: true });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();







