@props(['label', 'value', 'hint' => null])

{{-- Angka besar monospace dengan label di bawahnya. "value" sudah berupa teks jadi (misalnya hasil rupiah()). --}}
<div {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-card p-4 text-card-foreground']) }}>
    <p class="font-mono text-3xl font-semibold tracking-tight tabular-nums">{{ $value }}</p>
    <p class="mt-1 text-sm text-muted-foreground">{{ $label }}</p>
    @if ($hint)
        <p class="mt-2 text-xs text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
