document.addEventListener('DOMContentLoaded', () => {
    // Animation des statistiques
    const cards = document.querySelectorAll('.stat-card, .student-stat-card');

    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(12px)';

        setTimeout(() => {
            card.style.transition = 'all 0.4s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 80);
    });

    // Animation du graphique
    document.querySelectorAll('.bar').forEach((bar) => {
        const height = bar.style.height;
        bar.style.height = '0';

        setTimeout(() => {
            bar.style.height = height;
        }, 250);
    });

    // État de chargement discret sur les formulaires POST
    document.querySelectorAll('form.student-form').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.disabled) {
                btn.classList.add('btn-loading');
                btn.disabled = true;
                btn.dataset.originalText = btn.textContent;
                btn.textContent = 'Traitement en cours...';
            }
        });
    });

    // Fermeture douce ou atténuation des messages de succès après 6 secondes
    const successAlert = document.querySelector('.alert-success');
    if (successAlert) {
        setTimeout(() => {
            successAlert.style.transition = 'opacity 0.5s ease';
            successAlert.style.opacity = '0.85';
        }, 6000);
    }
});
