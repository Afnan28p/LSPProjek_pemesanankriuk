@props(['name'])

@php
    // Ukuran bawaan size-4. Jika pemanggil sudah memberi kelas size-*, jangan ditimpa.
    $kelas = str_contains((string) $attributes->get('class'), 'size-') ? 'shrink-0' : 'size-4 shrink-0';
@endphp

{{-- Dekoratif secara bawaan (aria-hidden). Ikon yang berdiri sendiri harus diberi aria-label oleh tombol/tautan induknya. --}}
<svg {{ $attributes->merge(['class' => $kelas, 'aria-hidden' => 'true']) }}
     xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{!! lucide_icon($name) !!}</svg>
