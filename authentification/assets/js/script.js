// assets/js/script.js

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form');
    const pass = document.getElementById('password');
    const confirm = document.getElementById('password_confirm');

    // Validation côté client (en complément du serveur)
    if (form && pass && confirm) {
        form.addEventListener('submit', (e) => {
            if (pass.value.length < 8) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères.');
                pass.focus();
                return;
            }
            if (pass.value !== confirm.value) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                confirm.focus();
                return;
            }
        });
    }

    // Auto-hide des alertes après 6 secondes
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity .5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 6000);
    });
});