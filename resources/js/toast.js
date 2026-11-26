// Toast: store Alpine + fungsi global window.toast(pesan, tipe, opsi). Tampilannya di components/toast.blade.php.
// Tipe: success, error, warning, info.
// Opsi (semua opsional):
//   aksi:  { label, url } atau { label, onClick }  -> tombol di dalam toast ("Lihat keranjang", "Urungkan", ...)
//   getar: true                                     -> getaran pendek di ponsel (otomatis untuk error)
//   maskot: true                                    -> maskot Kriyuk mini menggantikan ikon (interaksi pelanggan, bukan error)
//   sistem: { judul, url }                          -> juga tampil sebagai notifikasi sistem bila tab sedang tidak terlihat
//                                                      dan pengguna sudah mengizinkan (lihat izinNotifikasi di bawah)
export const DURASI_TOAST = 5000;

const TIPE = ['success', 'error', 'warning', 'info'];
const BATAS = 3;

/** Notifikasi sistem (Notification API): hanya bila diizinkan dan tab sedang tidak dilihat; di tab yang terlihat cukup toast. */
export function notifikasiSistem(judul, isi, url) {
    if (!('Notification' in window) || Notification.permission !== 'granted' || document.visibilityState === 'visible') return;

    // Chrome Android menolak konstruktor Notification (hanya lewat service worker); toast di halaman tetap tampil.
    try {
        const n = new Notification(judul, { body: isi, tag: judul, lang: 'id' });

        n.onclick = () => {
            window.focus();
            if (url) window.location.href = url;
            n.close();
        };
    } catch (e) {
        // abaikan
    }
}

export const notifikasiDiizinkan = () => 'Notification' in window && Notification.permission === 'granted';

document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    let urutan = 0;

    Alpine.store('toast', {
        items: [],

        add(pesan, tipe = 'info', opsi = {}) {
            if (!pesan) return;

            tipe = TIPE.includes(tipe) ? tipe : 'info';
            this.items.push({ id: ++urutan, pesan: String(pesan), tipe, aksi: opsi.aksi ?? null, maskot: Boolean(opsi.maskot) && tipe !== 'error', keluar: false });

            // Maksimal tiga di layar; yang paling lama dibuang.
            while (this.items.length > BATAS) this.items.shift();

            if ((opsi.getar || tipe === 'error') && navigator.vibrate) navigator.vibrate(tipe === 'error' ? [40, 60, 40] : 60);

            if (opsi.sistem) notifikasiSistem(opsi.sistem.judul, pesan, opsi.sistem.url);
        },

        /** Keluar dengan pudar: ditandai dulu, baru dibuang setelah transisi selesai. */
        remove(id) {
            const item = this.items.find((i) => i.id === id);

            if (!item || item.keluar) return;

            item.keluar = true;
            setTimeout(() => (this.items = this.items.filter((i) => i.id !== id)), 200);
        },

        jalankanAksi(item) {
            if (item.aksi?.onClick) item.aksi.onClick();
            this.remove(item.id);
        },
    });

    // Satu toast: hitung mundur yang bisa dijeda (hover, fokus) dan digeser ke samping untuk menutup.
    Alpine.data('satuToast', (id) => ({
        sisa: DURASI_TOAST,
        mulaiPada: 0,
        timer: null,
        dijeda: false,
        x0: null,
        dx: 0,

        init() {
            this.lanjut();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        lanjut() {
            this.dijeda = false;
            this.mulaiPada = Date.now();
            this.timer = setTimeout(() => Alpine.store('toast').remove(id), this.sisa);
        },

        jeda() {
            if (this.dijeda) return;

            clearTimeout(this.timer);
            this.sisa -= Date.now() - this.mulaiPada;
            this.dijeda = true;
        },

        mulaiGeser(e) {
            if (e.pointerType === 'mouse') return;

            this.x0 = e.clientX;
            this.jeda();
        },

        geser(e) {
            if (this.x0 !== null) this.dx = e.clientX - this.x0;
        },

        lepasGeser() {
            if (this.x0 === null) return;

            this.x0 = null;

            if (Math.abs(this.dx) > 80) {
                Alpine.store('toast').remove(id);
            } else {
                this.dx = 0;
                this.lanjut();
            }
        },
    }));

    // Tombol "Aktifkan notifikasi" (detail pesanan, dashboard admin). Tanpa dukungan browser tombolnya tidak muncul.
    Alpine.data('izinNotifikasi', () => ({
        izin: 'Notification' in window ? Notification.permission : 'tidak-didukung',

        async minta() {
            this.izin = await Notification.requestPermission();

            window.toast(
                this.izin === 'granted'
                    ? 'Notifikasi aktif. Perubahan tetap diberitahukan walau tab ini tidak sedang dibuka.'
                    : 'Notifikasi tidak diizinkan. Perubahan tetap muncul sebagai pesan di halaman ini.',
                this.izin === 'granted' ? 'success' : 'info',
            );
        },
    }));

    // Bisa dipanggil dari mana saja, termasuk setelah fetch gagal: window.toast('Gagal menyimpan', 'error').
    window.toast = (pesan, tipe, opsi) => Alpine.store('toast').add(pesan, tipe, opsi);
});
