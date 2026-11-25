// Toast: store Alpine + fungsi global window.toast('pesan', 'success').
// Tipe: success, error, warning, info. Komponen tampilannya ada di resources/views/components/toast.blade.php.
document.addEventListener('kriuk:daftar', ({ detail: { Alpine } }) => {
    const TIPE = ['success', 'error', 'warning', 'info'];
    const BATAS = 4;
    let urutan = 0;

    Alpine.store('toast', {
        items: [],

        add(pesan, tipe = 'info') {
            if (!pesan) return;

            this.items.push({
                id: ++urutan,
                pesan: String(pesan),
                tipe: TIPE.includes(tipe) ? tipe : 'info',
            });

            // Batasi jumlah toast di layar; yang paling lama dibuang.
            if (this.items.length > BATAS) this.items.shift();
        },

        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    });

    // Bisa dipanggil dari mana saja, termasuk setelah fetch gagal: window.toast('Gagal menyimpan', 'error').
    window.toast = (pesan, tipe) => Alpine.store('toast').add(pesan, tipe);
});
