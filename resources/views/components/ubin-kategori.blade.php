@props(['kategori', 'kecil' => false])

@php
    // Foto: menu pertama kategori itu (dimuat sekali oleh View composer, lihat AppServiceProvider). Tanpa foto: ikon Lucide.
    $foto = $kategori->menu->first()?->gambar_url;
    $ikon = [
        'ayam-goreng' => 'drumstick',
        'burger' => 'sandwich',
        'paket-hemat' => 'package',
        'rice-bowl' => 'soup',
        'minuman' => 'cup-soda',
        'dessert' => 'ice-cream-cone',
    ][$kategori->slug] ?? 'utensils';
@endphp

<a href="{{ route('menu', ['kategori' => $kategori->slug]) }}"
   {{ $attributes->merge(['class' => 'group kartu-angkat flex flex-col items-center gap-2 rounded-2xl bg-krem p-3 text-center outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background']) }}>
    <span class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-full bg-background {{ $kecil ? 'max-w-20' : 'max-w-32' }}">
        @if ($foto)
            <img src="{{ $foto }}" alt="" loading="lazy" width="160" height="160" data-zoom class="size-full object-cover">
        @else
            <x-icon :name="$ikon" class="size-1/2 text-brand-text" />
        @endif
    </span>
    <span class="{{ $kecil ? 'text-sm' : 'text-base' }} font-bold">{{ $kategori->nama }}</span>
</a>
