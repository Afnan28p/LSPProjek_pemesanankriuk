@php
    use App\Enums\StatusPembayaran;

    $pesanan = $pembayaran->pesanan;
    $beda = $pembayaran->jumlah !== $pesanan->total;
    $menunggu = $pembayaran->status === StatusPembayaran::Menunggu;
    $urlBukti = route('pembayaran.bukti', $pembayaran);
@endphp

<x-layouts.admin :title="'Pembayaran '.$pesanan->kode">
    <div x-data
         @if ($gagal) x-init="$nextTick(() => $dispatch('modal-buka', 'tolak-pembayaran'))" @endif>

        <p class="text-sm"><a href="{{ route('admin.pembayaran.index') }}" class="link-underline text-muted-foreground hover:text-foreground">Semua pembayaran</a></p>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Pembayaran <span class="font-mono">{{ $pesanan->kode }}</span></h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <x-badge :tone="$pembayaran->status->tone()">{{ $pembayaran->status->label() }}</x-badge>
                    <span>Diunggah {{ $pembayaran->created_at->translatedFormat('l, d F Y, H.i') }} WIB</span>
                </p>
            </div>

            @if ($menunggu)
                <div class="flex flex-wrap gap-2">
                    <x-button variant="brand" x-on:click="$dispatch('modal-buka', 'terima-pembayaran')">Terima pembayaran</x-button>
                    <x-button variant="outline" x-on:click="$dispatch('modal-buka', 'tolak-pembayaran')">Tolak pembayaran</x-button>
                </div>
            @endif
        </div>

        @if ($beda)
            <div role="alert" class="mt-6 rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm">
                <p class="font-medium text-destructive-text">Jumlah tidak sama dengan total pesanan</p>
                <p class="mt-1">Dibayar {{ rupiah($pembayaran->jumlah) }}, total pesanan {{ rupiah($pesanan->total) }} (selisih {{ rupiah(abs($pembayaran->jumlah - $pesanan->total)) }}). Periksa bukti dengan teliti sebelum menerima.</p>
            </div>
        @endif

        <div class="mt-8 grid gap-8 xl:grid-cols-2">
            {{-- Bukti: gambar dari rute private (hanya admin dan pemilik), klik untuk memperbesar. --}}
            <section aria-labelledby="judul-bukti">
                <h2 id="judul-bukti" class="text-lg font-medium tracking-tight">Bukti pembayaran</h2>
                <button type="button" x-on:click="$dispatch('modal-buka', 'bukti-besar')"
                        class="mt-3 block w-full cursor-zoom-in rounded-xl border border-line bg-surface p-2 outline-none focus-visible:ring-2 focus-visible:ring-ring"
                        aria-label="Perbesar bukti pembayaran">
                    <img src="{{ $urlBukti }}" alt="Bukti pembayaran dari {{ $pembayaran->nama_pengirim }}" class="mx-auto max-h-96 w-auto max-w-full rounded-lg object-contain">
                </button>
                <p class="mt-2 text-sm"><a href="{{ $urlBukti }}" target="_blank" rel="noopener" class="link-underline text-foreground">Buka di tab baru</a></p>
            </section>

            <div class="grid content-start gap-8">
                <section aria-labelledby="judul-bayar">
                    <h2 id="judul-bayar" class="text-lg font-medium tracking-tight">Data pembayaran</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Metode</dt>
                            <dd class="mt-0.5 font-medium">{{ $pembayaran->metode->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Nama pengirim</dt>
                            <dd class="mt-0.5 font-medium break-words">{{ $pembayaran->nama_pengirim }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Jumlah dibayar</dt>
                            <dd class="mt-0.5 font-mono font-semibold tabular-nums {{ $beda ? 'text-destructive-text' : '' }}">{{ rupiah($pembayaran->jumlah) }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Total pesanan</dt>
                            <dd class="mt-0.5 font-mono font-semibold tabular-nums">{{ rupiah($pesanan->total) }}</dd>
                        </div>
                        @if ($pembayaran->diverifikasi_pada)
                            <div class="sm:col-span-2">
                                <dt class="text-muted-foreground">Diverifikasi</dt>
                                <dd class="mt-0.5">oleh {{ $pembayaran->verifikator?->name ?? 'admin yang sudah dihapus' }}, {{ $pembayaran->diverifikasi_pada->translatedFormat('d F Y, H.i') }} WIB</dd>
                            </div>
                        @endif
                        @if ($pembayaran->catatan_admin)
                            <div class="sm:col-span-2">
                                <dt class="text-muted-foreground">Catatan admin</dt>
                                <dd class="mt-0.5 break-words whitespace-pre-line">{{ $pembayaran->catatan_admin }}</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                <section aria-labelledby="judul-pesanan">
                    <h2 id="judul-pesanan" class="text-lg font-medium tracking-tight">Pesanan</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Kode</dt>
                            <dd class="mt-0.5"><a href="{{ route('admin.pesanan.show', $pesanan) }}" class="font-mono font-medium underline-offset-2 hover:underline">{{ $pesanan->kode }}</a></dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Status pesanan</dt>
                            <dd class="mt-1"><x-badge :tone="$pesanan->status->tone()">{{ $pesanan->status->label() }}</x-badge></dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Pelanggan</dt>
                            <dd class="mt-0.5 font-medium">{{ $pesanan->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Tipe layanan</dt>
                            <dd class="mt-0.5 font-medium">{{ $pesanan->tipe_layanan->label() }}</dd>
                        </div>
                    </dl>

                    <ul class="mt-4 divide-y divide-line border-y border-line text-sm">
                        @foreach ($pesanan->detail as $baris)
                            <li class="flex items-start justify-between gap-3 py-2">
                                <span class="min-w-0 break-words">{{ $baris->nama_menu }} <span class="font-mono text-xs text-muted-foreground tabular-nums">&times; {{ $baris->jumlah }}</span></span>
                                <span class="font-mono tabular-nums">{{ rupiah($baris->subtotal) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>
        </div>

        <x-modal name="bukti-besar" title="Bukti pembayaran" class="max-w-3xl">
            <img src="{{ $urlBukti }}" alt="Bukti pembayaran dari {{ $pembayaran->nama_pengirim }}, ukuran besar" class="max-h-[75vh] w-full rounded-lg object-contain">
        </x-modal>

        @if ($menunggu)
            <x-modal name="terima-pembayaran" confirm
                     title="Terima pembayaran {{ $pesanan->kode }}?"
                     description="Pembayaran {{ rupiah($pembayaran->jumlah) }} dari {{ $pembayaran->nama_pengirim }} akan diterima dan pesanan langsung diproses."
                     confirm-label="Ya, terima" cancel-label="Batal"
                     :action="route('admin.pembayaran.terima', ['pembayaran' => $pembayaran, 'ke' => 'detail'])" />

            <x-modal name="tolak-pembayaran" title="Tolak pembayaran {{ $pesanan->kode }}?">
                <p>Pesanan kembali menunggu pembayaran dan pelanggan bisa mengunggah ulang bukti.</p>

                <form method="POST" action="{{ route('admin.pembayaran.tolak', $pembayaran) }}" class="mt-4 grid gap-4" novalidate>
                    @csrf
                    <x-ringkasan-galat :kolom="['catatan']" />
                    <input type="hidden" name="ke" value="detail">

                    <x-field label="Catatan penolakan" name="catatan" hint="Catatan ini terlihat oleh pelanggan di atas form unggah ulang." required>
                        <x-textarea name="catatan" rows="3" required placeholder="Contoh: Foto buram, nominal tidak terbaca."></x-textarea>
                    </x-field>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'tolak-pembayaran')">Batal</x-button>
                        <x-button type="submit" variant="destructive">Tolak pembayaran</x-button>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.admin>
