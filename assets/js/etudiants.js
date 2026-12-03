document.addEventListener('DOMContentLoaded', () => {
    const deleteForms = document.querySelectorAll('.delete-form');

    deleteForms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            const studentName = form.getAttribute('data-student-name') || 'cet étudiant';
            const confirmed = window.confirm(
                `Confirmez-vous la suppression définitive de ${studentName} ?`
            );

            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
});
