@props(['name' => null, 'id' => null])

@aware(['hint' => null])

@php
    $aria = field_aria($name, $id, filled($hint), $errors ?? null);
@endphp

<textarea @if ($name) name="{{ $name }}" @endif
          {{ $attributes->merge($aria + [
              'rows' => 3,
              'class' => 'min-h-20 w-full min-w-0 rounded-lg border border-input bg-transparent px-2.5 py-2 text-base shadow-xs transition-[color,box-shadow] outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20 md:text-sm dark:bg-input/30',
          ]) }}>{{ $name ? old($name, $slot) : $slot }}</textarea>
