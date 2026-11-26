// Halaman detail pesanan memantau status lewat polling: setiap 10 detik browser bertanya ke server apakah status berubah.
// Polling dipilih karena sederhana (cukup satu route JSON biasa) dan tidak memerlukan server WebSocket atau layanan
// tambahan. Untuk aplikasi sekecil ini jeda beberapa detik tidak masalah. Berhenti saat tab tidak terlihat (hemat
// permintaan, kecuali notifikasi browser diizinkan) dan saat status sudah final (tidak akan berubah lagi).
import { notifikasiDiizinkan } from './toast';

const JEDA_MS = 10_000;

document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    Alpine.data('pantauPesanan', ({ url, versi, final }) => ({
        versi,
        final,
        timer: null,
        sedangMemuat: false,

        init() {
            this.jadwalkan();
        },

        destroy() {
            clearTimeout(this.timer);
        },

        jadwalkan() {
            clearTimeout(this.timer);

            if (!this.final) this.timer = setTimeout(() => this.periksa(), JEDA_MS);
        },

        /** Tab kembali terlihat: periksa sekarang juga, jangan menunggu jeda berikutnya. */
        kembaliTerlihat() {
            if (document.visibilityState === 'visible') this.periksa();
        },

        async periksa() {
            // Tab tersembunyi: lewati (dilanjutkan oleh kembaliTerlihat()), kecuali notifikasi browser diizinkan: perubahan status
            // lalu muncul sebagai notifikasi sistem.
            if (this.final || this.sedangMemuat || (document.visibilityState !== 'visible' && !notifikasiDiizinkan())) return;

            this.sedangMemuat = true;

            try {
                const respons = await fetch(`${url}?versi=${encodeURIComponent(this.versi)}`, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                // Sesi habis atau pesanan tidak lagi bisa dilihat: berhenti diam-diam, jangan membanjiri toast.
                if ([401, 403, 404, 419].includes(respons.status)) {
                    this.final = true;

                    return;
                }

                if (respons.ok) this.terapkan(await respons.json());
            } catch (e) {
                // Jaringan putus sebentar: coba lagi di putaran berikutnya tanpa mengganggu pengguna.
            } finally {
                this.sedangMemuat = false;
                this.jadwalkan();
            }
        },

        terapkan(data) {
            this.final = data.final;

            if (!data.html || data.versi === this.versi) return;

            const statusBerubah = this.$refs.isi.querySelector('[data-status-pesanan]')?.textContent.trim() !== data.label;

            // Alpine memasang ulang komponen di dalam HTML baru (misalnya modal batal) secara otomatis.
            this.$refs.isi.innerHTML = data.html;
            this.versi = data.versi;

            // Tombol "Lihat pesanan" menggulir ke bagian status yang baru diganti.
            const opsi = {
                getar: true,
                maskot: true,
                aksi: { label: 'Lihat pesanan', onClick: () => this.$refs.isi.scrollIntoView({ behavior: 'smooth', block: 'start' }) },
                sistem: { judul: 'Kriyuk: pesananmu diperbarui', url: window.location.href },
            };

            if (statusBerubah) {
                window.toast(`Status pesanan diperbarui: ${data.label}`, 'info', opsi);
            } else if (data.pembayaran_label) {
                window.toast(`Status pembayaran diperbarui: ${data.pembayaran_label}`, 'info', opsi);
            }
        },
    }));
});
