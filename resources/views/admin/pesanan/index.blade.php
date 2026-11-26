@php
    use App\Enums\StatusPesanan;
    use Illuminate\Support\Js;

    // Filter yang dibawa tab, pencarian, dan setiap form aksi, supaya setelah aksi admin kembali ke daftar yang sama.
    $filter = fn (array $ganti = []) => array_filter(array_merge([
        'status' => $status === 'menunggu_verifikasi' ? null : $status,
        'q' => $cari,
        'dari' => $dari,
        'sampai' => $sampai,
    ], $ganti), fn ($v) => $v !== null && $v !== '');

    $filterForm = ['status' => $status, 'q' => $cari, 'dari' => $dari, 'sampai' => $sampai, 'page' => $pesanan->currentPage()];

    // Ekspresi Alpine untuk tombol baris. Dibuat di PHP karena directive Blade (@js) tidak diproses di atribut komponen.
    $infoPesanan = fn ($p) => [
        'kode' => $p->kode,
        'nama' => $p->user->name,
        'total' => rupiah($p->total),
        'terima' => route('admin.pesanan.terima', $p),
        'tolak' => route('admin.pesanan.tolak', $p),
        'selesai' => route('admin.pesanan.selesai', $p),
    ];
    $pilih = fn ($p, $modal) => 'pesanan = '.Js::from($infoPesanan($p))."; \$dispatch('modal-buka', '{$modal}')";

    $awal = $pesananGagal ? $infoPesanan($pesananGagal->setRelation('user', $pesananGagal->user()->first(['id', 'name']))) : ['kode' => '', 'nama' => '', 'total' => '', 'terima' => '', 'tolak' => '', 'selesai' => ''];

    $kosong = [
        'menunggu_verifikasi' => ['Tidak ada pesanan yang menunggu verifikasi', 'Pesanan baru dari pelanggan akan muncul di sini. Badge di sidebar ikut bertambah.'],
        'menunggu_pembayaran' => ['Tidak ada pesanan yang menunggu pembayaran', 'Pesanan yang sudah kamu terima dan belum dibayar tampil di sini.'],
        'menunggu_konfirmasi_pembayaran' => ['Tidak ada pesanan yang menunggu konfirmasi pembayaran', 'Pesanan dengan bukti pembayaran yang belum diperiksa tampil di sini.'],
        'diproses' => ['Tidak ada pesanan yang sedang diproses', 'Pesanan yang pembayarannya sudah diterima tampil di sini sampai ditandai selesai.'],
        'selesai' => ['Belum ada pesanan selesai', 'Pesanan yang sudah kamu tandai selesai tercatat di sini.'],
        'ditolak' => ['Belum ada pesanan ditolak atau dibatalkan', 'Pesanan yang ditolak admin atau dibatalkan pelanggan tercatat di sini.'],
        'semua' => ['Belum ada pesanan', 'Belum ada pelanggan yang memesan.'],
    ];

    $adaFilter = $cari !== '' || $dari || $sampai;
@endphp

<x-layouts.admin title="Pesanan">
    <div x-data="{ pesanan: {{ Js::from($awal) }} }"
         @if ($pesananGagal) x-init="$nextTick(() => $dispatch('modal-buka', 'tolak-pesanan'))" @endif>

        <h1 class="font-display text-3xl tracking-normal">Verifikasi pesanan</h1>
        <p class="mt-1 text-sm text-muted-foreground">Terima atau tolak pesanan baru, lalu tandai selesai setelah pesanan diserahkan. Pelanggan melihat perubahan statusnya otomatis.</p>

        {{-- Tab status dengan jumlah --}}
        <nav aria-label="Filter status pesanan" class="mt-6 flex flex-wrap gap-x-1 border-b border-line">
            @foreach ($tabs as $nilai => $label)
                <a href="{{ route('admin.pesanan.index', $filter(['status' => $nilai === 'menunggu_verifikasi' ? null : $nilai])) }}"
                   @if ($status === $nilai) aria-current="page" @endif
                   class="-mb-px flex min-h-11 items-center gap-1.5 border-b-2 px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $status === $nilai ? 'border-foreground font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                    <span class="rounded-md bg-muted px-1.5 font-mono text-xs text-foreground tabular-nums">{{ $hitung[$nilai] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Cari kode atau nama pelanggan, dan filter tanggal pesanan dibuat. Tab aktif dibawa lewat input tersembunyi. --}}
        <form method="GET" action="{{ route('admin.pesanan.index') }}" role="search" class="mt-4 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto_auto_auto] sm:items-end">
            @if ($status !== 'menunggu_verifikasi')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            <div class="relative">
                <label for="cari" class="sr-only">Cari kode atau nama pelanggan</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari kode atau nama pelanggan" class="pl-8" />
            </div>

            <div class="grid gap-1">
                <label for="dari" class="text-xs text-muted-foreground">Dari tanggal</label>
                <x-input id="dari" name="dari" type="date" value="{{ $dari }}" class="sm:w-40" />
            </div>
            <div class="grid gap-1">
                <label for="sampai" class="text-xs text-muted-foreground">Sampai tanggal</label>
                <x-input id="sampai" name="sampai" type="date" value="{{ $sampai }}" class="sm:w-40" />
            </div>

            <div class="flex gap-2">
                <x-button type="submit" variant="outline">Terapkan</x-button>
                @if ($adaFilter)
                    <x-button href="{{ route('admin.pesanan.index', array_filter(['status' => $status === 'menunggu_verifikasi' ? null : $status])) }}" variant="ghost">Hapus</x-button>
                @endif
            </div>
        </form>

        <div class="mt-4">
            @if ($pesanan->isEmpty())
                @if ($adaFilter)
                    <x-empty-state title="Tidak ada pesanan yang cocok" description="Tidak ada pesanan pada tab ini yang sesuai dengan pencarian atau rentang tanggalmu." icon="search-x" />
                @else
                    <x-empty-state :title="$kosong[$status][0]" :description="$kosong[$status][1]" icon="receipt-text" />
                @endif
            @else
                <x-table caption="Daftar pesanan">
                    <thead>
                        <tr>
                            <x-table.th>Pesanan</x-table.th>
                            {{-- Di layar sempit pelanggan, tanggal, total, dan status dipindah ke bawah kode supaya kolom Aksi tetap terlihat. --}}
                            <x-table.th class="max-md:hidden">Pelanggan</x-table.th>
                            <x-table.th class="max-md:hidden">Dibuat</x-table.th>
                            <x-table.th numeric class="max-md:hidden">Total</x-table.th>
                            <x-table.th class="max-md:hidden">Status</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan as $p)
                            <tr>
                                <x-table.td>
                                    <a href="{{ route('admin.pesanan.show', $p) }}" class="font-mono text-sm font-medium underline-offset-2 hover:underline">{{ $p->kode }}</a>
                                    <div class="mt-1 grid gap-1 text-xs text-muted-foreground md:hidden">
                                        <span class="text-sm text-foreground">{{ $p->user->name }}</span>
                                        <span>{{ $p->created_at->translatedFormat('d M Y, H.i') }} WIB &middot; {{ (int) $p->jumlah_item }} item</span>
                                        <span class="font-mono text-sm font-medium text-foreground tabular-nums">{{ rupiah($p->total) }}</span>
                                        <span><x-badge :tone="$p->status->tone()">{{ $p->status->label() }}</x-badge></span>
                                    </div>
                                </x-table.td>
                                <x-table.td class="max-md:hidden">
                                    {{ $p->user->name }}
                                    <span class="block text-xs text-muted-foreground">{{ (int) $p->jumlah_item }} item &middot; {{ $p->tipe_layanan->label() }}</span>
                                </x-table.td>
                                <x-table.td class="whitespace-nowrap max-md:hidden">
                                    <time datetime="{{ $p->created_at->toIso8601String() }}" title="{{ $p->created_at->translatedFormat('l, d F Y, H.i') }} WIB">{{ $p->created_at->translatedFormat('d M Y, H.i') }}</time>
                                </x-table.td>
                                <x-table.td numeric class="whitespace-nowrap max-md:hidden">{{ rupiah($p->total) }}</x-table.td>
                                <x-table.td class="max-md:hidden"><x-badge :tone="$p->status->tone()">{{ $p->status->label() }}</x-badge></x-table.td>
                                <x-table.td>
                                    <div class="flex flex-col gap-1.5 md:flex-row md:flex-wrap">
                                        @if ($p->status === StatusPesanan::MenungguVerifikasi)
                                            <x-button size="sm" variant="brand" :x-on:click="$pilih($p, 'terima-pesanan')" aria-label="Terima pesanan {{ $p->kode }}">Terima</x-button>
                                            <x-button size="sm" variant="outline" :x-on:click="$pilih($p, 'tolak-pesanan')" aria-label="Tolak pesanan {{ $p->kode }}">Tolak</x-button>
                                        @elseif ($p->status === StatusPesanan::Diproses)
                                            <x-button size="sm" variant="brand" :x-on:click="$pilih($p, 'selesai-pesanan')" aria-label="Tandai pesanan {{ $p->kode }} selesai">Tandai selesai</x-button>
                                        @endif
                                        <x-button size="sm" variant="ghost" href="{{ route('admin.pesanan.show', $p) }}" aria-label="Lihat detail pesanan {{ $p->kode }}">Detail</x-button>
                                    </div>
                                    @if ($p->diverifikasi_pada && $p->status === StatusPesanan::Ditolak)
                                        <p class="mt-1 max-w-56 text-xs text-muted-foreground">Alasan: {{ $p->alasan_penolakan }}</p>
                                    @endif
                                </x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <div class="mt-4">{{ $pesanan->links() }}</div>
            @endif
        </div>

        {{-- Satu modal Terima, Tolak, dan Tandai selesai dipakai bersama; pesanan yang dipilih disimpan di state Alpine (pesanan). --}}
        <x-modal name="terima-pesanan" title="Terima pesanan ini?">
            <p>Pesanan <strong class="font-mono" x-text="pesanan.kode"></strong> dari <strong x-text="pesanan.nama"></strong> (<span class="font-mono tabular-nums" x-text="pesanan.total"></span>) akan diterima. Pelanggan lalu diminta membayar.</p>

            <form method="POST" x-bind:action="pesanan.terima" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @foreach ($filterForm as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'terima-pesanan')">Batal</x-button>
                <x-button type="submit" variant="brand">Ya, terima</x-button>
            </form>
        </x-modal>

        <x-modal name="tolak-pesanan" title="Tolak pesanan ini?">
            <p>Pesanan <strong class="font-mono" x-text="pesanan.kode"></strong> dari <strong x-text="pesanan.nama"></strong> akan ditolak dan tidak bisa diproses lagi.</p>

            <form method="POST" x-bind:action="pesanan.tolak" class="mt-4 grid gap-4" novalidate>
                @csrf
                <x-ringkasan-galat :kolom="['alasan']" />
                @foreach ($filterForm as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach

                <x-field label="Alasan penolakan" name="alasan" hint="Alasan ini terlihat oleh pelanggan di halaman pesanannya." required>
                    <x-textarea name="alasan" rows="3" required placeholder="Contoh: Rice Bowl Ayam Saus Lada Hitam sedang habis."></x-textarea>
                </x-field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'tolak-pesanan')">Batal</x-button>
                    <x-button type="submit" variant="destructive">Tolak pesanan</x-button>
                </div>
            </form>
        </x-modal>

        <x-modal name="selesai-pesanan" title="Tandai pesanan selesai?">
            <p>Pesanan <strong class="font-mono" x-text="pesanan.kode"></strong> dari <strong x-text="pesanan.nama"></strong> akan ditandai selesai, artinya sudah diserahkan ke pelanggan. Ini tidak bisa dibatalkan.</p>

            <form method="POST" x-bind:action="pesanan.selesai" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                @foreach ($filterForm as $nama => $nilai)
                    <input type="hidden" name="{{ $nama }}" value="{{ $nilai }}">
                @endforeach
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'selesai-pesanan')">Batal</x-button>
                <x-button type="submit" variant="brand">Ya, tandai selesai</x-button>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
