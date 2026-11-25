@php
    $ubah = $pengumuman->exists;
    $judulHalaman = $ubah ? 'Ubah pengumuman' : 'Tambah pengumuman';
    $url = $ubah ? route('admin.pengumuman.update', $pengumuman) : route('admin.pengumuman.store');

    // Pilihan penerbitan: pengumuman yang sudah terbit tetap terbit secara bawaan; yang baru dan yang berupa draf mengikuti kondisinya.
    $aksiAwal = old('aksi', $ubah ? ($pengumuman->diterbitkan_pada ? 'terbit' : 'draf') : 'terbit');
    $videoFile = $pengumuman->video && \Illuminate\Support\Facades\Storage::disk('public')->exists($pengumuman->video) ? \Illuminate\Support\Facades\Storage::disk('public')->url($pengumuman->video) : null;
@endphp

<x-layouts.admin :title="$judulHalaman">
    <p class="text-sm"><a href="{{ route('admin.pengumuman.index') }}" class="link-underline text-muted-foreground hover:text-foreground">Semua pengumuman</a></p>
    <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ $judulHalaman }}</h1>

    <form method="POST" action="{{ $url }}" enctype="multipart/form-data" novalidate class="mt-6 grid max-w-3xl gap-6"
          x-data="{ mengirim: false }"
          x-on:submit="if (mengirim) { $event.preventDefault() } else { mengirim = true }"
          x-on:pageshow.window="mengirim = false">
        @csrf
        <x-ringkasan-galat />
        @if ($ubah)
            @method('PUT')
        @endif

        <x-field label="Judul" name="judul" required>
            <x-input name="judul" value="{{ $pengumuman->judul }}" maxlength="150" required />
        </x-field>

        <x-field label="Ringkasan" name="ringkasan" hint="Satu atau dua kalimat. Tampil di daftar pengumuman dan beranda (maksimal 255 karakter)." required>
            <x-textarea name="ringkasan" rows="2" maxlength="255" required>{{ $pengumuman->ringkasan }}</x-textarea>
        </x-field>

        {{-- Isi diperlakukan sebagai teks biasa (bukan HTML atau markdown): paling aman dari XSS. Baris kosong memisahkan paragraf. --}}
        <x-field label="Isi pengumuman" name="isi" hint="Teks biasa. Pisahkan paragraf dengan satu baris kosong. Kode HTML tidak diproses: tampil apa adanya, sehingga aman dari penyisipan script." required>
            <x-textarea name="isi" rows="10" maxlength="5000" required>{{ $pengumuman->isi }}</x-textarea>
        </x-field>

        {{-- Gambar --}}
        <div class="grid gap-3">
            @if ($pengumuman->gambar_url)
                <div class="flex items-center gap-3 rounded-xl border border-border p-3">
                    <img src="{{ $pengumuman->gambar_url }}" alt="Gambar saat ini" class="h-20 w-28 shrink-0 rounded-lg border border-line object-cover">
                    <div class="min-w-0 text-sm">
                        <p class="font-medium">Gambar saat ini</p>
                        <x-checkbox name="hapus_gambar" class="mt-1">Hapus gambar ini</x-checkbox>
                    </div>
                </div>
            @endif

            <x-field :label="$pengumuman->gambar_url ? 'Ganti gambar (opsional)' : 'Gambar (opsional)'" name="gambar" hint="Tampil sebagai thumbnail dan gambar utama. JPG, PNG, atau WebP, maksimal 2 MB.">
                <x-file-input name="gambar" petunjuk="Pilih gambar pengumuman" alt="Pratinjau gambar pengumuman" />
            </x-field>
        </div>

        {{-- Video: unggah MP4 ATAU tautan YouTube --}}
        <fieldset class="grid gap-3 rounded-xl border border-border p-4">
            <legend class="px-1 text-sm font-medium">Video (opsional)</legend>
            <p class="text-sm text-muted-foreground">Pilih salah satu: unggah file MP4 atau tempel tautan YouTube.</p>

            @if ($videoFile)
                <div class="grid gap-2 rounded-xl border border-border p-3">
                    <p class="text-sm font-medium">Video saat ini</p>
                    <video src="{{ $videoFile }}" controls preload="metadata" class="aspect-video max-h-48 rounded-lg border border-line bg-black"></video>
                    <x-checkbox name="hapus_video">Hapus video ini</x-checkbox>
                </div>
            @endif

            <x-field :label="$videoFile ? 'Ganti dengan file video (opsional)' : 'File video (opsional)'" name="video" hint="Format MP4, maksimal 20 MB.">
                <x-file-input name="video" accept="video/mp4" :jenis="['video/mp4']" :maks-mb="20" :video="true"
                              petunjuk="Pilih file video" keterangan="MP4" pesan-jenis="File harus berupa video MP4." />
            </x-field>

            <x-field label="atau tautan YouTube" name="video_url" hint="Contoh: https://www.youtube.com/watch?v=jNQXAC9IVRw atau https://youtu.be/jNQXAC9IVRw. Hanya youtube.com dan youtu.be.">
                <x-input name="video_url" type="url" inputmode="url" value="{{ $pengumuman->video_url }}" placeholder="https://www.youtube.com/watch?v=..." />
            </x-field>
        </fieldset>

        {{-- Penerbitan --}}
        <fieldset class="grid gap-3" @error('aksi') aria-describedby="aksi-error" @enderror>
            <legend class="text-sm font-medium">Penerbitan</legend>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-radio-card name="aksi" value="terbit" :checked="$aksiAwal === 'terbit'" icon="megaphone"
                              :title="$ubah && $pengumuman->diterbitkan_pada ? 'Tetap terbit' : 'Terbitkan sekarang'"
                              description="Langsung tampil di halaman pengumuman dan beranda." />
                <x-radio-card name="aksi" value="draf" :checked="$aksiAwal === 'draf'" icon="file-pen-line"
                              title="Simpan sebagai draf" description="Belum tampil untuk pengunjung. Bisa diterbitkan nanti." />
            </div>
            @error('aksi')
                <p id="aksi-error" class="text-sm text-destructive-text" role="alert">{{ $message }}</p>
            @enderror
        </fieldset>

        <div class="grid gap-2 sm:flex sm:items-center sm:justify-between">
            <x-button href="{{ route('admin.pengumuman.index') }}" variant="outline">Batal</x-button>
            <x-button type="submit" variant="brand" x-bind:disabled="mengirim" x-bind:aria-busy="mengirim">
                <span x-show="! mengirim">{{ $ubah ? 'Simpan perubahan' : 'Simpan pengumuman' }}</span>
                <span x-show="mengirim" x-cloak>Menyimpan...</span>
            </x-button>
        </div>
    </form>
</x-layouts.admin>
