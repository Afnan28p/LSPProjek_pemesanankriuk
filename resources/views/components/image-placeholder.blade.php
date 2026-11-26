@props(['name'])

{{-- Pengganti foto saat menu belum punya gambar: maskot Kriyuk kecil dan samar di atas latar krem. Rasio bawaan 4:3. --}}
<div role="img" aria-label="Foto {{ $name }} belum tersedia"
     {{ $attributes->merge(['class' => 'flex aspect-[4/3] items-center justify-center overflow-hidden rounded-lg bg-krem']) }}>
    <x-logo jenis="maskot" alt="" class="h-auto w-2/5 opacity-30" />
</div>
