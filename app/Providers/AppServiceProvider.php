<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Carbon memakai locale Indonesia agar nama hari/bulan tampil dalam Bahasa Indonesia.
        Carbon::setLocale('id');

        // Di luar produksi, mengakses relasi yang belum di-eager-load melempar error (bukan diam-diam
        // menjalankan query tambahan). Ini menangkap masalah N+1 sejak pengembangan. Produksi tidak
        // dibuat error: query berlebih lebih baik daripada halaman rusak.
        Model::preventLazyLoading(! app()->isProduction());

        // Gate "admin": dipakai lewat Gate::allows('admin'), $user->can('admin'), atau @can('admin') di Blade.
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // Aturan kata sandi untuk seluruh aplikasi (dipakai lewat Password::defaults()): minimal 8 karakter.
        Password::defaults(fn () => Password::min(8));

        // @rupiah($harga) di Blade: memanggil helper rupiah() dan meng-escape hasilnya.
        Blade::directive('rupiah', fn (string $ekspresi) => "<?php echo e(rupiah((int) ({$ekspresi}))); ?>");
    }
}
