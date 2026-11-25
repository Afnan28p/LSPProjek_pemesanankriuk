@php
    $detik = (int) ($exception->getHeaders()['Retry-After'] ?? 60);
@endphp

{{-- Terlalu banyak permintaan (throttle). Menggantikan halaman bawaan Laravel yang berbahasa Inggris. --}}
<x-layouts.galat kode="429" judul="Terlalu banyak percobaan" :pesan="'Demi keamanan, jumlah percobaan dibatasi. Tunggu sekitar '.$detik.' detik, lalu coba lagi.'">
    @include('errors._tombol')
</x-layouts.galat>
