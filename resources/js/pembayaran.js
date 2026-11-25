// Interaksi kecil di halaman pembayaran: tombol salin dan pratinjau bukti. Keduanya hanya kemudahan; tanpa
// JavaScript form tetap bisa dikirim dan nomornya tetap bisa disalin manual. Validasi sebenarnya ada di server.
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    /** Tombol "Salin": menyalin teks ke clipboard dan memberi tahu lewat toast. */
    Alpine.data('salinTeks', (teks, label = 'Nomor') => ({
        berhasil: false,

        async salin() {
            let ok = false;

            try {
                await navigator.clipboard.writeText(teks);
                ok = true;
            } catch (e) {
                // Clipboard API butuh koneksi aman (https atau localhost). Cadangan: textarea sementara dan execCommand.
                const area = document.createElement('textarea');
                area.value = teks;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
                area.remove();
            }

            if (ok) {
                this.berhasil = true;
                window.toast(`${label} disalin: ${teks}`, 'success');
                setTimeout(() => { this.berhasil = false; }, 2000);
            } else {
                window.toast(`Tidak bisa menyalin otomatis. Salin manual: ${teks}`, 'warning');
            }
        },
    }));

    /**
     * Input file dengan pratinjau gambar. Memeriksa jenis dan ukuran di browser supaya pesannya langsung muncul,
     * tetapi server tetap memeriksa ulang (browser tidak bisa dipercaya).
     */
    Alpine.data('inputBerkas', ({ maksByte, jenis, pesanJenis = 'File harus berupa gambar JPG, PNG, atau WebP.' }) => ({
        nama: null,
        ukuran: null,
        url: null,
        galat: null,

        pilih(event) {
            const berkas = event.target.files[0];

            this.bersihkan(false);

            if (!berkas) return;

            if (!jenis.includes(berkas.type)) {
                this.galat = pesanJenis;
                event.target.value = '';

                return;
            }

            if (berkas.size > maksByte) {
                this.galat = `Ukuran file ${this.format(berkas.size)} melebihi batas ${this.format(maksByte)}. Pilih file yang lebih kecil.`;
                event.target.value = '';

                return;
            }

            this.nama = berkas.name;
            this.ukuran = this.format(berkas.size);
            this.url = URL.createObjectURL(berkas);
        },

        /** Hapus pilihan. $kosongkanInput: false saat dipanggil dari pilih() karena input sudah dikelola di sana. */
        bersihkan(kosongkanInput = true) {
            if (this.url) URL.revokeObjectURL(this.url);

            this.nama = this.ukuran = this.url = this.galat = null;

            if (kosongkanInput) this.$refs.input.value = '';
        },

        format(byte) {
            return byte >= 1024 * 1024 ? `${(byte / 1024 / 1024).toFixed(1).replace('.', ',')} MB` : `${Math.max(1, Math.round(byte / 1024))} KB`;
        },

        destroy() {
            if (this.url) URL.revokeObjectURL(this.url);
        },
    }));
});
