// Badge "menunggu" di sidebar admin dan polling yang memperbaruinya. Polling dipilih karena sederhana (satu route JSON
// biasa, tanpa server WebSocket). Tiap 15 detik browser menanyakan jumlah akun, pesanan, dan pembayaran yang menunggu;
// bila ada yang bertambah, muncul toast. Pengecekan dilewati saat tab tidak terlihat dan dilanjutkan segera saat tab
// terlihat lagi.
const JEDA_MS = 15_000;

const PESAN = {
    pesanan: (n) => (n > 1 ? `Ada ${n} pesanan baru` : 'Ada pesanan baru'),
    pembayaran: (n) => (n > 1 ? `Ada ${n} bukti pembayaran baru` : 'Ada bukti pembayaran baru'),
    akun: (n) => (n > 1 ? `Ada ${n} pendaftar akun baru` : 'Ada pendaftar akun baru'),
};

document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    // Dibaca oleh badge sidebar dan kartu stat di dashboard (x-text), jadi keduanya berubah bersamaan.
    Alpine.store('menunggu', {
        akun: 0,
        pesanan: 0,
        pembayaran: 0,

        isi(data) {
            this.akun = Number(data.akun) || 0;
            this.pesanan = Number(data.pesanan) || 0;
            this.pembayaran = Number(data.pembayaran) || 0;
        },
    });

    // Halaman Kesehatan sistem: memperbarui isinya tiap 30 detik (hanya saat tab terlihat) dan saat tombol Periksa ulang ditekan.
    Alpine.data('pantauKesehatan', ({ url }) => ({
        sibuk: false,
        gagal: false,
        timer: null,

        init() {
            this.jadwalkan();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        jadwalkan() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.periksa(), 30_000);
        },

        kembaliTerlihat() {
            if (document.visibilityState === 'visible') this.periksa();
        },

        async periksa() {
            if (this.sibuk || document.visibilityState !== 'visible') return;

            this.sibuk = true;

            try {
                const respons = await fetch(`${url}?partial=1`, { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'XMLHttpRequest' } });

                if (!respons.ok) throw new Error(respons.status);

                this.$refs.isi.innerHTML = await respons.text();
                this.gagal = false;
            } catch (e) {
                this.gagal = true;
            } finally {
                this.sibuk = false;
                this.jadwalkan();
            }
        },
    }));

    Alpine.data('pantauAdmin', ({ url }) => ({
        timer: null,
        sedangMemuat: false,
        berhenti: false,

        init() {
            this.jadwalkan();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        jadwalkan() {
            clearTimeout(this.timer);

            if (!this.berhenti) this.timer = setTimeout(() => this.periksa(), JEDA_MS);
        },

        kembaliTerlihat() {
            if (document.visibilityState === 'visible') this.periksa();
        },

        async periksa() {
            if (this.berhenti || this.sedangMemuat || document.visibilityState !== 'visible') return;

            this.sedangMemuat = true;

            try {
                const respons = await fetch(url, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                // Sesi habis atau akses dicabut: berhenti diam-diam (halaman berikutnya akan meminta masuk lagi).
                if ([401, 403, 419].includes(respons.status)) {
                    this.berhenti = true;

                    return;
                }

                if (respons.ok) this.terapkan(await respons.json());
            } catch (e) {
                // Jaringan putus sebentar: coba lagi di putaran berikutnya tanpa mengganggu admin.
            } finally {
                this.sedangMemuat = false;
                this.jadwalkan();
            }
        },

        terapkan(data) {
            const toko = Alpine.store('menunggu');

            for (const kunci of Object.keys(PESAN)) {
                const naik = Number(data[kunci]) - toko[kunci];

                if (naik > 0) window.toast(PESAN[kunci](naik), 'info');
            }

            toko.isi(data);
        },
    }));
});
