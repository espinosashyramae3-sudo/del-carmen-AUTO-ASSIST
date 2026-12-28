"use strict";

document.addEventListener("DOMContentLoaded", () => {
  const layout = document.getElementById("dashboardLayout");
  const sidebar = document.getElementById("sidebar");
  const openButton = document.getElementById("sidebarOpen");
  const closeButton = document.getElementById("sidebarClose");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("notificationSearch");
  const cards = Array.from(document.querySelectorAll(".notification-card"));
  const countButton = document.getElementById("newCount");
  const countLabel = document.getElementById("newCountLabel");
  const markReadButton = document.getElementById("markRead");
  const emptyState = document.getElementById("notificationEmpty");
  const status = document.getElementById("notificationStatus");
  const sidebarBadge = document.querySelector(".side-nav .notification-badge");
  let unreadOnly = false;
  let savingReadState = false;

  async function saveReadState(action, notificationId) {
    const formData = new URLSearchParams({
      csrf_token: document.getElementById("notificationList").dataset.csrfToken,
      action
    });
    if (notificationId) formData.set("notification_id", notificationId);
    const response = await fetch("../../php/notifications_action.php", {
      method: "POST",
      credentials: "same-origin",
      headers: { "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8" },
      body: formData
    });
    const result = await response.json();
    if (response.status === 401 && result.redirect) {
      window.location.assign(result.redirect);
    }
    if (!response.ok || !result.success) {
      throw new Error(result.message || "Notification read state could not be saved.");
    }
  }

  function setSidebarOpen(isOpen) {
    if (window.matchMedia("(max-width: 650px)").matches) {
      sidebar.classList.toggle("is-open", isOpen);
      openButton.setAttribute("aria-expanded", String(isOpen));
      menuToggle.setAttribute("aria-expanded", String(isOpen));
      return;
    }

    layout.classList.toggle("sidebar-collapsed", !isOpen);
    menuToggle.setAttribute("aria-expanded", String(isOpen));
  }

  openButton.addEventListener("click", () => setSidebarOpen(true));
  closeButton.addEventListener("click", () => setSidebarOpen(false));
  menuToggle.addEventListener("click", () => {
    const isOpen = window.matchMedia("(max-width: 650px)").matches
      ? !sidebar.classList.contains("is-open")
      : layout.classList.contains("sidebar-collapsed");
    setSidebarOpen(isOpen);
  });
  setSidebarOpen(!window.matchMedia("(max-width: 650px)").matches);

  function updateList() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    const unreadCount = cards.filter((card) => card.classList.contains("unread")).length;
    countLabel.textContent = `${unreadCount} New`;
    if (sidebarBadge) {
      sidebarBadge.textContent = String(unreadCount);
      sidebarBadge.hidden = unreadCount === 0;
    }
    countButton.setAttribute("aria-label", unreadOnly ? "Show all notifications" : "Show unread notifications");
    countButton.setAttribute("aria-pressed", String(unreadOnly));
    countButton.classList.toggle("is-filtering", unreadOnly);
    markReadButton.disabled = unreadCount === 0;
    markReadButton.textContent = unreadCount === 0 ? "All read" : "Mark all as read";

    let visibleCount = 0;
    cards.forEach((card) => {
      const matchesSearch = `${card.dataset.search || ""} ${card.textContent}`.toLocaleLowerCase().includes(query);
      const matchesUnreadFilter = !unreadOnly || card.classList.contains("unread");
      card.hidden = !matchesSearch || !matchesUnreadFilter;
      if (!card.hidden) visibleCount += 1;
    });
    emptyState.textContent = cards.length === 0 ? "No notifications yet." : "No notifications match your search.";
    emptyState.hidden = visibleCount > 0;
  }

  searchInput.addEventListener("input", updateList);
  countButton.addEventListener("click", () => {
    unreadOnly = !unreadOnly;
    updateList();
  });
  markReadButton.addEventListener("click", async () => {
    if (savingReadState) return;
    savingReadState = true;
    status.textContent = "";
    status.classList.remove("is-error");
    try {
      await saveReadState("mark_all_read");
    } catch (error) {
      status.textContent = error.message;
      status.classList.add("is-error");
      savingReadState = false;
      return;
    }
    cards.forEach((card) => {
      card.classList.remove("unread");
      card.classList.add("read");
    });
    savingReadState = false;
    status.textContent = "";
    updateList();
  });
  cards.forEach((card) => {
    card.addEventListener("click", async () => {
      if (!card.classList.contains("unread") || savingReadState) return;
      savingReadState = true;
      status.textContent = "";
      status.classList.remove("is-error");
      try {
        await saveReadState("mark_read", card.dataset.notificationId);
      } catch (error) {
        status.textContent = error.message;
        status.classList.add("is-error");
        savingReadState = false;
        return;
      }
      card.classList.remove("unread");
      card.classList.add("read");
      savingReadState = false;
      status.textContent = "";
      updateList();
    });
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && sidebar.classList.contains("is-open")) {
      setSidebarOpen(false);
    }
  });

  updateList();
});



/*nOTIFICATION BADGE*/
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

updateDashboardIconBadge();
setInterval(updateDashboardIconBadge, 3000);