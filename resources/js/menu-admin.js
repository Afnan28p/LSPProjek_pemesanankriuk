import { kirimJson } from './http';

// Interaksi halaman admin menu: toggle cepat dan pratinjau harga. Server tetap sumber kebenaran: tampilan baru berubah
// setelah server membalas, dan hasil akhirnya diambil dari balasan (bukan dari tebakan di browser).
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    /** Satu baris menu: dua toggle (tersedia dan populer) yang dikirim lewat PATCH tanpa reload. */
    Alpine.data('toggleMenu', ({ url, tersedia, populer }) => ({
        tersedia,
        populer,
        sibuk: false,

        async ubah(kolom) {
            if (this.sibuk) return;

            this.sibuk = true;

            // Nilai yang dikirim adalah kebalikan dari keadaan sekarang; tampilan baru berganti setelah server menjawab.
            const { ok, data } = await kirimJson(url, { method: 'PATCH', data: { [kolom]: !this[kolom] } });

            if (ok) {
                this.tersedia = data.tersedia;
                this.populer = data.populer;
                window.toast(data.pesan, 'success');
            }

            this.sibuk = false;
        },
    }));

    /** Pratinjau harga: "28000" atau "28.000" ditampilkan sebagai "Rp 28.000". */
    Alpine.data('pratinjauHarga', (awal = '') => ({
        harga: String(awal ?? ''),

        get format() {
            const angka = this.harga.replace(/\D+/g, '');

            return angka === '' ? 'Rp 0' : 'Rp ' + Number(angka).toLocaleString('id-ID');
        },
    }));
});
