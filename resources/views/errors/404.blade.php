<x-layouts.galat kode="404" judul="Halaman tidak ditemukan" pesan="Alamat yang kamu buka tidak ada atau sudah dipindahkan. Periksa lagi alamatnya, atau mulai dari beranda.">
    @include('errors._tombol')
    <a href="{{ url('/menu') }}" class="inline-flex h-10 items-center justify-center rounded-lg border border-border bg-background px-3 text-sm font-medium outline-none hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring">Lihat menu</a>
</x-layouts.galat>
