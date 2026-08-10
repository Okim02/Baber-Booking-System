window.App = (function ($) {
    "use strict";

    const pending = {};
    function setBusy($button, isBusy) {
        if (!$button || !$button.length) {
            return;
        }
        $button.prop("disabled", isBusy);
        $button.toggleClass("is-loading", isBusy);
    }

    function notify(status, message) {
        const iconMap = {
            success: "success",
            error: "error",
            warning: "warning",
            info: "info"
        };
        const text = message || "Request finished.";
        if (typeof window.Swal !== "undefined" && typeof window.Swal.fire === "function") {
            window.Swal.fire({
                toast: true,
                position: "top-end",
                timer: 2800,
                showConfirmButton: false,
                timerProgressBar: true,
                icon: iconMap[status] || "info",
                title: text
            });
            return;
        }

        if (status === "error") {
            window.alert(text);
            return;
        }
        console.log((status || "info").toUpperCase() + ": " + text);
    }

    function ajaxJson(config) {
        const requestKey = config.requestKey || "";
        const $button = config.button ? $(config.button) : null;
        const timeout = typeof config.timeout === "number" ? config.timeout : 15000;

        if (requestKey && pending[requestKey]) {
            notify("warning", "Request already in progress.");
            return;
        }

        if (requestKey) {
            pending[requestKey] = true;
        }

        setBusy($button, true);
        $.ajax({
            url: config.url,
            method: config.method || "GET",
            data: config.data || {},
            dataType: "json",
            timeout: timeout,
            success: function (response) {
                if (typeof config.success === "function") {
                    config.success(response);
                }
            },
            error: function (xhr, textStatus) {
                let message = "Request failed. Please try again.";
                if (textStatus === "timeout") {
                    message = "Request timed out. Check your connection and retry.";
                } else if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                notify("error", message);
                if (typeof config.error === "function") {
                    config.error(xhr, textStatus);
                }
            },
            complete: function (xhr) {
                setBusy($button, false);
                if (requestKey) {
                    pending[requestKey] = false;
                }
                if (typeof config.complete === "function") {
                    config.complete(xhr);
                }
            }
        });
    }

    function parseResponseStatus(response) {
        return response && response.status ? response.status : "info";
    }

    function parseResponseMessage(response, fallback) {
        if (response && response.message) {
            return response.message;
        }
        return fallback || "Operation finished.";
    }

    return {
        ajaxJson: ajaxJson,
        notify: notify,
        parseResponseStatus: parseResponseStatus,
        parseResponseMessage: parseResponseMessage
    };
})(jQuery);
