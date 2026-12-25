<?php

declare(strict_types=1);

namespace Modules\Content\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Content\Application\BlockList;
use Modules\Content\Application\FaqList;
use Modules\Content\Application\PageList;
use Modules\Content\Application\SiteTextList;
use Modules\Content\Domain\Block;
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

        Relation::morphMap(['page' => Page::class, 'faq' => Faq::class, 'site_text' => SiteText::class, 'site_block' => Block::class]);
        $this->app->make(ReferenceRegistry::class)->add(new PageList, new FaqList, new SiteTextList, new BlockList);

    }
}
