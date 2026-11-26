@php
    use Illuminate\Support\Js;

    // Tab: [nilai status, label]. Tab aktif ditandai aria-current dan membawa kata kunci pencarian saat pindah.
    $tab = ['menunggu' => 'Menunggu', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];

    // Ekspresi Alpine untuk tombol baris: menyimpan akun yang dipilih lalu membuka modal. Dibuat di PHP karena
    // directive Blade (@js) tidak diproses di dalam atribut tag komponen <x-button>.
    $pilih = fn ($u, $modal) => 'akun = '.Js::from([
        'nama' => $u->name,
        'email' => $u->email,
        'terima' => route('admin.akun.terima', $u),
        'tolak' => route('admin.akun.tolak', $u),
    ])."; \$dispatch('modal-buka', '{$modal}')";

    $awal = $akunGagal ? [
        'nama' => $akunGagal->name,
        'email' => $akunGagal->email,
        'terima' => route('admin.akun.terima', $akunGagal),
        'tolak' => route('admin.akun.tolak', $akunGagal),
    ] : ['nama' => '', 'email' => '', 'terima' => '', 'tolak' => ''];

    $kosong = [
        'menunggu' => ['Tidak ada akun yang menunggu verifikasi', 'Pendaftar baru akan muncul di sini. Badge di sidebar ikut bertambah.'],
        'diterima' => ['Belum ada akun yang diterima', 'Akun yang kamu terima akan tercatat di sini.'],
        'ditolak' => ['Belum ada akun yang ditolak', 'Akun yang kamu tolak akan tercatat di sini beserta alasannya.'],
        'semua' => ['Belum ada pendaftar', 'Belum ada pelanggan yang mendaftar.'],
    ];
@endphp

<x-layouts.admin title="Akun">
    <div x-data="{ akun: {{ Js::from($awal) }} }"
         @if ($akunGagal) x-init="$nextTick(() => $dispatch('modal-buka', 'tolak-akun'))" @endif>

        <h1 class="font-display text-3xl tracking-normal">Verifikasi akun</h1>
        <p class="mt-1 text-sm text-muted-foreground">Terima atau tolak pendaftaran pelanggan. Pelanggan baru belum bisa masuk sebelum akunnya diterima.</p>

        {{-- Tab status dengan jumlah --}}
        <nav aria-label="Filter status akun" class="mt-6 flex flex-wrap gap-1 border-b border-line">
            @foreach ($tab as $nilai => $label)
                <a href="{{ route('admin.akun.index', array_filter(['status' => $nilai === 'menunggu' ? null : $nilai, 'q' => $cari])) }}"
                   @if ($status === $nilai) aria-current="page" @endif
                   class="-mb-px flex min-h-11 items-center gap-1.5 border-b-2 px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring {{ $status === $nilai ? 'border-foreground font-medium text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground' }}">
                    {{ $label }}
                    <span class="rounded-md bg-muted px-1.5 font-mono text-xs text-foreground tabular-nums">{{ $hitung[$nilai] }}</span>
                </a>
            @endforeach
        </nav>

        {{-- Pencarian nama atau email; tab aktif dibawa lewat input tersembunyi. --}}
        <form method="GET" action="{{ route('admin.akun.index') }}" role="search" class="mt-4 flex max-w-md gap-2">
            @if ($status !== 'menunggu')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="relative flex-1">
                <label for="cari" class="sr-only">Cari nama atau email</label>
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-2.5 -translate-y-1/2 text-muted-foreground" />
                <x-input id="cari" name="q" value="{{ $cari }}" placeholder="Cari nama atau email" class="pl-8" />
            </div>
            <x-button type="submit" variant="outline">Cari</x-button>
            @if ($cari !== '')
                <x-button href="{{ route('admin.akun.index', array_filter(['status' => $status === 'menunggu' ? null : $status])) }}" variant="ghost">Hapus</x-button>
            @endif
        </form>

        <div class="mt-4">
            @if ($akun->isEmpty())
                @if ($cari !== '')
                    <x-empty-state title="Tidak ada akun yang cocok" description="Tidak ada akun pada tab ini yang namanya atau emailnya mengandung &quot;{{ $cari }}&quot;." icon="search-x" />
                @else
                    <x-empty-state :title="$kosong[$status][0]" :description="$kosong[$status][1]" icon="users" />
                @endif
            @else
                <x-table caption="Daftar akun pelanggan">
                    <thead>
                        <tr>
                            <x-table.th>Nama</x-table.th>
                            {{-- Di layar sempit email, nomor HP, tanggal, dan status dipindah ke bawah nama supaya kolom Aksi tetap terlihat. --}}
                            <x-table.th class="max-md:hidden">Email</x-table.th>
                            <x-table.th class="max-md:hidden">Nomor HP</x-table.th>
                            <x-table.th class="max-md:hidden">Tanggal daftar</x-table.th>
                            <x-table.th class="max-md:hidden">Status</x-table.th>
                            <x-table.th>Aksi</x-table.th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($akun as $u)
                            <tr>
                                <x-table.td class="font-medium">
                                    {{ $u->name }}
                                    <div class="mt-1 grid gap-1 text-xs font-normal text-muted-foreground md:hidden">
                                        <span class="break-all">{{ $u->email }}</span>
                                        <span class="font-mono tabular-nums">{{ $u->no_hp }}</span>
                                        <span>{{ $u->created_at->diffForHumans() }}</span>
                                        <span><x-badge :tone="$u->status_akun->tone()">{{ $u->status_akun->label() }}</x-badge></span>
                                    </div>
                                </x-table.td>
                                <x-table.td class="max-md:hidden">{{ $u->email }}</x-table.td>
                                <x-table.td class="font-mono tabular-nums max-md:hidden">{{ $u->no_hp }}</x-table.td>
                                <x-table.td class="whitespace-nowrap max-md:hidden">
                                    <time datetime="{{ $u->created_at->toIso8601String() }}" title="{{ $u->created_at->translatedFormat('l, d F Y, H.i') }} WIB">{{ $u->created_at->diffForHumans() }}</time>
                                </x-table.td>
                                <x-table.td class="max-md:hidden"><x-badge :tone="$u->status_akun->tone()">{{ $u->status_akun->label() }}</x-badge></x-table.td>
                                <x-table.td>
                                    @if ($u->status_akun === \App\Enums\StatusAkun::Menunggu)
                                        <div class="flex flex-col gap-1.5 md:flex-row">
                                            <x-button size="sm" variant="brand" :x-on:click="$pilih($u, 'terima-akun')" aria-label="Terima akun {{ $u->name }}">Terima</x-button>
                                            <x-button size="sm" variant="outline" :x-on:click="$pilih($u, 'tolak-akun')" aria-label="Tolak akun {{ $u->name }}">Tolak</x-button>
                                        </div>
                                    @else
                                        <p class="text-xs text-muted-foreground">
                                            Oleh {{ $u->verifikator?->name ?? 'admin yang sudah dihapus' }}<br>
                                            <time title="{{ $u->diverifikasi_pada?->translatedFormat('l, d F Y, H.i') }} WIB">{{ $u->diverifikasi_pada?->translatedFormat('d M Y, H.i') }}</time>
                                        </p>
                                        @if ($u->catatan_verifikasi)
                                            <p class="mt-1 max-w-56 text-xs">Alasan: {{ $u->catatan_verifikasi }}</p>
                                        @endif
                                    @endif
                                </x-table.td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

                <div class="mt-4">{{ $akun->links() }}</div>
            @endif
        </div>

        {{-- Satu modal Terima dan satu modal Tolak dipakai bersama; akun yang dipilih disimpan di state Alpine (akun). --}}
        <x-modal name="terima-akun" title="Terima akun ini?">
            <p>Akun <strong x-text="akun.nama"></strong> (<span x-text="akun.email"></span>) akan diterima. Pelanggan langsung bisa masuk dan memesan.</p>

            <form method="POST" x-bind:action="akun.terima" class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                @csrf
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="hidden" name="q" value="{{ $cari }}">
                <input type="hidden" name="page" value="{{ $akun->currentPage() }}">
                <x-button variant="outline" autofocus x-on:click="$dispatch('modal-tutup', 'terima-akun')">Batal</x-button>
                <x-button type="submit" variant="brand">Ya, terima</x-button>
            </form>
        </x-modal>

        <x-modal name="tolak-akun" title="Tolak akun ini?">
            <p>Pendaftaran <strong x-text="akun.nama"></strong> (<span x-text="akun.email"></span>) akan ditolak dan akunnya tidak bisa dipakai masuk.</p>

            <form method="POST" x-bind:action="akun.tolak" class="mt-4 grid gap-4" novalidate>
                @csrf
                <x-ringkasan-galat :kolom="['alasan']" />
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="hidden" name="q" value="{{ $cari }}">
                <input type="hidden" name="page" value="{{ $akun->currentPage() }}">

                <x-field label="Alasan penolakan" name="alasan" hint="Alasan ini terlihat oleh pendaftar di halaman cek status." required>
                    <x-textarea name="alasan" rows="3" required placeholder="Contoh: Nomor HP tidak dapat dihubungi saat verifikasi."></x-textarea>
                </x-field>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button variant="outline" x-on:click="$dispatch('modal-tutup', 'tolak-akun')">Batal</x-button>
                    <x-button type="submit" variant="destructive">Tolak akun</x-button>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.admin>
