@props(['name' => null, 'id' => null, 'type' => 'text'])

{{-- @aware: membaca prop "hint" dari komponen <x-field> di atasnya, supaya aria-describedby tersambung. --}}
@aware(['hint' => null])

@php
    $aria = field_aria($name, $id, filled($hint), $errors ?? null);
    // Nilai lama (old) dipakai agar isian tidak hilang saat validasi gagal. Kata sandi tidak pernah diisi ulang.
    $nilai = $type === 'password' ? null : ($name ? old($name, $attributes->get('value')) : $attributes->get('value'));
@endphp

<input type="{{ $type }}"
       @if ($name) name="{{ $name }}" @endif
       @if ($nilai !== null) value="{{ $nilai }}" @endif
       {{ $attributes->except('value')->merge($aria + [
           'class' => 'h-11 w-full min-w-0 rounded-lg border border-control bg-transparent px-2.5 py-1 text-base shadow-xs transition-[color,box-shadow] outline-none file:inline-flex file:h-7 file:border-0 file:bg-transparent file:text-sm file:font-medium file:text-foreground placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30',
       ]) }}>
