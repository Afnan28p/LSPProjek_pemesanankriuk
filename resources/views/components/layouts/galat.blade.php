@props(['kode', 'judul', 'pesan' => null, 'sapaan' => null])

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
    @include('partials.meta-brand', ['title' => $judul])
    @include('partials.theme-script')
    @vite('resources/css/app.css')
</head>
<body class="bg-background font-sans">
    <div class="flex min-h-dvh bg-krem flex-col items-center px-4 py-12 sm:justify-center">
        <x-wordmark />

        <main class="mt-10 w-full max-w-md text-center">
            {{-- Maskot ditampilkan tenang (tanpa animasi); di halaman galat server tidak ada candaan. --}}
            <x-logo jenis="maskot" alt="" muat="eager" class="mx-auto h-auto w-44" />
            <p class="mt-2 font-display text-5xl text-muted-foreground tabular-nums" aria-hidden="true">{{ $kode }}</p>
            @if ($sapaan)
                <p class="mt-3 font-display text-3xl text-balance text-brand-text">{{ $sapaan }}</p>
            @endif
            <h1 class="mt-3 text-2xl font-semibold tracking-tight text-balance">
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
