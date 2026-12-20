<?php

namespace App\Providers;

use Domain\Auth\Models\Role;
use Domain\Auth\Models\User;
use Domain\Auth\Models\UserInvitation;
use Domain\Auth\Policies\RolePolicy;
use Domain\Auth\Policies\UserInvitationPolicy;
use Domain\Auth\Policies\UserPolicy;
use Domain\Auth\Support\BootstrapRoleNames;
use Domain\FieldService\Models\Customer;
use Domain\FieldService\Models\PlannedMaintenance;
use Domain\FieldService\Models\ServiceRequest;
use Domain\FieldService\Models\ServiceSite;
use Domain\FieldService\Models\WorkOrder;
use Domain\FieldService\Models\WorkOrderFinding;
use Domain\FieldService\Policies\CustomerPolicy;
use Domain\FieldService\Policies\PlannedMaintenancePolicy;
use Domain\FieldService\Policies\ServiceRequestPolicy;
use Domain\FieldService\Policies\ServiceSitePolicy;
use Domain\FieldService\Policies\WorkOrderFindingPolicy;
use Domain\FieldService\Policies\WorkOrderPolicy;
use Domain\Insights\Intelligence\DisabledLanguageModel;
use Domain\Insights\Intelligence\HttpLanguageModel;
use Domain\Insights\Intelligence\LanguageModel;
use Domain\Insights\Observability\ModelTraceBuffer;
use Domain\Insights\Observability\PlanRepairReport;
use Domain\Insights\Semantic\SemanticRegistry;
use Domain\ListViews\Models\ListViewConfig;
use Domain\ListViews\Policies\ListViewConfigPolicy;
use Exception;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SemanticRegistry::class, fn (): SemanticRegistry => SemanticRegistry::hanab());
        $this->app->singleton(ModelTraceBuffer::class);
        $this->app->singleton(PlanRepairReport::class);
        $this->app->bind(LanguageModel::class, function (): LanguageModel {
            $url = (string) config('insights.model.url', '');
            if (config('insights.model.driver') === 'http' && $url !== '') {
                return new HttpLanguageModel(
                    $url,
                    (string) config('insights.model.key', ''),
                    (int) config('insights.model.timeout', 8),
                    (string) config('insights.model.name', ''),
                );
            }

            return new DisabledLanguageModel;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(UserInvitation::class, UserInvitationPolicy::class);
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(ServiceSite::class, ServiceSitePolicy::class);
        Gate::policy(WorkOrder::class, WorkOrderPolicy::class);
        Gate::policy(WorkOrderFinding::class, WorkOrderFindingPolicy::class);
        Gate::policy(ServiceRequest::class, ServiceRequestPolicy::class);
        Gate::policy(PlannedMaintenance::class, PlannedMaintenancePolicy::class);
        Gate::policy(ListViewConfig::class, ListViewConfigPolicy::class);

        Gate::before(function ($user, $ability) {
            if (method_exists($user, 'hasRole') && $user->hasRole(BootstrapRoleNames::SUPER_ADMIN)) {
                return true;
            }

            return null;
        });

        RateLimiter::for('invitation-send', function (Request $request) {
            $sender = (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());
            $recipient = mb_strtolower(trim((string) $request->input('email', '')));
            $limits = [
                Limit::perMinute(max(1, (int) config('invitation.rate.per_minute', 20)))->by('invitation-sender-minute:'.$sender),
                Limit::perHour(max(1, (int) config('invitation.rate.per_hour', 120)))->by('invitation-sender-hour:'.$sender),
            ];
            if ($recipient !== '') {
                $limits[] = Limit::perHour(max(1, (int) config('invitation.rate.recipient_per_hour', 8)))
                    ->by('invitation-recipient:'.$sender.':'.$recipient);
            }

            return $limits;
        });
        RateLimiter::for('invitation-preview', fn (Request $request) => Limit::perMinute(20)->by((string) $request->ip()));
        RateLimiter::for('invitation-accept', fn (Request $request) => Limit::perMinute(5)->by((string) $request->ip()));
        RateLimiter::for('password-forgot', fn (Request $request) => Limit::perMinute(5)->by((string) $request->ip()));
        RateLimiter::for('password-reset', fn (Request $request) => Limit::perMinute(5)->by((string) $request->ip()));
        RateLimiter::for('mfa-challenge', fn (Request $request) => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('insights-ask', fn (Request $request) => Limit::perMinute(20)->by(
            (string) ($request->user()?->getAuthIdentifier() ?? $request->ip()),
        ));

        Factory::guessFactoryNamesUsing(function (string $modelName) {
            $factoryClass = str_replace('Models', 'Database\\Factories', $modelName).'Factory';

            if (class_exists($factoryClass)) {
                return $factoryClass;
            }

            throw new Exception("Factory for model {$modelName} not found");
        });
    }
}
