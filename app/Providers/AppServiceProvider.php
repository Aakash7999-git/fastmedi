<?php

namespace App\Providers;

use App\Models\Branch;
use App\Models\BusinessDocument;
use App\Models\PatientProfile;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Policies\BranchPolicy;
use App\Policies\BusinessDocumentPolicy;
use App\Policies\PatientProfilePolicy;
use App\Policies\SubscriptionPaymentPolicy;
use App\Services\Auth\LogOtpProvider;
use App\Services\Auth\OtpProviderInterface;
use App\Services\RBAC\PermissionService;
use App\Services\Tenant\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext());
        $this->app->bind(OtpProviderInterface::class, LogOtpProvider::class);
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        Gate::policy(Branch::class, BranchPolicy::class);
        Gate::policy(BusinessDocument::class, BusinessDocumentPolicy::class);
        Gate::policy(PatientProfile::class, PatientProfilePolicy::class);
        Gate::policy(SubscriptionPayment::class, SubscriptionPaymentPolicy::class);

        Gate::before(function (User $user, string $ability) {
            if ($user->is_super_admin) {
                return true;
            }

            if (str_contains($ability, '.')) {
                return app(PermissionService::class)->userHasPermission($user, $ability) ?: null;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('otp', function (Request $request) {
            return Limit::perMinute(5)->by(($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
