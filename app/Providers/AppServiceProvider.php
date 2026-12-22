<?php

namespace App\Providers;

use App\Listeners\MergeGuestCart;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductColor;
use App\Support\CartManager;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Stripe\StripeClient;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(CartManager::class);

        $this->app->bind(StripeClient::class, fn() => new StripeClient(config('services.stripe.secret')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // enforceMorphMap = only these names are allowed, and each maps to its model class.
        Relation::enforceMorphMap([
            'category'      => Category::class,
            'product'       => Product::class,
            'product_color' => ProductColor::class,
        ]);

        Event::listen(Login::class, MergeGuestCart::class); // moves the guest cart into the user's cart after every login
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn(): ?Password => app()->isProduction()
                ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
                : null,
        );
    }
}
