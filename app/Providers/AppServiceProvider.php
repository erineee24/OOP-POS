<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        date_default_timezone_set(config('pos.timezone'));

        // Gates for things that are not tied to one model (Policies cover the rest).
        Gate::define('view-reports', fn (User $u) => $u->isAdmin());
        Gate::define('view-audit', fn (User $u) => $u->isAdmin());
        // Receiving stock is a floor task: both admins and cashiers may add items (every change is logged).
        // Price/catalog edits, voids, reports, audit and users stay admin-only.
        Gate::define('restock', fn (User $u) => $u->is_active);
        Gate::define('manage-profile', fn (User $u) => true);

        // @peso($amount) in Blade views
        Blade::directive('peso', fn ($expression) => "<?php echo e(\\App\\Support\\Money::format($expression)); ?>");

        // Low-stock badge in the header
        View::composer('layouts.app', function ($view) {
            $view->with('lowStockCount', Auth::check() ? Product::lowStockCount() : 0);
        });
    }
}
