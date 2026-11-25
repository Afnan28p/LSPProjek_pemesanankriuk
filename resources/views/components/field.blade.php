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
<div {{ $attributes->merge(['class' => 'grid gap-1.5']) }}>
    <x-label :for="$id" :required="$required">{{ $label }}</x-label>

    {{ $slot }}

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-muted-foreground">{{ $hint }}</p>
    @endif

    @if ($pesan)
        <p id="{{ $id }}-error" class="text-sm text-destructive-text" role="alert">{{ $pesan }}</p>
    @endif
</div>
