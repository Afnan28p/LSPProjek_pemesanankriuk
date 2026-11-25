@props(['value', 'old' => null])

{{-- Harga dalam rupiah, monospace dengan angka tabular. "old" = harga coret (mis. sebelum promo). --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-baseline gap-2 font-mono tabular-nums']) }}>
    <span class="font-medium">{{ rupiah((int) $value) }}</span>
    @if ($old)
        <s class="text-xs text-muted-foreground"><span class="sr-only">Harga sebelumnya </span>{{ rupiah((int) $old) }}</s>
    @endif
</span>
