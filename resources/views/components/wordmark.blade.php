@props(['href' => null])

{{-- Wordmark teks "Kriuk." dengan titik berwarna brand. --}}
<a href="{{ $href ?? url('/') }}" aria-label="Kriuk, ke beranda"
   {{ $attributes->merge(['class' => 'inline-flex min-h-10 items-center rounded-md text-xl font-semibold tracking-tight outline-none focus-visible:ring-2 focus-visible:ring-ring']) }}>Kriuk<span class="text-brand-text">.</span></a>
