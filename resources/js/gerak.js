// Gerak dan interaksi tampilan (Langkah R1): carousel hero, animasi "muncul saat terlihat", dan animasi
// "terbang ke keranjang". Semua memakai fitur bawaan browser (CSS scroll-snap, IntersectionObserver, Web Animations),
// tanpa library. Pengguna yang memilih "kurangi gerakan" di sistemnya tidak mendapat animasi dan autoplay.
export const kurangiGerak = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// localStorage bisa melempar error (mode privat, penyimpanan diblokir); pilihan "jangan tampilkan lagi" cukup hilang saja.
window.bacaLokal = (kunci) => {
    try {
        return localStorage.getItem(kunci);
    } catch (e) {
        return null;
    }
};
window.simpanLokal = (kunci, nilai) => {
    try {
        localStorage.setItem(kunci, nilai);
    } catch (e) {
        // abaikan
    }
};

document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    // Carousel: jalur ber-scroll-snap (geser jari bawaan browser), tombol dan titik menggulir jalur, autoplay 5 detik
    // yang berhenti saat kursor/fokus ada di carousel, tab tidak terlihat, atau pengguna menekan tombol jeda.
    Alpine.data('carousel', ({ jumlah }) => ({
        indeks: 0,
        dihentikan: false,
        bisaAutoplay: jumlah > 1 && !kurangiGerak(),
        alasanJeda: new Set(),
        timer: null,

        init() {
            this.tandaiSlide();

            if (this.bisaAutoplay) {
                this.timer = setInterval(() => {
                    if (!this.dihentikan && this.alasanJeda.size === 0 && document.visibilityState === 'visible') this.ke(this.indeks + 1);
                }, 5000);
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        jeda(alasan) {
            this.alasanJeda.add(alasan);
        },

        lanjut(alasan) {
            this.alasanJeda.delete(alasan);
        },

        ke(i) {
            this.indeks = (i + jumlah) % jumlah;
            this.$refs.jalur.scrollTo({ left: this.indeks * this.$refs.jalur.clientWidth, behavior: kurangiGerak() ? 'auto' : 'smooth' });
            this.tandaiSlide();
        },

        /** Dipanggil saat jalur digeser jari: indeks mengikuti slide yang sedang terlihat. */
        sinkron() {
            this.indeks = Math.round(this.$refs.jalur.scrollLeft / this.$refs.jalur.clientWidth);
            this.tandaiSlide();
        },

        /** Slide yang tidak terlihat dibuat inert: isinya tidak bisa difokus Tab dan tidak dibaca pembaca layar. */
        tandaiSlide() {
            [...this.$refs.jalur.children].forEach((slide, i) => (slide.inert = i !== this.indeks));
        },
    }));
});

// Elemen [data-muncul] memudar dan naik sedikit saat pertama kali masuk layar, sekali saja.
function pasangMuncul() {
    const elemen = document.querySelectorAll('[data-muncul]:not(.terlihat)');

    if (kurangiGerak() || !('IntersectionObserver' in window)) {
        elemen.forEach((el) => el.classList.add('terlihat'));

        return;
    }

    const pengamat = new IntersectionObserver(
        (entri) => {
            entri.forEach(({ isIntersecting, target }) => {
                if (!isIntersecting) return;

                target.classList.add('terlihat');
                pengamat.unobserve(target);
            });
        },
        { rootMargin: '0px 0px -10% 0px' },
    );

    elemen.forEach((el) => pengamat.observe(el));
}

document.addEventListener('DOMContentLoaded', pasangMuncul);
