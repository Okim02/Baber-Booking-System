<?php
// Only logged-in users can open the dashboard page.
session_start();
$styleVersion = @filemtime(__DIR__ . '/Assets/css/style.css') ?: time();
$dashboardStyleVersion = @filemtime(__DIR__ . '/Assets/css/dashboard.css') ?: time();
$appJsVersion = @filemtime(__DIR__ . '/Assets/js/app.js') ?: time();
$dashboardJsVersion = @filemtime(__DIR__ . '/Assets/js/dashboard.js') ?: time();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>
    <link rel="stylesheet" href="Assets/css/style.css?v=<?php echo $styleVersion; ?>">
    <link rel="stylesheet" href="Assets/css/dashboard.css?v=<?php echo $dashboardStyleVersion; ?>">
</head>
<body>
    <main class="hero-layout">
        <section class="hero-center">
            <div class="hero-header-row">
                <div>
                    <p class="hero-mark">Barbershop</p>
                    <h1 class="brand-title">Dashboard</h1>
                    <p class="page-subtitle" id="authStatus">Checking session...</p>
                </div>
                <button type="button" id="themeToggleBtn" class="theme-toggle-btn" aria-label="Switch to dark mode" title="Switch to dark mode">
                    <span id="themeToggleIcon" class="theme-toggle-icon" aria-hidden="true">&#9790;</span>
                </button>
            </div>
            <div class="hero-line"></div>
        </section>

        <section class="dashboard-shell">
            <aside class="client-sidebar" id="clientSidebar">
                <h3 class="sidebar-title">Dashboard Menu</h3>
                <div class="sidebar-menu">
                    <button type="button" class="sidebar-link module-link active client-only" data-module="appointments" id="sidebarAppointmentsBtn">My Appointments</button>
                    <button type="button" class="sidebar-link module-link client-only" data-module="book" id="sidebarBookBtn">Book Appointment</button>
                    <button type="button" class="sidebar-link module-link admin-only" data-module="appointments" id="adminAppointmentsBtn">Appointments</button>
                    <button type="button" class="sidebar-link module-link admin-only" data-module="services" id="adminServicesBtn">Services</button>
                    <button type="button" class="sidebar-link module-link admin-only" data-module="reports" id="adminReportsBtn">Reports</button>
                    <button type="button" class="sidebar-link module-link admin-only" data-module="users" id="adminUsersBtn">Users</button>
                    
                </div>
                <button type="button" class="sidebar-link sidebar-logout" id="logoutBtn">Logout</button>
            </aside>

            <section class="panel-wrap">
                <section class="content-card module-panel" id="appointmentsModule">
                <div class="panel-header">
                    <h3 class="section-title" id="appointmentsTitle">Appointment Records</h3>
                    <div class="toolbar">
                        <button type="button" id="openCreateBtn">New Appointment</button>
                    </div>
                </div>

                <div class="filters-row appointments-filters-row">
                    <input type="text" id="searchInput" placeholder="Search client, email, service">
                    <select id="statusFilter">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="Done">Done</option>
                        <option value="Done">Done</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>                </div>

                <p id="recordMeta" class="meta-text">Total Records: 0 | Page 1 of 1</p>

                <div class="table-wrap">
                    <table>
                        <thead id="appointmentsHead"></thead>
                        <tbody id="appointmentsBody">
                            <tr><td colspan="10">Click Generate to load appointments.</td></tr>
                        </tbody>
                    </table>
                </div>

                <div class="pager-row appointments-pager-row">
                    <button type="button" id="prevPageBtn">Previous</button>
                    <button type="button" id="nextPageBtn">Next</button>
                </div>

                </section>

                <section class="content-card module-panel" id="servicesModule" style="display:none;">
                    <div class="panel-header">
                        <h3 class="section-title">Service Management</h3>
                        <div class="toolbar">
                            <button type="button" id="openServiceModalBtn">New Service</button>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Price</th>
                                    <th>Duration</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="servicesBody">
                                <tr><td colspan="4" class="empty-state">No services loaded.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="content-card module-panel" id="usersModule" style="display:none;">
                    <div class="panel-header">
                        <h3 class="section-title">User Management</h3>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="usersBody">
                                <tr><td colspan="5" class="empty-state">No users loaded.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="content-card module-panel" id="reportsModule" style="display:none;">
                    <div class="panel-header">
                        <h3 class="section-title">Reports</h3>
                        <div class="toolbar reports-toolbar">
                            <button type="button" id="exportReportCsvBtn">Export CSV</button>
                            <button type="button" id="printReportsBtn">Print</button>
                        </div>
                    </div>
                    <div class="filters-row reports-filters-row">
                        <input type="text" id="reportSearchInput" placeholder="Search client, email, service, status, or date">
                        <select id="reportStatusFilter">
                            <option value="">All Status</option>
                            <option value="Pending">Pending</option>
                            <option value="Done">Done</option>
                            <option value="Cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="meta-text" id="reportSummaryText">No report generated yet.</div>
                    <div class="charts-grid">
                        <section class="chart-card">
                            <h4>Status Distribution</h4>
                            <canvas id="reportStatusChart" height="190"></canvas>
                        </section>
                        <section class="chart-card">
                            <h4>Appointments by Service</h4>
                            <canvas id="reportServiceChart" height="190"></canvas>
                        </section>
                        <section class="chart-card">
                            <h4>Appointments by Date</h4>
                            <canvas id="reportDailyChart" height="220"></canvas>
                        </section>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Duration</th>
                                    <th>Client</th>
                                    <th>Email</th>
                                    <th>Service</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody id="reportsBody">
                                <tr><td colspan="8" class="empty-state">No report data.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p id="reportRecordMeta" class="meta-text">Showing 0 of 0 records | Page 1 of 1</p>
                    <div class="pager-row reports-pager-row">
                        <button type="button" id="reportPrevPageBtn" disabled>Previous</button>
                        <button type="button" id="reportNextPageBtn" disabled>Next</button>
                    </div>
                </section>

            </section>
        </section>
    </main>

    <section id="chatWidget" class="chat-widget">
        <button type="button" id="chatWidgetToggleBtn" class="chat-widget-toggle" aria-label="Open Messenger">
            <span class="chat-widget-toggle-icon" aria-hidden="true">&#9993;</span>
            <span id="chatWidgetUnreadBadge" class="chat-widget-unread-badge" style="display:none;">0</span>
        </button>
        <div id="chatWidgetPanel" class="chat-widget-panel">
            <div class="chat-widget-header">
                <button type="button" id="chatWidgetCloseBtn" class="chat-widget-icon-btn" aria-label="Close Messenger">&times;</button>
                <div class="chat-widget-header-text">
                    <h4>Messenger</h4>
                    <p>Typically replies instantly</p>
                </div>
                <button type="button" class="chat-widget-icon-btn chat-widget-info-btn" aria-label="Messenger Info">i</button>
            </div>
            <div class="chat-contact-row">
                <select id="chatContactSelect" disabled>
                    <option value="">Select contact</option>
                </select>
            </div>
            <section class="messenger-thread popup-thread">
                <div id="chatThreadMeta" class="meta-text">Select a contact to start chatting.</div>
                <div id="chatMessages" class="messenger-messages">
                    <div class="empty-state">No conversation selected.</div>
                </div>
                <form id="chatSendForm" class="messenger-compose popup-compose">
                    <input type="text" id="chatMessageInput" placeholder="Type a message..." maxlength="1000" autocomplete="off" disabled>
                        <button type="submit" id="chatSendBtn" disabled aria-label="Send message">&#10148;</button>
                    </form>
                </section>
            <div class="chat-widget-footer">
                Powered by Barber Booking
            </div>
        </div>
    </section>

    <section id="reportsPrintSheet" aria-hidden="true">
        <h2>Appointments Report</h2>
        <p id="reportsPrintGeneratedAt" class="reports-print-meta">Generated: -</p>
        <p id="reportsPrintSummary" class="reports-print-meta">Summary: No report generated yet.</p>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Duration</th>
                    <th>Client</th>
                    <th>Email</th>
                    <th>Service</th>
                    <th>Price</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody id="reportsPrintBody">
                <tr><td colspan="8">No report data.</td></tr>
            </tbody>
        </table>
    </section>

    <div id="printOptionsModal" class="modal-wrap">
        <div class="modal-card">
            <button type="button" class="modal-close" id="closePrintOptionsBtn">x</button>
            <h3>Print Options</h3>
            <p>Choose what you want to do with the report data.</p>
            <div class="actions-row print-options-actions">
                <button type="button" id="downloadReportImageBtn" class="btn-approve">Download as Image</button>
                <button type="button" id="viewPrintReportBtn">View / Print Report</button>
            </div>
        </div>
    </div>

    <div id="editModal" class="modal-wrap">
        <div class="modal-card">
            <button type="button" class="modal-close">x</button>
            <h3>Edit Appointment</h3>
            <form id="editForm" class="grid-form">
                <input type="hidden" id="edit_appointment_id" name="appointment_id">

                <label for="edit_service_id">Service</label>
                <select id="edit_service_id" name="service_id" required></select>

                <div class="grid-two">
                    <div>
                        <label for="edit_appointment_date">Date</label>
                        <input type="date" id="edit_appointment_date" name="appointment_date" required>
                    </div>
                    <div>
                        <label for="edit_appointment_time">Time</label>
                        <input type="time" id="edit_appointment_time" name="appointment_time" required>
                    </div>
                </div>

                <label for="edit_duration_minutes">Duration</label>
                <input type="number" id="edit_duration_minutes" name="duration_minutes" min="5" max="480" required>

                <div id="edit_status_wrap">
                    <label for="edit_status">Status</label>
                    <select id="edit_status" name="status">
                        <option value="Pending">Pending</option>
                        <option value="Done">Done</option>
                        <option value="Done">Done</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="actions-row">
                    <button type="submit" id="saveEditBtn">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <div id="createModal" class="modal-wrap">
        <div class="modal-card">
            <button type="button" class="modal-close create-close">x</button>
            <h3>Book Appointment (Modal)</h3>
            <form id="createForm" class="grid-form">
                <label for="create_service_id">Service</label>
                <select id="create_service_id" name="service_id" required></select>

                <div class="grid-two">
                    <div>
                        <label for="create_appointment_date">Date</label>
                        <input type="date" id="create_appointment_date" name="appointment_date" required>
                    </div>
                    <div>
                        <label for="create_appointment_time">Time</label>
                        <input type="time" id="create_appointment_time" name="appointment_time" required>
                    </div>
                </div>

                <label for="create_duration_minutes">Duration</label>
                <input type="number" id="create_duration_minutes" name="duration_minutes" min="5" max="480" value="30" required>

                <div class="actions-row">
                    <button type="submit" id="createBtn">Create Booking</button>
                </div>
            </form>
        </div>
    </div>

    <div id="serviceModal" class="modal-wrap">
        <div class="modal-card">
            <button type="button" class="modal-close">x</button>
            <h3>Service Form</h3>
            <form id="serviceForm" class="grid-form">
                <input type="hidden" name="service_id" id="service_id_hidden">
                <input type="hidden" name="action" value="save">

                <label for="service_name_input">Service Name</label>
                <input type="text" id="service_name_input" name="service_name" required>

                <div class="grid-two">
                    <div>
                        <label for="service_price_input">Price</label>
                        <input type="number" id="service_price_input" name="price" min="0" step="0.01" required>
                    </div>
                    <div>
                        <label for="service_duration_input">Duration (minutes)</label>
                        <input type="number" id="service_duration_input" name="duration_minutes" min="5" max="480" required>
                    </div>
                </div>

                <div class="actions-row">
                    <button type="submit" id="saveServiceBtn">Save Service</button>
                </div>
            </form>
        </div>
    </div>

    <div id="nameModal" class="modal-wrap">
        <div class="modal-card">
            <button type="button" class="modal-close">x</button>
            <h3>Change Name</h3>
            <form id="nameForm" class="grid-form">
                <input type="hidden" id="name_user_id" name="user_id" value="">
                <label for="new_name">New Name</label>
                <input type="text" id="new_name" name="name" maxlength="100" required>
                <div class="actions-row">
                    <button type="submit" id="saveNameBtn">Save Name</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo=" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
    <script src="Assets/js/app.js?v=<?php echo $appJsVersion; ?>"></script>
    <script src="Assets/js/dashboard.js?v=<?php echo $dashboardJsVersion; ?>"></script>
</body>
</html>


