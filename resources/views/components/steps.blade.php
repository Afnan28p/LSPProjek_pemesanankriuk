@props(['items' => []])

{{-- Timeline vertikal memakai utility "step". Tiap item: ['judul' => ..., 'deskripsi' => ..., 'waktu' => ..., 'status' => 'selesai'|'aktif'|'belum'].
     Warna nomor lewat variabel --step-bg dan --step-fg yang dibaca utility step. --}}
@php
    $gaya = [
        'selesai' => ['kelas' => '[--step-bg:var(--primary)] [--step-fg:var(--primary-foreground)]', 'label' => 'selesai'],
        'aktif' => ['kelas' => '[--step-bg:var(--brand)] [--step-fg:var(--brand-foreground)]', 'label' => 'sedang berjalan'],
        'belum' => ['kelas' => '', 'label' => 'belum'],
    ];
@endphp

<ol {{ $attributes->merge(['class' => '[counter-reset:step] md:pl-10']) }}>
    @foreach ($items as $item)
        @php
            $status = $item['status'] ?? 'belum';
            $g = $gaya[$status] ?? $gaya['belum'];
        @endphp
        <li class="step relative pb-6 last:pb-0 after:absolute after:top-7 after:bottom-1 after:left-3 after:w-px after:bg-line last:after:hidden md:after:-left-7 {{ $g['kelas'] }}"
            @if ($status === 'aktif') aria-current="step" @endif>
            <p class="text-sm leading-6 font-medium {{ $status === 'belum' ? 'text-muted-foreground' : '' }}">
                {{ $item['judul'] }}
                <span class="sr-only">({{ $g['label'] }})</span>
            </p>
            @if (! empty($item['deskripsi']))
                <p class="text-sm text-muted-foreground">{{ $item['deskripsi'] }}</p>
            @endif
            @if (! empty($item['waktu']))
                <p class="mt-0.5 font-mono text-xs text-muted-foreground tabular-nums">{{ $item['waktu'] }}</p>
            @endif
        </li>
    @endforeach
</ol>
