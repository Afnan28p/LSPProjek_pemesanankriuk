@props(['tone' => 'neutral'])

@php
    // Teks memakai token *-text (sudah lolos kontras AA), bukan warna status mentah.
    $nada = [
        'neutral' => 'border-border bg-muted text-foreground',
        'success' => 'border-success/30 bg-success/10 text-success-text',
        'warning' => 'border-warning/40 bg-warning/10 text-warning-text',
        'info' => 'border-info/30 bg-info/10 text-info-text',
        'destructive' => 'border-destructive/30 bg-destructive/10 text-destructive-text',
        'brand' => 'border-transparent bg-brand text-brand-foreground',
        'kuning' => 'border-transparent bg-kuning text-kuning-foreground',
    ];

    throw_unless(isset($nada[$tone]), InvalidArgumentException::class, "Tone badge tidak dikenal: {$tone}");
@endphp

<span {{ $attributes->merge(['class' => "inline-flex h-5 shrink-0 items-center gap-1 rounded-full border px-2 text-xs font-medium whitespace-nowrap [&_svg:not([class*='size-'])]:size-3 {$nada[$tone]}"]) }}>{{ $slot }}</span>
