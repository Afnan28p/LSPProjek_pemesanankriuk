import { kirimJson } from './http';
import { terbangKeKeranjang } from './gerak';

// Store Alpine "keranjang": cerminan keranjang di server. Server adalah sumber kebenaran: harga, total, dan
// ketersediaan dihitung di server, tidak pernah di browser. Pengecualian (Langkah R1): tombol +/- pada stepper mengubah
// angka JUMLAH di layar seketika (optimistic update) sambil menunggu server; bila server menolak, angka kembali ke
// semula dan toast galat muncul (dari http.js). Total tetap menunggu balasan server.
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    const alamat = () => (document.querySelector('meta[name="url-keranjang"]')?.content ?? '/keranjang').replace(/\/$/, '');
    const MAKS = 20;

    // Tombol "Lihat keranjang" di toast: membuka sheet keranjang (di halaman /keranjang sendiri tidak perlu).
    const aksiLihat = () => (window.location.pathname.replace(/\/$/, '') === new URL(alamat(), window.location.origin).pathname
        ? null
        : { label: 'Lihat keranjang', onClick: () => window.dispatchEvent(new CustomEvent('modal-buka', { detail: 'keranjang' })) });

    // Suara brand saat menu masuk keranjang (sekali per interaksi). Nama diambil dari keranjang terbaru balasan server.
    const pesanMasuk = (id) => (isi) => {
        const nama = isi?.keranjang?.items?.find((i) => i.id === Number(id))?.nama;

        return nama ? `Kukuruyuk! ${nama} masuk keranjang.` : isi.pesan;
    };

    Alpine.store('keranjang', {
        jumlah: 0,
        total: 0,
        totalFormat: 'Rp 0',
        items: [],

        /** Menu yang akan dihapus lewat dialog konfirmasi (dibaca dialog di layouts.app). */
        calonHapus: null,

        // Permintaan dijalankan satu per satu. Tanpa antrean, ketukan cepat bisa membuat balasan tiba tidak berurutan
        // dan tampilan menunjukkan angka yang sudah usang.
        antre: Promise.resolve(),

        // Banyaknya perubahan jumlah optimistis yang belum dibalas server. Balasan di tengah rangkaian ketukan tidak
        // ditampilkan (angkanya sudah tertinggal dari layar); balasan terakhir yang menyamakan tampilan dengan server.
        tertunda: 0,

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

        /**
         * Menambah $jumlah porsi (popup detail; tiap klik menambah). $sumber: elemen foto/kartu asal animasi
         * "terbang ke keranjang". Mengembalikan Promise<boolean> (berhasil atau tidak).
         */
        tambah(id, jumlah = 1, sumber = null) {
            terbangKeKeranjang(sumber);

            return this.antreKan(() => ({ jalur: '/tambah', method: 'POST', data: { menu_id: Number(id), jumlah }, toast: aksiLihat() ?? true, pesan: pesanMasuk(id) }));
        },

        /**
         * Tombol "Tambah" di kartu menu. Bila menu sudah masuk (misalnya klik ganda sebelum balasan pertama tiba),
         * klik berikutnya diabaikan: tombol ini hanya untuk memasukkan, penambahan lanjutan lewat stepper.
         */
        tambahSekali(id, sumber = null) {
            if (this.qty(id) === 0) terbangKeKeranjang(sumber);

            return this.antreKan(() => (this.qty(id) > 0 ? null : { jalur: '/tambah', method: 'POST', data: { menu_id: Number(id), jumlah: 1 }, toast: aksiLihat() ?? true, pesan: pesanMasuk(id) }));
        },

        ubah(id, jumlah) {
            return this.antreKan(() => ({ jalur: `/${id}`, method: 'PATCH', data: { jumlah } }));
        },

        /** Tombol "+": angka di layar langsung naik, lalu dikirim ke server. */
        naikkan(id) {
            const sekarang = this.qty(id);

            return sekarang < 1 || sekarang >= MAKS ? Promise.resolve(true) : this.ubahOptimis(id, sekarang + 1);
        },

        /** Tombol "-": angka di layar langsung turun; pada jumlah 1 berarti menghapus menu (bisa diurungkan dari toast). */
        kurangi(id) {
            const sekarang = this.qty(id);

            if (sekarang < 1) return Promise.resolve(true);

            return sekarang === 1 ? this.hapus(id) : this.ubahOptimis(id, sekarang - 1);
        },

        /**
         * Jumlah baru dihitung SAAT KLIK dari angka di layar (yang sudah ikut ketukan sebelumnya), lalu dikirim berurutan,
         * jadi lima ketukan cepat menghasilkan lima permintaan 2, 3, 4, 5, 6 dan server berakhir di angka yang sama dengan layar.
         */
        ubahOptimis(id, jumlah) {
            const item = this.items.find((i) => i.id === Number(id));
            const semula = item.jumlah;

            item.jumlah = jumlah;
            this.jumlah += jumlah - semula;
            this.tertunda++;

            return this.antreKan(() => ({ jalur: `/${id}`, method: 'PATCH', data: { jumlah }, optimis: { id: Number(id), semula } }));
        },

        /** Menghapus menu; toast "Urungkan" memasukkannya kembali dengan jumlah semula (selama toast masih tampil, 5 detik). */
        hapus(id) {
            const lama = this.items.find((i) => i.id === Number(id));
            const urungkan = lama ? { label: 'Urungkan', onClick: () => this.tambah(lama.id, lama.jumlah) } : true;

            return this.antreKan(() => ({ jalur: `/${id}`, method: 'DELETE', toast: urungkan }));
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

                if (permintaan.optimis) {
                    this.tertunda--;

                    if (!ok) {
                        // Ditolak: kembali ke angka semula. Balasan 422 membawa keranjang terbaru, dan itu yang dipakai bila ada.
                        const item = this.items.find((i) => i.id === permintaan.optimis.id);

                        if (isi?.keranjang) {
                            this.terapkan(isi.keranjang);
                        } else if (item) {
                            this.jumlah -= item.jumlah - permintaan.optimis.semula;
                            item.jumlah = permintaan.optimis.semula;
                        }
                    } else if (this.tertunda === 0) {
                        this.terapkan(isi?.keranjang);
                    }

                    return ok;
                }

                // Pada kegagalan aturan (422) server tetap mengirim keranjang terbaru, jadi tampilan ikut dikoreksi.
                this.terapkan(isi?.keranjang);

                if (ok && permintaan.toast) {
                    const aksi = permintaan.toast === true ? {} : { aksi: permintaan.toast };

                    window.toast(permintaan.pesan ? permintaan.pesan(isi) : isi.pesan, 'success', permintaan.pesan ? { ...aksi, maskot: true } : aksi);
                }

                return ok;
            });

            this.antre = tugas.catch(() => {});

            return tugas;
        },
    });
});
