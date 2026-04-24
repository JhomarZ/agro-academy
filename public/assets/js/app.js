/**
 * public/assets/js/app.js
 * Utilidades globales del panel admin.
 * Academy — Industria Agroecológica Tocache SAC | AlfilTech
 */

(function () {
    'use strict';

    // ── Spinner CSS — inyectado una sola vez ─────────────────────────────────
    var style = document.createElement('style');
    style.textContent = [
        '@keyframes spin { to { transform: rotate(360deg); } }',
        '.btn-spinner {',
        '  display: inline-block;',
        '  width: 13px; height: 13px;',
        '  border: 2px solid rgba(255,255,255,.35);',
        '  border-top-color: #fff;',
        '  border-radius: 50%;',
        '  animation: spin .6s linear infinite;',
        '  vertical-align: middle;',
        '  margin-right: 6px;',
        '  flex-shrink: 0;',
        '}',
    ].join('\n');
    document.head.appendChild(style);

    // ── submit-once — previene doble envío ───────────────────────────────────
    function initSubmitOnce() {
        document.querySelectorAll('form[data-submit-once="true"]').forEach(function (form) {
            var submitted = false;

            form.addEventListener('submit', function (e) {
                if (submitted) {
                    e.preventDefault();
                    return;
                }

                // Validación nativa del navegador: si el form no es válido
                // el navegador lo bloquea antes de llegar aquí; solo marcamos
                // submitted cuando efectivamente se va a enviar.
                submitted = true;

                var btn = form.querySelector('button[type="submit"]');
                if (!btn) return;

                // Guardar dimensiones para evitar salto visual
                btn.style.minWidth = btn.offsetWidth + 'px';

                btn.disabled = true;
                btn.innerHTML =
                    '<span class="btn-spinner"></span> Guardando\u2026';
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initSubmitOnce);
    } else {
        initSubmitOnce();
    }

})();
