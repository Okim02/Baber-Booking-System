$(function () {
    const $form = $("#loginForm");
    const $registerModal = $("#registerModal");
    const isRegisterPage = window.location.pathname.toLowerCase().endsWith("/register.php");
    const shouldOpenRegister = isRegisterPage || new URLSearchParams(window.location.search).get("register") === "1";

    function openRegisterModal() {
        $registerModal.addClass("show").attr("aria-hidden", "false");
    }

    function closeRegisterModal() {
        $registerModal.removeClass("show").attr("aria-hidden", "true");
    }

    if (shouldOpenRegister && $registerModal.length) {
        openRegisterModal();
    }

    $(document).on("click", "#openRegisterBtn", function () {
        openRegisterModal();
    });

    $(document).on("click", "#closeRegisterModal", function () {
        closeRegisterModal();
    });

    $(document).on("click", "#registerModal", function (event) {
        if (event.target.id === "registerModal") {
            closeRegisterModal();
        }
    });

    $(document).on("keyup", function (event) {
        if (event.key === "Escape") {
            closeRegisterModal();
        }
    });

    if (!$form.length) {
        return;
    }

    $form.on("submit", function (event) {
        event.preventDefault();

        App.ajaxJson({
            url: "Backend/login_process.php",
            method: "POST",
            data: $form.serialize(),
            button: "#loginBtn",
            requestKey: "login",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                const message = App.parseResponseMessage(response, "Login finished.");
                App.notify(status, message);

                if (status === "success") {
                    const redirectTo = response.data && response.data.redirect ? response.data.redirect : "dashboard.php";
                    setTimeout(function () {
                        window.location.href = redirectTo;
                    }, 250);
                }
            }
        });
    });
});
