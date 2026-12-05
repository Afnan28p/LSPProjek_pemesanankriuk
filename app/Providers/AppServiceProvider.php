<?php

namespace App\Providers;

use App\Enums\StatusAkun;
use App\Console\Commands\MigrasiOtomatis;
use App\Models\Kategori;
use App\Models\Menu;
use App\Models\Pengumuman;
use App\Models\User;
use App\Observers\CerminFirebaseObserver;
use App\Queries\DashboardQuery;
use App\Support\AlertGalat;
use App\Support\IsiAwalProduksi;
use App\Support\Keranjang;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\Console\Migrations\MigrateCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Satu keranjang per permintaan: header, halaman, dan endpoint memakai objek yang sama, jadi isi keranjang
        // hanya dibaca dari database sekali.
        $this->app->scoped(Keranjang::class, fn ($app) => new Keranjang($app->make('session.store')));
        // Satu objek per permintaan: hasil hitungan banner disimpan sementara (memo) dan dibuang saat ada error baru.
        $this->app->scoped(AlertGalat::class);

        // migrate tanpa pertanyaan konfirmasi di produksi bila PRODUKSI_OTOMATIS=true (lihat config/produksi.php).
        $this->app->extend(MigrateCommand::class, fn ($perintah, $app) => new MigrasiOtomatis($app['migrator'], $app[Dispatcher::class]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Cermin Firestore: setiap simpan atau hapus kategori, menu, dan pengumuman disalin bila FIREBASE_CERMIN=true.
        foreach ([Kategori::class, Menu::class, Pengumuman::class] as $model) {
            $model::observe(CerminFirebaseObserver::class);
        }

        // Setelah migrate sukses di hosting tanpa terminal: isi katalog dan admin awal (lihat config/produksi.php).
        if (config('produksi.otomatis') === true) {
            Event::listen(function (CommandFinished $e) {
                if ($e->command === 'migrate' && $e->exitCode === 0) {
                    app(IsiAwalProduksi::class)->jalankan();
                }
            });
        }

        // Carbon memakai locale Indonesia agar nama hari/bulan tampil dalam Bahasa Indonesia.
        Carbon::setLocale('id');

        // Di luar produksi, mengakses relasi yang belum di-eager-load melempar error (bukan diam-diam
        // menjalankan query tambahan). Ini menangkap masalah N+1 sejak pengembangan. Produksi tidak
        // dibuat error: query berlebih lebih baik daripada halaman rusak.
        Model::preventLazyLoading(! app()->isProduction());

        // Tampilan pagination sendiri (Indonesia, kontras AA) menggantikan bawaan Laravel.
        Paginator::defaultView('pagination.kriuk');

        // Jumlah akun, pesanan, dan pembayaran yang menunggu tindakan admin, untuk badge di sidebar. Dijalankan setiap layout admin dirender,
        // jadi badge muncul di semua halaman admin tanpa tiap controller harus mengirimnya.
        View::composer('components.layouts.admin', function ($view) {
            $view->with('menunggu', (new DashboardQuery)->menunggu());
            $view->with('jumlahGalat', app(AlertGalat::class)->jumlahDalamJendela());
        });

        // Data navigasi untuk layout pelanggan dan beranda (mega-menu, ubin kategori, bar pengumuman, hero, promo).
        // Disimpan di atribut request: layout dan beranda memakai hasil yang sama dalam satu permintaan, jadi tetap tiga
        // query (kategori, satu foto menu per kategori lewat eager load dengan limit per induk, lima pengumuman terbaru).
        View::composer(['components.layouts.app', 'beranda'], function ($view) {
            $atribut = request()->attributes;

            if (! $atribut->has('nav')) {
                $atribut->set('nav', [
                    'navKategori' => Kategori::query()
                        ->with(['menu' => fn ($q) => $q->tersedia()->whereNotNull('gambar')->orderByDesc('populer')->orderBy('id')->limit(1)])
                        ->orderBy('urutan')->orderBy('nama')->get(),
                    'pengumumanTerbaru' => Pengumuman::query()->terbit()->latest('diterbitkan_pada')->limit(5)->get(),
                ]);
            }

            $nav = $atribut->get('nav');
            $view->with($nav + ['pengumumanBaru' => $nav['pengumumanTerbaru']->first()]);
        });

        // Gate "admin": dipakai lewat Gate::allows('admin'), $user->can('admin'), atau @can('admin') di Blade.
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Aturan kata sandi untuk seluruh aplikasi (dipakai lewat Password::defaults()): minimal 8 karakter.
        Password::defaults(fn () => Password::min(8));

        // @rupiah($harga) di Blade: memanggil helper rupiah() dan meng-escape hasilnya.
        Blade::directive('rupiah', fn (string $ekspresi) => "<?php echo e(rupiah((int) ({$ekspresi}))); ?>");
    }
}
