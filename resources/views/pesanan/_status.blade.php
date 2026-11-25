{{-- Bagian halaman detail pesanan yang bisa berubah (badge, alasan penolakan, timeline, pembayaran, tombol).
     Dirender oleh halaman detail dan juga dikirim polling (PesananController@status) untuk menggantikan isi halaman
     tanpa reload. Satu sumber markup supaya tampilan awal dan hasil pembaruan selalu sama.
     Relasi pembayaranTerbaru harus sudah dimuat. --}}
@php
    use App\Enums\StatusPembayaran;
    use App\Enums\StatusPesanan;

    $bayar = $pesanan->pembayaranTerbaru;
    $perluBayar = $pesanan->status === StatusPesanan::MenungguPembayaran;
    $uploadUlang = $perluBayar && $bayar?->status === StatusPembayaran::Ditolak;
@endphp

<div class="grid gap-8">
    <dl class="grid gap-3 text-sm sm:grid-cols-3">
        <div>
            <dt class="text-muted-foreground">Status</dt>
            <dd class="mt-1"><x-badge :tone="$pesanan->status->tone()" data-status-pesanan>{{ $pesanan->status->label() }}</x-badge></dd>
        </div>
        <div>
            <dt class="text-muted-foreground">Tipe layanan</dt>
            <dd class="mt-1 font-medium">{{ $pesanan->tipe_layanan->label() }}</dd>
        </div>
        <div>
            <dt class="text-muted-foreground">Dipesan</dt>
            <dd class="mt-1 font-medium tabular-nums">{{ $pesanan->created_at->translatedFormat('j F Y, H.i') }} WIB</dd>
        </div>
    </dl>

    @if ($pesanan->status === StatusPesanan::Ditolak)
        <div role="alert" class="rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm">
            <p class="font-medium text-destructive-text">Pesanan ditolak</p>
            <p class="mt-1 break-words whitespace-pre-line">{{ $pesanan->alasan_penolakan ?: 'Admin tidak mencantumkan alasan.' }}</p>
        </div>
    @endif

    <section aria-labelledby="judul-linimasa">
        <h2 id="judul-linimasa" class="text-lg font-medium tracking-tight">Perkembangan pesanan</h2>
        <x-steps class="mt-4" :items="\App\Support\LinimasaPesanan::untuk($pesanan)" />
    </section>

    <section aria-labelledby="judul-pembayaran">
        <h2 id="judul-pembayaran" class="text-lg font-medium tracking-tight">Pembayaran</h2>

        @if ($bayar)
            <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-muted-foreground">Status pembayaran</dt>
                    <dd class="mt-1"><x-badge :tone="$bayar->status->tone()" data-status-pembayaran>{{ $bayar->status->label() }}</x-badge></dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Metode</dt>
                    <dd class="mt-1 font-medium">{{ $bayar->metode->label() }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Jumlah dibayar</dt>
                    <dd class="mt-1 font-mono font-medium tabular-nums">{{ rupiah($bayar->jumlah) }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Nama pengirim</dt>
                    <dd class="mt-1 font-medium break-words">{{ $bayar->nama_pengirim }}</dd>
                </div>
            </dl>

            <p class="mt-3 text-sm">
                <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="link-underline text-foreground">Lihat bukti pembayaran</a>
                <span class="sr-only">(dibuka di tab baru)</span>
            </p>

            @if ($bayar->status === StatusPembayaran::Ditolak && $bayar->catatan_admin)
                <p class="mt-3 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm break-words">
                    <span class="font-medium text-destructive-text">Catatan admin:</span> {{ $bayar->catatan_admin }}
                </p>
            @endif
        @else
            <p class="mt-2 text-sm text-muted-foreground">
                @if ($perluBayar)
                    Belum ada bukti pembayaran. Silakan bayar sesuai total pesanan, lalu unggah buktinya.
                @elseif ($pesanan->status === StatusPesanan::MenungguVerifikasi)
                    Pembayaran dibuka setelah admin menerima pesananmu.
                @else
                    Tidak ada pembayaran untuk pesanan ini.
                @endif
            </p>
        @endif
    </section>

    @if ($perluBayar || $pesanan->status->bisaDibatalkan())
        <div class="flex flex-col gap-2 sm:flex-row">
            @if ($perluBayar)
                <x-button href="{{ route('pesanan.bayar', $pesanan) }}" variant="brand" size="lg">{{ $uploadUlang ? 'Unggah ulang bukti' : 'Bayar sekarang' }}</x-button>
            @endif

            @if ($pesanan->status->bisaDibatalkan())
                <x-button type="button" variant="outline" size="lg" x-on:click="$dispatch('modal-buka', 'batal-pesanan')">Batalkan pesanan</x-button>
            @endif
        </div>

        @if ($pesanan->status->bisaDibatalkan())
            <x-modal name="batal-pesanan" confirm tone="destructive"
                     title="Batalkan pesanan {{ $pesanan->kode }}?"
                     description="Pesanan yang dibatalkan tidak bisa diaktifkan lagi. Kamu bisa membuat pesanan baru kapan saja."
                     confirm-label="Ya, batalkan pesanan" cancel-label="Tidak jadi"
                     :action="route('pesanan.batal', $pesanan)" />
        @endif
    @endif
</div>
