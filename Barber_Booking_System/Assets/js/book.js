$(function () {
    const $form = $("#bookingForm");
    const $service = $("#service_id");
    const $date = $("#appointment_date");
    const $duration = $("#duration_minutes");
    const $logoutBtn = $("#logoutBtn");
    const $authStatus = $("#authStatus");
    const $submitBtn = $("#bookBtn");
    const todayDate = new Date().toISOString().split("T")[0];

    $date.attr("min", todayDate);

    function setAuthStatus(text, isError) {
        $authStatus.text(text);
        $authStatus.toggleClass("status-error", Boolean(isError));
    }

    function validateForm() {
        const duration = Number($duration.val());
        const selectedDate = $date.val();

        if (!Number.isInteger(duration) || duration < 5 || duration > 480) {
            App.notify("warning", "Please enter a valid duration (5 to 480 minutes).");
            return false;
        }
        if (selectedDate && selectedDate < todayDate) {
            App.notify("warning", "Appointment date cannot be in the past.");
            return false;
        }
        return true;
    }

    function resetForm() {
        $form.trigger("reset");
        $date.attr("min", todayDate);
    }

    function loadSession() {
        App.ajaxJson({
            url: "Backend/session_user.php",
            method: "GET",
            requestKey: "session",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                if (status !== "success") {
                    setAuthStatus("You need to login before booking.", true);
                    $submitBtn.prop("disabled", true);
                    return;
                }
                const user = response.data.user || {};
                const role = String(user.role || "clients").toLowerCase();
                if (role === "admin") {
                    setAuthStatus("Logged in as admin. Booking is for clients only.", true);
                    $submitBtn.prop("disabled", true);
                    return;
                }
                setAuthStatus("Logged in as " + (user.name || "User"), false);
                $logoutBtn.show();
            }
        });
    }

    function loadServices() {
        App.ajaxJson({
            url: "Backend/get_service.php",
            method: "GET",
            requestKey: "services",
            success: function (response) {
                $service.html('<option value="">Select a service</option>');
                if (response.status !== "success") {
                    return;
                }
                const services = (response.data && response.data.services) || [];
                $.each(services, function (_, service) {
                    $service.append(
                        $("<option>")
                            .val(service.service_id)
                            .text(service.service_name + " - PHP " + service.price)
                    );
                });
            }
        });
    }

    $form.on("submit", function (event) {
        event.preventDefault();
        if (!validateForm()) {
            return;
        }

        App.ajaxJson({
            url: "Backend/book_appointment.php",
            method: "POST",
            data: $form.serialize(),
            button: "#bookBtn",
            requestKey: "book_appointment",
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                if (response.status === "success") {
                    resetForm();
                }
            }
        });
    });

    $(document).on("click", "#cancelBtn", function () {
        resetForm();
        App.notify("info", "Booking form cleared.");
    });

    $(document).on("click", "#logoutBtn", function () {
        App.ajaxJson({
            url: "Backend/logout.php",
            method: "POST",
            button: "#logoutBtn",
            requestKey: "logout",
            success: function (response) {
                App.notify(App.parseResponseStatus(response), App.parseResponseMessage(response));
                if (response.status === "success") {
                    window.location.href = "login.php";
                }
            }
        });
    });

    loadSession();
    loadServices();
});
