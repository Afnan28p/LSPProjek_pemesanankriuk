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

    // Dipasang pada <dialog> modal dan sheet. (1) Bottom sheet di mobile: pegangan bisa diseret ke bawah; lewat ambang
    // menutup, kurang dari itu kembali ke tempatnya. (2) Form di dalamnya: isian required yang kosong membatalkan
    // pengiriman, ditandai aria-invalid, dan dialog bergetar pendek.
    Alpine.data('tarikSheet', () => ({
        awal: null,
        jarak: 0,

        mulai(e) {
            this.awal = e.clientY;
            this.jarak = 0;
            e.currentTarget.setPointerCapture(e.pointerId);
            this.$root.style.transition = 'none';
        },

        geser(e) {
            if (this.awal === null) return;

            this.jarak = Math.max(0, e.clientY - this.awal);
            this.$root.style.transform = `translateY(${this.jarak}px)`;
        },

        lepas() {
            if (this.awal === null) return;

            const dialog = this.$root;
            const tutup = this.jarak > Math.min(120, dialog.offsetHeight / 3);

            this.awal = null;
            dialog.style.transition = 'transform 200ms ease';
            dialog.style.transform = tutup ? 'translateY(100%)' : '';

            if (tutup) {
                setTimeout(() => {
                    dialog.close();
                    dialog.style.transform = '';
                    dialog.style.transition = '';
                }, 200);
            }
        },

        periksaWajib(e) {
            const kosong = [...e.target.elements].filter((el) => el.required && !String(el.value).trim());

            if (kosong.length === 0) return;

            e.preventDefault();
            e.stopPropagation();
            kosong.forEach((el) => {
                el.setAttribute('aria-invalid', 'true');
                el.addEventListener('input', () => el.value.trim() && el.removeAttribute('aria-invalid'), { once: true });
            });
            kosong[0].focus();
            window.toast('Isi dulu kolom yang wajib diisi.', 'warning');

            if (!kurangiGerak()) {
                this.$root.classList.remove('getar');
                void this.$root.offsetWidth; // memaksa reflow agar animasi bisa diputar ulang
                this.$root.classList.add('getar');
            }
        },
    }));
});

/** Memutar ulang animasi CSS pada elemen (kelas dilepas, reflow, lalu dipasang lagi). */
function putarUlang(el, kelas) {
    el.classList.remove(kelas);
    void el.offsetWidth; // memaksa reflow agar animasi bisa diputar ulang
    el.classList.add(kelas);
}

/** Badge jumlah keranjang memantul, lalu maskot kecil muncul di atas ikon keranjang dan bergoyang sebentar. */
export function pantulkanBadge() {
    if (kurangiGerak()) return;

    document.querySelectorAll('[data-badge-keranjang]').forEach((el) => putarUlang(el, 'pantul'));
    document.querySelectorAll('[data-maskot-keranjang]').forEach((el) => putarUlang(el, 'maskot-goyang'));
}

/**
 * Salinan kecil foto menu melayang dari kartu (atau popup detail) ke ikon keranjang yang sedang terlihat: header di
 * desktop, navigasi bawah di mobile. Setelah sampai, badge memantul. Dilewati bila pengguna memilih "kurangi gerakan".
 */
export function terbangKeKeranjang(sumber) {
    if (!sumber || kurangiGerak()) return;

    const foto = sumber.matches?.('img') ? sumber : sumber.closest?.('[data-kartu-menu]')?.querySelector('[data-foto]');
    const tujuan = [...document.querySelectorAll('[data-target-keranjang], [data-target-keranjang-mobile]')].find((el) => el.getClientRects().length > 0);

    if (!foto || !tujuan) return;

    const a = foto.getBoundingClientRect();
    const b = tujuan.getBoundingClientRect();
    const klon = foto.cloneNode();

    klon.alt = '';
    klon.removeAttribute('x-ref');
    Object.assign(klon.style, {
        position: 'fixed', left: `${a.left}px`, top: `${a.top}px`, width: `${a.width}px`, height: `${a.height}px`,
        margin: 0, borderRadius: '1rem', objectFit: 'cover', zIndex: 80, pointerEvents: 'none',
    });

    // Dari dalam popup (<dialog> di top layer) salinannya ikut di dalam dialog agar tidak tertutup.
    (foto.closest('dialog[open]') ?? document.body).append(klon);

    const dx = b.left + b.width / 2 - (a.left + a.width / 2);
    const dy = b.top + b.height / 2 - (a.top + a.height / 2);

    klon.animate(
        [
            { transform: 'translate(0, 0) scale(1)', opacity: 1 },
            { transform: `translate(${dx * 0.5}px, ${dy * 0.5 - 60}px) scale(0.45)`, opacity: 0.95, offset: 0.5 },
            { transform: `translate(${dx}px, ${dy}px) scale(0.08)`, opacity: 0.5 },
        ],
        { duration: 700, easing: 'cubic-bezier(0.45, 0, 0.7, 0.35)' },
    ).finished.then(() => {
        klon.remove();
        pantulkanBadge();
    });
}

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
