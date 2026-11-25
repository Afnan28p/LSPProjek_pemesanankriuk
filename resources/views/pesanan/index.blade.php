@php
    use App\Enums\StatusPesanan;

    $pesanKosong = [
        'aktif' => ['Belum ada pesanan yang berjalan', 'Pesanan yang sedang diverifikasi, dibayar, atau diproses akan tampil di sini.'],
        'selesai' => ['Belum ada pesanan selesai', 'Pesanan yang sudah selesai akan tampil di sini.'],
        'ditolak' => ['Tidak ada pesanan ditolak atau dibatalkan', 'Pesanan yang ditolak admin atau kamu batalkan akan tampil di sini.'],
    ];
@endphp

<x-layouts.app title="Pesanan saya">
    <x-panel>
        <x-slot:title>Pesanan saya</x-slot:title>
        <x-slot:description>Lihat status pesananmu, bayar, atau batalkan selama belum dibayar.</x-slot:description>

        <nav aria-label="Filter status pesanan" class="flex flex-wrap gap-1 border-b border-line">
            @foreach ($tabs as $nilai => $label)
                <a href="{{ route('pesanan.index', $nilai === 'aktif' ? [] : ['tab' => $nilai]) }}"
                   @if ($tab === $nilai) aria-current="page" @endif
                   class="-mb-px flex items-center gap-1.5 border-b-2 px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $tab === $nilai ? 'border-foreground font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                    <span class="rounded-md bg-muted px-1.5 font-mono text-xs text-foreground tabular-nums">{{ $hitung[$nilai] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="mt-4">
            @if ($pesanan->isEmpty())
                <x-empty-state :title="$pesanKosong[$tab][0]" :description="$pesanKosong[$tab][1]" icon="receipt-text">
                    <x-button href="{{ route('menu') }}" variant="brand">Lihat menu</x-button>
                </x-empty-state>
            @else
                <ul class="grid gap-3">
                    @foreach ($pesanan as $p)
                        <li class="relative rounded-xl border border-border bg-card p-4 text-card-foreground has-focus-within:ring-2 has-focus-within:ring-ring">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                {{-- Seluruh kartu bisa diklik lewat ::after; tombol aksi diberi relative z-10 agar tetap bisa diklik sendiri. --}}
                                <a href="{{ route('pesanan.show', $p) }}" class="font-mono text-sm font-medium outline-none after:absolute after:inset-0 after:rounded-xl hover:underline">{{ $p->kode }}</a>
                                <x-badge :tone="$p->status->tone()">{{ $p->status->label() }}</x-badge>
                            </div>

                            <p class="mt-1 text-sm text-muted-foreground">
                                <time datetime="{{ $p->created_at->toIso8601String() }}">{{ $p->created_at->translatedFormat('j F Y, H.i') }} WIB</time>
                                <span aria-hidden="true">&middot;</span>
                                <span class="tabular-nums">{{ (int) $p->jumlah_item }} item</span>
                                <span aria-hidden="true">&middot;</span>
                                {{ $p->tipe_layanan->label() }}
                            </p>

                            <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-base font-semibold tabular-nums">{{ rupiah($p->total) }}</span>

                                @if ($p->status === StatusPesanan::MenungguPembayaran)
                                    {{-- Halaman pembayaran dibuat di Langkah 24. --}}
                                    <x-button href="{{ url('/pesanan/'.$p->kode.'/bayar') }}" size="sm" variant="brand" class="relative z-10" aria-label="Bayar sekarang untuk pesanan {{ $p->kode }}">Bayar sekarang</x-button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">{{ $pesanan->links() }}</div>
            @endif
        </div>
    </x-panel>
</x-layouts.app>
