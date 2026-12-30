
/* =========================================
   STUDENT MANAGEMENT SYSTEM
   ARSI UNIVERSITY
   Main JavaScript File
========================================= */

// 1. CONFIRM IMPORTANT ACTIONS

document.addEventListener("click", function (event) {
    const element = event.target.closest("[data-confirm]");

    if (!element) {
        return;
    }

    const message =
        element.getAttribute("data-confirm") ||
        "Are you sure you want to continue?";

    const confirmed = window.confirm(message);

    if (!confirmed) {
        event.preventDefault();
        event.stopPropagation();
    }
});

// 2. CONFIRM FORM SUBMISSIONS

document.addEventListener("submit", function (event) {
    const form = event.target;

    if (!form.hasAttribute("data-confirm")) {
        return;
    }

    const message =
        form.getAttribute("data-confirm") ||
        "Are you sure you want to submit this form?";

    if (!window.confirm(message)) {
        event.preventDefault();
    }
});

// Keep admin availability current and show it on the teacher contact page.

(function () {
    if (
        document.body.classList.contains("app-role-admin") ||
        document.body.classList.contains("app-role-teacher")
    ) {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');

        if (csrfMeta) {
            const sendHeartbeat = function () {
                if (document.visibilityState === "hidden") {
                    return;
                }

                fetch("adminPresence.php", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded"
                    },
                    body: new URLSearchParams({ csrf: csrfMeta.content }),
                    credentials: "same-origin",
                    cache: "no-store"
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error("Presence heartbeat returned HTTP " + response.status);
                        }

                        return response.json();
                    })
                    .then(function (result) {
                        if (result.ok !== true) {
                            throw new Error("Presence heartbeat was not accepted.");
                        }
                    })
                    .catch(function (error) {
                        console.error("Unable to update admin availability.", error);
                    });
            };

            sendHeartbeat();
            window.setInterval(sendHeartbeat, 20000);
            document.addEventListener("visibilitychange", function () {
                if (document.visibilityState === "visible") {
                    sendHeartbeat();
                }
            });
        }
    }

    const presence = document.querySelector("[data-admin-presence]");

    if (!presence) {
        return;
    }

    const label = presence.querySelector("[data-presence-label]");
    const targetId = presence.dataset.presenceId;
    const targetRole = presence.dataset.presenceRole;

    const updatePresence = function () {
        fetch(
            "adminPresence.php?id=" + encodeURIComponent(targetId) +
            "&role=" + encodeURIComponent(targetRole),
            {
            headers: { "Accept": "application/json" },
            credentials: "same-origin",
            cache: "no-store"
            }
        )
            .then(function (response) {
                if (!response.ok) {
                    throw new Error("Presence check returned HTTP " + response.status);
                }

                return response.json();
            })
            .then(function (result) {
                if (typeof result.online !== "boolean") {
                    throw new Error("Presence response was invalid.");
                }

                presence.dataset.status = result.online ? "online" : "offline";
                label.textContent = result.online ? "Online now" : "Offline";
            })
            .catch(function (error) {
                presence.dataset.status = "unknown";
                label.textContent = "Status unavailable";
                console.error("Unable to check admin availability.", error);
            });
    };

    updatePresence();
    window.setInterval(updatePresence, 20000);
})();

// Toggle password visibility on registration forms.

document.addEventListener("change", function (event) {
    const toggle = event.target.closest("[data-password-visibility-toggle]");

    if (!toggle) {
        return;
    }

    const form = toggle.closest("form");

    if (!form) {
        return;
    }

    const inputType = toggle.checked ? "text" : "password";

    form.querySelectorAll("[data-password-visibility]").forEach(function (input) {
        input.type = inputType;
    });
});

// 5. FILTER VISIBLE TABLE ROWS WITHOUT A PAGE RELOAD

document.addEventListener("input", function (event) {
    const input = event.target.closest("[data-table-filter]");

    if (!input) {
        return;
    }

    const table = document.getElementById(input.dataset.tableFilter);
    const body = table && table.tBodies[0];

    if (!body) {
        return;
    }

    const rows = Array.from(
        body.querySelectorAll("tr:not([data-filter-message]):not([data-filter-empty])")
    );

    if (rows.length === 0) {
        return;
    }

    const query = input.value.trim().toLocaleLowerCase();
    let visibleRows = 0;

    rows.forEach(function (row) {
        const matches = row.textContent.toLocaleLowerCase().includes(query);
        row.hidden = !matches;

        if (matches) {
            visibleRows += 1;
        }
    });

    document.addEventListener("input", function (event) {
        const source = event.target.closest("[data-semester-source]");

        if (!source) {
            return;
        }

        document.querySelectorAll("[data-semester-target]").forEach(function (input) {
            input.value = source.value.trim();
        });
    });

    const emptyState = body.querySelector("[data-filter-empty]");
    if (emptyState) {
        emptyState.hidden = query !== "" && visibleRows > 0;
    }

    let filterMessage = body.querySelector("[data-filter-message]");

    if (query !== "" && visibleRows === 0) {
        if (!filterMessage) {
            filterMessage = document.createElement("tr");
            filterMessage.dataset.filterMessage = "";

            const cell = document.createElement("td");
            cell.colSpan = Math.max(1, table.querySelectorAll("thead th").length);
            cell.className = "table-filter-empty";
            cell.textContent = "No matching records.";
            filterMessage.appendChild(cell);
            body.appendChild(filterMessage);
        }

        filterMessage.hidden = false;
    } else if (filterMessage) {
        filterMessage.hidden = true;
    }
});

// 3. AUTOMATICALLY DISMISS ALERT MESSAGES

document.addEventListener("DOMContentLoaded", function () {
    const alerts = document.querySelectorAll(".alert");

    alerts.forEach(function (alert) {
        // Keep alerts visible for 5 seconds.
        setTimeout(function () {
            if (alert.classList.contains("show")) {
                alert.classList.remove("show");
                alert.classList.add("fade");
                
                setTimeout(function () {
                    alert.remove();
                }, 500);
            }
        }, 5000);
    });
});

// 4. PREVENT ACCIDENTAL MULTIPLE FORM SUBMISSIONS

document.addEventListener("submit", function (event) {
    const form = event.target;

    if (!form.checkValidity()) {
        return;
    }

    const submitButton = form.querySelector(
        'button[type="submit"], input[type="submit"]'
    );

    if (submitButton) {
        // Avoid disabling a button before the form is submitted.
        setTimeout(function () {
            submitButton.disabled = true;
            submitButton.textContent = "Processing...";
        }, 0);
    }
});
