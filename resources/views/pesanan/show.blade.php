@php
    // Baru saja dikirim dari checkout: pesan flash itu ditampilkan sebagai popup sukses dengan maskot, bukan toast.
    // Slot dirender sebelum layout (tempat x-toast), jadi flash yang sudah ditangani di sini dilepas agar tidak tampil dua kali.
    $baruTerkirim = session('success') === "Pesanan {$pesanan->kode} terkirim, menunggu konfirmasi admin.";
    if ($baruTerkirim) {
        session()->forget('success');
    }
@endphp

<x-layouts.app :title="'Pesanan '.$pesanan->kode">
    <x-panel>
        <x-slot:title><span class="font-mono">{{ $pesanan->kode }}</span></x-slot:title>
        <x-slot:description>
            Pantau status pesananmu di sini.
            @unless ($pesanan->status->isFinal())
                Halaman ini diperbarui otomatis.
            @endunless
        </x-slot:description>

        @if ($baruTerkirim)
            <x-modal name="pesanan-terkirim" kelas-judul="font-display text-3xl leading-tight" title="Pesanan {{ $pesanan->kode }} terkirim." description="Tunggu konfirmasi admin ya. Status di halaman ini berubah sendiri.">
                <div x-data x-init="$nextTick(() => $dispatch('modal-buka', 'pesanan-terkirim'))" class="flex justify-center rounded-2xl bg-krem py-4">
                    <x-logo jenis="maskot" alt="" muat="eager" class="maskot-lompat h-auto w-40" />
                </div>
                <x-slot:footer>
                    <x-button variant="brand" pill x-on:click="$el.closest('dialog').close()">Oke, saya tunggu</x-button>
                </x-slot:footer>
            </x-modal>
            <noscript><p class="mb-4 rounded-2xl bg-krem p-4 text-sm">Pesanan {{ $pesanan->kode }} terkirim. Tunggu konfirmasi admin ya.</p></noscript>
        @endif

        @unless ($pesanan->status->isFinal())
            <x-tombol-notifikasi untuk="status pesanan ini" class="mb-4" />
        @endunless

        {{-- Bagian dinamis (status, timeline, pembayaran, tombol) ada di partial _status dan diganti oleh polling
             (resources/js/pesanan.js) bila status berubah. Rincian item dan total di bawah tidak pernah berubah. --}}
        <div x-data="pantauPesanan(@js(['url' => route('pesanan.status', $pesanan), 'versi' => $pesanan->versiTampilan(), 'final' => $pesanan->status->isFinal()]))"
             x-on:visibilitychange.document="kembaliTerlihat()">
            <div x-ref="isi">
                @include('pesanan._status')
            </div>
        </div>

        @if ($pesanan->catatan)
            <div class="mt-8 text-sm">
                <p class="text-muted-foreground">Catatan untuk dapur</p>
                <p class="mt-1 break-words whitespace-pre-line">{{ $pesanan->catatan }}</p>
            </div>
        @endif

        <section class="mt-8" aria-labelledby="judul-isi">
            <h2 id="judul-isi" class="text-lg font-medium tracking-tight">Isi pesanan</h2>
            <ul class="mt-2 divide-y divide-line border-y border-line">
                @foreach ($pesanan->detail as $baris)
                    <li class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium break-words">{{ $baris->nama_menu }}</p>
                            <p class="font-mono text-xs text-muted-foreground tabular-nums">{{ $baris->jumlah }} &times; {{ rupiah($baris->harga) }}</p>
                        </div>
                        <p class="font-mono text-sm font-medium tabular-nums">{{ rupiah($baris->subtotal) }}</p>
                    </li>
                @endforeach
            </ul>

            <div class="mt-3 flex items-baseline justify-between gap-3">
                <span class="text-sm text-muted-foreground">Total</span>
                <span class="font-mono text-xl font-semibold tabular-nums">{{ rupiah($pesanan->total) }}</span>
            </div>
        </section>

        <div class="mt-6">
            <x-button href="{{ route('pesanan.index') }}" variant="outline">Semua pesanan saya</x-button>
        </div>
    </x-panel>
</x-layouts.app>
