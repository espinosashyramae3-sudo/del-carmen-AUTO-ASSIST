
<?php
require_once __DIR__ . "/../../php/auth_helpers.php";
require_once __DIR__ . "/../../php/database.php";

require_user_role("admin", "Admin_Sign-In.php");

if (empty($_SESSION["delete_csrf_token"])) {
    $_SESSION["delete_csrf_token"] = bin2hex(random_bytes(32));
}

$sql = "
    SELECT
        r.request_id,
        r.vehicle_type,
        r.vehicle_brand,
        r.vehicle_model,
        r.request_status,
        r.service_location,
        r.deleted_at,
        u.full_name,
        COALESCE(
            requested_services.services,
            r.problem_description
        ) AS services
    FROM service_requests r
    INNER JOIN users u
        ON u.user_id = r.customer_id
    LEFT JOIN (
        SELECT
            rs.request_id,
            GROUP_CONCAT(
                DISTINCT s.service_name
                ORDER BY s.service_name
                SEPARATOR ', '
            ) AS services
        FROM request_services rs
        INNER JOIN services s
            ON s.service_id = rs.service_id
        GROUP BY rs.request_id
    ) requested_services
        ON requested_services.request_id = r.request_id
    WHERE r.deleted_at IS NOT NULL
    ORDER BY r.deleted_at DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    error_log("Recently Deleted query error: " . mysqli_error($conn));
    http_response_code(500);
    exit("Recently Deleted records are temporarily unavailable.");
}

$deletedRequests = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="delete-csrf-token"
          content="<?= escape_html($_SESSION["delete_csrf_token"]) ?>">

    <title>Recently Deleted | Del Carmen Poblacion Auto Assist</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="../../css/style.css/Admin_Dashboard.css">

    <style>
        .deleted-content {
            padding: 28px;
        }

        .deleted-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .deleted-heading h1 {
            margin: 0;
            color: #172b2b;
        }

        .deleted-heading p {
            color: #687474;
            margin: 7px 0 0;
        }

        .deleted-table-wrap {
            overflow-x: auto;
            background: #fff;
            border-radius: 12px;
            padding: 15px;
        }

        .deleted-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .deleted-table th,
        .deleted-table td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e7eeee;
            font-size: 13px;
        }

        .deleted-table th {
            background: #eef5f5;
            color: #244747;
        }

        .restore-button {
            width: 38px;
            height: 38px;
            border: 0;
            border-radius: 8px;
            background: #168486;
            color: #fff;
            font-size: 22px;
            cursor: pointer;
        }

        .restore-button:hover {
            background: #0d696b;
        }

        .deleted-empty {
            padding: 35px;
            text-align: center;
            color: #687474;
        }

        .deleted-status {
            margin: 12px 0;
            color: #168486;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="dashboard-layout">

    <aside class="sidebar" id="sidebar" aria-label="Admin sidebar">
        <div class="sidebar-heading">
            <a class="sidebar-brand" href="Admin_Home.php">
                <img
                    src="../../assets/images/logo.img/Del%20Carmen%20Poblacion%20Auto%20Auto%20Assist%20Logo.png"
                    alt=""
                    class="brand-logo"
                >
                <span class="brand-copy">
                    <strong>Del Carmen</strong>
                    <small>Poblacion Auto Assist</small>
                </span>
            </a>

            <button class="sidebar-close" id="sidebarClose" type="button"
                    aria-label="Close sidebar">×</button>
        </div>

        <nav class="side-nav" aria-label="Admin pages">
            <a class="side-link" href="Admin_Dashboard.php">Dashboard</a>
            <a class="side-link current" href="Admin_Recently_Deleted.php"
               aria-current="page">Recently Deleted</a>
            <a class="side-link" href="Admin_Customer%20Requests.php">Customer Requests</a>
            <a class="side-link" href="Admin_Service_Locator_Map.php">Service Locator Map</a>
            <a class="side-link" href="Admin_Schedule.php">Schedule</a>
            <a class="side-link" href="Admin_Payments.php">Payment Management</a>
            <a class="side-link" href="Admin_Reports.php">Reports</a>
            <a class="side-link" href="Admin_Notifications.php">Notifications</a>
            <a class="side-link" href="Admin_Settings.php">Settings</a>
        </nav>

        <div class="account">
            <div class="avatar" aria-hidden="true">
                <svg viewBox="0 0 48 48">
                    <circle cx="24" cy="17" r="9"></circle>
                    <path d="M7 43c1-10 7-15 17-15s16 5 17 15"></path>
                </svg>
            </div>

            <a class="account-copy" href="Admin_Profile.php">
                <strong><?= escape_html($_SESSION["full_name"] ?? "Administrator") ?></strong>
                <small>Shop Administrator</small>
            </a>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <button class="topbar-menu active-menu" id="sidebarOpen"
                    type="button" aria-label="Open sidebar"
                    aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>

            <div class="topbar-actions">
                <a class="topbar-icon" href="Admin_Home.php"
                   aria-label="Home" title="Home">⌂</a>

                <button class="topbar-icon active-menu" id="menuToggle"
                        type="button" aria-label="Toggle sidebar"
                        aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M3 6h18M3 12h18M3 18h18"></path>
                    </svg>
                </button>

                <a class="topbar-icon" href="Admin_About.php"
                   aria-label="Information" title="Information">ⓘ</a>
            </div>
        </header>

        <section class="deleted-content">
            <div class="deleted-heading">
                <div>
                    <h1>Recently Deleted</h1>
                    <p>Deleted service requests can be restored from this page.</p>
                </div>
            </div>

            <p class="deleted-status" id="deletedStatus" role="status"></p>

            <div class="deleted-table-wrap">
                <?php if (count($deletedRequests) > 0): ?>
                    <table class="deleted-table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Customer</th>
                                <th>Vehicle</th>
                                <th>Service</th>
                                <th>Original Status</th>
                                <th>Date Deleted</th>
                                <th>Undo / Restore</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($deletedRequests as $request): ?>
                                <tr data-request-id="<?= (int) $request["request_id"] ?>">
                                    <td>#<?= (int) $request["request_id"] ?></td>

                                    <td><?= escape_html($request["full_name"]) ?></td>

                                    <td>
                                        <?= escape_html(trim(
                                            ($request["vehicle_type"] ?? "") . " " .
                                            ($request["vehicle_brand"] ?? "") . " " .
                                            ($request["vehicle_model"] ?? "")
                                        )) ?>
                                    </td>

                                    <td><?= escape_html($request["services"] ?? "—") ?></td>

                                    <td><?= escape_html(ucfirst($request["request_status"])) ?></td>

                                    <td>
                                        <?= escape_html(date(
                                            "M j, Y g:i A",
                                            strtotime($request["deleted_at"])
                                        )) ?>
                                    </td>

                                    <td>
                                        <button
                                            type="button"
                                            class="restore-button"
                                            data-restore-request
                                            aria-label="Restore request #<?= (int) $request["request_id"] ?>"
                                            title="Undo / Restore">
                                            ↶
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="deleted-empty">
                        <h2>No Deleted Requests</h2>
                        <p>Service requests that you delete will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>

<script>
"use strict";

document.addEventListener("DOMContentLoaded", () => {
    const csrfToken =
        document.querySelector('meta[name="delete-csrf-token"]')?.content || "";

    const statusMessage = document.getElementById("deletedStatus");

    document.querySelectorAll("[data-restore-request]").forEach((button) => {
        button.addEventListener("click", async () => {
            const row = button.closest("tr");
            const requestId = row?.dataset.requestId;

            if (!requestId) {
                alert("Request ID not found.");
                return;
            }

            if (!confirm("Are you sure you want to restore request #" + requestId + "?")) {
                return;
            }

            if (!csrfToken) {
                alert("Security token is missing. Refresh the page.");
                return;
            }

            button.disabled = true;

            try {const response = await fetch("../../php/admin_recently_deleted.php", {
                    method: "POST",
                    credentials: "same-origin",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                        "X-CSRF-Token": csrfToken
                    },
                    body: new URLSearchParams({
                        action: "restore",
                        request_id: requestId,
                        csrf_token: csrfToken
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || "Unable to restore this request.");
                }

                row.remove();

                statusMessage.textContent = result.message;

                const remainingRows =
                    document.querySelectorAll(".deleted-table tbody tr");

                if (remainingRows.length === 0) {
                    document.querySelector(".deleted-table-wrap").innerHTML =
                        '<div class="deleted-empty"><h2>No Deleted Requests</h2><p>Service requests that you delete will appear here.</p></div>';
                }

            } catch (error) {
                console.error("Restore request error:", error);
                alert(error.message || "Unable to restore this request.");
                button.disabled = false;
            }
        });
    });

    const layout = document.querySelector(".dashboard-layout");
    const sidebar = document.getElementById("sidebar");
    const openButton = document.getElementById("sidebarOpen");
    const closeButton = document.getElementById("sidebarClose");
    const menuToggle = document.getElementById("menuToggle");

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
});
</script>

</body>
</html>
