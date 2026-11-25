@php
    // Batang tertinggi 112 px; hari tanpa pendapatan tetap diberi garis 2 px supaya terlihat sebagai nol, bukan hilang.
    $maks = max(array_column($pendapatan, 'pendapatan'));
    $tinggiBatang = fn (int $nilai) => $maks > 0 ? max(2, (int) round($nilai / $maks * 112)) : 2;

    // Kartu stat: [label, nilai tampil, tautan, petunjuk, ekspresi Alpine (angka yang diperbarui polling) atau null].
    $kartu = [
        ['Pesanan hari ini', (string) $ringkasan['pesanan_hari_ini'], url('/admin/pesanan'), 'Semua status, dibuat hari ini', null],
        ['Pendapatan hari ini', rupiah($ringkasan['pendapatan_hari_ini']), url('/admin/pesanan'), 'Pesanan diproses atau selesai', null],
        ['Akun menunggu verifikasi', (string) $ringkasan['akun_menunggu'], route('admin.akun.index'), 'Pendaftar yang perlu diterima atau ditolak', '$store.menunggu.akun'],
        ['Pesanan menunggu verifikasi', (string) $ringkasan['pesanan_menunggu'], url('/admin/pesanan?status=menunggu_verifikasi'), 'Pesanan baru yang perlu diperiksa', '$store.menunggu.pesanan'],
        ['Pembayaran menunggu verifikasi', (string) $ringkasan['pembayaran_menunggu'], url('/admin/pembayaran'), 'Bukti pembayaran yang perlu diperiksa', '$store.menunggu.pembayaran'],
    ];
@endphp

<x-layouts.admin title="Dashboard">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
    <p class="mt-1 text-sm text-muted-foreground">
        <time datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l, d F Y') }}</time>.
        Angka kartu dan badge sidebar yang menunggu diperbarui otomatis tiap 15 detik.
    </p>
    <x-tombol-notifikasi untuk="pesanan, pembayaran, dan pendaftar baru" class="mt-3" />

    {{-- 1. Kartu stat; setiap kartu menaut ke halaman yang menanganinya. --}}
    <section aria-labelledby="judul-ringkasan" class="mt-6">
        <h2 id="judul-ringkasan" class="sr-only">Ringkasan</h2>

        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($kartu as [$label, $nilai, $tautan, $petunjuk, $xText])
                <li>
                    <a href="{{ $tautan }}" class="group block rounded-xl outline-none focus-visible:ring-2 focus-visible:ring-ring">
                        <x-stat :label="$label" :value="$nilai" :hint="$petunjuk" :x-text="$xText" class="h-full transition-colors group-hover:bg-muted/50" />
                    </a>
                </li>
            @endforeach
        </ul>
    </section>

    <div class="mt-8 grid gap-8 xl:grid-cols-2">
        {{-- 2a. Menu terlaris --}}
        <section aria-labelledby="judul-terlaris">
            <h2 id="judul-terlaris" class="text-lg font-medium tracking-tight">5 menu terlaris, 7 hari terakhir</h2>
            <p class="mt-1 text-sm text-muted-foreground">Porsi terjual, tidak termasuk pesanan yang ditolak atau dibatalkan.</p>

            <div class="mt-4">
                @if ($terlaris === [])
                    <x-empty-state title="Belum ada penjualan" description="Menu terlaris muncul setelah ada pesanan dalam 7 hari terakhir." icon="trophy" />
                @else
                    <x-table caption="Lima menu terlaris dalam tujuh hari terakhir">
                        <thead>
                            <tr>
                                <x-table.th>#</x-table.th>
                                <x-table.th>Menu</x-table.th>
                                <x-table.th numeric>Terjual</x-table.th>
                                <x-table.th numeric>Omzet</x-table.th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($terlaris as $i => $baris)
                                <tr>
                                    <x-table.td class="w-10 font-mono text-muted-foreground tabular-nums">{{ $i + 1 }}</x-table.td>
                                    <x-table.td>
                                        <span class="font-medium break-words">{{ $baris['nama'] }}</span>
                                        @if ($baris['kategori'])
                                            <span class="block text-xs text-muted-foreground">{{ $baris['kategori'] }}</span>
                                        @endif
                                    </x-table.td>
                                    <x-table.td numeric class="whitespace-nowrap">{{ $baris['terjual'] }} porsi</x-table.td>
                                    <x-table.td numeric class="whitespace-nowrap">{{ rupiah($baris['omzet']) }}</x-table.td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </div>
        </section>

        {{-- 2b. Pendapatan 7 hari terakhir: batang CSS sederhana, tanpa library grafik. Batang hari ini berwarna brand. --}}
        <section aria-labelledby="judul-pendapatan">
            <h2 id="judul-pendapatan" class="text-lg font-medium tracking-tight">Pendapatan 7 hari terakhir</h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Pesanan diproses atau selesai, per tanggal pesanan. Total
                <span class="font-mono font-medium text-foreground tabular-nums">{{ rupiah($totalPendapatan) }}</span>.
            </p>

            <ol class="mt-4 grid grid-cols-7 gap-1.5 rounded-xl border border-border p-3 sm:gap-3 sm:p-4">
                @foreach ($pendapatan as $hari)
                    @php $tanggal = \Illuminate\Support\Carbon::parse($hari['tanggal']); @endphp
                    <li class="flex min-w-0 flex-col items-center gap-2">
                        {{-- Pembaca layar mendapat kalimat lengkap; batang dan label singkat disembunyikan darinya (aria-hidden). --}}
                        <span class="sr-only">{{ $tanggal->translatedFormat('l, d F') }}{{ $hari['hari_ini'] ? ' (hari ini)' : '' }}: {{ rupiah($hari['pendapatan']) }}</span>

                        <div aria-hidden="true" class="flex h-36 w-full flex-col items-center justify-end gap-1" title="{{ rupiah($hari['pendapatan']) }}">
                            <span class="font-mono text-[11px] tabular-nums {{ $hari['hari_ini'] ? 'font-semibold text-foreground' : 'text-muted-foreground' }}">{{ rupiah_ringkas($hari['pendapatan']) }}</span>
                            <div class="w-full max-w-10 rounded-t-md {{ $hari['hari_ini'] ? 'bg-brand' : 'bg-foreground/70' }}" style="height: {{ $tinggiBatang($hari['pendapatan']) }}px"></div>
                        </div>

                        <span aria-hidden="true" class="w-full border-t border-line pt-1.5 text-center text-xs {{ $hari['hari_ini'] ? 'font-medium text-foreground' : 'text-muted-foreground' }}">
                            {{ $hari['hari_ini'] ? 'Hari ini' : $tanggal->translatedFormat('D') }}
                            <span class="block font-mono text-[11px] tabular-nums">{{ $tanggal->format('j/n') }}</span>
                        </span>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.admin>
