@props(['as' => 'h2'])

@php
    $idJudul = 'panel-'.substr(md5(uniqid('', true)), 0, 8);
    $adaJudul = isset($title) && $title->isNotEmpty();
    $adaDeskripsi = isset($description) && $description->isNotEmpty();
@endphp

{{-- Panel: blok konten ber-border-x dengan garis screen-line di atas dan bawah.
     Slot: title, sup (angka kecil di samping judul), description. Isi utama lewat slot bawaan. --}}
<section {{ $attributes->merge(['class' => 'screen-line-top screen-line-bottom border-x border-x-line']) }}
         @if ($adaJudul) aria-labelledby="{{ $idJudul }}" @endif>
    @if ($adaJudul)
        <header class="screen-line-bottom px-4">
            <{{ $as }} id="{{ $idJudul }}" class="py-4 text-3xl font-medium tracking-tight text-balance">
                {{ $title }}
                @if (isset($sup) && $sup->isNotEmpty())
                    <sup class="top-[-0.75em] ml-1 text-sm font-medium tracking-normal text-muted-foreground">{{ $sup }}</sup>
                @endif
            </{{ $as }}>
        </header>
    @endif

    @if ($adaDeskripsi)
        <div class="screen-line-bottom px-4 py-4 text-base text-balance text-muted-foreground">{{ $description }}</div>
    @endif

    <div class="p-4">{{ $slot }}</div>
</section>
