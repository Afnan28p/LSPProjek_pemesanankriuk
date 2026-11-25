@props(['name', 'value', 'title', 'description' => null, 'checked' => false, 'icon' => null])

@php
    $dipilih = session()->hasOldInput() ? (string) old($name) === (string) $value : (bool) $checked;
@endphp

{{-- Seluruh kartu adalah <label>, jadi klik di mana saja memilih radio. Radio asli disembunyikan secara visual
     (sr-only) tetapi tetap bisa difokus keyboard; fokusnya ditampilkan sebagai cincin di kartu. --}}
<label class="relative flex cursor-pointer items-start gap-3 rounded-xl border border-border bg-card p-4 text-card-foreground transition-colors hover:bg-muted/50 has-checked:border-foreground has-checked:bg-muted/50 has-focus-visible:ring-2 has-focus-visible:ring-ring has-disabled:cursor-not-allowed has-disabled:opacity-50">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($dipilih) {{ $attributes->merge(['class' => 'peer sr-only']) }}>

    <span class="relative mt-0.5 size-4 shrink-0 rounded-full border border-control after:absolute after:inset-1 after:rounded-full after:bg-background after:opacity-0 peer-checked:border-foreground peer-checked:bg-foreground peer-checked:after:opacity-100" aria-hidden="true"></span>

    @if ($icon)
        <x-icon :name="$icon" class="mt-0.5 size-4 shrink-0 text-muted-foreground" />
    @endif

    <span class="grid gap-0.5">
        <span class="text-sm font-medium">{{ $title }}</span>
        @if ($description)
            <span class="text-sm text-muted-foreground">{{ $description }}</span>
        @endif
        {{ $slot }}
    </span>
</label>
