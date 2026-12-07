/*
 * Affiche / masque un champ mot de passe.
 *
 * Utilisation :
 *   <button type="button" data-password-toggle="password">…</button>
 *
 * Le bouton peut contenir deux icônes .password-icon-show et
 * .password-icon-hide ; l'une des deux est affichée selon l'état.
 */
(function () {
    'use strict';

    function togglePassword(button) {
        var targetId = button.getAttribute('data-password-toggle');
        var input = targetId ? document.getElementById(targetId) : null;

        if (!input) {
            return;
        }

        var shouldShow = input.type === 'password';
        input.type = shouldShow ? 'text' : 'password';

        var label = shouldShow ? 'Masquer le mot de passe' : 'Afficher le mot de passe';
        button.setAttribute('aria-label', label);
        button.setAttribute('title', label);
        button.setAttribute('aria-pressed', shouldShow ? 'true' : 'false');

        var showIcon = button.querySelector('.password-icon-show');
        var hideIcon = button.querySelector('.password-icon-hide');

        if (showIcon) {
            showIcon.classList.toggle('d-none', shouldShow);
        }
        if (hideIcon) {
            hideIcon.classList.toggle('d-none', !shouldShow);
        }
    }

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            togglePassword(button);
        });
    });
})();
