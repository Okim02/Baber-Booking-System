$(function () {
    "use strict";

    const AUTO_REFRESH_MS = 30000;
    const DEBOUNCE_MS = 400;
    const THEME_STORAGE_KEY = "dashboard_theme_mode";
    const state = {
        role: "clients",
        page: 1,
        limit: 10,
        totalPages: 1,
        totalRecords: 0,
        search: "",
        status: "",
        module: "appointments",
        reportRows: [],
        reportSummary: null,
        reportPage: 1,
        reportLimit: 10,
        reportTotalPages: 1,
        currentUserId: 0,
        currentUserName: "",
        chatContacts: [],
        selectedChatUserId: 0,
        chatPollHandle: null,
        chatNotifyHandle: null,
        chatWidgetOpen: false,
        chatUnreadTotal: 0,
        statusChart: null,
        serviceChart: null,
        dailyChart: null,
        autoRefreshHandle: null,
        shouldDownloadAfterPrint: false
    };
    let searchTimer = null;
    let reportSearchTimer = null;

    function applyTheme(themeName) {
        const isDark = themeName === "dark";
        $("body").toggleClass("theme-dark", isDark);
        const toggleLabel = isDark ? "light mode" : "dark mode";
        const toggleIcon = isDark ? "\u2600" : "\u263D";
        $("#themeToggleBtn")
            .attr("aria-label", "Switch to " + toggleLabel)
            .attr("title", "Switch to " + toggleLabel);
        $("#themeToggleIcon").text(toggleIcon);
    }

    function loadSavedTheme() {
        try {
            const savedTheme = localStorage.getItem(THEME_STORAGE_KEY);
            if (savedTheme === "dark" || savedTheme === "light") {
                return savedTheme;
            }
        } catch (error) {
            // Ignore storage access errors and use light as fallback.
        }
        return "light";
    }

    function initTheme() {
        applyTheme(loadSavedTheme());
    }

    function setSidebarActive(module) {
        $(".module-link").removeClass("active");
        $('.module-link[data-module="' + module + '"]').addClass("active");
    }

    function showModulePanel(module) {
        $(".module-panel").hide();
        if (module === "appointments") {
            $("#appointmentsModule").show();
        } else if (module === "services") {
            $("#servicesModule").show();
        } else if (module === "users") {
            $("#usersModule").show();
        } else if (module === "reports") {
            $("#reportsModule").show();
        }
    }

    function switchModule(module) {
        state.module = module;
        setSidebarActive(module);
        if (module === "book") {
            resetCreateForm();
            $("#createModal").addClass("show");
            return;
        }

        showModulePanel(module);

        if (module === "appointments") {
            state.page = 1;
            loadAppointments();
            return;
        }
        if (module === "services") {
            loadAdminServices();
            return;
        }
        if (module === "users") {
            loadAdminUsers();
            return;
        }
        if (module === "reports") {
            loadReports();
        }
    }

    function debounceLoad() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            state.page = 1;
            loadAppointments();
        }, DEBOUNCE_MS);
    }

    function renderStats() {
        $("#recordMeta").text(
            "Total Records: " + state.totalRecords + " | Page " + state.page + " of " + state.totalPages
        );
    }

    function tableHeader() {
        const base = [
            "<th>Date</th>",
            "<th>Time</th>",
            "<th>Duration</th>",
            "<th>Service</th>",
            "<th>Status</th>"
        ];
        if (state.role === "admin") {
            base.splice(3, 0, "<th>Client</th>", "<th>Email</th>");
        }
        base.push("<th>Actions</th>");
        return "<tr>" + base.join("") + "</tr>";
    }

    function statusPillHtml(statusText) {
        const status = String(statusText || "").toLowerCase();
        let statusClass = "";
        if (status === "pending") {
            statusClass = " status-pending";
        } else if (status === "done") {
            statusClass = " status-done";
        } else if (status === "cancelled") {
            statusClass = " status-cancelled";
        }
        return '<span class="status-pill' + statusClass + '">' + escapeHtml(statusText) + "</span>";
    }

    function renderRows(appointments) {
        if (!appointments.length) {
            $("#appointmentsBody").html(
                '<tr><td colspan="10" class="empty-state">No appointments found for this page/filter.</td></tr>'
            );
            return;
        }

        const rows = appointments.map(function (item) {
            const canManage = ["Pending", "Done"].indexOf(item.status) >= 0 || state.role === "admin";
            const fields = [
                "<td>" + item.appointment_date + "</td>",
                "<td>" + item.appointment_time + "</td>",
                "<td>" + item.duration_minutes + " mins</td>",
                "<td>" + item.service_name + "</td>",
                "<td>" + statusPillHtml(item.status) + "</td>"
            ];

            if (state.role === "admin") {
                fields.splice(3, 0, "<td>" + item.client_name + "</td>", "<td>" + item.client_email + "</td>");
            }

            let actions = '<button type="button" class="btn-small btn-edit" data-id="' + item.appointment_id + '">Edit</button>';
            actions += '<button type="button" class="btn-small btn-delete" data-id="' + item.appointment_id + '"' +
                (canManage ? "" : " disabled") + ">Delete</button>";

            if (state.role === "admin") {
                if (item.status === "Pending") {
                    actions += '<button type="button" class="btn-small btn-approve btn-status" data-id="' + item.appointment_id + '" data-status="Done">Mark Done</button>';
                    actions += '<button type="button" class="btn-small btn-cancel btn-status" data-id="' + item.appointment_id + '" data-status="Cancelled">Cancel</button>';
                }
            }

            fields.push('<td><div class="action-buttons">' + actions + "</div></td>");
            return '<tr id="row_' + item.appointment_id + '">' + fields.join("") + "</tr>";
        });

        $("#appointmentsBody").html(rows.join(""));
    }

    function loadAppointments() {
        App.ajaxJson({
            url: "Backend/get_appointments.php",
            method: "GET",
            data: {
                page: state.page,
                limit: state.limit,
                search: state.search,
                status: state.status
            },
            requestKey: "appointments_list",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }

                const payload = response.data || {};
                const appointments = payload.appointments || [];
                const meta = payload.meta || {};
                state.page = Number(meta.current_page || 1);
                state.totalPages = Number(meta.total_pages || 1);
                state.totalRecords = Number(meta.total_records || 0);

                $("#appointmentsHead").html(tableHeader());
                renderRows(appointments);
                renderStats();
            }
        });
    }

    function loadAdminServices() {
        App.ajaxJson({
            url: "Backend/admin_services.php",
            method: "GET",
            requestKey: "admin_services_list",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }
                const services = (response.data && response.data.services) || [];
                if (!services.length) {
                    $("#servicesBody").html('<tr><td colspan="4" class="empty-state">No services found.</td></tr>');
                    return;
                }

                const rows = services.map(function (item) {
                    return "<tr>" +
                        "<td>" + item.service_name + "</td>" +
                        "<td>PHP " + item.price + "</td>" +
                        "<td>" + item.duration_minutes + " mins</td>" +
                        "<td>" +
                            '<div class="action-buttons">' +
                                '<button type="button" class="btn-small btn-edit-service" data-id="' + item.service_id + '" data-name="' + item.service_name + '" data-price="' + item.price + '" data-duration="' + item.duration_minutes + '">Edit</button>' +
                                '<button type="button" class="btn-small btn-delete-service" data-id="' + item.service_id + '">Delete</button>' +
                            "</div>" +
                        "</td>" +
                    "</tr>";
                });

                $("#servicesBody").html(rows.join(""));
            }
        });
    }

    function resetServiceForm() {
        $("#serviceForm")[0].reset();
        $("#service_id_hidden").val("");
    }

    function loadAdminUsers() {
        App.ajaxJson({
            url: "Backend/admin_users.php",
            method: "GET",
            requestKey: "admin_users_list",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }

                const users = (response.data && response.data.users) || [];
                if (!users.length) {
                    $("#usersBody").html('<tr><td colspan="5" class="empty-state">No users found.</td></tr>');
                    return;
                }

                const rows = users.map(function (item) {
                    const isAdmin = String(item.role) === "admin";
                    return "<tr>" +
                        "<td>" + item.name + "</td>" +
                        "<td>" + item.email + "</td>" +
                        "<td>" +
                            '<select class="user-role-select" data-id="' + item.user_id + '">' +
                                '<option value="clients"' + (isAdmin ? "" : " selected") + '>clients</option>' +
                                '<option value="admin"' + (isAdmin ? " selected" : "") + '>admin</option>' +
                            "</select>" +
                        "</td>" +
                        "<td>" + item.created_at + "</td>" +
                        "<td><div class=\"action-buttons\">" +
                            "<button type=\"button\" class=\"btn-small btn-edit-user-name\" data-id=\"" + item.user_id + "\" data-name=\"" + escapeHtml(item.name) + "\">Edit Name</button>" +
                            "<button type=\"button\" class=\"btn-small btn-save-role\" data-id=\"" + item.user_id + "\">Save Role</button>" +
                        "</div></td>" +
                    "</tr>";
                });

                $("#usersBody").html(rows.join(""));
            }
        });
    }

    function loadReports() {
        App.ajaxJson({
            url: "Backend/get_appointments_report.php",
            method: "GET",
            data: {
                search: $("#reportSearchInput").val().trim(),
                status: $("#reportStatusFilter").val()
            },
            requestKey: "admin_reports",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }

                const summary = (response.data && response.data.summary) || {};
                const rows = (response.data && response.data.rows) || [];
                state.reportRows = rows;
                state.reportSummary = summary;
                state.reportPage = 1;

                $("#reportSummaryText").text(buildReportSummaryText(summary));
                renderReportsPrintSheet(summary, rows);
                renderReportCharts(summary, rows);
                renderReportsTablePage();
            }
        });
    }

    function renderReportsTablePage() {
        const rows = state.reportRows || [];
        const totalRecords = rows.length;
        state.reportTotalPages = Math.max(1, Math.ceil(totalRecords / state.reportLimit));
        if (state.reportPage > state.reportTotalPages) {
            state.reportPage = state.reportTotalPages;
        }
        if (state.reportPage < 1) {
            state.reportPage = 1;
        }

        const startIndex = (state.reportPage - 1) * state.reportLimit;
        const pageRows = rows.slice(startIndex, startIndex + state.reportLimit);

        if (!rows.length) {
            $("#reportsBody").html('<tr><td colspan="8" class="empty-state">No report data for selected filters.</td></tr>');
        } else {
            const htmlRows = pageRows.map(function (item) {
                return "<tr>" +
                    "<td>" + escapeHtml(item.appointment_date) + "</td>" +
                    "<td>" + escapeHtml(item.appointment_time) + "</td>" +
                    "<td>" + escapeHtml(item.duration_minutes) + " mins</td>" +
                    "<td>" + escapeHtml(item.client_name) + "</td>" +
                    "<td>" + escapeHtml(item.client_email) + "</td>" +
                    "<td>" + escapeHtml(item.service_name) + "</td>" +
                    "<td>PHP " + escapeHtml(item.price) + "</td>" +
                    "<td>" + statusPillHtml(item.status) + "</td>" +
                "</tr>";
            });
            $("#reportsBody").html(htmlRows.join(""));
        }

        $("#reportRecordMeta").text(
            "Showing " + pageRows.length + " of " + totalRecords + " records | Page " +
            state.reportPage + " of " + state.reportTotalPages
        );
        $("#reportPrevPageBtn").prop("disabled", state.reportPage <= 1);
        $("#reportNextPageBtn").prop("disabled", state.reportPage >= state.reportTotalPages);
    }

    function escapeHtml(value) {
        return String(value || "")
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    }

    function buildReportSummaryText(summary) {
        return "Total: " + (summary.total_records || 0) +
            " | Revenue: PHP " + (summary.total_revenue || 0) +
            " | Pending: " + (summary.pending_total || 0) +
            " | Done: " + (summary.done_total || 0) +
            " | Cancelled: " + (summary.cancelled_total || 0);
    }

    function renderReportsPrintSheet(summary, rows) {
        const timestamp = new Date().toLocaleString();
        $("#reportsPrintGeneratedAt").text("Generated: " + timestamp);
        $("#reportsPrintSummary").text("Summary: " + buildReportSummaryText(summary || {}));

        if (!rows.length) {
            $("#reportsPrintBody").html('<tr><td colspan="8">No report data for selected filters.</td></tr>');
            return;
        }

        const htmlRows = rows.map(function (item) {
            return "<tr>" +
                "<td>" + escapeHtml(item.appointment_date) + "</td>" +
                "<td>" + escapeHtml(item.appointment_time) + "</td>" +
                "<td>" + escapeHtml(item.duration_minutes) + " mins</td>" +
                "<td>" + escapeHtml(item.client_name) + "</td>" +
                "<td>" + escapeHtml(item.client_email) + "</td>" +
                "<td>" + escapeHtml(item.service_name) + "</td>" +
                "<td>PHP " + escapeHtml(item.price) + "</td>" +
                "<td>" + statusPillHtml(item.status) + "</td>" +
            "</tr>";
        });
        $("#reportsPrintBody").html(htmlRows.join(""));
    }

    function setReportSheetVisible(visible) {
        $("#reportsPrintSheet").toggleClass("show-sheet", !!visible);
    }

    function openPrintOptions() {
        $("#printOptionsModal").addClass("show");
    }

    function closePrintOptions() {
        $("#printOptionsModal").removeClass("show");
    }

    function downloadReportAsImage() {
        const target = document.getElementById("reportsPrintSheet");
        if (!target || typeof window.html2canvas === "undefined") {
            App.notify("error", "Unable to export image right now.");
            return;
        }

        setReportSheetVisible(true);
        window.html2canvas(target, {
            backgroundColor: "#ffffff",
            scale: 2
        }).then(function (canvas) {
            const link = document.createElement("a");
            link.href = canvas.toDataURL("image/png");
            link.download = "appointments_report.png";
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }).catch(function () {
            App.notify("error", "Image download failed.");
        }).finally(function () {
            setReportSheetVisible(false);
        });
    }

    function printReportView() {
        state.shouldDownloadAfterPrint = true;
        setReportSheetVisible(true);
        setTimeout(function () {
            window.print();
        }, 180);
    }

    function destroyReportCharts() {
        if (state.statusChart) {
            state.statusChart.destroy();
            state.statusChart = null;
        }
        if (state.serviceChart) {
            state.serviceChart.destroy();
            state.serviceChart = null;
        }
        if (state.dailyChart) {
            state.dailyChart.destroy();
            state.dailyChart = null;
        }
    }

    function renderReportCharts(summary, rows) {
        if (typeof window.Chart === "undefined") {
            return;
        }

        destroyReportCharts();

        const statusCanvas = document.getElementById("reportStatusChart");
        const serviceCanvas = document.getElementById("reportServiceChart");
        const dailyCanvas = document.getElementById("reportDailyChart");
        if (!statusCanvas || !serviceCanvas || !dailyCanvas) {
            return;
        }

        const pending = Number(summary.pending_total || 0);
        const done = Number(summary.done_total || 0);
        const cancelled = Number(summary.cancelled_total || 0);

        state.statusChart = new window.Chart(statusCanvas, {
            type: "doughnut",
            data: {
                labels: ["Pending", "Done", "Cancelled"],
                datasets: [{
                    data: [pending, done, cancelled],
                    backgroundColor: ["#f59e0b", "#16a34a", "#dc2626"],
                    borderWidth: 1
                }]
            },
            options: {
                plugins: {
                    legend: {
                        position: "bottom"
                    }
                }
            }
        });

        const serviceCount = {};
        const dailyCount = {};
        rows.forEach(function (row) {
            const serviceName = String(row.service_name || "Unknown Service");
            const dateKey = String(row.appointment_date || "Unknown Date");
            serviceCount[serviceName] = (serviceCount[serviceName] || 0) + 1;
            dailyCount[dateKey] = (dailyCount[dateKey] || 0) + 1;
        });

        const serviceEntries = Object.entries(serviceCount)
            .sort(function (a, b) { return b[1] - a[1]; })
            .slice(0, 10);
        const serviceLabels = serviceEntries.map(function (item) { return item[0]; });
        const serviceValues = serviceEntries.map(function (item) { return item[1]; });

        state.serviceChart = new window.Chart(serviceCanvas, {
            type: "bar",
            data: {
                labels: serviceLabels,
                datasets: [{
                    label: "Appointments",
                    data: serviceValues,
                    backgroundColor: "#1f5ea8"
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });

        const dailyEntries = Object.entries(dailyCount).sort(function (a, b) {
            return a[0].localeCompare(b[0]);
        });

        function formatShortDate(dateText) {
            const raw = String(dateText || "");
            const dateObj = new Date(raw);
            if (Number.isNaN(dateObj.getTime())) {
                return raw;
            }
            const months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];
            return months[dateObj.getMonth()] + " " + dateObj.getDate();
        }

        let chartLabels = dailyEntries.map(function (item) { return item[0]; });
        let chartValues = dailyEntries.map(function (item) { return item[1]; });
        let chartDatasetLabel = "Appointments per Day";
        let isMonthlyView = false;

        if (dailyEntries.length > 45) {
            const monthlyCount = {};
            dailyEntries.forEach(function (entry) {
                const dateKey = String(entry[0] || "");
                const monthKey = dateKey.slice(0, 7);
                monthlyCount[monthKey] = (monthlyCount[monthKey] || 0) + Number(entry[1] || 0);
            });
            const monthlyEntries = Object.entries(monthlyCount).sort(function (a, b) {
                return a[0].localeCompare(b[0]);
            });
            chartLabels = monthlyEntries.map(function (item) { return item[0]; });
            chartValues = monthlyEntries.map(function (item) { return item[1]; });
            chartDatasetLabel = "Appointments per Month";
            isMonthlyView = true;
        } else {
            chartLabels = chartLabels.map(function (item) { return formatShortDate(item); });
        }

        state.dailyChart = new window.Chart(dailyCanvas, {
            type: "line",
            data: {
                labels: chartLabels,
                datasets: [{
                    label: chartDatasetLabel,
                    data: chartValues,
                    borderColor: "#0f766e",
                    backgroundColor: "rgba(15, 118, 110, 0.15)",
                    borderWidth: 2,
                    tension: 0.25,
                    fill: true,
                    pointRadius: isMonthlyView ? 3 : 2
                }]
            },
            options: {
                plugins: {
                    legend: {
                        display: true,
                        position: "bottom"
                    }
                },
                scales: {
                    x: {
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 10,
                            maxRotation: 0,
                            minRotation: 0
                        },
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    function exportReportsCsv() {
        if (!state.reportRows.length) {
            App.notify("warning", "Generate a report first.");
            return;
        }

        const header = ["Date", "Time", "Duration", "Client", "Email", "Service", "Price", "Status"];
        const lines = [header.join(",")];
        state.reportRows.forEach(function (row) {
            const values = [
                row.appointment_date,
                row.appointment_time,
                row.duration_minutes,
                row.client_name,
                row.client_email,
                row.service_name,
                row.price,
                row.status
            ].map(function (value) {
                return '"' + String(value || "").replace(/"/g, '""') + '"';
            });
            lines.push(values.join(","));
        });

        const csvContent = lines.join("\n");
        const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.setAttribute("href", url);
        link.setAttribute("download", "appointments_report.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    function printReports() {
        if (!state.reportRows.length) {
            App.notify("warning", "Generate a report first.");
            return;
        }
        openPrintOptions();
    }

    function loadSession() {
        App.ajaxJson({
            url: "Backend/session_user.php",
            method: "GET",
            requestKey: "dashboard_session",
            success: function (response) {
                if (response.status !== "success") {
                    window.location.href = "login.php";
                    return;
                }

                const user = response.data.user || {};
                state.role = String(user.role || "clients").toLowerCase();
                state.currentUserId = Number(user.user_id || 0);
                state.currentUserName = String(user.name || "User");
                $("#authStatus").text("Welcome, " + (user.name || "User") + " (" + state.role + ")");

                if (state.role === "admin") {
                    $(".client-only").hide();
                    $(".admin-only").show();
                    $("#openCreateBtn").hide();
                    $("#appointmentsTitle").text("Admin Appointment Manager");
                    switchModule("appointments");
                } else {
                    $(".admin-only").hide();
                    $(".client-only").show();
                    $("#openCreateBtn").hide();
                    $("#appointmentsTitle").text("My Appointments");
                    switchModule("appointments");
                }

                if (state.autoRefreshHandle) {
                    clearInterval(state.autoRefreshHandle);
                }
                state.autoRefreshHandle = setInterval(function () {
                    if (state.module === "appointments") {
                        loadAppointments();
                    }
                }, AUTO_REFRESH_MS);

                startChatNotifyPolling();
            }
        });
    }

    function fillEditForm(appointment) {
        $("#edit_appointment_id").val(appointment.appointment_id);
        $("#edit_service_id").val(appointment.service_id);
        $("#edit_appointment_date").val(appointment.appointment_date);
        $("#edit_appointment_time").val(appointment.appointment_time);
        $("#edit_duration_minutes").val(appointment.duration_minutes);
        $("#edit_status").val(appointment.status);
        $("#edit_status_wrap").toggle(state.role === "admin");
    }

    function resetCreateForm() {
        const today = new Date().toISOString().split("T")[0];
        $("#createForm")[0].reset();
        $("#create_appointment_date").attr("min", today);
    }

    function openEditModal(appointmentId) {
        App.ajaxJson({
            url: "Backend/get_appointment_details.php",
            method: "GET",
            data: { appointment_id: appointmentId },
            requestKey: "appointment_details_" + appointmentId,
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }
                fillEditForm(response.data.appointment || {});
                $("#editModal").addClass("show");
            }
        });
    }

    function loadServicesForForms() {
        App.ajaxJson({
            url: "Backend/get_service.php",
            method: "GET",
            requestKey: "dashboard_services",
            success: function (response) {
                if (response.status !== "success") {
                    return;
                }
                const services = (response.data && response.data.services) || [];
                const options = ['<option value="">Select service</option>'];
                $.each(services, function (_, item) {
                    options.push(
                        '<option value="' + item.service_id + '">' + item.service_name + " - PHP " + item.price + "</option>"
                    );
                });
                $("#edit_service_id").html(options.join(""));
                $("#create_service_id").html(options.join(""));
            }
        });
    }

    function formatChatTimestamp(value) {
        if (!value) {
            return "";
        }
        const dateObj = new Date(value.replace(" ", "T"));
        if (Number.isNaN(dateObj.getTime())) {
            return value;
        }
        return dateObj.toLocaleString([], {
            month: "short",
            day: "numeric",
            hour: "numeric",
            minute: "2-digit"
        });
    }

    function updateChatComposerState() {
        const hasTarget = Number(state.selectedChatUserId || 0) > 0;
        $("#chatMessageInput").prop("disabled", !hasTarget);
        $("#chatSendBtn").prop("disabled", !hasTarget);
    }

    function updateChatWidgetUnreadBadge(totalUnread) {
        const total = Number(totalUnread || 0);
        state.chatUnreadTotal = total;
        if (total <= 0) {
            $("#chatWidgetUnreadBadge").hide().text("0");
            return;
        }
        const label = total > 99 ? "99+" : String(total);
        $("#chatWidgetUnreadBadge").text(label).show();
    }

    function renderChatContacts() {
        const list = state.chatContacts || [];
        const selectOptions = ['<option value="">Select contact</option>'];

        if (!list.length) {
            $("#chatContactSelect").html(selectOptions.join("")).prop("disabled", true);
            $("#chatThreadMeta").text("No contacts found.");
            state.selectedChatUserId = 0;
            updateChatComposerState();
            return;
        }

        list.forEach(function (contact) {
            const isActive = Number(contact.user_id) === Number(state.selectedChatUserId);
            const unread = Number(contact.unread_count || 0);
            const label = contact.name + (unread > 0 ? " (" + unread + " new)" : "");
            selectOptions.push(
                '<option value="' + contact.user_id + '"' + (isActive ? " selected" : "") + ">" +
                escapeHtml(label) +
                "</option>"
            );
        });

        $("#chatContactSelect").html(selectOptions.join("")).prop("disabled", false);
    }

    function renderChatMessages(messages, partnerName) {
        if (!messages.length) {
            $("#chatMessages").html('<div class="empty-state">No messages yet. Start the conversation.</div>');
            return;
        }

        const rows = messages.map(function (message) {
            const bubbleClass = message.is_mine ? "me" : "them";
            const senderName = message.is_mine ? "You" : partnerName;
            return '<div class="chat-bubble ' + bubbleClass + '">' +
                "<strong>" + escapeHtml(senderName) + "</strong><br>" +
                escapeHtml(message.message_text) +
                '<span class="chat-time">' + escapeHtml(formatChatTimestamp(message.created_at)) + "</span>" +
            "</div>";
        });
        $("#chatMessages").html(rows.join(""));
        const messagesNode = document.getElementById("chatMessages");
        if (messagesNode) {
            messagesNode.scrollTop = messagesNode.scrollHeight;
        }
    }

    function loadChatMessages() {
        const targetUserId = Number(state.selectedChatUserId || 0);
        if (!targetUserId) {
            $("#chatMessages").html('<div class="empty-state">No conversation selected.</div>');
            $("#chatThreadMeta").text("Select a contact to start chatting.");
            updateChatComposerState();
            return;
        }

        App.ajaxJson({
            url: "Backend/chat_messages.php",
            method: "GET",
            data: { with_user_id: targetUserId },
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }

                const data = response.data || {};
                const partner = data.partner || {};
                const messages = data.messages || [];
                $("#chatThreadMeta").text("Chat with " + (partner.name || "User"));
                renderChatMessages(messages, partner.name || "User");
                updateChatComposerState();
            }
        });
    }

    function loadChatContacts(keepSelection) {
        App.ajaxJson({
            url: "Backend/chat_contacts.php",
            method: "GET",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }

                const contacts = (response.data && response.data.contacts) || [];
                const currentSelection = Number(state.selectedChatUserId || 0);
                state.chatContacts = contacts;
                const unreadTotal = contacts.reduce(function (sum, contact) {
                    return sum + Number(contact.unread_count || 0);
                }, 0);
                updateChatWidgetUnreadBadge(unreadTotal);

                if (contacts.length === 0) {
                    renderChatContacts();
                    $("#chatMessages").html('<div class="empty-state">No conversation selected.</div>');
                    return;
                }

                let nextSelection = currentSelection;
                if (!keepSelection || !nextSelection) {
                    nextSelection = Number(contacts[0].user_id);
                } else {
                    const exists = contacts.some(function (contact) {
                        return Number(contact.user_id) === nextSelection;
                    });
                    if (!exists) {
                        nextSelection = Number(contacts[0].user_id);
                    }
                }

                state.selectedChatUserId = nextSelection;
                renderChatContacts();
                loadChatMessages();
            }
        });
    }

    function openChatWidget() {
        state.chatWidgetOpen = true;
        $("#chatWidget").addClass("open");
        loadChatContacts(true);
        startChatPolling();
    }

    function closeChatWidget() {
        state.chatWidgetOpen = false;
        $("#chatWidget").removeClass("open");
        stopChatPolling();
    }

    function startChatPolling() {
        stopChatPolling();
        state.chatPollHandle = setInterval(function () {
            if (!state.chatWidgetOpen) {
                return;
            }
            loadChatContacts(true);
        }, 5000);
    }

    function stopChatPolling() {
        if (state.chatPollHandle) {
            clearInterval(state.chatPollHandle);
            state.chatPollHandle = null;
        }
    }

    function refreshChatUnreadCount() {
        App.ajaxJson({
            url: "Backend/chat_contacts.php",
            method: "GET",
            success: function (response) {
                if (App.parseResponseStatus(response) !== "success") {
                    return;
                }
                const contacts = (response.data && response.data.contacts) || [];
                const unreadTotal = contacts.reduce(function (sum, contact) {
                    return sum + Number(contact.unread_count || 0);
                }, 0);
                updateChatWidgetUnreadBadge(unreadTotal);

                if (!state.chatWidgetOpen) {
                    return;
                }
                state.chatContacts = contacts;
                renderChatContacts();
            }
        });
    }

    function startChatNotifyPolling() {
        if (state.chatNotifyHandle) {
            clearInterval(state.chatNotifyHandle);
            state.chatNotifyHandle = null;
        }
        refreshChatUnreadCount();
        state.chatNotifyHandle = setInterval(function () {
            refreshChatUnreadCount();
        }, 7000);
    }

    $(document).on("click", ".module-link", function () {
        const module = $(this).data("module");
        switchModule(module);
    });

    $(document).on("click", "#chatWidgetToggleBtn", function () {
        if (state.chatWidgetOpen) {
            closeChatWidget();
        } else {
            openChatWidget();
        }
    });

    $(document).on("click", "#chatWidgetCloseBtn", function () {
        closeChatWidget();
    });

    $(document).on("change", "#chatContactSelect", function () {
        const targetUserId = Number($(this).val() || 0);
        if (!targetUserId || targetUserId === Number(state.selectedChatUserId || 0)) {
            return;
        }
        state.selectedChatUserId = targetUserId;
        renderChatContacts();
        loadChatMessages();
    });

    $(document).on("submit", "#chatSendForm", function (event) {
        event.preventDefault();
        const targetUserId = Number(state.selectedChatUserId || 0);
        const messageText = $("#chatMessageInput").val().trim();
        if (!targetUserId || !messageText) {
            return;
        }

        App.ajaxJson({
            url: "Backend/chat_send_message.php",
            method: "POST",
            data: {
                to_user_id: targetUserId,
                message: messageText
            },
            button: "#chatSendBtn",
            requestKey: "chat_send_" + targetUserId,
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    App.notify(status, App.parseResponseMessage(response));
                    return;
                }
                $("#chatMessageInput").val("");
                loadChatContacts(true);
            }
        });
    });

    $(document).on("click", "#prevPageBtn", function () {
        if (state.page <= 1) {
            return;
        }
        state.page -= 1;
        loadAppointments();
    });

    $(document).on("click", "#nextPageBtn", function () {
        if (state.page >= state.totalPages) {
            return;
        }
        state.page += 1;
        loadAppointments();
    });
    $(document).on("change", "#statusFilter", function () {
        state.status = $(this).val();
        state.page = 1;
        loadAppointments();
    });

    $(document).on("keyup", "#searchInput", function () {
        state.search = $(this).val().trim();
        debounceLoad();
    });

    $(document).on("click", "#logoutBtn", function () {
        App.ajaxJson({
            url: "Backend/logout.php",
            method: "POST",
            button: "#logoutBtn",
            requestKey: "dashboard_logout",
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                if (response.status === "success") {
                    window.location.href = "login.php";
                }
            }
        });
    });

    $(document).on("click", ".btn-edit-user-name", function () {
        const userId = Number($(this).data("id") || 0);
        const userName = String($(this).data("name") || "");
        if (!userId) {
            return;
        }
        $("#name_user_id").val(userId);
        $("#new_name").val(userName);
        $("#nameModal").addClass("show");
    });

    $(document).on("submit", "#nameForm", function (event) {
        event.preventDefault();
        const newName = $("#new_name").val().trim();
        const targetUserId = Number($("#name_user_id").val() || 0);
        if (!newName) {
            return;
        }

        App.ajaxJson({
            url: "Backend/admin_update_user_name.php",
            method: "POST",
            data: {
                user_id: targetUserId,
                name: newName
            },
            button: "#saveNameBtn",
            requestKey: "profile_name_update",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                App.notify(status, App.parseResponseMessage(response));
                if (status !== "success") {
                    return;
                }
                const updatedName = (response.data && response.data.name) ? response.data.name : newName;
                const updatedUserId = Number((response.data && response.data.user_id) || targetUserId);
                if (updatedUserId === Number(state.currentUserId)) {
                    state.currentUserName = updatedName;
                    $("#authStatus").text("Welcome, " + updatedName + " (" + state.role + ")");
                }
                $("#name_user_id").val("");
                $("#nameModal").removeClass("show");
                if (state.module === "users" && state.role === "admin") {
                    loadAdminUsers();
                }
            }
        });
    });

    $(document).on("click", ".btn-edit", function () {
        openEditModal($(this).data("id"));
    });

    $(document).on("click", ".btn-status", function () {
        const appointmentId = $(this).data("id");
        const nextStatus = $(this).data("status");
        App.ajaxJson({
            url: "Backend/admin_update_appointment_status.php",
            method: "POST",
            data: { appointment_id: appointmentId, status: nextStatus },
            requestKey: "admin_status_" + appointmentId,
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                loadAppointments();
            }
        });
    });

    $(document).on("click", ".modal-close", function () {
        $("#editModal").removeClass("show");
        $("#createModal").removeClass("show");
        $("#serviceModal").removeClass("show");
        $("#name_user_id").val("");
        $("#nameModal").removeClass("show");
        closePrintOptions();
        if (state.role !== "admin") {
            setSidebarActive("appointments");
        }
    });

    $(document).on("submit", "#editForm", function (event) {
        event.preventDefault();
        App.ajaxJson({
            url: "Backend/update_appointment.php",
            method: "POST",
            data: $(this).serialize(),
            button: "#saveEditBtn",
            requestKey: "appointment_update",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                App.notify(status, App.parseResponseMessage(response));
                if (status === "success") {
                    $("#editModal").removeClass("show");
                    loadAppointments();
                }
            }
        });
    });

    $(document).on("click", ".btn-delete", function () {
        const appointmentId = $(this).data("id");
        Swal.fire({
            title: "Delete this appointment?",
            text: "This action cannot be undone.",
            icon: "warning",
            showCancelButton: true,
            confirmButtonText: "Delete",
            cancelButtonText: "Cancel"
        }).then(function (result) {
            if (!result.isConfirmed) {
                return;
            }

            App.ajaxJson({
                url: "Backend/delete_appointment.php",
                method: "POST",
                data: { appointment_id: appointmentId },
                requestKey: "appointment_delete_" + appointmentId,
                success: function (response) {
                    const status = App.parseResponseStatus(response);
                    App.notify(status, App.parseResponseMessage(response));
                    if (status === "success") {
                        loadAppointments();
                    }
                }
            });
        });
    });

    $(document).on("click", "#openCreateBtn", function () {
        resetCreateForm();
        $("#createModal").addClass("show");
    });

    $(document).on("submit", "#createForm", function (event) {
        event.preventDefault();
        App.ajaxJson({
            url: "Backend/book_appointment.php",
            method: "POST",
            data: $(this).serialize(),
            button: "#createBtn",
            requestKey: "dashboard_create",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                App.notify(status, App.parseResponseMessage(response));
                if (status === "success") {
                    $("#createModal").removeClass("show");
                    switchModule("appointments");
                }
            }
        });
    });

    $(document).on("click", "#openServiceModalBtn", function () {
        resetServiceForm();
        $("#serviceModal").addClass("show");
    });

    $(document).on("click", ".btn-edit-service", function () {
        $("#service_id_hidden").val($(this).data("id"));
        $("#service_name_input").val($(this).data("name"));
        $("#service_price_input").val($(this).data("price"));
        $("#service_duration_input").val($(this).data("duration"));
        $("#serviceModal").addClass("show");
    });

    $(document).on("click", ".btn-delete-service", function () {
        const serviceId = $(this).data("id");
        App.ajaxJson({
            url: "Backend/admin_services.php",
            method: "POST",
            data: { action: "delete", service_id: serviceId },
            requestKey: "service_delete_" + serviceId,
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                loadAdminServices();
                loadServicesForForms();
            }
        });
    });

    $(document).on("submit", "#serviceForm", function (event) {
        event.preventDefault();
        App.ajaxJson({
            url: "Backend/admin_services.php",
            method: "POST",
            data: $(this).serialize(),
            button: "#saveServiceBtn",
            requestKey: "service_save",
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                if (response.status === "success") {
                    $("#serviceModal").removeClass("show");
                    loadAdminServices();
                    loadServicesForForms();
                }
            }
        });
    });

    $(document).on("click", ".btn-save-role", function () {
        const userId = $(this).data("id");
        const role = $('.user-role-select[data-id="' + userId + '"]').val();
        App.ajaxJson({
            url: "Backend/admin_users.php",
            method: "POST",
            data: { action: "update_role", user_id: userId, role: role },
            requestKey: "user_role_" + userId,
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                loadAdminUsers();
            }
        });
    });

    $(document).on("change", "#reportStatusFilter", function () {
        state.reportPage = 1;
        loadReports();
    });

    $(document).on("keyup", "#reportSearchInput", function () {
        clearTimeout(reportSearchTimer);
        reportSearchTimer = setTimeout(function () {
            state.reportPage = 1;
            loadReports();
        }, DEBOUNCE_MS);
    });

    $(document).on("click", "#reportPrevPageBtn", function () {
        if (state.reportPage <= 1) {
            return;
        }
        state.reportPage -= 1;
        renderReportsTablePage();
    });

    $(document).on("click", "#reportNextPageBtn", function () {
        if (state.reportPage >= state.reportTotalPages) {
            return;
        }
        state.reportPage += 1;
        renderReportsTablePage();
    });

    $(document).on("click", "#exportReportCsvBtn", function () {
        exportReportsCsv();
    });

    $(document).on("click", "#printReportsBtn", function () {
        printReports();
    });

    $(document).on("click", "#closePrintOptionsBtn", function () {
        closePrintOptions();
    });

    $(document).on("click", "#downloadReportImageBtn", function () {
        closePrintOptions();
        downloadReportAsImage();
    });

    $(document).on("click", "#viewPrintReportBtn", function () {
        closePrintOptions();
        printReportView();
    });

    $(document).on("click", "#printOptionsModal", function (event) {
        if (event.target === this) {
            closePrintOptions();
        }
    });

    $(document).on("click", "#themeToggleBtn", function () {
        const isDark = $("body").hasClass("theme-dark");
        const nextTheme = isDark ? "light" : "dark";
        applyTheme(nextTheme);
        try {
            localStorage.setItem(THEME_STORAGE_KEY, nextTheme);
        } catch (error) {
            // Ignore storage access errors.
        }
    });

    $(window).on("afterprint", function () {
        const shouldDownload = state.shouldDownloadAfterPrint;
        state.shouldDownloadAfterPrint = false;
        setReportSheetVisible(false);
        if (shouldDownload) {
            downloadReportAsImage();
        }
    });

    initTheme();
    updateChatComposerState();
    loadServicesForForms();
    loadSession();
});


