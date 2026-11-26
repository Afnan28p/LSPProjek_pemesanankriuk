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
     Dari JavaScript: window.toast('Pesan', 'success', { aksi: { label, url | onClick } }) (lihat resources/js/toast.js).
     Posisi: atas di mobile, kanan bawah di layar sm ke atas. Masuk dengan pantulan, keluar memudar; hilang setelah 5 detik
     dengan batang hitung mundur yang berhenti saat kursor atau fokus ada di toast. Di layar sentuh bisa digeser ke samping.
     Maksimal tiga; yang lebih lama menyusut ke belakang. --}}
<div x-data
     x-init="Object.entries(@js($flash)).forEach(([tipe, pesan]) => $store.toast.add(pesan, tipe)); { const u = new URL(location.href); if (u.searchParams.has('galat')) { u.searchParams.delete('galat'); history.replaceState(null, '', u) } }"
     class="pointer-events-none fixed inset-x-4 top-4 z-[60] flex flex-col gap-2 sm:inset-x-auto sm:top-auto sm:right-4 sm:bottom-4 sm:w-96"
     role="status" aria-live="polite" aria-atomic="false">
    <template x-for="(item, i) in $store.toast.items" x-bind:key="item.id">
        <div x-data="satuToast(item.id)"
             x-on:mouseenter="jeda()" x-on:mouseleave="lanjut()"
             x-on:focusin="jeda()" x-on:focusout="lanjut()"
             x-bind:class="x0 !== null && '!transition-none'"
             x-on:pointerdown="mulaiGeser($event)" x-on:pointermove="geser($event)" x-on:pointerup="lepasGeser()" x-on:pointercancel="lepasGeser()"
             x-bind:style="{
                 transform: `translateX(${dx}px) scale(${1 - ($store.toast.items.length - 1 - i) * 0.04})`,
                 opacity: item.keluar ? 0 : 1 - Math.abs(dx) / 200 - ($store.toast.items.length - 1 - i) * 0.12,
             }"
             class="toast-masuk pointer-events-auto relative flex touch-pan-y items-start gap-3 overflow-hidden rounded-2xl border border-border bg-popover p-3 pb-4 text-popover-foreground shadow-lg transition-[opacity,transform] duration-200">
            <span class="ikon-pop mt-0.5 shrink-0">
                <span x-show="item.maskot" x-cloak class="-my-1 flex size-8 items-center justify-center rounded-full bg-krem"><x-logo jenis="maskot" alt="" class="h-auto w-6" /></span>
                <x-icon name="circle-check" class="size-5 text-success-text" x-show="! item.maskot && item.tipe === 'success'" />
                <x-icon name="circle-x" class="size-5 text-destructive-text" x-show="item.tipe === 'error'" x-cloak />
                <x-icon name="triangle-alert" class="size-5 text-warning-text" x-show="! item.maskot && item.tipe === 'warning'" x-cloak />
                <x-icon name="info" class="size-5 text-info-text" x-show="! item.maskot && item.tipe === 'info'" x-cloak />
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-sm leading-5 break-words" x-text="item.pesan"></p>
                <template x-if="item.aksi">
                    <div class="mt-1">
                        <template x-if="item.aksi.url">
                            <a x-bind:href="item.aksi.url" x-text="item.aksi.label" class="inline-flex min-h-11 items-center rounded-full font-bold text-brand-text underline-offset-2 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"></a>
                        </template>
                        <template x-if="! item.aksi.url">
                            <button type="button" x-on:click="$store.toast.jalankanAksi(item)" x-text="item.aksi.label" class="inline-flex min-h-11 items-center rounded-full font-bold text-brand-text underline-offset-2 outline-none hover:underline focus-visible:ring-2 focus-visible:ring-ring"></button>
                        </template>
                    </div>
                </template>
            </div>
            <button type="button" x-on:click="$store.toast.remove(item.id)" aria-label="Tutup notifikasi"
                    class="-m-2 flex size-11 shrink-0 items-center justify-center rounded-full text-muted-foreground outline-none hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring">
                <x-icon name="x" />
            </button>

            {{-- Batang hitung mundur (hanya visual; waktu sebenarnya diatur satuToast di resources/js/toast.js). --}}
            <span aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1 origin-left motion-reduce:hidden"
                  x-bind:class="{ success: 'bg-success', error: 'bg-destructive', warning: 'bg-warning', info: 'bg-info' }[item.tipe]"
                  x-bind:style="`animation: hitung-mundur 5000ms linear forwards; animation-play-state: ${dijeda ? 'paused' : 'running'}`"></span>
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
