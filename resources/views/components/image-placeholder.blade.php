@props(['name'])

@php
    // Inisial dari dua kata pertama nama, misalnya "Ayam Kriyuk Original" menjadi "AK".
    $inisial = \Illuminate\Support\Str::of($name)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('');
@endphp

{{-- Pengganti foto saat menu belum punya gambar. Rasio bawaan 4:3, sama dengan foto menu. --}}
<div role="img" aria-label="Foto {{ $name }} belum tersedia"
     {{ $attributes->merge(['class' => 'diagonal-stripes flex aspect-[4/3] items-center justify-center overflow-hidden rounded-lg border border-line bg-surface']) }}>
    <span class="font-mono text-2xl font-medium tracking-widest text-muted-foreground" aria-hidden="true">{{ $inisial }}</span>
</div>
