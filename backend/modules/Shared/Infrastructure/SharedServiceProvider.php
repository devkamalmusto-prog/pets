<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Shared\Application\Caching\PlatformCache;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Application\Settings\Settings;
use Modules\Shared\Application\Words\EditedWords;
use Modules\Shared\Application\Words\EditedWordsLoader;
use Modules\Shared\Domain\Audit\AuditLog;
use Modules\Shared\Domain\EditedWord;
use Modules\Shared\Domain\Setting;

final class SharedServiceProvider extends ModuleServiceProvider
{
    private const int LIVE_CHECKS = 90;

    public function register(): void
    {
        $this->app->singleton(ReferenceRegistry::class);
        $this->app->singleton(SettingRegistry::class);

        // One copy per request or queued job, so a change is seen by the next one.
        $this->app->scoped(Settings::class);
        $this->app->scoped(PlatformCache::class);
        $this->app->scoped(EditedWords::class);
        $this->app->extend('translation.loader', fn (Loader $files): Loader => new EditedWordsLoader($files, fn (): EditedWords => $this->app->make(EditedWords::class)));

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

        Relation::morphMap(['audit_log' => AuditLog::class, 'setting' => Setting::class, 'edited_word' => EditedWord::class]);
        $this->app->make(SettingRegistry::class)->add(PlatformCache::settings(), new SettingGroup('security', 'shield-check', fn (): array => [
            Field::number('requests_per_minute', 60, 5000)->required()->default(300),
            Field::number('sends_per_minute', 3, 200)->required()->default(10),
            Field::number('scans_per_minute', 10, 1000)->required()->default(60),
        ]));

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute($this->limit('requests'))->by($this->actor($request)));
        RateLimiter::for('auth', $this->strict(...));
        RateLimiter::for('public-write', $this->strict(...));
        RateLimiter::for('scan', fn (Request $request) => Limit::perMinute($this->limit('scans'))->by($request->ip()));
    }

    private function limit(string $kind): int
    {
        return $this->app->make(Settings::class)->int("security.{$kind}_per_minute");
    }

    /** Typing in a form must not use up the few attempts allowed for the real submit. */
    private function strict(Request $request): Limit
    {
        return $request->isAttemptingPrecognition()
            ? Limit::perMinute(self::LIVE_CHECKS)->by('live|'.$request->ip())
            : Limit::perMinute($this->limit('sends'))->by($request->path().'|'.$request->ip());
    }

    private function actor(Request $request): string
    {
        return $request->bearerToken() ? sha1((string) $request->bearerToken()) : (string) $request->ip();
    }
}
