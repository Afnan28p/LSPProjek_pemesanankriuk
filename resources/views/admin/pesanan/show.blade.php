@php
    use App\Enums\StatusPembayaran;
    use App\Enums\StatusPesanan;

    $bayar = $pesanan->pembayaranTerbaru;
    $bisaDiverifikasi = $pesanan->status === StatusPesanan::MenungguVerifikasi;
    $bisaSelesai = $pesanan->status === StatusPesanan::Diproses;
@endphp

<x-layouts.admin :title="'Pesanan '.$pesanan->kode">
    <div x-data
         @if ($pesananGagal) x-init="$nextTick(() => $dispatch('modal-buka', 'tolak-pesanan'))" @endif>

        <p class="text-sm"><a href="{{ route('admin.pesanan.index') }}" class="link-underline text-muted-foreground hover:text-foreground">Semua pesanan</a></p>

        <div class="mt-3 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-2xl font-semibold tracking-tight">{{ $pesanan->kode }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <x-badge :tone="$pesanan->status->tone()">{{ $pesanan->status->label() }}</x-badge>
                    <span>Dibuat {{ $pesanan->created_at->translatedFormat('l, d F Y, H.i') }} WIB</span>
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                @if ($bisaDiverifikasi)
                    <x-button variant="brand" x-on:click="$dispatch('modal-buka', 'terima-pesanan')">Terima pesanan</x-button>
                    <x-button variant="outline" x-on:click="$dispatch('modal-buka', 'tolak-pesanan')">Tolak pesanan</x-button>
                @elseif ($bisaSelesai)
                    <x-button variant="brand" x-on:click="$dispatch('modal-buka', 'selesai-pesanan')">Tandai selesai</x-button>
                @endif
            </div>
        </div>

        @if ($pesanan->status === StatusPesanan::Ditolak)
            <div role="alert" class="mt-6 rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm">
                <p class="font-medium text-destructive-text">Pesanan ditolak</p>
                <p class="mt-1 break-words whitespace-pre-line">{{ $pesanan->alasan_penolakan ?: 'Tidak ada alasan yang dicatat.' }}</p>
            </div>
        @endif

        <div class="mt-8 grid gap-8 xl:grid-cols-2">
            <div class="grid content-start gap-8">
                {{-- Pelanggan --}}
                <section aria-labelledby="judul-pelanggan">
                    <h2 id="judul-pelanggan" class="text-lg font-medium tracking-tight">Pelanggan</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Nama</dt>
                            <dd class="mt-0.5 font-medium">{{ $pesanan->user->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Nomor HP</dt>
                            <dd class="mt-0.5 font-mono font-medium tabular-nums">{{ $pesanan->user->no_hp }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-muted-foreground">Email</dt>
                            <dd class="mt-0.5 font-medium break-all">{{ $pesanan->user->email }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Pesanan --}}
                <section aria-labelledby="judul-info">
                    <h2 id="judul-info" class="text-lg font-medium tracking-tight">Pesanan</h2>
                    <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Tipe layanan</dt>
                            <dd class="mt-0.5 font-medium">{{ $pesanan->tipe_layanan->label() }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Total</dt>
                            <dd class="mt-0.5 font-mono font-semibold tabular-nums">{{ rupiah($pesanan->total) }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-muted-foreground">Catatan pelanggan</dt>
                            <dd class="mt-0.5 break-words whitespace-pre-line">{{ $pesanan->catatan ?: '-' }}</dd>
                        </div>
                        @if ($pesanan->diverifikasi_pada)
                            <div class="sm:col-span-2">
                                <dt class="text-muted-foreground">Diverifikasi</dt>
                                <dd class="mt-0.5">oleh {{ $pesanan->verifikator?->name ?? 'admin yang sudah dihapus' }}, {{ $pesanan->diverifikasi_pada->translatedFormat('d F Y, H.i') }} WIB</dd>
                            </div>
                        @endif
                    </dl>
                </section>

                {{-- Item --}}
                <section aria-labelledby="judul-item">
                    <h2 id="judul-item" class="text-lg font-medium tracking-tight">Isi pesanan</h2>
                    <div class="mt-3">
                        <x-table caption="Isi pesanan {{ $pesanan->kode }}">
                            <thead>
                                <tr>
                                    <x-table.th>Menu</x-table.th>
                                    <x-table.th numeric>Harga</x-table.th>
                                    <x-table.th numeric>Jumlah</x-table.th>
                                    <x-table.th numeric>Subtotal</x-table.th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pesanan->detail as $baris)
                                    <tr>
                                        <x-table.td class="font-medium break-words">{{ $baris->nama_menu }}</x-table.td>
                                        <x-table.td numeric class="whitespace-nowrap">{{ rupiah($baris->harga) }}</x-table.td>
                                        <x-table.td numeric>{{ $baris->jumlah }}</x-table.td>
                                        <x-table.td numeric class="whitespace-nowrap">{{ rupiah($baris->subtotal) }}</x-table.td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-border">
                                    <x-table.td colspan="3" class="text-right text-muted-foreground">Total</x-table.td>
                                    <x-table.td numeric class="font-semibold whitespace-nowrap">{{ rupiah($pesanan->total) }}</x-table.td>
                                </tr>
                            </tfoot>
                        </x-table>
                    </div>
                </section>
            </div>

            <div class="grid content-start gap-8">
                {{-- Timeline --}}
                <section aria-labelledby="judul-linimasa">
                    <h2 id="judul-linimasa" class="text-lg font-medium tracking-tight">Perkembangan pesanan</h2>
                    <x-steps class="mt-4" :items="\App\Support\LinimasaPesanan::untuk($pesanan)" />
                </section>

                {{-- Pembayaran terbaru (baca saja; verifikasi pembayaran ada di halaman Pembayaran) --}}
                <section aria-labelledby="judul-pembayaran">
                    <h2 id="judul-pembayaran" class="text-lg font-medium tracking-tight">Pembayaran</h2>

                    @if ($bayar)
                        <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-muted-foreground">Status pembayaran</dt>
                                <dd class="mt-1"><x-badge :tone="$bayar->status->tone()">{{ $bayar->status->label() }}</x-badge></dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Metode</dt>
                                <dd class="mt-0.5 font-medium">{{ $bayar->metode->label() }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Jumlah dibayar</dt>
                                <dd class="mt-0.5 font-mono font-medium tabular-nums">{{ rupiah($bayar->jumlah) }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Nama pengirim</dt>
                                <dd class="mt-0.5 font-medium break-words">{{ $bayar->nama_pengirim }}</dd>
                            </div>
                        </dl>
                        <p class="mt-3 text-sm">
                            <a href="{{ route('pembayaran.bukti', $bayar) }}" target="_blank" rel="noopener" class="link-underline text-foreground">Lihat bukti pembayaran</a>
                            <span class="sr-only">(dibuka di tab baru)</span>
                        </p>
                        @if ($bayar->status === StatusPembayaran::Ditolak && $bayar->catatan_admin)
                            <p class="mt-3 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm break-words"><span class="font-medium text-destructive-text">Catatan admin:</span> {{ $bayar->catatan_admin }}</p>
                        @endif
                    @else
                        <p class="mt-2 text-sm text-muted-foreground">Belum ada pembayaran untuk pesanan ini.</p>
                    @endif
                </section>
            </div>
        </div>

        {{-- Modal aksi. Form dari halaman ini membawa ke=detail agar admin kembali ke halaman detail setelahnya. --}}
        @if ($bisaDiverifikasi)
            <x-modal name="terima-pesanan" confirm
                     title="Terima pesanan {{ $pesanan->kode }}?"
                     description="Pesanan dari {{ $pesanan->user->name }} ({{ rupiah($pesanan->total) }}) akan diterima. Pelanggan lalu diminta membayar."
                     confirm-label="Ya, terima" cancel-label="Batal"
                     :action="route('admin.pesanan.terima', ['pesanan' => $pesanan, 'ke' => 'detail'])" />

            <x-modal name="tolak-pesanan" title="Tolak pesanan {{ $pesanan->kode }}?">
                <p>Pesanan dari <strong>{{ $pesanan->user->name }}</strong> akan ditolak dan tidak bisa diproses lagi.</p>

                <form method="POST" action="{{ route('admin.pesanan.tolak', $pesanan) }}" class="mt-4 grid gap-4" novalidate>
                    @csrf
                    <x-ringkasan-galat :kolom="['alasan']" />
                    <input type="hidden" name="ke" value="detail">

                    <x-field label="Alasan penolakan" name="alasan" hint="Alasan ini terlihat oleh pelanggan di halaman pesanannya." required>
                        <x-textarea name="alasan" rows="3" required placeholder="Contoh: Rice Bowl Ayam Saus Lada Hitam sedang habis."></x-textarea>
                    </x-field>

                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'tolak-pesanan')">Batal</x-button>
                        <x-button type="submit" variant="destructive">Tolak pesanan</x-button>
                    </div>
                </form>
            </x-modal>
        @elseif ($bisaSelesai)
            <x-modal name="selesai-pesanan" confirm
                     title="Tandai pesanan {{ $pesanan->kode }} selesai?"
                     description="Pesanan akan ditandai sudah diserahkan ke pelanggan. Ini tidak bisa dibatalkan."
                     confirm-label="Ya, tandai selesai" cancel-label="Batal"
                     :action="route('admin.pesanan.selesai', ['pesanan' => $pesanan, 'ke' => 'detail'])" />
        @endif
    </div>
</x-layouts.admin>
