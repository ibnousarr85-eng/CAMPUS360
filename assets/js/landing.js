document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // NAVIGATION MOBILE
    // ==========================================

    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');

    if (menuToggle && navLinks) {

        menuToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });

        // Fermer le menu après avoir cliqué sur un lien
        navLinks.querySelectorAll('a').forEach(link => {

            link.addEventListener('click', () => {
                navLinks.classList.remove('open');
            });

        });

    }


    // ==========================================
    // EFFET DE LA BARRE DE NAVIGATION
    // ==========================================

    const navbar = document.getElementById('navbar');

    function updateNavbar() {

        if (!navbar) return;

        if (window.scrollY > 30) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }

    }

    window.addEventListener('scroll', updateNavbar);
    updateNavbar();


    // ==========================================
    // ANIMATION DES SECTIONS AU DÉFILEMENT
    // ==========================================

    const elements = document.querySelectorAll(
        '.program-card, .feature-card'
    );

    if ('IntersectionObserver' in window) {

        const observer = new IntersectionObserver((entries, obs) => {

            entries.forEach(entry => {

                if (entry.isIntersecting) {

                    entry.target.classList.add('visible');

                    obs.unobserve(entry.target);

                }

            });

        }, {
            threshold: 0.12
        });

        elements.forEach(element => {
            element.classList.add('reveal');
            observer.observe(element);
        });

    }

});