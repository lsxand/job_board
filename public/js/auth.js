
document.addEventListener("DOMContentLoaded", function () {

    /* =====================================================
       TYPE DE COMPTE : CANDIDAT / ENTREPRISE
       ===================================================== */

    const accountButtons = document.querySelectorAll(
        ".role-button, .account-type-option"
    );

    function updateCompanyFields(isCompany) {
        const companyFields = document.querySelector("#companyFields");

        if (!companyFields) {
            return;
        }

        // Le style inline évite qu'une règle CSS de grille
        // rende visibles les champs malgré l'attribut hidden.
        companyFields.hidden = !isCompany;
        companyFields.style.display = isCompany ? "grid" : "none";

        companyFields.querySelectorAll("input").forEach(function (input) {
            input.disabled = !isCompany;
            input.required = isCompany;
        });
    }

    accountButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            const container = button.parentElement;

            container.querySelectorAll(
                ".role-button, .account-type-option"
            ).forEach(function (item) {
                item.classList.remove("active");
                item.setAttribute("aria-pressed", "false");
            });

            button.classList.add("active");
            button.setAttribute("aria-pressed", "true");

            // Le choix de compte à l'inscription contrôle les champs entreprise.
            if (button.classList.contains("account-type-option")) {
                updateCompanyFields(button.dataset.role === "company");
            }

        });

    });

    // État initial : Candidat sélectionné, champs entreprise masqués.
    const initialCompanyButton = document.querySelector(
        '.account-type-option[data-role="company"]'
    );

    updateCompanyFields(
        initialCompanyButton !== null &&
        initialCompanyButton.classList.contains("active")
    );


    /* =====================================================
       VISIBILITÉ DU MOT DE PASSE
       ===================================================== */

    document.querySelectorAll(".password-wrapper").forEach(function (wrapper) {

        const passwordInput = wrapper.querySelector(
            "input[type='password'], input[type='text']"
        );

        const passwordToggle = wrapper.querySelector(".password-toggle");

        if (!passwordInput || !passwordToggle) {
            return;
        }

        passwordToggle.addEventListener("click", function () {

            const isHidden = passwordInput.type === "password";

            passwordInput.type = isHidden ? "text" : "password";

            passwordToggle.setAttribute(
                "aria-label",
                isHidden
                    ? "Masquer le mot de passe"
                    : "Afficher le mot de passe"
            );

        });

    });


    /* =====================================================
       ENVOI DES FORMULAIRES
       ===================================================== */

    document.querySelectorAll(".auth-card form").forEach(function (form) {

        form.addEventListener("submit", function () {

            const submitButton = form.querySelector('button[type="submit"]');

            if (!submitButton) {
                return;
            }

            submitButton.disabled = true;

            if (form.dataset.authForm === "register") {
                submitButton.textContent = "Création du compte...";
            } else {
                submitButton.textContent = "Connexion...";
            }

        });

    });



    /* =====================================================
       MENU BURGER INVITÉ
       ===================================================== */

    document.querySelectorAll("[data-burger-menu]").forEach(function (menu) {
        const toggle = menu.querySelector("[data-burger-toggle]");
        const panel = menu.querySelector("[data-burger-panel]");

        if (!toggle || !panel) {
            return;
        }

        toggle.addEventListener("click", function () {
            const isExpanded = toggle.getAttribute("aria-expanded") === "true";

            toggle.setAttribute("aria-expanded", String(!isExpanded));
            toggle.setAttribute(
                "aria-label",
                isExpanded ? "Ouvrir le menu" : "Fermer le menu"
            );

            panel.hidden = isExpanded;
        });

        panel.querySelectorAll("a").forEach(function (link) {
            link.addEventListener("click", function () {
                panel.hidden = true;
                toggle.setAttribute("aria-expanded", "false");
                toggle.setAttribute("aria-label", "Ouvrir le menu");
            });
        });

    });

});