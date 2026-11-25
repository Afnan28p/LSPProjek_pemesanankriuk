@props([
    'variant' => 'default',
    'size' => 'default',
    'href' => null,
    'type' => 'button',
])

@php
    $dasar = 'inline-flex shrink-0 items-center justify-center rounded-lg border border-transparent bg-clip-padding text-sm font-medium whitespace-nowrap transition-all outline-none select-none focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 active:scale-[0.98] disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=size-])]:size-4';

    $varian = [
        'default' => 'bg-primary text-primary-foreground hover:bg-primary/80',
        'brand' => 'bg-brand text-brand-foreground hover:bg-brand/90',
        'outline' => 'border-border bg-background hover:bg-muted hover:text-foreground dark:border-input dark:bg-input/30 dark:hover:bg-input/50',
        'secondary' => 'bg-secondary text-secondary-foreground hover:bg-secondary/80',
        'ghost' => 'hover:bg-muted hover:text-foreground dark:hover:bg-muted/50',
        'destructive' => 'bg-destructive/10 text-destructive-text hover:bg-destructive/20 focus-visible:border-destructive/40 focus-visible:ring-destructive/20 dark:bg-destructive/20 dark:hover:bg-destructive/30',
        'link' => 'text-primary decoration-1 underline-offset-3 hover:underline active:scale-none',
    ];

    $ukuran = [
        'default' => 'h-9 gap-1.5 px-2.5',
        'xs' => 'h-6 gap-1 rounded-md px-2 text-xs [&_svg:not([class*=size-])]:size-3',
        'sm' => 'h-8 gap-1 rounded-md px-2.5',
        'lg' => 'h-10 gap-1.5 px-3',
        'icon' => 'size-9',
    ];

    throw_unless(isset($varian[$variant]), InvalidArgumentException::class, "Varian button tidak dikenal: {$variant}");
    throw_unless(isset($ukuran[$size]), InvalidArgumentException::class, "Ukuran button tidak dikenal: {$size}");

    // Tombol ikon tanpa teks harus punya label untuk pembaca layar. Gagal keras saat debug supaya ketahuan lebih awal.
    if ($size === 'icon' && ! $attributes->has('aria-label') && config('app.debug')) {
        throw new InvalidArgumentException('Button ukuran icon wajib memakai atribut aria-label.');
    }

    $kelas = "{$dasar} {$varian[$variant]} {$ukuran[$size]}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</button>
@endif
