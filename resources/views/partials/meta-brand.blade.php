@php
    // Pratinjau saat tautan dibagikan (WhatsApp, media sosial). og:image wajib URL absolut.
    $judulBagi = ($title ?? null) ? $title.' - '.config('app.name') : config('app.name').' - ayam kriyuk, panas dari dapur';
    $deskripsi = 'Pesan ayam goreng, burger, paket hemat, dan rice bowl Kriyuk dari meja atau bawa pulang. Buka setiap hari 10.00 - 22.00 WIB.';
@endphp
{{-- Ikon, manifest, warna tema, dan meta berbagi. Dipakai partials.head dan layout halaman galat. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
<link rel="icon" href="{{ asset('icon-192.png') }}" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}">
<meta name="theme-color" content="#D4132A">
<meta name="description" content="{{ $deskripsi }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:locale" content="id_ID">
<meta property="og:title" content="{{ $judulBagi }}">
<meta property="og:description" content="{{ $deskripsi }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ asset('images/brand/og-image.jpg') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Logo Kriyuk: ayam kuning dalam mangkuk merah dengan tulisan Kukuruyukkk">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $judulBagi }}">
<meta name="twitter:description" content="{{ $deskripsi }}">
<meta name="twitter:image" content="{{ asset('images/brand/og-image.jpg') }}">
