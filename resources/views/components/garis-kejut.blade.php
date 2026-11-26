@props(['sisi' => 'kiri'])

{{-- Motif "garis kejut" dari logo Kriyuk: tiga garis meruncing yang memancar (seperti di kiri-kanan mangkuk).
     Dekoratif (aria-hidden), warnanya mengikuti currentColor; sisi="kanan" dicerminkan. --}}
<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"
     {{ $attributes->merge(['class' => 'inline-block size-6 shrink-0'.($sisi === 'kanan' ? ' -scale-x-100' : '')]) }}>
    <path d="M7.3 2.1c.5-.3 1.1-.2 1.4.3l5.6 8.4c.2.3-.1.7-.5.5L6.6 5.1c-.7-.5-.6-2.5.7-3z" />
    <path d="M2.3 9.4c.2-.6.8-.9 1.4-.7l9.4 3.4c.4.1.4.7 0 .8l-9.8 1.3c-.9.1-1.8-1.5-1-4.8z" />
    <path d="M3.7 19.8c-.4-.5-.3-1.2.2-1.5l8.1-4.9c.3-.2.7.2.5.5l-5.5 7.8c-.5.7-2.3.6-3.3-1.9z" />
</svg>
