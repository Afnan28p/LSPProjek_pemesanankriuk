@php
    use App\Support\KesehatanSistem;

    $nada = [KesehatanSistem::OK => 'success', KesehatanSistem::PERINGATAN => 'warning', KesehatanSistem::GAGAL => 'destructive'];
    $label = [KesehatanSistem::OK => 'OK', KesehatanSistem::PERINGATAN => 'Peringatan', KesehatanSistem::GAGAL => 'Gagal'];
    $ringkasanUmum = [
        KesehatanSistem::OK => 'Semua pemeriksaan baik.',
        KesehatanSistem::PERINGATAN => 'Ada pemeriksaan yang perlu diperhatikan.',
        KesehatanSistem::GAGAL => 'Ada pemeriksaan yang gagal dan perlu ditangani.',
    ];
@endphp

{{-- Isi halaman Kesehatan sistem. Dirender oleh halaman penuh dan oleh permintaan partial (auto-refresh 30 detik). --}}
<div data-status-umum="{{ $hasil['status'] }}">
    <p class="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
        <x-badge :tone="$nada[$hasil['status']]">{{ $label[$hasil['status']] }}</x-badge>
        <span>{{ $ringkasanUmum[$hasil['status']] }}</span>
        <span>Diperiksa pukul <span class="font-mono tabular-nums">{{ $hasil['diperiksa'] }}</span> WIB.</span>
    </p>

    <ul class="mt-6 grid gap-4 lg:grid-cols-2">
        @foreach ($hasil['bagian'] as $kunci => $b)
            <li class="{{ $kunci === 'database' ? 'lg:col-span-2' : '' }}">
                <section aria-labelledby="kartu-{{ $kunci }}" class="h-full rounded-xl border border-border bg-card p-4 text-card-foreground">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="kartu-{{ $kunci }}" class="text-base font-medium tracking-tight">{{ $b['judul'] }}</h2>
                        <x-badge :tone="$nada[$b['status']]">{{ $label[$b['status']] }}</x-badge>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $b['ringkasan'] }}</p>

                    @if (! empty($b['baris']))
                        <dl class="mt-3 grid gap-x-4 gap-y-2 text-sm sm:grid-cols-[minmax(0,1fr)_auto]">
                            @foreach ($b['baris'] as [$nama, $nilai])
                                <div class="contents">
                                    <dt class="text-muted-foreground">{{ $nama }}</dt>
                                    <dd class="font-mono break-all tabular-nums sm:text-right">{{ $nilai }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    {{-- Disk: batang pemakaian (angka tetap tertulis di atas, jadi batang hanya pelengkap visual). --}}
                    @if (isset($b['persen_terpakai']))
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <div class="h-full rounded-full {{ $b['status'] === KesehatanSistem::OK ? 'bg-foreground/70' : 'bg-destructive' }}" style="width: {{ $b['persen_terpakai'] }}%"></div>
                        </div>
                    @endif

                    {{-- Jumlah baris per tabel --}}
                    @if (! empty($b['tabel']))
                        <h3 class="mt-4 text-sm font-medium">Jumlah baris per tabel</h3>
                        <ul class="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($b['tabel'] as $nama => $jumlah)
                                <li class="flex items-baseline justify-between gap-3 border-b border-line py-1">
                                    <span class="font-mono break-all">{{ $nama }}</span>
                                    <span class="font-mono tabular-nums">{{ number_format($jumlah, 0, ',', '.') }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif

                    {{-- Permintaan terlambat --}}
                    @if (! empty($b['lambat']))
                        <h3 class="mt-4 text-sm font-medium">Permintaan terlambat terbaru</h3>
                        <ul class="mt-2 grid gap-1 text-sm">
                            @foreach ($b['lambat'] as $l)
                                <li class="flex items-baseline justify-between gap-3 border-b border-line py-1">
                                    <span class="min-w-0 font-mono break-all"><span class="text-muted-foreground">{{ $l['metode'] }}</span> {{ $l['jalur'] }} <span class="text-muted-foreground">({{ $l['status'] }})</span></span>
                                    <span class="shrink-0 font-mono tabular-nums">{{ number_format($l['ms'], 0, ',', '.') }} ms</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </li>
        @endforeach
    </ul>

    {{-- 20 baris terakhir alert.log. {{ }} meng-escape isinya: pesan galat bisa memuat teks dari pengguna. --}}
    <section aria-labelledby="judul-log" class="mt-4 rounded-xl border border-border bg-card p-4 text-card-foreground">
        <h2 id="judul-log" class="text-base font-medium tracking-tight">Log alert terbaru</h2>
        <p class="mt-1 text-sm text-muted-foreground">{{ config('kesehatan.baris_log') }} baris terakhir dari <span class="font-mono">storage/logs/alert-*.log</span>.</p>
        @if ($hasil['log'] === [])
            <p class="mt-3 text-sm">Belum ada error yang tercatat.</p>
        @else
            <pre tabindex="0" aria-label="Isi log alert" class="mt-3 max-h-72 overflow-auto rounded-lg border border-line bg-surface p-3 font-mono text-xs leading-5 break-words whitespace-pre-wrap">@foreach ($hasil['log'] as $baris){{ $baris }}
@endforeach</pre>
        @endif
    </section>
</div>
