@php
    use App\Enums\StatusPembayaran;

    $bayarSebelumnya = $pesanan->pembayaranTerbaru;
    $ditolak = $bayarSebelumnya?->status === StatusPembayaran::Ditolak;
    $metodeAwal = old('metode', 'transfer_bank');
    $ikon = ['transfer_bank' => 'landmark', 'qris' => 'qr-code', 'e_wallet' => 'wallet'];
    $deskripsi = ['transfer_bank' => 'Transfer dari m-banking atau ATM.', 'qris' => 'Pindai kode dari aplikasi apa pun.', 'e_wallet' => 'DANA, OVO, atau GoPay.'];
@endphp

<x-layouts.app :title="'Bayar '.$pesanan->kode">
    <x-panel>
        <x-slot:title>Pembayaran</x-slot:title>
        <x-slot:description>Bayar sesuai total pesanan <span class="font-mono">{{ $pesanan->kode }}</span>, lalu unggah bukti pembayarannya. Admin akan memeriksa buktimu.</x-slot:description>

        {{-- Pembayaran sebelumnya ditolak: alasan admin ditampilkan paling atas supaya langsung terbaca. --}}
        @if ($ditolak)
            <div role="alert" class="mb-6 rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm">
                <p class="font-medium text-destructive-text">Pembayaran sebelumnya ditolak</p>
                <p class="mt-1 break-words whitespace-pre-line">{{ $bayarSebelumnya->catatan_admin ?: 'Admin tidak mencantumkan alasan.' }}</p>
                <p class="mt-2">Perbaiki sesuai catatan di atas, lalu unggah bukti yang baru.</p>
            </div>
        @endif

        <div class="rounded-xl border border-border bg-card p-4 text-card-foreground">
            <p class="text-sm text-muted-foreground">Total yang harus dibayar</p>
            <p class="mt-1 font-mono text-3xl font-semibold tabular-nums">{{ rupiah($pesanan->total) }}</p>
            <p class="mt-1 text-sm text-muted-foreground">Jumlah yang dibayar harus sama persis dengan total ini.</p>
        </div>

        {{-- enctype multipart wajib untuk unggah file. Tombol dinonaktifkan saat dikirim agar tidak terkirim dua kali;
             server juga menolak pembayaran kedua karena status pesanan sudah berubah. --}}
        <form method="POST" action="{{ route('pesanan.bayar.simpan', $pesanan) }}" enctype="multipart/form-data" novalidate class="mt-8 grid gap-8"
              x-data="{ metode: @js($metodeAwal), mengirim: false }"
              x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
              x-on:pageshow.window="mengirim = false">
            @csrf
            <x-ringkasan-galat :kolom="['metode', 'nama_pengirim', 'jumlah', 'bukti']" />

            {{-- 1. Metode --}}
            <fieldset class="grid gap-3" @error('metode') aria-describedby="metode-error" @enderror>
                <legend class="text-lg font-medium tracking-tight">Metode pembayaran</legend>

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($metode as $m)
                        <x-radio-card name="metode" :value="$m->value" :title="$m->label()" :description="$deskripsi[$m->value]" :icon="$ikon[$m->value]"
                                      x-model="metode" :checked="$m->value === $metodeAwal" />
                    @endforeach
                </div>

                @error('metode')
                    <p id="metode-error" class="text-sm text-destructive-text" role="alert">{{ $message }}</p>
                @enderror
            </fieldset>

            {{-- 2. Instruksi per metode. Tanpa JavaScript semuanya tampil sekaligus. Semua data di sini CONTOH untuk demo. --}}
            <section aria-labelledby="judul-instruksi" class="grid gap-4">
                <h2 id="judul-instruksi" class="text-lg font-medium tracking-tight">Tujuan pembayaran</h2>

                <div x-show="metode === 'transfer_bank'" class="rounded-xl border border-border p-4 text-sm">
                    <p class="font-medium">Transfer bank</p>
                    <dl class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-muted-foreground">Bank</dt>
                            <dd class="mt-0.5 font-medium">{{ $tujuan['bank']['nama'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-muted-foreground">Atas nama</dt>
                            <dd class="mt-0.5 font-medium">{{ $tujuan['bank']['atas_nama'] }}</dd>
                        </div>
                        <div class="sm:col-span-2" x-data="salinTeks(@js($tujuan['bank']['nomor']), @js('Nomor rekening'))">
                            <dt class="text-muted-foreground">Nomor rekening</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-3">
                                <span class="font-mono text-lg font-semibold tabular-nums">{{ $tujuan['bank']['nomor'] }}</span>
                                <x-button type="button" size="sm" variant="outline" x-on:click="salin()" aria-label="Salin nomor rekening {{ $tujuan['bank']['nomor'] }}">
                                    <x-icon name="copy" />
                                    <span x-text="berhasil ? 'Tersalin' : 'Salin'">Salin</span>
                                </x-button>
                            </dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-xs text-muted-foreground">Rekening ini contoh untuk demo, bukan rekening sungguhan.</p>
                </div>

                <div x-show="metode === 'qris'" class="rounded-xl border border-border p-4 text-sm">
                    <p class="font-medium">QRIS</p>
                    <div class="mt-3 flex flex-col items-center gap-3 sm:flex-row sm:items-start">
                        <img src="{{ asset($tujuan['qris']['gambar']) }}" alt="Contoh kode QRIS untuk demo, tidak bisa dipindai" width="200" height="222"
                             class="w-48 shrink-0 rounded-lg border border-line bg-white">
                        <div class="grid gap-1">
                            <p>Pindai kode ini dari aplikasi bank atau e-wallet, lalu masukkan jumlah sesuai total pesanan.</p>
                            <p class="text-muted-foreground">Merchant: {{ $tujuan['qris']['nama_merchant'] }}</p>
                            <p class="text-xs text-muted-foreground">Gambar ini contoh untuk demo dan tidak bisa dipindai.</p>
                        </div>
                    </div>
                </div>

                <div x-show="metode === 'e_wallet'" class="rounded-xl border border-border p-4 text-sm">
                    <p class="font-medium">E-wallet ({{ $tujuan['ewallet']['nama'] }})</p>
                    <dl class="mt-3 grid gap-3">
                        <div>
                            <dt class="text-muted-foreground">Atas nama</dt>
                            <dd class="mt-0.5 font-medium">{{ $tujuan['ewallet']['atas_nama'] }}</dd>
                        </div>
                        <div x-data="salinTeks(@js($tujuan['ewallet']['nomor']), @js('Nomor e-wallet'))">
                            <dt class="text-muted-foreground">Nomor e-wallet</dt>
                            <dd class="mt-0.5 flex flex-wrap items-center gap-3">
                                <span class="font-mono text-lg font-semibold tabular-nums">{{ $tujuan['ewallet']['nomor'] }}</span>
                                <x-button type="button" size="sm" variant="outline" x-on:click="salin()" aria-label="Salin nomor e-wallet {{ $tujuan['ewallet']['nomor'] }}">
                                    <x-icon name="copy" />
                                    <span x-text="berhasil ? 'Tersalin' : 'Salin'">Salin</span>
                                </x-button>
                            </dd>
                        </div>
                    </dl>
                    <p class="mt-3 text-xs text-muted-foreground">Nomor ini contoh untuk demo, bukan akun sungguhan.</p>
                </div>
            </section>

            {{-- 3. Data pembayaran --}}
            <section aria-labelledby="judul-data" class="grid gap-4">
                <h2 id="judul-data" class="text-lg font-medium tracking-tight">Data pembayaran</h2>

                <x-field label="Nama pengirim" name="nama_pengirim" hint="Nama pemilik rekening atau akun yang dipakai membayar." required>
                    <x-input name="nama_pengirim" value="{{ auth()->user()->name }}" autocomplete="off" required />
                </x-field>

                <x-field label="Jumlah dibayar (Rp)" name="jumlah" hint="Harus sama dengan total pesanan: {{ rupiah($pesanan->total) }}. Boleh ditulis 52000 atau 52.000." required>
                    <x-input name="jumlah" inputmode="numeric" value="{{ $pesanan->total }}" autocomplete="off" required class="font-mono tabular-nums" />
                </x-field>

                <x-field label="Bukti pembayaran" name="bukti" hint="Foto atau tangkapan layar bukti transfer. JPG, PNG, atau WebP, maksimal 2 MB." required>
                    <x-file-input name="bukti" />
                </x-field>
            </section>

            <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
                <x-button href="{{ route('pesanan.show', $pesanan) }}" variant="outline" size="lg">Kembali ke pesanan</x-button>
                <x-button type="submit" variant="brand" size="lg" x-bind:disabled="mengirim" x-bind:aria-busy="mengirim">
                    <span x-show="! mengirim">Kirim bukti pembayaran</span>
                    <x-memuat x-show="mengirim" x-cloak teks="Sebentar ya… bukti diunggah" />
                </x-button>
            </div>
        </form>
    </x-panel>
</x-layouts.app>
