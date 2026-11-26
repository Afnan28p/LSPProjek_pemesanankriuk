@props(['teks' => 'Sebentar ya…'])

{{-- Isi tombol proses yang sedang menunggu server: maskot kecil memantul + teks. Tombol kecil tetap memakai spinner. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    {{-- Lingkaran selalu putih: maskot berwarna tidak boleh di atas latar merah (tombol) atau coklat (mode gelap). --}}
    <span class="inline-flex size-7 items-center justify-center rounded-full bg-white" aria-hidden="true">
        <x-logo jenis="maskot" latar="terang" alt="" class="maskot-pantul h-auto w-5" />
    </span>
    {{ $teks }}
</span>
