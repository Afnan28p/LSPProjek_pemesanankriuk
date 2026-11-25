@props(['kode', 'judul', 'pesan' => null])

{{-- Kerangka halaman error. SENGAJA berdiri sendiri: tidak memakai session, pengguna login, token CSRF, atau query database,
     karena halaman ini juga dipakai saat database mati (500, 503) atau saat session bermasalah (419). Hanya CSS dari build
     (aset statis) dan skrip tema kecil. Tidak ada Alpine atau JavaScript aplikasi. --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $judul }} - {{ config('app.name') }}</title>
    @include('partials.theme-script')
    @vite('resources/css/app.css')
</head>
<body class="bg-background font-sans">
    <div class="dot-grid flex min-h-dvh flex-col items-center px-4 py-12 sm:justify-center">
        <a href="{{ url('/') }}" aria-label="Kriuk, ke beranda" class="inline-flex min-h-10 items-center rounded-md text-3xl font-semibold tracking-tight outline-none focus-visible:ring-2 focus-visible:ring-ring">Kriuk<span class="text-brand-text">.</span></a>

        <main class="mt-10 w-full max-w-md text-center">
            <p class="font-mono text-8xl font-semibold tracking-tighter text-muted-foreground tabular-nums" aria-hidden="true">{{ $kode }}</p>
            <h1 class="mt-4 text-2xl font-semibold tracking-tight text-balance">
                <span class="sr-only">Error {{ $kode }}: </span>{{ $judul }}
            </h1>

            @if ($pesan)
                <p class="mt-3 text-base text-balance text-muted-foreground">{{ $pesan }}</p>
            @endif

            <div class="mt-8 flex flex-wrap justify-center gap-2">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
