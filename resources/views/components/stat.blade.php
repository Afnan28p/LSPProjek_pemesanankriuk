@props(['label', 'value', 'hint' => null, 'xText' => null])

{{-- Angka besar monospace dengan label di bawahnya. "value" sudah berupa teks jadi (misalnya hasil rupiah()).
     xText (opsional): ekspresi Alpine yang menggantikan angka saat halaman hidup; "value" tetap tampil tanpa JavaScript. --}}
<div {{ $attributes->merge(['class' => 'rounded-xl border border-border bg-card p-4 text-card-foreground']) }}>
    <p class="font-mono text-2xl font-semibold tracking-tight tabular-nums" @if ($xText) x-text="{{ $xText }}" @endif>{{ $value }}</p>
    <p class="mt-1 text-sm text-muted-foreground">{{ $label }}</p>
    @if ($hint)
        <p class="mt-2 text-xs text-muted-foreground">{{ $hint }}</p>
    @endif
</div>
