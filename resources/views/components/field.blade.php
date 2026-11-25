@props([
    'label',
    'name',
    'hint' => null,
    'required' => false,
    'id' => null,
])

@php
    $id ??= $name;
    $pesan = ($errors ?? null)?->first($name);
@endphp

{{-- Isi slot adalah kontrolnya (<x-input>, <x-textarea>, <x-select>). Kontrol membaca "hint" lewat @aware. --}}
{{-- content-start: tanpa ini, bila field berada di grid dan baris sebelahnya lebih tinggi, sisa tinggi dibagi ke label dan input sehingga kontrol tidak sejajar. --}}
<div {{ $attributes->merge(['class' => 'grid content-start gap-1.5']) }}>
    <x-label :for="$id" :required="$required">{{ $label }}</x-label>

    {{ $slot }}

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted-foreground">{{ $hint }}</p>
    @endif

    @if ($pesan)
        <p id="{{ $id }}-error" class="text-sm text-destructive-text" role="alert">{{ $pesan }}</p>
    @endif
</div>
