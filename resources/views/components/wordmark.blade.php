@props(['href' => null, 'latar' => 'otomatis'])

{{-- Wordmark resmi "KRIYUK." (gambar dari logo, bukan teks), sebagai tautan ke beranda. Coklat di latar terang, putih di
     mode gelap; latar="gelap" untuk latar coklat atau merah (wordmark putih). Tinggi 24px di mobile, 32px di desktop. --}}
<a href="{{ $href ?? url('/') }}" aria-label="Kriyuk, ke beranda"
   {{ $attributes->merge(['class' => 'inline-flex min-h-11 shrink-0 items-center rounded-md outline-none focus-visible:ring-2 focus-visible:ring-ring']) }}>
    <x-logo jenis="wordmark" :latar="$latar" alt="" muat="eager" class="h-6 w-auto md:h-8" />
</a>
