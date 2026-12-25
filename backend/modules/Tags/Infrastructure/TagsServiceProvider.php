<?php

declare(strict_types=1);

namespace Modules\Tags\Infrastructure;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Pets\Application\Contracts\CardSection;
use Modules\Shared\Application\Reference\Field;
use Modules\Shared\Application\Reference\ReferenceRegistry;
use Modules\Shared\Application\Settings\SettingGroup;
use Modules\Shared\Application\Settings\SettingRegistry;
use Modules\Shared\Infrastructure\ModuleServiceProvider;
use Modules\Tags\Application\DesignCardSection;
use Modules\Tags\Application\PrintProductList;
use Modules\Tags\Domain\Look;
use Modules\Tags\Domain\PrintOrder;
use Modules\Tags\Domain\PrintProduct;
use Modules\Tags\Domain\QrDesign;

final class TagsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->tag(DesignCardSection::class, CardSection::TAG);
    }

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['qr_design' => QrDesign::class, 'print_product' => PrintProduct::class, 'print_order' => PrintOrder::class]);
        $this->app->make(ReferenceRegistry::class)->add(new PrintProductList);
        $this->app->make(SettingRegistry::class)->add(new SettingGroup('tags', 'qr-code', fn (): array => [
            Field::number('designs_per_pet', 1, 100)->required()->default(12),
        ], shared: true), new SettingGroup('tag_colors', 'swatch-book', $this->colors(...), shared: true));
    }

    /** @return list<Field> */
    private function colors(): array
    {
        $fields = [];

        foreach (Look::COLORS as $at => [$ink, $paper, $accent, $second]) {
            $number = $at + 1;
            array_push(
                $fields,
                Field::color("ink_{$number}")->required()->default($ink),
                Field::color("mix_{$number}")->default($second),
                Field::color("paper_{$number}")->required()->default($paper),
                Field::color("accent_{$number}")->required()->default($accent),
            );
        }

        return $fields;
    }
}
