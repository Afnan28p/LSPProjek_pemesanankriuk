@props(['name', 'title'])

@php
    $idJudul = "sheet-{$name}-judul";
@endphp

{{-- Sheet: panel yang meluncur dari kanan di desktop dan dari bawah di mobile. Memakai <dialog> + showModal()
     seperti x-modal (fokus terkunci, Esc menutup, fokus kembali ke pemicu), dan dibuka dengan event yang sama:
     $dispatch('modal-buka', 'nama'). Slot bawaan = isi yang bisa di-scroll, slot footer = bagian bawah yang menempel. --}}
<dialog x-data="tarikSheet"
        data-sheet
        x-on:modal-buka.window="if ($event.detail === @js($name)) $el.showModal()"
        x-on:modal-tutup.window="if ($event.detail === @js($name)) $el.close()"
        x-on:click="if ($event.target === $el) $el.close()"
        aria-labelledby="{{ $idJudul }}"
        class="fixed m-0 max-h-dvh w-full max-w-none flex-col border border-border bg-popover p-0 text-popover-foreground backdrop:bg-black/50 open:flex max-md:inset-x-0 max-md:top-auto max-md:bottom-0 max-md:max-h-[85dvh] max-md:rounded-t-3xl md:inset-y-0 md:right-0 md:left-auto md:h-dvh md:max-w-md md:rounded-none md:border-y-0 md:border-r-0">
    {{-- Pegangan (mobile): seret ke bawah untuk menutup sheet. --}}
    <div class="flex shrink-0 touch-none justify-center pt-3 md:hidden" aria-hidden="true"
         x-on:pointerdown="mulai($event)" x-on:pointermove="geser($event)" x-on:pointerup="lepas()" x-on:pointercancel="lepas()">
        <span class="h-1.5 w-12 rounded-full bg-muted-foreground/40"></span>
    </div>

    <header class="flex shrink-0 items-center justify-between gap-3 border-b border-line px-4 py-3">
        <h2 id="{{ $idJudul }}" class="text-xl font-extrabold tracking-tight">{{ $title }}</h2>
        <x-button size="icon" variant="ghost" aria-label="Tutup {{ strtolower($title) }}" x-on:click="$el.closest('dialog').close()">
            <x-icon name="x" />
        </x-button>
    </header>

    <div class="min-h-0 flex-1 overflow-y-auto px-4 py-2">{{ $slot }}</div>

    @if (isset($footer) && $footer->isNotEmpty())
        <footer class="shrink-0 border-t border-line bg-popover px-4 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">{{ $footer }}</footer>
    @endif
</dialog>
