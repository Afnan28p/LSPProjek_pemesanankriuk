@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="bg-background font-sans" x-data>
    <a href="#konten" class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Lewati ke konten</a>

    {{-- Kolom sempit di tengah di atas latar titik-titik samar (dot-grid). --}}
    <div class="relative flex min-h-dvh bg-krem flex-col items-center px-4 py-12 sm:justify-center">
        {{-- Logo lengkap (maskot + tagline + wordmark) di atas form masuk, daftar, dan cek status pendaftaran. --}}
        <a href="{{ url('/') }}" aria-label="Kriyuk, ke beranda" class="rounded-2xl outline-none focus-visible:ring-2 focus-visible:ring-ring">
            <x-logo jenis="lengkap" alt="" muat="eager" class="h-36 w-auto sm:h-44" />
        </a>

        {{-- Ditulis setelah wordmark agar urutan Tab logis (wordmark dulu); posisinya tetap di pojok kanan atas. --}}
        <div class="absolute top-3 right-3">
            <x-theme-toggle />
        </div>

        <main id="konten" class="mt-6 w-full max-w-sm rounded-2xl border border-border bg-card p-6 text-card-foreground shadow-sm">
            {{ $slot }}
        </main>

        <p class="mt-6 text-center text-xs text-muted-foreground">Kriyuk, proyek uji kompetensi LSP. Data hanya untuk demo.</p>
    </div>

    <x-toast />
</body>
</html>
