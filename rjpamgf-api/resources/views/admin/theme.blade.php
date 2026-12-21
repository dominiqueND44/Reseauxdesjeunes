{{-- Thème clair / sombre : appliqué avant l'affichage pour éviter un flash. Choix mémorisé dans le navigateur, sinon réglage du système. --}}
<script>
    (function () {
        var theme = null;
        try { theme = localStorage.getItem('rjp-admin-theme'); } catch (e) {}
        if (theme !== 'light' && theme !== 'dark') {
            theme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        document.documentElement.setAttribute('data-theme', theme);
    })();
</script>
