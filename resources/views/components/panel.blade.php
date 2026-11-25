@props(['as' => 'h2'])

@php
    $idJudul = 'panel-'.substr(md5(uniqid('', true)), 0, 8);
    $adaJudul = isset($title) && $title->isNotEmpty();
    $adaDeskripsi = isset($description) && $description->isNotEmpty();
@endphp

{{-- Panel: blok konten dengan judul tebal (Langkah R1).
     Slot: title, sup (angka kecil di samping judul), description. Isi utama lewat slot bawaan. --}}
<section {{ $attributes->merge(['class' => 'py-6']) }}
         @if ($adaJudul) aria-labelledby="{{ $idJudul }}" @endif>
    @if ($adaJudul)
        <header class="px-4">
            <{{ $as }} id="{{ $idJudul }}" class="judul-section py-2">
                {{ $title }}
                @if (isset($sup) && $sup->isNotEmpty())
                    <sup class="top-[-0.75em] ml-1 text-sm font-medium tracking-normal text-muted-foreground">{{ $sup }}</sup>
                @endif
            </{{ $as }}>
        </header>
    @endif

    @if ($adaDeskripsi)
        <div class="px-4 pb-2 text-base text-balance text-muted-foreground">{{ $description }}</div>
    @endif

    <div class="p-4">{{ $slot }}</div>
</section>
