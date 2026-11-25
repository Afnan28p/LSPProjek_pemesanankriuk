{{-- Dijalankan sebelum render supaya halaman tidak berkedip terang lalu gelap. --}}
{{-- localStorage "tema" berisi: light, dark, atau system (default). --}}
<script>
    (function () {
        try {
            var tema = localStorage.getItem('tema') || 'system';
            var gelap = tema === 'dark' || (tema === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', gelap);
        } catch (e) {}
    })();
</script>
