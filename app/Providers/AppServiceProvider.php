<?php

namespace App\Providers;

use App\Actions\DemoPaymentGateway;
use App\Actions\PaymentGateway;
use App\Enums\EventStatus;
use App\Models\EventCategory;
use App\Models\Faq;
use App\Models\User;
use App\Models\WebsiteSetting;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, DemoPaymentGateway::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configurePublicViewData();

        Model::preventLazyLoading(! app()->isProduction());
    }

    protected function configureAuthorization(): void
    {
        Gate::define('admin', fn (User $user): bool => $user->is_admin);
    }

    protected function configurePublicViewData(): void
    {
        ViewFacade::composer('layouts.public', function (View $view): void {
            $view->with([
                'siteSettings' => WebsiteSetting::query()->pluck('value', 'key')->all(),
                'publicCategories' => EventCategory::query()
                    ->where('is_active', true)
                    ->withCount(['events' => fn ($query) => $query->where('status', EventStatus::Published)])
                    ->orderBy('name')
                    ->get(),
                'publicFaqs' => Faq::query()->active()->orderBy('sort_order')->get(),
            ]);
        });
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

        Password::defaults(fn (): ?Password => app()->isProduction()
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
