<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Domain\Audit\AuditLog;

final class SharedServiceProvider extends ModuleServiceProvider
{
    private const int LIVE_CHECKS = 90;

    public function register(): void
    {
        $this->app->singleton(ReferenceRegistry::class);

        /** Every table is soft deleted and remembers who deleted the row. */
        Blueprint::macro('auditColumns', function (): void {
            /** @var Blueprint $this */
            $this->timestampsTz();
            $this->softDeletesTz();
            $this->uuid('deleted_by')->nullable();
        });
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['audit_log' => AuditLog::class]);

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(300)->by($this->actor($request)));
        RateLimiter::for('auth', fn (Request $request) => $this->strict($request, 10));
        RateLimiter::for('public-write', fn (Request $request) => $this->strict($request, 10));
        RateLimiter::for('scan', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
    }

    /** Typing in a form must not use up the few attempts allowed for the real submit. */
    private function strict(Request $request, int $perMinute): Limit
    {
        return $request->isAttemptingPrecognition()
            ? Limit::perMinute(self::LIVE_CHECKS)->by('live|'.$request->ip())
            : Limit::perMinute($perMinute)->by($request->path().'|'.$request->ip());
    }

    private function actor(Request $request): string
    {
        return $request->bearerToken() ? sha1((string) $request->bearerToken()) : (string) $request->ip();
    }
}
