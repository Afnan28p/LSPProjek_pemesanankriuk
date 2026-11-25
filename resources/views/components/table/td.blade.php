@props(['numeric' => false])

{{-- numeric: rata kanan, monospace, angka sejajar (tabular-nums). Untuk harga, jumlah, dan kode. --}}
<td {{ $attributes->merge(['class' => 'px-3 py-2.5 align-middle '.($numeric ? 'text-right font-mono tabular-nums' : '')]) }}>{{ $slot }}</td>
