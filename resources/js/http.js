// Pembungkus fetch kecil untuk permintaan JSON ke server Kriyuk.
//
// Selalu mengembalikan { ok, data } dan TIDAK melempar error. Bila permintaan gagal (jaringan putus, sesi habis,
// validasi gagal, galat server), toast error sudah ditampilkan di sini, sehingga pemanggil cukup memeriksa `ok`.

const PESAN = {
    jaringan: 'Tidak bisa terhubung ke server. Periksa koneksi internetmu, lalu coba lagi.',
    sesi: 'Sesi halaman ini sudah habis. Muat ulang halaman, lalu coba lagi.',
    terlaluBanyak: 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.',
    server: 'Terjadi kesalahan di server. Coba lagi sebentar lagi.',
    umum: 'Permintaan gagal. Coba lagi.',
};

function pesanDariRespons(status, data) {
    if (status === 419) return PESAN.sesi;
    if (status === 429) return PESAN.terlaluBanyak;
    if (status >= 500) return PESAN.server;

    // 422: pesan dari aturan keranjang ({ message }) atau galat validasi Laravel ({ errors: { kolom: [pesan] } }).
    const galat = data?.errors ? Object.values(data.errors).flat()[0] : null;

    return galat || data?.message || PESAN.umum;
}

export async function kirimJson(url, { method = 'POST', data } = {}) {
    let respons;

    try {
        respons = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: data === undefined ? undefined : JSON.stringify(data),
        });
    } catch (e) {
        window.toast(PESAN.jaringan, 'error');

        return { ok: false, data: null };
    }

    let isi = null;

    try {
        isi = await respons.json();
    } catch (e) {
        // Balasan bukan JSON (misalnya halaman error HTML dari server): ditangani lewat kode status di bawah.
    }

    if (!respons.ok) {
        window.toast(pesanDariRespons(respons.status, isi), 'error');
    }

    return { ok: respons.ok, data: isi };
}
