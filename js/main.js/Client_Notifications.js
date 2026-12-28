(() => {
  "use strict";

  const sidebar = document.getElementById("sidebar");
  const menuToggle = document.getElementById("menuToggle");
  const searchInput = document.getElementById("notificationSearch");
  const clearSearch = document.getElementById("clearSearch");
  const notificationList = document.getElementById("notificationList");
  const emptySearch = document.getElementById("emptySearch");
  const allReadMessage = document.getElementById("allReadMessage");
  const markAllRead = document.getElementById("markAllRead");
  const newCount = document.getElementById("newCount");
  const unreadCount = document.getElementById("unreadCount");
  const allCount = document.getElementById("allCount");
  const notificationStatus = document.getElementById("notificationStatus");
  const sidebarBadge = document.querySelector(".side-nav .notification-badge");
  const filters = [...document.querySelectorAll(".filter-button")];
  const cards = [...document.querySelectorAll(".notification-card")];

  if (
    !sidebar ||
    !menuToggle ||
    !searchInput ||
    !clearSearch ||
    !notificationList ||
    !emptySearch ||
    !allReadMessage ||
    !markAllRead ||
    !newCount ||
    !unreadCount ||
    !allCount ||
    !notificationStatus
  ) {
    throw new Error("Customer notifications page is missing required controls.");
  }

  let activeFilter = "all";
  let savingReadState = false;

  async function saveReadState(action, notificationId) {
    const formData = new URLSearchParams({
      csrf_token: notificationList.dataset.csrfToken,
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

  function updateNotifications() {
    const query = searchInput.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    const unreadTotal = cards.filter((card) => card.classList.contains("unread")).length;

    cards.forEach((card) => {
      const matchesSearch = !query ||
        `${card.dataset.search || ""} ${card.textContent}`.toLocaleLowerCase().includes(query);
      const matchesFilter = activeFilter !== "unread" || card.classList.contains("unread");
      const visible = matchesSearch && matchesFilter;
      card.hidden = !visible;
      if (visible) visibleCount += 1;
    });

    newCount.textContent = `${unreadTotal} New`;
    newCount.setAttribute("aria-label", `${unreadTotal} unread notifications`);
    unreadCount.textContent = String(unreadTotal);
    allCount.textContent = String(cards.length);
    if (sidebarBadge) {
      sidebarBadge.textContent = String(unreadTotal);
      sidebarBadge.hidden = unreadTotal === 0;
    }
    markAllRead.disabled = unreadTotal === 0;
    markAllRead.textContent = unreadTotal === 0 ? "All notifications read" : "Mark all as read";

    filters.forEach((filter) => {
      const isActive = filter.dataset.filter === activeFilter;
      filter.classList.toggle("is-active", isActive);
      filter.setAttribute("aria-pressed", String(isActive));
    });

    emptySearch.hidden = visibleCount > 0;
    emptySearch.textContent = cards.length === 0
      ? "No notifications yet."
      : query
      ? "No notifications match your search and selected filter."
      : activeFilter === "unread"
        ? "There are no unread notifications."
        : "There are no notifications yet.";
    allReadMessage.hidden = cards.length === 0 || unreadTotal > 0 || activeFilter === "unread" || query.length > 0;
  }

  filters.forEach((filter) => {
    filter.addEventListener("click", () => {
      activeFilter = filter.dataset.filter;
      updateNotifications();
    });
  });

  cards.forEach((card) => {
    const markReadButton = card.querySelector(".notification-content");
    if (!markReadButton) {
      throw new Error(`Notification ${card.dataset.id || "(unknown)"} is missing its read action.`);
    }

    markReadButton.addEventListener("click", async () => {
      if (!card.classList.contains("unread") || savingReadState) return;
      savingReadState = true;
      notificationStatus.textContent = "";
      try {
        await saveReadState("mark_read", card.dataset.id);
      } catch (error) {
        notificationStatus.textContent = error.message;
        savingReadState = false;
        return;
      }
      card.classList.remove("unread");
      markReadButton.setAttribute("aria-label", "Notification marked as read");
      notificationStatus.textContent = "";
      savingReadState = false;
      updateNotifications();
    });
  });

  markAllRead.addEventListener("click", async () => {
    if (savingReadState) return;
    savingReadState = true;
    notificationStatus.textContent = "";
    try {
      await saveReadState("mark_all_read");
    } catch (error) {
      notificationStatus.textContent = error.message;
      savingReadState = false;
      return;
    }
    cards.forEach((card) => {
      card.classList.remove("unread");
      card.querySelector(".notification-content").setAttribute(
        "aria-label",
        "Notification marked as read"
      );
    });
    savingReadState = false;
    notificationStatus.textContent = "";
    updateNotifications();
  });

  searchInput.addEventListener("input", () => {
    clearSearch.hidden = searchInput.value.length === 0;
    updateNotifications();
  });

  clearSearch.addEventListener("click", () => {
    searchInput.value = "";
    clearSearch.hidden = true;
    updateNotifications();
    searchInput.focus();
  });

  updateNotifications();
})();
