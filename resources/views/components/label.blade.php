@props(['required' => false])

<label {{ $attributes->merge(['class' => 'text-sm leading-none font-medium']) }}>
    {{ $slot }}
    @if ($required)
        <span class="text-destructive-text" aria-hidden="true">*</span>
        <span class="sr-only">(wajib diisi)</span>
    @endif
</label>
