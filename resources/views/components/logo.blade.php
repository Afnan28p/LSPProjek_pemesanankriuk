@props([
    'jenis' => 'wordmark',   // wordmark | lengkap | maskot | stack
    'latar' => 'otomatis',   // terang | gelap | otomatis (mengikuti tema: versi terang, atau versi gelap saat .dark)
    'alt' => 'Kriyuk',       // alt kosong ("") untuk maskot dekoratif
    'muat' => 'lazy',        // eager untuk logo di bagian atas halaman
])

@php
    // Berkas di public/images/brand (lihat README.txt di sana). [nama terang, nama gelap, lebar, tinggi asli].
    // Logo berwarna tidak boleh di atas latar merah atau coklat: di sana pakai latar="gelap" (wordmark putih / versi -gelap).
    $aset = [
        'wordmark' => ['kriyuk-wordmark-coklat', 'kriyuk-wordmark-putih', 1377, 529],
        'lengkap' => ['kriyuk-logo-lengkap', 'kriyuk-logo-lengkap-gelap', 1054, 1274],
        'maskot' => ['kriyuk-maskot', 'kriyuk-maskot-gelap', 1341, 916],
        'stack' => ['kriyuk-logo-stack', 'kriyuk-logo-stack', 1341, 1335],
    ];

    throw_unless(isset($aset[$jenis]), InvalidArgumentException::class, "Jenis logo tidak dikenal: {$jenis}");
    [$terang, $gelap, $lebar, $tinggi] = $aset[$jenis];

    // <picture> diberi display: contents agar tidak ikut tata letak: lebar persentase pada <img> (w-1/2, w-[86%]) dihitung
    // terhadap wadah sebenarnya, dan gambar ikut dipusatkan oleh flex wadah. Tanpa ini gambar mengecil dan menempel ke kiri.
    $versi = match ($latar) {
        'terang' => [[$terang, 'contents']],
        'gelap' => [[$gelap, 'contents']],
        default => [[$terang, 'contents dark:hidden'], [$gelap, 'hidden dark:contents']],
    };
@endphp

{{-- <picture>: WebP untuk browser modern, PNG sebagai cadangan. width/height asli mencegah pergeseran tata letak;
     ukuran tampil diatur pemanggil lewat kelas: tinggi tetap + w-auto (h-8 w-auto), atau lebar + h-auto (w-1/2 h-auto). --}}
@foreach ($versi as [$nama, $kelasTema])
    <picture class="{{ $kelasTema }}">
        <source srcset="{{ asset("images/brand/{$nama}.webp") }}" type="image/webp">
        <img src="{{ asset("images/brand/{$nama}.png") }}" alt="{{ $alt }}" width="{{ $lebar }}" height="{{ $tinggi }}" loading="{{ $muat }}" decoding="async"
             {{ $attributes->merge(['class' => 'max-w-full select-none']) }} draggable="false">
    </picture>
@endforeach
