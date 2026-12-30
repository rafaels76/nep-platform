<?php

namespace App\Providers;

use App\Models\ServiceQuotation;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Policies\ServiceQuotationPolicy;
use App\Policies\ServiceRequestPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\PermissionRegistrar;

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
        Gate::policy(ServiceRequest::class, ServiceRequestPolicy::class);
        Gate::policy(ServiceQuotation::class, ServiceQuotationPolicy::class);

        Gate::before(function ($user, $ability) {
            return $user instanceof User && $user->isAdmin() ? true : null;
        });
    }
}
