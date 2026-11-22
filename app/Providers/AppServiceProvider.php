<?php

namespace App\Providers;

use App\Services\AuditLog;
use Closure;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        // Authorization is handled by Spatie permissions; no role bypass here.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();
        $this->logSlowQueries();
    }

    private function configureRateLimiting(): void
    {
        // Every state-changing request, limited per user according to role. Reads are not limited.
        RateLimiter::for('mutations', fn (Request $request): Limit => $request->isMethodSafe()
            ? Limit::none()
            : Limit::perMinute($this->mutationLimitFor($request))
                ->by($this->identityFor($request))
                ->response($this->throttledResponse('mutations')));

        RateLimiter::for('import', fn (Request $request): Limit => Limit::perMinute(5)
            ->by($this->identityFor($request))
            ->response($this->throttledResponse('import')));

        RateLimiter::for('approvals', fn (Request $request): Limit => Limit::perMinute(30)
            ->by($this->identityFor($request))
            ->response($this->throttledResponse('approvals')));

        RateLimiter::for('uploads', fn (Request $request): Limit => Limit::perMinute(20)
            ->by($this->identityFor($request))
            ->response($this->throttledResponse('uploads')));

        RateLimiter::for('exports', fn (Request $request): Limit => Limit::perMinute(10)
            ->by($this->identityFor($request))
            ->response($this->throttledResponse('exports')));
    }

    private function mutationLimitFor(Request $request): int
    {
        $user = $request->user();
        if ($user === null) {
            return 20;
        }

        // A failed role lookup must never turn into a failed request; fall back to the lowest limit.
        return rescue(fn (): int => match (true) {
            $user->hasRole('super_admin') => 120,
            $user->hasRole('admin') => 60,
            default => 30,
        }, 30, report: false);
    }

    private function identityFor(Request $request): string
    {
        return (string) ($request->user()?->getAuthIdentifier() ?? $request->ip());
    }

    private function throttledResponse(string $limiter): Closure
    {
        return function (Request $request, array $headers) use ($limiter): never {
            AuditLog::record('rate_limit.exceeded', 'route', $request->route()?->getName(), 'throttled', [
                'limiter' => $limiter,
                'method' => $request->method(),
            ]);

            throw new ThrottleRequestsException('Terlalu banyak permintaan. Coba lagi sebentar lagi.', null, $headers);
        };
    }

    private function logSlowQueries(): void
    {
        DB::listen(function (QueryExecuted $query): void {
            if ($query->time >= (int) config('logging.slow_query_ms', 500)) {
                // Bindings are deliberately omitted: they may contain personal data.
                Log::warning('db.slow_query', [
                    'duration_ms' => round($query->time, 1),
                    'connection' => $query->connectionName,
                    'sql' => $query->sql,
                ]);
            }
        });
    }
}
