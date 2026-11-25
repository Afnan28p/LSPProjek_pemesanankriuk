@props(['jumlah', 'kurang', 'tambah', 'nama' => null, 'namaExpr' => null, 'maks' => 20])

{{-- Stepper "-  jumlah  +" untuk Alpine. Semua prop berupa EKSPRESI Alpine (string):
     jumlah = ekspresi angka, kurang/tambah = aksi saat tombol ditekan.
     Nama menu untuk label aksesibilitas: "nama" (teks tetap) atau "namaExpr" (ekspresi Alpine, di dalam x-for). --}}
@php
    $kelasTombol = 'inline-flex size-11 items-center justify-center outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-inset disabled:pointer-events-none disabled:opacity-40';
@endphp

<div role="group" {{ $attributes->merge(['class' => 'inline-flex items-center rounded-lg border border-control bg-background']) }}>
    <button type="button" x-on:click="{{ $kurang }}" class="{{ $kelasTombol }} rounded-l-lg"
            @if ($namaExpr) x-bind:aria-label="'Kurangi jumlah ' + {{ $namaExpr }}" @else aria-label="Kurangi jumlah {{ $nama }}" @endif>
        <x-icon name="minus" />
    </button>

    {{-- <output> otomatis diumumkan pembaca layar saat angkanya berubah. --}}
    <output class="min-w-8 px-1 text-center font-mono text-sm tabular-nums" x-text="{{ $jumlah }}"></output>

    <button type="button" x-on:click="{{ $tambah }}" x-bind:disabled="{{ $jumlah }} >= {{ $maks }}" class="{{ $kelasTombol }} rounded-r-lg"
            @if ($namaExpr) x-bind:aria-label="'Tambah jumlah ' + {{ $namaExpr }}" @else aria-label="Tambah jumlah {{ $nama }}" @endif>
        <x-icon name="plus" />
    </button>
</div>
