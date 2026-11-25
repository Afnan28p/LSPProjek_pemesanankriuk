{{-- Dijalankan sebelum render supaya halaman tidak berkedip terang lalu gelap. --}}
{{-- localStorage "tema" berisi: light, dark, atau system (default). --}}
<script>
    // Kelas js: tanpa JavaScript, elemen beranimasi "muncul saat terlihat" langsung tampil (lihat app.css).
    document.documentElement.classList.add('js');
    (function () {
        try {
            var tema = localStorage.getItem('tema') || 'system';
            var gelap = tema === 'dark' || (tema === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', gelap);
        } catch (e) {}
    })();
</script>
