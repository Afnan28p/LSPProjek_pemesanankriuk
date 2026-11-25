@php
    // Pesan flash dari server (session). Pengiriman biasa: return back()->with('success', 'Menu disimpan.');
    $flash = collect(['success', 'error', 'warning', 'info'])
        ->mapWithKeys(fn ($tipe) => [$tipe => session($tipe)])
        ->filter(fn ($pesan) => is_string($pesan) && $pesan !== '')
        ->all();

    // Pesan dari penanganan galat yang terjadi sebelum session aktif (unggahan terlalu besar) dikirim lewat parameter URL
    // ?galat=... Hanya kunci yang dikenal yang dipakai, dan teksnya tetap dari server (bukan dari URL).
    if (request()->query('galat') === 'unggahan-terlalu-besar') {
        $flash['error'] = \App\Support\PesanGalat::UNGGAHAN_TERLALU_BESAR;
    }
@endphp

{{-- Wadah toast. role="status" + aria-live: pembaca layar membacakan toast baru tanpa memindahkan fokus.
     Dari JavaScript: window.toast('Pesan', 'success') (tipe: success, error, warning, info).
     Posisi: atas di mobile, kanan bawah di layar sm ke atas. Hilang otomatis setelah 5 detik;
     timer berhenti saat kursor atau fokus ada di toast supaya sempat dibaca. --}}
<div x-data
     x-init="Object.entries(@js($flash)).forEach(([tipe, pesan]) => $store.toast.add(pesan, tipe)); { const u = new URL(location.href); if (u.searchParams.has('galat')) { u.searchParams.delete('galat'); history.replaceState(null, '', u) } }"
     class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col gap-2 sm:inset-x-auto sm:top-auto sm:right-4 sm:bottom-4 sm:w-96"
     role="status" aria-live="polite" aria-atomic="false">
    <template x-for="item in $store.toast.items" x-bind:key="item.id">
        <div x-data="{
                timer: null,
                mulai() { this.timer = setTimeout(() => $store.toast.remove(item.id), 5000) },
                jeda() { clearTimeout(this.timer) },
            }"
             x-init="mulai()"
             x-on:mouseenter="jeda()" x-on:mouseleave="mulai()"
             x-on:focusin="jeda()" x-on:focusout="mulai()"
             x-transition.opacity
             class="pointer-events-auto flex items-start gap-3 rounded-xl border border-border bg-popover p-3 text-popover-foreground">
            <span class="mt-0.5 shrink-0">
                <x-icon name="circle-check" class="size-5 text-success-text" x-show="item.tipe === 'success'" />
                <x-icon name="circle-x" class="size-5 text-destructive-text" x-show="item.tipe === 'error'" x-cloak />
                <x-icon name="triangle-alert" class="size-5 text-warning-text" x-show="item.tipe === 'warning'" x-cloak />
                <x-icon name="info" class="size-5 text-info-text" x-show="item.tipe === 'info'" x-cloak />
            </span>
            <p class="min-w-0 flex-1 text-sm leading-5 break-words" x-text="item.pesan"></p>
            <button type="button" x-on:click="$store.toast.remove(item.id)" aria-label="Tutup notifikasi"
                    class="-m-2 flex size-11 shrink-0 items-center justify-center rounded-md text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring">
                <x-icon name="x" />
            </button>
        </div>
    </template>
</div>

{{-- Jika JavaScript mati, pesan flash tetap terbaca. --}}
@if ($flash)
    <noscript>
        <div class="fixed inset-x-4 top-4 z-[60] rounded-xl border border-border bg-popover p-3 text-sm text-popover-foreground sm:right-4 sm:left-auto sm:w-96">
            @foreach ($flash as $pesan)
                <p>{{ $pesan }}</p>
            @endforeach
        </div>
    </noscript>
@endif
