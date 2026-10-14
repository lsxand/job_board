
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

        companyFields.querySelectorAll("input, textarea").forEach(function (field) {
            field.disabled = !isCompany;

            if (field.name === "description") {
                field.required = false;
            } else {
                field.required = isCompany;
            }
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
// Modales JobBoard
document.querySelectorAll("[data-modal-open]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modalId = button.getAttribute("data-modal-open");
        const modal = document.getElementById(modalId);

        if (modal && typeof modal.showModal === "function") {
            modal.showModal();
        }
    });
});

document.querySelectorAll("[data-modal-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = button.closest("dialog");

        if (modal) {
            modal.close();
        }
    });
});

document.querySelectorAll(".jobboard-modal").forEach(function (modal) {
    modal.addEventListener("click", function (event) {
        if (event.target === modal) {
            modal.close();
        }
    });
});

// Modales publiques : détails des entreprises et des offres
document.querySelectorAll("[data-company-modal]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = document.getElementById("public-company-modal");
        if (!modal) return;

        document.getElementById("public-company-modal-title").textContent = button.dataset.name || "Entreprise";
        document.getElementById("public-company-modal-description").textContent = button.dataset.description || "Aucune description disponible.";
        document.getElementById("public-company-modal-siret").textContent = button.dataset.siret || "Non renseigné";
        document.getElementById("public-company-modal-jobs").textContent =
            (button.dataset.jobs || "0") + " offre(s)";

        if (typeof modal.showModal === "function") modal.showModal();
    });
});

document.querySelectorAll("[data-job-modal]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = document.getElementById("public-job-modal");
        if (!modal) return;

        document.getElementById("public-job-modal-title").textContent = button.dataset.title || "Détail de l'offre";
        document.getElementById("public-job-modal-company").textContent = button.dataset.company || "Entreprise";
        document.getElementById("public-job-modal-city").textContent = button.dataset.city || "Non précisé";
        document.getElementById("public-job-modal-type").textContent = button.dataset.type || "Non précisé";
        document.getElementById("public-job-modal-schedule").textContent = button.dataset.schedule || "Non précisé";
        document.getElementById("public-job-modal-salary").textContent = button.dataset.salary || "Non renseigné";
        document.getElementById("public-job-modal-description").textContent = button.dataset.description || "Aucune description disponible.";

        const detailLink = document.getElementById("public-job-modal-detail-link");
        if (detailLink && button.dataset.jobUrl) {
            detailLink.href = button.dataset.jobUrl;
        }

        if (typeof modal.showModal === "function") modal.showModal();
    });
});

document.querySelectorAll("[data-public-modal-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = button.closest("dialog");
        if (modal) modal.close();
    });
});

document.querySelectorAll(".jobboard-modal").forEach(function (modal) {
    modal.addEventListener("click", function (event) {
        if (event.target === modal) modal.close();
    });
});

// Modales publiques JobBoard
document.querySelectorAll("[data-company-modal]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = document.getElementById("public-company-modal");
        if (!modal) return;

        document.getElementById("public-company-modal-title").textContent = button.dataset.name || "Entreprise";
        document.getElementById("public-company-modal-description").textContent = button.dataset.description || "Aucune description disponible.";
        document.getElementById("public-company-modal-siret").textContent = button.dataset.siret || "Non renseigné";
        document.getElementById("public-company-modal-jobs").textContent =
            (button.dataset.jobs || "0") + " offre(s)";

        if (typeof modal.showModal === "function") modal.showModal();
    });
});

document.querySelectorAll("[data-job-modal]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = document.getElementById("public-job-modal");
        if (!modal) return;

        document.getElementById("public-job-modal-title").textContent = button.dataset.title || "Détail de l'offre";
        document.getElementById("public-job-modal-company").textContent = button.dataset.company || "Entreprise";
        document.getElementById("public-job-modal-city").textContent = button.dataset.city || "Non précisé";
        document.getElementById("public-job-modal-type").textContent = button.dataset.type || "Non précisé";
        document.getElementById("public-job-modal-schedule").textContent = button.dataset.schedule || "Non précisé";
        document.getElementById("public-job-modal-salary").textContent = button.dataset.salary || "Non renseigné";
        document.getElementById("public-job-modal-description").textContent = button.dataset.description || "Aucune description disponible.";

        const detailLink = document.getElementById("public-job-modal-detail-link");
        if (detailLink && button.dataset.jobUrl) {
            detailLink.href = button.dataset.jobUrl;
        }

        if (typeof modal.showModal === "function") modal.showModal();
    });
});

document.querySelectorAll("[data-public-modal-close]").forEach(function (button) {
    button.addEventListener("click", function () {
        const modal = button.closest("dialog");
        if (modal) modal.close();
    });
});

document.querySelectorAll(".jobboard-modal").forEach(function (modal) {
    modal.addEventListener("click", function (event) {
        if (event.target === modal) modal.close();
    });
});

// Lien vers la fiche de l'entreprise depuis sa modale
document.querySelectorAll("[data-company-modal]").forEach(function (button) {
    button.addEventListener("click", function () {
        const link = document.getElementById("public-company-modal-detail-link");
        if (link) {
            const card = button.closest(".public-company-card");
            const companyLink = card?.querySelector('a[href*="/company/"]');
            if (companyLink) link.href = companyLink.href;
        }
    });
});
