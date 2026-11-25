@props(['kolom' => null, 'bag' => 'default'])

@php
    $galat = $errors->getBag($bag);
    $pesan = $kolom === null ? $galat->messages() : array_intersect_key($galat->messages(), array_flip($kolom));
    $jumlah = count($pesan);
@endphp

{{-- Ringkasan galat validasi di atas form (selain pesan di bawah tiap kolom). role="alert" membuat pembaca layar langsung
     membacakannya; fokus dipindahkan ke sini supaya pengguna keyboard tahu ada yang perlu diperbaiki, dan tiap butir
     menaut ke kolomnya. Parameter kolom membatasi kolom yang dihitung bila satu halaman punya beberapa form. --}}
@if ($jumlah > 0)
    <div role="alert" tabindex="-1" x-data x-init="$nextTick(() => $el.focus({ preventScroll: false }))"
         {{ $attributes->merge(['class' => 'rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm outline-none']) }}>
        <p class="font-medium text-destructive-text">Ada {{ $jumlah }} isian yang perlu diperbaiki</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach ($pesan as $nama => $daftar)
                <li><a href="#{{ $nama }}" class="underline underline-offset-2 hover:no-underline">{{ $daftar[0] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
