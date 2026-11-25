{{-- Kartu: border tipis dan beda latar, tanpa shadow. Slot opsional: title, footer. --}}
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-border bg-card text-card-foreground']) }}>
    @if (isset($title) && $title->isNotEmpty())
        <div class="border-b border-line px-4 py-3 text-sm font-medium">{{ $title }}</div>
    @endif

    <div class="p-4">{{ $slot }}</div>

    @if (isset($footer) && $footer->isNotEmpty())
        <div class="border-t border-line px-4 py-3 text-sm">{{ $footer }}</div>
    @endif
</div>
