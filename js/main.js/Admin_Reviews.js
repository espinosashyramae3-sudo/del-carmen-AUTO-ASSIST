document.addEventListener("DOMContentLoaded", function () {
  const search = document.getElementById("reviewSearch");
  const reviews = Array.from(document.querySelectorAll("#reviewList .appointment-card"));
  const emptyState = document.getElementById("reviewEmptyState");
  const badge = document.getElementById("adminAlertBadge");

  search.addEventListener("input", function () {
    const query = search.value.trim().toLocaleLowerCase();
    let visibleCount = 0;
    reviews.forEach(function (review) {
      const matches = (review.dataset.search + " " + review.textContent)
        .toLocaleLowerCase()
        .includes(query);
      review.hidden = !matches;
      if (matches) visibleCount += 1;
    });
    emptyState.hidden = reviews.length > 0 && visibleCount > 0;
    emptyState.textContent = query
      ? "No reviews match your search."
      : "No customer reviews have been submitted yet.";
  });

  async function updateNotificationBadge() {
    if (!badge) return;
    try {
      const response = await fetch(
        "../../php/admin_alert_status.php?session_context=admin&passive=1",
        { credentials: "same-origin", cache: "no-store" }
      );
      if (!response.ok) return;
      const result = await response.json();
      const count = Math.max(0, Number(result.count) || 0);
      badge.textContent = count > 99 ? "99+" : String(count);
      badge.hidden = count === 0;
      badge.style.display = count === 0 ? "none" : "inline-flex";
    } catch (error) {
      console.error("Unable to refresh admin notification badge:", error);
    }
  }

  updateNotificationBadge();
  window.setInterval(updateNotificationBadge, 5000);
});
