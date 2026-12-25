<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;
use Modules\Content\Application\FaqList;
use Modules\Content\Application\PageList;
use Modules\Content\Application\SiteTextList;
use Modules\Content\Domain\Faq;
use Modules\Content\Domain\Page;
use Modules\Content\Domain\SiteText;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;

final class ContentServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['page' => Page::class, 'faq' => Faq::class, 'site_text' => SiteText::class]);
        $this->app->make(ReferenceRegistry::class)->add(new PageList, new FaqList, new SiteTextList);

        // An edit shows on the site at once instead of when the cache runs out.
        foreach ([Page::class, Faq::class, SiteText::class] as $model) {
            foreach (['saved', 'deleted'] as $event) {
                $model::$event(static function (): void {
                    foreach ((array) config('app.supported_locales') as $locale) {
                        Cache::forget("site:{$locale}");
                    }
                });
            }
        }
    }
}
