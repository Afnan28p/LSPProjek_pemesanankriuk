@props(['href' => null])

{{-- Wordmark teks "Kriuk." dengan titik berwarna brand. --}}
<a href="{{ $href ?? url('/') }}" aria-label="Kriuk, ke beranda"
   {{ $attributes->merge(['class' => 'rounded-md text-xl font-semibold tracking-tight outline-none focus-visible:ring-3 focus-visible:ring-ring/50']) }}>Kriuk<span class="text-brand-text">.</span></a>
