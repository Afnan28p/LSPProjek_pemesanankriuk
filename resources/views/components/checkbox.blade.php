@props(['name' => null, 'value' => '1', 'checked' => false])

@php
    // Setelah validasi gagal, ikuti isian lama; selain itu ikuti nilai bawaan dari pemanggil.
    $dicentang = ($name && session()->hasOldInput()) ? filled(old($name)) : (bool) $checked;
@endphp

<label class="inline-flex cursor-pointer items-start gap-2 text-sm leading-5">
    <input type="checkbox"
           @if ($name) name="{{ $name }}" @endif
           value="{{ $value }}"
           @checked($dicentang)
           {{ $attributes->merge(['class' => 'mt-0.5 size-4 shrink-0 rounded-sm border-input accent-primary outline-none focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50']) }}>
    <span>{{ $slot }}</span>
</label>
