<x-layouts.app :title="'Pesanan '.$pesanan->kode">
    {{-- Halaman sementara. Daftar pesanan, linimasa status, pembatalan, dan pembayaran dibuat di Langkah 23 dan seterusnya. --}}
    <x-panel>
        <x-slot:title><span class="font-mono">{{ $pesanan->kode }}</span></x-slot:title>
        <x-slot:description>Pesananmu sudah kami terima. Admin akan memeriksanya, lalu kamu bisa melanjutkan ke pembayaran.</x-slot:description>

        <dl class="grid gap-3 text-sm sm:grid-cols-3">
            <div>
                <dt class="text-muted-foreground">Status</dt>
                <dd class="mt-1"><x-badge :tone="$pesanan->status->tone()">{{ $pesanan->status->label() }}</x-badge></dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Tipe layanan</dt>
                <dd class="mt-1 font-medium">{{ $pesanan->tipe_layanan->label() }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Dipesan</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $pesanan->created_at->translatedFormat('j F Y, H:i') }}</dd>
            </div>
        </dl>

        @if ($pesanan->catatan)
            <div class="mt-4 text-sm">
                <p class="text-muted-foreground">Catatan</p>
                <p class="mt-1 break-words whitespace-pre-line">{{ $pesanan->catatan }}</p>
            </div>
        @endif

        <h2 class="mt-8 text-lg font-medium tracking-tight">Isi pesanan</h2>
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

        <div class="mt-6">
            <x-button href="{{ route('menu') }}" variant="outline">Kembali ke menu</x-button>
        </div>
    </x-panel>
</x-layouts.app>
