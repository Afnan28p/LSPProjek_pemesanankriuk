{{-- Bagian "Identitas brand Kriyuk" di /_desain (Langkah R2): palet, logo di berbagai latar, tipografi, motif, dan maskot.
     Ringkasan aturan yang sama ada di docs/DESAIN.md bagian "Identitas brand Kriyuk". --}}
@php
    $palet = [
        ['Merah', '#D4132A', 'bg-[#D4132A] text-white', 'Aksi utama, harga promo, indikator keranjang. Putih di atasnya 5,35:1.'],
        ['Coklat', '#52331B', 'bg-[#52331B] text-[#FFF8EC]', 'Teks utama, footer, sidebar admin. Krem di atasnya lebih dari 10:1.'],
        ['Kuning', '#FFC645', 'bg-[#FFC645] text-[#52331B]', 'Aksen: band promo, badge Populer. Teks selalu coklat (7,26:1).'],
        ['Krem', '#FFF8EC', 'bg-[#FFF8EC] text-[#52331B] border border-border', 'Latar section hangat. Merah di atasnya 5,07:1.'],
        ['Putih', '#FFFFFF', 'bg-white text-[#52331B] border border-border', 'Kartu dan permukaan.'],
    ];
@endphp

<section aria-labelledby="judul-brand" class="bg-krem px-4 py-10 sm:px-8">
    <h2 id="judul-brand" class="judul-section flex items-center gap-2"><x-garis-kejut class="size-7 text-brand-text" />Identitas brand Kriyuk<x-garis-kejut sisi="kanan" class="size-7 text-brand-text" /></h2>
    <p class="mt-1 text-muted-foreground">Tagline: <span class="font-display text-xl text-brand-text">Kukuruyukkk!</span> Dipakai secukupnya, paling banyak sekali per interaksi.</p>

    <h3 class="mt-8 text-lg font-bold">Palet dari logo</h3>
    <ul class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($palet as [$nama, $hex, $kelas, $guna])
            <li class="overflow-hidden rounded-2xl bg-card shadow-sm">
                <div class="flex h-20 items-end p-3 {{ $kelas }}"><span class="font-display text-xl">{{ $nama }}</span></div>
                <div class="p-3 text-sm"><p class="font-mono font-semibold">{{ $hex }}</p><p class="mt-1 text-muted-foreground">{{ $guna }}</p></div>
            </li>
        @endforeach
    </ul>

    <h3 class="mt-8 text-lg font-bold">Logo di berbagai latar</h3>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <figure class="rounded-2xl bg-white p-5 text-[#52331B]"><x-logo jenis="wordmark" latar="terang" class="h-10 w-auto" /><figcaption class="mt-3 text-sm"><strong>Benar:</strong> wordmark coklat di putih/krem.</figcaption></figure>
        <figure class="rounded-2xl bg-[#D4132A] p-5 text-white"><x-logo jenis="wordmark" latar="gelap" class="h-10 w-auto" /><figcaption class="mt-3 text-sm"><strong>Benar:</strong> wordmark putih di latar merah.</figcaption></figure>
        <figure class="rounded-2xl bg-[#52331B] p-5 text-[#FFF8EC]"><x-logo jenis="lengkap" latar="gelap" class="h-24 w-auto" /><figcaption class="mt-3 text-sm"><strong>Benar:</strong> versi -gelap di latar coklat.</figcaption></figure>
        <figure class="rounded-2xl bg-[#FFC645] p-5 text-[#52331B]"><x-logo jenis="lengkap" latar="terang" class="h-24 w-auto" /><figcaption class="mt-3 text-sm"><strong>Benar:</strong> logo berwarna di latar kuning.</figcaption></figure>
    </div>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        {{-- Contoh SALAH yang disengaja, hanya di halaman uji: bagian merah/coklat logo hilang di latar yang sewarna. --}}
        <figure class="rounded-2xl border-2 border-dashed border-destructive p-3">
            <div class="flex gap-3">
                <div class="rounded-xl bg-[#D4132A] p-3"><x-logo jenis="maskot" latar="terang" alt="" class="h-16 w-auto" /></div>
                <div class="rounded-xl bg-[#52331B] p-3"><x-logo jenis="wordmark" latar="terang" alt="" class="h-10 w-auto" /></div>
            </div>
            <figcaption class="mt-3 text-sm"><strong class="text-destructive-text">Salah:</strong> logo berwarna di latar merah (mangkuk hilang) dan wordmark coklat di latar coklat (tidak terbaca). Jangan juga meregangkan, memutar, memberi bayangan, atau mengubah warna logo.</figcaption>
        </figure>
        <figure class="rounded-2xl bg-white p-3 text-[#52331B]">
            <div class="flex items-center gap-4"><x-logo jenis="stack" latar="terang" class="h-24 w-auto" /><x-logo jenis="maskot" latar="terang" alt="" class="h-16 w-auto" /></div>
            <figcaption class="mt-3 text-sm">Logo stack dan maskot saja. Maskot dekoratif memakai alt kosong.</figcaption>
        </figure>
    </div>

    <h3 class="mt-8 text-lg font-bold">Tipografi</h3>
    <div class="mt-3 grid gap-3 rounded-2xl bg-card p-5 shadow-sm">
        <p class="judul-besar">Ayam kriyuk, panas dari dapur.</p>
        <p class="judul-section">Judul section: Menu favorit</p>
        <p class="harga-besar text-3xl text-brand-text">Rp 28.000</p>
        <p class="max-w-prose">Teks isi, form, tabel, dan admin memakai Geist. Heading besar memakai Lilita One (font display), sentence case, huruf normal.</p>
        <p class="font-mono tabular-nums">Harga di tabel: Rp 25.000 &middot; Rp 132.000</p>
    </div>

    <h3 class="mt-8 text-lg font-bold">Motif garis kejut, maskot, dan suara brand</h3>
    <div class="mt-3 grid gap-3 sm:grid-cols-3">
        <div class="flex items-center justify-center gap-2 rounded-2xl bg-card p-5 shadow-sm">
            <x-garis-kejut class="size-8 text-foreground" /><x-badge tone="kuning">Populer</x-badge><x-garis-kejut sisi="kanan" class="size-8 text-foreground" />
        </div>
        <div class="flex items-center justify-center rounded-2xl bg-card p-5 shadow-sm">
            <x-button variant="brand" pill><x-memuat /></x-button>
        </div>
        <x-empty-state maskot title="Keranjangmu masih kosong" description="Ayamnya sudah siap, tinggal dipilih." class="bg-card">
            <x-button href="{{ route('menu') }}" variant="brand" pill>Lihat menu</x-button>
        </x-empty-state>
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
        <x-button variant="brand" pill x-on:click="window.toast('Kukuruyuk! Ayam Kriyuk Original 2 pcs masuk keranjang.', 'success', { maskot: true, aksi: { label: 'Lihat keranjang', url: '/keranjang' } })">Contoh toast maskot</x-button>
        <x-button variant="kuning" pill x-on:click="$dispatch('modal-buka', 'contoh-promo-brand')">Contoh popup promo</x-button>
    </div>
    <x-modal name="contoh-promo-brand" latar="kuning" kelas-judul="font-display text-3xl leading-tight text-brand pr-2" title="Paket hemat mulai Rp 25.000" description="Satu potong ayam goreng tepung, nasi putih, dan es teh manis.">
        <div class="relative flex aspect-video items-center justify-center rounded-2xl bg-background text-brand-text" aria-hidden="true">
            <x-icon name="ticket-percent" class="size-16" />
            <x-logo jenis="maskot" latar="terang" alt="" class="absolute -right-3 -bottom-6 h-auto w-24" />
        </div>
        <x-slot:footer>
            <x-button variant="outline" pill x-on:click="$el.closest('dialog').close()">Nanti saja</x-button>
            <x-button href="{{ route('menu') }}" variant="brand" pill>Lihat menu</x-button>
        </x-slot:footer>
    </x-modal>
</section>
