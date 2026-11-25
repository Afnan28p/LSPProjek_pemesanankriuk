@props([
    'variant' => 'default',
    'size' => 'default',
    'href' => null,
    'type' => 'button',
    'pill' => false,
])

@php
    $dasar = 'inline-flex min-w-11 shrink-0 items-center justify-center border bg-clip-padding text-sm font-semibold whitespace-nowrap transition-all outline-none select-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background active:scale-[0.97] disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*=size-])]:size-4';

    // Warna garis tepi ditulis per varian (bukan border-transparent di kelas dasar): dua utility warna border di satu
    // elemen saling menimpa menurut urutan CSS, sehingga garis tepi varian outline sempat tidak terlihat.
    // Hierarki (docs/DESAIN.md): brand (merah) untuk aksi utama, kuning untuk promo dan ajakan, outline untuk aksi lain.
    $varian = [
        'default' => 'border-transparent bg-primary text-primary-foreground hover:bg-primary/85',
        'brand' => 'border-transparent bg-brand text-brand-foreground shadow-sm hover:bg-brand/90 hover:shadow-md',
        'kuning' => 'border-transparent bg-kuning text-kuning-foreground shadow-sm hover:bg-kuning/90 hover:shadow-md',
        'outline' => 'border-border bg-background hover:bg-muted hover:text-foreground dark:border-input dark:bg-input/30 dark:hover:bg-input/50',
        'secondary' => 'border-transparent bg-secondary text-secondary-foreground hover:bg-secondary/80',
        'ghost' => 'border-transparent hover:bg-muted hover:text-foreground dark:hover:bg-muted/50',
        'destructive' => 'border-transparent bg-destructive text-white shadow-sm hover:bg-destructive/90',
        'link' => 'border-transparent text-primary decoration-1 underline-offset-3 hover:underline active:scale-none',
    ];

    // Tinggi minimal 44px (h-11) di semua ukuran: target sentuh nyaman di layar sentuh (Langkah R1).
    $ukuran = [
        'default' => 'h-11 gap-1.5 px-4',
        'xs' => 'h-11 gap-1 px-2 text-xs [&_svg:not([class*=size-])]:size-3',
        'sm' => 'h-11 gap-1 px-3',
        'lg' => 'h-12 gap-2 px-6 text-base',
        'icon' => 'size-11',
    ];

    throw_unless(isset($varian[$variant]), InvalidArgumentException::class, "Varian button tidak dikenal: {$variant}");
    throw_unless(isset($ukuran[$size]), InvalidArgumentException::class, "Ukuran button tidak dikenal: {$size}");

    // Tombol ikon tanpa teks harus punya label untuk pembaca layar. Gagal keras saat debug supaya ketahuan lebih awal.
    if ($size === 'icon' && ! $attributes->has('aria-label') && config('app.debug')) {
        throw new InvalidArgumentException('Button ukuran icon wajib memakai atribut aria-label.');
    }

    // Pill (rounded-full) untuk ajakan utama seperti "Pesan sekarang"; selain itu sudut membulat biasa.
    $bentuk = $pill || $size === 'icon' ? 'rounded-full' : 'rounded-xl';

    $kelas = "{$dasar} {$bentuk} {$varian[$variant]} {$ukuran[$size]}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</button>
@endif
