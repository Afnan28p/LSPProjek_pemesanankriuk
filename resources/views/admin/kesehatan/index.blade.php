<x-layouts.admin title="Kesehatan sistem">
    <div x-data="pantauKesehatan(@js(['url' => route('admin.kesehatan')]))" x-on:visibilitychange.document="kembaliTerlihat()">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Kesehatan sistem</h1>
                <p class="mt-1 max-w-2xl text-sm text-muted-foreground">
                    Pantau database, disk, memori, lingkungan, dan kecepatan aplikasi. Halaman ini diperiksa ulang otomatis tiap 30 detik.
                    Untuk pengecekan sederhana dari luar (misalnya monitor uptime), Laravel menyediakan rute <a href="{{ url('/up') }}" class="font-mono link-underline text-foreground">/up</a>:
                    membalas 200 bila aplikasi hidup, tanpa memeriksa database.
                </p>
            </div>
            <x-button type="button" variant="outline" x-on:click="periksa()" x-bind:disabled="sibuk" x-bind:aria-busy="sibuk">
                <x-icon name="refresh-cw" />
                <span x-show="! sibuk">Periksa ulang</span>
                <span x-show="sibuk" x-cloak>Memeriksa...</span>
            </x-button>
        </div>

        <div class="mt-6" x-ref="isi" aria-live="polite">
            @include('admin.kesehatan._isi')
        </div>

        <p class="mt-4 text-sm text-destructive-text" x-show="gagal" x-cloak role="alert">Pemeriksaan ulang gagal. Menampilkan hasil terakhir yang berhasil.</p>
    </div>
</x-layouts.admin>
