@props(['name' => null, 'id' => null])

@aware(['hint' => null])

@php
    $aria = field_aria($name, $id, filled($hint), $errors ?? null);
@endphp

{{-- <select> bawaan browser tetap dipakai (aksesibel dan ramah mobile); hanya panah yang diganti ikon. --}}
<div class="relative">
    <select @if ($name) name="{{ $name }}" @endif
            {{ $attributes->merge($aria + [
                'class' => 'h-11 w-full min-w-0 appearance-none rounded-lg border border-control bg-transparent py-1 pr-8 pl-2.5 text-base shadow-xs transition-[color,box-shadow] outline-none focus-visible:border-ring focus-visible:ring-2 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30 dark:[&>option]:bg-popover',
            ]) }}>{{ $slot }}</select>
    <x-icon name="chevron-down" class="pointer-events-none absolute top-1/2 right-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
</div>
