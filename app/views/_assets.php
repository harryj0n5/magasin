<?php
/**
 * Styles et script communs ajoutés par ce gabarit (fil d'Ariane, filtres, graphique, notification,
 * double envoi). Le nonce CSP autorise ce bloc sans ouvrir la politique de sécurité.
 * @var string $nonce
 */
?>
<style nonce="<?= e($nonce) ?>">
.breadcrumb { margin: 0 0 1rem; font-size: .875rem; }
.breadcrumb ol { display: flex; flex-wrap: wrap; gap: .25rem; list-style: none; margin: 0; padding: 0; }
.breadcrumb li + li::before { content: "›"; margin-right: .25rem; opacity: .6; }
.breadcrumb [aria-current="page"] { font-weight: 600; }
.notice { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; margin: 0 0 1rem; padding: .625rem .875rem; border: 1px solid currentColor; border-radius: .5rem; }
.notice .icon { width: 1.25rem; height: 1.25rem; flex: none; }
.notice form { margin: 0; }
.filters { display: flex; flex-wrap: wrap; align-items: flex-end; gap: .75rem 1rem; margin: 0 0 1rem; }
.filters .field { margin: 0; }
.filters input[type="search"] { min-width: 14rem; }
.filters .check { display: flex; align-items: center; gap: .375rem; padding-bottom: .5rem; }
.th-sort { color: inherit; text-decoration: none; white-space: nowrap; }
.th-sort:hover, .th-sort:focus-visible { text-decoration: underline; }
.sort-mark { margin-left: .25rem; }
.error-summary { margin: 0 0 1rem; padding: .75rem 1rem; border: 2px solid currentColor; border-radius: .5rem; }
.error-summary ul { margin: .25rem 0 0; padding-left: 1.25rem; }
.history { list-style: none; margin: 0; padding: 0; }
.history li { padding: .5rem 0; border-top: 1px solid rgba(128,128,128,.3); }
.history li:first-child { border-top: 0; }
.history small { display: block; opacity: .75; }
.chart { width: 100%; max-width: 36rem; height: auto; }
.chart text { fill: currentColor; font-size: 13px; }
.chart .bar-ok { fill: #2f855a; } .chart .bar-low { fill: #c27803; } .chart .bar-out { fill: #c53030; }
.period { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; margin: 0 0 1rem; }
.period a { padding: .25rem .75rem; border: 1px solid currentColor; border-radius: 2rem; text-decoration: none; }
.period a[aria-current="true"] { font-weight: 700; text-decoration: underline; }
.source { font-size: .8125rem; opacity: .8; }
.btn[disabled], button[disabled] { opacity: .6; cursor: progress; }
</style>
<script nonce="<?= e($nonce) ?>">
// Un formulaire POST ne part qu'une fois : le bouton est désactivé et indique que l'envoi est en cours.
(function () {
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') { return; }
        if (form.dataset.sent === '1') { event.preventDefault(); return; }
        form.dataset.sent = '1';
        var label = form.dataset.loading;
        form.querySelectorAll('button[type="submit"]').forEach(function (button) {
            button.setAttribute('aria-busy', 'true');
            if (label && !button.classList.contains('link')) { button.dataset.label = button.textContent; button.textContent = label; }
            setTimeout(function () { button.disabled = true; }, 0);
        });
    });
    // Retour arrière du navigateur : on réactive les formulaires.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) { return; }
        document.querySelectorAll('form[data-sent]').forEach(function (form) {
            delete form.dataset.sent;
            form.querySelectorAll('button[type="submit"]').forEach(function (button) {
                button.disabled = false; button.removeAttribute('aria-busy');
                if (button.dataset.label) { button.textContent = button.dataset.label; }
            });
        });
    });
})();
</script>
