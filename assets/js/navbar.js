document.addEventListener("DOMContentLoaded", function () {
    const navbarToggler = document.querySelector(".navbar-toggler");
    const navbarCollapse = document.querySelector(".navbar-collapse");
    const mobileMenuOverlay = document.getElementById("mobileMenuOverlay");
    const dropdownToggles = document.querySelectorAll(".dropdown-toggle");
    const body = document.body;

    // El nuevo botón de cerrar (la X)
    const mobileMenuClose = document.querySelector(".mobile-menu-close");

    function openMobileMenu() {
        if (window.innerWidth <= 991) {
            navbarCollapse.offsetHeight; // Forzar reflow
            navbarCollapse.classList.add("show");
            if (mobileMenuOverlay) mobileMenuOverlay.classList.add("show");
            body.classList.add("menu-open");
            window.isMobileMenuOpen = true;
        }
    }

    function closeMobileMenu() {
        navbarCollapse.classList.remove("show");
        if (mobileMenuOverlay) mobileMenuOverlay.classList.remove("show");
        body.classList.remove("menu-open");
        window.isMobileMenuOpen = false;

        // Cerrar todos los dropdowns abiertos
        document.querySelectorAll(".dropdown.show").forEach(function (dropdown) {
            const toggle = dropdown.querySelector(".dropdown-toggle");
            if (toggle) toggle.setAttribute("aria-expanded", "false");
            dropdown.classList.remove("show");
        });
    }

    // Toggle con el botón hamburguesa
    if (navbarToggler) {
        navbarToggler.addEventListener("click", function (e) {
            if (window.innerWidth <= 991) {
                e.preventDefault();
                navbarCollapse.classList.contains("show") ? closeMobileMenu() : openMobileMenu();
            }
        });
    }

    // Cerrar con la X
    if (mobileMenuClose) {
        mobileMenuClose.addEventListener("click", function (e) {
            e.preventDefault();
            closeMobileMenu();
        });
    }

    // Cerrar al hacer clic en el overlay oscuro
    if (mobileMenuOverlay) {
        mobileMenuOverlay.addEventListener("click", function (e) {
            if (e.target === mobileMenuOverlay) {
                closeMobileMenu();
            }
        });
    }

    // Cerrar al hacer clic en enlaces normales (que no sean dropdowns)
    if (window.innerWidth <= 991) {
        document.querySelectorAll(".nav-link:not(.dropdown-toggle)").forEach(function (link) {
            link.addEventListener("click", function (e) {
                if (this.classList.contains("dropdown-toggle")) return;

                if (this.getAttribute("href") === "#") {
                    e.preventDefault();
                } else {
                    setTimeout(closeMobileMenu, 300);
                }
            });
        });
    }

    // Manejar submenús en móvil
    if (window.innerWidth <= 991) {
        dropdownToggles.forEach(function (toggle) {
            toggle.addEventListener("click", function (e) {
                e.preventDefault();
                e.stopPropagation();

                const dropdown = this.closest(".dropdown");

                // Cerrar otros dropdowns del mismo nivel
                document.querySelectorAll(".dropdown").forEach(function (otherDropdown) {
                    if (otherDropdown !== dropdown && otherDropdown.classList.contains("show")) {
                        const otherToggle = otherDropdown.querySelector(".dropdown-toggle");
                        if (otherToggle) otherToggle.setAttribute("aria-expanded", "false");
                        otherDropdown.classList.remove("show");
                    }
                });

                // Alternar el actual
                if (dropdown.classList.contains("show")) {
                    toggle.setAttribute("aria-expanded", "false");
                    dropdown.classList.remove("show");
                } else {
                    toggle.setAttribute("aria-expanded", "true");
                    dropdown.classList.add("show");
                }
            });
        });
    }

    // Comportamiento hover en escritorio
    if (window.innerWidth > 991) {
        document.querySelectorAll(".dropdown").forEach(function (dropdown) {
            dropdown.addEventListener("mouseenter", function () {
                const menu = this.querySelector(".dropdown-menu");
                if (menu) {
                    menu.style.display = "block";
                    menu.offsetHeight; // force reflow
                    menu.style.opacity = "1";
                    menu.style.transform = "translateY(0) scale(1)";
                }
            });
            dropdown.addEventListener("mouseleave", function () {
                const menu = this.querySelector(".dropdown-menu");
                if (menu) {
                    menu.style.opacity = "0";
                    menu.style.transform = "translateY(-10px) scale(0.95)";
                    setTimeout(function () {
                        if (menu.style.opacity === "0") {
                            menu.style.display = "none";
                        }
                    }, 300);
                }
            });
        });
    }

    // Reset al redimensionar la ventana
    let resizeTimer;
    window.addEventListener("resize", function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (window.innerWidth > 991 && navbarCollapse.classList.contains("show")) {
                closeMobileMenu();
            }
        }, 250);
    });

    // Accesibilidad: Cerrar con Escape
    document.addEventListener("keydown", function (e) {
        if (e.key === "Escape" && navbarCollapse.classList.contains("show")) {
            closeMobileMenu();
        }
    });

    // Evitar scroll del fondo en dispositivos táctiles
    document.addEventListener("touchmove", function (e) {
        if (window.isMobileMenuOpen) {
            // Permitir scroll solo dentro del navbar-nav
            const isInsideMenu = e.target.closest(".navbar-collapse");
            if (!isInsideMenu && e.cancelable) {
                e.preventDefault();
            }
        }
    }, { passive: false });
});
