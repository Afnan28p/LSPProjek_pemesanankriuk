// Komponen Alpine untuk pemilih tema (terang / gelap / ikuti sistem).
// Kunci localStorage "tema" sama dengan yang dibaca partials/theme-script sebelum render.
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    Alpine.data('tema', () => ({
        pilihan: 'system',
        buka: false,
        mq: window.matchMedia('(prefers-color-scheme: dark)'),

        init() {
            try {
                this.pilihan = localStorage.getItem('tema') || 'system';
            } catch (e) {}

            // Saat memilih "sistem", tema ikut berubah ketika pengaturan OS berubah.
            this.mq.addEventListener('change', () => {
                if (this.pilihan === 'system') this.terapkan();
            });
        },

        set(pilihan) {
            this.pilihan = pilihan;
            try {
                localStorage.setItem('tema', pilihan);
            } catch (e) {}
            this.terapkan();
            this.buka = false;
        },

        terapkan() {
            const gelap = this.pilihan === 'dark' || (this.pilihan === 'system' && this.mq.matches);
            document.documentElement.classList.toggle('dark', gelap);
        },

        get label() {
            return { light: 'terang', dark: 'gelap', system: 'ikuti sistem' }[this.pilihan];
        },
    }));
});
