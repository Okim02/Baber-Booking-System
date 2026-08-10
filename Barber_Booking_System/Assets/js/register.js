$(function () {
    const $form = $("#registerForm");
    const $name = $("#name");
    const $email = $("#email");
    const $password = $("#password");
    const $registerModal = $("#registerModal");
    let emailUnique = false;
    let emailCheckTimer = null;

    if (!$form.length) {
        return;
    }

    function setFieldError($field, message) {
        const fieldId = $field.attr("id");
        const $error = $("#" + fieldId + "_error");
        $error.text(message || "");
        $field.toggleClass("invalid-field", Boolean(message));
    }

    function validateName() {
        const value = $name.val().trim();
        if (!/^[a-zA-Z\s'.-]{2,}$/.test(value)) {
            setFieldError($name, "Name should contain letters/spaces only.");
            return false;
        }
        setFieldError($name, "");
        return true;
    }

    function validateEmailFormat() {
        const value = $email.val().trim();
        const ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
        if (!ok) {
            setFieldError($email, "Enter a valid email address.");
            emailUnique = false;
            return false;
        }
        setFieldError($email, "");
        return true;
    }

    function validatePassword() {
        const value = $password.val();
        if (value.length < 6) {
            setFieldError($password, "Password must be at least 6 characters.");
            return false;
        }
        setFieldError($password, "");
        return true;
    }

    function checkEmailUniqueness() {
        if (!validateEmailFormat()) {
            return;
        }

        App.ajaxJson({
            url: "Backend/check_email.php",
            method: "GET",
            data: { email: $email.val().trim() },
            requestKey: "email_check",
            success: function (response) {
                const status = App.parseResponseStatus(response);
                emailUnique = Boolean(response.data && response.data.is_unique);
                setFieldError($email, emailUnique ? "" : App.parseResponseMessage(response, "Email already exists."));
                if (status === "error") {
                    emailUnique = false;
                }
            }
        });
    }

    $name.on("keyup blur", validateName);
    $password.on("keyup blur", validatePassword);
    $email.on("keyup blur", function () {
        validateEmailFormat();
        clearTimeout(emailCheckTimer);
        emailCheckTimer = setTimeout(checkEmailUniqueness, 350);
    });

    $form.on("submit", function (event) {
        event.preventDefault();

        const allValid = validateName() && validateEmailFormat() && validatePassword();
        if (!allValid) {
            App.notify("warning", "Please fix the highlighted fields.");
            return;
        }

        App.ajaxJson({
            url: "Backend/check_email.php",
            method: "GET",
            data: { email: $email.val().trim() },
            button: "#registerBtn",
            requestKey: "register_precheck",
            success: function (precheckResponse) {
                const isUnique = Boolean(precheckResponse.data && precheckResponse.data.is_unique);
                if (!isUnique) {
                    setFieldError($email, App.parseResponseMessage(precheckResponse, "Email already exists."));
                    App.notify("warning", "Email already exists.");
                    return;
                }

                setFieldError($email, "");
                emailUnique = true;

                App.ajaxJson({
                    url: "Backend/register_process.php",
                    method: "POST",
                    data: $form.serialize(),
                    button: "#registerBtn",
                    requestKey: "register",
                    success: function (response) {
                        const status = App.parseResponseStatus(response);
                        App.notify(status, App.parseResponseMessage(response, "Registration finished."));
                        if (status === "success") {
                            const registeredEmail = $email.val().trim();
                            $form.trigger("reset");
                            $(".inline-error").text("");
                            $(".invalid-field").removeClass("invalid-field");
                            emailUnique = false;
                            $("#login_email").val(registeredEmail);
                            if ($registerModal.length) {
                                $registerModal.removeClass("show").attr("aria-hidden", "true");
                            }
                        }
                    }
                });
            }
        });
    });
});
