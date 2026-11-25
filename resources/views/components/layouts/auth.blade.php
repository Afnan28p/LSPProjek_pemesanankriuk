@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head', ['title' => $title])
</head>
<body class="bg-background font-sans" x-data>
    <a href="#konten" class="sr-only z-[70] rounded-lg bg-primary px-3 py-2 text-sm text-primary-foreground focus:not-sr-only focus:fixed focus:top-2 focus:left-2">Lewati ke konten</a>

    {{-- Kolom sempit di tengah di atas latar titik-titik samar (dot-grid). --}}
    <div class="dot-grid relative flex min-h-dvh flex-col items-center px-4 py-12 sm:justify-center">
        <x-wordmark class="text-3xl" />

        {{-- Ditulis setelah wordmark agar urutan Tab logis (wordmark dulu); posisinya tetap di pojok kanan atas. --}}
        <div class="absolute top-3 right-3">
            <x-theme-toggle />
        </div>

        <main id="konten" class="mt-8 w-full max-w-sm rounded-xl border border-border bg-card p-6 text-card-foreground">
            {{ $slot }}
        </main>

        <p class="mt-6 text-center text-xs text-muted-foreground">Proyek uji kompetensi LSP. Data hanya untuk demo.</p>
    </div>

    <x-toast />
</body>
</html>
