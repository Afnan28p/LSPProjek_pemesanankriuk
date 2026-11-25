import { kirimJson } from './http';

// Store Alpine "keranjang": cerminan keranjang di server. Server adalah sumber kebenaran: setiap aksi dikirim ke
// server, dan tampilan baru berubah setelah server membalas dengan keranjang terbaru (harga, total, dan
// ketersediaan dihitung di server, tidak pernah di browser).
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    const alamat = () => (document.querySelector('meta[name="url-keranjang"]')?.content ?? '/keranjang').replace(/\/$/, '');
    const MAKS = 20;

    Alpine.store('keranjang', {
        jumlah: 0,
        total: 0,
        totalFormat: 'Rp 0',
        items: [],

        // Permintaan dijalankan satu per satu. Tanpa antrean, ketukan cepat bisa membuat balasan tiba tidak berurutan
        // dan tampilan menunjukkan angka yang sudah usang.
        antre: Promise.resolve(),

        /** Dipanggil sekali saat halaman dimuat dengan keadaan keranjang dari server. */
        isi(data) {
            this.terapkan(data);
        },

        terapkan(data) {
            if (!data) return;

            this.jumlah = data.jumlah;
            this.total = data.total;
            this.totalFormat = data.totalFormat;
            this.items = data.items;

            // Menu yang dikeluarkan otomatis (habis atau dihapus) dijelaskan kepada pengguna.
            (data.pesan ?? []).forEach((pesan) => window.toast(pesan, 'warning'));
        },

        qty(id) {
            return this.items.find((item) => item.id === Number(id))?.jumlah ?? 0;
        },

        inisial(nama) {
            return nama.split(' ').filter(Boolean).slice(0, 2).map((kata) => kata[0].toUpperCase()).join('');
        },

        /** Menambah $jumlah porsi (dipakai tombol "Tambah ke keranjang" di modal detail; tiap klik menambah). */
        tambah(id, jumlah = 1) {
            return this.antreKan(() => ({ jalur: '/tambah', method: 'POST', data: { menu_id: Number(id), jumlah }, toast: true }));
        },

        /**
         * Tombol "Tambah" di kartu menu. Bila menu sudah masuk (misalnya klik ganda sebelum balasan pertama tiba),
         * klik berikutnya diabaikan: tombol ini hanya untuk memasukkan, penambahan lanjutan lewat stepper.
         */
        tambahSekali(id) {
            return this.antreKan(() => (this.qty(id) > 0 ? null : { jalur: '/tambah', method: 'POST', data: { menu_id: Number(id), jumlah: 1 }, toast: true }));
        },

        ubah(id, jumlah) {
            return this.antreKan(() => ({ jalur: `/${id}`, method: 'PATCH', data: { jumlah } }));
        },

        /**
         * Tombol "+" pada stepper. Jumlah baru dihitung SAAT GILIRAN permintaan ini tiba (di dalam antrean), bukan saat
         * diklik: kalau dihitung saat klik, lima klik cepat semuanya membaca jumlah lama dan mengirim angka yang sama.
         */
        naikkan(id) {
            return this.antreKan(() => {
                const sekarang = this.qty(id);

                return sekarang < 1 || sekarang >= MAKS ? null : { jalur: `/${id}`, method: 'PATCH', data: { jumlah: sekarang + 1 } };
            });
        },

        /** Tombol "-": mengurangi satu porsi; pada jumlah 1 berarti menghapus menu dari keranjang. */
        kurangi(id) {
            return this.antreKan(() => {
                const sekarang = this.qty(id);

                if (sekarang < 1) return null;

                return sekarang === 1
                    ? { jalur: `/${id}`, method: 'DELETE', toast: true }
                    : { jalur: `/${id}`, method: 'PATCH', data: { jumlah: sekarang - 1 } };
            });
        },

        hapus(id) {
            return this.antreKan(() => ({ jalur: `/${id}`, method: 'DELETE', toast: true }));
        },

        /**
         * Memasukkan permintaan ke antrean. $buat dijalankan ketika giliran tiba dan mengembalikan rincian permintaan,
         * atau null bila tidak ada yang perlu dikirim (keadaan sudah berubah oleh permintaan sebelumnya).
         */
        antreKan($buat) {
            const tugas = this.antre.then(async () => {
                const permintaan = $buat();

                if (!permintaan) return true;

                const { ok, data: isi } = await kirimJson(alamat() + permintaan.jalur, { method: permintaan.method, data: permintaan.data });

                // Pada kegagalan aturan (422) server tetap mengirim keranjang terbaru, jadi tampilan ikut dikoreksi.
                this.terapkan(isi?.keranjang);

                if (ok && permintaan.toast) window.toast(isi.pesan, 'success');

                return ok;
            });

            this.antre = tugas.catch(() => {});

            return tugas;
        },
    });
});
