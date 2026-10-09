document.addEventListener("DOMContentLoaded", function () {

    /* =====================================================
       ROLE / ACCOUNT TYPE
       ===================================================== */

    const roleButtons = document.querySelectorAll(
        ".role-button, .account-type-option"
    );

    roleButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const container = button.parentElement;

            container
                .querySelectorAll(
                    ".role-button, .account-type-option"
                )
                .forEach(function (item) {

                    item.classList.remove("active");

                });

            button.classList.add("active");

        });

    });


    /* =====================================================
       PASSWORD VISIBILITY
       ===================================================== */

    const passwordWrappers = document.querySelectorAll(
        ".password-wrapper"
    );

    passwordWrappers.forEach(function (wrapper) {

        const passwordInput = wrapper.querySelector(
            "input[type='password'], input[type='text']"
        );

        const passwordToggle = wrapper.querySelector(
            ".password-toggle"
        );

        if (!passwordInput || !passwordToggle) {
            return;
        }

        passwordToggle.addEventListener(
            "click",
            function () {

                if (passwordInput.type === "password") {

                    passwordInput.type = "text";

                    passwordToggle.setAttribute(
                        "aria-label",
                        "Masquer le mot de passe"
                    );

                } else {

                    passwordInput.type = "password";

                    passwordToggle.setAttribute(
                        "aria-label",
                        "Afficher le mot de passe"
                    );

                }

            }
        );

    });


    /* =====================================================
       FORM SUBMIT
       ===================================================== */

    const forms = document.querySelectorAll("form");

    forms.forEach(function (form) {

        form.addEventListener(
            "submit",
            function () {

                const submitButton = form.querySelector(
                    "button[type='submit']"
                );

                if (!submitButton) {
                    return;
                }

                submitButton.disabled = true;

                if (
                    form.dataset.authForm === "register"
                ) {

                    submitButton.textContent =
                        "Création du compte...";

                } else {

                    submitButton.textContent =
                        "Connexion...";

                }

            }
        );

    });

});
