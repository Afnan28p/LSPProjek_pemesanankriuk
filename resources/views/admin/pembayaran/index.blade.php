@php
    use App\Enums\StatusPembayaran;
    use Illuminate\Support\Js;

    $filterForm = ['status' => $status, 'q' => $cari, 'page' => $pembayaran->currentPage()];

    // Ekspresi Alpine untuk tombol baris. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $info = fn ($b) => [
        'kode' => $b->pesanan->kode,
        'nama' => $b->nama_pengirim,
        'jumlah' => rupiah($b->jumlah),
        'terima' => route('admin.pembayaran.terima', $b),
        'tolak' => route('admin.pembayaran.tolak', $b),
    ];
    $pilih = fn ($b, $modal) => 'bayar = '.Js::from($info($b))."; \$dispatch('modal-buka', '{$modal}')";
    $awal = $gagal ? $info($gagal) : ['kode' => '', 'nama' => '', 'jumlah' => '', 'terima' => '', 'tolak' => ''];

    $kosong = [
        'menunggu' => ['Tidak ada pembayaran yang menunggu verifikasi', 'Bukti pembayaran baru dari pelanggan akan muncul di sini. Badge di sidebar ikut bertambah.'],
        'diterima' => ['Belum ada pembayaran yang diterima', 'Pembayaran yang kamu terima tercatat di sini.'],
        'ditolak' => ['Belum ada pembayaran yang ditolak', 'Pembayaran yang kamu tolak tercatat di sini beserta catatannya.'],
    ];
@endphp

<x-layouts.admin title="Pembayaran">
    <div x-data="{ bayar: {{ Js::from($awal) }} }"
         @if ($gagal) x-init="$nextTick(() => $dispatch('modal-buka', 'tolak-pembayaran'))" @endif>

        <h1 class="text-2xl font-semibold tracking-tight">Verifikasi pembayaran</h1>
        <p class="mt-1 text-sm text-muted-foreground">Periksa bukti pembayaran. Bila diterima pesanan diproses; bila ditolak pelanggan diminta mengunggah ulang bukti.</p>

        <nav aria-label="Filter status pembayaran" class="mt-6 flex flex-wrap gap-x-1 border-b border-line">
            @foreach ($tabs as $nilai => $label)
                <a href="{{ route('admin.pembayaran.index', array_filter(['status' => $nilai === 'menunggu' ? null : $nilai, 'q' => $cari])) }}"
                   @if ($status === $nilai) aria-current="page" @endif
                   class="-mb-px flex min-h-11 items-center gap-1.5 border-b-2 px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $status === $nilai ? 'border-foreground font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                    <span class="rounded-md bg-muted px-1.5 font-mono text-xs text-foreground tabular-nums">{{ $hitung[$nilai] }}</span>
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.pembayaran.index') }}" role="search" class="mt-4 flex max-w-md gap-2">
            @if ($status !== 'menunggu')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative flex-1">
                <label for="cari" class="sr-only">Cari kode pesanan atau nama pengirim</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari kode atau nama pengirim" class="pl-8" />
            </div>
            <x-button type="submit" variant="outline">Cari</x-button>
            @if ($cari !== '')
                <x-button href="{{ route('admin.pembayaran.index', array_filter(['status' => $status === 'menunggu' ? null : $status])) }}" variant="ghost">Hapus</x-button>
            @endif
        </form>

        <div class="mt-4">
            @if ($pembayaran->isEmpty())
                @if ($cari !== '')
                    <x-empty-state title="Tidak ada pembayaran yang cocok" description="Tidak ada pembayaran pada tab ini yang cocok dengan &quot;{{ $cari }}&quot;." icon="search-x" />
                @else
                    <x-empty-state :title="$kosong[$status][0]" :description="$kosong[$status][1]" icon="credit-card" />
                @endif
            @else
                <x-table caption="Daftar pembayaran">
                    <thead>
                        <tr>
                            <x-table.th>Pesanan</x-table.th>
                            <x-table.th class="max-md:hidden">Pelanggan</x-table.th>
                            <x-table.th class="max-md:hidden">Metode dan pengirim</x-table.th>
                            <x-table.th numeric class="max-md:hidden">Dibayar / total</x-table.th>
                            <x-table.th class="max-md:hidden">Diunggah</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pembayaran as $b)
                            @php $beda = $b->jumlah !== $b->pesanan->total; @endphp
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('admin.pembayaran.show', $b) }}" class="font-mono text-sm font-medium underline-offset-2 hover:underline">{{ $b->pesanan->kode }}</a>
                                    <div class="mt-1 grid gap-1 text-xs text-muted-foreground md:hidden">
                                        <span class="text-sm text-foreground">{{ $b->pesanan->user->name }}</span>
                                        <span>{{ $b->metode->label() }} &middot; {{ $b->nama_pengirim }}</span>
                                        <span class="font-mono text-sm tabular-nums {{ $beda ? 'font-semibold text-destructive-text' : 'text-foreground' }}">{{ rupiah($b->jumlah) }} / {{ rupiah($b->pesanan->total) }}@if ($beda) (beda)@endif</span>
                                        <span>{{ $b->created_at->translatedFormat('d M Y, H.i') }} WIB</span>
                                        <span><x-badge :tone="$b->status->tone()">{{ $b->status->label() }}</x-badge></span>
                                    </div>
                                </x-table.td>
                                <x-table.td class="max-md:hidden">{{ $b->pesanan->user->name }}</x-table.td>
                                <x-table.td class="max-md:hidden">
                                    {{ $b->metode->label() }}
                                    <span class="block text-xs text-muted-foreground">{{ $b->nama_pengirim }}</span>
                                </x-table.td>
                                <x-table.td numeric class="whitespace-nowrap max-md:hidden">
                                    {{-- Jumlah yang tidak sama dengan total ditandai merah dengan kata "beda" (tidak hanya warna). --}}
                                    <span class="{{ $beda ? 'font-semibold text-destructive-text' : '' }}">{{ rupiah($b->jumlah) }}</span>
                                    <span class="block text-xs text-muted-foreground">dari {{ rupiah($b->pesanan->total) }}@if ($beda) <span class="font-medium text-destructive-text">(beda)</span>@endif</span>
                                </x-table.td>
                                <x-table.td class="whitespace-nowrap max-md:hidden">
                                    <time datetime="{{ $b->created_at->toIso8601String() }}" title="{{ $b->created_at->translatedFormat('l, d F Y, H.i') }} WIB">{{ $b->created_at->translatedFormat('d M Y, H.i') }}</time>
                                </x-table.td>
                                <x-table.td>
                                    <div class="flex flex-col gap-1.5 md:flex-row md:flex-wrap">
                                        @if ($b->status === StatusPembayaran::Menunggu)
                                            <x-button size="sm" variant="brand" :x-on:click="$pilih($b, 'terima-pembayaran')" aria-label="Terima pembayaran {{ $b->pesanan->kode }}">Terima</x-button>
                                            <x-button size="sm" variant="outline" :x-on:click="$pilih($b, 'tolak-pembayaran')" aria-label="Tolak pembayaran {{ $b->pesanan->kode }}">Tolak</x-button>
                                        @endif
                                        <x-button size="sm" variant="ghost" href="{{ route('admin.pembayaran.show', $b) }}" aria-label="Lihat bukti dan detail pembayaran {{ $b->pesanan->kode }}">Periksa</x-button>
                                    </div>
                                    @if ($b->status === StatusPembayaran::Ditolak && $b->catatan_admin)
                                        <p class="mt-1 max-w-56 text-xs text-muted-foreground">Catatan: {{ $b->catatan_admin }}</p>
                                    @endif
                                </x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <div class="mt-4">{{ $pembayaran->links() }}</div>
            @endif
        </div>

        <x-modal name="terima-pembayaran" title="Terima pembayaran ini?">
            <p>Pembayaran <strong class="font-mono tabular-nums" x-text="bayar.jumlah"></strong> dari <strong x-text="bayar.nama"></strong> untuk pesanan <strong class="font-mono" x-text="bayar.kode"></strong> akan diterima dan pesanan langsung diproses.</p>
            <p class="mt-2 text-muted-foreground">Pastikan kamu sudah memeriksa buktinya.</p>

            <form method="POST" x-bind:action="bayar.terima" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @foreach ($filterForm as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'terima-pembayaran')">Batal</x-button>
                <x-button type="submit" variant="brand">Ya, terima</x-button>
            </form>
        </x-modal>

        <x-modal name="tolak-pembayaran" title="Tolak pembayaran ini?">
            <p>Pembayaran untuk pesanan <strong class="font-mono" x-text="bayar.kode"></strong> akan ditolak. Pesanan kembali menunggu pembayaran dan pelanggan bisa mengunggah ulang bukti.</p>

            <form method="POST" x-bind:action="bayar.tolak" class="mt-4 grid gap-4" novalidate>
                @csrf
                <x-ringkasan-galat :kolom="['catatan']" />
                @foreach ($filterForm as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach

                <x-field label="Catatan penolakan" name="catatan" hint="Catatan ini terlihat oleh pelanggan di atas form unggah ulang." required>
                    <x-textarea name="catatan" rows="3" required placeholder="Contoh: Foto buram, nominal tidak terbaca."></x-textarea>
                </x-field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'tolak-pembayaran')">Batal</x-button>
                    <x-button type="submit" variant="destructive">Tolak pembayaran</x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
