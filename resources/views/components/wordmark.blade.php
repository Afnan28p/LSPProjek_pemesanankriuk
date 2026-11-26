@props(['href' => null])

{{-- Wordmark teks "Kriyuk." dengan titik berwarna brand. --}}
<a href="{{ $href ?? url('/') }}" aria-label="Kriyuk, ke beranda"
   {{ $attributes->merge(['class' => 'inline-flex min-h-11 items-center rounded-md text-xl font-semibold tracking-tight outline-none focus-visible:ring-2 focus-visible:ring-ring']) }}>Kriyuk<span class="text-brand-text">.</span></a>
