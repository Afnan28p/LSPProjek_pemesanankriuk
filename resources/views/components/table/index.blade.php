@props(['caption' => null])

{{-- Tabel: pembungkus bisa di-scroll; header menempel di atas saat pembungkus diberi tinggi maksimal (mis. class="max-h-96").
     Isi: <thead><tr><x-table.th>..</x-table.th></tr></thead><tbody><tr><x-table.td>..</x-table.td></tr></tbody> --}}
<div {{ $attributes->merge(['class' => 'relative w-full overflow-auto rounded-xl border border-border']) }}>
    <table class="w-full caption-bottom text-left text-sm [&_tbody_tr]:border-b [&_tbody_tr]:border-line [&_tbody_tr]:transition-colors [&_tbody_tr:last-child]:border-b-0 [&_tbody_tr:hover]:bg-muted/50">
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
