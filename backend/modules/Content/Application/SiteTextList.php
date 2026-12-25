<?php

declare(strict_types=1);

namespace Modules\Content\Application;

use Modules\Content\Domain\SiteText;
use Modules\Shared\Application\Reference\Field;

final class SiteTextList extends ContentList
{
    /** Places on the site that show a text from here. */
    public const array KEYS = [
        'hero_title', 'hero_subtitle', 'about_title', 'about_body', 'closing_title', 'closing_subtitle',
        'contact_phone', 'contact_email', 'seo_title', 'seo_description',
    ];

    public function key(): string
    {
        return 'site_texts';
    }

    public function model(): string
    {
        return SiteText::class;
    }

    public function label(): string
    {
        return 'key';
    }

    public function fields(): array
    {
        return [Field::choice('key', self::KEYS)->required(), Field::longText('value', 600)->required()];
    }
}
